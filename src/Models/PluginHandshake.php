<?php

namespace ManagerCore\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * When a plugin was last heard from, in one kind of process, by one writer.
 *
 * Written by Services\Ecosystem\Handshakes, read by EcosystemHealth. One row
 * per (plugin_name, context, source), so the table stays a few dozen rows.
 */
class PluginHandshake extends Model
{
    public const SOURCE_PLUGIN = 'plugin';
    public const SOURCE_CORE = 'core';

    public const CONTEXT_WEB = 'web';
    public const CONTEXT_CONSOLE = 'console';
    public const CONTEXT_QUEUE = 'queue';

    protected $table = 'manager_core_plugin_handshakes';

    public $timestamps = false;

    protected $fillable = [
        'plugin_name',
        'context',
        'source',
        'package',
        'package_version',
        'plugin_version',
        'requires_core',
        'capabilities',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];
}
