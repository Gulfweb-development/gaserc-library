<?php

return [
    // Comma-separated proxy IPs/CIDRs. Set it behind a load balancer, or every visitor shares the proxy's IP.
    'proxies' => env('TRUSTED_PROXIES'),
];
