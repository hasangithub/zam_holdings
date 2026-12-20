<?php

namespace App\Http\Controllers;

use App\Accounting\Accounting as AppAccounting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use App\Models\Customer;
use App\Models\Supplier;
use App\Models\SubLedger;

use App\Models\SalesPayment;
use App\Models\PurchasePayment;
use App\Models\PurchaseInventoryPayment;
use App\Models\FixedAssetPayment;

use App\Models\RequestToken;

use App\Models\Accounting;
use App\Models\Cost;
use App\Models\CostCategory;
use App\Models\CostSubCategory;
use App\Models\Employee;
use App\Models\JournalEntryReference;
use App\Models\SalaryAdvance;

class PaymentEntryController extends Controller
{
    public function index()
    {
        $branchId = auth()->user()->branch_id;

        // Cash book sub-ledgers
        $cashBooks = SubLedger::where('ledger_id', 1)
            ->orderBy('name')
            ->get();

        return view('payment-entries.index', compact('cashBooks'));
    }

    /**
     * Load customers or suppliers according to payment type.
     */
    public function getParties(Request $request)
    {
        $request->validate([
            'type' => [
                'required',
                'in:sales,purchase,inventory,asset,expense,salary_advance'
            ],
        ]);

        $branchId = auth()->user()->branch_id;

        switch ($request->type) {

            case 'sales':
                $parties = Customer::where('branch_id', $branchId)
                    ->orderBy('name')
                    ->get(['id', 'name']);
                break;

            case 'purchase':
            case 'inventory':
            case 'asset':
                $parties = Supplier::where('branch_id', $branchId)
                    ->orderBy('name')
                    ->get(['id', 'name']);
                break;

            case 'expense':
                $parties = CostSubCategory::orderBy('name')
                    ->get(['id', 'name']);
                break;

            case 'salary_advance':
                $parties = Employee
                    ::orderBy('name')
                    ->get(['id', 'name']);
                break;

            default:
                $parties = collect();
        }

        return response()->json($parties);
    }

    /**
     * Centralized payment store.
     */
    public function store(Request $request)
    {

        $data = $request->validate([
            'type' => 'required|in:sales,purchase,inventory,asset,expense,salary_advance',
            'party_id' => 'required|integer',
            'amount' => 'required|numeric|gt:0',
            'payment_date' => 'required|date',
            'sub_ledger_id' => 'required|exists:sub_ledgers,id',
            'method' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:1000',
            'request_token' => 'required|uuid',
            'expense_status' => [
            'nullable',
            'required_if:type,expense',
            'in:full_paid,accrued',
             ],
        ]);

        $branchId = auth()->user()->branch_id;
        $amount = round((float) $data['amount'], 2);

        DB::transaction(function () use ($data, $branchId, $amount, $request) {

            // Prevent duplicate submissions.
            $existingToken = RequestToken::where(
                'token',
                $data['request_token']
            )->lockForUpdate()->first();

            if ($existingToken) {
                throw ValidationException::withMessages([
                    'request_token' => 'This payment has already been submitted.',
                ]);
            }

            RequestToken::create([
                'token' => $data['request_token'],
                'module' => 'Central Payment - ' . ucfirst($data['type']),
                'action' => 'create',
                'user_id' => auth()->id(),
            ]);

            // Validate cashbook.
            $cashbook = SubLedger::where('id', $data['sub_ledger_id'])
                ->where('ledger_id', 1)
                ->where('branch_id', $branchId)
                ->first();

            if (!$cashbook) {
                throw ValidationException::withMessages([
                    'sub_ledger_id' => 'Please select a valid cashbook.',
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | EXPENSE
        |--------------------------------------------------------------------------
        | Create Cost as unpaid.
        | Dr Expense Ledger
        | Cr Accrued Expense Subledger (Ledger 9)
        | No CostPayment record.
        */

            if ($data['type'] === 'expense') {

                $expenseStatus = $request->expense_status;

                $subCategory = CostSubCategory::where('branch_id', $branchId)
                    ->where('id', $data['party_id'])
                    ->firstOrFail();

                $category = CostCategory::where('branch_id', $branchId)
                    ->where('id', $subCategory->cost_category_id)
                    ->firstOrFail();

                $cost = Cost::create([
                    'branch_id' => $branchId,
                    'cost_category_id' => $category->id,
                    'cost_sub_category_id' => $subCategory->id,
                    'cost_date' => $data['payment_date'],
                    'amount' => $amount,
                    'note' => $data['note'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                if ($expenseStatus == 'full_paid') {

                      $journal = AppAccounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $data['payment_date'],
                    'description' => 'Cost #' . $cost->id . ' - ' . $subCategory->name,

                    'entries' => [
                        [
                            'ledger_id' => $subcategory->ledger_id,
                            'sub_ledger_id' => null,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 9,
                            'sub_ledger_id' => $subCategory->accrued_expense_sub_ledger_id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],

                        [
                            'ledger_id' => 9,
                            'sub_ledger_id' => $subCategory->accrued_expense_sub_ledger_id,
                            'debit' => $amount,
                            'credit' => 0,
                        ],

                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $cashbook->id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ],
                ]);

                } else {

                $journal = AppAccounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $data['payment_date'],
                    'description' => 'Cost #' . $cost->id . ' - ' . $subCategory->name,

                    'entries' => [
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $cashbook->id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                        [
                            'ledger_id' => 9,
                            'sub_ledger_id' => $subCategory->accrued_expense_sub_ledger_id,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                    ],
                ]);
                    
                }

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => Cost::class,
                    'model_id' => $cost->id,
                    'action' => 'created',
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | SALARY ADVANCE
        |--------------------------------------------------------------------------
        | Dr Salary Advance (Ledger 2)
        | Cr Cash / Bank (Ledger 1)
        */ elseif ($data['type'] === 'salary_advance') {

                $employee = Employee::where('id', $data['party_id'])
                    ->firstOrFail();

                $journal = AppAccounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $data['payment_date'],
                    'description' => 'Salary Advance - ' . $employee->name,

                    'entries' => [
                        [
                            'ledger_id' => 2,
                            'sub_ledger_id' => null,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $cashbook->id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ],
                ]);

                $salaryAdvance = SalaryAdvance::create([
                    'branch_id' => $branchId,
                    'employee_id' => $employee->id,
                    'advance_date' => $data['payment_date'],
                    'amount' => $amount,
                    'salary_advance_sub_ledger_id' => null,
                    'payment_sub_ledger_id' => $cashbook->id,
                    'journal_entry_id' => $journal->id,
                    'status' => 'pending',
                    'description' => $data['note'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => SalaryAdvance::class,
                    'model_id' => $salaryAdvance->id,
                    'action' => 'created',
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | SALES
        |--------------------------------------------------------------------------
        */ elseif ($data['type'] === 'sales') {

                $customer = Customer::where('branch_id', $branchId)
                    ->where('id', $data['party_id'])
                    ->firstOrFail();

                if (!$customer->receivable_sub_ledger_id) {
                    throw ValidationException::withMessages([
                        'party_id' => 'Customer receivable account is not configured.',
                    ]);
                }

                // Keep your existing SalesPayment creation fields here.
                $payment = SalesPayment::create([
                    'branch_id' => $branchId,
                    'customer_id' => $customer->id,
                    'amount' => $amount,
                    'payment_date' => $data['payment_date'],
                    'sub_ledger_id' => $cashbook->id,
                    'method' => $data['method'] ?? null,
                    'note' => $data['note'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                $journal = AppAccounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $data['payment_date'],
                    'description' => 'Sales Payment #' . $payment->id,

                    'entries' => [
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $cashbook->id,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 6,
                            'sub_ledger_id' => $customer->receivable_sub_ledger_id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ],
                ]);

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => SalesPayment::class,
                    'model_id' => $payment->id,
                    'action' => 'created',
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | PURCHASE / INVENTORY / FIXED ASSET
        |--------------------------------------------------------------------------
        */ else {

                $supplier = Supplier::where('branch_id', $branchId)
                    ->where('id', $data['party_id'])
                    ->firstOrFail();

                if (!$supplier->liability_sub_ledger_id) {
                    throw ValidationException::withMessages([
                        'party_id' => 'Supplier liability account is not configured.',
                    ]);
                }

                if ($data['type'] === 'purchase') {
                    $model = PurchasePayment::class;
                } elseif ($data['type'] === 'inventory') {
                    $model = PurchaseInventoryPayment::class;
                } else {
                    $model = FixedAssetPayment::class;
                }

                // Keep your existing payment model field mappings here.
                $payment = $model::create([
                    'branch_id' => $branchId,
                    'supplier_id' => $supplier->id,
                    'amount' => $amount,
                    'payment_date' => $data['payment_date'],
                    'sub_ledger_id' => $cashbook->id,
                    'note' => $data['note'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                $journal = AppAccounting::postJournal([
                    'branch_id' => $branchId,
                    'date' => $data['payment_date'],
                    'description' => 'Supplier Payment #' . $payment->id,

                    'entries' => [
                        [
                            'ledger_id' => 8,
                            'sub_ledger_id' => $supplier->liability_sub_ledger_id,
                            'debit' => $amount,
                            'credit' => 0,
                        ],
                        [
                            'ledger_id' => 1,
                            'sub_ledger_id' => $cashbook->id,
                            'debit' => 0,
                            'credit' => $amount,
                        ],
                    ],
                ]);

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => $model,
                    'model_id' => $payment->id,
                    'action' => 'created',
                ]);
            }
        });

        return redirect()
            ->back()
            ->with('success', 'Payment entry created successfully.');
    }
}
