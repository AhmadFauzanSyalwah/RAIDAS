<?php

return [
    'database_url' => env('FIREBASE_DATABASE_URL'),

    'credentials' => env('FIREBASE_CREDENTIALS') ?: storage_path('app/firebase-credentials.json'),

    // Konfigurasi web bersifat publik; akses data dijaga oleh aturan di firebase/database.rules.json.
    'web' => [
        'apiKey' => env('FIREBASE_WEB_API_KEY'),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN'),
        'databaseURL' => env('FIREBASE_DATABASE_URL'),
        'projectId' => env('FIREBASE_PROJECT_ID'),
        'appId' => env('FIREBASE_APP_ID'),
    ],
];
