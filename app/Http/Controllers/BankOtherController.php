<?php

namespace App\Http\Controllers;

use App\Accounting\Accounting;
use App\Models\BankOtherType;
use App\Models\BankOtherEntry;
use App\Models\Ledger;
use App\Models\SubLedger;
use App\Models\JournalEntryReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankOtherController extends Controller
{
    public function index()
    {
        $branchId = auth()->user()->branch_id;

        $types = BankOtherType::where('branch_id', $branchId)
            ->with('subLedger')
            ->withSum([
                'entries as total_entries' => function ($q) {
                    $q->where('type', 'entry');
                }
            ], 'amount')
            ->withSum([
                'entries as total_payments' => function ($q) {
                    $q->where('type', 'payment');
                }
            ], 'amount')
            ->latest()
            ->get();

        return view('bank-others.index', compact('types'));
    }

    public function createType()
    {
        return view('bank-others.create-type');
    }

    public function storeType(Request $request)
    { 
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($request) {

            $branchId = auth()->user()->branch_id;

            

            $subLedger = SubLedger::create([
                'ledger_id' => 10,
                'name' => $request->name,
            ]);

            BankOtherType::create([
                'branch_id' => $branchId,
                'name' => $request->name,
                'sub_ledger_id' => $subLedger->id,
                'status' => 1,
            ]);
        });

        return redirect()
            ->route('bank-others.index')
            ->with('success', 'Type created successfully.');
    }

    public function entries()
    {
        $entries = BankOtherEntry::with([
            'bankOtherType',
            'paymentSubLedger'
        ])
            ->where('branch_id', auth()->user()->branch_id)
            ->latest('date')
            ->latest('id')
            ->paginate(25);

        return view('bank-others.entries', compact('entries'));
    }

    public function createEntry()
    {
        $branchId = auth()->user()->branch_id;

        $types = BankOtherType::where('branch_id', $branchId)
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $cashBankLedger = Ledger::where('id', '1')->first();

        $paymentSubLedgers = $cashBankLedger
            ? SubLedger::where('ledger_id', $cashBankLedger->id)
                ->orderBy('name')
                ->get()
            : collect();

        return view('bank-others.create-entry', compact(
            'types',
            'paymentSubLedgers'
        ));
    }

    public function storeEntry(Request $request)
    {
        $request->validate([
            'bank_other_type_id' => 'required|exists:bank_other_types,id',
            'date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'payment_sub_ledger_id' => 'required|exists:sub_ledgers,id',
            'reference_no' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {

            $branchId = auth()->user()->branch_id;

            $type = BankOtherType::where('branch_id', $branchId)
                ->lockForUpdate()
                ->findOrFail($request->bank_other_type_id);

            $cashBank = SubLedger::findOrFail(
                $request->payment_sub_ledger_id
            );

            $entry = BankOtherEntry::create([
                'branch_id' => $branchId,
                'bank_other_type_id' => $type->id,
                'date' => $request->date,
                'type' => 'entry',
                'amount' => $request->amount,
                'payment_sub_ledger_id' => $cashBank->id,
                'reference_no' => $request->reference_no,
                'description' => $request->description,
                'created_by' => auth()->id(),
            ]);

            $journal = Accounting::postJournal([
                'branch_id' => $branchId,
                'date' => $request->date,
                'description' => 'Bank/Other Entry - ' . $type->name,

                'entries' => [
                    [
                        'ledger_id' => $cashBank->ledger_id,
                        'sub_ledger_id' => $cashBank->id,
                        'debit' => $request->amount,
                        'credit' => 0,
                    ],
                    [
                        'ledger_id' => 10, // Loan Term Liability ledger ID
                        'sub_ledger_id' => $type->sub_ledger_id,
                        'debit' => 0,
                        'credit' => $request->amount,
                    ],
                ],
            ]);

            $entry->update([
                'journal_entry_id' => $journal->id,
            ]);

            JournalEntryReference::create([
                'journal_entry_id' => $journal->id,
                'model_type' => BankOtherEntry::class,
                'model_id' => $entry->id,
                'action' => 'created',
            ]);
        });

        return redirect()
            ->route('bank-others.entries')
            ->with('success', 'Entry saved successfully.');
    }

    public function statement(Request $request, $id)
    {
        $type = BankOtherType::where(
            'branch_id',
            auth()->user()->branch_id
        )->findOrFail($id);

        $query = $type->entries()
            ->with('paymentSubLedger')
            ->orderBy('date')
            ->orderBy('id');

        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->to);
        }

        $entries = $query->get();

        $totalEntries = $type->entries()
            ->where('type', 'entry')->sum('amount');

        $totalPayments = $type->entries()
            ->where('type', 'payment')->sum('amount');

        $balance = $totalEntries - $totalPayments;

        $cashBankLedger = Ledger::where('id', '1')->first();

        $paymentSubLedgers = $cashBankLedger
            ? SubLedger::where('ledger_id', $cashBankLedger->id)
                ->orderBy('name')->get()
            : collect();

        return view('bank-others.statement', compact(
            'type',
            'entries',
            'totalEntries',
            'totalPayments',
            'balance',
            'paymentSubLedgers'
        ));
    }

    public function storePayment(Request $request, $id)
    {
        $request->validate([
            'date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'payment_sub_ledger_id' => 'required|exists:sub_ledgers,id',
            'reference_no' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $id) {

            $branchId = auth()->user()->branch_id;

            $type = BankOtherType::where('branch_id', $branchId)
                ->lockForUpdate()
                ->findOrFail($id);

            $totalEntries = $type->entries()
                ->where('type', 'entry')->sum('amount');

            $totalPayments = $type->entries()
                ->where('type', 'payment')->sum('amount');

            $balance = $totalEntries - $totalPayments;

            if ($request->amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot exceed the available balance.',
                ]);
            }

            $cashBank = SubLedger::findOrFail(
                $request->payment_sub_ledger_id
            );

            $payment = BankOtherEntry::create([
                'branch_id' => $branchId,
                'bank_other_type_id' => $type->id,
                'date' => $request->date,
                'type' => 'payment',
                'amount' => $request->amount,
                'payment_sub_ledger_id' => $cashBank->id,
                'reference_no' => $request->reference_no,
                'description' => $request->description,
                'created_by' => auth()->id(),
            ]);

            $journal = Accounting::postJournal([
                'branch_id' => $branchId,
                'date' => $request->date,
                'description' => 'Payment - ' . $type->name,

                'entries' => [
                    [
                        'ledger_id' => 10, // Loan Term Liability ledger ID
                        'sub_ledger_id' => $type->sub_ledger_id,
                        'debit' => $request->amount,
                        'credit' => 0,
                    ],
                    [
                        'ledger_id' => $cashBank->ledger_id,
                        'sub_ledger_id' => $cashBank->id,
                        'debit' => 0,
                        'credit' => $request->amount,
                    ],
                ],
            ]);

            $payment->update([
                'journal_entry_id' => $journal->id,
            ]);

            JournalEntryReference::create([
                'journal_entry_id' => $journal->id,
                'model_type' => BankOtherEntry::class,
                'model_id' => $payment->id,
                'action' => 'created',
            ]);
        });

        return redirect()
            ->route('bank-others.statement', $id)
            ->with('success', 'Payment saved successfully.');
    }
}