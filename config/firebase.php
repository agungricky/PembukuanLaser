<?php

return [
    'project_id' => env('FIREBASE_PROJECT_ID'),
    'credentials' => base_path(
        env('FIREBASE_CREDENTIALS', 'storage/app/private/firebase/service-account.json')
    ),
];