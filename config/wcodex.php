<?php

declare(strict_types=1);

return [
    'sso_secret' => env('WCODEX_SSO_SECRET', ''),
    'panel_url' => env('WCODEX_PANEL_URL', ''),
    'sync_secret' => env('WCODEX_SYNC_SECRET', ''),
    'token_ttl' => 90,
];
