<?php

return [
    // Le proxy TLS de Dokploy contacte nginx par le réseau privé du conteneur.
    // Réduire cette liste au sous-réseau dédié du proxy quand il est connu.
    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,fc00::/7'),
];
