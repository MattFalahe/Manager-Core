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

        // Fallback provider standing in
        'markets_on_fallback' => 'Markets on their fallback',
        'standing_in' => 'Standing in',
        'silent_for_hours' => 'Own provider silent for (h)',

        // Pricing preference cannot be served
        'unserved_count' => 'Preferences affected',
        'plugins_affected' => 'Plugins affected',

        // ESI fast-poll quiet
        'snapshot_age_min' => 'Since the last poll report (min)',
        'poll_interval_min' => 'Poll interval (min)',
        'last_poll_report_at' => 'Last poll report (UTC)',
        'handlers_registered' => 'Handlers registered',
        'plugins_waiting' => 'Plugins waiting',

        // ESI key pool cannot poll
        'eligible_keys' => 'Keys ready to poll',
        'suspended_keys' => 'Keys suspended',
        'oldest_key_added' => 'Oldest key added (UTC)',

        // Plugin needs a newer Manager Core
        'behind_count' => 'Plugins behind',
        'core_version' => 'Manager Core installed',
        'plugins_behind' => 'What they need',

        // Plugin has gone quiet
        'quiet_plugins' => 'Gone quiet',
        'gone_plugins' => 'No longer installed',
        'quiet_after_hours' => 'Quiet after (h)',

        // Plugin Bridge link broken
        'broken_links' => 'Broken links',

        // Sample alerts and the test alert
        'sample_error' => 'Sample error',
        'note' => 'Note',
        'fired_at' => 'Sent at',
        'webhook_kind' => 'Webhook',
    ],
];
