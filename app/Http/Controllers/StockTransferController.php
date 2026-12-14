<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller
{
    public function index()
    {
        return view('owner.stock_transfers', [
            'transfers' => StockTransfer::with([
                'product',
                'sourceBranch',
                'targetBranch',
                'requester',
                'approver',
            ])->latest()->paginate(15),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku']),
            'branches' => Branch::orderBy('branch_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'source_branch_id' => ['required', 'integer', 'exists:branches,id', 'different:target_branch_id'],
            'target_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
        ]);

        $sourceStock = Inventory::where('product_id', $validated['product_id'])
            ->where('branch_id', $validated['source_branch_id'])
            ->value('current_stock');

        if ($sourceStock === null || (int) $sourceStock < (int) $validated['quantity']) {
            throw ValidationException::withMessages([
                'quantity' => 'The source branch does not have enough stock for this transfer.',
            ]);
        }

        StockTransfer::create([
            ...$validated,
            'requested_by' => $request->user()->id,
        ]);

        return redirect()->route('owner.stock-transfers.index')->with('success', 'Transfer request created and awaiting approval.');
    }

    public function approve(Request $request, StockTransfer $stockTransfer)
    {
        DB::transaction(function () use ($request, $stockTransfer) {
            $transfer = StockTransfer::whereKey($stockTransfer->id)->lockForUpdate()->firstOrFail();
            if ($transfer->status !== 'pending') {
                throw ValidationException::withMessages(['transfer' => 'This transfer has already been processed.']);
            }

            $inventories = Inventory::where('product_id', $transfer->product_id)
                ->whereIn('branch_id', [$transfer->source_branch_id, $transfer->target_branch_id])
                ->orderBy('branch_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('branch_id');

            $source = $inventories->get($transfer->source_branch_id);
            if (! $source || $source->current_stock < $transfer->quantity) {
                throw ValidationException::withMessages([
                    'transfer' => 'The source branch no longer has enough stock to approve this transfer.',
                ]);
            }

            $target = $inventories->get($transfer->target_branch_id);
            if (! $target) {
                $target = Inventory::create([
                    'product_id' => $transfer->product_id,
                    'branch_id' => $transfer->target_branch_id,
                    'current_stock' => 0,
                ]);
            }

            $source->decrement('current_stock', $transfer->quantity);
            $target->increment('current_stock', $transfer->quantity);
            $transfer->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        return redirect()->route('owner.stock-transfers.index')->with('success', 'Transfer approved and inventory updated.');
    }

    public function reject(StockTransfer $stockTransfer)
    {
        $updated = StockTransfer::whereKey($stockTransfer->id)
            ->where('status', 'pending')
            ->update(['status' => 'rejected']);

        if (! $updated) {
            throw ValidationException::withMessages(['transfer' => 'This transfer has already been processed.']);
        }

        return redirect()->route('owner.stock-transfers.index')->with('success', 'Transfer rejected.');
    }
}
