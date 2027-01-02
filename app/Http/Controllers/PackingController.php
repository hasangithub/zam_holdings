<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Packing;
use App\Models\PackingItem;
use App\Models\PackingItemCustomer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackingController extends Controller
{
    public function index()
    {
        $shipmentPlans  = Packing::latest()->paginate(20);

        return view('packings.index', compact('shipmentPlans'));
    }

    public function createOld()
    {
        $items = Item::orderBy('name')->get();

        $customers = Customer::orderBy('name')->get();

        return view('packings.create', compact('items', 'customers'));
    }

    public function storeOld(Request $request)
    {


        if ($request->step == 1) {

            $selectedItems = array_map('intval', $request->selected_items);

            $stocks = DB::table('purchase_items')
                ->select('item_id', DB::raw('SUM(remaining_qty) as stock_qty'))
                ->groupBy('item_id')
                ->pluck('stock_qty', 'item_id');

            $categories = Category::with(['items' => function ($q) use ($selectedItems) {

                $q->whereIn('id', $selectedItems)
                    ->orderBy('name');
            }])->orderBy('name')->get();

            $categories->each(function ($category) use ($stocks) {

                $category->items->each(function ($item) use ($stocks) {

                    $item->stock_qty = $stocks[$item->id] ?? 0;
                });
            });

            // Remove categories without selected items
            $categories = $categories->filter(function ($category) {
                return $category->items->count() > 0;
            });

            $customers = Customer::orderBy('name')->get();

            return view('packings.create-step2', compact(
                'categories',
                'customers'
            ));
        }


        DB::transaction(function () use ($request) {

            $packing = Packing::create([
                'packing_no' => $this->generatePlanNo(),
                'packing_date' => $request->shipment_date,
                'remarks' => $request->remarks,
                'status' => 'Draft',
            ]);

            foreach ($request->items as $item) {

                $customerTotal = 0;

                if (!empty($item['customers'])) {
                    foreach ($item['customers'] as $customer) {
                        $customerTotal += (float) ($customer['packed_weight'] ?? 0);
                    }
                }

                $reject = (float) ($item['reject'] ?? 0);
                $market = (float) ($item['market'] ?? 0);
                $stock  = (float) ($item['stock'] ?? 0);

                $allocated = $customerTotal + $reject + $market + $stock;

                $availableWeight = DB::table('purchase_items')
                    ->where('item_id', $item['item_id'])
                    ->sum('remaining_qty');

                if ($allocated > $availableWeight) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => ["Allocated quantity exceeds available stock for item ID {$item['item_id']}."]
                    ]);
                }

                $packingItem = PackingItem::create([
                    'packing_id' => $packing->id,
                    'item_id'    => $item['item_id'],
                    'stock'      => $stock,
                    'reject'     => $reject,
                    'market'     => $market,
                    'actual_weight' => $item['actual_weight'] ?? 0,
                ]);

                if (!empty($item['customers'])) {
                    foreach ($item['customers'] as $customerId => $customer) {

                        $weight = (float) ($customer['packed_weight'] ?? 0);

                        if ($weight <= 0) {
                            continue;
                        }

                        PackingItemCustomer::create([
                            'packing_item_id' => $packingItem->id,
                            'customer_id'     => $customerId,
                            'packed_weight'   => $weight,
                        ]);
                    }
                }
            }
        });

        return redirect()
            ->route('packings.index')
            ->with('success', 'Shipment Plan Created');
    }


    public function create()
    {
        $branchId = (int) auth()->user()->branch_id;
        $items = Item::whereHas('branchStocks', function ($query) use ($branchId) {
            $query->where('qty', '>', 0);
        })
            ->orderBy('item_code')
            ->get();

        $customers = Customer::where('branch_id', $branchId)->where('customer_type', 'export')
            ->orderBy('name')
            ->get();

        return view('packings.create', compact('items', 'customers'));
    }

    public function store(Request $request)
    {
        $branchId = (int) auth()->user()->branch_id;
        // STEP 1: Select Items and Customers
        if ($request->step == 1) {

            $request->validate([
                'selected_items' => 'required|array|min:1',
                'selected_items.*' => 'required|exists:items,id',
                'selected_customers' => 'nullable|array',
                'selected_customers.*' => 'exists:customers,id',
            ]);

            $selectedItems = array_map('intval', $request->selected_items);

            $stocks = DB::table('purchase_items')
                ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
                ->where('purchases.branch_id', $branchId)
                ->whereIn('purchase_items.item_id', $selectedItems)
                ->groupBy('purchase_items.item_id')
                ->select('purchase_items.item_id', DB::raw('SUM(purchase_items.remaining_qty) as stock_qty'))
                ->pluck('stock_qty', 'item_id');

            $categories = Category::with(['items' => function ($q) use ($selectedItems) {
                $q->whereIn('id', $selectedItems)
                    ->orderBy('name');
            }])
                ->orderBy('name')
                ->get();

            $categories->each(function ($category) use ($stocks) {
                $category->items->each(function ($item) use ($stocks) {
                    $item->stock_qty = (float) ($stocks[$item->id] ?? 0);
                });
            });

            $categories = $categories->filter(function ($category) {
                return $category->items->isNotEmpty();
            });

            $customerIds = $request->selected_customers ?? [];

            $customers = Customer::whereIn('id', $customerIds)
                ->orderBy('name')
                ->get();

            $customCustomers = collect();

            return view('packings.create-step2', compact(
                'categories',
                'customers',
                'customCustomers'
            ));
        }

        // STEP 2: Save Packing
        $this->savePacking($request);

        return redirect()
            ->route('packings.index')
            ->with('success', 'Packing Created Successfully');
    }


    private function savePacking(Request $request, $packing = null)
    {
        $request->validate([
            'shipment_date' => 'required|date',
            'remarks' => 'nullable|string',

            'items' => 'required|array|min:1',

            'items.*.item_id' => 'required|exists:items,id',
            'items.*.actual_weight' => 'required|numeric|min:0',

            'items.*.reject' => 'nullable|numeric|min:0',
            'items.*.market' => 'nullable|numeric|min:0',
            'items.*.stock' => 'nullable|numeric|min:0',

            'items.*.customers' => 'nullable|array',
            'items.*.customers.*.customer_id' => 'nullable|exists:customers,id',
            'items.*.customers.*.custom_customer_name' => 'nullable|string|max:255',
            'items.*.customers.*.packed_weight' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $packing) {

            if (!$packing) {
                $packing = Packing::create([
                    'packing_no' => $this->generatePlanNo(),
                    'packing_date' => $request->shipment_date,
                    'remarks' => $request->remarks,
                    'status' => 'Draft',
                ]);
            } else {
                $packing->update([
                    'packing_date' => $request->shipment_date,
                    'remarks' => $request->remarks,
                ]);

                $oldItemIds = PackingItem::where('packing_id', $packing->id)
                    ->pluck('id');

                PackingItemCustomer::whereIn('packing_item_id', $oldItemIds)
                    ->delete();

                PackingItem::where('packing_id', $packing->id)->delete();
            }

            foreach ($request->items as $itemData) {

                $itemId = (int) $itemData['item_id'];

                $availableWeight = (float) DB::table('purchase_items')
                    ->where('item_id', $itemId)
                    ->sum('remaining_qty');

                $actualWeight = (float) $itemData['actual_weight'];

                $reject = (float) ($itemData['reject'] ?? 0);
                $market = (float) ($itemData['market'] ?? 0);
                $stock = (float) ($itemData['stock'] ?? 0);

                $customerTotal = 0;

                foreach ($itemData['customers'] ?? [] as $customer) {
                    $customerTotal += (float) ($customer['packed_weight'] ?? 0);
                }

                $allocated = $customerTotal + $reject + $market + $stock;


                $packingItem = PackingItem::create([
                    'packing_id' => $packing->id,
                    'item_id' => $itemId,
                    'actual_weight' => $actualWeight,
                    'reject' => $reject,
                    'market' => $market,
                    'stock' => $stock,
                ]);

                foreach ($itemData['customers'] ?? [] as $customer) {

                    $weight = (float) ($customer['packed_weight'] ?? 0);

                    if ($weight <= 0) {
                        continue;
                    }

                    $customerId = !empty($customer['customer_id'])
                        ? $customer['customer_id']
                        : null;

                    $customName = trim(
                        $customer['custom_customer_name'] ?? ''
                    );

                    if (!$customerId && $customName === '') {
                        throw ValidationException::withMessages([
                            'items' => [
                                'Please enter a customer name for custom customer allocations.'
                            ]
                        ]);
                    }

                    PackingItemCustomer::create([
                        'packing_item_id' => $packingItem->id,
                        'customer_id' => $customerId,
                        'custom_customer_name' => $customerId ? null : $customName,
                        'packed_weight' => $weight,
                    ]);
                }
            }
        });
    }


    public function show($id)
    {
        $packing = Packing::with([
            'items.item.category',
            'items.customers.customer'
        ])->findOrFail($id);

        $customers = Customer::orderBy('name')->get();

        $customCustomers = $packing->items
            ->flatMap(fn($item) => $item->customers->pluck('custom_customer_name'))
            ->filter()
            ->map(fn($name) => trim($name))
            ->unique()
            ->values();

        return view('packings.show', compact(
            'packing',
            'customers',
            'customCustomers'
        ));
    }


    private function generatePlanNo()
    {
        $last = Packing::latest('id')->first();

        $number = $last ? $last->id + 1 : 1;

        return 'SW-' . str_pad(
            $number,
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    public function pdf($id)
    {
        $packing = Packing::with([
            'items.item.category',
            'items.customers.customer'
        ])->findOrFail($id);

        $customers = Customer::orderBy('name')->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'packings.pdf',
            compact('packing', 'customers')
        );

        $pdf->setPaper('a4', 'landscape');

        return $pdf->stream('packing-' . $packing->packing_no . '.pdf');
    }
}
