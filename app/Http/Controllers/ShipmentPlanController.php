<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Customer;
use App\Models\ShipmentPlan;
use App\Models\ShipmentPlanItem;
use App\Models\ShipmentPlanItemCustomer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShipmentPlanController extends Controller
{
    public function index()
    {
        $shipmentPlans  = ShipmentPlan::latest()->paginate(20);

        return view('shipment_plans.index', compact('shipmentPlans'));
    }

    public function create()
    {
        $branchId = null;
        $items = Item::whereHas('branchStocks', function ($query) use ($branchId) {
            $query->where('qty', '>', 0);
        })
            ->orderBy('item_code')
            ->get();

        $customers = Customer::orderBy('name')->get();

        return view('shipment_plans.create', compact('items', 'customers'));
    }

    public function store(Request $request)
    {
        // STEP 1 - Select items and existing customers
        if ($request->step == 1) {

            $request->validate([
                'selected_items' => 'required|array|min:1',
                'selected_items.*' => 'required|exists:items,id',
                'selected_customers' => 'nullable|array',
                'selected_customers.*' => 'exists:customers,id',
            ]);

            $selectedItems = array_map('intval', $request->selected_items);

            $stocks = DB::table('purchase_items')
                ->select('item_id', DB::raw('SUM(remaining_qty) as stock_qty'))
                ->whereIn('item_id', $selectedItems)
                ->groupBy('item_id')
                ->pluck('stock_qty', 'item_id');

            $items = Item::whereIn('id', $selectedItems)
                ->orderBy('name')
                ->get()
                ->map(function ($item) use ($stocks) {
                    $item->stock_qty = $stocks[$item->id] ?? 0;
                    return $item;
                });

            $customerIds = $request->selected_customers ?? [];

            $customers = Customer::whereIn('id', $customerIds)
                ->orderBy('name')
                ->get();

            $customCustomers = collect();

            return view('shipment_plans.create-step2', compact(
                'items',
                'customers',
                'customCustomers'
            ));
        }

        // STEP 2 - Save shipment plan
        $this->saveShipmentPlan($request);

        return redirect()
            ->route('shipment-plans.index')
            ->with('success', 'Shipment Plan Created Successfully');
    }

    private function saveShipmentPlan(Request $request, $plan = null)
    {
        $request->validate([
            'shipment_date' => 'required|date',
            'remarks' => 'nullable|string',
            'allocations' => 'required|array|min:1',
            'allocations.*.item_id' => 'required|exists:items,id',
            'allocations.*.actual_weight' => 'nullable|numeric|min:0',
            'allocations.*.customers' => 'nullable|array',
        ]);

        DB::transaction(function () use ($request, $plan) {

            if ($plan) {
                $plan->update([
                    'shipment_date' => $request->shipment_date,
                    'remarks' => $request->remarks,
                ]);

                // Delete old customer allocations first
                $oldItemIds = ShipmentPlanItem::where(
                    'shipment_plan_id',
                    $plan->id
                )->pluck('id');

                ShipmentPlanItemCustomer::whereIn(
                    'shipment_plan_item_id',
                    $oldItemIds
                )->delete();

                ShipmentPlanItem::where(
                    'shipment_plan_id',
                    $plan->id
                )->delete();
            } else {
                $plan = ShipmentPlan::create([
                    'plan_no' => $this->generatePlanNo(),
                    'shipment_date' => $request->shipment_date,
                    'remarks' => $request->remarks,
                    'status' => 'Draft',
                ]);
            }

            foreach ($request->allocations as $itemData) {

                $shipmentPlanItem = ShipmentPlanItem::create([
                    'shipment_plan_id' => $plan->id,
                    'item_id' => $itemData['item_id'],
                    'actual_weight' => $itemData['actual_weight'] ?? 0,
                ]);

                foreach ($itemData['customers'] ?? [] as $allocation) {

                    $plannedWeight = (float) ($allocation['planned_weight'] ?? 0);

                    if ($plannedWeight <= 0) {
                        continue;
                    }

                    $customerId = !empty($allocation['customer_id'])
                        ? $allocation['customer_id']
                        : null;

                    $customName = trim($allocation['custom_customer_name'] ?? '');

                    if (!$customerId && $customName === '') {
                        throw ValidationException::withMessages([
                            'allocations' => 'Please enter a customer name for every custom customer allocation.',
                        ]);
                    }

                    if ($customerId) {
                        $customName = null;
                    }

                    ShipmentPlanItemCustomer::create([
                        'shipment_plan_item_id' => $shipmentPlanItem->id,
                        'customer_id' => $customerId,
                        'custom_customer_name' => $customName ?: null,
                        'planned_weight' => $plannedWeight,
                    ]);
                }
            }
        });
    }

    public function edit($id)
    {
        $plan = ShipmentPlan::findOrFail($id);

        $planItems = ShipmentPlanItem::where('shipment_plan_id', $plan->id)
            ->with('item')
            ->get();

        $itemIds = $planItems->pluck('id');

        $allocations = ShipmentPlanItemCustomer::whereIn(
            'shipment_plan_item_id',
            $itemIds
        )->get();

        // Attach allocations to each shipment item
        foreach ($planItems as $planItem) {
            $planItem->customerAllocations = $allocations
                ->where('shipment_plan_item_id', $planItem->id)
                ->values();
        }

        // Existing customers already allocated
        $customerIds = $allocations
            ->whereNotNull('customer_id')
            ->pluck('customer_id')
            ->unique()
            ->values();

        $customers = Customer::whereIn('id', $customerIds)
            ->orderBy('name')
            ->get();

        // Custom customers already allocated
        $customCustomers = $allocations
            ->whereNull('customer_id')
            ->pluck('custom_customer_name')
            ->filter()
            ->unique()
            ->values();

        // Get current stock
        $stocks = DB::table('purchase_items')
            ->select('item_id', DB::raw('SUM(remaining_qty) as stock_qty'))
            ->whereIn('item_id', $planItems->pluck('item_id'))
            ->groupBy('item_id')
            ->pluck('stock_qty', 'item_id');

        $items = $planItems->map(function ($planItem) use ($stocks) {
            $item = $planItem->item;

            $item->stock_qty = $stocks[$item->id] ?? 0;
            $item->actual_weight = $planItem->actual_weight;
            $item->customerAllocations = $planItem->customerAllocations;

            return $item;
        });

        return view('shipment_plans.create-step2', compact(
            'plan',
            'items',
            'customers',
            'customCustomers'
        ));
    }

    public function update(Request $request, $id)
    {
        $plan = ShipmentPlan::findOrFail($id);

        $this->saveShipmentPlan($request, $plan);

        return redirect()
            ->route('shipment-plans.index')
            ->with('success', 'Shipment Plan Updated Successfully');
    }

    public function show(int $id)
    {

        $customers = Customer::orderBy('name')->get();

        $shipmentPlan = ShipmentPlan::with([
            'items.item',
            'items.customers.customer'
        ])->findOrFail($id);

        return view('shipment_plans.show', compact(
            'shipmentPlan',
            'customers',
        ));
    }

    public function destroy($id)
    {
        $plan = ShipmentPlan::findOrFail($id);

        $plan->delete();

        return redirect()
            ->route('shipment-plans.index')
            ->with('success', 'Shipment Plan Deleted');
    }

    private function generatePlanNo()
    {
        $last = ShipmentPlan::latest('id')->first();

        $number = $last ? $last->id + 1 : 1;

        return 'SP-' . str_pad(
            $number,
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    public function pdf(int $id)
    {
        $customers = Customer::orderBy('name')->get();

        $shipmentPlan = ShipmentPlan::with([
            'items.item',
            'items.customers.customer'
        ])->findOrFail($id);

        $pdf = Pdf::loadView(
            'shipment_plans.pdf',
            compact('shipmentPlan', 'customers')
        )->setPaper('a4', 'portrait');

        return $pdf->download(
            'Shipment-Plan-' . $shipmentPlan->id . '.pdf'
        );
    }
}
