<?php

namespace App\Http\Controllers;

use App\Models\AccountType;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InvoiceProfitReport;
use App\Models\InvoiceProfitReportItem;
use App\Models\JournalEntryDetail;
use App\Models\Ledger;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Item;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function itemProfitAnalysis(Request $request)
    {
        $from = $request->from;
        $to   = $request->to;

        $query = SaleItem::query()
            ->join('items', 'sale_items.item_id', '=', 'items.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.branch_id', auth()->user()->branch_id);

        if ($from) {
            $query->whereDate('sales.sale_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('sales.sale_date', '<=', $to);
        }

        $report = $query
            ->select(
                'sale_items.item_id',
                'items.name as item_name',

                DB::raw('SUM(sale_items.qty) as sold_qty'),

                DB::raw('SUM(sale_items.qty * sale_items.sale_price) as sales_amount'),

                DB::raw('SUM(sale_items.qty * sale_items.base_price) as cost_amount'),

                DB::raw('SUM((sale_items.qty * sale_items.sale_price) -
                             (sale_items.qty * sale_items.base_price))
                             as gross_profit')
            )
            ->groupBy(
                'sale_items.item_id',
                'items.name'
            )
            ->orderBy('items.name')
            ->get();

        return view(
            'reports.item-profit-analysis',
            compact(
                'report',
                'from',
                'to'
            )
        );
    }

    public function itemProfitAnalysisPdf(Request $request)
    {
        $from = $request->from;
        $to = $request->to;

        $query = SaleItem::query()
            ->join('items', 'sale_items.item_id', '=', 'items.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.branch_id', auth()->user()->branch_id);

        if ($from) {
            $query->whereDate('sales.sale_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('sales.sale_date', '<=', $to);
        }

        $report = $query
            ->select(
                'sale_items.item_id',
                'items.name as item_name',
                DB::raw('SUM(sale_items.qty) as sold_qty'),
                DB::raw('SUM(sale_items.qty * sale_items.sale_price) as sales_amount'),
                DB::raw('SUM(sale_items.qty * sale_items.base_price) as cost_amount'),
                DB::raw('SUM(
                (sale_items.qty * sale_items.sale_price) -
                (sale_items.qty * sale_items.base_price)
            ) as gross_profit')
            )
            ->groupBy(
                'sale_items.item_id',
                'items.name'
            )
            ->orderBy('items.name')
            ->get();

        $totals = [
            'qty' => $report->sum('sold_qty'),
            'sales' => $report->sum('sales_amount'),
            'cost' => $report->sum('cost_amount'),
            'profit' => $report->sum('gross_profit'),
        ];

        $totals['profit_percentage'] = $totals['sales'] > 0
            ? ($totals['profit'] / $totals['sales']) * 100
            : 0;

        $pdf = Pdf::loadView(
            'reports.item-profit-analysis-pdf',
            compact('report', 'from', 'to', 'totals')
        )->setPaper('a4', 'landscape');

        return $pdf->download('Item-Profit-Analysis.pdf');
    }



    public function invoiceProfitAnalysis(Request $request)
    {
        $sales = Sale::with('customer')
        ->where('branch_id', auth()->user()->branch_id)
            ->whereHas('customer', function ($q) {
                $q->where('customer_type', 'export');
            })
            ->latest()
            ->get();

        $sale = null;
        $report = null;
        $items = collect();

        // Available items for Add Item dropdown
        $allItems = Item::orderBy('name')->get(['id', 'name']);

        if ($request->filled('sale_id')) {

            $sale = Sale::with('customer')
                ->findOrFail($request->sale_id);

            // Original invoice items
            $invoiceItems = DB::table('sale_items')
                ->join('items', 'sale_items.item_id', '=', 'items.id')
                ->where('sale_items.sale_id', $sale->id)
                ->select(
                    'sale_items.item_id',
                    'items.name',
                    DB::raw('SUM(sale_items.qty) as qty'),
                    DB::raw('ROUND(SUM(sale_items.qty * sale_items.base_price) / NULLIF(SUM(sale_items.qty), 0), 2) as avg_cost')
                )
                ->groupBy(
                    'sale_items.item_id',
                    'items.name'
                )
                ->orderBy('items.name')
                ->get();

            // Saved analysis report
            $report = InvoiceProfitReport::with('items')
                ->where('sale_id', $sale->id)
                ->first();

            $reportItems = $report
                ? $report->items->keyBy('item_id')
                : collect();

            // Start with original invoice items
            $items = $invoiceItems->map(function ($invItem) use ($reportItems) {

                $rep = $reportItems[$invItem->item_id] ?? null;

                return (object) [
                    'item_id' => $invItem->item_id,
                    'name' => $invItem->name,

                    'qty' => $invItem->qty,

                    'analysis_qty' => $rep->qty ?? $invItem->qty,

                    'avg_cost' => $invItem->avg_cost,

                    'sale_price_usd' => $rep->sale_price_usd ?? 0,

                    'market_price' => $rep->market_price ?? 0,
                ];
            });

            // Add saved additional items
            foreach ($reportItems as $rep) {

                // Skip items already in original invoice
                if ($items->contains('item_id', $rep->item_id)) {
                    continue;
                }

                $item = $allItems->firstWhere('id', $rep->item_id);

                if (!$item) {
                    continue;
                }

                $items->push((object) [
                    'item_id' => $rep->item_id,
                    'name' => $item->name,

                    // Not in original invoice
                    'qty' => 0,

                    'analysis_qty' => $rep->qty,

                    // No average cost calculation
                    'avg_cost' => 0,

                    'sale_price_usd' => $rep->sale_price_usd ?? 0,

                    'market_price' => $rep->market_price ?? 0,
                ]);
            }
        }

        return view(
            'reports.invoice-profit-analysis',
            compact(
                'sales',
                'sale',
                'items',
                'report',
                'allItems'
            )
        );
    }




    public function invoiceProfitAnalysisStore(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'exchange_rate' => 'required|numeric|gt:0',
            'fp_perkg' => 'required|numeric|min:0',

            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.sale_price_usd' => 'required|numeric|min:0',
            'items.*.market_price' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {

            // Save report header
            $report = InvoiceProfitReport::updateOrCreate(
                ['sale_id' => $request->sale_id],
                [
                    'exchange_rate' => $request->exchange_rate,
                    'fp_perkg' => $request->fp_perkg,
                    'created_by' => auth()->id(),
                ]
            );

            // Remove previous report items
            InvoiceProfitReportItem::where('report_id', $report->id)->delete();

            // Insert updated report items
            foreach ($request->items as $item) {

                InvoiceProfitReportItem::create([
                    'report_id' => $report->id,
                    'item_id' => $item['item_id'],
                    'qty' => $item['qty'],
                    'sale_price_usd' => $item['sale_price_usd'],
                    'market_price' => $item['market_price'],
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Report saved successfully',
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function indexBranchComparison()
    {
        $branches = Branch::orderBy('name')->get();

        $suppliers = Supplier::orderBy('name')->get();

        $categories = Category::orderBy('name')->get();

        return view(
            'reports.branch-comparison.index',
            compact(
                'branches',
                'suppliers',
                'categories'
            )
        );
    }

    public function generateBranchComparison(Request $request)
    {
        $request->validate([
            'branch_id'     => 'required|integer',
            'supplier_id'   => 'required|integer',
            'sales_from'    => 'required|date',
            'sales_to'      => 'required|date',
            'purchase_from' => 'required|date',
            'purchase_to'   => 'required|date',
            'category_id'   => 'nullable|integer',
        ]);

        /*
    |--------------------------------------------------------------------------
    | Sales Qty
    |--------------------------------------------------------------------------
    */

        $salesQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('items', 'items.id', '=', 'sale_items.item_id')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->where('sales.branch_id', $request->branch_id)
            ->whereBetween('sales.sale_date', [
                $request->sales_from,
                $request->sales_to
            ]);

        if ($request->filled('category_id')) {
            $salesQuery->where('items.category_id', $request->category_id);
        }

        $sales = $salesQuery
            ->select(
                'sale_items.item_id',
                DB::raw('SUM(sale_items.qty) as sales_qty')
            )
            ->groupBy('sale_items.item_id')
            ->pluck('sales_qty', 'item_id');



        /*
    |--------------------------------------------------------------------------
    | Purchase Qty
    |--------------------------------------------------------------------------
    */

        $purchaseQuery = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->join('items', 'items.id', '=', 'purchase_items.item_id')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->where('purchases.supplier_id', $request->supplier_id)
            ->whereBetween('purchases.purchase_date', [
                $request->purchase_from,
                $request->purchase_to
            ]);

        if ($request->filled('category_id')) {
            $purchaseQuery->where('items.category_id', $request->category_id);
        }

        $purchases = $purchaseQuery
            ->select(
                'purchase_items.item_id',
                DB::raw('SUM(purchase_items.qty) as purchase_qty')
            )
            ->groupBy('purchase_items.item_id')
            ->pluck('purchase_qty', 'item_id');


        /*
    |--------------------------------------------------------------------------
    | Get Items
    |--------------------------------------------------------------------------
    */

        $items = DB::table('items')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->when($request->category_id, function ($q) use ($request) {
                $q->where('items.category_id', $request->category_id);
            })
            ->select(
                'items.id',
                'items.name',
                'items.category_id',
                'categories.name as category_name'
            )
            ->orderBy('categories.name')
            ->orderBy('items.name')
            ->get();


        /*
    |--------------------------------------------------------------------------
    | Build Report
    |--------------------------------------------------------------------------
    */

        $report = collect();



        foreach ($items as $item) {

            $purchaseQty = (float) ($purchases[$item->id] ?? 0);

            $salesQty = (float) ($sales[$item->id] ?? 0);

            // Include only items with purchases AND sales
            if ($purchaseQty <= 0 && $salesQty <= 0) {
                continue;
            }

            $difference = $purchaseQty - $salesQty;

            $report->push([

                'category_id' => $item->category_id,
                'category_name' => $item->category_name,
                'item_name' => $item->name,
                'purchase_qty' => $purchaseQty,
                'sales_qty' => $salesQty,
                'difference_qty' => $difference,
            ]);
        }


        /*
    |--------------------------------------------------------------------------
    | Group by Category
    |--------------------------------------------------------------------------
    */

        $groupedReport = $report->groupBy('category_name');


        return view(
            'reports.branch-comparison.report',
            [
                'report'     => $groupedReport,
                'branch'     => Branch::find($request->branch_id),
                'supplier'   => Supplier::find($request->supplier_id),
                'requestData' => $request->all(),
            ]
        );
    }

    public function customerSummaryLocal(Request $request)
    {
        $customers = Customer::query()
            ->select('customers.*')
            ->where('branch_id', auth()->user()->branch_id)
            ->where('customer_type', 'local')
            ->selectSub(function ($query) {
                $query->from('journal_entry_details')
                    ->selectRaw('COALESCE(SUM(debit), 0)')
                    ->whereColumn(
                        'journal_entry_details.journal_entry_id',
                        'customers.opening_journal_entry_id'
                    );
            }, 'opening_balance')
            ->withSum(['sales as total_sales' => function ($q) {
                $q->where('status', '!=', 'cancelled');
            }], 'total')
            ->withMax(['sales as last_sale_date' => function ($q) {
                $q->where('status', '!=', 'cancelled');
            }], 'sale_date')
            ->withSum('payments as total_paid', 'amount')
            ->orderBy('name')
            ->get();



        $customers->each(function ($customer) {

            $customer->opening_balance =
                (float) ($customer->opening_balance ?? 0);

            $customer->name = $customer->name ?? $customer->consignee_name ?? 'Unnamed Customer';

            $customer->total_sales =
                (float) ($customer->total_sales ?? 0)
                + $customer->opening_balance;

            $customer->outstanding =
                ($customer->total_sales ?? 0) -
                ($customer->total_paid ?? 0);
        });



        return view('reports.customer-summary-local', compact(
            'customers'
        ));
    }

    public function customerSummaryExport(Request $request)
    {
        $customers = Customer::query()
            ->select('customers.*')
            ->where('branch_id', auth()->user()->branch_id)
            ->where('customer_type', 'export')
            ->selectSub(function ($query) {
                $query->from('journal_entry_details')
                    ->selectRaw('COALESCE(SUM(debit), 0)')
                    ->whereColumn(
                        'journal_entry_details.journal_entry_id',
                        'customers.opening_journal_entry_id'
                    );
            }, 'opening_balance')
            ->withSum(['sales as total_sales' => function ($q) {
                $q->where('status', '!=', 'cancelled');
            }], 'total')
            ->withMax(['sales as last_sale_date' => function ($q) {
                $q->where('status', '!=', 'cancelled');
            }], 'sale_date')
            ->withSum('payments as total_paid', 'amount')
            ->orderBy('name')
            ->get();



        $customers->each(function ($customer) {

            $customer->opening_balance =
                (float) ($customer->opening_balance ?? 0);

            $customer->total_sales =
                (float) ($customer->total_sales ?? 0)
                + $customer->opening_balance;

            $customer->outstanding =
                ($customer->total_sales ?? 0) -
                ($customer->total_paid ?? 0);
        });

        return view('reports.customer-summary-export', compact(
            'customers'
        ));
    }


    public function supplierSummary(Request $request)
    {
        $type = $request->supplier_type;
        $balanceFilter = $request->balance_filter;


        $query = Supplier::query()
            ->where('suppliers.branch_id', auth()->user()->branch_id)

            ->when($type, function ($query) use ($type) {
                $query->where('suppliers.supplier_type', $type);
            })

            ->select('suppliers.*')

            // OPENING BALANCE
            ->selectSub(function ($query) {
                $query->from('journal_entry_details as jed')
                    ->selectRaw('COALESCE(SUM(jed.debit), 0)')
                    ->whereColumn(
                        'jed.journal_entry_id',
                        'suppliers.opening_journal_entry_id'
                    );
            }, 'opening_balance')

            // TRADING PURCHASE TOTAL
            ->selectSub(function ($query) {
                $query->from('purchases as p')
                    ->selectRaw('COALESCE(SUM(p.total), 0)')
                    ->whereColumn('p.supplier_id', 'suppliers.id')
                    ->where('p.status', '!=', 'cancelled');
            }, 'trading_purchase_total')

            // TRADING PAYMENT TOTAL
            ->selectSub(function ($query) {
                $query->from('purchase_payments as pp')
                    ->selectRaw('COALESCE(SUM(pp.amount), 0)')
                    ->whereColumn('pp.supplier_id', 'suppliers.id');
            }, 'trading_payment_total')

            // INVENTORY PURCHASE TOTAL
            ->selectSub(function ($query) {
                $query->from('purchase_inventories as pi')
                    ->selectRaw('COALESCE(SUM(pi.total), 0)')
                    ->whereColumn('pi.supplier_id', 'suppliers.id')
                    ->where('pi.status', '!=', 'cancelled');
            }, 'inventory_purchase_total')

            // INVENTORY PAYMENT TOTAL
            ->selectSub(function ($query) {
                $query->from('purchase_inventory_payments as pip')
                    ->selectRaw('COALESCE(SUM(pip.amount), 0)')
                    ->whereColumn('pip.supplier_id', 'suppliers.id');
            }, 'inventory_payment_total')

            // LAST TRADING PURCHASE
            ->selectSub(function ($query) {
                $query->from('purchases as p')
                    ->selectRaw('MAX(p.purchase_date)')
                    ->whereColumn('p.supplier_id', 'suppliers.id')
                    ->where('p.status', '!=', 'cancelled');
            }, 'trading_last_purchase')

            // LAST INVENTORY PURCHASE
            ->selectSub(function ($query) {
                $query->from('purchase_inventories as pi')
                    ->selectRaw('MAX(pi.purchase_date)')
                    ->whereColumn('pi.supplier_id', 'suppliers.id')
                    ->where('pi.status', '!=', 'cancelled');
            }, 'inventory_last_purchase')

            // PURCHASE TOTAL INCLUDING OPENING BALANCE
            ->selectRaw("
            CASE
                WHEN suppliers.supplier_type = 'Trading Goods'
                    THEN
                        COALESCE((
                            SELECT SUM(p.total)
                            FROM purchases p
                            WHERE p.supplier_id = suppliers.id
                              AND p.status != 'cancelled'
                        ), 0)
                        +
                        COALESCE((
                            SELECT SUM(jed.debit)
                            FROM journal_entry_details jed
                            WHERE jed.journal_entry_id =
                                  suppliers.opening_journal_entry_id
                        ), 0)
                ELSE
                        COALESCE((
                            SELECT SUM(pi.total)
                            FROM purchase_inventories pi
                            WHERE pi.supplier_id = suppliers.id
                              AND pi.status != 'cancelled'
                        ), 0)
                        +
                        COALESCE((
                            SELECT SUM(jed.debit)
                            FROM journal_entry_details jed
                            WHERE jed.journal_entry_id =
                                  suppliers.opening_journal_entry_id
                        ), 0)
            END AS purchase_total
        ")

            // PAYMENT TOTAL
            ->selectRaw("
            CASE
                WHEN suppliers.supplier_type = 'Trading Goods'
                    THEN COALESCE((
                        SELECT SUM(pp.amount)
                        FROM purchase_payments pp
                        WHERE pp.supplier_id = suppliers.id
                    ), 0)
                ELSE COALESCE((
                    SELECT SUM(pip.amount)
                    FROM purchase_inventory_payments pip
                    WHERE pip.supplier_id = suppliers.id
                ), 0)
            END AS payment_total
        ")

            // OUTSTANDING BALANCE
            ->selectRaw("
            CASE
                WHEN suppliers.supplier_type = 'Trading Goods'
                    THEN
                        COALESCE((
                            SELECT SUM(p.total)
                            FROM purchases p
                            WHERE p.supplier_id = suppliers.id
                              AND p.status != 'cancelled'
                        ), 0)
                        +
                        COALESCE((
                            SELECT SUM(jed.debit)
                            FROM journal_entry_details jed
                            WHERE jed.journal_entry_id =
                                  suppliers.opening_journal_entry_id
                        ), 0)
                        -
                        COALESCE((
                            SELECT SUM(pp.amount)
                            FROM purchase_payments pp
                            WHERE pp.supplier_id = suppliers.id
                        ), 0)
                ELSE
                        COALESCE((
                            SELECT SUM(pi.total)
                            FROM purchase_inventories pi
                            WHERE pi.supplier_id = suppliers.id
                              AND pi.status != 'cancelled'
                        ), 0)
                        +
                        COALESCE((
                            SELECT SUM(jed.debit)
                            FROM journal_entry_details jed
                            WHERE jed.journal_entry_id =
                                  suppliers.opening_journal_entry_id
                        ), 0)
                        -
                        COALESCE((
                            SELECT SUM(pip.amount)
                            FROM purchase_inventory_payments pip
                            WHERE pip.supplier_id = suppliers.id
                        ), 0)
            END AS outstanding
        ");

        // APPLY YOUR BALANCE FILTER
        // Keep the comparison values matching your existing Blade dropdown.
        if (isset($balanceFilter)) {
            $query->havingRaw('outstanding > ?', [$balanceFilter]);
        }

        $suppliers = $query
            ->orderBy('suppliers.name')
            ->get();

        return view('reports.supplier-summary', compact(
            'suppliers',
            'type',
            'balanceFilter'
        ));
    }

    /**
     * Trial Balance
     */


    public function trialBalance(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date'   => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->from_date
            ?? now()->startOfMonth()->format('Y-m-d');

        $toDate = $request->to_date
            ?? now()->format('Y-m-d');

        // Get all ledgers, including ledgers without transactions
        $ledgers = Ledger::with('subLedgers')
            ->orderBy('id')
            ->get();

        // Get journal totals for the selected period
        $journalTotals = JournalEntryDetail::query()
            ->select(
                'ledger_id',
                'sub_ledger_id',
                DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(credit), 0) as total_credit')
            )
            ->whereHas('journalEntry', function ($query) use (
                $fromDate,
                $toDate
            ) {
                $query->whereDate('journal_date', '>=', $fromDate)
                    ->whereDate('journal_date', '<=', $toDate);
            })
            ->groupBy('ledger_id', 'sub_ledger_id')
            ->get();

        // Build lookup and combine NULL/0 subledger IDs as ledger-own entries
        $journalLookup = [];

        foreach ($journalTotals as $row) {
            $subLedgerId = $row->sub_ledger_id ?? 0;

            $key = $row->ledger_id . '-' . $subLedgerId;

            if (!isset($journalLookup[$key])) {
                $journalLookup[$key] = [
                    'debit'  => 0,
                    'credit' => 0,
                ];
            }

            $journalLookup[$key]['debit'] += (float) $row->total_debit;
            $journalLookup[$key]['credit'] += (float) $row->total_credit;
        }

        $ledgerGroups = collect();

        foreach ($ledgers as $ledger) {

            // Ledger's own journal entries
            $ledgerKey = $ledger->id . '-0';

            $ledgerOwnDebit = $journalLookup[$ledgerKey]['debit'] ?? 0;
            $ledgerOwnCredit = $journalLookup[$ledgerKey]['credit'] ?? 0;

            $subLedgers = collect();

            $subLedgerDebitTotal = 0;
            $subLedgerCreditTotal = 0;

            foreach ($ledger->subLedgers as $subLedger) {

                $subLedgerKey = $ledger->id . '-' . $subLedger->id;

                $debit = $journalLookup[$subLedgerKey]['debit'] ?? 0;
                $credit = $journalLookup[$subLedgerKey]['credit'] ?? 0;

                $subLedgerDebitTotal += $debit;
                $subLedgerCreditTotal += $credit;

                // Net subledger balance
                $balance = $debit - $credit;

                $subLedgers->push([
                    'id' => $subLedger->id,
                    'code' => $subLedger->code ?? $subLedger->id,
                    'name' => $subLedger->name
                        ?? $subLedger->title
                        ?? 'Sub Ledger',

                    'debit' => $balance > 0 ? $balance : 0,
                    'credit' => $balance < 0 ? abs($balance) : 0,
                ]);
            }

            // Ledger total = own entries + all subledger entries
            $ledgerDebit = $ledgerOwnDebit + $subLedgerDebitTotal;
            $ledgerCredit = $ledgerOwnCredit + $subLedgerCreditTotal;

            // Net ledger balance
            $ledgerBalance = $ledgerDebit - $ledgerCredit;

            $ledgerDebitBalance = $ledgerBalance > 0
                ? $ledgerBalance
                : 0;

            $ledgerCreditBalance = $ledgerBalance < 0
                ? abs($ledgerBalance)
                : 0;

            $ledgerGroups->push([
                'id' => $ledger->id,
                'code' => $ledger->code
                    ?? $ledger->ledger_code
                    ?? $ledger->id,

                'name' => $ledger->name
                    ?? $ledger->title
                    ?? 'Ledger',

                'debit' => $ledgerDebitBalance,
                'credit' => $ledgerCreditBalance,

                'sub_ledgers' => $subLedgers->values()->all(),
            ]);
        }

        // Grand totals: sum ledger balances only, not subledger rows again
        $totals = [
            'debit' => $ledgerGroups->sum('debit'),
            'credit' => $ledgerGroups->sum('credit'),
        ];

        return view('reports.trial_balance', compact(
            'ledgerGroups',
            'totals',
            'fromDate',
            'toDate'
        ));
    }


    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->input(
            'as_of_date',
            now()->toDateString()
        );

        $branchId = (int) auth()->user()->branch_id;

        // Only Branch 1 can select the report scope.
        $request->validate([
            'as_of_date' => ['nullable', 'date'],
            'branch_scope' => ['nullable', 'in:own,all'],
        ]);

        if ($branchId === 1) {
            $branchScope = $request->input('branch_scope', 'all');

            if ($branchScope === 'own') {
                $branchIds = collect([1]);
            } else {
                $branchIds = Branch::pluck('id');
                $branchScope = 'all';
            }
        } else {
            // All other branches can only see their own data.
            $branchIds = collect([$branchId]);
            $branchScope = 'own';
        }

        $accountTypes = AccountType::with(
            'accountGroups.ledgers'
        )->get();

        $assets = [];
        $liabilities = [];
        $equity = [];

        $assetsTotal = 0;
        $liabilitiesTotal = 0;
        $equityTotal = 0;
        $incomeTotal = 0;
        $expensesTotal = 0;

        foreach ($accountTypes as $type) {
            $typeName = strtolower(trim($type->name));

            foreach ($type->accountGroups as $group) {
                $groupName = strtolower(trim($group->name));

                foreach ($group->ledgers as $ledger) {

                    $details = JournalEntryDetail::where(
                        'ledger_id',
                        $ledger->id
                    )->whereHas('journalEntry', function ($query) use (
                        $asOfDate,
                        $branchIds
                    ) {
                        $query->whereDate(
                            'journal_date',
                            '<=',
                            $asOfDate
                        )->whereIn('branch_id', $branchIds);
                    });

                    $debit = (clone $details)->sum('debit');
                    $credit = (clone $details)->sum('credit');

                    $row = [
                        'group' => $group->name,
                        'ledger' => $ledger->name,
                        'balance' => 0,
                    ];

                    if (in_array($typeName, ['assets', 'asset'])) {
                        $row['balance'] = $debit - $credit;

                        $assets[] = $row;
                        $assetsTotal += $row['balance'];
                    } elseif (in_array(
                        $typeName,
                        ['liabilities', 'liability']
                    )) {
                        if ($groupName === 'equity') {
                            $row['balance'] = $credit - $debit;

                            $equity[] = $row;
                            $equityTotal += $row['balance'];
                        } else {
                            $row['balance'] = $credit - $debit;

                            $liabilities[] = $row;
                            $liabilitiesTotal += $row['balance'];
                        }
                    } elseif (in_array(
                        $typeName,
                        ['income', 'incomes']
                    )) {
                        $incomeTotal += $credit - $debit;
                    } elseif (in_array(
                        $typeName,
                        ['expenses', 'expense']
                    )) {
                        $expensesTotal += $debit - $credit;
                    }
                }
            }
        }

        // Accumulated profit/loss up to the selected date.
        $profitLoss = $incomeTotal - $expensesTotal;

        $equity[] = [
            'group' => 'Current Profit / Loss',
            'ledger' => 'Accumulated Profit / Loss',
            'balance' => $profitLoss,
        ];

        $equityTotal += $profitLoss;

        return view('reports.balance-sheet', compact(
            'asOfDate',
            'branchScope',
            'assets',
            'liabilities',
            'equity',
            'assetsTotal',
            'liabilitiesTotal',
            'equityTotal'
        ));
    }

    public function invoiceProfitAnalysisPdf($id)
    {
        // Load invoice
        $sale = Sale::with('customer')->findOrFail($id);

        // Load invoice aggregated items
        $invoiceItems = DB::table('sale_items')
            ->join('items', 'sale_items.item_id', '=', 'items.id')
            ->where('sale_items.sale_id', $sale->id)
            ->select(
                'sale_items.item_id',
                'items.name',
                DB::raw('SUM(sale_items.qty) as qty'),
                DB::raw('ROUND(
                SUM(sale_items.qty * sale_items.base_price) /
                NULLIF(SUM(sale_items.qty), 0), 2
            ) as avg_cost')
            )
            ->groupBy(
                'sale_items.item_id',
                'items.name'
            )
            ->orderBy('items.name')
            ->get();

        // Load saved report
        $report = InvoiceProfitReport::with('items')
            ->where('sale_id', $sale->id)
            ->first();

        $reportItems = $report
            ? $report->items->keyBy('item_id')
            : collect();

        // Use saved report values
        $exchangeRate = (float) ($report->exchange_rate ?? 330);
        $fpPerKg = (float) ($report->fp_perkg ?? 0);

        // Calculate item rows
        $items = $invoiceItems->map(function ($invItem) use (
            $reportItems,
            $exchangeRate,
            $fpPerKg
        ) {
            $rep = $reportItems[$invItem->item_id] ?? null;

            $qty = (float) $invItem->qty;
            $avgCost = (float) $invItem->avg_cost;

            $salePriceUsd = (float) ($rep->sale_price_usd ?? 0);
            $marketPrice = (float) ($rep->market_price ?? 0);

            // Sales price in LKR
            $salesAfterFp = $salePriceUsd * $exchangeRate;

            // Sales price after F & P
            $salesPriceLkr = $salesAfterFp - $fpPerKg;

            // Purchase amount
            $purchaseAmount = $qty * $avgCost;

            // Total cost
            $totalCost = $purchaseAmount + ($qty * $fpPerKg);

            // Total sales
            $totalSalesLkr = $salesAfterFp * $qty;
            $totalSalesUsd = $salePriceUsd * $qty;

            // Profit / Loss
            $profit = $totalSalesLkr - $totalCost;

            return [
                'name' => $invItem->name,
                'qty' => $qty,
                'sale_price_usd' => $salePriceUsd,
                'market_price' => $marketPrice,
                'avg_cost' => $avgCost,
                'sales_price_lkr' => $salesPriceLkr,
                'sales_after_fp' => $salesAfterFp,
                'purchase_amount' => $purchaseAmount,
                'total_cost' => $totalCost,
                'total_sales_lkr' => $totalSalesLkr,
                'total_sales_usd' => $totalSalesUsd,
                'profit' => $profit,
            ];
        });

        // Grand totals
        $totals = [
            'qty' => $items->sum('qty'),
            'purchase_amount' => $items->sum('purchase_amount'),
            'total_cost' => $items->sum('total_cost'),
            'total_sales_lkr' => $items->sum('total_sales_lkr'),
            'total_sales_usd' => $items->sum('total_sales_usd'),
            'profit' => $items->sum('profit'),
        ];

        $pdf = Pdf::loadView(
            'reports.invoice-profit-analysis-pdf',
            compact(
                'sale',
                'items',
                'totals',
                'exchangeRate',
                'fpPerKg'
            )
        )->setPaper('a3', 'landscape');

        return $pdf->download(
            'Invoice-Profit-Analysis-' . $sale->id . '.pdf'
        );
    }
}
