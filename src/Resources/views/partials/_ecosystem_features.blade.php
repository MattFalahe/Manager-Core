{{-- Manager Core's features that only do something once another plugin is
     here, one box each. Manager Core needs none of them, so a box is never
     red: it turns yellow while no plugin it serves is installed. Each finds
     its plugins the way the feature itself does. --}}
@php
    $efSuite = \ManagerCore\Services\PluginBridge::suitePlugins();
    $efInstalled = fn (string $key) => !empty($efSuite[$key]['class']) && class_exists($efSuite[$key]['class']);
    $efName = fn (string $key) => $efSuite[$key]['name'] ?? $key;
    $efJoin = function (array $keys, string $last) use ($efName) {
        $names = array_map($efName, array_values($keys));
        return count($names) < 2 ? implode('', $names) : implode(', ', array_slice($names, 0, -1)) . ' ' . $last . ' ' . end($names);
    };

    $efFamily = array_values(array_filter(array_keys($efSuite), $efInstalled));

    // The fast poll hands each notification to the plugins that registered
    // for its type, so those registrations are what it serves.
    try {
        $efEsi = array_keys(app(\ManagerCore\Services\ESI\EsiNotificationRegistry::class)->getRegistrationsByPlugin());
    } catch (\Throwable $e) {
        $efEsi = [];
    }
    $efEsiKnown = array_values(array_filter(['structure-manager', 'mining-manager', 'hr-manager'], fn ($k) => isset($efSuite[$k])));
    $efEsiHere = array_values(array_filter($efEsi, fn ($k) => isset($efSuite[$k])));

    $efPricingUses = [
        'mining-manager' => 'Mining Manager\'s ore tax',
        'buyback-manager' => 'Buyback Manager\'s appraisals',
        'structure-manager' => 'Structure Manager\'s Fuel Economics',
        'market-manager' => 'Market Manager\'s watches',
    ];
    $efPricingKnown = array_values(array_filter(array_keys($efPricingUses), fn ($k) => isset($efSuite[$k])));
    $efPricingText = array_map(fn ($k) => $efPricingUses[$k], $efPricingKnown);
    $efPricingHere = array_values(array_filter($efPricingKnown, $efInstalled));

    $efBoxes = [
        [
            'icon' => 'fa-bolt',
            'title' => 'Alerts within minutes',
            'text' => 'Every 2 minutes Manager Core reads in-game notifications from the next directors in its ESI Key Pool, and each new one goes straight to the plugins that asked for it: Structure Manager for attacks, reinforcement timers and sovereignty, Mining Manager for moon extractions, HR Manager for accepted applications and members leaving.',
            'here' => $efEsiHere,
            'tag' => 'Used by',
            'needs' => $efEsiKnown,
            'until' => 'Until then nothing here asks for the notifications, and the key pool has no one to hand them to.',
        ],
        [
            'icon' => 'fa-coins',
            'title' => 'One price for the whole suite',
            'text' => 'Manager Core\'s markets price ' . (count($efPricingText) < 2 ? implode('', $efPricingText) : implode(', ', array_slice($efPricingText, 0, -1)) . ' and ' . end($efPricingText)) . ', so every plugin values an item the same way and the prices are fetched once.',
            'here' => $efPricingHere,
            'tag' => 'Used by',
            'needs' => $efPricingKnown,
            'until' => 'Until then the prices serve Manager Core\'s own appraisals.',
        ],
        [
            'icon' => 'fa-tags',
            'title' => 'SeAT\'s own price providers',
            'text' => 'A plugin can read the price providers set up in seat-prices, the ones other SeAT plugins use: one for its sell prices and one for its buy prices, picked on Pricing Preferences. Manager Core keeps the prices and refreshes them with the rest.',
            'here' => \ManagerCore\Services\PriceProviders\SeatPriceInstances::installed() ? ['seat-prices'] : [],
            'tag' => 'With',
            'needs' => ['seat-prices'],
            'until' => 'Without it, Manager Core\'s other providers price everything.',
        ],
    ];
@endphp
<h4 class="eco-heading"><i class="fas fa-project-diagram"></i> With other plugins {!! $newBadge !!}</h4>
<p>Manager Core provides these for the other plugins. Each comes alive once a plugin that uses it is installed, and its box names the ones this server has. <a href="#ecosystem" data-goto="ecosystem">Plugins &amp; Ecosystem</a> says what each plugin gets from Manager Core.</p>
<div class="feature-grid">
    <div class="feature-item eco-box eco-hub {{ $efFamily ? 'eco-on' : 'eco-yellow eco-pulse' }}">
        @if(!$efFamily)
            <span class="eco-banner">No other plugin yet</span>
        @endif
        <i class="fas fa-network-wired"></i>
        <h5>Manager Core: The Ecosystem Era</h5>
        <p>Manager Core links the plugins. What happens in one reaches the others through the EventBus, one can ask another for what it knows through the Plugin Bridge, and the Topic Matrix on Diagnostics shows it all moving.</p>
        @if($efFamily)
            <span class="badge badge-success eco-tag">On this server: {{ $efJoin($efFamily, 'and') }}</span>
        @else
            <p class="eco-note">No other plugin of the family is installed. Pricing, appraisals and the SDE lookups work the same without them.</p>
        @endif
    </div>
    @foreach($efBoxes as $box)
        <div class="feature-item eco-box {{ $box['here'] ? 'eco-on' : 'eco-yellow eco-pulse' }}">
            @if(!$box['here'])
                <span class="eco-banner">Needs another plugin</span>
            @endif
            <i class="fas {{ $box['icon'] }}"></i>
            <h5>{{ $box['title'] }}</h5>
            <p>{{ $box['text'] }}</p>
            @if($box['here'])
                <span class="badge badge-success eco-tag">{{ $box['tag'] }} {{ $efJoin($box['here'], 'and') }}</span>
            @else
                <p class="eco-note">Needs {{ $efJoin($box['needs'], 'or') }}. {{ $box['until'] }}</p>
            @endif
        </div>
    @endforeach
</div>
