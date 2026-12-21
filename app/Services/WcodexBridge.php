<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class WcodexBridge
{
    public function syncCompany(CompanySetting $company): void
    {
        $this->post([
            'source_database' => (string) config('database.connections.'.config('database.default').'.database'),
            'source_table' => 'company_settings',
            'source_key' => (int) $company->id,
            'legal_name' => $company->legal_name,
            'nit' => $company->nit,
            'email' => $company->email,
            'phone' => $company->phone,
            'city' => $company->city,
            'address' => $company->address,
            'department' => $company->department,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function post(array $payload): void
    {
        $secret = (string) config('wcodex.sync_secret');
        $base = rtrim((string) config('wcodex.panel_url'), '/');
        if ($secret === '' || $base === '') {
            Log::warning('WCodex sync skipped: missing panel URL or secret.');

            return;
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        try {
            Http::timeout(8)
                ->withHeaders([
                    'X-Wcodex-Timestamp' => $timestamp,
                    'X-Wcodex-Signature' => $signature,
                    'Accept' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($base.'/index.php?p=sync-ficha');
        } catch (\Throwable $e) {
            Log::warning('WCodex sync failed.', ['error' => $e->getMessage()]);
        }
    }
}
