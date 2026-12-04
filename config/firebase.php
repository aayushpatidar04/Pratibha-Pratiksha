<?php

/*
| Resolve the service-account path in an environment-agnostic way:
|   1. If FIREBASE_CREDENTIALS is set, use it (absolute, or relative to project root).
|   2. Otherwise fall back to storage_path() so it works on local AND live servers
|      without editing the .env path per environment.
*/
$firebaseCredentials = env('FIREBASE_CREDENTIALS');

if (!empty($firebaseCredentials) && !file_exists($firebaseCredentials)) {
    $relative = base_path($firebaseCredentials);
    if (file_exists($relative)) {
        $firebaseCredentials = $relative;
    }
}

$firebaseCredentials = $firebaseCredentials ?: storage_path('pratibha-pratiksha-firebase-adminsdk-fbsvc-670b4bb626.json');

return [

    /*
    |--------------------------------------------------------------------------
    | Firebase Service Account
    |--------------------------------------------------------------------------
    |
    | Path to the Firebase Admin SDK service-account JSON. Leave the env var
    | blank to use storage_path() (recommended for both local and live).
    |
    */
    'credentials' => $firebaseCredentials,

    /*
    |--------------------------------------------------------------------------
    | Project ID
    |--------------------------------------------------------------------------
    |
    | Optional. When empty it is read from the service account JSON.
    |
    */
    'project_id' => env('FIREBASE_PROJECT_ID'),

    /*
    |--------------------------------------------------------------------------
    | Web Push (browser) configuration
    |--------------------------------------------------------------------------
    |
    | Only needed if you also want browser web-push (PWA). The public VAPID
    | key is safe to expose to the client; the private key is used by the
    | service worker only and must stay server-side.
    |
    */
    'web' => [
        'vapid_subject' => env('FIREBASE_VAPID_SUBJECT', 'mailto:admin@pratibha-pratiksha.local'),
        'public_key' => env('FIREBASE_WEB_PUBLIC_KEY'),
        'private_key' => env('FIREBASE_WEB_PRIVATE_KEY'),
    ],

];