<?php

namespace App\Http\Controllers;

use App\Models\StaffLoan;
use App\Models\StaffLoanRepayment;
use App\Models\Ledger;
use App\Models\SubLedger;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\JournalEntryReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Accounting\Accounting;

class StaffLoanRepaymentController extends Controller
{
    private function repaymentQuery()
    {
        return StaffLoanRepayment::whereHas('staffLoan', function ($q) {
            $q->where('branch_id', auth()->user()->branch_id);
        });
    }

    private function refreshLoanStatus(StaffLoan $loan)
    {
        $totalRepaid = $loan->repayments()->sum('amount');

        $loan->update([
            'status' => $totalRepaid >= (float) $loan->amount
                ? 'closed'
                : 'active'
        ]);
    }

    public function index(Request $request)
    {
        $query = $this->repaymentQuery()
            ->with('staffLoan.employee');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('staffLoan', function ($loan) use ($search) {
                        $loan->where('loan_no', 'like', "%{$search}%")
                            ->orWhereHas('employee', function ($employee) use ($search) {
                                $employee->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $repayments = $query->latest('repayment_date')
            ->paginate(15)
            ->withQueryString();

        return view('staff-loan-repayments.index', compact('repayments'));
    }

    public function create($staffLoanId)
    {
        $loan = StaffLoan::where('branch_id', auth()->user()->branch_id)
            ->with('employee')
            ->findOrFail($staffLoanId);

        $cashBankLedger = Ledger::where('id', 1)->firstOrFail();

        $paymentAccounts = SubLedger::where('ledger_id', $cashBankLedger->id)->where('branch_id', auth()->user()->branch_id)
            ->orderBy('name')->get();

        if ($loan->status !== 'active') {
            return back()->with('error', 'This loan is not available for repayment.');
        }

        $outstanding = $loan->amount - $loan->repayments()->sum('amount');

        return view('staff-loan-repayments.create', compact(
            'loan',
            'outstanding',
            'paymentAccounts'
        ));
    }

    public function store(Request $request, $staffLoanId)
    {
        $validated = $request->validate([
            'repayment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'payment_sub_ledger_id' => ['required', 'exists:sub_ledgers,id'],
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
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

        DB::transaction(function () use ($validated, $staffLoanId, $paymentAccount) {

            $loan = StaffLoan::where('branch_id', auth()->user()->branch_id)
                ->lockForUpdate()
                ->findOrFail($staffLoanId);

            if ($loan->status !== 'active') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'This loan is not active.',
                ]);
            }

            $totalRepaid = $loan->repayments()->sum('amount');

            $outstanding = (float) $loan->amount - (float) $totalRepaid;

            if ((float) $validated['amount'] > $outstanding) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Repayment cannot exceed the outstanding balance of ' .
                        number_format($outstanding, 2),
                ]);
            }

            $loanRepayment = $loan->repayments()->create([
                'repayment_date' => $validated['repayment_date'],
                'amount' => $validated['amount'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'source' => 'manual',
                'created_by' => auth()->id(),
            ]);

            $this->refreshLoanStatus($loan);

            $journal = Accounting::postJournal([
                    'branch_id' => auth()->user()->branch_id,
                    'date' => $validated['repayment_date'],
                    'description' => 'Staff Loan Repayment',
                    'entries' => [
                        [
                            'ledger_id' => 19,
                            'sub_ledger_id' => null,
                            'debit' => 0,
                            'credit' => $validated['amount'],
                        ],
                        [
                             'ledger_id' => $paymentAccount->ledger_id,
                             'sub_ledger_id' => $paymentAccount->id,
                            'debit' => $validated['amount'],
                            'credit' => 0,
                        ],
                    ],
                ]);

                JournalEntryReference::create([
                    'journal_entry_id' => $journal->id,
                    'model_type' => StaffLoanRepayment::class,
                    'model_id' => $loanRepayment->id,
                    'action' => 'created',
                ]);
        });

        return redirect()->route('staff-loans.show', $staffLoanId)
            ->with('success', 'Loan repayment recorded successfully.');
    }

    public function edit($id)
    {
        $repayment = $this->repaymentQuery()
            ->with('staffLoan.employee')
            ->findOrFail($id);

        if ($repayment->source !== 'manual') {
            return back()->with('error', 'Payroll repayments cannot be edited manually.');
        }

        return view('staff-loan-repayments.edit', compact('repayment'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'repayment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'payment_method_id' => 'nullable|integer',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($validated, $id) {

            $repayment = $this->repaymentQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($repayment->source !== 'manual') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Payroll repayments cannot be edited manually.',
                ]);
            }

            $loan = StaffLoan::where('branch_id', auth()->user()->branch_id)
                ->lockForUpdate()
                ->findOrFail($repayment->staff_loan_id);

            if ($loan->status === 'cancelled') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Cancelled loans cannot be modified.',
                ]);
            }

            $otherRepayments = $loan->repayments()
                ->where('id', '!=', $repayment->id)
                ->sum('amount');

            $outstanding = (float) $loan->amount - (float) $otherRepayments;

            if ((float) $validated['amount'] > $outstanding) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Repayment cannot exceed the outstanding balance of ' .
                        number_format($outstanding, 2),
                ]);
            }

            $repayment->update($validated);

            $this->refreshLoanStatus($loan);
        });

        return redirect()->route('staff-loan-repayments.index')
            ->with('success', 'Repayment updated successfully.');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {

            $repayment = $this->repaymentQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($repayment->source !== 'manual') {
                abort(403, 'Payroll repayments cannot be deleted manually.');
            }

            $loan = StaffLoan::where('branch_id', auth()->user()->branch_id)
                ->lockForUpdate()
                ->findOrFail($repayment->staff_loan_id);

            if ($loan->status === 'cancelled') {
                abort(403, 'Cancelled loan repayments cannot be deleted.');
            }

            $repayment->delete();

            $this->refreshLoanStatus($loan);
        });

        return redirect()->route('staff-loan-repayments.index')
            ->with('success', 'Repayment deleted successfully.');
    }
}
