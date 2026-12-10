const formatAsOf = (value) => {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat('es-CO', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
        timeZone: 'America/Bogota',
    }).format(value);
};

document.addEventListener('alpine:init', () => {
    Alpine.store('dbClock', {
        currentTime: null,
        clockTimer: null,

        setFrom(asOf) {
            this.currentTime = asOf ? new Date(asOf) : new Date();
        },

        start() {
            if (this.clockTimer) {
                return;
            }

            this.clockTimer = window.setInterval(() => {
                if (this.currentTime) {
                    this.currentTime = new Date(this.currentTime.getTime() + 1000);
                }
            }, 1000);
        },

        formatted() {
            return formatAsOf(this.currentTime);
        },
    });
});

window.dashboardMonitor = ({ initialData, dataUrl, i18n = {} }) => ({
    dashboard: initialData,
    dataUrl,
    i18n,
    renewalYear: initialData?.renewal_chart?.selected_year ? String(initialData.renewal_chart.selected_year) : '',
    responsibleQuery: '',
    responsibleComboOpen: false,
    realtimeDebounceTimer: null,
    isRefreshing: false,

    init() {
        this.setDashboard(this.dashboard);
        Alpine.store('dbClock').start();
        this.bindDashboardRealtime();
        this.bindThemeWatcher();
        this.renderCharts();

        window.addEventListener('beforeunload', () => {
            if (this.realtimeDebounceTimer) {
                window.clearTimeout(this.realtimeDebounceTimer);
            }
            if (this.themeObserver) {
                this.themeObserver.disconnect();
            }
        }, { once: true });
    },

    bindThemeWatcher() {
        if (typeof MutationObserver === 'undefined') {
            return;
        }

        this.themeObserver = new MutationObserver(() => {
            this.renderCharts();
        });
        this.themeObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-theme', 'class'],
        });
    },

    bindDashboardRealtime() {
        if (!window.Echo) {
            return;
        }

        const pairs = [
            ['weapons.updates', 'WeaponChanged'],
            ['clients.updates', 'ClientChanged'],
            ['transfers.updates', 'TransferChanged'],
            ['assignments.updates', 'AssignmentChanged'],
            ['maps.updates', 'MapDataChanged'],
            ['posts.updates', 'PostChanged'],
            ['workers.updates', 'WorkerChanged'],
            ['incidents.updates', 'IncidentChanged'],
        ];

        const scheduleRefresh = () => {
            if (document.visibilityState === 'hidden') {
                return;
            }
            if (this.realtimeDebounceTimer) {
                window.clearTimeout(this.realtimeDebounceTimer);
            }
            this.realtimeDebounceTimer = window.setTimeout(() => {
                this.realtimeDebounceTimer = null;
                this.refreshMetrics();
            }, 400);
        };

        pairs.forEach(([channel, eventName]) => {
            try {
                const subscription = window.Echo.private(channel);
                subscription.listen(`.${eventName}`, scheduleRefresh);
                subscription.listen(eventName, scheduleRefresh);
            } catch (error) {
                console.warn('No se pudo suscribir al canal en tiempo real.', channel, error);
            }
        });
    },

    async refreshMetrics() {
        if (this.isRefreshing) {
            return;
        }

        this.isRefreshing = true;

        try {
            const response = await window.axios.get(this.dataUrl, {
                params: this.renewalYear ? { renewal_year: this.renewalYear } : {},
            });
            this.setDashboard(response.data);
            this.renderCharts();
        } catch (error) {
            console.error('No se pudo actualizar el dashboard.', error);
        } finally {
            this.isRefreshing = false;
        }
    },

    setDashboard(payload) {
        this.dashboard = {
            ...payload,
            responsible_board: payload?.responsible_board || { rows: [] },
            chart_config: payload?.chart_config || {},
        };
        this.renewalYear = payload?.renewal_chart?.selected_year ? String(payload.renewal_chart.selected_year) : '';
        Alpine.store('dbClock').setFrom(payload?.as_of);
    },

    async applyRenewalYear(year) {
        this.renewalYear = String(year);
        await this.refreshMetrics();
    },

    renderCharts() {
        import('./dashboard-charts.js')
            .then(({ initDashboardCharts }) => {
                initDashboardCharts(this.dashboard, this.i18n);
            })
            .catch((error) => {
                console.warn('dashboard-charts', error);
            });
    },

    openResponsibleCombo() {
        this.responsibleComboOpen = true;
    },

    closeResponsibleCombo() {
        this.responsibleComboOpen = false;
    },

    toggleResponsibleCombo() {
        this.responsibleComboOpen = !this.responsibleComboOpen;
    },

    selectResponsible(name) {
        this.responsibleQuery = name || '';
        this.closeResponsibleCombo();
    },

    responsibleComboOptions() {
        const rows = this.dashboard?.responsible_board?.rows || [];
        const q = String(this.responsibleQuery || '').trim().toLowerCase();
        if (!q) {
            return rows;
        }

        return rows.filter((row) => {
            const hay = `${row.name || ''} ${row.zone || ''}`.toLowerCase();
            return hay.includes(q);
        });
    },

    filteredResponsibleRows() {
        return this.responsibleComboOptions();
    },

    formatNumber(value) {
        return new Intl.NumberFormat('es-CO').format(value ?? 0);
    },
});
