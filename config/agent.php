<?php

return [
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
    ],

    'upload' => [
        'max_mb' => (int) env('AGENT_MAX_UPLOAD_MB', 10),
        'mimes' => ['pdf', 'docx', 'jpg', 'jpeg', 'png', 'webp'],
        'disk' => 'local',          // storage/app/private, never public
        'folder' => 'biodata',
    ],

    // Secret for the /deploy page. Empty = page is switched off (404).
    'deploy_key' => env('DEPLOY_KEY'),

    // Raw files and AI output are deleted after this many days
    'retention_days' => (int) env('AGENT_RETENTION_DAYS', 60),
];
