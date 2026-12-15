<?php

/*
 * Notifications push (Web Push, clés VAPID) : alertes « nouveau bon » pour la
 * cuisine et « commande prête » pour les serveurs, même quand l'application
 * est fermée. Générer les clés avec : php artisan push:keys
 */
return [
    'public_key' => env('WEBPUSH_PUBLIC_KEY'),
    'private_key' => env('WEBPUSH_PRIVATE_KEY'),

    // Contact du service de push : une adresse mailto: ou l'URL https de l'application.
    'subject' => env('WEBPUSH_SUBJECT') ?: 'mailto:'.env('MAIL_FROM_ADDRESS', 'contact@example.com'),

    // Durée de conservation d'une notification par le service de push (secondes).
    'ttl' => (int) env('WEBPUSH_TTL', 600),

    // Services de push acceptés pour les abonnements (navigateurs courants).
    'hosts' => [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        '*.push.services.mozilla.com',
        '*.notify.windows.com',
        'web.push.apple.com',
        '*.push.apple.com',
    ],
];
