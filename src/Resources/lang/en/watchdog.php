<?php

return [
    // The field names on a Watchdog post, one for every key a check puts in
    // its context. A key with no name here goes out as the key itself.
    'fields' => [
        // Price cron overdue
        'last_scheduled_refresh_age_min' => 'Since the last scheduled refresh (min)',
        'newest_price_age_min' => 'Age of the newest price (min)',
        'cron_interval_min' => 'Refresh interval (min)',
        'threshold_min' => 'Alert after (min)',
        'last_scheduled_refresh_at' => 'Last scheduled refresh (UTC)',
        'newest_price_at' => 'Newest price (UTC)',
        'total_cached_rows' => 'Prices stored',

        // ESI fast-poll failing
        'failing_count' => 'Keys failing',
        'pool_size' => 'Keys enabled',
        'failure_ratio_percent' => 'Failing (%)',
        'breakdown' => 'By cause',

        // EventBus failures
        'failure_count' => 'Failed events',
        'window' => 'Looked back',
        'last_publisher' => 'Last failed publisher',
        'last_event' => 'Last failed event',

        // Plugin updates available
        'update_count' => 'Updates',
        'plugins' => 'Plugins',

        // Price provider unavailable
        'providers_in_use' => 'Providers in use',
        'unavailable_providers' => 'Unavailable',
        'failing_markets' => 'Markets failing',

        // Sample alerts and the test alert
        'sample_error' => 'Sample error',
        'note' => 'Note',
        'fired_at' => 'Sent at',
        'webhook_kind' => 'Webhook',
    ],
];
