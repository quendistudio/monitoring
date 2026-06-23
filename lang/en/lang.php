<?php



return [

    'plugin' => [

        'name'        => 'Monitoring',

        'description' => 'Reports Winter errors to a configurable HTTP webhook.',

    ],

    'permissions' => [

        'access_settings' => 'Access Monitoring settings',

    ],

    'settings' => [

        'label'          => 'Monitoring',

        'description'    => 'Webhook and error reporting settings',

        'tab_general'    => 'General',

        'tab_behavior'   => 'Behavior',

        'tab_development'=> 'Development',

        'tab_documentation'=> 'Documentation',

        'documentation_missing' => 'No documentation available.',

    ],

    'validation' => [

        'webhook_url' => 'Webhook URL must be a public HTTP or HTTPS address (local and private networks are not allowed).',

        'log_file' => 'Log file path must be inside storage/logs/.',

    ],

    'log' => [

        'webhook_exception' => 'Quendistudio.Monitoring: webhook request failed with exception: :message',

    ],

    'fields' => [

        'enabled' => [

            'label'   => 'Enable reporting',

            'comment' => 'Send exceptions to the configured webhook.',

        ],

        'site_id' => [

            'label'   => 'Site identifier',

            'comment' => 'Unique site identifier (useful for multi-site setups), e.g. mywebsite-www.',

        ],

        'site_url' => [

            'label'   => 'Site URL',

            'comment' => 'Leave empty to use APP_URL.',

        ],

        'webhook_url' => [

            'label'   => 'Webhook URL',

            'comment' => 'HTTP endpoint that will receive the JSON payload (POST).',

        ],

        'webhook_secret' => [

            'label'   => 'Webhook secret',

            'comment' => 'Authentication key sent as Authorization: Bearer header.',

        ],

        'dedupe_minutes' => [

            'label'   => 'Deduplication (minutes)',

            'comment' => 'Do not resend the same error within this window.',

        ],

        'http_timeout' => [

            'label'   => 'HTTP timeout (seconds)',

            'comment' => 'Maximum time for the webhook request.',

        ],

        'logs_tail_lines' => [

            'label'   => 'Log lines to include',

            'comment' => 'Number of lines read from the end of the system log file.',

        ],

        'max_trace_chars' => [

            'label'   => 'Max stack trace size',

            'comment' => 'Truncate stack trace beyond this character count.',

        ],

        'max_logs_tail_chars' => [

            'label'   => 'Max log excerpt size',

            'comment' => 'Truncate log excerpt beyond this character count.',

        ],

        'log_file' => [

            'label'   => 'Log file (optional)',

            'comment' => 'Path inside storage/logs/ only. Empty = auto-detect storage/logs/system*.log.',

        ],

        'report_console' => [

            'label'   => 'Report console errors too',

            'comment' => 'Include exceptions from CLI (artisan, scheduled tasks).',

        ],

        'verify_ssl' => [

            'label'   => 'Verify SSL certificate',

            'comment' => 'Off: skip certificate verification (typical local dev, avoids cURL error 60 on Windows). On: always verify — enable on production VPS.',

        ],

        'allow_test_route' => [

            'label'   => 'Allow test route',

            'comment' => 'GET /quendistudio/monitoring/test-exception (requires APP_DEBUG=true).',

        ],

    ],

];

