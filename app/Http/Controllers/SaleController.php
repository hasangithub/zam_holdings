<?php

namespace App\Http\Controllers;

use App\Accounting\Accounting;
use App\Models\BranchItemStock;
use App\Models\Consignor;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Customer;
use App\Models\FreightService;
use App\Models\InvoiceCompanyProfile;
use App\Models\Item;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\JournalEntryReference;
use App\Models\PurchaseItem;
use App\Models\SaleItemFifo;
use App\Models\SalesAmendment;
use App\Models\SalesPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\PortOfLoading;
use App\Models\CountryOfOrigin;
use App\Models\ModeOfPayment;
use App\Models\ModeOfShipping;
use App\Models\SubLedger;

class SaleController extends Controller
{

    public function index()
    {
        $sales = Sale::where('currency', 'LKR')->where('branch_id', auth()->user()->branch_id)
            ->with('customer')
            ->orderByDesc('id')
            ->get();
        return view('sales.index', compact('sales'));
    }

    public function indexExport()
    {
        $sales = Sale::where('currency', 'USD')->where('branch_id', auth()->user()->branch_id)
            ->with('consignor')
            ->orderByDesc('id')
            ->get();
        return view('sales.index_export', compact('sales'));
    }

    public function create()
    {
        $branchId = (int) auth()->user()->branch_id;

        $customers = Customer::where('branch_id', $branchId)
            ->where('customer_type', 'local')
            ->orderBy('name')
            ->get();

        $stocks = DB::table('branch_item_stocks')
            ->join('items', 'items.id', '=', 'branch_item_stocks.item_id')
            ->where('branch_item_stocks.branch_id', $branchId)
            ->where('branch_item_stocks.qty', '>', 0)
            ->select([
                'branch_item_stocks.item_id',
                'items.name as item_name',
                'items.item_code',
                'items.id',
                'branch_item_stocks.average_cost',
                'branch_item_stocks.qty as total_qty',
            ])
            ->orderBy('items.name')
            ->get();

        return view('sales.create', compact('customers', 'stocks'));
    }

    public function createExport()
    {
        $branchId = (int) auth()->user()->branch_id;

        $portOfLoadings = PortOfLoading::where('is_active', true)
            ->orderBy('name')
            ->get();

        $countriesOfOrigin = CountryOfOrigin::where('is_active', true)
            ->orderBy('name')
            ->get();

        $modesOfPayment = ModeOfPayment::where('is_active', true)
            ->orderBy('name')
            ->get();

        $modesOfShipping = ModeOfShipping::where('is_active', true)
            ->orderBy('name')
            ->get();

        $customers = Customer::where('branch_id', $branchId)
            ->where('customer_type', 'export')
            ->orderBy('name')
            ->get();
        $consignors = Consignor::where(
            'branch_id',
            auth()->user()->branch_id
        )->orderBy('name')->get();

        $stocks = DB::table('branch_item_stocks')
            ->join('items', 'items.id', '=', 'branch_item_stocks.item_id')
            ->where('branch_item_stocks.branch_id', $branchId)
            ->where('branch_item_stocks.qty', '>', 0)
            ->select([
                'branch_item_stocks.item_id',
                'items.name as item_name',
                'items.item_code',
                'branch_item_stocks.average_cost',
                'branch_item_stocks.qty as total_qty',
            ])
            ->orderBy('items.name')
            ->get();

        return view('sales.export_create', compact(
            'customers',
            'stocks',
            'consignors',
            'portOfLoadings',
            'countriesOfOrigin',
            'modesOfPayment',
            'modesOfShipping',
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable'],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'sale_date' => ['required', 'date'],
            'status' => ['required', 'in:draft,completed'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:items,id'
            ],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.sale_price' => ['required', 'numeric', 'min:0'],
        ]);

        $branchId = (int) auth()->user()->branch_id;

        DB::transaction(function () use ($validated, $branchId, $request) {

            $customer = null;

            if ($request->filled('new_customer_name')) {

                $customerName = trim($request->new_customer_name);

                $customer = Customer::firstOrCreate(
                    [
                        'branch_id' => $branchId,
                        'name' => $customerName,
                        'customer_type' => 'local',
                    ]
                );

                $subLedger = SubLedger::create([
                    'ledger_id' => 6,
                    'name'      => $customer->name,
                ]);

                $customer->update([
                    'receivable_sub_ledger_id' => $subLedger->id,
                ]);
            } elseif ($request->filled('customer_id')) {
                $customer = Customer::where('branch_id', $branchId)->findOrFail($validated['customer_id']);
            } else {
                return back()
                    ->withInput()
                    ->withErrors(['customer_id' => 'Please select or enter a customer.']);
            }


            if (!$customer->receivable_sub_ledger_id) {
                throw ValidationException::withMessages([
                    'customer_id' =>
                    'This customer does not have a receivable subledger configured.',
                ]);
            }

            $invoiceId = $this->generateInvoiceId('SI');

            $sale = Sale::create([
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'sale_date' => $validated['sale_date'],
                'total' => 0,
                'status' => $validated['status'],
                'internal_invoice_id' => $invoiceId,
                'invoice_id' => $invoiceId,
            ]);

            $total = 0;
            $totalCogs = 0;

            foreach ($validated['items'] as $row) {
                $itemId = (int) $row['item_id'];
                $qty = (float) $row['qty'];
                $salePrice = (float) $row['sale_price'];

                $stock = BranchItemStock::where('branch_id', $branchId)
                    ->where('item_id', $itemId)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    throw ValidationException::withMessages([
                        'items' => "Stock record not found for item ID {$itemId}.",
                    ]);
                }

                $availableQty = (float) $stock->qty;

                if ($qty > $availableQty) {
                    $itemName = DB::table('items')
                        ->where('id', $itemId)
                        ->value('name') ?? "Item ID {$itemId}";

                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$itemName}. Available quantity: "
                            . number_format($availableQty, 3),
                    ]);
                }

                $averageCost = (float) $stock->average_cost;

                $subtotal = round($qty * $salePrice, 2);
                $itemCogs = round($qty * $averageCost, 2);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'item_id' => $itemId,
                    'qty' => $qty,
                    'sale_price' => $salePrice,
                    'subtotal' => $subtotal,
                    'base_price' => $averageCost,
                ]);

                // Retain existing stock deduction logic.
                $stock->qty = round($availableQty - $qty, 3);
                $stock->save();

                $total += $subtotal;
                $totalCogs += $itemCogs;
            }

            $total = round($total, 2);
            $totalCogs = round($totalCogs, 2);

            $sale->update([
                'total' => $total,
                'cost_of_goods_sold' => $totalCogs,
                'balance_amount' => $total,
            ]);

            /*
        |--------------------------------------------------------------------------
        | Post accounting journals only for confirmed sales
        |--------------------------------------------------------------------------
        */

            if ($sale->status !== 'draft') {

                $journal = Accounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $validated['sale_date'],
                    'description' => 'Sales Invoice',
                    'entries' => [
                        [
                            'ledger_id' => 6,
                            'sub_ledger_id' => $customer->receivable_sub_ledger_id,
                            'debit' => $total,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 11,
                            'sub_ledger_id' => null,
                            'debit' => 0,
                            'credit' => $total,
                        ],
                        [
                            'ledger_id' => 13,
                            'sub_ledger_id' => null,
                            'debit' => $totalCogs,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 7,
                            'sub_ledger_id' => 1,
                            'debit' => 0,
                            'credit' => $totalCogs,
                        ],
                    ],
                ]);

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => Sale::class,
                    'model_id' => $sale->id,
                    'action' => 'created',
                ]);
            }
        });

        return redirect()
            ->route('sales.index')
            ->with(
                'success',
                $validated['status'] === 'draft'
                    ? 'Sale saved as draft successfully.'
                    : 'Sale created successfully.'
            );
    }

    public function storeExport(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable',
            'new_customer_name' => 'nullable|string|max:255',
            'exchange_rate'              => 'required|numeric|gt:0',
            'sale_date'                  => 'required|date',
            'status'                     => 'required|in:draft,completed',
            'internal_invoice_id'        => 'nullable|string|max:255',

            'items'                      => 'required|array|min:1',
            'items.*.item_id'            => 'required|integer|distinct|exists:items,id',
            'items.*.qty'                => 'required|numeric|gt:0',
            'items.*.sale_price_foreign' => 'required|numeric|min:0',

            'airway_no'                  => 'nullable|string|max:255',
            'flight_no'                  => 'nullable|string|max:255',
            'port_of_loading' => 'nullable|string|max:255',
            'country_of_origin' => 'nullable|string|max:255',
            'mode_of_payment' => 'nullable|string|max:255',
            'mode_of_shipping' => 'nullable|string|max:255',
        ]);

        try {
            $sale = DB::transaction(function () use ($request) {

                $branchId = (int) auth()->user()->branch_id;

                $portOfLoadingId = $this->resolveLookup(
                    PortOfLoading::class,
                    $request->port_of_loading
                );

                $countryOfOriginId = $this->resolveLookup(
                    CountryOfOrigin::class,
                    $request->country_of_origin
                );

                $modeOfPaymentId = $this->resolveLookup(
                    ModeOfPayment::class,
                    $request->mode_of_payment
                );

                $modeOfShippingId = $this->resolveLookup(
                    ModeOfShipping::class,
                    $request->mode_of_shipping
                );

                $customer = null;

                if ($request->filled('new_customer_name')) {

                    $customerName = trim($request->new_customer_name);

                    $customer = Customer::firstOrCreate(
                        [
                            'branch_id' => $branchId,
                            'name' => $customerName,
                            'customer_type' => 'export',
                        ]
                    );

                    $subLedger = SubLedger::create([
                        'ledger_id' => 6,
                        'name'      => $customer->name,
                    ]);

                    $customer->update([
                        'receivable_sub_ledger_id' => $subLedger->id,
                    ]);
                } elseif ($request->filled('customer_id')) {
                    $customer = Customer::where('branch_id', $branchId)->findOrFail($request->customer_id);
                } else {
                    return back()
                        ->withInput()
                        ->withErrors(['customer_id' => 'Please select or enter a customer.']);
                }

                $exchangeRate = (float) $request->exchange_rate;
                $status = $request->status;

                $sale = Sale::create([
                    'branch_id'          => $branchId,
                    'customer_id'        => $customer->id,
                    'sale_date'          => $request->sale_date,
                    'currency'           => 'USD',
                    'exchange_rate'      => $exchangeRate,
                    'total'              => 0,
                    'total_foreign'      => 0,
                    'status'             => $status,
                    'internal_invoice_id' => $request->internal_invoice_id,
                    'invoice_id'         => $this->generateInvoiceId(
                        'SI'
                    ),

                    'airway_no'          => $request->airway_no,
                    'consignee_name'     => $customer->consignee_name,
                    'consignee_address'  => $customer->consignee_address,
                    'port_of_loading'    => $portOfLoadingId,
                    'country_of_origin'  => $countryOfOriginId,
                    'mode_of_payment'    => $modeOfPaymentId,
                    'mode_of_shipping'   => $modeOfShippingId,
                    'flight_no'          => $request->flight_no,
                    'consignor_id'       => $request->consignor_id,
                ]);

                $totalUsd = 0;
                $totalLkr = 0;
                $totalCogs = 0;

                foreach ($request->items as $row) {

                    $itemId = (int) $row['item_id'];
                    $quantity = (float) $row['qty'];
                    $salePriceUsd = (float) $row['sale_price_foreign'];

                    /*
                |--------------------------------------------------------------------------
                | Get and lock weighted-average stock
                |--------------------------------------------------------------------------
                */

                    $stock = DB::table('branch_item_stocks')
                        ->where('branch_id', $branchId)
                        ->where('item_id', $itemId)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw ValidationException::withMessages([
                            'items' => "Stock record not found for item ID: {$itemId}.",
                        ]);
                    }

                    $availableQty = (float) $stock->qty;
                    $averageCost = (float) $stock->average_cost;

                    if ($availableQty < $quantity) {
                        throw ValidationException::withMessages([
                            'items' =>
                            "Not enough stock for item ID: {$itemId}. "
                                . 'Available: '
                                . number_format($availableQty, 3)
                                . ', Required: '
                                . number_format($quantity, 3),
                        ]);
                    }

                    /*
                |--------------------------------------------------------------------------
                | Calculate USD and LKR sale amounts
                |--------------------------------------------------------------------------
                */

                    $subtotalUsd = $quantity * $salePriceUsd;
                    $subtotalLkr = $subtotalUsd * $exchangeRate;

                    /*
                |--------------------------------------------------------------------------
                | Calculate COGS using weighted-average cost
                |--------------------------------------------------------------------------
                */

                    $itemCogs = $quantity * $averageCost;
                    $totalCogs += $itemCogs;

                    /*
                |--------------------------------------------------------------------------
                | Create sale item
                |--------------------------------------------------------------------------
                */

                    SaleItem::create([
                        'sale_id'            => $sale->id,
                        'item_id'            => $itemId,
                        'qty'                => $quantity,
                        'base_price'         => $averageCost,
                        'sale_price_foreign' => $salePriceUsd,
                        'sub_total_foreign'  => $subtotalUsd,
                        'sale_price'         => $salePriceUsd * $exchangeRate,
                        'subtotal'           => $subtotalLkr,
                    ]);

                    /*
                |--------------------------------------------------------------------------
                | Deduct stock (for both draft and confirmed sales)
                |--------------------------------------------------------------------------
                */

                    $newQty = $availableQty - $quantity;

                    DB::table('branch_item_stocks')
                        ->where('branch_id', $branchId)
                        ->where('item_id', $itemId)
                        ->update([
                            'qty'        => max(0, $newQty),
                            'updated_at' => now(),
                        ]);

                    $totalUsd += $subtotalUsd;
                    $totalLkr += $subtotalLkr;
                }

                /*
            |--------------------------------------------------------------------------
            | Update sale totals
            |--------------------------------------------------------------------------
            */

                $sale->update([
                    'total_foreign' => $totalUsd,
                    'total'         => $totalLkr,
                ]);

                /*
            |--------------------------------------------------------------------------
            | Post accounting journals only for confirmed sales
            |--------------------------------------------------------------------------
            */

                if ($status === 'completed') {

                    $journal = Accounting::postJournal([
                        'branch_id'   => $branchId,
                        'date'        => $sale->sale_date,
                        'description' => 'Export Sale - Invoice ' . $sale->invoice_id,

                        'entries' => [
                            // Customer receivable
                            [
                                'ledger_id'     => 6,
                                'sub_ledger_id' => $customer->receivable_sub_ledger_id,
                                'debit'         => $totalLkr,
                                'credit'        => 0,
                            ],

                            // Sales revenue
                            [
                                'ledger_id'     => 12,
                                'sub_ledger_id' => null,
                                'debit'         => 0,
                                'credit'        => $totalLkr,
                            ],

                            // Cost of goods sold
                            [
                                'ledger_id'     => 14,
                                'sub_ledger_id' => null,
                                'debit'         => $totalCogs,
                                'credit'        => 0,
                            ],

                            // Inventory
                            [
                                'ledger_id'     => 7,
                                'sub_ledger_id' => 1,
                                'debit'         => 0,
                                'credit'        => $totalCogs,
                            ],
                        ],
                    ]);

                    /*
                |--------------------------------------------------------------------------
                | Link journal to sale
                |--------------------------------------------------------------------------
                */

                    JournalEntryReference::create([
                        'journal_entry_id' => $journal->id,
                        'model_type'       => Sale::class,
                        'model_id'         => $sale->id,
                        'action'           => 'created',
                    ]);
                }

                return $sale;
            });

            return redirect()
                ->route('export-sales.index')
                ->with(
                    'success',
                    $sale->status === 'draft'
                        ? 'Export sale saved as draft successfully.'
                        : 'Export sale confirmed successfully.'
                );
        } catch (ValidationException $e) {

            return back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', 'Unable to create export sale. Please try again.');
        }
    }


    public function show(int $id)
    {
        $sale = Sale::with(['items'])->findOrFail($id);

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to view this sale.');
        }

        return view('sales.show', compact('sale'));
    }

    public function invoice($id)
    {
        $sale = Sale::with(['items.item', 'customer'])->findOrFail($id);

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to view this sale.');
        }

        /*
    |--------------------------------------------------------------------------
    | Previous Sales
    |--------------------------------------------------------------------------
    */

        $previousSalesTotal = Sale::where('customer_id', $sale->customer_id)
            ->where('id', '<', $sale->id)
            ->sum('total');


        /*
    |--------------------------------------------------------------------------
    | All Customer Payments
    |--------------------------------------------------------------------------
    */

        $customerPayments = SalesPayment::where(
            'customer_id',
            $sale->customer_id
        )->sum('amount');


        /*
    |--------------------------------------------------------------------------
    | Previous Payments
    |--------------------------------------------------------------------------
    |
    | Payments are customer-level, so payments are considered against
    | previous outstanding first.
    |
    */

        $previousPaymentsTotal = min(
            $customerPayments,
            $previousSalesTotal
        );


        /*
    |--------------------------------------------------------------------------
    | Previous Outstanding
    |--------------------------------------------------------------------------
    */

        $previousOutstanding = max(
            0,
            $previousSalesTotal - $previousPaymentsTotal
        );


        /*
    |--------------------------------------------------------------------------
    | Current Invoice
    |--------------------------------------------------------------------------
    */

        $currentInvoice = $sale->total;


        /*
    |--------------------------------------------------------------------------
    | Payment Available For Current Invoice
    |--------------------------------------------------------------------------
    */

        $currentPayment = max(
            0,
            $customerPayments - $previousSalesTotal
        );

        $currentPayment = min(
            $currentPayment,
            $currentInvoice
        );


        /*
    |--------------------------------------------------------------------------
    | Current Balance
    |--------------------------------------------------------------------------
    */

        $currentBalance = max(
            0,
            $currentInvoice - $currentPayment
        );


        /*
    |--------------------------------------------------------------------------
    | Total Payable
    |--------------------------------------------------------------------------
    */

        $totalPayable =
            $previousOutstanding +
            $currentInvoice;


        /*
    |--------------------------------------------------------------------------
    | Group Same Items
    |--------------------------------------------------------------------------
    */

        $groupedItems = $sale->items
            ->groupBy('item_id')
            ->map(function ($rows) {

                return (object) [
                    'item'       => $rows->first()->item,
                    'qty'        => $rows->sum('qty'),
                    'sale_price' => $rows->first()->sale_price,
                    'subtotal'   => $rows->sum('subtotal'),
                ];
            })
            ->values();

        /*
|--------------------------------------------------------------------------
| Group Parent + Child Items
|--------------------------------------------------------------------------
*/

        $groupedItems = $groupedItems
            ->groupBy(function ($row) {

                // Parent item
                if (is_null($row->item->parent_id)) {
                    return $row->item->id;
                }

                // Child item → group under parent
                return $row->item->parent_id;
            })
            ->map(function ($rows) {

                // Find the parent row
                $parentRow = $rows->first(function ($row) {
                    return is_null($row->item->parent_id);
                });

                /*
        |--------------------------------------------------------------------------
        | Parent exists
        |--------------------------------------------------------------------------
        */

                if ($parentRow) {

                    // Parent + all children weights
                    $totalWeight = $rows->sum('qty');

                    return (object) [
                        'item'       => $parentRow->item,
                        'qty'        => $rows->sum('qty'),


                        // Parent rate
                        'sale_price' => $parentRow->sale_price,

                        // Parent rate × combined weight
                        'subtotal'   => $totalWeight * $parentRow->sale_price,
                    ];
                }

                /*
        |--------------------------------------------------------------------------
        | Child exists without parent in this sale
        |--------------------------------------------------------------------------
        */

                $first = $rows->first();

                return (object) [
                    'item'       => $first->item,
                    'qty'        => $rows->sum('qty'),
                    'sale_price' => $first->sale_price,
                    'subtotal'   => $rows->sum('subtotal'),
                ];
            })
            ->values();


        $invoiceCompanyProfiles = InvoiceCompanyProfile::where('status', true)->get();

        return view('sales.invoice', compact(
            'sale',
            'groupedItems',
            'previousOutstanding',
            'currentInvoice',
            'currentPayment',
            'currentBalance',
            'totalPayable',
            'invoiceCompanyProfiles'
        ));
    }

    public function invoiceExport($id)
    {
        $sale = Sale::with([
            'customer',
            'items.item'
        ])->findOrFail($id);

        $invoiceCompanyProfiles = InvoiceCompanyProfile::where('status', true)
            ->orderBy('title')
            ->get();

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to view this sale.');
        }

        $groupedItems = $sale->items
            ->groupBy('item_id')
            ->map(function ($rows) {

                $first = $rows->first();

                return (object) [
                    'item' => $first->item,
                    'qty' => $rows->sum('qty'),
                    'sale_price_foreign' => $rows->sum('sub_total_foreign') / max($rows->sum('qty'), 1),
                    'sub_total_foreign' => $rows->sum('sub_total_foreign'),
                ];
            })
            ->values();

        /*
|--------------------------------------------------------------------------
| Group Parent + Child Items
|--------------------------------------------------------------------------
*/

        $groupedItems = $groupedItems
            ->groupBy(function ($row) {

                // Parent item
                if (is_null($row->item->parent_id)) {
                    return $row->item->id;
                }

                // Child item → group under parent
                return $row->item->parent_id;
            })
            ->map(function ($rows) {

                // Find parent item
                $parentRow = $rows->first(function ($row) {
                    return is_null($row->item->parent_id);
                });

                if ($parentRow) {

                    // Parent + all children quantity
                    $totalQty = $rows->sum('qty');

                    // Use parent's foreign rate
                    $parentRate = $parentRow->sale_price_foreign;

                    return (object) [
                        'item' => $parentRow->item,
                        'qty' => $totalQty,
                        'sale_price_foreign' => $parentRate,
                        'sub_total_foreign' => $totalQty * $parentRate,
                    ];
                }

                /*
        |--------------------------------------------------------------------------
        | Child without parent in this sale
        |--------------------------------------------------------------------------
        */

                $first = $rows->first();

                return (object) [
                    'item' => $first->item,
                    'qty' => $rows->sum('qty'),
                    'sale_price_foreign' => $first->sale_price_foreign,
                    'sub_total_foreign' => $rows->sum('sub_total_foreign'),
                ];
            })
            ->values();

        return view(
            'sales.export_invoice',
            compact('sale', 'groupedItems', 'invoiceCompanyProfiles')
        );
    }

    public function edit($id)
    {
        $branchId = (int) auth()->user()->branch_id;

        $sale = Sale::with(['customer', 'items.item'])
            ->findOrFail($id);

        if ((int) $sale->branch_id !== $branchId) {
            abort(403, 'You are not allowed to edit this sale.');
        }

        $customers = Customer::where('branch_id', $branchId)
            ->where('customer_type', 'local')
            ->orderBy('name')
            ->get();

        $items = Item::query()
            ->leftJoin('branch_item_stocks', function ($join) use ($branchId) {
                $join->on('items.id', '=', 'branch_item_stocks.item_id')
                    ->where('branch_item_stocks.branch_id', '=', $branchId);
            })
            ->select(
                'items.*',
                'branch_item_stocks.qty as available_qty',
                'branch_item_stocks.average_cost as average_cost'
            )
            ->where(function ($query) use ($sale) {
                $query->where('branch_item_stocks.qty', '>', 0)
                    ->orWhereIn(
                        'items.id',
                        $sale->items->pluck('item_id')->unique()
                    );
            })
            ->orderBy('items.name')
            ->get();

        return view('sales.edit', compact(
            'sale',
            'customers',
            'items'
        ));
    }

    public function editExport($id)
    {
        $branchId = (int) auth()->user()->branch_id;
        $sale = Sale::with('items')->findOrFail($id);

        $customers = Customer::where('branch_id', $branchId)
            ->where('customer_type', 'export')
            ->orderBy('name')
            ->get();

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to edit this sale.');
        }



        $items = Item::query()
            ->leftJoin('branch_item_stocks', function ($join) use ($branchId) {
                $join->on('items.id', '=', 'branch_item_stocks.item_id')
                    ->where('branch_item_stocks.branch_id', '=', $branchId);
            })
            ->select(
                'items.*',
                'branch_item_stocks.qty as available_qty',
                'branch_item_stocks.average_cost as average_cost'
            )
            ->where(function ($query) use ($sale) {
                $query->where('branch_item_stocks.qty', '>', 0)
                    ->orWhereIn(
                        'items.id',
                        $sale->items->pluck('item_id')->unique()
                    );
            })
            ->orderBy('items.name')
            ->get();

        return view('sales.export_edit', [
            'sale' => $sale,
            'customers' => $customers,
            'items' => $items,
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([

            'customer_id' => ['required', 'exists:customers,id'],

            'status' => ['required', 'in:draft,completed'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.sale_price' => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            DB::transaction(function () use ($validated, $id) {

                $branchId = (int) auth()->user()->branch_id;

                // Lock the sale
                $sale = Sale::where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->findOrFail($id);

                $oldStatus = $sale->status ?? 'completed';
                $newStatus = $validated['status'];

                if ($oldStatus === 'completed' && $newStatus === 'draft') {
                    throw ValidationException::withMessages([
                        'status' => 'A confirmed sale cannot be changed back to draft.',
                    ]);
                }

                // Lock the customer
                $customer = Customer::lockForUpdate()
                    ->findOrFail($validated['customer_id']);

                if (!$customer->receivable_sub_ledger_id) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Selected customer does not have a receivable sub-ledger.',
                    ]);
                }

                // Get existing items before deleting them.
                $oldItems = SaleItem::where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->get();

                // Keep existing base prices for retained items.
                $oldItemsByItemId = $oldItems->keyBy('item_id');

                /*
             * If the original sale is a draft, prevent changing the
             * quantities of existing items. Removed items are allowed.
             * Newly added items may use their submitted quantities.
             */
                if ($oldStatus === 'draft') {
                    foreach ($validated['items'] as $row) {
                        $itemId = (int) $row['item_id'];

                        if ($oldItemsByItemId->has($itemId)) {
                            $originalQty = (float) $oldItemsByItemId[$itemId]->qty;
                            $submittedQty = (float) $row['qty'];

                            if (abs($originalQty - $submittedQty) > 0.000001) {
                                throw ValidationException::withMessages([
                                    'items' => 'Quantity cannot be changed for existing draft items.',
                                ]);
                            }
                        }
                    }
                }

                /*
             * Reverse the previous journal only if the old sale
             * was completed and had accounting entries.
             */
                if ($oldStatus !== 'draft') {
                    Accounting::reverse(Sale::class, $sale->id);
                }

                /*
             * Restore stock for ALL old sale items.
             * This includes items removed from the edit form.
             */
                foreach ($oldItems as $oldItem) {
                    $stock = BranchItemStock::where('branch_id', $branchId)
                        ->where('item_id', $oldItem->item_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw ValidationException::withMessages([
                            'items' => "Stock record not found for item ID {$oldItem->item_id}.",
                        ]);
                    }

                    $currentQty = (float) $stock->qty;
                    $restoredQty = (float) $oldItem->qty;
                    $oldBasePrice = (float) $oldItem->base_price;

                    $newQty = $currentQty + $restoredQty;

                    // Restore weighted-average valuation.
                    $stock->average_cost = $newQty > 0
                        ? (
                            ($currentQty * (float) $stock->average_cost)
                            + ($restoredQty * $oldBasePrice)
                        ) / $newQty
                        : 0;

                    $stock->qty = $newQty;
                    $stock->save();
                }


                // Delete all old sale items.
                // Removed items will NOT be recreated below.
                SaleItem::where('sale_id', $sale->id)->delete();

                $total = 0;
                $totalCogs = 0;

                /*
             * Recreate only the items submitted by the Blade.
             * If an item row was removed using JavaScript, it is
             * absent from this array and will remain removed.
             */
                foreach ($validated['items'] as $row) {
                    $itemId = (int) $row['item_id'];
                    $qty = (float) $row['qty'];
                    $salePrice = (float) $row['sale_price'];

                    $stock = BranchItemStock::where('branch_id', $branchId)
                        ->where('item_id', $itemId)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw ValidationException::withMessages([
                            'items' => "Stock record not found for item ID {$itemId}.",
                        ]);
                    }

                    if ((float) $stock->qty < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient stock for item ID {$itemId}. Available: {$stock->qty}",
                        ]);
                    }

                    /*
                 * Existing items retain their original base price.
                 * Newly added items use the current average cost.
                 */
                    $basePrice = $oldItemsByItemId->has($itemId)
                        ? (float) $oldItemsByItemId[$itemId]->base_price
                        : (float) $stock->average_cost;

                    $subtotal = $qty * $salePrice;
                    $itemCogs = $qty * $basePrice;

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'item_id' => $itemId,
                        'qty' => $qty,
                        'sale_price' => $salePrice,
                        'subtotal' => $subtotal,
                        'base_price' => $basePrice,
                        'sale_price_foreign' => 0,
                        'sub_total_foreign' => 0,
                    ]);

                    // Deduct stock for retained and newly added items.
                    $stock->qty = (float) $stock->qty - $qty;
                    $stock->save();

                    $total += $subtotal;
                    $totalCogs += $itemCogs;
                }

                // Update the sale.
                $sale->customer_id = $customer->id;

                $sale->status = $newStatus;
                $sale->total = $total;
                $sale->total_foreign = 0;
                $sale->save();

                /*
             * Post accounting entries only for completed sales.
             */
                if ($newStatus === 'completed') {

                    $journal = Accounting::postJournal([
                        'branch_id' => $branchId,
                        'date' => now(),
                        'description' => 'Local Sale - ' . $sale->invoice_id,
                        'created_by' => auth()->id(),
                        'entries' => [
                            [
                                'ledger_id' => 6,
                                'sub_ledger_id' => $customer->receivable_sub_ledger_id,
                                'debit' => $total,
                                'credit' => 0,
                            ],
                            [
                                'ledger_id' => 11,
                                'sub_ledger_id' => null,
                                'debit' => 0,
                                'credit' => $total,
                            ],
                            [
                                'ledger_id' => 13,
                                'sub_ledger_id' => null,
                                'debit' => $totalCogs,
                                'credit' => 0,
                            ],
                            [
                                'ledger_id' => 7,
                                'sub_ledger_id' => 1,
                                'debit' => 0,
                                'credit' => $totalCogs,
                            ],
                        ],
                    ]);

                    JournalEntryReference::create([
                        'journal_entry_id' => $journal->id,
                        'model_type' => Sale::class,
                        'model_id' => $sale->id,
                        'action' => 'updated',
                    ]);
                }
            });

            $message = $validated['status'] === 'draft'
                ? 'Sale draft updated successfully.'
                : 'Sale updated successfully.';

            return redirect()
                ->route('sales.index')
                ->with('success', $message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }




    public function updateExport(Request $request, $id)
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'exchange_rate' => ['required', 'numeric', 'gt:0'],
            'status' => ['required', 'in:draft,completed'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.sale_price_foreign' => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            DB::transaction(function () use ($validated, $id) {

                $branchId = (int) auth()->user()->branch_id;

                /*
            |--------------------------------------------------------------------------
            | STEP 1: Lock sale
            |--------------------------------------------------------------------------
            */

                $sale = Sale::where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($sale->status === 'cancelled') {
                    throw ValidationException::withMessages([
                        'sale' => 'A cancelled sale cannot be updated.',
                    ]);
                }

                $oldStatus = $sale->status;
                $newStatus = $validated['status'];

                if ($oldStatus === 'completed' && $newStatus === 'draft') {
                    throw ValidationException::withMessages([
                        'status' => 'A confirmed sale cannot be changed back to draft.',
                    ]);
                }

                /*
            |--------------------------------------------------------------------------
            | STEP 2: Lock customer
            |--------------------------------------------------------------------------
            */

                $customer = Customer::lockForUpdate()
                    ->findOrFail($validated['customer_id']);

                if (!$customer->receivable_sub_ledger_id) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Selected customer does not have a receivable sub-ledger.',
                    ]);
                }

                /*
            |--------------------------------------------------------------------------
            | STEP 3: Get old sale items
            |--------------------------------------------------------------------------
            */

                $oldItems = SaleItem::where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->get();

                $oldItemsByItemId = $oldItems->keyBy('item_id');

                /*
            |--------------------------------------------------------------------------
            | STEP 4: Draft quantity restriction
            |--------------------------------------------------------------------------
            |
            | If the original sale is draft, existing item quantities
            | cannot be changed. Removed items are allowed.
            |
            */

                if ($oldStatus === 'draft') {

                    foreach ($validated['items'] as $row) {

                        $itemId = (int) $row['item_id'];

                        if ($oldItemsByItemId->has($itemId)) {

                            $originalQty = (float) $oldItemsByItemId[$itemId]->qty;
                            $submittedQty = (float) $row['qty'];

                            if (abs($originalQty - $submittedQty) > 0.000001) {
                                throw ValidationException::withMessages([
                                    'items' => 'Quantity cannot be changed for existing draft items.',
                                ]);
                            }
                        }
                    }
                }

                /*
            |--------------------------------------------------------------------------
            | STEP 5: Reverse previous journal
            |--------------------------------------------------------------------------
            */

                if ($oldStatus === 'completed') {
                    Accounting::reverse(Sale::class, $sale->id);
                }

                /*
            |--------------------------------------------------------------------------
            | STEP 6: Restore previous stock and weighted-average cost
            |--------------------------------------------------------------------------
            |
            | Restore ALL old items, including removed items.
            |
            */

                foreach ($oldItems as $oldItem) {

                    $stock = BranchItemStock::where('branch_id', $branchId)
                        ->where('item_id', $oldItem->item_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw ValidationException::withMessages([
                            'items' => "Stock record not found for item ID {$oldItem->item_id}.",
                        ]);
                    }

                    $currentQty = (float) $stock->qty;
                    $restoredQty = (float) $oldItem->qty;
                    $oldBasePrice = (float) $oldItem->base_price;

                    $newQty = $currentQty + $restoredQty;

                    // Restore weighted-average valuation.
                    $stock->average_cost = $newQty > 0
                        ? (
                            ($currentQty * (float) $stock->average_cost)
                            + ($restoredQty * $oldBasePrice)
                        ) / $newQty
                        : 0;

                    $stock->qty = $newQty;
                    $stock->save();
                }

                /*
            |--------------------------------------------------------------------------
            | STEP 7: Delete old sale items
            |--------------------------------------------------------------------------
            |
            | Only submitted items will be recreated.
            |
            */

                SaleItem::where('sale_id', $sale->id)->delete();

                /*
            |--------------------------------------------------------------------------
            | STEP 8: Re-create submitted items
            |--------------------------------------------------------------------------
            */

                $totalUsd = 0;
                $totalLkr = 0;
                $totalCogs = 0;

                $exchangeRate = (float) $validated['exchange_rate'];

                foreach ($validated['items'] as $row) {

                    $itemId = (int) $row['item_id'];
                    $qty = (float) $row['qty'];

                    // Always use the updated selling price from the form.
                    $usdPrice = (float) $row['sale_price_foreign'];

                    /*
                |--------------------------------------------------------------------------
                | Lock current branch stock
                |--------------------------------------------------------------------------
                */

                    $stock = BranchItemStock::where('branch_id', $branchId)
                        ->where('item_id', $itemId)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw ValidationException::withMessages([
                            'items' => "Stock record not found for item ID {$itemId}.",
                        ]);
                    }

                    $availableQty = (float) $stock->qty;

                    if ($availableQty < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient stock for item ID {$itemId}. "
                                . 'Available: ' . number_format($availableQty, 3)
                                . ', requested: ' . number_format($qty, 3),
                        ]);
                    }

                    /*
                |--------------------------------------------------------------------------
                | Determine base price
                |--------------------------------------------------------------------------
                |
                | Original sale was draft:
                |   Existing item = original sale_items.base_price
                |   New item = current branch average_cost
                |
                | Original sale was confirmed:
                |   All items = current branch average_cost
                |
                */

                    if ($oldStatus === 'draft' && $oldItemsByItemId->has($itemId)) {

                        $basePrice = (float) $oldItemsByItemId
                            ->get($itemId)
                            ->base_price;
                    } else {

                        $basePrice = (float) $stock->average_cost;
                    }

                    /*
                |--------------------------------------------------------------------------
                | Calculate amounts
                |--------------------------------------------------------------------------
                */

                    $subtotalUsd = $qty * $usdPrice;
                    $salePriceLkr = $usdPrice * $exchangeRate;
                    $subtotalLkr = $subtotalUsd * $exchangeRate;

                    $itemCogs = $qty * $basePrice;

                    /*
                |--------------------------------------------------------------------------
                | Deduct branch stock
                |--------------------------------------------------------------------------
                */

                    $stock->qty = $availableQty - $qty;
                    $stock->save();

                    /*
                |--------------------------------------------------------------------------
                | Create sale item
                |--------------------------------------------------------------------------
                */

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'item_id' => $itemId,
                        'qty' => $qty,

                        'base_price' => $basePrice,

                        'sale_price_foreign' => $usdPrice,
                        'sub_total_foreign' => $subtotalUsd,

                        'sale_price' => $salePriceLkr,
                        'subtotal' => $subtotalLkr,
                    ]);

                    $totalUsd += $subtotalUsd;
                    $totalLkr += $subtotalLkr;
                    $totalCogs += $itemCogs;
                }

                /*
            |--------------------------------------------------------------------------
            | STEP 9: Update sale
            |--------------------------------------------------------------------------
            */

                $sale->customer_id = $customer->id;
                $sale->exchange_rate = $exchangeRate;
                $sale->total_foreign = $totalUsd;
                $sale->total = $totalLkr;
                $sale->status = $newStatus;
                $sale->save();

                /*
            |--------------------------------------------------------------------------
            | STEP 10: Post accounting only when confirmed
            |--------------------------------------------------------------------------
            */

                if ($newStatus === 'completed') {

                    $journal = Accounting::postJournal([
                        'branch_id' => $branchId,
                        'date' => $sale->sale_date,
                        'description' => 'Export Sale - Invoice ' . $sale->invoice_id,

                        'entries' => [

                            // Customer receivable
                            [
                                'ledger_id' => 6,
                                'sub_ledger_id' => $customer->receivable_sub_ledger_id,
                                'debit' => $totalLkr,
                                'credit' => 0,
                            ],

                            // Export sales revenue
                            [
                                'ledger_id' => 12,
                                'sub_ledger_id' => null,
                                'debit' => 0,
                                'credit' => $totalLkr,
                            ],

                            // Cost of goods sold
                            [
                                'ledger_id' => 14,
                                'sub_ledger_id' => null,
                                'debit' => $totalCogs,
                                'credit' => 0,
                            ],

                            // Inventory
                            [
                                'ledger_id' => 7,
                                'sub_ledger_id' => 1,
                                'debit' => 0,
                                'credit' => $totalCogs,
                            ],
                        ],
                    ]);

                    JournalEntryReference::create([
                        'journal_entry_id' => $journal->id,
                        'model_type' => Sale::class,
                        'model_id' => $sale->id,
                        'action' => 'updated',
                    ]);
                }
            });

            return redirect()->route('export-sales.index')
                ->with(
                    'success',
                    $validated['status'] === 'draft'
                        ? 'Export sale draft updated successfully.'
                        : 'Export sale confirmed/updated successfully.'
                );
        } catch (ValidationException $e) {

            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {

            throw $e;
        } catch (\Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }



    public function destroy(int $id)
    {
        try {
            DB::transaction(function () use ($id) {

                $branchId = (int) auth()->user()->branch_id;

                // Lock the sale
                $sale = Sale::lockForUpdate()->findOrFail($id);

                // Ensure the sale belongs to the logged-in user's branch
                if ((int) $sale->branch_id !== $branchId) {
                    abort(403, 'You are not allowed to cancel this sale.');
                }

                // Prevent cancelling an already-cancelled sale
                if ($sale->status === 'cancelled') {
                    throw new \Exception('This sale has already been cancelled.');
                }

                // Lock the sale items
                $saleItems = SaleItem::where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($saleItems as $saleItem) {

                    // Lock the relevant branch stock
                    $stock = BranchItemStock::where('branch_id', $branchId)
                        ->where('item_id', $saleItem->item_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw new \Exception(
                            "Branch stock not found for item ID {$saleItem->item_id}."
                        );
                    }

                    // Restore sold quantity to branch stock.
                    // Do not change average_cost when cancelling a sale.
                    $stock->qty = (float) $stock->qty + (float) $saleItem->qty;
                    $stock->save();
                }

                // Reverse the accounting entries associated with this sale
                Accounting::reverse(Sale::class, $sale->id);

                // Mark the sale as cancelled
                $sale->update([
                    'status' => 'cancelled',
                ]);
            });

            return redirect()
                ->route('sales.index')
                ->with('success', 'Sale cancelled successfully.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {

            // Preserve HTTP errors such as 403 and 404
            throw $e;
        } catch (\Throwable $e) {

            report($e);

            return back()->with(
                'error',
                'Unable to cancel sale: ' . $e->getMessage()
            );
        }
    }

    private function generateInvoiceId($customerName)
    {
        $prefix = "ZAM";

        // CUSTOMER CODE (3 letters)
        $customerCode = strtoupper(
            substr(preg_replace('/[^A-Za-z]/', '', $customerName), 0, 3)
        );

        // YEAR (2026 → 26)
        $year = date('y');

        // Get last invoice of same year
        $lastSale = Sale::whereYear('created_at', date('Y'))
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;

        if ($lastSale) {

            $parts = explode('/', $lastSale->invoice_id);

            $lastNumber = end($parts);

            $nextNumber = ((int)$lastNumber) + 1;
        }

        $nextNumber = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        return "{$prefix}/{$customerCode}/{$year}/{$nextNumber}";
    }

    function destroyExport(int $id)
    {
        try {
            DB::transaction(function () use ($id) {

                $branchId = (int) auth()->user()->branch_id;

                // Lock the sale
                $sale = Sale::lockForUpdate()->findOrFail($id);

                // Ensure the sale belongs to the logged-in user's branch
                if ((int) $sale->branch_id !== $branchId) {
                    abort(403, 'You are not allowed to cancel this sale.');
                }

                // Prevent cancelling an already-cancelled sale
                if ($sale->status === 'cancelled') {
                    throw new \Exception('This sale has already been cancelled.');
                }

                // Lock the sale items
                $saleItems = SaleItem::where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($saleItems as $saleItem) {

                    // Lock the relevant branch stock
                    $stock = BranchItemStock::where('branch_id', $branchId)
                        ->where('item_id', $saleItem->item_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw new \Exception(
                            "Branch stock not found for item ID {$saleItem->item_id}."
                        );
                    }

                    // Restore sold quantity to branch stock.
                    // Do not change average_cost when cancelling a sale.
                    $stock->qty = (float) $stock->qty + (float) $saleItem->qty;
                    $stock->save();
                }

                // Reverse the accounting entries associated with this sale
                Accounting::reverse(Sale::class, $sale->id);

                // Mark the sale as cancelled
                $sale->update([
                    'status' => 'cancelled',
                ]);
            });

            return redirect()
                ->route('sales.index')
                ->with('success', 'Sale cancelled successfully.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {

            // Preserve HTTP errors such as 403 and 404
            throw $e;
        } catch (\Throwable $e) {

            report($e);

            return back()->with(
                'error',
                'Unable to cancel sale: ' . $e->getMessage()
            );
        }
    }

    public function invoicePdf(Request $request, $id)
    {
        $request->validate([
            'company_profile_id' => [
                'nullable',
                'integer',
                'exists:invoice_company_profiles,id',
            ],
        ]);

        $sale = Sale::with([
            'items.item',
            'customer'
        ])->findOrFail($id);


        /*
    |--------------------------------------------------------------------------
    | Branch Security
    |--------------------------------------------------------------------------
    */

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to view this sale.');
        }


        /*
    |--------------------------------------------------------------------------
    | Company Profile
    |--------------------------------------------------------------------------
    */

        if ($request->filled('company_profile_id')) {

            $companyProfile = InvoiceCompanyProfile::where('status', true)
                ->findOrFail($request->company_profile_id);
        } else {

            $companyProfile = (object) [
                'title' => 'MR - ZAM HOLDINGS (PVT) LTD',
                'address' => '',
            ];
        }


        /*
    |--------------------------------------------------------------------------
    | Previous Sales
    |--------------------------------------------------------------------------
    */

        $previousSalesTotal = Sale::where('customer_id', $sale->customer_id)
            ->where('id', '<', $sale->id)
            ->sum('total');


        /*
    |--------------------------------------------------------------------------
    | Customer Payments
    |--------------------------------------------------------------------------
    */

        $customerPayments = SalesPayment::where(
            'customer_id',
            $sale->customer_id
        )->sum('amount');


        /*
    |--------------------------------------------------------------------------
    | Previous Payments
    |--------------------------------------------------------------------------
    */

        $previousPaymentsTotal = min(
            $customerPayments,
            $previousSalesTotal
        );


        /*
    |--------------------------------------------------------------------------
    | Previous Outstanding
    |--------------------------------------------------------------------------
    */

        $previousOutstanding = max(
            0,
            $previousSalesTotal - $previousPaymentsTotal
        );


        /*
    |--------------------------------------------------------------------------
    | Current Invoice
    |--------------------------------------------------------------------------
    */

        $currentInvoice = $sale->total;


        /*
    |--------------------------------------------------------------------------
    | Current Payment
    |--------------------------------------------------------------------------
    */

        $currentPayment = max(
            0,
            $customerPayments - $previousSalesTotal
        );

        $currentPayment = min(
            $currentPayment,
            $currentInvoice
        );


        /*
    |--------------------------------------------------------------------------
    | Current Balance
    |--------------------------------------------------------------------------
    */

        $currentBalance = max(
            0,
            $currentInvoice - $currentPayment
        );


        /*
    |--------------------------------------------------------------------------
    | Total Payable
    |--------------------------------------------------------------------------
    */

        $totalPayable =
            $previousOutstanding +
            $currentInvoice;


        /*
    |--------------------------------------------------------------------------
    | Group Same Items
    |--------------------------------------------------------------------------
    */

        $groupedItems = $sale->items
            ->groupBy('item_id')
            ->map(function ($rows) {

                return (object) [
                    'item'       => $rows->first()->item,
                    'qty'        => $rows->sum('qty'),
                    'sale_price' => $rows->first()->sale_price,
                    'subtotal'   => $rows->sum('subtotal'),
                ];
            })
            ->values();

        /*
|--------------------------------------------------------------------------
| Group Parent + Child Items
|--------------------------------------------------------------------------
*/

        $groupedItems = $groupedItems
            ->groupBy(function ($row) {

                // Parent item
                if (is_null($row->item->parent_id)) {
                    return $row->item->id;
                }

                // Child item → group under parent
                return $row->item->parent_id;
            })
            ->map(function ($rows) {

                // Find the parent row
                $parentRow = $rows->first(function ($row) {
                    return is_null($row->item->parent_id);
                });

                /*
        |--------------------------------------------------------------------------
        | Parent exists
        |--------------------------------------------------------------------------
        */

                if ($parentRow) {

                    // Parent + all children weights
                    $totalWeight = $rows->sum('qty');

                    return (object) [
                        'item'       => $parentRow->item,
                        'qty'        => $rows->sum('qty'),


                        // Parent rate
                        'sale_price' => $parentRow->sale_price,

                        // Parent rate × combined weight
                        'subtotal'   => $totalWeight * $parentRow->sale_price,
                    ];
                }

                /*
        |--------------------------------------------------------------------------
        | Child exists without parent in this sale
        |--------------------------------------------------------------------------
        */

                $first = $rows->first();

                return (object) [
                    'item'       => $first->item,
                    'qty'        => $rows->sum('qty'),
                    'sale_price' => $first->sale_price,
                    'subtotal'   => $rows->sum('subtotal'),
                ];
            })
            ->values();


        $invoiceCompanyProfiles = InvoiceCompanyProfile::where('status', true)->get();

        /*
    |--------------------------------------------------------------------------
    | Generate PDF
    |--------------------------------------------------------------------------
    */

        $pdf = Pdf::loadView('sales.invoice-pdf', compact(
            'sale',
            'groupedItems',
            'previousOutstanding',
            'currentInvoice',
            'currentPayment',
            'currentBalance',
            'totalPayable',
            'companyProfile'
        ));

        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream(
            'Invoice-' . $sale->id . '.pdf'
        );
    }

    public function invoiceExportold($id)
    {
        $sale = Sale::with([
            'customer',
            'items.item'
        ])->findOrFail($id);

        $invoiceCompanyProfiles = InvoiceCompanyProfile::where('status', true)
            ->orderBy('title')
            ->get();

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to view this sale.');
        }

        $groupedItems = $sale->items
            ->groupBy('item_id')
            ->map(function ($rows) {

                $first = $rows->first();

                return (object) [
                    'item' => $first->item,
                    'qty' => $rows->sum('qty'),
                    'sale_price_foreign' => $rows->sum('sub_total_foreign') / max($rows->sum('qty'), 1),
                    'sub_total_foreign' => $rows->sum('sub_total_foreign'),
                ];
            })
            ->values();

        /*
|--------------------------------------------------------------------------
| Group Parent + Child Items
|--------------------------------------------------------------------------
*/

        $groupedItems = $groupedItems
            ->groupBy(function ($row) {

                // Parent item
                if (is_null($row->item->parent_id)) {
                    return $row->item->id;
                }

                // Child item → group under parent
                return $row->item->parent_id;
            })
            ->map(function ($rows) {

                // Find parent item
                $parentRow = $rows->first(function ($row) {
                    return is_null($row->item->parent_id);
                });

                if ($parentRow) {

                    // Parent + all children quantity
                    $totalQty = $rows->sum('qty');

                    // Use parent's foreign rate
                    $parentRate = $parentRow->sale_price_foreign;

                    return (object) [
                        'item' => $parentRow->item,
                        'qty' => $totalQty,
                        'sale_price_foreign' => $parentRate,
                        'sub_total_foreign' => $totalQty * $parentRate,
                    ];
                }

                /*
        |--------------------------------------------------------------------------
        | Child without parent in this sale
        |--------------------------------------------------------------------------
        */

                $first = $rows->first();

                return (object) [
                    'item' => $first->item,
                    'qty' => $rows->sum('qty'),
                    'sale_price_foreign' => $first->sale_price_foreign,
                    'sub_total_foreign' => $rows->sum('sub_total_foreign'),
                ];
            })
            ->values();



        /*
    |--------------------------------------------------------------------------
    | Generate PDF
    |--------------------------------------------------------------------------
    */

        $pdf = Pdf::loadView('sales.invoice-pdf', compact(
            'sale',
            'groupedItems',
            'previousOutstanding',
            'currentInvoice',
            'currentPayment',
            'currentBalance',
            'totalPayable',
            'companyProfile'
        ));

        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream(
            'Invoice-' . $sale->id . '.pdf'
        );
    }

    public function invoiceExportPdf(Request $request, $id)
    {
        $request->validate([
            'company_profile_id' => [
                'nullable',
                'integer',
                'exists:invoice_company_profiles,id',
            ],
        ]);


        /*
    |--------------------------------------------------------------------------
    | Sale
    |--------------------------------------------------------------------------
    */

        $sale = Sale::with([
            'customer',
            'items.item'
        ])->findOrFail($id);


        /*
    |--------------------------------------------------------------------------
    | Branch Security
    |--------------------------------------------------------------------------
    */

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to view this sale.');
        }


        /*
    |--------------------------------------------------------------------------
    | Company Profile
    |--------------------------------------------------------------------------
    */

        if ($request->filled('company_profile_id')) {

            $companyProfile = InvoiceCompanyProfile::where('status', true)
                ->findOrFail($request->company_profile_id);
        } else {

            $companyProfile = (object) [
                'title' => 'MR - ZAM HOLDINGS (PVT) LTD',
                'address' => '',
            ];
        }


        /*
    |--------------------------------------------------------------------------
    | Group Same Items
    |--------------------------------------------------------------------------
    */

        $groupedItems = $sale->items
            ->groupBy('item_id')
            ->map(function ($rows) {

                $first = $rows->first();

                return (object) [
                    'item' => $first->item,

                    'qty' => $rows->sum('qty'),

                    'sale_price_foreign' =>
                    $rows->sum('sub_total_foreign')
                        / max($rows->sum('qty'), 1),

                    'sub_total_foreign' =>
                    $rows->sum('sub_total_foreign'),
                ];
            })
            ->values();

        /*
|--------------------------------------------------------------------------
| Group Parent + Child Items
|--------------------------------------------------------------------------
*/

        $groupedItems = $groupedItems
            ->groupBy(function ($row) {

                // Parent item
                if (is_null($row->item->parent_id)) {
                    return $row->item->id;
                }

                // Child item → group under parent
                return $row->item->parent_id;
            })
            ->map(function ($rows) {

                // Find parent item
                $parentRow = $rows->first(function ($row) {
                    return is_null($row->item->parent_id);
                });

                if ($parentRow) {

                    // Parent + all children quantity
                    $totalQty = $rows->sum('qty');

                    // Use parent's foreign rate
                    $parentRate = $parentRow->sale_price_foreign;

                    return (object) [
                        'item' => $parentRow->item,
                        'qty' => $totalQty,
                        'sale_price_foreign' => $parentRate,
                        'sub_total_foreign' => $totalQty * $parentRate,
                    ];
                }

                /*
        |--------------------------------------------------------------------------
        | Child without parent in this sale
        |--------------------------------------------------------------------------
        */

                $first = $rows->first();

                return (object) [
                    'item' => $first->item,
                    'qty' => $rows->sum('qty'),
                    'sale_price_foreign' => $first->sale_price_foreign,
                    'sub_total_foreign' => $rows->sum('sub_total_foreign'),
                ];
            })
            ->values();



        /*
    |--------------------------------------------------------------------------
    | Generate PDF
    |--------------------------------------------------------------------------
    */

        $pdf = Pdf::loadView(
            'sales.export-invoice-pdf',
            compact(
                'sale',
                'groupedItems',
                'companyProfile'
            )
        );


        $pdf->setPaper('A4', 'portrait');


        return $pdf->stream(
            'Export-Invoice-' . $sale->id . '.pdf'
        );
    }

    public function storeAmendment(Request $request, $saleId)
    {
        $sale = Sale::with('customer')
            ->findOrFail($saleId);

        if ((int) $sale->branch_id !== (int) auth()->user()->branch_id) {
            abort(403, 'You are not allowed to update this sale.');
        }


        /*
    |--------------------------------------------------------------------------
    | Validate
    |--------------------------------------------------------------------------
    */

        $validated = $request->validate([

            'amendment_date' => [
                'required',
                'date',
            ],

            'amount' => [
                'required',
                'numeric',
                'not_in:0',
            ],

            'reason' => [
                'required',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

        ]);

        $amount = (float) $request->amount;

        $absoluteAmount = abs($amount);

        if ($absoluteAmount <= 0) {
            return back()
                ->withErrors([
                    'amount' => 'Amendment amount cannot be zero.'
                ])
                ->withInput();
        }

        $amendment = SalesAmendment::create([

            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id,
            'amendment_date' => $validated['amendment_date'],
            'amount' => $validated['amount'],
            'reason' => $validated['reason'],
            'notes' => $validated['notes'] ?? null,
            'status' => 'approved',
            'created_by' => auth()->id(),
        ]);

        if ($amount > 0) {

            /*
    |--------------------------------------------------------------------------
    | POSITIVE AMENDMENT
    |--------------------------------------------------------------------------
    |
    | Supplier payable increases
    |
    | Debit  Purchase Adjustment
    | Credit Supplier Payable
    |
    */

            $journal = Accounting::postJournal([

                'branch_id' => auth()->user()->branch_id,

                'date' => $amendment->amendment_date,

                'description' =>
                'Customer Amendment +' .
                    number_format($absoluteAmount, 2) .
                    ' - Customer #' . $sale->customer->id,

                'entries' => [

                    [
                        'ledger_id' => 7,
                        'sub_ledger_id' => 1,
                        'debit' => $absoluteAmount,
                        'credit' => 0,
                    ],

                    [
                        'ledger_id' => 8,
                        'sub_ledger_id' => $sale->customer->liability_sub_ledger_id,
                        'debit' => 0,
                        'credit' => $absoluteAmount,
                    ],

                ],
            ]);
        } else {

            /*
    |--------------------------------------------------------------------------
    | NEGATIVE AMENDMENT
    |--------------------------------------------------------------------------
    |
    | Supplier payable decreases
    |
    | Debit  Supplier Payable
    | Credit Purchase Adjustment
    |
    */

            $journal = Accounting::postJournal([

                'branch_id' => auth()->user()->branch_id,
                'date' => $amendment->amendment_date,
                'description' =>
                'Customer Amendment -' .
                    number_format($absoluteAmount, 2) .
                    ' - Customer #' . $sale->customer->id,

                'entries' => [

                    [
                        'ledger_id' => 8,

                        'sub_ledger_id' =>
                        $sale->customer->liability_sub_ledger_id,

                        'debit' => $absoluteAmount,

                        'credit' => 0,
                    ],

                    [
                        'ledger_id' => 7,

                        'sub_ledger_id' => 1,

                        'debit' => 0,

                        'credit' => $absoluteAmount,
                    ],

                ],
            ]);
        }

        JournalEntryReference::create([
            'journal_entry_id' => $journal->id,

            'model_type' => SalesAmendment::class,

            'model_id' => $amendment->id,

            'action' => 'created',
        ]);


        return redirect()
            ->back()
            ->with(
                'success',
                'Sale amendment added successfully.'
            );
    }

    private function resolveLookup($model, $value)
    {
        if (blank($value)) {
            return null;
        }

        return $model::firstOrCreate([
            'name' => trim($value),
        ])->id;
    }
}
