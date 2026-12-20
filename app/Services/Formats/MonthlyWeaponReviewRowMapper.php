<?php

namespace App\Services\Formats;

use App\Models\Weapon;
use App\Support\PostCustodyRole;
use Carbon\Carbon;

class MonthlyWeaponReviewRowMapper
{
    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return [
            'N°',
            'NOMBRE PUESTO',
            'FECHA (AA-MM-DD)',
            'NOMBRE DEL RESPONSABLE',
            'No. CEDULA',
            'CLASE ARMA',
            'SERIAL No.',
            'YUGO',
            'CALIBRE',
            'CANTIDAD MUNICION',
            'CANTIDAD PROVEEDORES',
            'No. SALVOCONDUCTO',
            'FECHA VENCIMIENTO SALVOCONDUCTO',
            'OBSERVACIONES',
            'ASEO DEL ARMA',
            'FIRMA DEL TRABAJADOR',
            'IMPRONTAS',
        ];
    }

    /**
     * @return list<string>
     */
    public static function columnKeys(): array
    {
        return [
            'n',
            'nombre_puesto',
            'fecha',
            'nombre_responsable',
            'cedula',
            'clase_arma',
            'serial',
            'yugo',
            'calibre',
            'cantidad_municion',
            'cantidad_proveedores',
            'salvoconducto',
            'fecha_vencimiento',
            'observaciones',
            'aseo',
            'firma',
            'improntas',
        ];
    }

    /**
     * @return list<string>
     */
    public static function filterableColumnKeys(): array
    {
        return array_values(array_filter(
            self::columnKeys(),
            fn (string $key) => $key !== 'n',
        ));
    }

    /**
     * @return list<string>
     */
    public function map(Weapon $weapon, int $rowNumber, ?Carbon $reviewDate = null, bool $includeDate = true): array
    {
        $internalAssignment = $weapon->activeWorkerAssignment ?? $weapon->activePostAssignment;
        $worker = $weapon->activeWorkerAssignment?->worker;
        $holderName = $worker ? (string) $worker->name : '';
        $holderDocument = $worker ? (string) ($worker->document ?? '') : '';
        $dateValue = '';

        if ($includeDate) {
            $reviewDate ??= now();
            $dateValue = $reviewDate->format('y-m-d');
        }

        return [
            (string) $rowNumber,
            $this->placeName($weapon),
            $dateValue,
            $holderName,
            $holderDocument,
            (string) $weapon->weapon_type,
            (string) $weapon->serial_number,
            '',
            (string) $weapon->caliber,
            $internalAssignment?->ammo_count !== null ? (string) $internalAssignment->ammo_count : '',
            $internalAssignment?->provider_count !== null ? (string) $internalAssignment->provider_count : '',
            (string) ($weapon->permit_number ?? ''),
            $weapon->permit_expires_at?->format('d/m/Y') ?? '',
            '',
            '',
            '',
            $weapon->imprintIsCurrent() ? 'Recibida' : '',
        ];
    }

    public function placeName(Weapon $weapon): string
    {
        $post = $weapon->activePostAssignment?->post;
        $client = $weapon->operationalDisplayClient();
        $clientName = trim((string) ($client?->name ?? ''));

        if ($post?->custody_role === PostCustodyRole::ARMERO) {
            return $clientName !== '' ? $clientName.' armero' : 'armero';
        }

        $postName = trim((string) ($post?->name ?? ''));
        if ($postName !== '') {
            return $postName;
        }

        $installationName = trim((string) (
            $post?->installation?->name
            ?? $client?->mainInstallation?->name
            ?? ''
        ));
        if ($installationName !== '') {
            return $installationName;
        }

        if ($clientName !== '') {
            return $clientName;
        }

        return (string) __('Sin destino');
    }
}
