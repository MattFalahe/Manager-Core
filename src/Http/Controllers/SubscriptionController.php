<?php

namespace ManagerCore\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Seat\Web\Http\Controllers\Controller;
use ManagerCore\Services\PricingService;
use ManagerCore\Models\MarketPrice;
use ManagerCore\Models\PriceVariant;
use ManagerCore\Models\TypeSubscription;
use ManagerCore\Models\VariantSubscription;
use Seat\Eveapi\Models\Sde\InvType;
use Seat\Eveapi\Models\Sde\InvGroup;
use Seat\Eveapi\Models\Sde\InvCategory;

class SubscriptionController extends Controller
{
    /**
     * Pricing Service
     *
     * @var PricingService
     */
    protected $pricingService;

    /**
     * Constructor
     */
    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * Display subscription management page
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Include disabled markets so existing subscriptions targeting
        // disabled-but-still-defined markets render their market column
        // with the proper name instead of falling back to the raw key.
        $markets = \ManagerCore\Models\Market::getEffectiveMarkets(false);

        $rows = $this->subscriptionRows($markets);
        $subscriptions = $rows->groupBy('market');

        $stats = [
            'total_subscriptions' => $rows->count(),
            'unique_types' => $rows->pluck('type_id')->unique()->count(),
            'plugins' => $rows->pluck('plugin_name')->unique()->count(),
            'markets' => $subscriptions->count(),
        ];

        return view('manager-core::subscriptions.index', compact('markets', 'subscriptions', 'stats'));
    }

    /**
     * Every subscription, for the market's own prices and through a named
     * provider alike, each with the provider it reads through and when that
     * price was last fetched. A plugin that names a provider keeps its items
     * as variants, which a list of the market's own subscriptions never shows.
     */
    protected function subscriptionRows(array $markets): \Illuminate\Support\Collection
    {
        // Looked up once per provider: naming a SeAT choice reads seat-prices' table.
        $labels = [];
        $label = function (string $provider) use (&$labels) {
            return $labels[$provider] ??= PricingService::providerLabel($provider);
        };
        $ownProvider = fn (string $market) => strtolower((string) ($markets[$market]['provider'] ?? 'fuzzwork')) ?: 'fuzzwork';

        $ownFetched = MarketPrice::query()
            ->select('market', 'type_id', DB::raw('MAX(updated_at) AS fetched_at'))
            ->groupBy('market', 'type_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->market . '|' . $row->type_id => $row->fetched_at]);

        $rows = TypeSubscription::with('type')->get()->map(fn (TypeSubscription $sub) => (object) [
            'id' => $sub->id,
            'plugin_name' => (string) $sub->plugin_name,
            'market' => (string) $sub->market,
            'provider' => '',
            'provider_label' => $label($ownProvider((string) $sub->market)),
            'type_id' => (int) $sub->type_id,
            'type_name' => $sub->type->typeName ?? null,
            'priority' => (int) $sub->priority,
            'created_at' => $sub->created_at,
            'fetched_at' => $ownFetched[$sub->market . '|' . $sub->type_id] ?? null,
        ]);

        if (!Schema::hasTable(VariantSubscription::TABLE)) {
            return $this->sortRows($rows);
        }

        $variants = VariantSubscription::all();
        $names = $variants->isEmpty() ? collect() : InvType::whereIn('typeID', $variants->pluck('type_id')->unique()->values())->pluck('typeName', 'typeID');
        $variantFetched = PriceVariant::query()
            ->select('market', 'provider', 'type_id', DB::raw('MAX(updated_at) AS fetched_at'))
            ->groupBy('market', 'provider', 'type_id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->market . '|' . $row->provider . '|' . $row->type_id => $row->fetched_at]);

        foreach ($variants as $sub) {
            $rows->push((object) [
                'id' => null,
                'plugin_name' => (string) $sub->plugin_name,
                'market' => (string) $sub->market,
                'provider' => (string) $sub->provider,
                'provider_label' => $label((string) $sub->provider),
                'type_id' => (int) $sub->type_id,
                'type_name' => $names[$sub->type_id] ?? null,
                'priority' => (int) $sub->priority,
                'created_at' => $sub->created_at,
                'fetched_at' => $variantFetched[$sub->market . '|' . $sub->provider . '|' . $sub->type_id] ?? null,
            ]);
        }

        return $this->sortRows($rows);
    }

    /** By market, plugin, the market's own before a named provider, then item name. */
    protected function sortRows(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        return $rows->sortBy(fn ($row) => sprintf('%s|%s|%d|%s|%s',
            $row->market,
            $row->plugin_name,
            $row->provider === '' ? 0 : 1,
            $row->provider,
            strtolower((string) ($row->type_name ?? ''))
        ))->values();
    }

    /**
     * Subscribe to specific type IDs
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function subscribeTypes(Request $request)
    {
        $request->validate([
            'type_ids' => 'required|string',
            'market' => 'required|string',
            'plugin_name' => 'required|string|max:255',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);

        // Parse type IDs
        $typeIdsInput = $request->input('type_ids');
        $typeIds = array_map('intval', array_filter(preg_split('/[\s,]+/', $typeIdsInput)));

        if (empty($typeIds)) {
            return back()->with('error', 'No valid type IDs provided');
        }

        // Verify all type IDs exist in SDE
        $validTypes = InvType::whereIn('typeID', $typeIds)->pluck('typeID')->toArray();
        $invalidTypes = array_diff($typeIds, $validTypes);

        if (!empty($invalidTypes)) {
            return back()->with('warning', 'Some type IDs were invalid and skipped: ' . implode(', ', $invalidTypes));
        }

        // Subscribe
        $this->pricingService->registerTypes(
            $request->input('plugin_name'),
            $validTypes,
            $request->input('market'),
            $request->input('priority', 5)
        );

        return back()->with('success', 'Successfully subscribed to ' . count($validTypes) . ' type(s)');
    }

    /**
     * Subscribe to entire category
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function subscribeCategory(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer',
            'market' => 'required|string',
            'plugin_name' => 'required|string|max:255',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);

        $categoryId = $request->input('category_id');

        // Get all type IDs in this category
        $typeIds = InvType::join('invGroups', 'invTypes.groupID', '=', 'invGroups.groupID')
            ->where('invGroups.categoryID', $categoryId)
            ->where('invTypes.published', 1)
            ->pluck('invTypes.typeID')
            ->toArray();

        if (empty($typeIds)) {
            return back()->with('error', 'No published types found in this category');
        }

        // Subscribe
        $this->pricingService->registerTypes(
            $request->input('plugin_name'),
            $typeIds,
            $request->input('market'),
            $request->input('priority', 5)
        );

        $category = InvCategory::find($categoryId);
        $categoryName = $category ? $category->categoryName : "Category #{$categoryId}";

        return back()->with('success', "Successfully subscribed to {$categoryName} (" . count($typeIds) . ' types)');
    }

    /**
     * Subscribe to entire group
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function subscribeGroup(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer',
            'market' => 'required|string',
            'plugin_name' => 'required|string|max:255',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);

        $groupId = $request->input('group_id');

        // Get all type IDs in this group
        $typeIds = InvType::where('groupID', $groupId)
            ->where('published', 1)
            ->pluck('typeID')
            ->toArray();

        if (empty($typeIds)) {
            return back()->with('error', 'No published types found in this group');
        }

        // Subscribe
        $this->pricingService->registerTypes(
            $request->input('plugin_name'),
            $typeIds,
            $request->input('market'),
            $request->input('priority', 5)
        );

        $group = InvGroup::find($groupId);
        $groupName = $group ? $group->groupName : "Group #{$groupId}";

        return back()->with('success', "Successfully subscribed to {$groupName} (" . count($typeIds) . ' types)');
    }

    /**
     * Unsubscribe from a type
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function unsubscribe($id)
    {
        $subscription = TypeSubscription::findOrFail($id);

        if ($subscription->isPluginManaged()) {
            $info = $subscription->getPluginInfo();
            return back()->with('error', "Cannot delete — this subscription is managed by {$info['label']}. Unsubscribe from that plugin's settings instead.");
        }

        $subscription->delete();

        return back()->with('success', 'Subscription removed successfully');
    }

    /**
     * Clear all subscriptions for a plugin
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function clearPlugin(Request $request)
    {
        $request->validate([
            'plugin_name' => 'required|string',
        ]);

        $pluginName = $request->input('plugin_name');

        // Block clearing plugin-managed subscriptions
        if (array_key_exists($pluginName, TypeSubscription::PLUGIN_MANAGED)) {
            $info = TypeSubscription::PLUGIN_MANAGED[$pluginName];
            return back()->with('error', "Cannot clear — these subscriptions are managed by {$info['label']}. Change the price provider in that plugin's settings to unsubscribe.");
        }

        $count = TypeSubscription::where('plugin_name', $pluginName)->delete();

        return back()->with('success', "Removed {$count} subscription(s) for plugin: " . $pluginName);
    }

    /**
     * Get categories for AJAX
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCategories()
    {
        $categories = InvCategory::where('published', 1)
            ->orderBy('categoryName')
            ->get(['categoryID', 'categoryName']);

        return response()->json($categories);
    }

    /**
     * Get groups for a category (AJAX)
     *
     * @param int $categoryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGroups($categoryId)
    {
        $groups = InvGroup::where('categoryID', $categoryId)
            ->where('published', 1)
            ->orderBy('groupName')
            ->get(['groupID', 'groupName']);

        return response()->json($groups);
    }
}
