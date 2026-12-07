import './theme';
import { initConfirmDialog } from './confirm-dialog';

initConfirmDialog();
import './bootstrap';
import './dashboard';
import './realtime-portfolio-sync';
import './realtime-weapons-sync';
import './realtime-transfers-sync';
import './realtime-posts-workers-sync';
import './realtime-incidents-sync';
import './reports-incidents';
import './nav-notifications-realtime';
import { initAssignmentComboboxes } from './assignment-combobox';

document.addEventListener('DOMContentLoaded', () => {
    initAssignmentComboboxes();

    const vestForm = document.querySelector('[data-vest-form]');
    if (vestForm) {
        import('./vest-form.js').then(({ initVestForm }) => {
            initVestForm(vestForm);
        });
    }

    const vestFormPhotos = document.querySelector('[data-vest-form-photos]');
    if (vestFormPhotos) {
        import('./vest-form-photos.js').then(({ initVestFormPhotos }) => {
            initVestFormPhotos(vestFormPhotos);
        });
    }

    if (document.querySelector('[data-file-drop]')) {
        import('./file-drop.js').then(({ initFileDrops }) => {
            initFileDrops();
        });
    }

    const workerPlaces = document.querySelector('[data-worker-places]');
    if (workerPlaces) {
        import('./worker-places.js').then(({ initWorkerPlaces }) => {
            initWorkerPlaces(workerPlaces);
        });
    }

    if (document.getElementById('transfers-config')) {
        import('./transfers-page.js').then(({ initTransfersPage }) => {
            initTransfersPage();
        });

        const historyRoot = document.querySelector('[data-transfers-history]');
        if (historyRoot) {
            const config = JSON.parse(document.getElementById('transfers-config').textContent || '{}');
            import('./transfers-history.js').then(({ initTransfersHistory }) => {
                initTransfersHistory(historyRoot, config.i18n ?? {});
            });
        }
    }

    const alertsPage = document.querySelector('[data-alerts-page]');
    if (alertsPage) {
        import('./alerts-documents-modal.js').then(({ initAlertsDocumentsPage }) => {
            initAlertsDocumentsPage(alertsPage);
        });
    }
});

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
