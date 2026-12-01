<?php

return [
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        // Reading a biodata is a simple task, so low effort keeps thinking
        // tokens (and cost) down. Raise to medium if accuracy suffers.
        'effort' => env('ANTHROPIC_EFFORT', 'low'),
    ],

    // Models users can pick on the upload screen. ANTHROPIC_MODEL is the default.
    'models' => [
        // accuracy / speed are 1-3, shown as bars; colour is a theme name used by the upload view
        'claude-opus-5-5' => [
            'name' => 'Opus 5.5', 'badge' => 'Best accuracy', 'colour' => 'violet',
            'note' => 'Reads handwriting, mixed Marathi/English and messy layouts best.',
            'accuracy' => 3, 'speed' => 1,
        ],
        'claude-sonnet-5-5' => [
            'name' => 'Sonnet 5.5', 'badge' => 'Balanced', 'colour' => 'sky',
            'note' => 'Good for clear, typed biodatas at half the price of Opus.',
            'accuracy' => 2, 'speed' => 2,
        ],
        'claude-haiku-5-5' => [
            'name' => 'Haiku 5.5', 'badge' => 'Lowest cost', 'colour' => 'emerald',
            'note' => 'Very cheap and fast. Check the results carefully.',
            'accuracy' => 1, 'speed' => 3,
        ],
    ],

    // USD per million tokens [input, output], from Anthropic's price list.
    // Update here if prices change.
    'prices' => [
        'claude-opus-5-5' => [4.00, 20.00],
        'claude-sonnet-5-5' => [2.00, 10.00],
        'claude-haiku-5-5' => [0.10, 0.50],
    ],

    // Rough token counts used only for the price estimate on the upload
    // screen. Real usage is recorded per upload and shown in History.
    'estimate' => [
        'prompt' => 1500,       // instructions + form fields, sent every time
        'image' => 1600,        // one photo, after it is shrunk
        'pdf_page' => 2500,     // each PDF page is read as text and as a picture
        'docx' => 1500,         // a typical biodata as plain text
        // reply + thinking, [typical low, typical high] per effort level
        'output' => [
            'low' => [1000, 2500],
            'medium' => [2000, 5000],
            'high' => [4000, 10000],
        ],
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
