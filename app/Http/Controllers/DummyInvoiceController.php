<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Purchase;
use App\Models\Item;
use App\Models\DummyInvoice;
use App\Models\DummyInvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DummyInvoiceController extends Controller
{
    public function index()
    {
        $invoices = DummyInvoice::where(
            'branch_id',
            auth()->user()->branch_id
        )->latest()->paginate(20);

        return view('dummy-invoices.index', compact('invoices'));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Sales Dummy Invoice
    |--------------------------------------------------------------------------
    */

    public function createSales()
    {
        $branchId = auth()->user()->branch_id;

        $invoices = Sale::where('branch_id', $branchId)
            ->latest()
            ->get();

        $items = Item::orderBy('name')->get();

        return view('dummy-invoices.sales.create', compact(
            'invoices',
            'items'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Purchase Dummy Invoice
    |--------------------------------------------------------------------------
    */

    public function createPurchase()
    {
        $branchId = auth()->user()->branch_id;

        $invoices = Purchase::where('branch_id', $branchId)
            ->latest()
            ->get();

        $items = Item::orderBy('name')->get();

        return view('dummy-invoices.purchases.create', compact(
            'invoices',
            'items'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Load Original Sales Invoice
    |--------------------------------------------------------------------------
    */

    public function getSale($id)
    {
        $sale = Sale::with(['items.item', 'customer'])
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $isExport = strtolower(
            $sale->customer->customer_type ?? ''
        ) === 'export';

        $salesType = $isExport ? 'export' : 'local';
        $currency = $isExport ? 'USD' : 'LKR';

        $items = $sale->items->map(function ($item) use ($isExport) {

            $price = $isExport
                ? $item->sale_price_foreign
                : $item->sale_price;

            return [
                'source_sale_item_id' => $item->id,
                'item_id' => $item->item_id,
                'item_name' => $item->item->name ?? '',
                'description' => $item->description ?? '',
                'qty' => $item->qty,
                'unit_price' => $price ?? 0,
                'total' => ($item->qty ?? 0) * ($price ?? 0),
            ];
        });

        return response()->json([
            'transaction_type' => 'sales',
            'sales_type' => $salesType,
            'currency' => $currency,
            'invoice_id' => $sale->id,
            'invoice_no' => $sale->invoice_id,
            'customer_id' => $sale->customer_id,
            'customer_name' => $sale->customer->name ?? '',
            'items' => $items,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Load Original Purchase Invoice
    |--------------------------------------------------------------------------
    */

    public function getPurchase($id)
    {
        $purchase = Purchase::with(['items.item', 'supplier'])
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $items = $purchase->items->map(function ($item) {

            // Change purchase_price here if your actual column has another name.
            $price = $item->price ?? 0;

            return [
                'source_purchase_item_id' => $item->id,
                'item_id' => $item->item_id,
                'item_name' => $item->item->name ?? '',
                'description' => $item->description ?? '',
                'qty' => $item->qty,
                'unit_price' => $price,
                'total' => ($item->qty ?? 0) * $price,
            ];
        });

        return response()->json([
            'transaction_type' => 'purchase',
            'sales_type' => null,
            'currency' => 'LKR',
            'invoice_id' => $purchase->id,
            'invoice_no' => $purchase->invoice_no,
            'supplier_id' => $purchase->supplier_id,
            'supplier_name' => $purchase->supplier->name ?? '',
            'items' => $items,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Store Dummy Invoice
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_type' => 'required|in:sales,purchase',
            'invoice_id' => 'required|integer',
            'invoice_date' => 'required|date',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:255',
            'supplier_id' => 'nullable|integer',
            'supplier_name' => 'nullable|string|max:255',
            'discount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'nullable|integer',
            'items.*.source_sale_item_id' => 'nullable|integer',
            'items.*.source_purchase_item_id' => 'nullable|integer',
            'items.*.description' => 'nullable|string',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $branchId = auth()->user()->branch_id;

        return DB::transaction(function () use ($validated, $branchId) {

            $original = $this->getOriginalInvoice(
                $validated['transaction_type'],
                $validated['invoice_id'],
                $branchId
            );

            $metadata = $this->getInvoiceMetadata(
                $validated['transaction_type'],
                $original
            );

            $subtotal = collect($validated['items'])->sum(function ($item) {
                return (float) $item['qty'] * (float) $item['unit_price'];
            });

            $discount = (float) ($validated['discount'] ?? 0);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount cannot be greater than subtotal.',
                ]);
            }

            $dummyInvoice = DummyInvoice::create([
                'branch_id' => $branchId,
                'invoice_id' => $original->id,
                'transaction_type' => $validated['transaction_type'],
                'sales_type' => $metadata['sales_type'],
                'currency' => $metadata['currency'],
                'dummy_invoice_no' => $this->generateDummyInvoiceNo($branchId),
                'invoice_date' => $validated['invoice_date'],

                'customer_id' => $metadata['customer_id'],
                'customer_name' => $metadata['customer_name'],

                'supplier_id' => $metadata['supplier_id'],
                'supplier_name' => $metadata['supplier_name'],

                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'note' => $validated['note'] ?? null,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $this->createDummyItem($dummyInvoice, $item);
            }

            return redirect()
                ->route('dummy-invoices.index')
                ->with('success', 'Dummy invoice created successfully.');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Dummy Invoice
    |--------------------------------------------------------------------------
    */

    public function edit(DummyInvoice $dummyInvoice)
    {
        $this->checkBranch($dummyInvoice);

        $branchId = auth()->user()->branch_id;
        $items = Item::orderBy('name')->get();

        if ($dummyInvoice->transaction_type === 'sales') {
            $invoices = Sale::where('branch_id', $branchId)
                ->latest()->get();

            return view('dummy-invoices.sales.edit', compact(
                'dummyInvoice',
                'invoices',
                'items'
            ));
        }

        $invoices = Purchase::where('branch_id', $branchId)
            ->latest()->get();

        return view('dummy-invoices.purchases.edit', compact(
            'dummyInvoice',
            'invoices',
            'items'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Update Dummy Invoice
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, DummyInvoice $dummyInvoice)
    {
        $this->checkBranch($dummyInvoice);

        $validated = $request->validate([
            'invoice_id' => 'required|integer',
            'invoice_date' => 'required|date',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:255',
            'supplier_id' => 'nullable|integer',
            'supplier_name' => 'nullable|string|max:255',
            'discount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'nullable|integer',
            'items.*.source_sale_item_id' => 'nullable|integer',
            'items.*.source_purchase_item_id' => 'nullable|integer',
            'items.*.description' => 'nullable|string',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $branchId = auth()->user()->branch_id;
        $transactionType = $dummyInvoice->transaction_type;

        return DB::transaction(function () use (
            $validated,
            $dummyInvoice,
            $branchId,
            $transactionType
        ) {

            $original = $this->getOriginalInvoice(
                $transactionType,
                $validated['invoice_id'],
                $branchId
            );

            $metadata = $this->getInvoiceMetadata(
                $transactionType,
                $original
            );

            $subtotal = collect($validated['items'])->sum(function ($item) {
                return (float) $item['qty'] * (float) $item['unit_price'];
            });

            $discount = (float) ($validated['discount'] ?? 0);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount cannot be greater than subtotal.',
                ]);
            }

            $dummyInvoice->update([
                'invoice_id' => $original->id,
                'sales_type' => $metadata['sales_type'],
                'currency' => $metadata['currency'],
                'invoice_date' => $validated['invoice_date'],

                'customer_id' => $metadata['customer_id'],
                'customer_name' => $metadata['customer_name'],

                'supplier_id' => $metadata['supplier_id'],
                'supplier_name' => $metadata['supplier_name'],

                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'note' => $validated['note'] ?? null,
            ]);

            $dummyInvoice->items()->delete();

            foreach ($validated['items'] as $item) {
                $this->createDummyItem($dummyInvoice, $item);
            }

            return redirect()
                ->route('dummy-invoices.index')
                ->with('success', 'Dummy invoice updated successfully.');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Shared Helpers
    |--------------------------------------------------------------------------
    */

    private function getOriginalInvoice($type, $invoiceId, $branchId)
    {
        if ($type === 'sales') {
            return Sale::with(['items.item', 'customer'])
                ->where('branch_id', $branchId)
                ->findOrFail($invoiceId);
        }

        return Purchase::with(['items.item', 'supplier'])
            ->where('branch_id', $branchId)
            ->findOrFail($invoiceId);
    }

    private function getInvoiceMetadata($type, $invoice)
    {
        if ($type === 'sales') {
            $isExport = strtolower(
                $invoice->customer->customer_type ?? ''
            ) === 'export';

            return [
                'sales_type' => $isExport ? 'export' : 'local',
                'currency' => $isExport ? 'USD' : 'LKR',
                'customer_id' => $invoice->customer_id,
                'customer_name' => $invoice->customer->name ?? '',
                'supplier_id' => null,
                'supplier_name' => null,
            ];
        }

        return [
            'sales_type' => null,
            'currency' => 'LKR',
            'customer_id' => null,
            'customer_name' => null,
            'supplier_id' => $invoice->supplier_id,
            'supplier_name' => $invoice->supplier->name ?? '',
        ];
    }

    private function createDummyItem($dummyInvoice, array $item)
    {
        $itemModel = !empty($item['item_id'])
            ? Item::find($item['item_id'])
            : null;

        DummyInvoiceItem::create([
            'dummy_invoice_id' => $dummyInvoice->id,
            'source_sale_item_id' => $dummyInvoice->transaction_type === 'sales'
                ? ($item['source_sale_item_id'] ?? null)
                : null,
            'source_purchase_item_id' => $dummyInvoice->transaction_type === 'purchase'
                ? ($item['source_purchase_item_id'] ?? null)
                : null,
            'item_id' => $item['item_id'] ?? null,
            'item_name' => $itemModel->name ?? '',
            'description' => $item['description'] ?? '',
            'qty' => $item['qty'],
            'unit_price' => $item['unit_price'],
            'total' => (float) $item['qty'] * (float) $item['unit_price'],
        ]);
    }

    private function generateDummyInvoiceNo($branchId)
    {
        $lastId = DummyInvoice::where('branch_id', $branchId)
            ->lockForUpdate()
            ->max('id');

        return 'DUM-' . str_pad(($lastId ?? 0) + 1, 5, '0', STR_PAD_LEFT);
    }

    private function checkBranch($dummyInvoice)
    {
        abort_unless(
            $dummyInvoice->branch_id == auth()->user()->branch_id,
            403
        );
    }

    public function destroy(DummyInvoice $dummyInvoice)
    {
        $this->checkBranch($dummyInvoice);

        DB::transaction(function () use ($dummyInvoice) {
            $dummyInvoice->items()->delete();
            $dummyInvoice->delete();
        });

        return redirect()
            ->route('dummy-invoices.index')
            ->with('success', 'Dummy invoice deleted successfully.');
    }
}