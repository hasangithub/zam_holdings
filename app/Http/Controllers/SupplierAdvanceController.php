<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\PurchasePayment;
use App\Models\SupplierAdvanceTransaction;
use App\Models\Ledger;
use App\Models\SubLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Accounting\Accounting;
use App\Models\JournalEntryReference;

class SupplierAdvanceController extends Controller
{
    public function index(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        $suppliers = Supplier::where('branch_id', $branchId)
            ->orderBy('name')
            ->get();

        $selectedSupplier = null;
        $purchasePayments = collect();
        $transactions = collect();

        $openingBalance = 0;
        $totalAdvance = 0;
        $totalReturn = 0;
        $totalDeduction = 0;
        $balance = 0;

        if ($request->filled('supplier_id')) {

            $selectedSupplier = Supplier::where('branch_id', $branchId)
                ->findOrFail($request->supplier_id);

            // Existing supplier payment records
            $purchasePayments = PurchasePayment::where('supplier_id', $selectedSupplier->id)
                ->orderByDesc('payment_date')
                ->get();

            // Opening balance before From Date
            if ($request->filled('from_date')) {

                $previousTransactions =
                    SupplierAdvanceTransaction::where(
                        'branch_id',
                        $branchId
                    )
                    ->where('supplier_id', $selectedSupplier->id)
                    ->whereDate('date', '<', $request->from_date)
                    ->get();

                $openingBalance =
                    $previousTransactions
                        ->where('type', 'advance_payment')
                        ->sum('amount')
                    -
                    $previousTransactions
                        ->where('type', 'payment_return')
                        ->sum('amount')
                    -
                    $previousTransactions
                        ->where('type', 'invoice_deduction')
                        ->sum('amount');
            }

            // Statement transactions
            $query = SupplierAdvanceTransaction::with([
                'supplier',
                'purchasePayment',
                'user'
            ])
                ->where('branch_id', $branchId)
                ->where('supplier_id', $selectedSupplier->id);

            if ($request->filled('from_date')) {
                $query->whereDate('date', '>=', $request->from_date);
            }

            if ($request->filled('to_date')) {
                $query->whereDate('date', '<=', $request->to_date);
            }

            $transactions = $query
                ->orderBy('date')
                ->orderBy('id')
                ->get();

            $totalAdvance = $transactions
                ->where('type', 'advance_payment')
                ->sum('amount');

            $totalReturn = $transactions
                ->where('type', 'payment_return')
                ->sum('amount');

            $totalDeduction = $transactions
                ->where('type', 'invoice_deduction')
                ->sum('amount');

            // Period closing balance including opening balance
            $balance = $openingBalance
                + $totalAdvance
                - $totalReturn
                - $totalDeduction;

            // Running balance
            $runningBalance = $openingBalance;

            foreach ($transactions as $transaction) {

                if ($transaction->type === 'advance_payment') {
                    $runningBalance += $transaction->amount;
                } else {
                    $runningBalance -= $transaction->amount;
                }

                $transaction->running_balance = $runningBalance;
            }
        }

         $cashBankSubLedgers = SubLedger::where('ledger_id', 1)
            ->orderBy('name')
            ->get();

        return view('supplier-advances.index', compact(
            'suppliers',
            'selectedSupplier',
            'purchasePayments',
            'transactions',
            'openingBalance',
            'totalAdvance',
            'totalReturn',
            'totalDeduction',
            'balance',
            'cashBankSubLedgers'
        ));
    }

    public function store(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        abort_if(!$branchId, 403, 'Branch not assigned.');

        $request->validate([
            'supplier_id' => 'required|integer',
            'payment_sub_ledger_id' => ['required', 'exists:sub_ledgers,id'],
            'date' => 'required|date',

            'type' => [
                'required',
                Rule::in([
                    'advance_payment',
                    'payment_return',
                    'invoice_deduction'
                ])
            ],

            'amount' => 'required|numeric|min:0.01',
            'reference_no' => 'nullable|string|max:100',

            'description' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $branchId) {

            $supplierId = $request->supplier_id;
            $type = $request->type;
            $amount = (float) $request->amount;


            // Lock supplier row for balance validation
            $supplier = Supplier::where('id', $supplierId)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->firstOrFail();

            // Calculate all existing advance transactions
            $existingTransactions = SupplierAdvanceTransaction::where(
                'branch_id',
                $branchId
            )
                ->where('supplier_id', $supplier->id)
                ->get();

            $availableBalance =
                $existingTransactions
                    ->where('type', 'advance_payment')
                    ->sum('amount')
                -
                $existingTransactions
                    ->where('type', 'payment_return')
                    ->sum('amount')
                -
                $existingTransactions
                    ->where('type', 'invoice_deduction')
                    ->sum('amount');

            // Validate available advance
            if (in_array($type, [
                'payment_return',
                'invoice_deduction'
            ], true)) {

                if ($amount > $availableBalance) {

                    throw ValidationException::withMessages([
                        'amount' => 'Insufficient supplier advance. Available balance: '
                            . number_format($availableBalance, 2)
                    ]);
                }
            }

            $purchasePaymentId = null;

            // Validate selected supplier payment
            if ($type === 'invoice_deduction') {
                $purchasePayment = PurchasePayment::create([
                    'supplier_id' => $supplier->id,
                    'amount' => $amount,
                    'payment_date' => $request->date,
                    'note' => 'Payment for purchase',
                ]);
            }

            $supplierAdvanceTransaction = SupplierAdvanceTransaction::create([
                'branch_id' => $branchId,
                'supplier_id' => $supplier->id,
                'date' => $request->date,
                'type' => $type,
                'amount' => $amount,
                'reference_no' => $request->reference_no,
                'description' => $request->description,
                'created_by' => auth()->id(),
            ]);

            if ($type = 'advance_payment') {
                  $paymentJournal = Accounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $request->date,
                    'description' => 'Supplier Advance Payment - ' . $supplier->name,

                    'entries' => [
                        [
                            'ledger_id' => 20,
                            'sub_ledger_id' => null,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $request->payment_sub_ledger_id,
                            'debit' => 0,
                            'credit' => $amount, // cashbook
                        ],
                    ],
                ]);

                // Link payment journal to the payment record
                JournalEntryReference::create([
                    'journal_entry_id' => $paymentJournal->id,
                    'model_type' => SupplierAdvanceTransaction::class,
                    'model_id' => $supplierAdvanceTransaction->id,
                    'action' => 'created',
                ]);
            }
            elseif ($type = 'payment_return') {
                  $paymentJournal = Accounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $request->date,
                    'description' => 'Payment for purchase - ' . $supplier->name,

                    'entries' => [
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $request->payment_sub_ledger_id,
                            'debit' => $amount, // cashbook
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 20,
                            'sub_ledger_id' => null,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ],
                ]);

                // Link payment journal to the payment record
                JournalEntryReference::create([
                    'journal_entry_id' => $paymentJournal->id,
                    'model_type' => SupplierAdvanceTransaction::class,
                    'model_id' => $supplierAdvanceTransaction->id,
                    'action' => 'created',
                ]);
            }
            elseif ($type = 'invoice_deduction') {
                  $paymentJournal = Accounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $request->date,
                    'description' => 'Payment for purchase - ' . $supplier->name,

                    'entries' => [
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $request->payment_sub_ledger_id,
                            'debit' => $amount, // cashbook
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 20,
                            'sub_ledger_id' => null,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                        [
                            'ledger_id' => 8,
                            'sub_ledger_id' => $supplier->liability_sub_ledger_id,
                            'debit' => $amount, // supplier
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $request->payment_sub_ledger_id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ],
                ]);

                // Link payment journal to the payment record
                JournalEntryReference::create([
                    'journal_entry_id' => $paymentJournal->id,
                    'model_type' => SupplierAdvanceTransaction::class,
                    'model_id' => $supplierAdvanceTransaction->id,
                    'action' => 'created',
                ]);

                $supplierAdvanceTransaction->update([
                    'purchase_payment_id' => $purchasePayment->id,
                ]);
            }
        });

        return redirect()
            ->route('supplier-advances.index', [
                'supplier_id' => $request->supplier_id
            ])
            ->with(
                'success',
                'Supplier advance transaction saved successfully.'
            );
    }
}
