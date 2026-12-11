<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Item;
use App\Models\DummyInvoice;
use App\Models\DummyInvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DummyInvoiceController extends Controller
{
    public function index()
    {
        $dummyInvoices = DummyInvoice::with('invoice')
            ->where('branch_id', auth()->user()->branch_id)
            ->latest()
            ->get();

        return view('dummy-invoices.index', compact('dummyInvoices'));
    }

    public function create()
    {
        $invoices = Sale::where('branch_id', auth()->user()->branch_id)
            ->latest()
            ->get();

        $items = Item::orderBy('name')->get();

        return view('dummy-invoices.create', compact('invoices', 'items'));
    }

    // Load original invoice details using AJAX
    public function getSale($id)
    {
        $sale = Sale::with(['items.item', 'customer'])->where('branch_id', auth()->user()->branch_id)->findOrFail($id);
        $isExport = strtolower($sale->customer->customer_type) === 'export';

        return response()->json([
            'invoice_id' => $sale->id,
            'invoice_no' => $sale->invoice_id,
            'customer_id' => $sale->customer_id,
            'customer_name' => $sale->customer->name ?? '',
            'items' => $sale->items->map(function ($item) use ($isExport) {
                 $price = $isExport ? $item->sale_price_foreign : $item->sale_price;
                return [
                    'source_sale_item_id' => $item->id,
                    'item_id' => $item->item_id,
                    'item_name' => $item->item->name ?? '',
                    'description' => $item->description ?? '',
                    'qty' => $item->qty,
                    'unit_price' => $price,
                ];
            }),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'invoice_id' => 'required|exists:sales,id',
            'invoice_date' => 'required|date',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:255',
            'discount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'nullable|integer',
            'items.*.source_sale_item_id' => 'nullable|integer',
            'items.*.description' => 'nullable|string',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $sale = Sale::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($request->invoice_id);

        DB::transaction(function () use ($request, $sale) {
            $subtotal = collect($request->items)->sum(function ($item) {
                return (float) $item['qty'] * (float) $item['unit_price'];
            });

            $discount = (float) ($request->discount ?? 0);

            $dummyInvoice = DummyInvoice::create([
                'branch_id' => auth()->user()->branch_id,
                'invoice_id' => $sale->id,
                'dummy_invoice_no' => 'TEMP-' . uniqid(),
                'invoice_date' => $request->invoice_date,
                'customer_id' => $request->customer_id,
                'customer_name' => $request->customer_name,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => max(0, $subtotal - $discount),
                'note' => $request->note,
                'status' => 'Draft',
                'created_by' => auth()->id(),
            ]);

            $dummyInvoice->update([
                'dummy_invoice_no' => 'DUM-' . str_pad($dummyInvoice->id, 5, '0', STR_PAD_LEFT),
            ]);

            foreach ($request->items as $item) {
                $qty = (float) $item['qty'];
                $price = (float) $item['unit_price'];

                $dummyInvoice->items()->create([
                    'source_sale_item_id' => $item['source_sale_item_id'] ?: null,
                    'item_id' => $item['item_id'] ?: null,
                    'description' => $item['description'] ?? null,
                    'qty' => $qty,
                    'unit_price' => $price,
                    'total' => $qty * $price,
                ]);
            }
        });

        return redirect()
            ->route('dummy-invoices.index')
            ->with('success', 'Dummy invoice created successfully.');
    }

    public function show($id)
{
    $dummyInvoice = DummyInvoice::with([
        'invoice.customer',
        'items.item',
    ])
        ->where('branch_id', auth()->user()->branch_id)
        ->findOrFail($id);

    $sale = $dummyInvoice->invoice;

    $groupedItems = $dummyInvoice->items;

    return view('dummy-invoices.show', compact(
        'dummyInvoice',
        'sale',
        'groupedItems'
    ));
}

    public function edit($id)
    {
        $dummyInvoice = DummyInvoice::with('items')
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $invoices = Sale::where('branch_id', auth()->user()->branch_id)
            ->latest()
            ->get();

        $items = Item::orderBy('name')->get();

        return view('dummy-invoices.edit', compact(
            'dummyInvoice',
            'invoices',
            'items'
        ));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'invoice_id' => 'required|exists:sales,id',
            'invoice_date' => 'required|date',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:255',
            'discount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'nullable|integer',
            'items.*.source_sale_item_id' => 'nullable|integer',
            'items.*.description' => 'nullable|string',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $dummyInvoice = DummyInvoice::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $sale = Sale::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($request->invoice_id);

        DB::transaction(function () use ($request, $dummyInvoice, $sale) {
            $subtotal = collect($request->items)->sum(function ($item) {
                return (float) $item['qty'] * (float) $item['unit_price'];
            });

            $discount = (float) ($request->discount ?? 0);

            $dummyInvoice->update([
                'invoice_id' => $sale->id,
                'invoice_date' => $request->invoice_date,
                'customer_id' => $request->customer_id,
                'customer_name' => $request->customer_name,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => max(0, $subtotal - $discount),
                'note' => $request->note,
            ]);

            $dummyInvoice->items()->delete();

            foreach ($request->items as $item) {
                $qty = (float) $item['qty'];
                $price = (float) $item['unit_price'];

                $dummyInvoice->items()->create([
                    'source_sale_item_id' => $item['source_sale_item_id'] ?: null,
                    'item_id' => $item['item_id'] ?: null,
                    'description' => $item['description'] ?? null,
                    'qty' => $qty,
                    'unit_price' => $price,
                    'total' => $qty * $price,
                ]);
            }
        });

        return redirect()
            ->route('dummy-invoices.index')
            ->with('success', 'Dummy invoice updated successfully.');
    }

    public function destroy($id)
    {
        $dummyInvoice = DummyInvoice::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $dummyInvoice->delete();

        return redirect()
            ->route('dummy-invoices.index')
            ->with('success', 'Dummy invoice deleted successfully.');
    }

    private function validateSourceItems($type, $original, array $items)
{
    $allowedIds = $original->items->pluck('id')->map(function ($id) {
        return (int) $id;
    })->all();

    foreach ($items as $item) {

        $sourceId = $type === 'sales'
            ? ($item['source_sale_item_id'] ?? null)
            : ($item['source_purchase_item_id'] ?? null);

        if ($sourceId && !in_array((int) $sourceId, $allowedIds, true)) {
            throw ValidationException::withMessages([
                'items' => 'An item does not belong to the selected original invoice.',
            ]);
        }
    }
}
}