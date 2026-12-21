# Changelog

All notable changes to Manager Core are documented here. Format follows [Keep a Changelog](https://keepachangelog.com); versioning follows [SemVer](https://semver.org).

---

## [1.2.2] - The Ecosystem Era: Changing Hands

*21 December 2026.* Manager Core lists the event Structure Manager sends when a structure changes hands, a plugin can read SeAT's own price providers, and Help shows what Manager Core provides for the other plugins.

**Backwards compatible.** No migration, no config change, and nothing a plugin does today changes. SeAT's price providers stay unused until you pick one. Structure Manager 2.0.5 names 1.2.2 as the oldest Manager Core it works with, so update Manager Core first. On 1.2.1 its transfer events still reach their subscribers, but the Topic Matrix doesn't list them and the Watchdog's `plugin_needs_newer_core` reports Structure Manager.

### 💹 Prices

- **SeAT's price providers work.** The SeAT source never switched on: it looked for a class `seat-prices-core` doesn't have, so it read as not installed with `seat-prices` right there, and Settings had nothing to pick. Manager Core now reads the providers set up in `seat-prices` and asks them for prices.
- **Pick them for a plugin on Pricing Preferences.** Provider Override has SeAT price provider, with one provider for sell prices and one for buy prices, or one for both. Each is listed with what it was set up for, such as "Goonpraisal, UALX-3, lowest sell". The AVG price type is halfway between the two. Their prices are kept for the plugin and refreshed with the market's, like any other override.
- **Settings picks a pair too**, for Test Appraisal, the price test on Diagnostics and a market already set to SeAT. `MANAGER_CORE_SEAT_PRICE_PROVIDER` takes the providers' IDs, `9+8` for sell and buy or `9` for both.
- **A market can no longer be set to SeAT.** Each of its providers prices the market it was set up for, whatever the market in Manager Core. One already set to it stays as it is. SeAT's prices still never stand in for a provider that fails.
- **A provider deleted in `seat-prices` is reported** by the Watchdog's `provider_unavailable` and on the plugin's row, and the plugin keeps its last prices until you pick again.

### 📡 Topics

- **`structure.alert.transferred` is registered.** Structure Manager sends it from 2.0.5 when a structure changes hands, with the old and new owner and the moment of the transfer. It publishes through the EventBus, which delivered the event before it was registered too. Registered, it shows in the Topic Matrix on Diagnostics and in Help's topic registry, and `Topics::publish()` accepts it with `structure_id` and `transferred_at`. One event goes out per structure and moment, however many directors got EVE's notification. Mining Manager already hears it through its `structure.alert.*` subscription, and its next release closes the extractions on a refinery that left and taxes the mining done there up to the transfer.

### 📖 Help

- **Key Features shows what Manager Core provides for the other plugins**, each in a box of its own under With other plugins. The Manager Core box names the plugins of the family this server has. Alerts within minutes names the plugins here that registered for the ESI Key Pool's notifications, One price for the whole suite those that price through Manager Core's markets, and SeAT's own price providers whether `seat-prices` is installed. A box turns yellow while none of its plugins is installed. Manager Core needs none of them, so no box is ever red.
- **What's New covers 1.2.** It pictured version 1 as a whole, under 1.0.0's name. It now pictures what 1.2.0 brought, under its name, and Recent changes keeps 1.2's point releases. The 1.2.0 and 1.1.0 entries left Recent changes, and this changelog keeps both.
- **Help and the README catch up with Ratting Manager.** HR Manager reads its events and figures from 1.0.2 and Corp Wallet Manager reads its figures from 3.0.3, where both still said "next release", and Help's Plugin Bridge section lists Ratting Manager with the other plugins. Key Features calls Test Appraisal by its name.
- **Help and the README say how to support my work.** I'm an EVE Online Partner, and Help's Overview and the README have my creator code for the EVE Online store.

### 🧪 Ecosystem checks

Only the checks every plugin runs on GitHub change here. None of it is installed with the package.

- **Every `Topics::publish()` is checked for the fields its topic requires.** Topics drops an event that lacks one, and only a log line says so. The check follows the topic and the payload through a plugin's own helper methods to where a caller names them, against the Manager Core each install job runs.
- **A new job checks the server most operators run.** It installs the plugin's last release, loads the SDE with `eve:update:sde`, and updates to the pushed commit the way a container restart does. The updated install must end with the same tables, columns and indexes as a fresh one, keep no schedule an earlier release seeded and nothing takes out, and every SDE table and `table.column` the code reads must exist.
- **Every plugin is checked weekly instead of nightly**, on Wednesdays at 06:00 UTC, and whenever Manager Core is tagged, once Packagist lists the tag. The run can also be started by hand against a branch of the checks, to try a change on every plugin before it reaches `dev`.

### 🧪 Tests

- **The tests install Carbon 2 again.** Composer now refuses Carbon 2 over two advisories, both about calls Manager Core never makes. The test install allows those two, and a new test fails if Manager Core ever starts making one of those calls.

---

## [1.2.1] - The Ecosystem Era: Wiring Check

*5 December 2026.* Manager Core watches the wiring between plugins: which Manager Core each one needs, which ones have stopped talking, and which links between them are broken.

**Backwards compatible.** One new table (migration 000021), and nothing in the existing tables changes. No plugin needs updating, and nothing a plugin does today changes. A plugin release from before the handshake is never reported by the new plugin checks: each plugin comes under them with its first release that ships an `ecosystem.json` and announces itself.

### 🤝 Plugins and Manager Core

- **A plugin that needs a newer Manager Core is reported.** A plugin release that ships an `ecosystem.json` names the oldest Manager Core it works with there, and the new Watchdog check `plugin_needs_newer_core` compares it with the one installed. No plugin requires Manager Core in Composer, so nothing caught this before, least of all on a manual install where one plugin is updated and the rest stay pinned. A release that ships no `ecosystem.json` is never reported.
- **The handshake.** A plugin announces itself with one guarded line, `\ManagerCore\Ecosystem::announce('plugin-key')`, and Manager Core records its version, the Manager Core it needs and what it registered, in pages, scheduled commands and the queue worker. `plugin_quiet` says when a plugin that announced itself stops doing so with the same version still installed, and says once when it is no longer installed.
- **Broken links between plugins are reported.** `bridge_link_broken` says when a plugin did not register a capability its manifest says it provides, when a plugin calls a capability the installed plugin it names (or Manager Core) does not have, and when the queue worker lacks capabilities the rest of SeAT has because it still runs code from before an update. Only a plugin that announces itself is checked, as the one at fault or as the caller. Manager Core reads the worker's view from inside the worker, for every plugin, with no change in any of them.
- **Diagnostics > Plugin Connections has an Ecosystem section**: each installed plugin's version, the Manager Core it needs, when each kind of process last heard from it, what the queue worker has loaded, and every broken link.
- **Ratting Manager is listed.** It shows on the Plugin Bridge, both ecosystem maps, Diagnostics and Help's plugin list, and gets update notices like the rest of the family. Its 1.0.0 doesn't connect to Manager Core, so it reads as Standalone and says why. From 1.0.1 it shares its ratting figures through the Plugin Bridge and publishes when a regular ratter goes quiet or a ratter leaves, and the Help map draws its links to HR Manager and Corp Wallet Manager.

### 💹 Prices

- **Appraisal is now Test Appraisal**, with a line saying the page is for checking prices by hand and changes nothing a plugin reads.

### 🛡️ Watchdog

- **Four more checks for prices and ESI.** `price_fallback_persisting` when a market's own provider has stored nothing for 8 hours while the fallback keeps answering; `pricing_preference_unserved` when a plugin's pricing preference points at a market that is off or gone, or an override that can't price it; `esi_fast_poll_quiet` when the fast-poll stops reporting in; `esi_key_pool_unusable` when the key pool has nothing it can poll, in the cases the failure-ratio check leaves alone. Each has its own toggle in Settings and its own sample in Diagnostics, like the rest.
- **A notice is blue.** An alert that is information rather than a fault, such as a plugin no longer installed, no longer shows in the warning colour.

### 🔌 New for plugins

- **`\ManagerCore\Ecosystem::announce()`**, above. Guard it with `class_exists(\ManagerCore\Ecosystem::class)`, so it does nothing beside an older Manager Core.
- **Two Ratting Manager topics.** `ratting.gone_quiet` needs `corporation_id`, `main_id` and `last_tick`; `ratting.departed` needs `corporation_id`, `character_id` and `left_at`. Both are published only by Ratting Manager.
- **`ecosystem.json` ships with the package.** Manager Core reads each installed plugin's copy, so the ecosystem checks now fail a plugin whose `.gitattributes` leaves it out. Manager Core's own did, and no longer does.

### 🐛 Fixes

- **The ESI worker snapshots were never cleaned up**, and grew by about 1,100 rows a day. `manager-core:cleanup-events` keeps 7 days of them now, and always the newest for each job.
- **Type Subscriptions never showed prices kept through a named provider.** A plugin that names its own provider, as Buyback Manager does for each corporation, keeps its items that way, and the page listed only the market's own. Each market now lists every plugin once for each provider it reads through, marked as the market's own price or "Through Janice" and so on, with when each item's price was last fetched.
- **Pricing Preferences made a plugin's own provider look ignored.** Its provider column is an admin's override, so a plugin that picked a provider itself still read "Use market's provider". The row now says which market and provider the plugin keeps prices through, and for how many items.
- **Every process start repeated the same registration work.** SeAT starts a process for every request, every scheduled command and every new queue worker, and each start re-registered every plugin's price types and event subscriptions one row at a time: about 40 reads and 6 identical log lines from Manager Core alone, dozens of times a minute. Now each plugin's price types at a market take one read, its event subscriptions one read for the whole start, and nothing is written or logged unless something changed. The lines about what was registered are written when it changes, and once a day besides.
- **Help's JavaScript example ran instead of showing.** The Formatting section printed its sample code as live HTML, so every visit to Help loaded a script that does not exist and logged an error in the browser console. It shows as text now.

---

## [1.2.0] - The Ecosystem Era: Unlimited Price Provider Core

*1 December 2026.* Any plugin can read any provider's price at any market, side by side with the market's own.

**Backwards compatible.** Two new tables (migrations 000019 and 000020), and nothing in the existing tables changes. Every topic and bridge capability a plugin uses today keeps its arguments and its answer, with a `provider` key added to each side of a price. Two things read differently: a provider override on Pricing Preferences reads prices kept for the plugin, up to 4 hours old like every other price, where it asked the provider on every read, and `pricing.getPreferenceForPlugin` names the market's provider where such an override reads the market's prices.

### 💹 Prices through any provider

- **A plugin names the provider it wants.** `pricing.subscribeVariants` subscribes items at a market through MCPraisal, Janice, Fuzzwork or Goonpraisal, `pricing.getVariantPrices` reads them back in `getPrices`' shape, and `pricing.unsubscribeVariants` drops them. The same item at the same market can have several providers' prices at once, kept apart from the market's own.
- **Fetched on the 4-hour schedule**, never more often than the provider allows, and announced with `pricing.variants_refreshed`. Through the market's own provider, the market's refresh copies them across, so nothing is asked for twice.
- **Nothing stands in.** A provider a plugin named that fails keeps its last price, and no provider is asked about a place it would price at Jita 4-4.
- **Diagnostics** lists what plugins ask for under Subscriptions, Check Health, and the Master Test warns about any that can't be fetched or have gone stale. Prices no plugin subscribes to are deleted a week after their last fetch.

### 🎚️ Provider overrides read kept prices

- **A provider picked for a plugin on Pricing Preferences is kept and refreshed like the rest.** A read asks the provider only for an item with no kept price or one older than 8 hours, and saving an override fetches the plugin's items straight away. The market's own provider, picked as an override, reads the market's prices.
- **Pricing Preferences won't save a provider that can't price the market**, and says why. An override saved before the update that can't reads the market's own prices instead of Jita's, and its Status and Diagnostics say so.
- **`pricing.getPreferenceForPlugin` names the provider that answers**, with a new `override_reads` key for which way an override goes.

### 🗺️ Markets page

- **Every hub shows what each provider can do there**, and citadel markets are grouped by the provider that prices them.
- **Add Market starts with a search.** Type a structure's name, its system or its ID, or a system or region, and the rest fills itself in from SeAT's own tables. Only a provider that can price the place can be picked.

### 🔌 New for plugins

- **`pricing.listMarkets`** lists the markets a plugin can offer, with what each provider can do at each.
- **`pricing.refreshIfOlder`** asks for newer prices between refreshes, through the market's provider or one it names, for a plugin Manager Core lets ask. It fetches only items the plugin subscribes to, and never more often than the provider allows: half an hour, an hour on Janice.
- **`pricing.market_refreshed`** is published once a refresh has stored prices for a market.
- **`pricing.unsubscribeTypes`** takes the items to drop as an optional third argument, and every side of a price names its `provider`.
- **`events.getRecentForPublisher`** says what a plugin published lately, counted by topic and status, with the last few events and no payloads, for its own Diagnostics.
- **Buyback Manager is released**, and Help and the README say so. Its contract topics are registered: `buyback.contract.matched`, `flagged`, `unmatched`, `completed`, `cancelled`, `expired` and `nudge`. The `buyback.completed` placeholder is gone; nothing published it and nothing subscribed to it.
- **`mining.tax_reopened` is registered**, for a mining tax bill that was paid or let off and is open again. `mining.tax_overdue` now also covers a bill that was part paid, which its `part_paid` field says.
- **Structure Manager's timer topics and `structure.alert.destroyed_confirmed` are registered**: `structure_manager.timer.created`, `updated`, `dismissed`, `upcoming_24h`, `upcoming_6h`, `upcoming_1h`, `elapsed` and `recovered`. Structure Manager already sent them straight to the EventBus, and they were delivered; now they are in the registry as well, so the topic list and the contract checks know them.
- **The ecosystem checks** every plugin of the family runs on GitHub live in `ci/ecosystem`: class loading on PHP 8.1 to 8.4, migrations on MariaDB, Blade, and a SeAT install with the plugin's minimum Manager Core, with `dev` and with no Manager Core at all. They are not part of the installed package.

### 🧭 Plugin Bridge and Watchdog

- **The ecosystem simulation is drawn again** with Manager Core as the hub: each plugin of the family has a spoke to it, since everything they send each other goes through it. A Compatible band holds the plugins from outside the suite that registered with Manager Core on your server.
- **Price cron overdue goes by the scheduled refresh itself**, so prices asked for between runs can't hide a schedule that stopped. **Provider unavailable** also counts the providers plugins name for their prices.

### 🐛 Fixes

- **Help's menu showed a blank page after a search** until the page was reloaded.
- **Testing a provider on Diagnostics overwrote the market's prices** for every plugin until the next refresh, and so did picking a provider on an appraisal, or MCPraisal as a plugin's override at a hub. They answer the test, the appraisal or the plugin alone now.
- **A market added on Fuzzwork or Janice was quietly priced at Jita 4-4.** The Markets form refuses one now. Markets already saved that way keep running as they are.
- **Janice priced Rens, Dodixie and Hek at Jita 4-4.** It asks for their own markets (116, 117 and 118) from the first refresh after the update.
- **Disabling a hub did nothing**: the scheduled refresh kept fetching it. **If you disabled a hub and a plugin still reads its prices, enable it again on the Markets page**, or those prices stop updating.
- **A key made from a long structure name couldn't be picked on Pricing Preferences.** A new key is 32 characters at most. Markets you already added keep theirs.
- **Items subscribed within 30 seconds of another subscribe** at the same market could wait up to 4 hours for a price. They are fetched at the end of the 30 seconds now.
- **Reading stored prices took two queries for every type.** It takes one per 1,000 types now.
- **`/pricing/type/{id}` was a server error.** The route is gone.
- **`manager-core:diagnose-esi --show-limits`** showed a blank error budget when ESI sent none, and never warned at 0.
- **Watchdog alerts named their figures by raw keys** on Discord and Slack, such as `last_scheduled_refresh_age_min`. Each has a readable name now.

---

## [1.1.0] - The Ecosystem Era: Market Expansion

*13 November 2026.* Citadel markets read straight from the structure, a fallback provider when one fails, hub prices from the hub itself, and notifications ESI serves late still reaching the plugins.

**Backwards compatible.** One new table (migration 000018) and nothing in the existing tables changes. Plugins built against 1.0.x keep working as they are: the new topics and the `max_age_hours` option are additions a plugin opts into.

### 🏰 Citadel markets read straight from the structure

- **Any structure a director in your ESI Key Pool can dock at can be priced now.** Add a market on the Markets page, keep *Citadel* and *MCPraisal (ESI)*, and put the structure ID in the slug field. The name, system and region are filled in from SeAT. The director's token needs the `esi-markets.structure_markets.v1` scope.
- **One read prices everything.** ESI can't filter a structure's market by item, so Manager Core reads the whole market once, one request per 1,000 orders (a 52,000-order Keepstar is 53 requests), and prices every item plugins subscribe to there from that read. A read is reused for 15 minutes, a failed read keeps the cached prices, and the director who last got in is tried first. An item the structure has no orders for counts as read too, so an appraisal listing one doesn't read the whole market again inside those 15 minutes.
- **An appraisal doesn't wait on a structure read.** When the last read is older than 15 minutes but saw every item the appraisal asks for, the appraisal is priced from it and a new read is queued, once per 15 minutes. Only an item the structure has never been read for is read while the page waits, and if another read of that structure is running, the page takes the cached prices straight away instead of waiting for it. The scheduled refresh still waits for a running read, up to two minutes.
- **Test** on the row does a fresh read and reports the pages, the orders and the director it read them as.
- **Adding custom markets is back** on the Markets page, with Edit and Delete for the markets you add. The seven Goonpraisal markets stay as they are.
- **The Appraisal page** counts MCPraisal as serving these structure markets and custom regional markets, instead of warning about a Jita fallback.
- **The 1.0.0 docs were wrong about ESI.** They said the structure market endpoint returns page 1 for every page on big hubs. It doesn't: the code before 1.0.0 passed the page number in a way the ESI client ignores. The Markets page, the form and Help now describe both ways to price a citadel market.

### 🎉 Compatible Plugins on the Plugin Bridge page

- **Plugins outside the suite now show up.** A plugin that registers itself with `registerSelf()`, like SeAT Timerboard, gets its own Compatible Plugins table under the Plugin Registry: state, version badge, integrations, last activity and last seen, with the same expandable details. The ecosystem map and the Plugin Registry still list the suite only. Until now `registerSelf()` saved the plugin's registry row, but the page never showed it.
- **Diagnostics lists them too,** under Compatible plugins on the Plugin Connections tab, and Test All Plugins covers them.

### 💰 Janice pricing

- **Janice is asked for 100 prices per request.** Manager Core asked Janice for one price per request, so a refresh of a few hundred types was a few hundred requests, and Janice's owner blocks keys for excessive traffic. The type ids now go to Janice's pricer 100 at a time, two seconds apart, and come back with the same prices.
- **A failed request is retried in smaller pieces, a refused key is not.** A server error, a timeout or a rejected request is retried in halves, up to three levels. A 401, 403 or 429 is about the key, so the fetch stops there instead of asking again. A fetch also stops asking after two minutes, so a slow Janice can't hold up a refresh or an appraisal.
- **A market priced by Janice takes its Janice market from the slug field** (`jita` or `amarr`), as the Markets form asks, so a market you add can have any key. A market keyed `jita` or `amarr` works as before without one.
- **A missing price never replaces a cached one.** Anything Janice has no price for, or that a failed request left out, keeps its cached price and its old timestamp.
- **A refused key is reported.** Janice's last answer is kept for the whole install, since one key serves every market and every plugin override. The Watchdog's `provider_unavailable` check names a refused or failing Janice, and now also covers providers used only as a plugin's provider override. Diagnostics, Master Test says the same under Per-market provider config. Saving a new key clears it, and the next fetch shows whether Janice takes the new one.
- **Once when it starts, once when it ends.** A refused key stays refused until someone changes it, so the Watchdog reports a failing Janice once when it starts and once, in green, when Janice answers again, instead of every hour in between. Anything else the `provider_unavailable` check finds still repeats every hour while it lasts, and each alert lists everything wrong at the time.

### 🛟 When a price provider fails

- **A fallback provider stands in.** When a market's provider fails outright (every request fails, or it answers with no prices at all for items it priced before), Manager Core asks a fallback provider for the same market, the way Mining Manager does. Pick it under Settings → Pricing → Fallback Provider: Fuzzwork by default, or MCPraisal, Janice, Goonpraisal or None. When the choice is the market's own provider, or can't price that market, Fuzzwork or MCPraisal is asked instead. Until now a failed refresh left the prices to go stale until the next one.
- **Citadel markets stand in for each other, never a hub.** A structure read through ESI that fails asks Goonpraisal when Goonpraisal tracks its system (C-J6MT, UALX-3 and the rest). A Goonpraisal market that fails reads a structure in the same system that another of your markets reads through ESI.
- **The last price stays when nothing can stand in.** Whatever the fallback can't price keeps its cached price. Nothing writes a zero, and SeAT's prices never stand in. An item a provider answers with no price stays unpriced: only a failure gets a stand-in.
- **Plugins with a provider override get the same.** A plugin reading through an override (Mining Manager through Janice, say) gets the fallback when that provider fails, and Manager Core's cached price for that market for anything still missing. It used to get nothing back. Either one comes back as the price alone, the lowest sell and the highest buy in every figure, the way Janice answers, so the plugin gets the right price whichever figure it reads. Mining Manager 3.0.0 reads the lowest figure on each side, which from a full order book would be the cheapest buy order.
- **Failed requests are asked again.** Items a refresh couldn't fetch because a request failed are fetched again ten minutes later, once. A refused key or a missing setting isn't retried, since asking again can't fix it.
- **A structure read retries a bad page.** A page that fails with an ESI server error, or gets no answer, is read again up to twice, a few seconds apart, instead of throwing away the whole read.
- **You can see it.** Each market's row on the Markets page now says how its own provider did on the last refresh, whichever provider that is: hover the status for what failed and what stood in. The Watchdog's `provider_unavailable` check reports a market whose provider failed its last refresh outright, which also covers a structure market nobody can read.

### 🆕 Topics

- **`mining.theft_resolved`**, when a theft incident closes: resolved or called a false alarm by a director, or taken off the list once nothing was overdue (`status` is `resolved`, `false_alarm` or `removed_paid`). An incident can close, reopen and close again, so its key carries when it closed: `theft_resolved:{incident_id}:{resolved_at}`.
- **`mining.tax_written_off`**, when a director lets a bill off (`status` is `waived` or `exempted`). It carries the same bill fields as the other bill events, with nothing outstanding.
- Mining Manager sends both from 3.0.0, so a plugin that heard about the theft or the bill hears how it ended. The registry grows to **62 entries** (was 60).
- **`structure.doctrine.changed` is keyed on `changed_at` as well**, so a second change to the same doctrine scope within the hour isn't taken for a repeat once Structure Manager publishes it through Topics with that field. Without `changed_at` the key comes out as it did before.

### 📬 Notifications ESI serves late

- **A notification ESI serves late can still reach the plugins that can use it.** ESI sometimes holds a notification back for hours: on my test install 4 of 39 moon extraction starts in two months came more than 2 hours late, one of them 11 hours late. Manager Core dropped anything over 2 hours old, and while fast-poll is on Mining Manager leaves extraction starts to Manager Core, so that one was never announced. Manager Core now keeps notifications up to two weeks old, and each plugin's handler says how old it takes them.
- **2 hours unless a plugin asks for more.** That's what every plugin got before, and it stays the default. Moon extraction starts (`MoonminingExtractionStarted`) get 72 hours unless the plugin asks for something else, since an extraction runs for days. A plugin asks with `max_age_hours` when it registers its handler: one age for all its types, or one per type, up to two weeks. The ESI Key Pool page shows each plugin's in a new Max Age column.
- **Nothing from before the update is sent.** The new ages apply to notifications CCP sent after the update. Anything older goes out, or doesn't, as it would have before.
- **The sweep catches late ones too.** It read what CCP sent in the last 2 hours from SeAT's table. It now reads what SeAT stored in the last 2 hours, so a notification SeAT only got hours late is picked up.
- **What became of each notification at each plugin is recorded** in a new table, `manager_core_esi_notification_deliveries`: handled, queued, failed (with the error), or too old (with how late it was). A notification too old for every plugin stays undispatched, so a plugin reading the `dispatched` flag doesn't count it as delivered.
- One new table (migration 000018). Nothing in the existing tables changes.

### 🔑 ESI Key Pool page

- **The Director Key Pool table** has two new columns, Character ID and Corporation Name (`Corp #<id>` when SeAT has no record of the corporation), filters by corporation and by status, and shows 25, 50, 75 or 100 rows a page, or all of them. A line separates one corporation's directors from the next. The filters, page size and page stay as you set them while you pause, resume or remove directors.
- **The log says who.** A failed poll's warning names the character as well as its ID, and a director with no refresh token in SeAT, or with a token missing the `esi-characters.read_notifications.v1` scope, gets a warning of its own.

### 🐛 Fixes

- **Mining Manager's bill events took a second bill in the same month for a repeat.** `mining.tax_created`, `mining.tax_paid` and `mining.tax_overdue` were keyed on the month and the character. Someone billed twice a month or weekly has two bills in a month, so when both were raised within the hour the second was dropped as a duplicate. They are keyed on the bill now (`tax_created:{tax_id}` and so on) and need `tax_id`, which Mining Manager has sent since 2.0.0.
- **Price history wrote zeros for a side with no orders.** Each refresh wrote the day's buy and sell figures together, so a refresh that found orders on one side only, common on structure markets, wrote a zero over the other side's figure for the day, and a type with no orders at all got a row of zeros. That skewed the price trend (`pricing.getTrend` and the API's trend endpoint). Every provider now records only the side that has a price, and nothing for a type with none.
- **Mining Manager's pricing preference showed Sell and priced nothing.** Mining Manager registers its price type as `average`, which Manager Core didn't know, so the Pricing Preferences page showed Sell on its row and `pricing.priceForPlugin` came back empty for it. `average` and `split` now read as Avg.
- **MCPraisal's buy percentile came from the cheapest buy orders.** Both sides used the 5th percentile, which on the buy side sits among the lowest bids. The buy percentile now sits near the top of the buy orders and the sell percentile near the bottom of the sell orders, as the `pricing.percentiles` config always said and as go-evepraisal does. Only a plugin reading the `percentile` figure from `pricing.getPrice` or `pricing.getPrices` saw the difference.
- **An MCPraisal hub refresh stopped at the first timeout.** A request that timed out came back from the parallel batch as an error rather than an answer, and reading it as one ended the whole refresh of that market. It now counts as a failed request and is asked again later.
- **MCPraisal priced a type from part of its order book** when a later page of it failed, and the best orders could be on the page that didn't come back. The type now keeps its cached price and is asked again later.
- **Test on the Markets page** said a market worked whenever it had any Tritanium price, even an old one. It now goes by how the market's provider did.
- **Goonpraisal waited after its last batch** and not after a failed one. It now waits between batches only.
- **Active Plugins count on Diagnostics.** It showed every active registry row over the size of the suite list, so a self-registered plugin pushed it past the total (8 / 7). Both numbers now cover the same plugins.
- **Plugin Connections tests** now run against a fresh Plugin Bridge scan, as the Plugin Bridge page does. The cached scan is built while Manager Core boots, before the plugins that load after it have registered their ESI handlers, so Mining Manager and Structure Manager tested with no ESI handlers, and a plugin wired only through ESI tested as Standalone.
- **With nobody in the ESI Key Pool, notifications the sweep found never reached the plugins.** The sweep copies notifications from SeAT's own table and leaves them for the 2-minute poll to dispatch, but the poll stopped before dispatching when it had no director to poll, or all of them were suspended. It dispatches every time now, directors or not. Anything left waiting from before the update goes out only if it is less than four hours old, so nothing is sent on hours or days late.
- **The sweep could miss a notification while SeAT held many copies of others.** SeAT stores a notification once for every character that receives it, and the sweep took the 200 newest rows from the last two hours, so copies of a few notifications Manager Core already had could fill that window and leave a new one outside it. The sweep now takes one copy of each notification Manager Core doesn't have yet, up to 200.
- **Janice never priced Amarr.** Manager Core asked Janice for market 1 whenever a market wanted Amarr. In Janice's own list of markets that's The Forge, Jita's whole region, and Janice never answered it: every request ran into the 30-second timeout or came back HTTP 400, so an Amarr market or a plugin override on Janice got the fallback provider's price, or kept its cached one. It asks for Janice's Amarr market (115) now.
- **Fuzzwork priced each hub from its whole region.** A market that wanted Jita got every order in The Forge, Amarr every order in Domain, and so on, so a hub's sell price was the cheapest sell order anywhere in that region, which can sit systems away and well under what the hub itself sells at, and its buy price the highest buy order in the region. On my test install on 8 November, Tritanium at Jita came back 3.50 sell and 3.93 buy, where Jita 4-4 had 4.16 and 3.92. Fuzzwork is asked for each hub's station now: Jita 4-4, Amarr VIII, Dodixie IX Moon 20, Hek VIII Moon 12 and Rens VI Moon 8. A market Fuzzwork can't see, such as a citadel, falls back to Jita 4-4 instead of The Forge.
- Both take effect from the first refresh after the update. Price history for earlier days and appraisals already made keep their figures.
- **Every page load and every command looked up the plugin registry once for each bridge capability.** Each plugin registers its capabilities as it starts, in every process, and each one was saved to its plugin's registry row with a lookup of its own and a debug line: 68 lookups per start on my test install, nearly two thirds of the queries a start ran. Manager Core's own 27 were filed under a name with no registry row, so they never saved and were looked up again on every start. The names are now saved once the start is over, in one query, and only written when a plugin's list changes, with one line saying what was added. At debug level those lines were three quarters of my log.
- **`bridge.discoverCapabilities` and the Capabilities tab on Diagnostics never listed Manager Core's own capabilities.** Both read only the registry, which never had them. They now add what is registered in memory, Manager Core's 27 included.
- **Diagnostics passed the ESI key pool check with every director cooling down.** It counted the enabled directors, so a pool where all of them were suspended after failed polls showed as a pass while fast-poll polled nobody. It counts the directors the rotation can pick now, warns when there are none and says when the first one comes back.
- **Two dialogs could open behind their own backdrop.** The Appraisal page's loading dialog and the ESI Key Pool page's Add Director dialog opened inside the page, where SeAT's layout can stack the backdrop over them. Both open from the page body now, and Add Director gets the dark styling it was meant to have.
- **A plugin that registers itself rewrote its registry row on every start.** SeAT Broadcast calls `registerSelf()` as it starts, and every call wrote the row. It's written at most once a minute now, or straight away when what the plugin registers changes.
- **Diagnostics warned about event-log retention most of the day.** The cleanup runs once a day, and the check counted every row past the 30-day line, so the rows that crossed it since the last run set it off on any install with steady traffic. It warns now only when a row is a full day past the line, which means the cleanup isn't running.
- **The Dashboard page failed to open** once any plugin was installed. It read a field the Plugin Bridge never had. It lists the installed plugins now, each marked Active, Installed or Error.
- **The Pricing page's Recent Price Updates showed 0.00 for every price.** It read Buy and Sell columns that prices aren't stored under. Each row is one side now, with the price a plugin gets for it: the lowest sell or the highest buy.

### 📖 Help and documentation

- **What's New in v1 and Recent changes.** Help's Overview has a What's New in v1 box for the version as a whole, and a Recent changes box for what this release changes on screen, instead of the What's New in v1.0.2 box. What this release adds is marked NEW where Help describes it.
- **Plugins & Ecosystem.** The Plugin Family page is called Plugins & Ecosystem and lists each plugin that uses Manager Core with what it gets from it and whether this server has it, checked when the page opens.
- **Help lists every command.** `cleanup-stale-subscriptions`, `poll-esi-notifications` and `sweep-seat-notifications` were in the README only. Every command shows as it runs on SeAT Docker.
- **HR Manager is released.** Help and the README still described it as in preparation.
- **The README no longer says the structure market endpoint is broken,** and lists citadel markets read through ESI.
- **The SeAT notification sweep runs every minute,** as it has since 1.0.0. Help, the ESI Key Pool page and the ecosystem map said every 10 minutes.
- **Moon extraction topics.** Mining Manager now gives each chunk the mining window its refinery's moon drilling rigs allow: 48 hours, or 72 / 96 hours with a Moon Drilling Stability or Proficiency rig. The `mining.extraction_ready` and `mining.extraction_expired` descriptions in the Topic Matrix no longer say a flat 48h / 50h. The payload is unchanged apart from two new fields Mining Manager adds, `mining_window_hours` and `timer_rig_tier`; `window_closes_at` already carries the right time for each chunk.

### 🧪 Tests

- Unit tests for the price figures, the market Janice and Fuzzwork are asked for at each hub, and the notification ages, a run of the notification registry, how the Plugin Bridge stores capability names and a self-registered plugin's row, when a structure is read inside a page and when from the cached read, when the Watchdog reports Janice, and checks on the source itself: Blade directives closed the way Blade reads them, language keys, migrations named as they should be, every command registered under a name of its own, the docs keeping up with the commands, nothing but the schedule written to SeAT's tables, the notification poll dispatching however it ends and only to the handlers a notification isn't too old for, the poll and the sweep keeping what the ages let in, and the sweep counting notifications rather than copies. They need no SeAT and no database, and run on every push on PHP 8.1 to 8.4.

---

## [1.0.3] - CWM Corp Financial Summary (docs)

Documentation-only patch tracking Corp Wallet Manager v3.1.0's new `wallet.getCorpSummary` Plugin Bridge capability. No MC code or behavior changes: the Plugin Bridge routes capabilities generically and discovers newly-registered ones live, so MC needed nothing beyond keeping its ecosystem docs accurate.

### 📖 Documentation accuracy

- **Connected Plugins (Help) + README plugin table** now report Corp Wallet Manager exposing **16** read-only Plugin Bridge capabilities (was 15), including (v3.1) the corp financial summary `wallet.getCorpSummary` (live wallet balance + income / expense / net + per-month trend). HR Manager (in preparation) consumes it for a Corp Health Economy "financial pulse" strip.

---

## [1.0.2] - Doctrine Compliance Wiring

Patch release on top of v1.0.1. Wires Structure Manager's new structure-doctrine compliance feature into the ecosystem (one new Topic plus the bridge capability) so HR Manager, in preparation, can render per-corp compliance on its Corp Health page once it ships, and brings the Help page's Connected Plugins descriptions in line with each plugin's real Packagist release status (released plugins describe what they do today; not-yet-released plugins are shown as in preparation). Pure additions: one new Topic plus refreshed documentation, with no schema changes and no behavior changes to anything already wired.

### 🆕 New Topic: `structure.doctrine.changed`

Structure Manager now publishes `structure.doctrine.changed` whenever a structure-fitting doctrine (or a compliance setting) changes. The payload carries `scope_type` / `scope_id`, an optional `structure_type_id` + `security_band`, and an `action` (created / updated / deleted / settings). HR Manager (in preparation) will subscribe to invalidate its cached compliance view, then re-pull the full report through the Plugin Bridge capability `structure-manager:compliance.getForCorporation`. Registering it in the Topics registry gives it the same first-class treatment every other event already has: required-field validation, an idempotency template (`structure.doctrine.changed:{scope_type}:{scope_id}:{action}`), and visibility in MC's Topic Matrix and Plugin Bridge tooling. The registry grows to **60 entries** (was 59).

### 📖 Documentation accuracy

- **README plugin table.** The Structure Manager row now lists `structure.doctrine.changed` and the `compliance.getForCorporation` capability; the HR Manager and Buyback Manager rows are marked **In preparation** (not yet released on Packagist, with MC already wired for them) rather than Active.
- **Help: Connected Plugins now track real release status.** The descriptions follow each plugin's Packagist release state instead of a blanket `Future:` stub: the released plugins (Corp Wallet Manager, Blueprint Manager, SeAT Broadcast and the rest) describe what they publish and consume today, while the not-yet-released plugins (Buyback Manager, HR Manager) are shown as in preparation with MC already wired for them. The SeAT Broadcast display name is corrected (was "SeAT Discord Pings"), and the block is em-dash-free with colon separators to match the README table.
- **Interactive ecosystem map.** Added the Structure Manager to HR Manager edge (per-structure doctrine compliance vs alliance fits on Corp Health) so the "what would I lose without X" map reflects the new data flow.

### 📊 By the numbers (delta from v1.0.1)

- **60 Topics** in the registry (was 59): `structure.doctrine.changed` added
- **0 schema changes**: no migrations, no table edits
- **0 behavior changes**: existing subscribers, capabilities and pricing routes all unchanged

### 🚀 Upgrade Instructions

```bash
# mattfalahe/manager-core is already in the SEAT_PLUGINS list from v1.0.0/v1.0.1 (no change needed)

# From /opt/seat-docker, take the stack down + back up:
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml down
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d
```

Container boot pulls v1.0.2 via composer. No new tables or schema changes. After restart: **Diagnostics → Event Bus → Topic Matrix** lists `structure.doctrine.changed`, and **Help → Connected Plugins / Plugin Family** show the refreshed descriptions and the new Structure Manager to HR Manager edge.

### ⚠️ Breaking Changes

**None.** Pure additions. Every existing Topic, subscriber, capability and Plugin Bridge integration works unchanged.

---

## [1.0.1] - Polish Pass

Patch release on top of v1.0.0. Two themes: (1) a major accuracy pass on the Plugin Bridge so the ecosystem map and Plugin Connections tab honestly reflect what's wired to what, and (2) a big Topics registry expansion so every event the suite publishes is first-class (validated, idempotent, visible in MC's tooling). Plus a new Watchdog check, an interactive ecosystem map on the Help page, and a handful of fixes found while auditing the cross-plugin event chain end-to-end. Pure additions — nothing existing changed behavior.

### 🎉 New Watchdog check — `plugin_updates_available`

Fires when any plugin in the suite has a new tagged release on Packagist that this install hasn't picked up yet. Reuses `EcosystemVersionChecker` (the same 6h Packagist cache that powers the Plugin Bridge badges) so there's no extra HTTP load. Only plugins reporting `status='outdated'` trigger the alert; dev branches, Coming Soon, and Packagist-unreachable states stay silent.

| Property | Value |
|---|---|
| Dedup window | **7 days** per (plugin, latest_version), NOT the standard 1h |
| Batched format | ONE Discord/Slack embed lists every fresh outdated plugin, not one ping per plugin |
| Clickable title | Embed title deep-links to MC → Plugin Bridge (uses `embed.url` on Discord, `title_link` on Slack) |
| Severity | `warning` (amber). NOT critical — that stays reserved for "MC is broken now" |
| Settings | Per-check toggle on **Settings → Watchdog**. Enabled by default |
| Diagnostic preview | New "Send sample" button on **Diagnostics → Notification Testing** with a 3-plugin realistic example |

Behavior in practice: Day 0 it sees MM 2.0.0 → 2.0.1 and fires (7-day dedup key set). Days 1-6 silent. Day 7 it reminds if still outdated. Operator upgrades → status becomes `current` → no more pings for that version. A *newer* version (2.0.2) uses a different dedup key so it fires immediately rather than waiting out the 2.0.1 cooldown.

### 🎉 Interactive ecosystem map on the Help page

The Plugin Bridge's circuit-board visual was extracted to a shared partial, enlarged, and turned into an interactive **"what would I lose without X"** map on the Help page's new **Plugin Family** section. Hover any plugin to highlight its connections; family plugins use purple-gradient edges, external/optional plugins sit on the right with yellow edges, and lost connections go red. Each plugin shows its real SeAT sidebar icon (SeAT Broadcast uses the Discord brand mark; Manager Core uses the microchip). A companion **Ecosystem Simulation** tab on the Plugin Bridge page lets you preview the same map. Industry Manager is intentionally omitted from the simulation while it's still in development.

### 🆕 Topics registry expansion — every suite event is now first-class

Before v1.0.1, several plugins published events through the raw `EventBus::publish` path, which skipped the required-field validation, idempotency-key composition, and payload sanitization that `Topics::publish` provides — and left those events invisible to MC's tooling (Plugin Bridge UI, Topics catalog, diagnostics). This release registers the full catalog. The Topics registry grew to **59 entries**. New this version:

| Group | Count | Publisher | Notes |
|---|---|---|---|
| CWM `member.*` milestones | 4 | corp-wallet-manager | `first_payment`, `subscription_resumed`, `subscription_lapsed`, `left` |
| CWM/HR audit gap-closers | 3 | CWM + HR | `member.contribution.drop_detected`, `wallet.unusual_recipient_detected`, `hr.player.milestone_reached` |
| HR Manager lifecycle | 18 | hr-manager | `hr.application.*`, classifier `hr.player.flagged_*` / `recovered` / `*_director`, `hr.purge.*` |
| Blueprint Manager request lifecycle | 4 | blueprint-manager | request created / approved / rejected / fulfilled |

HR's recurring classifier transitions use a `:{detected_at}` idempotency discriminator so a recover-then-re-flag publishes again instead of being deduped forever; the purge reminder is a fixed `hr.purge.reminder` topic with the tier carried in the payload (not a dynamic `hr.purge.reminder_{tier}` topic name). HR's matching switch to `Topics::publish` routes everything through the canonical path. Purely additive — no existing topic changed.

### 🎉 Diagnostics — Topic Matrix

The Event Bus diagnostic tab gained a **Topic Matrix**: the cross-plugin communication graph in one table. For every registered topic it joins the publisher (from the Topics registry), the subscribers (matched against the live subscription table with the same `fnmatch` the EventBus dispatches with), and the last published / last delivered timestamps (from the event log), then classifies each as **flowing** (delivered to a subscriber), **wired, idle** (subscribed but no traffic yet — normal for rare events), **no subscribers** (published but nobody listens), **failing** (published but never delivered), or **dormant** (registered, never published). Worst-first sort so problems surface at the top. Answers "is my ecosystem actually talking?" without cross-referencing two separate lists.

### 🐛 Fixes

**Plugin Bridge state accuracy.** A cluster of fixes so the ecosystem map, Plugin Registry table, Plugin Connections tab, and CLI all agree on each plugin's real state:

- **Outbound-publish channels (the `feeds N` signal).** A plugin that publishes events another plugin subscribes to (Corp Wallet Manager → HR via `member.*`/`wallet.*`, Blueprint → HR via `blueprint.request.*`) was stuck at "Discovered" because those events are rare — no live traffic in 24h — so the inbound-only channel detection missed the wiring. The bridge now counts "does anyone subscribe to what I publish?" as a real channel (computed from actual subscription rows, not hardcoded), so rare-event publishers correctly show **Partial**.
- **Plugin Connections tab trusts the bridge state.** The diagnostic tab had leftover pre-6-state logic that recomputed status as `pricing_subscriptions > 0 ? active : installed`, forcing every non-pricing plugin (CWM, SM, SeAT Broadcast, Blueprint, HR) back to "installed" regardless of how it actually integrated. Removed; the tab now reads the same 6-state model as the registry, with a shared badge helper so labels match exactly.
- **`registerSelf` no longer downgrades a discovered plugin.** SeAT Broadcast is in the hardcoded plugin list AND calls `bridge.registerSelf()` defensively; because it boots after MC, its self-registration overwrote the rich discovered entry with a minimal stateless stub, making it show as a bare "installed" despite being fully wired. `registerSelf` now skips the overwrite when discovery already resolved the plugin.
- **Clearer "standalone" wording.** The standalone reason now explains the plugin is integration-capable but not currently wired (e.g. configured to use its own price provider) and will move to Partial once the integration is enabled — instead of the old terse "not integrating" that read like the plugin was broken.

**corp-wallet-manager `member.*` events were rejected at the publish gate.** The `enforce_publisher_prefix` allow-list granted CWM only the `wallet.` prefix, but CWM publishes both `wallet.*` and `member.*`. `EventBus::publish` rejected every `member.*` publish with `publisher_prefix_not_allowed` before it reached a subscriber, silently breaking HR's wallet-signal subscriptions. Fixed: `corp-wallet-manager => ['wallet.', 'member.']`.

**CWM Plugin Bridge config alignment.** A workaround that special-cased CWM's service-provider FQN with the legacy `Seat\CorpWalletManager\` prefix was reverted now that CWM v3.0.0 matches the suite-wide `CorpWalletManager\` namespace convention. Uniform `class_exists` discovery for all 8 compatible plugins, no maintenance trap.

**Migration idempotency.** The last 6 CREATE migrations gained `Schema::hasTable` guards so the whole 17-file set is safely re-runnable — a partial migration run can be re-applied without "table already exists" errors. No schema change; the resulting tables are identical.

### 📊 By the numbers (delta from v1.0.0)

- **5 Watchdog checks** (was 4) — `plugin_updates_available` joins the existing four
- **59 Topics** in the registry — 29 new entries this version (4 CWM milestones + 3 audit gap-closers + 18 HR lifecycle + 4 Blueprint)
- **Plugin Bridge `feeds N` signal** added — outbound-publish channel detection
- **All 8 compatible plugins** discover uniformly (CWM FQN special-case removed)

### 🚀 Upgrade Instructions

```bash
# Add mattfalahe/manager-core to the SEAT_PLUGINS list in your SeAT-Docker .env (no change needed if already there)

# Then from /opt/seat-docker, take the stack down + back up:
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml down
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d
```

Container boot pulls v1.0.1 via composer. No new tables or schema changes (the existing CREATE migrations just gained `hasTable` guards). After restart: **Settings → Watchdog** has the new `plugin_updates_available` toggle (on by default); **Diagnostics → Notification Testing** has a "Send sample" button for it; **Help → Plugin Family** has the interactive ecosystem map.

### ⚠️ Breaking Changes

**None.** Pure additions. All existing Watchdog checks, EventBus subscribers, Topics, and Plugin Bridge integrations work unchanged.

---

## [1.0.0] - The Foundation Era

**The first stable release.** Everything in the MattFalahe SeAT ecosystem can now route through one shared infrastructure layer: cross-plugin events, centralized market pricing via a multi-provider orchestrator, ESI fast-poll for notification detection, a capability registry for plugin-to-plugin calls, and a unified diagnostics dashboard.

> **Mental model.** Plugins work standalone. Manager Core gives extras.
>
> Every plugin in the ecosystem detects MC at boot via `class_exists` and degrades gracefully when MC is absent. Installing MC alongside unlocks: cross-plugin event publishing/subscribing, centralized pricing for hub + nullsec citadel markets, 2-minute structure event detection (instead of SeAT's 20-30 min native sweep), and a single place to see ecosystem health.

### 🎉 Hub services every consumer plugin can use

| Service | What it provides |
|---|---|
| **Pricing Orchestrator** | Per-market provider routing across 5 sources: MCPraisal (ESI region endpoint), Goonpraisal, Janice, Fuzzwork, SeAT prices-core. Operators pick which upstream powers each market. Per-plugin preferences with admin override. |
| **EventBus** | Publish/subscribe with idempotency dedup, visibility scoping, Discord sanitization, queued or synchronous delivery, wildcard subscription patterns |
| **Topics facade** | One-line cross-plugin publishing — `\ManagerCore\Topics::publish('mining.tax_overdue', [...])`. MC owns name validation, idempotency, sanitization |
| **Plugin Bridge** | Capability registry with runtime registration. Plugins advertise functions, others discover + call them. Worker-registry snapshots for queue debugging |
| **Appraisal System** | go-evepraisal-style parser. Group + category SDE classification on every item. Public + private appraisals with secure tokens. Per-appraisal provider override |
| **SDE Helpers** | Centralized `mapDenormalize` / `invTypes` / `invGroups` lookups with cached results |
| **ESI Fast-Poll** | Shared key-holder pool for `character_notifications` polling. ~2 minute detection vs SeAT's ~20-30 minute native sweep cadence |
| **REST API** | Token-authenticated endpoints for external tools. Per-token rate limits + append-only audit log + hash_version for pepper rollover |
| **Diagnostics UI** | 10-tab web dashboard (overview, master test, plugin connections, providers, subscriptions, event-bus, event trace, capabilities, API status, cache health, settings, notification testing) |
| **Watchdog** | Meta-monitoring of MC's own infrastructure. Cron-driven (every 5min) checks for EventBus delivery failures, price-cron freshness, ESI fast-poll pool health, and provider availability. Posts directly to a Discord or Slack webhook (auto-detected from URL pattern) — deliberately decoupled from EventBus so it still works when the bus itself is down. 1-hour per-check dedup. Configurable exclusion windows (default 11:00-11:10 UTC for EVE daily downtime). Disabled by default; opt in at Settings → Watchdog. |

### 🎉 Pricing: per-market provider routing

Each market row in `manager_core_markets` carries a `provider` column. Operators pick the data source per market:

| Provider | Covers | Auth | Notes |
|---|---|---|---|
| **MCPraisal (ESI)** | Public hub markets (Jita / Amarr / Dodixie / Hek / Rens) | None | Type-filterable ESI region endpoint |
| **Goonpraisal** | Imperium nullsec hubs (C-J6MT, GB-6X5, UALX-3, HY-RWO, O4T-Z5, R-ARKN, GM-0K7) + Jita / Amarr / Dodixie / Universe | None | Free public service, respectful rate limiting + identifying User-Agent enforced |
| **Janice** | Jita + Amarr (more slugs coming) | API key | Operator pastes key in Settings |
| **Fuzzwork** | 5 hub regions | None | Community aggregator. **Default for hub markets** — fast bulk JSON dump, zero ESI quota use |
| **SeAT Price Provider** | Whatever `seat-prices-core` plugin provides | None | Optional |

`PricingService::updatePrices()` resolution order:
1. Explicit per-appraisal override (Appraisal form's "Price Provider" dropdown)
2. **Per-plugin `provider_override`** on `manager_core_pricing_preferences` — added Option B 2026-05-29
3. Per-market `provider` field on `manager_core_markets`
4. Hard-coded `'fuzzwork'` fail-safe inside `PricingService::getPriceProvider`

There is **no "global default provider" setting** in v1.0.0. Per-market routing on the Markets admin page is the single source of truth for which provider serves any given market by default. Each consumer plugin can additionally opt out of that routing for THEIR reads only via the `provider_override` column on their pricing-preference row — letting Mining Manager use Janice for Jita (tax accuracy) while every other plugin reading Jita continues through Fuzzwork. The Settings page exposes credentials for the providers that need them (Janice API key, Goonpraisal contact email, SeAT sub-provider chain) but no longer has a "Default Price Provider" dropdown. Migration `000022` cleans up the orphan `pricing.provider` setting row; migration `000023` adds the `provider_override` column.

### 🎉 Pre-seeded markets (12 total)

Fresh installs ship with **12 markets** ready to use:

- **5 public trade hubs** (enabled by default): Jita, Amarr, Dodixie, Hek, Rens — each on `provider='fuzzwork'`
- **7 Goonpraisal-tracked nullsec hubs** (disabled by default, operators opt in by clicking the enable toggle): Catch (HY-RWO), Esoteria (R-ARKN), Immensea (GM-0K7), Insmother (C-J6MT), Insmother LAWN (GB-6X5), Paragon Soul (O4T-Z5), Tenerifis (UALX-3)

Operators click the Enable toggle on whichever nullsec markets their alliance trades at, click Test to verify the provider responds, then point consumer plugins at the market via **Pricing Preferences**.

### 🎉 Cross-plugin event ecosystem

Topics registry covers 24 event types across 4 plugin families:

- **`mining.*`** (13 topics) — Mining Manager: tax_created/_paid/_overdue, invoice_sent, theft_detected, jackpot_detected, session_started/_ended, event_*, report_generated, moon_extraction_ready
- **`structure.alert.*`** (9 topics) — Structure Manager:
  - Reinforcement timer ladder: shield_reinforced, armor_reinforced, hull_reinforced, destroyed
  - Fuel state transitions: fuel_critical, fuel_recovered
  - Tactical planning: anchoring_started, sov_reinforced, entosis_in_progress (each carries `timer_ends_at`)
- **`wallet.transaction_detected`** — Corp Wallet Manager (publisher TBD)
- **`buyback.completed`** — Buyback Manager (publisher TBD)
- **`pricing.preference_changed`** — Manager Core itself: fired when an operator updates or resets a row in MC's Pricing Preferences UI. Consumer plugins that keep a local price cache (Mining Manager, future Buyback Manager) subscribe to flush the cache + re-fetch immediately rather than waiting for the next scheduled refresh cycle. Boot-time `registerDefault` calls do NOT fire the event — only operator-initiated changes via the controller.

Subscribers honor visibility hints (`corporation_id`, `role_id`) baked into every payload, so a corp-scoped event reaches only directors of that corp by default.

### 🎉 Watchdog (meta-monitoring)

Manager Core ships a dedicated self-monitoring layer that watches MC's own infrastructure and posts alerts directly to a Discord or Slack webhook. **Deliberately decoupled from EventBus** — when the bus itself is broken, the bus can't reliably announce its own failure, so Watchdog uses a separate HTTP path.

| Check | Fires when |
|---|---|
| `eventbus_failures` | ≥10 EventBus delivery failures in the last 60 minutes |
| `price_cron_overdue` | Newest cached price older than 2× the scheduled cron interval |
| `esi_fast_poll_failing` | ≥80% of enabled ESI key holders have a non-success `last_poll_status` (skipped at pool size <3) |
| `provider_unavailable` | Any price provider routing an enabled market reports `isAvailable=false` |
| `plugin_updates_available` | Any plugin in the suite has a new tagged release on Packagist (7-day per-(plugin, version) cooldown so the same release won't spam) |

Key properties:

- **Cron-driven**: `manager-core:watchdog` runs every 5 minutes via `ScheduleSeeder`
- **Auto-detect**: Discord vs Slack from URL pattern (`discord.com/api/webhooks` or `hooks.slack.com/services`)
- **Dedup**: 1-hour Redis key per check — the same condition won't ping 12 times an hour while you're diagnosing
- **Exclusion windows**: comma-separated `HH:MM-HH:MM` UTC ranges, default `11:00-11:10` (EVE daily downtime + buffer); add more for your own maintenance windows
- **Disabled by default**: opt in at **Settings → Watchdog** by saving a webhook URL and toggling the master switch
- **CLI**: `manager-core:watchdog --dry-run` exercises all checks without delivery (reports what WOULD have fired)

A **Notification Testing** tab on the Diagnostics page (10th tab) lets you preview every check's alert format directly in your channel — bypasses dedup + exclusion windows so you can iterate through all four sample alerts back-to-back without manufacturing real failures. One generic Test alert button at the top, one Send Sample button per check.

### 📦 Database schema (17 tables)

Every table prefixed `manager_core_*`. Forward-only migrations using fixed-date prefix per plugin (`2026_01_01_NNNNNN_*`) and named class declarations:

```
001 market_prices
002 price_history
003 type_subscriptions
004 appraisals                  ← includes price_provider column (folded from old 021)
005 appraisal_items
006 plugin_registry
007 settings
008 settings_audit
009 markets                     ← rewritten in pivot: provider/provider_slug columns replace citadel auth fields
010 event_subscriptions
011 event_log
012 api_tokens
013 api_token_usage
014 worker_registry_snapshot
015 esi_key_holders             ← includes suspended_until + failure_category + widened last_poll_status (folded from old 018+019)
016 esi_notifications
017 pricing_preferences         ← includes provider_override column (folded from old 023)
```

**Migration consolidation (pre-v1.0.0 release).** The pre-release work produced 5 ALTER migrations on top of the original CREATE set (000018, 000019, 000021, 000022, 000023, with 000020 already deleted in the Third-Party Provider Pivot). All five have been folded back into their target CREATE migrations and removed from the migrations directory — v1.0.0 ships with a clean 17-file sequence, no ALTERs, no gaps. Operators upgrading from an earlier dev branch need `php artisan migrate:fresh --force` to apply the consolidated set; fresh v1.0.0 installs run all 17 in order with the same end-state schema as the pre-consolidation 22-file path.

### 🚀 Plugin developer surface

- **`\ManagerCore\Topics::publish($topic, $data)`** — one-line event publishing
- **`EventBus::subscribeHandler($plugin, $pattern, $handlerClass, $opts)`** — class-based subscription (bypasses boot-order race vs the legacy capability-based `subscribe()`)
- **`PluginBridge::registerCapability($plugin, $name, $callback)`** — advertise a function for cross-plugin calls
- **`PluginBridge::call($plugin, $capability, $args)`** — invoke a function in another plugin
- **`PricingService::priceForPlugin($pluginKey, $typeId)`** — respects the per-plugin pricing preference (admin-overridable in MC's UI)
- **`PricingPreference::registerDefault($plugin, $market, $priceType)`** — register your plugin's default pricing at boot (respected by `admin_overridden` flag)
- **`SdeService`** — `lookupType()`, `lookupGroup()`, `lookupCategory()`, `lookupIcon()` with built-in cache

All MC services are `class_exists`-guarded for standalone-plugin behavior. If MC is absent, consumer plugins skip the integration silently.

### ⚠️ Architectural rules (the five immutable principles)

1. **MC is the optional hub.** Every plugin works without MC. Installing MC unlocks integration extras
2. **EventBus code lives in MC.** Plugins publish via the Topics facade; no plugin owns EventBus internals
3. **Notify, don't suppress.** No snooze / quiet hours / per-user routing. Channels are permanent; the role-filler rotates
4. **Backwards compatibility is non-negotiable.** Released migration filenames never rename; schema changes are additive via `hasColumn` guards; public service signatures stay stable
5. **Canonical visual design system.** All plugins use the same prefix-namespaced CSS tokens, the `card-dark` chrome primitive, sidebar nav-pills layout

### 🔧 Design notes

- **No direct citadel ESI scrape.** CCP's `/markets/structures/{id}/` endpoint is unreliable on large nullsec hubs — pages 2..N return identical content to page 1, capping reachable orders at ~1000 of ~52,000 regardless of pagination strategy or auth character. We empirically verified this across multiple auth characters before settling on the third-party-provider architecture. Goonpraisal et al. have accumulated their own datasets and serve correct prices for the major nullsec markets.
- **Custom market creation is disabled by default in v1.0.0.** Adding a custom citadel only works when the chosen provider has a slug for the target hub. The 7 pre-seeded Goonpraisal rows are the supported surface; the Add Custom Market button + create/store actions stay dormant until Janice slug expansion + an Adam4EVE provider ship.
- **Hub-market default provider is Fuzzwork**, not MCPraisal. Fuzzwork's bulk JSON dump is faster and uses zero ESI quota. Operators who want fresh CCP-direct data can flip a hub market to MCPraisal via the per-market provider routing.
- **Price update schedule is fixed at every 4 hours** (`0 */4 * * *`). Operator override via Settings would be reverted on every container restart by `ScheduleSeeder`, so the Settings page shows the cron as read-only. On-demand appraisals always fetch fresh prices regardless of cadence.

### 📊 By the numbers

- **17 database tables** with forward-only migrations
- **25 ecosystem events** registered in Topics
- **23 PluginBridge capabilities** for cross-plugin calls
- **8 compatible plugins** detected at boot
- **10 diagnostic tabs** in the web UI (last one previews every Watchdog alert format directly to your channel)
- **5 price providers** (MCPraisal / Goonpraisal / Janice / Fuzzwork / SeAT) + per-appraisal override
- **12 pre-seeded markets** (5 hubs + 7 Goonpraisal citadels)
- **2 fast-poll commands** (`poll-esi-notifications` every 2m, `sweep-seat-notifications` every minute)

### 🐛 Known limitations

- **English-only.** UI strings and help docs live in `src/Resources/lang/en/help.php`. PRs adding other locales welcome
- **Custom markets disabled in v1.0.0.** Operators with hubs Goonpraisal doesn't track currently have no automatic pricing path. Janice slug expansion + Adam4EVE integration are on the roadmap to fill this gap
- **Janice provider needs an API key** from `janice.e-351.com`. Without it, the provider is dormant and the dropdown shows "Janice (not configured)"
- **Goonpraisal asks for an identifying User-Agent.** MC builds one from the plugin maintainer's email by default (`mattfalahe@gmail.com`); operators are encouraged to override with their own contact email via Settings
- **Help editor is filesystem-only.** Admins who want to customize help text need filesystem access + container rebuild

### 🚀 Upgrade recipe (Docker)

```bash
# Add mattfalahe/manager-core to the SEAT_PLUGINS list in your SeAT-Docker .env

# Then from /opt/seat-docker, take the stack down + back up:
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml down
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d
```

Container boot pulls the plugin via composer, runs migrations, and re-seeds schedules automatically. After restart, visit **Manager Core → Diagnostics → Master Test** to confirm everything's healthy, then **Manager Core → Markets** to enable any nullsec citadel markets your alliance uses, then **Manager Core → Pricing Preferences** to point each consumer plugin at its preferred market.

---

[1.0.0]: https://github.com/MattFalahe/Manager-Core/releases/tag/v1.0.0
