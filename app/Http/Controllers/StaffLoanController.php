<?php

namespace App\Http\Controllers;

use App\Models\StaffLoan;
use App\Models\Employee;
use App\Models\Ledger;
use App\Models\SubLedger;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\JournalEntryReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Accounting\Accounting;

class StaffLoanController extends Controller
{
    private function loanQuery()
    {
        return StaffLoan::where('branch_id', auth()->user()->branch_id);
    }

    public function index(Request $request)
    {
        $query = $this->loanQuery()
            ->with('employee')
            ->withSum('repayments', 'amount');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('loan_no', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($e) use ($search) {
                        $e->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $loans = $query->latest('loan_date')
            ->paginate(15)
            ->withQueryString();

        $totalLoans = (clone $this->loanQuery())
            ->where('status', '!=', 'cancelled')
            ->sum('amount');

        $totalRepaid = DB::table('staff_loan_repayments')
            ->join('staff_loans', 'staff_loans.id', '=', 'staff_loan_repayments.staff_loan_id')
            ->where('staff_loans.branch_id', auth()->user()->branch_id)
            ->where('staff_loans.status', '!=', 'cancelled')
            ->sum('staff_loan_repayments.amount');

        return view('staff-loans.index', compact(
            'loans',
            'totalLoans',
            'totalRepaid'
        ));
    }

    public function create()
    {
        $employees = Employee::orderBy('name')->get();

         $cashBankLedger = Ledger::where(
            'id',
            '1'
        )->firstOrFail();


        /*
        |--------------------------------------------------------------------------
        | Current User Cash / Bank Accounts
        |--------------------------------------------------------------------------
        */

        $paymentAccounts = SubLedger::where(
            'ledger_id',
            $cashBankLedger->id
        )
            ->where(
                'branch_id',
                auth()->user()->branch_id
            )

            ->orderBy('name')
            ->get();

        return view('staff-loans.create', compact('employees', 'paymentAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'loan_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'payment_sub_ledger_id' => ['required', 'exists:sub_ledgers,id'],
            'description' => 'nullable|string|max:2000',
        ]);

         $cashBankLedger = Ledger::where('id', '1')->firstOrFail();

        $paymentAccount = SubLedger::where('id', $request->payment_sub_ledger_id)
            ->where('ledger_id', $cashBankLedger->id)
            ->where('branch_id', auth()->user()->branch_id)
            ->first();

        if (!$paymentAccount) {
            return back()
                ->withInput()
                ->withErrors([
                    'payment_sub_ledger_id' =>
                    'Invalid payment account.'
                ]);
        }

        DB::transaction(function () use ($validated, $paymentAccount) {

            $loan = StaffLoan::create([
                'branch_id' => auth()->user()->branch_id,
                'employee_id' => $validated['employee_id'],
                'loan_no' => 'TEMP-' . Str::uuid(),
                'loan_date' => $validated['loan_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'] ?? null,
                'status' => 'active',
                'created_by' => auth()->id(),
            ]);

            $loan->update([
                'loan_no' => 'SL-' . str_pad($loan->id, 5, '0', STR_PAD_LEFT),
            ]);

             $journal = Accounting::postJournal([
                    'branch_id' => auth()->user()->branch_id,
                    'date' => $validated['loan_date'],
                    'description' => 'Staff Loan',
                    'entries' => [
                        [
                            'ledger_id' => 19,
                            'sub_ledger_id' => null,
                            'debit' => $validated['amount'],
                            'credit' => 0,
                        ],
                        [
                             'ledger_id' => $paymentAccount->ledger_id,
                             'sub_ledger_id' => $paymentAccount->id,
                            'debit' => 0,
                            'credit' => $validated['amount'],
                        ],
                    ],
                ]);

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => StaffLoan::class,
                    'model_id' => $loan->id,
                    'action' => 'created',
                ]);
        });

        return redirect()->route('staff-loans.index')
            ->with('success', 'Staff loan created successfully.');
    }

    public function show($id)
    {
        $loan = $this->loanQuery()
            ->with([
                'employee',
                'repayments' => function ($q) {
                    $q->orderBy('repayment_date', 'desc');
                }
            ])
            ->findOrFail($id);

        $totalRepaid = $loan->repayments->sum('amount');
        $outstanding = max(0, $loan->amount - $totalRepaid);

        return view('staff-loans.show', compact(
            'loan',
            'totalRepaid',
            'outstanding'
        ));
    }

    public function edit($id)
    {
        $loan = $this->loanQuery()->findOrFail($id);

        if ($loan->repayments()->exists()) {
            return back()->with('error',
                'Cannot edit a loan after repayments have been recorded.'
            );
        }

        if ($loan->status === 'cancelled') {
            return back()->with('error', 'Cancelled loans cannot be edited.');
        }

        $employees = Employee::orderBy('name')->get();

        return view('staff-loans.edit', compact(
            'loan',
            'employees'
        ));
    }

    public function update(Request $request, $id)
    {
        $loan = $this->loanQuery()->findOrFail($id);

        if ($loan->repayments()->exists() || $loan->status === 'cancelled') {
            return back()->with('error', 'This loan cannot be edited.');
        }

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'loan_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'description' => 'nullable|string|max:2000',
        ]);

        $loan->update($validated);

        return redirect()->route('staff-loans.index')
            ->with('success', 'Staff loan updated successfully.');
    }

    public function destroy($id)
    {
        $loan = $this->loanQuery()->findOrFail($id);

        if ($loan->status === 'cancelled') {
            return back()->with('error', 'Loan is already cancelled.');
        }

        if ($loan->repayments()->exists()) {
            return back()->with('error',
                'Loans with repayments cannot be cancelled. Reverse the repayments first.'
            );
        }

        $loan->update(['status' => 'cancelled']);

        return redirect()->route('staff-loans.index')
            ->with('success', 'Staff loan cancelled successfully.');
    }
}
