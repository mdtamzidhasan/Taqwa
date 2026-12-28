<?php

return [
    // Comma-separated IP addresses/CIDRs of the actual load balancer or proxy.
    // Empty for direct HTTPS/PHP-FPM deployments; never trust every client.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', env('TRUSTED_PROXIES', ''))))),
];
