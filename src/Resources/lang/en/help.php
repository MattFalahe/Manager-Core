<?php

return [
    // Navigation
    'help_documentation' => 'Help & Documentation',
    'search_placeholder' => 'Search documentation...',
    'overview' => 'Overview',
    'plugin_family' => 'Plugins & Ecosystem',
    'pricing_service' => 'Pricing Service',
    'appraisal_system' => 'Appraisal System',
    'plugin_bridge' => 'Plugin Bridge',
    'commands' => 'Artisan Commands',
    'sde_helpers' => 'SDE Helpers',
    'formatting' => 'Formatting',
    'event_bus' => 'Event Bus',
    'topics' => 'Topics (Publish API)',
    'diagnostics_ui' => 'Diagnostics',
    'watchdog' => 'Watchdog',
    'rest_api' => 'REST API',
    'faq' => 'FAQ',
    'troubleshooting' => 'Troubleshooting',

    // Marks what the latest release adds. Each release moves it to its own
    // features, so the version changes here only.
    'new_badge' => 'NEW in v1.2.2',

    // Plugin Information
    'plugin_info_title' => 'Plugin Information',
    'version' => 'Version',
    'license' => 'License',
    'author' => 'Author',
    'plugin_author_email' => 'mattfalahe@gmail.com',
    'github_repo' => 'GitHub Repository',
    'changelog' => 'Full Changelog',
    'report_issues' => 'Report Issues',
    'readme' => 'README',
    'navigation' => 'Navigation',
    'partner_title' => 'Support my work',
    'partner_desc' => 'I\'m an EVE Online Partner. Manager Core is free and stays free, but if you want to support my work on it and the other plugins, enter my creator code at checkout when you buy something in the <a href="https://store.eveonline.com/" target="_blank" rel="noopener">EVE Online store</a>. It costs you nothing extra.',
    'partner_copy' => 'Copy',
    'partner_copied' => 'Copied',
    'partner_case' => 'Capitals or not, either works.',
    'support_the_project' => 'Support the Project',
    'support_star' => 'Star the GitHub repository',
    'support_issues' => 'Report bugs and issues',
    'support_features' => 'Suggest new features',
    'support_contribute' => 'Contribute code improvements',
    'support_share' => 'Share with other SeAT users',

    // Overview Section
    'welcome_title' => 'Welcome to Manager Core',
    'welcome_desc' => 'Manager Core is the optional ecosystem hub for the Mining Manager / Structure Manager / Corp Wallet / Buyback / HR / SeAT Broadcast plugin family. It provides shared services (pricing, SDE, formatting, ESI key pool), a cross-plugin Event Bus, a one-line publish API (Topics), a token-authenticated REST API, a Watchdog meta-monitoring layer with direct Discord/Slack webhook delivery, and a full diagnostic UI. Every consumer plugin is designed to keep working when Manager Core is not installed — MC just adds the extras.',
    'what_is_title' => 'What is Manager Core?',
    'what_is_desc' => 'Manager Core is the central hub of the SeAT plugin family by Matt Falahe. It provides market pricing, item appraisals, an SDE lookup service, formatting helpers, an Event Bus for cross-plugin pub/sub, a Topics facade for one-line semantic publishing, a Plugin Bridge for capability-based RPC between plugins, a shared ESI key pool, a token-authenticated REST API, a settings audit log, and a full web-based diagnostics page. Other plugins detect MC at runtime via <code>class_exists()</code> / <code>ManagerCore::isReady()</code> and degrade gracefully when it is not installed.',

    // A note from the author (red banner under Welcome) — flags MC's
    // operational importance and the recommended access model.
    'creator_note_title' => 'A note from the author',
    'creator_note_intro' => 'Manager Core is the central <strong>integration hub</strong> for this plugin family. Mining Manager, Structure Manager, Corp Wallet Manager, Buyback Manager, HR Manager and SeAT Broadcast all build on top of it for cross-plugin features (pricing, events, ESI fast-poll, SDE lookups, REST API).',
    'creator_note_impact' => 'Every consumer plugin is designed to keep working when Manager Core is absent, falling back to standalone mode. But while MC <em>is</em> installed, the settings on this page shape what those other plugins do. Disabling the Event Bus, changing market providers, rotating API tokens or removing director keys from the shared pool can silently change behavior across Mining Manager, Structure Manager and the rest of the suite.',
    'creator_note_recommendation' => '<strong>Recommendation:</strong> restrict the Settings, Diagnostics, ESI Key Pool, Markets and API Tokens surfaces to people responsible for your SeAT instance, typically the corp Directors, alliance leadership or whoever administers the server. Members can still use the consumer features (appraisals, market prices) without touching configuration. The high-privilege permissions to scope carefully are <code>global.superuser</code>, <code>manager-core.api.manage</code> and <code>manager-core.pricing.manage</code>.',
    'creator_note_diagnostic' => 'If you are unsure whether a setting change is safe, the <strong>Diagnostics &rarr; Master Test</strong> tab runs every health check at once. Worth a glance before and after editing anything that touches cross-plugin behavior.',
    'creator_note_signature' => 'Matt Falahe, author of the Manager Core plugin suite.',

    // Key Features
    'key_features' => 'Key Features',
    'feature_pricing_title' => 'Real-Time Market Pricing',
    'feature_pricing_desc' => 'Multi-market price cache (Jita, Amarr, Dodixie + custom markets) with subscription model and 4-hour scheduled refresh.',
    'feature_appraisal_title' => 'Test Appraisal',
    'feature_appraisal_desc' => 'Paste EVE items in any clipboard format and get a market-priced report, to check prices by hand. Adjustable percentage and public/private visibility.',
    'feature_bridge_title' => 'Plugin Bridge',
    'feature_bridge_desc' => 'Capability registry + RPC for cross-plugin function calls. Visual ecosystem map shows connection status and recent activity per plugin.',
    'feature_eventbus_title' => 'Event Bus + Topics',
    'feature_eventbus_desc' => 'Pub/sub event router with idempotency, visibility scoping, Discord sanitization, queued dispatch, circuit breaker, and a one-line <code>\\ManagerCore\\Topics::publish()</code> facade for consumer plugins.',
    'feature_sde_title' => 'Shared SDE + Formatting',
    'feature_sde_desc' => 'Cached type/group/category lookups (<code>SdeService</code>) and shared ISK / volume / number Blade directives + JS so every plugin renders consistently.',
    'feature_api_title' => 'REST API + Diagnostics',
    'feature_api_desc' => 'Token-authenticated REST API for Discord bots and external tools, plus a 10-tab web diagnostics page (including a Notification Testing tab that previews every Watchdog alert directly to your channel) covering every cross-plugin integration point.',
    'feature_automated_title' => 'Automated Updates',
    'feature_automated_desc' => 'Market prices, ESI notification fast-poll, forensic-log cleanup, and stale-subscription pruning all run unattended via the SeAT scheduler.',

    // Quick Links
    'quick_links_title' => 'Quick Links',
    'view_dashboard' => 'View Dashboard',
    'create_appraisal' => 'Create New Appraisal',
    'view_pricing' => 'View Market Prices',
    'view_bridge' => 'View Plugin Bridge',

    // Pricing Service
    'pricing_service_title' => 'Market Pricing Service',
    'pricing_intro' => 'The pricing service provides real-time market data from multiple EVE Online trade hubs.',

    'supported_markets_title' => 'Supported Markets',
    'supported_markets_desc' => 'Manager Core tracks prices from the following major trade hubs:',
    'market_jita' => 'Jita (The Forge) - Primary market hub',
    'market_amarr' => 'Amarr (Domain) - Secondary hub',
    'market_dodixie' => 'Dodixie (Sinq Laison) - Gallente hub',
    'market_additional' => 'Additional markets can be configured in the config file',

    'price_types_title' => 'Price Types',
    'price_types_desc' => 'The system tracks multiple price points for accurate appraisals:',
    'price_buy' => 'Buy Price - Highest buy order price',
    'price_sell' => 'Sell Price - Lowest sell order price',
    'price_avg' => 'Average Price - Statistical average for the item',

    'update_frequency_title' => 'Update Frequency',
    'update_frequency_desc' => 'Market prices are automatically updated through scheduled tasks. The frequency can be configured in your SeAT scheduler settings.',

    // Markets + Providers (rewritten v1.0.0 — third-party provider routing)
    'custom_markets_title' => 'Markets + Pricing Providers',
    'custom_markets_intro' => 'MC ships with <strong>12 pre-seeded markets</strong>: the 5 public trade hubs (Jita / Amarr / Dodixie / Hek / Rens, enabled by default) plus 7 Goonpraisal-tracked Imperium nullsec hubs (disabled by default, operator opt-in). The <strong>Manager Core → Markets</strong> admin page lets you enable / disable any of these, and add your own: any structure a director in your ESI Key Pool can dock at, read straight from ESI, or a regional hub.',
    'custom_markets_use_case' => '<p><strong>Two ways to price a citadel market.</strong> MC can read the structure\'s own order book through ESI\'s <code>/markets/structures/{structure_id}/</code>, as a director from the ESI Key Pool who can dock there. That works for any structure your directors can reach, with nothing outside CCP involved. Or it can ask a third-party service that tracks the hub: <a href="https://appraise.gnf.lt" target="_blank" rel="noopener">Goonpraisal</a> covers the major Imperium markets and <a href="https://janice.e-351.com" target="_blank" rel="noopener">Janice</a> covers the five trade hubs, with no ESI token needed.</p>',
    'custom_markets_two_types' => '<table style="width:100%; border-collapse:collapse; margin-top:10px; font-size:0.9em;">
        <thead><tr style="background:#23262d; color:#dfe3eb;">
            <th style="padding:6px 10px; text-align:left;">Provider</th>
            <th style="padding:6px 10px; text-align:left;">Covers</th>
            <th style="padding:6px 10px; text-align:left;">Auth</th>
        </tr></thead>
        <tbody>
            <tr>
                <td style="padding:6px 10px;"><strong>MCPraisal (ESI)</strong></td>
                <td style="padding:6px 10px;">Public hub markets via ESI <code>/markets/{region_id}/orders/</code>, and citadel markets read straight from the structure via <code>/markets/structures/{structure_id}/</code></td>
                <td style="padding:6px 10px;">None for hubs. For a structure, a director in the ESI Key Pool who can dock there, with the <code>esi-markets.structure_markets.v1</code> scope</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;"><strong>Goonpraisal</strong></td>
                <td style="padding:6px 10px;">Imperium nullsec hubs (C-J6MT, GB-6X5, UALX-3, HY-RWO, O4T-Z5, R-ARKN, GM-0K7) + Jita / Amarr / Dodixie / Universe</td>
                <td style="padding:6px 10px;">None — operator contact email goes in User-Agent header per their docs</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;"><strong>Janice</strong></td>
                <td style="padding:6px 10px;">The 5 hubs, each at its station (Jita 4-4, Amarr, Dodixie, Hek, Rens)</td>
                <td style="padding:6px 10px;">API key from janice.e-351.com</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;"><strong>Fuzzwork</strong></td>
                <td style="padding:6px 10px;">The 5 hubs, each at its station (Jita 4-4, Amarr VIII and the rest)</td>
                <td style="padding:6px 10px;">None</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;"><strong>SeAT price provider</strong></td>
                <td style="padding:6px 10px;">The providers you set up in <code>seat-prices</code>, each for the market and side it was set up with. Picked for a plugin on Pricing Preferences, not for a market</td>
                <td style="padding:6px 10px;">Whatever the provider itself needs, set in seat-prices</td>
            </tr>
        </tbody>
    </table>',
    'custom_markets_adding_title' => 'Using the pre-seeded citadel markets',
    'custom_markets_adding_steps' => '<ol>
        <li>Open <strong>Manager Core → Markets</strong>. The 5 hub markets show enabled; the 7 Goonpraisal-tracked nullsec markets show disabled.</li>
        <li>Click the <em>Disabled</em> button on whichever citadel market your alliance trades at (e.g. <strong>Insmother (C-J6MT)</strong> if your alliance is Imperium-aligned). It flips to <em>Enabled</em>.</li>
        <li>Click <em>Test</em> on the same row. MC sends Tritanium (type 34) through the configured Goonpraisal provider and reports back. Green = "Test fetch succeeded for X via provider \'goonpraisal\'. Tritanium price is now cached."</li>
        <li>Open <strong>Manager Core → Pricing Preferences</strong>. The newly-enabled citadel market now appears in the market dropdown for every consumer plugin without the "(disabled)" suffix. Pick it for whichever plugin (Mining Manager / Structure Manager / Buyback Manager) you want using your local hub pricing.</li>
    </ol>',
    'custom_markets_health_title' => 'Adding a custom market',
    'custom_markets_health_table' => '<p>To price a structure your alliance trades at, whether Goonpraisal covers it or not:</p>
    <ol>
        <li>Make sure a director who can dock there is in the <strong>ESI Key Pool</strong>, and that their token has the <code>esi-markets.structure_markets.v1</code> scope.</li>
        <li>Open <strong>Manager Core → Markets → Add Market</strong> and keep <em>A player structure</em>.</li>
        <li>Under <strong>Find it</strong>, type part of the structure\'s name or its system, and pick it from the list. Fortizars and Keepstars are suggested, since they are the structures that can hold a market. The display name, key, system and region fill themselves in from SeAT, and <em>MCPraisal (ESI)</em> is picked: it is the one provider that reads a single structure.</li>
        <li>A structure SeAT hasn\'t seen yet can be typed by its <strong>structure ID</strong> (a 13-digit number, e.g. <code>1049588174021</code>). Pick its system in the box that appears and give the market a name. Save.</li>
        <li>Click <em>Test</em> on the row. A good read reports how many pages and orders it read, and which director it read them as.</li>
    </ol>
    <p>The same search finds Goonpraisal\'s citadel markets by their code (<code>C-J6MT</code>, <code>UALX-3</code>) or region, and with <em>A region\'s public market</em> picked it finds a system or a region by name. Only the providers that can price the place you picked can be chosen: each of the others says why not, and a place already on the list says so. The IDs are under <strong>Show the IDs</strong> if you ever need to type them yourself.</p>',
    'custom_markets_pagination_note' => '<p style="margin-top:10px;"><strong>Performance note:</strong> hub-market refreshes via the ESI region endpoint are batch-parallel (25 types concurrent), with a 30-minute TTL short-circuit so the scheduled cron skips types that already have fresh prices. Goonpraisal and Janice are asked for up to 100 items per request, with a pause between requests (0.75 seconds for Goonpraisal, 2 seconds for Janice) so neither service sees a burst. A structure market read through ESI is read whole, since ESI can\'t filter it by item: one request per 1,000 orders (a 50,000-order Keepstar takes about 50), and that one read prices every item plugins subscribe to there. It is reused for 15 minutes. A page that fails with an ESI error or a timeout is tried twice more, a few seconds apart, before the read gives up. On most installs the full refresh cycle for all enabled markets completes in well under a minute.</p>',

    'pricing_fallback_title' => 'When a provider fails',
    'pricing_fallback_body' => '<p>When a market\'s provider fails a refresh outright (every request fails, or it answers with no prices at all for items it priced before), Manager Core asks a fallback provider for the same market. Pick it under <strong>Settings &rarr; Pricing &rarr; Fallback Provider</strong>: Fuzzwork by default, or MCPraisal, Janice, Goonpraisal or None. When the one you pick is the market\'s own provider, or can\'t price that market, Fuzzwork or MCPraisal is asked instead.</p>
    <ul>
        <li>Citadel markets stand in for each other, never a hub. A structure read through ESI that fails asks Goonpraisal when Goonpraisal tracks its system; a Goonpraisal market that fails reads a structure in the same system that another of your markets reads through ESI.</li>
        <li>Whatever nothing can price keeps its cached price. Nothing writes a zero, and SeAT\'s prices never stand in. An item a provider answers with no price stays unpriced: only a failure gets a stand-in.</li>
        <li>Items a failed request left out are asked for again ten minutes later, once. A refused key or a missing setting isn\'t retried, since asking again can\'t fix it.</li>
        <li>A plugin reading through a provider override gets the same fallback, and Manager Core\'s cached price for that market for anything still missing. Neither is kept as that provider\'s price, so the provider is asked again on the plugin\'s next read.</li>
        <li>Each market\'s row on the <strong>Markets</strong> page says how its own provider did on the last refresh; hover the status for what failed and what stood in. The Watchdog\'s <code>provider_unavailable</code> check reports a market whose provider failed outright.</li>
    </ul>',

    'custom_markets_consume_title' => 'Pointing a plugin at a market',
    'custom_markets_consume_intro' => '<p>Enabling a market in MC just <em>makes it pickable</em> — it doesn\'t change pricing for any consumer plugin. To make Structure Manager\'s Fuel Economics (or Mining Manager\'s appraisal, or Buyback Manager) read from your citadel instead of Jita, point that plugin at the new market via <strong>Pricing Preferences</strong>. Zero plugin code changes — purely admin configuration.</p>',
    'custom_markets_consume_steps' => '<ol>
        <li><strong>Enable the citadel market</strong> (Manager Core → Markets → click the Disabled toggle). Click <em>Test</em> to verify the provider responds.</li>
        <li><strong>Open Pricing Preferences</strong> (Manager Core → Pricing Preferences). Every consumer plugin that has registered with MC appears as one row.</li>
        <li><strong>Switch the market for the plugin you want.</strong> Example: Structure Manager → change market dropdown from <em>Jita (The Forge)</em> to <em>Insmother (C-J6MT)</em>. Save. This flips the <code>admin_overridden</code> flag on so the plugin\'s boot-time default-registration won\'t reset it next restart.</li>
        <li><strong>Verify on the consuming plugin.</strong> Reload Structure Manager → Fuel Economics. The page now reads prices via <code>PricingService::priceForPlugin(\'structure-manager\', $typeId)</code> which resolves to the citadel market\'s configured provider (Goonpraisal), so the row totals reflect what fuel actually costs at your structure (vs Jita import cost).</li>
    </ol>',
    'custom_markets_consume_edge_cases' => '<table style="width:100%; border-collapse:collapse; margin-top:10px; font-size:0.9em;">
        <thead><tr style="background:#23262d; color:#dfe3eb;">
            <th style="padding:6px 10px; text-align:left;">What happens if...</th>
            <th style="padding:6px 10px; text-align:left;">Behavior</th>
        </tr></thead>
        <tbody>
            <tr>
                <td style="padding:6px 10px;">The market is configured but disabled</td>
                <td style="padding:6px 10px;">On-demand appraisals still work (the provider routes regardless of enabled state). The scheduled <code>update-prices</code> cron skips disabled markets — useful to stop spending API budget on markets you\'re not actively using.</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;">The market\'s provider is down (HTTP errors, or no prices at all)</td>
                <td style="padding:6px 10px;">Manager Core asks the <strong>fallback provider</strong> (Settings → Pricing, Fuzzwork unless you pick another) for the same market. A citadel market asks Goonpraisal when Goonpraisal tracks its system, or reads a structure in the same system that another of your markets reads through ESI. Whatever neither can price keeps its cached price in <code>manager_core_market_prices</code>; nothing is ever written as zero. The Markets page shows the failure and what stood in, and the Watchdog\'s <code>provider_unavailable</code> check reports it.</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;">Some requests of a refresh fail</td>
                <td style="padding:6px 10px;">The items those requests carried keep their cached price and are asked for again ten minutes later, once. An item a provider answers with no price is not a failure and is not asked for again.</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;">An item has no price at the configured market</td>
                <td style="padding:6px 10px;">The appraisal flow falls back to Jita and tags the row with a "Jita fallback" badge so the operator understands why. <code>priceForPlugin()</code> returns null for the consumer-plugin path — the calling plugin decides whether to substitute, skip, or warn.</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;">A plugin updates and its boot-time registerDefault changes</td>
                <td style="padding:6px 10px;">Your admin override is preserved (<code>admin_overridden = true</code> flag protects it). Only if you explicitly click <em>Reset to plugin default</em> does the plugin\'s new default take effect.</td>
            </tr>
            <tr>
                <td style="padding:6px 10px;">You want one plugin on a different provider than other plugins reading the same market</td>
                <td style="padding:6px 10px;">Use the <strong>Provider Override</strong> dropdown on the plugin\'s row in Pricing Preferences. Default "Use market\'s provider" reads MC\'s cached prices populated via the per-market routing. Picking a specific provider gives THIS plugin that provider\'s prices, kept for it apart from the market\'s own and refreshed every 4 hours with them. Pricing Preferences won\'t save a provider that can\'t price the market. Example: Mining Manager via Janice for Jita (tax accuracy) while Structure Manager continues through Fuzzwork. Each plugin\'s override is independent. A plugin can also ask for a provider itself, and get that provider\'s prices kept and refreshed for it: see <em>Prices through a provider a plugin names</em> above.</td>
            </tr>
        </tbody>
    </table>',

    'pricing_variants_title' => 'Prices through a provider a plugin names',
    'pricing_variants_body' => '<p>A plugin can ask for an item\'s price at a market through a provider it names, next to the market\'s own price. A market page can show Jita through Janice and through Fuzzwork side by side, say, while every other plugin reading Jita keeps getting Jita\'s own provider. Each plugin asks for what it needs; there is nothing to set up here. A provider you pick for a plugin on <strong>Pricing Preferences</strong> is kept the same way, under that plugin\'s name.</p>
    <ul>
        <li><strong>Kept apart from the market\'s prices.</strong> They are stored in a table of their own, one row per item, market and provider, shared by every plugin that asks for the same three. The market\'s own prices, and every plugin reading them, are not touched.</li>
        <li><strong>Refreshed on the same schedule.</strong> Every 4 hours, one fetch per market and provider, and never more often than the provider allows: half an hour, or an hour for Janice. Through the market\'s own provider, the market\'s own refresh fetches the item once for both. Asking for newer prices in between is open only to a plugin Manager Core lets do so.</li>
        <li><strong>Nothing stands in.</strong> A plugin that names a provider gets that provider\'s price, or its last one with its age. The fallback provider stands in for a market\'s own prices only.</li>
        <li><strong>Only where the provider prices the place.</strong> Fuzzwork and Janice would price anywhere off the five hubs at Jita 4-4, so they are refused at any other market, and MCPraisal reads a structure only for a market set to MCPraisal. Janice still needs its key under Settings.</li>
        <li><strong>Cleaned up after a week.</strong> A price no plugin asks for any more is deleted by the daily cleanup once it is 7 days old.</li>
    </ul>
    <p><strong>Diagnostics &rarr; Subscriptions &rarr; Check Health</strong> lists each market and provider plugins ask for. The Master Test warns about one at a disabled market, one whose provider can\'t price the place or isn\'t set up, and one with no price yet or none newer than two scheduled refreshes.</p>',

    'pricing_provider_override_title' => 'Per-plugin provider override (advanced)',
    'pricing_provider_override_html' => '<p>Each row on the Pricing Preferences page has three editable fields: <strong>Market</strong>, <strong>Price Type</strong>, and <strong>Provider Override</strong>.</p>
    <p>The override exists for the case where you want different consumer plugins to read the same market through different providers. Two real-world scenarios:</p>
    <ul>
        <li><strong>Mining Manager via Janice for Jita.</strong> Tax accuracy: Janice\'s order-book curation often gives a tighter "real" sell price than Fuzzwork\'s aggregate, which matters for tax-due-amount calculations. Other plugins reading Jita don\'t need that fidelity and stay on Fuzzwork.</li>
        <li><strong>Structure Manager Fuel Economics via MCPraisal for prices worked out from CCP\'s own order book</strong> while everything else stays on Fuzzwork.</li>
    </ul>
    <p><strong>How resolution works (4 layers):</strong></p>
    <ol>
        <li>Per-appraisal override (the Appraisal form\'s dropdown) wins for that single appraisal.</li>
        <li>Per-plugin <code>provider_override</code> wins for that plugin\'s reads.</li>
        <li>Per-market <code>provider</code> column on <code>manager_core_markets</code> wins for everyone else.</li>
        <li>Hard-coded <code>fuzzwork</code> fail-safe (only fires if a market row has no provider set, which shouldn\'t happen).</li>
    </ol>
    <p><strong>Kept and refreshed with the market.</strong> MC keeps the override provider\'s prices for the plugin, apart from the market\'s own, and refreshes them every 4 hours with the rest. A read asks the provider only for an item with no kept price, or one older than 8 hours (two missed refreshes), and an item the provider answers with no price is asked for again 15 minutes later at the soonest. Saving an override asks once for the items the plugin already subscribes to at that market, so its first reads find them. Changing the row or resetting it stops keeping prices for the plugin through the old provider.</p>
    <p><strong>Only a provider that can price the market.</strong> Pricing Preferences won\'t save one that can\'t, and greys it out in the dropdown for the market picked: Fuzzwork and Janice would price anywhere off the five hubs at Jita 4-4, and MCPraisal reads a structure only for a market set to MCPraisal. An override saved before this update that can\'t price its market reads the market\'s own prices instead, the row\'s Status says so, and the <strong>Provider overrides</strong> check on Diagnostics warns about it until you change it. Picking the market\'s own provider reads the market\'s prices, which are that provider\'s already.</p>
    <p><strong>When the override provider fails</strong> outright, the fallback provider is asked for the same market, as it would be for the market\'s own provider, and anything still missing comes back at the last price MC has cached for that market. Neither is kept as the override provider\'s price, so the provider is asked again on the next read. An item the override provider answers with no price stays unpriced. A stand-in comes back as the price alone, the lowest sell and the highest buy in every figure, the way Janice answers, so a plugin reading the lowest figure on each side still gets the highest buy.</p>
    <p><strong>SeAT\'s price providers.</strong> :new With <code>seat-prices</code> installed, the dropdown also has <em>SeAT price provider</em>: the providers set up under SeAT\'s Settings, Price Provider Settings, which other SeAT plugins such as the ship replacement one read too. Each gives one price per item, for the market and side it was set up with, and the list says which (<em>Goonpraisal, UALX-3, lowest sell</em>).</p>
    <ul>
        <li><strong>Pick one for sell prices and one for buy prices</strong>, or leave buy on the sell price. With both picked, the <em>AVG</em> price type is halfway between the two, the lowest sell and the highest buy when that is what they were set up for.</li>
        <li><strong>They price their own market</strong>, whatever market the row has. Pick the same market in the row, since that is what stands in when they fail. SeAT\'s providers never stand in for another one.</li>
        <li><strong>Each plugin has its own pick.</strong> The pair under <strong>Settings &rarr; Pricing</strong> is a separate one, for Test Appraisal, the price test on Diagnostics and any market already set to SeAT.</li>
        <li>Editing a provider in seat-prices changes what plugins get from the next refresh. Deleting one leaves them on their last prices: the row says so, and the Watchdog\'s <code>provider_unavailable</code> check reports it.</li>
    </ul>
    <p><strong>Credentials are still global.</strong> One Janice API key per install, configurable in Settings. Override just decides WHICH plugin uses it.</p>',

    // Appraisal System
    'appraisal_title' => 'Test Appraisal',
    'appraisal_intro' => 'A page for checking Manager Core\'s prices by hand: paste items and see what a market and provider give for them. Plugins price through Manager Core on their own, and nothing done here changes what they read.',

    'how_to_appraise_title' => 'How to Create an Appraisal',
    'how_to_appraise_steps' => '<ol>
        <li>Open Test Appraisal from the sidebar</li>
        <li>Paste your items (supports EVE item copy formats)</li>
        <li>Select your preferred market (Jita, Amarr, etc.)</li>
        <li>Adjust the price percentage if needed (default: 100%)</li>
        <li>Choose privacy setting (public or private)</li>
        <li>Click "Appraise" to generate the report</li>
    </ol>',

    'appraisal_features_title' => 'Appraisal Features',
    'appraisal_features_list' => '<ul>
        <li><strong>Multi-format support:</strong> Paste items from inventory, cargo scans, or item lists</li>
        <li><strong>Market selection:</strong> Choose which market to use for pricing</li>
        <li><strong>Price adjustment:</strong> Apply percentage modifiers (e.g., 90% for quick sales)</li>
        <li><strong>Privacy controls:</strong> Make appraisals public or private</li>
        <li><strong>Detailed breakdown:</strong> View individual item prices and totals</li>
        <li><strong>Recent appraisals:</strong> Access your previous appraisals quickly</li>
    </ul>',

    'supported_formats_title' => 'Supported Item Formats',
    'supported_formats_desc' => 'The appraisal system accepts items in the following formats:',
    'format_inventory' => 'Inventory copy (Ctrl+C from EVE)',
    'format_cargo' => 'Cargo scan results',
    'format_contract' => 'Contract item lists',
    'format_simple' => 'Simple item name lists',

    // Plugin Bridge
    'bridge_title' => 'Plugin Bridge Overview',
    'bridge_intro' => 'The Plugin Bridge provides a visual representation of all connected plugins in your SeAT ecosystem.',

    'bridge_features_title' => 'Bridge Features',
    'bridge_features_list' => '<ul>
        <li><strong>Visual ecosystem map:</strong> Circuit-board style view with Manager Core at the center and each detected plugin as a node</li>
        <li><strong>Ecosystem simulation:</strong> The what-if map on its own tab. Click a plugin to see what the rest would lose without it, compatible plugins included</li>
        <li><strong>Status indicators:</strong> Three states — active (integrating), installed (loaded but no integration yet), inactive (not loadable / not installed)</li>
        <li><strong>Capability registry:</strong> Each plugin advertises named functions (e.g. <code>pricing.getPrice</code>, <code>events.subscribe</code>); other plugins call them via <code>PluginBridge::call($capability, $args)</code></li>
        <li><strong>Self-introspection:</strong> The bridge exposes <code>bridge.discoverCapabilities</code> so any plugin can enumerate what is currently callable</li>
        <li><strong>Capability versioning:</strong> Callers can require a minimum version via <code>bridge.requireMinimumVersion</code> for forward-compatible upgrades</li>
        <li><strong>Stale entry pruning:</strong> Capabilities whose owning plugin is no longer loadable are removed automatically on the next discover() pass</li>
        <li><strong>Compatible plugins:</strong> Plugins outside the suite that announce themselves with <code>registerSelf()</code> get their own Compatible Plugins table under the Plugin Registry, with the same state, version and integration columns. Diagnostics lists them on the Plugin Connections tab too</li>
    </ul>',

    'plugin_status_title' => 'Plugin Status Indicators',
    'status_green' => 'Active (green) — installed AND has at least one integration signal: pricing-type subscriptions, EventBus subscriptions, ESI handler registrations, or events published in the last 24h',
    'status_yellow' => 'Installed (yellow) — installed but has not yet integrated with any Manager Core service',
    'status_grey' => 'Inactive (gray) — plugin service-provider class not loadable (not installed via composer, or installation incomplete)',

    'handshake_title' => 'Handshake: a plugin telling Manager Core it is running',
    'handshake_intro' => 'A plugin can announce itself to Manager Core with one line in its service provider\'s <code>boot()</code>. Manager Core then knows which version is running, which Manager Core it needs and what it registered, in pages, scheduled commands and the queue worker, and the Watchdog tells you when a plugin that announced itself stops doing so (<code>plugin_quiet</code>). Guard on the <code>Ecosystem</code> class itself, so the line does nothing beside a Manager Core from before the handshake:',
    'handshake_code' => 'if (class_exists(\\ManagerCore\\Ecosystem::class)) {
    \\ManagerCore\\Ecosystem::announce(\'structure-manager\');
}

// Optional, only for what Manager Core cannot work out itself:
\\ManagerCore\\Ecosystem::announce(\'structure-manager\', [
    \'version\'       => \'2.1.0\', // Composer can\'t name it, as on a path install
    \'requires_core\' => \'1.3.0\', // the minimum depends on what is switched on
]);',
    'handshake_details' => 'Call it every time the plugin boots, not only on some pages, or the plugin reads as gone quiet overnight. Manager Core works out the rest: the installed version from Composer, the oldest Manager Core the plugin needs from the <code>ecosystem.json</code> it ships, and the capabilities it registered, read once every plugin has booted, so where the line sits in <code>boot()</code> makes no difference. The line is also what puts a plugin under <code>bridge_link_broken</code>: a release from before the handshake is never reported by either check. Two things work without it: <code>plugin_needs_newer_core</code> reads the <code>ecosystem.json</code> of any plugin that ships one, and Manager Core records what the queue worker has loaded, from inside the worker, for every plugin. Diagnostics shows all of it on the Plugin Connections tab, under Ecosystem.',

    'compatible_plugins_title' => 'Compatible Plugins',
    'compatible_plugins_desc' => 'A plugin from outside the suite that registers itself with the Plugin Bridge (<code>registerSelf()</code>) gets a Compatible Plugins table of its own on the Plugin Bridge page, under the Plugin Registry: its state, version, integrations, last activity and when it was last seen, with the same expandable details. Diagnostics lists it under Compatible plugins on the Plugin Connections tab, and Test All Plugins covers it. The live ecosystem map and the Plugin Registry list the suite only. The Ecosystem simulation draws up to three of them in its Compatible band, with what each would lose without Manager Core.',

    'connected_plugins_title' => 'Connected Plugins',
    'connected_plugins_desc' => 'The following plugins can integrate with Manager Core:',
    'plugin_mining' => 'Mining Manager: mining ledger, tax bills, theft detection, moon extractions, jackpot detection. Publishes the bill lifecycle (mining.tax_created / tax_paid / tax_overdue / tax_written_off / tax_reopened / invoice_sent), theft incidents opened and closed (mining.theft_detected / theft_resolved), jackpot_detected, mining events and reports, plus the moon-extraction lifecycle (mining.extraction_ready / unstable / expired); consumes structure.alert.* events; uses MC pricing.',
    'plugin_structure' => 'Structure Manager: Upwell + POS fuel tracking, alert ladder (shield/armor/hull/destroyed), timer board, killmail enrichment, and structure doctrine compliance. Publishes cross-plugin events via the EventBus (structure.alert.* plus structure.doctrine.changed, and its Structure Board timers as structure_manager.timer.*), registers an ESI notification handler, and exposes a compliance.getForCorporation Plugin Bridge capability that HR Manager renders on its Corp Health page.',
    'plugin_corp_wallet' => 'Corp Wallet Manager: corp wallet tracking, per-member contribution ledger, ratting tax, milestone ladder. Publishes wallet.* (transaction_detected / balance_low / unusual_recipient_detected) and a member.* family (contribution.stalled / milestone / drop_detected, tax.compliance_dropped), and exposes read-only Plugin Bridge capabilities (ratting.* / contribution.* / wallet.*), including a corp financial summary via wallet.getCorpSummary (balance / income / expense / net + trend). From 3.0.3 it reads Ratting Manager\'s figures for its member and director pages. HR Manager is the main consumer.',
    'plugin_buyback' => 'Buyback Manager: corporation buyback programmes with appraisal keys and contract tracking. A seller appraises on the public page and puts the key in the contract; the contract sync matches it and raises review flags. Prices its appraisals through Manager Core when installed (with a Fuzzwork / Janice fallback chain), publishes the contract lifecycle (buyback.contract.matched / flagged / unmatched / completed / cancelled / expired / nudge) on the EventBus, and owns its Discord webhook delivery.',
    'plugin_blueprint' => 'Blueprint Manager: corp blueprint library, member copy-request workflow, material cost analysis. Publishes blueprint.request.* (created / approved / rejected / fulfilled) and exposes blueprint.getCharacterStats / blueprint.getCorpSummary capabilities, which HR Manager reads for its blueprint-engagement signal.',
    'plugin_hr' => 'HR Manager: recruitment funnel and personnel assessment, the main consumer across the suite. Subscribes to mining.*, Corp Wallet Manager member / wallet events, blueprint.request.*, structure.alert.* and SeAT Broadcast FC events, reads Corp Wallet, Blueprint and Structure Manager capabilities through the Plugin Bridge (including structure doctrine compliance), and publishes its own hr.application.* / hr.player.* events. From 1.0.2 it also takes Ratting Manager\'s ratting.gone_quiet / ratting.departed and reads its ratting figures.',
    'plugin_ratting' => 'Ratting Manager: who rats, where, when, how much they earn and what they kill, with Discord alerts and reports. From 1.0.1 it shares what each character, player and corporation ratted through the Plugin Bridge (ratting.getCharacterSummaries / getPlayerSummary / getCorpRatters / getCorpGoneQuiet) and publishes ratting.gone_quiet / ratting.departed, which HR Manager reads. Corp Wallet Manager reads its figures. 1.0.0 works on its own.',
    'plugin_broadcast' => 'SeAT Broadcast (mattfalahe/seat-discord-pings): fleet broadcast + Discord webhook routing with a planning calendar. Subscribes through the EventBus to Structure Manager timer events and Mining Manager extraction events to populate its fleet calendar, FC opportunities board and pre-timer reminders, and publishes pings.broadcast.sent / pings.formup.scheduled, which HR Manager reads for FC activity.',

    // Artisan Commands
    'commands_title' => 'Artisan Commands Reference',
    'commands_intro' => 'Manager Core provides several artisan commands for maintenance and operations. The scheduler runs the ones that need it, so these are for running something now. On a SeAT Docker install, run them in the front container as shown.',

    'update_prices_cmd_title' => 'Update Market Prices',
    'update_prices_cmd_desc' => 'Fetches the latest market prices from configured markets and writes them into the manager_core_market_prices cache.',
    'update_prices_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:update-prices [--market=KEY] [--types=ID,ID,ID]',
    'update_prices_note' => 'Runs automatically every 4 hours via the scheduler. Manual flags: <code>--market=jita</code> limits to a single market; <code>--types=34,35,36</code> updates only those type IDs (otherwise updates the union of all subscribed types).',

    'cleanup_cmd_title' => 'Clean Up Old Data',
    'cleanup_cmd_desc' => 'Removes old appraisals and price history to maintain database performance.',
    'cleanup_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:cleanup',
    'cleanup_note' => 'Configurable retention periods can be set in the plugin configuration.',

    'cleanup_events_cmd_title' => 'Clean Up Forensic Logs',
    'cleanup_events_cmd_desc' => 'Daily cleanup of three append-only forensic tables: event log, API token usage history, and settings audit log.',
    'cleanup_events_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:cleanup-events',
    'cleanup_events_note' => 'Retention defaults: events 30d, api token usage 30d, settings audit 365d. Override events with --days=N (other tables are tuned via config). Scheduled to run daily at 04:00.',

    'cleanup_stale_cmd_title' => 'Clean Up Stale Subscriptions',
    'cleanup_stale_cmd_desc' => 'Deactivates the event subscriptions of plugins that are no longer installed, so the EventBus stops trying to deliver to them, and marks those plugins inactive in the registry.',
    'cleanup_stale_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:cleanup-stale-subscriptions [--delete] [--dry-run]',
    'cleanup_stale_note' => '<code>--dry-run</code> lists what it would change and changes nothing. <code>--delete</code> deletes the subscriptions instead of deactivating them. Scheduled to run daily at 05:00.',

    'poll_esi_cmd_title' => 'Poll ESI Notifications',
    'poll_esi_cmd_desc' => 'One fast-poll cycle: reads new notifications from directors in the ESI Key Pool and hands them to every plugin that handles them, along with anything the SeAT sweep found.',
    'poll_esi_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:poll-esi-notifications',
    'poll_esi_note' => 'Scheduled every 2 minutes. It dispatches what the sweep found even with nobody in the key pool.',

    'sweep_cmd_title' => 'Sweep SeAT Notifications',
    'sweep_cmd_desc' => 'Copies notifications SeAT stored in the last 2 hours that fast-poll does not have yet into Manager Core\'s table. The next poll dispatches them.',
    'sweep_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:sweep-seat-notifications',
    'sweep_note' => 'Scheduled every minute. It is the safety net for anything fast-poll missed, and the only source when the key pool is empty.',

    'diagnose_cmd_title' => 'Run Diagnostics',
    'diagnose_cmd_desc' => 'Comprehensive system health check covering pricing, subscriptions, plugins, and more.',
    'diagnose_cmd' => 'docker exec -it seat-docker-front-1 php artisan manager-core:diagnose --detailed',
    'diagnose_note' => 'Add --test-esi to test ESI connectivity, --show-prices for cached price samples.',

    // SDE Helpers Section
    'sde_title' => 'SDE Helpers (Type Lookups)',
    'sde_intro' => 'Manager Core provides a centralized, cached SDE (Static Data Export) service for looking up EVE type names, groups, categories, and icons. Other plugins can optionally use this when Manager Core is installed.',
    'sde_methods_title' => 'Available Methods',
    'sde_methods_list' => '<ul>
        <li><strong>typeName($typeId):</strong> Get type name by ID (cached 24h)</li>
        <li><strong>typeInfo($typeId):</strong> Full info: typeName, volume, groupID, categoryID, marketGroupID, portionSize, mass, packagedVolume</li>
        <li><strong>typeVolume($typeId):</strong> Volume shortcut</li>
        <li><strong>typeNames([$ids]):</strong> Batch lookup — single query for cache misses, returns [id => name]</li>
        <li><strong>typeInfoBatch([$ids]):</strong> Batch full-info lookup — same caching as typeNames</li>
        <li><strong>groupName($groupId):</strong> Get group name by ID</li>
        <li><strong>categoryName($catId):</strong> Get category name by ID</li>
        <li><strong>typeGroup($typeId):</strong> Convenience: returns [groupID, groupName]</li>
        <li><strong>typeCategory($typeId):</strong> Convenience: returns [categoryID, categoryName]</li>
        <li><strong>typeIconUrl($typeId, $variation=\'icon\', $size=64):</strong> Generate EVE image server URL</li>
        <li><strong>searchTypes($query, $limit=25):</strong> Search published types by partial name match (briefly cached)</li>
        <li><strong>clearCache():</strong> Best-effort clear (entries expire on TTL too)</li>
    </ul>',
    'sde_usage_title' => 'Usage by Plugins',
    'sde_usage_desc' => 'Plugins can optionally use SDE helpers when Manager Core is installed:',
    'sde_usage_code' => 'if (class_exists(\'ManagerCore\\Services\\SdeService\')) {
    $name = app(\\ManagerCore\\Services\\SdeService::class)->typeName(34);
    // Returns "Tritanium"
}',

    // Formatting Section
    'formatting_title' => 'Formatting Utilities',
    'formatting_intro' => 'Shared ISK, volume, and number formatting for consistent display across all plugins.',
    'formatting_blade_title' => 'Blade Directives',
    'formatting_blade_list' => '<ul>
        <li><strong>@isk($value):</strong> Format ISK with B/M/K suffix (e.g., "1.23B ISK")</li>
        <li><strong>@iskFull($value):</strong> Full precision ISK (e.g., "1,234,567,890.12 ISK")</li>
        <li><strong>@volume($value):</strong> Format volume in m3 (e.g., "45,678.12 m3")</li>
        <li><strong>@eveNumber($value):</strong> Number with thousand separators</li>
        <li><strong>@typeIcon($typeId, $size):</strong> Render type icon with name</li>
    </ul>',
    'formatting_js_title' => 'JavaScript Functions',
    'formatting_js_desc' => 'Include the JS asset in your views for client-side formatting:',
    'formatting_js_code' => '<script src="{{ asset(\'vendor/manager-core/js/eve-formatting.js\') }}"></script>
<script>
    ManagerCore.formatISK(1234567890);  // "1.23B ISK"
    ManagerCore.formatVolume(45678);     // "45,678.00 m3"
    ManagerCore.typeIconUrl(34);         // EVE image URL
</script>',

    // Event Bus Section
    'event_bus_title' => 'Event Bus (Cross-Plugin Events)',
    'event_bus_intro' => 'The Event Bus enables cross-plugin communication via publish/subscribe. Events are broadcast from one plugin and any other plugin can listen. This is the core "ecosystem glue" feature — only useful when 2+ plugins are installed.',
    'event_bus_publishing_title' => 'Publishing Events',
    'event_bus_publishing_desc' => '<strong>Recommended (use \\ManagerCore\\Topics):</strong> Topics owns event names, publisher attribution, idempotency-key composition, and Discord sanitization. Consumer plugins write one line and stay simple:',
    'event_bus_publishing_code' => 'if (class_exists(\\ManagerCore\\Topics::class)) {
    \\ManagerCore\\Topics::publish(\'mining.jackpot_detected\', [
        \'extraction_id\' => $extraction->id,
        \'moon_id\'       => $extraction->moon_id,
        \'corporation_id\'=> $extraction->corporation_id, // for visibility scoping
    ]);
}

// Lower-level alternative when you need full control:
if (class_exists(\\ManagerCore\\Services\\EventBus::class)) {
    app(\\ManagerCore\\Services\\EventBus::class)->publishSanitized(
        \'mining.jackpot_detected\',
        \'mining-manager\',
        [\'moon_id\' => $moonId, \'idempotency_key\' => "jackpot:{$extraction->id}"]
    );
}',
    'event_bus_subscribing_title' => 'Subscribing to Events',
    'event_bus_subscribing_desc' => '<strong>Recommended:</strong> use <code>subscribeHandler()</code> (class-based) — it bypasses the boot-order capability registration race that the legacy capability-based <code>subscribe()</code> can hit. Both support wildcard patterns and queued dispatch.',
    'event_bus_subscribing_code' => '// Class-based handler (recommended)
$eventBus->subscribeHandler(
    \'seat-discord-pings\',
    \'mining.*\',                       // wildcard pattern
    \\YourPlugin\\Handlers\\OnMiningEvent::class,
    \'handle\',                         // method name
    [\'queued\' => true]                 // dispatch via queue
);

// Capability-based (legacy — for plugins that already register a capability)
$eventBus->subscribe(\'hr-manager\', \'buyback.contract.completed\', \'onBuybackCompleted\');',
    'event_bus_patterns_title' => 'Event Naming Convention',
    'event_bus_patterns_list' => '<ul>
        <li><strong>plugin.action:</strong> e.g., mining.tax_created, buyback.contract.completed</li>
        <li><strong>Wildcards:</strong> mining.* matches all mining events</li>
        <li><strong>Sync vs Async:</strong> Set queued: true for async processing</li>
    </ul>',

    // Topics Section
    'topics_title' => '\\ManagerCore\\Topics — One-Line Event Publishing',
    'topics_intro' => 'Topics is the recommended publish API for consumer plugins. It centralizes event names, publisher attribution, idempotency-key composition, and Discord-bound payload sanitization in a single registry inside Manager Core. Consumer plugins write one line per publish call; everything else is owned by MC.',
    'topics_usage_title' => 'Consumer pattern',
    'topics_usage_code' => 'if (class_exists(\\ManagerCore\\Topics::class)) {
    \\ManagerCore\\Topics::publish(\'mining.tax_created\', [
        \'tax_id\'       => $taxId,
        \'character_id\' => $charId,
        \'period\'       => $period,
        \'amount_owed\'  => $amount,
    ]);
}

// Standalone-safe: when Manager Core is not installed, the call site does
// nothing. When MC is installed, Topics looks up the topic in the registry,
// validates required fields are present, composes the idempotency_key from
// a {field}-template, calls EventBus::publishSanitized() with the right
// publisher.',
    'topics_registry_title' => 'Topic registry (currently registered)',
    'topics_registry_intro' => 'Use <code>\\ManagerCore\\Topics::all()</code> at runtime to enumerate all topics. The registered set right now:',
    'topics_registry_list' => '<ul>
        <li><strong>mining.*</strong> (16 topics): tax_created, tax_paid, tax_overdue, tax_written_off, tax_reopened, invoice_sent, theft_detected, theft_resolved, jackpot_detected, session_started/_ended, event_created/_started/_completed, report_generated, moon_extraction_ready</li>
        <li><strong>mining.extraction_*</strong> (3 topics, MM v2.0.1+) — <code>extraction_ready</code>, <code>extraction_unstable</code>, <code>extraction_expired</code>. SeAT Broadcast subscribes to surface mining ops on the FC Opportunities board.</li>
        <li><strong>structure.alert.*</strong> (11 topics)
            <ul>
                <li>Reinforcement timer ladder: <code>shield_reinforced</code>, <code>armor_reinforced</code>, <code>hull_reinforced</code>, <code>destroyed</code>, then <code>destroyed_confirmed</code> once Structure Manager has looked the kill up on zKillboard</li>
                <li>Fuel state transitions: <code>fuel_critical</code>, <code>fuel_recovered</code></li>
                <li>Ownership: <code>transferred</code> :new, with the old and new owner and <code>transferred_at</code>, sent by Structure Manager from 2.0.5. Mining Manager\'s next release closes the extractions on a refinery that left and taxes the mining done there up to the transfer.</li>
                <li>Tactical planning (added 2026-05): <code>anchoring_started</code>, <code>sov_reinforced</code>, <code>entosis_in_progress</code> — each carries a <code>timer_ends_at</code> field so consumers can render planning calendars or schedule pre-timer pings</li>
            </ul>
        </li>
        <li><strong>structure_manager.timer.*</strong> (8 topics): <code>created</code>, <code>updated</code>, <code>dismissed</code>, <code>upcoming_24h</code>, <code>upcoming_6h</code>, <code>upcoming_1h</code>, <code>elapsed</code>, <code>recovered</code>. The Structure Board\'s timers, each event carrying the whole timer. SeAT Broadcast subscribes to put them on its calendar, and Structure Manager\'s pre-timer reminders listen to the upcoming ones.</li>
        <li><strong>wallet.*</strong> (3 topics) — <code>wallet.transaction_detected</code>, <code>wallet.balance_low</code>, and <code>wallet.unusual_recipient_detected</code> (added v1.0.1; HR Manager subscribes for assessment-cache nudges and its audit trail). All published by Corp Wallet Manager.</li>
        <li><strong>member.*</strong> (4 topics) — CWM publishes per-member milestone transitions: <code>member.contribution.stalled</code>, <code>member.contribution.milestone</code>, <code>member.contribution.drop_detected</code> (added v1.0.1), <code>member.tax.compliance_dropped</code>. HR Manager subscribes to all four for its player classifier.</li>
        <li><strong>hr.*</strong> (19 topics) — HR Manager publishes its recruitment funnel (<code>hr.application.*</code>: submitted, accepted, rejected, withdrawn, status_changed, joined_corp), player flags and classification changes (<code>hr.player.*</code>, including <code>milestone_reached</code> when a player crosses a contribution ladder rung counted across alts) and purge notices (<code>hr.purge.reminder</code>, <code>hr.purge.executed</code>).</li>
        <li><strong>blueprint.request.*</strong> (4 topics) — Blueprint Manager publishes a request\'s lifecycle: <code>created</code>, <code>approved</code>, <code>rejected</code> and <code>fulfilled</code>. HR Manager subscribes.</li>
        <li><strong>structure.doctrine.changed</strong> — Structure Manager publishes when a structure-fitting doctrine or a compliance setting changes.</li>
        <li><strong>pings.broadcast.sent</strong> + <strong>pings.formup.scheduled</strong> — SeAT Broadcast publishes these so other plugins can detect "who\'s acting as an active FC" without peeking at Broadcast\'s tables. HR Manager subscribes to both for FC activity.</li>
        <li><strong>buyback.contract.*</strong> (7 topics) — Buyback Manager publishes the contract lifecycle: <code>matched</code>, <code>flagged</code>, <code>unmatched</code>, <code>completed</code>, <code>cancelled</code>, <code>expired</code> and <code>nudge</code>. HR Manager subscribes to <code>buyback.contract.completed</code> to credit the seller.</li>
        <li><strong>pricing.preference_changed</strong> — Manager Core publishes when an operator updates a row in Pricing Preferences. Mining Manager subscribes: on a new market it moves its price subscriptions there and has them fetched straight away, on a new price type it drops the valuations it worked out.</li>
        <li><strong>pricing.market_refreshed</strong> — Manager Core publishes once a refresh has stored prices for a market. <code>plugins</code> names the plugins the refresh was for. Mining Manager subscribes and copies its market\'s prices as soon as they are in, instead of waiting for its own scheduled run.</li>
        <li><strong>pricing.variants_refreshed</strong> — the same for prices a plugin asked for through a provider it named (<code>pricing.subscribeVariants</code>), once per market and provider.</li>
    </ul>',
    'topics_registry_note' => 'Topics that exist in the registry but have no publisher yet are intentional pre-registration — adding a publish call later requires zero MC change. Adding a NEW topic = one entry in <code>Topics::registry()</code>.',
    'topics_extras_title' => 'Idempotency, visibility, sanitization (handled automatically)',
    'topics_extras_list' => '<ul>
        <li><strong>Idempotency:</strong> Topics composes the key from the topic\'s <code>idempotency_template</code> using payload fields. Re-emissions of the same logical event get deduped within MC\'s window (default 1h). Falls back to <code>source_reference</code> or <code>event_id</code> in payload if no template is set.</li>
        <li><strong>Visibility scoping:</strong> include <code>corporation_id</code> and/or <code>role_id</code> in payload to scope an event. Subscribers honor it via <code>EventBus::shouldDeliverToUser($payload, $userContext)</code>.</li>
        <li><strong>Discord sanitization:</strong> Topics calls <code>publishSanitized()</code> internally — string fields are escaped against @everyone / @here / role mentions / triple-backtick code-block injection.</li>
    </ul>',

    // ESI Fast-Poll Section
    'fast_poll_title' => 'ESI Fast-Poll (Shared Notification Detection)',
    'fast_poll_intro' => 'Manager Core polls EVE Online\'s ESI <code>/characters/{id}/notifications/</code> endpoint directly from admin-assigned director characters and shares the results with every plugin that registers handlers. Replaces SeAT\'s native 20-30 minute notification bucket with ~2-minute detection per corp. Reading material below covers the operator-facing details; for the deep architecture (algorithm, scaling math, CCP rate-limit alignment, cascade-retry mechanics) see <a href="https://github.com/MattFalahe/Manager-Core#-esi-fast-poll-deep-dive" target="_blank" rel="noopener">ESI Fast-Poll deep dive in the README</a>.',

    // Same experimental-feature advisory shown on the ESI Key Pool admin
    // page. Mirrored here so operators reading the help docs also see the
    // scale-testing caveat + the "leave some directors unassigned"
    // recommendation + the GitHub-issue ask.
    'fast_poll_experimental_advisory' => '<p>
        <i class="fas fa-flask" style="color: #dc3545; margin-right: 6px;"></i>
        <strong>Experimental feature, please read before adding directors.</strong>
        The shared fast-poll key pool has been thoroughly tested in development and on smaller corporations, where every issue surfaced was resolved and ESI rate-limit headroom was never hit. It has <strong>not yet been tested at the scale of larger alliances</strong> or corporations with dozens of director keys. Treat it as an experimental feature on larger instances.
    </p>
    <p>
        <strong>Recommendation:</strong> do not add EVERY available director to the key pool. Leave a few keys unassigned so SeAT\'s own routine corp-data polling (assets, wallet, members, structures) still has ESI rate-limit headroom if this plugin pushes the corp over the limit. Your corporation data stays up to date even if fast-poll itself gets throttled.
    </p>
    <p>
        If you do hit ESI rate-limit issues on a larger instance, please open a
        <a href="https://github.com/MattFalahe/Manager-Core/issues" target="_blank" rel="noopener">GitHub issue</a>
        with as many details as you can share (pool size, when limits hit, which jobs show errors, anything from the Diagnostics page\'s Master Test). The more context, the better the next iteration can handle scale.
    </p>',

    'fast_poll_how_title' => 'How it works',
    'fast_poll_how_body' => '<ol>
        <li><strong>Every 2 minutes</strong>, MC picks N directors from the shared pool using <strong>per-corp fair LRU rotation</strong> — one least-recently-polled character per corp per cycle, so a corp with 1 director gets the same coverage as a corp with 50.</li>
        <li>N is computed adaptively from the pool: <code>batch = max(corps_count, ceil(pool × 120s / 600s))</code>, clamped to [1, 30]. The 600s aligns with CCP\'s notification endpoint cache TTL.</li>
        <li>Each picked director\'s notifications are deduped against <code>manager_core_esi_notifications</code> by CCP\'s globally-unique <code>notification_id</code>. Anything up to two weeks old is kept, because ESI sometimes serves a notification hours late.</li>
        <li>New rows are dispatched to every plugin that registered a handler for that notification type via <code>EsiNotificationRegistry</code>, as long as the notification is no older than that plugin takes (see <em>Notifications ESI serves late</em> below).</li>
        <li>If the entire batch fails (CCP 5xx burst), MC self-dispatches a cascade retry with DIFFERENT characters within 5 seconds, up to 4 attempts total in 15s.</li>
        <li>A separate sweep <strong>every minute</strong> reads what SeAT stored in its <code>character_notifications</code> table in the last 2 hours, including notifications ESI served SeAT late, and writes any that fast-poll missed (source = <code>seat_fallback</code>), and the next 2-minute cycle dispatches them, with or without directors in the pool — the belt-and-braces safety net.</li>
    </ol>',

    'fast_poll_ages_title' => 'Notifications ESI serves late',
    'fast_poll_ages_body' => '<p>ESI sometimes holds a notification back for hours, so Manager Core keeps anything up to two weeks old. Each plugin\'s handler says how old it takes them: 2 hours unless the plugin asks for more, and 72 hours for moon extraction starts (<code>MoonminingExtractionStarted</code>), since an extraction runs for days. The <strong>Max Age</strong> column under Subscribed Plugins on the ESI Key Pool page shows each plugin\'s.</p>
    <p>What became of each notification at each plugin (handled, queued, failed, or too old, with how late it was) is kept in <code>manager_core_esi_notification_deliveries</code>. These ages apply to notifications CCP sent after the update that brought them in; older ones went out, or didn\'t, under the old 2-hour rule.</p>',

    'fast_poll_pool_title' => 'The Director Key Pool table',
    'fast_poll_pool_body' => '<p>The ESI Key Pool page lists every director in the pool with their character ID, corporation name and ID, status, last poll and how many notifications they found. Filter it by corporation or by status, and show 25, 50, 75 or 100 rows a page or all of them. A line separates one corporation\'s directors from the next. The filters stay as you set them while you pause, resume or remove directors. A corporation SeAT has no record of shows as <code>Corp #&lt;id&gt;</code>.</p>',

    'fast_poll_scale_title' => 'Detection time vs pool composition',
    'fast_poll_scale_intro' => '<p>The interesting question is not "how many directors do I need?" but "how many <strong>corps</strong> are they spread across?" Sov / structure / corp-wide notifications are visible to every director in the relevant corp, so adding more directors of the same corp only adds <em>fault tolerance</em> — not speed.</p>',
    'fast_poll_scale_single_corp_label' => 'Single-corp pool (all directors in one corp/alliance)',
    'fast_poll_scale_single_corp_table' => '<table style="width:100%; border-collapse:collapse; margin-top:6px; font-size:0.9em;">
        <thead><tr style="background:#23262d; color:#dfe3eb;">
            <th style="padding:6px 10px; text-align:left;">Pool size</th>
            <th style="padding:6px 10px; text-align:left;">Batch</th>
            <th style="padding:6px 10px; text-align:left;">Per-corp poll cadence</th>
            <th style="padding:6px 10px; text-align:left;">Detection (shared notifs)</th>
        </tr></thead>
        <tbody>
            <tr><td style="padding:6px 10px;">1 director</td><td style="padding:6px 10px;">1</td><td style="padding:6px 10px;">every 2 min</td><td style="padding:6px 10px;">~2 min avg, ~12 min worst</td></tr>
            <tr><td style="padding:6px 10px;">5 directors</td><td style="padding:6px 10px;">1</td><td style="padding:6px 10px;">every 2 min</td><td style="padding:6px 10px;">~2 min avg, ~12 min worst</td></tr>
            <tr><td style="padding:6px 10px;">25 directors</td><td style="padding:6px 10px;">5</td><td style="padding:6px 10px;">every 2 min</td><td style="padding:6px 10px;">~2 min avg, ~12 min worst</td></tr>
            <tr><td style="padding:6px 10px;">100 directors</td><td style="padding:6px 10px;">20</td><td style="padding:6px 10px;">every 2 min</td><td style="padding:6px 10px;">~2 min avg, ~12 min worst</td></tr>
        </tbody>
    </table>
    <p style="margin-top:4px;"><em>Take-away: adding more single-corp directors gives fault tolerance, not speed. Detection time is bounded by CCP\'s 10-min cache TTL.</em></p>',

    'fast_poll_scale_multi_corp_label' => 'Multi-corp pool (directors from different corps)',
    'fast_poll_scale_multi_corp_table' => '<table style="width:100%; border-collapse:collapse; margin-top:6px; font-size:0.9em;">
        <thead><tr style="background:#23262d; color:#dfe3eb;">
            <th style="padding:6px 10px; text-align:left;">Pool composition</th>
            <th style="padding:6px 10px; text-align:left;">Batch</th>
            <th style="padding:6px 10px; text-align:left;">Per-corp cadence</th>
            <th style="padding:6px 10px; text-align:left;">Detection per corp</th>
        </tr></thead>
        <tbody>
            <tr><td style="padding:6px 10px;">5 chars × 5 corps</td><td style="padding:6px 10px;">5</td><td style="padding:6px 10px;">every 2 min</td><td style="padding:6px 10px;">~2 min avg</td></tr>
            <tr><td style="padding:6px 10px;">10 chars × 10 corps</td><td style="padding:6px 10px;">10</td><td style="padding:6px 10px;">every 2 min</td><td style="padding:6px 10px;">~2 min avg</td></tr>
            <tr><td style="padding:6px 10px;">50 chars × 50 corps</td><td style="padding:6px 10px;">30 (cap)</td><td style="padding:6px 10px;">~3-4 min</td><td style="padding:6px 10px;">~3 min avg</td></tr>
            <tr><td style="padding:6px 10px;">100 chars × 100 corps</td><td style="padding:6px 10px;">30 (cap)</td><td style="padding:6px 10px;">~8 min</td><td style="padding:6px 10px;">~6 min avg</td></tr>
        </tbody>
    </table>
    <p style="margin-top:4px;">The MAX_BATCH=30 safety cap means once you exceed ~30 distinct corps, per-corp cadence grows beyond 2 min — but stays bounded.</p>',

    'fast_poll_ratelimits_title' => 'CCP rate limits — why MC never trips them',
    'fast_poll_ratelimits_body' => '<p>CCP rate-limits per <code>&lt;applicationID&gt;:&lt;characterID&gt;</code> bucket — <strong>each director has its own bucket</strong>. The <code>/notifications/</code> endpoint has a 10-minute cache TTL, so MC\'s adaptive batch ensures each director gets at most one real CCP call per cache window.</p>
    <ul>
        <li>Per character: 6 calls/hour, 12 tokens per 15-min window, <strong>8% of CCP\'s 150-token budget</strong>.</li>
        <li>Aggregate at 500 directors / 500 corps: 3000 calls/hour, but distributed across 500 buckets — each bucket still at 8%.</li>
        <li>The 30-batch cap keeps a single job execution under the 300s timeout even for pathological configurations.</li>
    </ul>
    <p>The "Auto-tuned for your pool" info banner on the ESI Key Pool admin page shows the live numbers — pool size, distinct corps, computed batch, per-corp cadence — recomputed on every page load so it always reflects what the next cron tick will use.</p>',

    'fast_poll_failures_title' => 'Failure handling',
    'fast_poll_failures_body' => '<p>When a director\'s poll fails, MC categorizes the failure and applies an appropriate cooldown:</p>
    <ul>
        <li><strong>Transient auth (401):</strong> SeAT may auto-refresh the token. Cooldown ladder: 30m → 1h → 2h → 4h → ... → 24h cap.</li>
        <li><strong>Terminal auth (no token in SeAT, PermanentInvalidToken):</strong> needs admin action. Cooldown: 7 days.</li>
        <li><strong>Scope missing (403):</strong> token lacks <code>esi-characters.read_notifications.v1</code>. Needs admin re-link. Cooldown: 7 days.</li>
        <li><strong>Rate limited (420):</strong> CCP\'s error-limiter tripped. Cooldown ladder.</li>
        <li><strong>Network (timeout/5xx):</strong> CCP infrastructure transient. Tighter ladder: 10m → 20m → 40m → ... → 24h cap.</li>
    </ul>
    <p>Cooldown begins on the 5th consecutive failure. Any successful poll fully resets the failure count and clears the suspension. Operators can also click <strong>Resume</strong> in the admin UI to clear state manually.</p>',

    'fast_poll_fallback_title' => 'The four-layer detection cascade',
    'fast_poll_fallback_body' => '<ol>
        <li><strong>Fast-poll</strong> (every 2 min): MC\'s adaptive-batch mechanism. Catches ~95% of notifications within 2-5 min.</li>
        <li><strong>Cascade retry</strong> (within 15s of fast-poll failure): on CCP 5xx burst, immediately tries up to 4 batches of different chars without waiting for the next cron tick.</li>
        <li><strong>SeAT-native sweep</strong> (every minute): MC reads SeAT\'s <code>character_notifications</code> directly, dedups against the shared table, writes anything fast-poll missed.</li>
        <li><strong>SeAT-native bucket</strong> (every 20 min): if MC is uninstalled entirely, consumer plugins fall back to SeAT\'s native cadence. Same quality as vanilla SeAT.</li>
    </ol>
    <p>All layers dedup by <code>notification_id</code> so duplicate detection across layers is harmless.</p>',

    'fast_poll_when_title' => 'When you need MC fast-poll vs vanilla SeAT',
    'fast_poll_when_table' => '<table style="width:100%; border-collapse:collapse; margin-top:6px; font-size:0.9em;">
        <thead><tr style="background:#23262d; color:#dfe3eb;">
            <th style="padding:6px 10px; text-align:left;">Scenario</th>
            <th style="padding:6px 10px; text-align:left;">Recommendation</th>
        </tr></thead>
        <tbody>
            <tr><td style="padding:6px 10px;">Casual highsec corp, structure alerts not time-critical</td><td style="padding:6px 10px;">Vanilla SeAT is fine. ~20-30 min detection.</td></tr>
            <tr><td style="padding:6px 10px;">Nullsec/lowsec with structures under regular attack</td><td style="padding:6px 10px;">Install MC + 3-5 directors. ~2 min detection lets defenders form a fleet.</td></tr>
            <tr><td style="padding:6px 10px;">Multi-alliance install</td><td style="padding:6px 10px;">Install MC + 1-2 directors per alliance. Each alliance ~2 min coverage.</td></tr>
            <tr><td style="padding:6px 10px;">Mining ops with extraction-at-risk needs</td><td style="padding:6px 10px;">Install MC + directors from each mining alliance. Mining Manager subscribes to <code>structure.alert.fuel_critical</code> on the EventBus.</td></tr>
        </tbody>
    </table>',

    // Diagnostics web UI section
    'diagnostics_ui_title' => 'Diagnostics Web UI',
    'diagnostics_ui_intro' => 'Manager Core ships a full web-based diagnostics page at <code>/manager-core/diagnostic</code> (sidebar → Manager Core → Diagnostics). Ten tabs cover the most common operator questions without needing to SSH into the server or read logs (the last tab is dedicated to previewing every Watchdog alert format directly in your Discord/Slack channel):',
    'diagnostics_ui_tabs' => '<ul>
        <li><strong>Overview:</strong> price record count, subscriptions, active plugins, event subscriptions, API tokens, current price provider</li>
        <li><strong>Plugin Connections:</strong> per-plugin status (active/installed/inactive), integration breakdown (pricing subs / event subs / ESI handlers / events published 24h / capabilities)</li>
        <li><strong>Price Providers:</strong> live test of the configured provider — fetches real prices for 6 mineral types and reports response time + success rate</li>
        <li><strong>Subscriptions:</strong> currently subscribed type IDs, grouped by plugin and market. <em>Check Health</em> also lists each market and provider plugins ask for prices through by name: who asks, how many items have a price, the newest one and how the last fetch went</li>
        <li><strong>Event Bus:</strong> active subscriptions list, recent events with status, statistics</li>
        <li><strong>Capabilities:</strong> every callable bridge capability across all plugins (uses <code>bridge.discoverCapabilities</code> introspection)</li>
        <li><strong>API Status:</strong> token count, recent usage, rate limit info</li>
        <li><strong>Cache Health:</strong> price cache freshness, subscription health, missing-data detection</li>
        <li><strong>Settings:</strong> live values + source (DB override vs config default) for every Manager Core setting</li>
    </ul>',
    'diagnostics_ui_cli_title' => 'CLI alternative',
    'diagnostics_ui_cli_desc' => 'Most of the same checks are also available from the CLI for unattended monitoring scripts:',
    'diagnostics_ui_cli_commands' => '<ul>
        <li><code>manager-core:diagnose</code> — overall health summary; <code>--detailed</code> adds tables, <code>--test-esi</code> tests connectivity, <code>--show-prices</code> dumps a price sample</li>
        <li><code>manager-core:diagnose-bridge</code> — plugin bridge state, capabilities, registrations</li>
        <li><code>manager-core:diagnose-esi</code> — ESI connectivity + endpoint status</li>
    </ul>',

    // REST API Section
    'api_title' => 'REST API',
    'api_intro' => 'Manager Core provides a token-authenticated REST API for external tools like Discord bots, spreadsheets, and custom dashboards.',
    'api_auth_title' => 'Authentication',
    'api_auth_desc' => 'Generate API tokens from the API Tokens page. Authenticate using any of these methods:',
    'api_auth_methods' => '<ul>
        <li><strong>Header (preferred):</strong> Authorization: Bearer mc_your_token</li>
        <li><strong>Header (alternate):</strong> X-Api-Token: mc_your_token</li>
    </ul>
    <p style="margin-top: 8px; font-size: 0.9em; color: #9ca3af;"><em>Note:</em> query-string token auth (<code>?api_token=...</code>) is NOT supported — tokens in URLs leak to web-server access logs and Referer headers. Always use a header.</p>',
    'api_endpoints_title' => 'Available Endpoints',
    'api_rate_limit_title' => 'Rate Limiting',
    'api_rate_limit_desc' => 'Each token has a configurable rate limit (default: 60 requests/minute). Rate limit info is returned in response headers: X-RateLimit-Limit and X-RateLimit-Remaining.',

    // FAQ
    'frequently_asked' => 'Frequently Asked Questions',

    'faq_q1' => 'Q1: How often are market prices updated?',
    'faq_a1' => 'Market prices are updated automatically by the scheduled task <code>manager-core:update-prices</code>, which runs every 4 hours by default (cron: <code>0 */4 * * *</code>). The interval is editable from the Settings page (Pricing tab → Update Frequency) and the schedule entry is updated live when you save.',

    'faq_q2' => 'Q2: Can I add custom markets?',
    'faq_a2' => 'Yes, two ways. (1) Open <strong>Manager Core → Markets</strong> and click <em>Add Market</em>. Search for the structure by its name, its system or its ID, and pick it; see <em>Markets + Pricing Providers</em> above. (2) For static hub defaults, edit <code>manager-core.config.php</code> under <code>pricing.markets</code>. DB markets take precedence over config defaults.',

    'faq_q3' => 'Q3: Are appraisals stored permanently?',
    'faq_a3' => 'Appraisals are stored in <code>manager_core_appraisals</code> indefinitely by default. To prune old ones, run <code>php artisan manager-core:cleanup</code> (or schedule it). Appraisal retention is intentionally manual so you do not lose audit trails by accident.',

    'faq_q4' => 'Q4: Can I customize price percentages?',
    'faq_a4' => 'Yes — when creating an appraisal, set a percentage modifier. For example, 90% for buyback offers (cover taxes/risk), or 110% for asking prices. The percentage is stored on the appraisal so historical records reflect what you priced at.',

    'faq_q5' => 'Q5: What happens if market data is unavailable?',
    'faq_a5' => 'The pricing service uses the last cached value indefinitely until a fresh fetch succeeds — your appraisals never crash on a transient ESI outage. Failed fetches are written to Laravel logs and shown in the Diagnostics page (Cache Health tab). If the cache is empty for a type at all, the type is reported as missing in the appraisal output.',

    'faq_q6' => 'Q6: How do I integrate a new plugin with Manager Core?',
    'faq_a6' => 'Three integration channels are available, all opt-in: (1) <strong>Pricing:</strong> call <code>PluginBridge::call(\'pricing.subscribe\', [\'plugin\' => \'your-plugin\', \'types\' => [...]])</code> so MC keeps prices fresh for your types. (2) <strong>Event Bus:</strong> publish via <code>\\ManagerCore\\Topics::publish(\'your.topic\', $payload)</code> or subscribe via <code>EventBus::subscribeHandler(...)</code>. (3) <strong>SDE / formatting:</strong> just inject <code>SdeService</code> or use the <code>@isk</code> / <code>@volume</code> Blade directives. Always wrap MC calls in <code>class_exists(\\ManagerCore\\ManagerCore::class)</code> so your plugin still works standalone.',

    'faq_q7' => 'Q7: Where do I see Event Bus traffic and Plugin Bridge state?',
    'faq_a7' => 'Open the <strong>Diagnostics</strong> page from the sidebar (superuser only). The <em>Event Bus</em> tab shows all active subscriptions and recent events with status; the <em>Capabilities</em> tab enumerates every callable bridge capability across all plugins; the <em>Plugin Connections</em> tab gives a per-plugin integration breakdown. CLI equivalent: <code>php artisan manager-core:diagnose-bridge</code>.',

    // Troubleshooting
    'troubleshooting_guide' => 'Troubleshooting Guide',
    'troubleshooting_intro' => 'Common issues and their solutions.',
    'common_issues' => 'Common Issues',

    'issue1_title' => '1. Market Prices Not Updating',
    'issue1_desc' => 'If market prices aren\'t updating:',
    'issue1_solutions' => '<ul>
        <li><strong>Manual update:</strong> Run <code>manager-core:update-prices</code> to test the command directly. If it errors, the message will tell you whether it\'s a provider, schema or scheduler problem.</li>
        <li><strong>Diagnostics → Overview:</strong> Shows providers in use, last update times, and freshness counts — the fastest read on whether prices are stale across all markets or just one.</li>
        <li><strong>Diagnostics → Price Providers:</strong> Live test buttons per provider per market — confirms the upstream is reachable and credentials are valid.</li>
        <li><strong>Diagnostics → Notification Testing:</strong> If MC Watchdog is configured, the <code>price_cron_overdue</code> check will already be alerting you when this happens; preview the alert there.</li>
    </ul>',

    'issue2_title' => '2. Appraisal Returns "No Valid Items"',
    'issue2_desc' => 'If your appraisal fails to process items:',
    'issue2_solutions' => '<ul>
        <li><strong>Format check:</strong> Ensure items are pasted in a supported format</li>
        <li><strong>Item names:</strong> Verify item names are spelled correctly</li>
        <li><strong>Market data:</strong> Ensure market prices have been fetched at least once</li>
        <li><strong>Test with simple items:</strong> Try appraising common items like Tritanium first</li>
    </ul>',

    'issue3_title' => '3. Plugin Bridge Shows Plugins as Inactive or only Installed',
    'issue3_desc' => 'A plugin shows as <em>inactive</em> when its service-provider class is not loadable, and as <em>installed</em> (yellow) when it loads but has not yet integrated with Manager Core (no pricing subscriptions, no event subscriptions, no ESI handlers, no events published in the last 24h):',
    'issue3_solutions' => '<ul>
        <li><strong>Container restart:</strong> SeAT auto-discovers plugins on container restart and runs migrations. Restart the front + worker containers after installing or updating a plugin so its service provider boots.</li>
        <li><strong>No integration yet:</strong> Yellow status is normal for a freshly-installed plugin that has not yet subscribed to a price type or event. Trigger an action in the plugin (e.g. fetch a moon extraction) — status becomes green within a few seconds.</li>
        <li><strong>Diagnostics → Plugin Connections:</strong> Per-plugin integration breakdown — subscriptions, handlers, recent events, capabilities. Shows exactly what MC sees from each plugin.</li>
        <li><strong>Diagnostics → Capabilities:</strong> Enumerates every callable bridge capability across all plugins. Confirms a plugin is registering what you expect.</li>
        <li><strong>CLI fallback:</strong> Run <code>manager-core:diagnose-bridge</code> in the front container for the same per-plugin breakdown.</li>
    </ul>',

    'need_help' => 'Need More Help?',
    'support_message' => 'If you encounter issues not covered here, please open an issue on the GitHub repository with details about your problem, your SeAT version, and any relevant error messages from the logs.',

    // Watchdog section
    'watchdog_title' => 'Watchdog (Meta-Monitoring)',
    'watchdog_intro' => 'Watchdog is Manager Core\'s self-monitoring layer. Every 5 minutes it runs a battery of health checks against MC\'s own subsystems and posts alerts directly to a Discord or Slack webhook. It is <strong>deliberately decoupled from EventBus</strong> — when the bus itself is broken, the bus can\'t reliably announce its own failure, so Watchdog uses a separate HTTP path.',

    'watchdog_why_title' => 'Why this exists',
    'watchdog_why_body' => 'Other plugins in the suite (SeAT Broadcast, Mining Manager, Structure Manager) all depend on EventBus, the price cron, the ESI key pool, or some combination. If any of those silently degrade, you find out by noticing your consumer plugins have stopped working — sometimes days later. Watchdog catches the failure at its source and pings you within 5 minutes.',

    'watchdog_setup_title' => 'Setup',
    'watchdog_setup_body' => '<ol>
        <li>Create a webhook in your tooling channel:
            <ul>
                <li><strong>Discord:</strong> Server settings → Integrations → Webhooks → New Webhook → Copy URL</li>
                <li><strong>Slack:</strong> Apps → Incoming Webhooks → Add to channel → Copy URL</li>
            </ul>
        </li>
        <li>Open <em>Settings → Watchdog</em>, paste the URL, toggle <strong>Enable Watchdog</strong>, save.</li>
        <li>Click <strong>Test webhook</strong>. You should see a sample alert in your channel within a few seconds.</li>
        <li>Optional: adjust <strong>Exclusion Windows</strong> if you have additional maintenance windows beyond EVE\'s daily downtime (default <code>11:00-11:10</code> UTC).</li>
    </ol>',

    'watchdog_checks_title' => 'Checks',
    'watchdog_checks_body' => '<table style="width: 100%; color: #d1d5db; margin-bottom: 1rem;">
        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1);"><th style="padding: 8px; color: #9ca3af;">Check</th><th style="padding: 8px; color: #9ca3af;">Fires when</th></tr>
        <tr><td style="padding: 8px;"><code>eventbus_failures</code></td><td style="padding: 8px;">≥10 EventBus deliveries failed in the last 60 minutes (subscriber capabilities throwing, plugins missing handlers, malformed payloads).</td></tr>
        <tr><td style="padding: 8px;"><code>price_cron_overdue</code></td><td style="padding: 8px;">The scheduled price refresh has not stored a price for more than 2× its interval. Prices a plugin asks for between the scheduled runs do not count. Indicates SeAT scheduler is dead, the update-prices command is throwing, or all providers are unreachable.</td></tr>
        <tr><td style="padding: 8px;"><code>esi_fast_poll_failing</code></td><td style="padding: 8px;">≥80% of enabled ESI key holders have a non-success <code>last_poll_status</code>. CCP outage, every director\'s token expired simultaneously, or pool fully exhausted. Skipped when pool has &lt;3 enabled keys (single-key issues are operator-level).</td></tr>
        <tr><td style="padding: 8px;"><code>esi_fast_poll_quiet</code></td><td style="padding: 8px;">The fast-poll has not reported in for 15 minutes (critical after an hour). The poll records a snapshot every run, so silence means SeAT\'s scheduler, the queue worker or the job itself has stopped, and plugins reading notifications through Manager Core are down to SeAT\'s own slower refresh. Stays quiet on an install where the poll has never run.</td></tr>
        <tr><td style="padding: 8px;"><code>esi_key_pool_unusable</code></td><td style="padding: 8px;">The key pool has nothing it can poll, in the cases <code>esi_fast_poll_failing</code> leaves alone: no eligible key (empty, all turned off, or all suspended) while a plugin has handlers registered, a pool of one or two keys with every key failing, or every key added over an hour ago and never polled.</td></tr>
        <tr><td style="padding: 8px;"><code>provider_unavailable</code></td><td style="padding: 8px;">Any price provider used by an enabled market, set as a plugin\'s provider override, or named by a plugin for its prices at a market, reports <code>isAvailable=false</code>, or Janice turned its last request away (wrong or blocked key, or too many requests) or failed every request of it, or an enabled market\'s own provider failed its last refresh outright (the alert names the market, what failed and what stood in). Typically a missing or refused Janice API key, a SeAT price provider that was deleted, a provider that is down, or a structure no Key Pool director can read. Saving a new Janice key clears the refusal, and the next fetch shows whether Janice takes the new one. A failing Janice is reported once when it starts and once, in green, when it answers again; the rest of this check repeats every hour while it lasts.</td></tr>
        <tr><td style="padding: 8px;"><code>price_fallback_persisting</code></td><td style="padding: 8px;">An enabled market\'s own provider has stored no price for 8 hours while another provider keeps answering for it. The fallback is meant to cover a bad hour; past that, plugins reading the market are served someone else\'s prices and nothing else says so.</td></tr>
        <tr><td style="padding: 8px;"><code>pricing_preference_unserved</code></td><td style="padding: 8px;">A plugin\'s pricing preference points at a market that is turned off or no longer exists, or carries a provider override that cannot price that market. Every read still succeeds, so the plugin quietly shows prices from somewhere other than where you meant. Fix it under Pricing Preferences or on the Markets page.</td></tr>
        <tr><td style="padding: 8px;"><code>plugin_updates_available</code></td><td style="padding: 8px;">Any plugin in the suite has a new tagged release on Packagist that this install hasn\'t picked up yet. Batched alert lists every outdated plugin in one message; clickable title deep-links to MC → Plugin Bridge. <strong>7-day per-(plugin, version) cooldown</strong>, not the standard 1h — same release won\'t spam, but a NEW version cuts the cooldown immediately so you hear about it the next tick.</td></tr>
        <tr><td style="padding: 8px;"><code>plugin_needs_newer_core</code></td><td style="padding: 8px;">An installed plugin\'s <code>ecosystem.json</code> says it needs a newer Manager Core than the one installed. A release that ships no <code>ecosystem.json</code> is never reported. No plugin requires Manager Core in Composer, so nothing else catches this; it matters most on a manual install where one plugin is updated and the rest stay pinned. Once a day per plugin and version pair, and at once when either side changes. On a Manager Core installed from a branch the alert says so, since the code may already be ahead of its version number.</td></tr>
        <tr><td style="padding: 8px;"><code>plugin_quiet</code></td><td style="padding: 8px;">A plugin that announces itself (see the Handshake under Plugin Bridge) has not done so for 2 hours while the same version is still installed, so its boot is failing before it reaches Manager Core. Repeats hourly while it lasts. Said once, in blue, when such a plugin is no longer installed. A plugin that never announces itself is never reported, and nor is one replaced by a build from before the handshake.</td></tr>
        <tr><td style="padding: 8px;"><code>bridge_link_broken</code></td><td style="padding: 8px;">A link between installed plugins is broken: a plugin did not register a capability its manifest says it provides, a plugin calls a capability that the installed plugin it names (or Manager Core) does not have, or the queue worker lacks capabilities the rest of SeAT has, usually because it still runs code from before an update. Only a plugin that announces itself is checked, as the one at fault or as the caller; a release from before the handshake is left alone. A call to a plugin that is not installed is optional and never reported. Once a day per broken link, and at once for a new one.</td></tr>
    </table>',

    'watchdog_dedup_title' => 'Deduplication',
    'watchdog_dedup_body' => 'Each fired alert sets a Redis key with a 1-hour TTL. The same check cannot re-fire within that window even if the condition persists. This prevents the operator getting 12 identical "EventBus failing" pings/hour while they\'re diagnosing. The exceptions keep their own key per item, so a new problem is reported at once while an old one waits: <code>plugin_updates_available</code> waits 7 days per plugin version; <code>plugin_needs_newer_core</code> and <code>bridge_link_broken</code> remind once a day per plugin and version pair or per broken link; <code>plugin_quiet</code> repeats hourly per plugin and says a removed plugin once; and a refused or failing Janice key, which stays that way until someone changes it, is reported once when it starts failing and once when it answers again.',

    'watchdog_exclusion_title' => 'Exclusion windows',
    'watchdog_exclusion_body' => 'EVE Online has a daily downtime at <code>11:00-11:05</code> UTC where ESI returns errors across the board. Without exclusion, the watchdog would fire <code>esi_fast_poll_failing</code> every single day at 11:00. The default <code>11:00-11:10</code> window adds a 5-minute buffer for ESI to come back up. Add comma-separated additional windows for your own maintenance: <code>11:00-11:10, 23:55-00:05</code>.',

    'watchdog_cli_title' => 'CLI invocation',
    'watchdog_cli_body' => '<ul>
        <li><code>docker exec -it seat-docker-front-1 php artisan manager-core:watchdog</code> — run all checks now</li>
        <li><code>docker exec -it seat-docker-front-1 php artisan manager-core:watchdog --dry-run</code> — run checks but skip webhook delivery (just reports what WOULD have fired)</li>
    </ul>',

    'watchdog_limitations_title' => 'Limitations',
    'watchdog_limitations_body' => '<ul>
        <li>Watchdog itself depends on Redis (for dedup) + the SeAT scheduler running its cron. If those are down, Watchdog won\'t fire — but neither will anything else in SeAT, so you\'ll notice via other paths.</li>
        <li>The webhook URL is stored in the <code>manager_core_settings</code> table; treat the table as sensitive in your DB backups.</li>
        <li>Discord/Slack auto-detect by URL pattern. Custom webhooks (Mattermost, generic JSON receivers) are not supported yet — open an issue if you need this.</li>
    </ul>',

    // What's New in v1: the major version as a whole. It never names a point
    // release; those go in Recent changes below it.
    'whats_new_v1_title' => 'What\'s New in v1',
    'whats_new_v1_name' => 'The Foundation Era',
    'whats_new_v1_intro' => 'Version 1 is the hub the rest of the plugin family plugs into. Every plugin works without it. With it, they price items from one set of markets, hear each other\'s events and ask each other for what they know.',
    'whats_new_v1_list' => '<ul>
        <li><strong>One price source for the suite.</strong> The five trade hubs and your citadels, each with its own provider (MCPraisal through ESI, Fuzzwork, Janice or Goonpraisal), refreshed on a schedule. Each plugin picks its market and price type on <strong>Pricing Preferences</strong>, and can read another provider there, SeAT\'s own price providers included.</li>
        <li><strong>Events between plugins.</strong> A plugin publishes what happened (a tax bill, a structure under attack, a blueprint request) and the plugins that care react. The Topic Matrix lists every event, who sends it and who listens.</li>
        <li><strong>The Plugin Bridge.</strong> Plugins ask each other for data by capability name. The Plugin Bridge page shows which plugins are installed, what each has wired and the events flowing now.</li>
        <li><strong>The ESI Key Pool.</strong> Directors you add poll ESI notifications every 2 minutes for every plugin that handles them, with SeAT\'s own notifications swept every minute as the safety net.</li>
        <li><strong>Watchdog and Diagnostics.</strong> Watchdog checks Manager Core\'s own parts every 5 minutes and posts to a Discord or Slack webhook when one stops working. Diagnostics tests each part on demand.</li>
        <li><strong>Appraisals, SDE lookups, ISK formatting and a REST API</strong> for the plugins and tools that need them.</li>
    </ul>',

    // Recent changes: what the latest release changed that an operator can
    // see without reading the changelog. Cleared when the next What's New is
    // written.
    'recent_changes_title' => 'In this update (1.2.2)',
    'recent_changes_name' => 'The Ecosystem Era: Changing Hands',
    'recent_changes_body' => '<p>The changes in this release you will notice without going looking. <a href="https://github.com/MattFalahe/Manager-Core/blob/main/CHANGELOG.MD" target="_blank" rel="noopener">The changelog</a> has the complete record.</p>
    <h5>Prices</h5>
    <ul>
        <li><strong>A plugin can read SeAT\'s own price providers.</strong> With <code>seat-prices</code> installed, <strong>Pricing Preferences</strong> has <em>SeAT price provider</em> in the Provider Override dropdown: pick one for sell prices and one for buy prices from those you set up, each listed with the market and side it prices. Manager Core never found them before. Nothing changes until you pick one, and a market can no longer be set to SeAT.</li>
    </ul>
    <h5>Topics</h5>
    <ul>
        <li><strong>A structure changing hands shows in the Topic Matrix.</strong> Structure Manager 2.0.5 sends <code>structure.alert.transferred</code> when a structure moves to another corporation, with the old and new owner and when. Manager Core now registers it, so it is listed in the Topic Matrix on <strong>Diagnostics &rarr; Event Bus</strong> and in the topic registry here. Mining Manager\'s next release uses it to close the extractions on a refinery that left.</li>
    </ul>
    <h5>Help</h5>
    <ul>
        <li><strong>Key Features shows what Manager Core provides for the other plugins.</strong> Each of those features has a box of its own under <strong>With other plugins</strong>, which names the plugins on this server that use it and turns yellow while none does.</li>
    </ul>',

    // Earlier releases of v1, newest first, each folded on its own.
    'recent_changes_121_summary' => 'Earlier in v1: 1.2.1, The Ecosystem Era: Wiring Check',
    'recent_changes_121_body' => '<h5>Plugins and Watchdog</h5>
    <ul>
        <li><strong>Diagnostics shows how the plugins are wired.</strong> <strong>Diagnostics &rarr; Plugin Connections</strong> has an Ecosystem section: each installed plugin\'s version, the Manager Core it needs, when pages, scheduled commands and the queue worker last heard from it, what the queue worker has loaded, and every broken link between plugins. A plugin starts checking in with its first release that announces itself to Manager Core.</li>
        <li><strong>Seven more Watchdog checks.</strong> Three watch the plugins: one that needs a newer Manager Core, one that has stopped checking in, and a broken link between two. Four watch prices and ESI: a fallback provider still standing in after 8 hours, a pricing preference that can\'t be served, a fast poll that has gone quiet, and a key pool with nothing it can poll. Each has its own toggle under <strong>Settings</strong> and its own sample on Diagnostics. An alert that is information rather than a fault now shows in blue.</li>
        <li><strong>Ratting Manager is listed</strong> on the Plugin Bridge, both ecosystem maps, Diagnostics and Plugins &amp; Ecosystem. Its 1.0.0 works on its own, so it reads as Standalone and says why.</li>
    </ul>
    <h5>Prices</h5>
    <ul>
        <li><strong>Type Subscriptions lists every price a plugin keeps.</strong> A plugin that reads a market through a provider it names, as Buyback Manager does for each corporation, is listed once for each provider, with when each item\'s price was last fetched. Pricing Preferences says which market and provider a plugin keeps its own prices through.</li>
        <li><strong>Appraisal is now Test Appraisal</strong>, in the sidebar and on the page. It is for checking prices by hand and changes nothing a plugin reads.</li>
    </ul>',
    'recent_changes_120_summary' => 'Earlier in v1: 1.2.0, The Ecosystem Era: Unlimited Price Provider Core',
    'recent_changes_120_body' => '<h5>Prices</h5>
    <ul>
        <li><strong>Any plugin, any provider, any market.</strong> A plugin can ask for an item\'s price at a market through a provider it names, kept apart from the market\'s own price, so the same item at the same market can be priced by two providers side by side. Plugins start using it in their own releases. <strong>Diagnostics &rarr; Subscriptions &rarr; Check Health</strong> lists what they ask for, and Help &rarr; Pricing says how it works.</li>
        <li><strong>A provider override on Pricing Preferences reads kept prices.</strong> It asked the provider on every read. Its prices are now kept for the plugin and refreshed every 4 hours, and Pricing Preferences won\'t save a provider that can\'t price the market. An override saved before the update that can\'t reads the market\'s own prices, and its row and Diagnostics say so.</li>
        <li><strong>Disabling a hub stops its refresh.</strong> Disable on Jita, Amarr, Dodixie, Hek or Rens changed the badge and nothing else. A disabled hub is now left alone like any other disabled market, so if a plugin still reads a hub you disabled, enable it again on the <strong>Markets</strong> page. Pricing Preferences marks a disabled market.</li>
        <li><strong>Janice prices Rens, Dodixie and Hek at their own stations</strong>, where it priced them at Jita 4-4, so expect those prices to move from the first refresh after the update.</li>
        <li><strong>Testing a provider no longer changes a market\'s prices.</strong> Test on Diagnostics, or a provider picked on an appraisal, put that provider\'s prices in for every plugin reading the market until the next refresh. They answer the test or the appraisal alone now, MCPraisal included.</li>
        <li><strong>New items get their first price within a minute.</strong> Items a plugin subscribed to within 30 seconds of another subscribe at the same market could wait up to 4 hours for one.</li>
    </ul>
    <h5>Markets</h5>
    <ul>
        <li><strong>The Markets page shows what each provider can do.</strong> Every hub lists the providers that can price it and the ones that can\'t, with the reason when you hover one, and citadel markets are grouped by the provider that prices them.</li>
        <li><strong>Add Market finds the place for you.</strong> Type a structure\'s name, its system or its ID, or a system or region, and pick it from the list: the name, key and IDs fill themselves in, and only a provider that can price the place can be picked, so a market Fuzzwork or Janice would price at Jita 4-4 can\'t be added. A new market\'s key is 32 characters at most, so every plugin can pick it on Pricing Preferences.</li>
    </ul>
    <h5>Plugin Bridge, Watchdog and Help</h5>
    <ul>
        <li><strong>A new ecosystem simulation.</strong> The what-if map on the Plugin Bridge\'s Ecosystem simulation tab and in Help is drawn again with Manager Core as the hub: each plugin of the family has a spoke to it, since everything they send each other goes through it, and a Compatible band shows the plugins from outside the suite that registered with Manager Core on this server. Click Manager Core to see what each would lose.</li>
        <li><strong>Watchdog posts name their figures.</strong> Each figure on a Watchdog alert in Discord or Slack went out under its raw key, such as <code>cron_interval_min</code>. They have readable names now.</li>
        <li><strong>The menu works after a search.</strong> Clearing a search left every section but the open one blank until the page was reloaded.</li>
        <li><strong>Buyback Manager is released</strong>, and Plugins &amp; Ecosystem lists it like the other released plugins.</li>
    </ul>',
    'recent_changes_110_summary' => 'Earlier in v1: 1.1.0, The Ecosystem Era: Market Expansion',
    'recent_changes_110_body' => '<h5>Prices</h5>
    <ul>
        <li><strong>Citadel markets read through ESI.</strong> Any structure a director in your ESI Key Pool can dock at can be a market now: add it on the <strong>Markets</strong> page with its structure ID in the slug field. The director\'s token needs the <code>esi-markets.structure_markets.v1</code> scope. Adding your own markets is back, with Edit and Delete for the ones you add.</li>
        <li><strong>Another provider stands in when one fails.</strong> When a market\'s provider fails a refresh outright, a fallback provider prices the same market: Fuzzwork unless you pick another under <strong>Settings &rarr; Pricing &rarr; Fallback Provider</strong>. Whatever nothing can price keeps its last price. Each market\'s row on the Markets page says how its provider did on the last refresh.</li>
        <li><strong>Hub prices come from the hub.</strong> Fuzzwork priced each hub from its whole region, and Janice never answered for Amarr. Fuzzwork now prices Jita 4-4, Amarr VIII, Dodixie, Hek and Rens from their stations, and Janice prices Amarr, so expect hub prices to move a little from the first refresh after the update.</li>
    </ul>
    <h5>Notifications</h5>
    <ul>
        <li><strong>Late notifications still arrive.</strong> ESI sometimes serves a notification hours late. Manager Core keeps them up to two weeks now, and each plugin says how old it takes them: the ESI Key Pool page shows it in a new <strong>Max Age</strong> column.</li>
        <li><strong>An empty key pool no longer holds notifications back.</strong> With nobody in the ESI Key Pool, or everyone suspended, notifications the sweep found in SeAT never reached the plugins. They do now, so on such an install alerts start arriving that never did.</li>
        <li><strong>The Director Key Pool table</strong> has Character ID and Corporation Name columns, filters by corporation and status, 25 to 100 rows a page or all of them, and a line between corporations.</li>
    </ul>
    <h5>Plugin Bridge, Watchdog and Diagnostics</h5>
    <ul>
        <li><strong>Compatible Plugins.</strong> A plugin from outside the suite that registers itself with Manager Core now shows on the Plugin Bridge page in a Compatible Plugins table, and on Diagnostics under Plugin Connections.</li>
        <li><strong>Janice is reported once.</strong> The Watchdog reported a refused or failing Janice key every hour until someone fixed it. It now reports it once when it starts, and once in green when Janice answers again.</li>
        <li><strong>The ESI key pool check on Diagnostics counts directors that can be polled.</strong> A pool where every director is cooling down after failed polls showed as a pass; it is a warning now, with when the first one comes back.</li>
    </ul>',
];
