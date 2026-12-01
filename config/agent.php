<?php

return [
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        // Reading a biodata is a simple task, so low effort keeps thinking
        // tokens (and cost) down. Raise to medium if accuracy suffers.
        'effort' => env('ANTHROPIC_EFFORT', 'low'),
    ],

    // The existing matrimonial website (connection "matrimonial" in database.php)
    'matrimonial' => [
        // Saving a profile also creates the member there
        'sync' => (bool) env('MATRIMONIAL_SYNC', false),
        'prefix' => 'SV',   // MatriID = prefix + register.ID, e.g. SV5191
        // register.Height is a code: 1 = 4'0", 2 = 4'1" ... 37 = 7'0".
        // Worked out from member data (average male code 20 = 5'7").
        'height_code_offset' => 47,
    ],

    // USD per million tokens [input, output], from Anthropic's price list.
    // Update here if prices change.
    'prices' => [
        'claude-opus-5-5' => [4.00, 20.00],
        'claude-sonnet-5-5' => [2.00, 10.00],
        'claude-haiku-5-5' => [0.10, 0.50],
    ],

    // Used only to show an approximate rupee figure next to the USD cost
    'usd_to_inr' => (float) env('AGENT_USD_TO_INR', 85),

    'limits' => [
        // Uploads per user per day (admins can be given their own limit)
        'daily_per_user' => (int) env('AGENT_DAILY_LIMIT', 20),
        // Uploads for the whole site per day, protects the API bill. 0 = no cap
        'daily_total' => (int) env('AGENT_DAILY_TOTAL_LIMIT', 200),
        // Longer PDFs are almost never a biodata and cost a lot to read
        'max_pdf_pages' => (int) env('AGENT_MAX_PDF_PAGES', 10),
        // Biodatas read from one file; anything beyond this is left out
        'max_people_per_file' => 5,
        // Photos are shrunk to this long edge before sending; the AI
        // doesn't read more detail than this anyway
        'image_max_px' => 1568,
    ],

    'upload' => [
        'max_mb' => (int) env('AGENT_MAX_UPLOAD_MB', 10),
        'mimes' => ['pdf', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'txt'],
        'disk' => 'local',          // storage/app/private, never public
        'folder' => 'biodata',
    ],

    // Secret for the /deploy page. Empty = page is switched off (404).
    'deploy_key' => env('DEPLOY_KEY'),

    // Raw files and AI output are deleted after this many days
    'retention_days' => (int) env('AGENT_RETENTION_DAYS', 60),
];
