<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\WithdrawalEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        $vouchers = Voucher::with('withdrawalEntry.bankStatement', 'creator')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate(20);

        return \Inertia\Inertia::render('Voucher/Index', [
            'vouchers' => $vouchers,
        ]);
    }

    public function edit(Voucher $voucher)
    {
        $voucher->load('withdrawalEntry.bankStatement', 'creator');

        return \Inertia\Inertia::render('Voucher/Edit', [
            'voucher' => $voucher,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'withdrawal_entry_id' => 'required|exists:withdrawal_entries,id',
            'voucher_number' => 'required|string|unique:vouchers,voucher_number',
            'voucher_type' => 'required|in:Payment,Receipt,Contra,Journal',
            'account' => 'required|string',
            'through' => 'nullable|string',
            'on_account_of' => 'nullable|string',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'amount_in_words' => 'nullable|string',
            'description' => 'nullable|string',
            'receiver_signature' => 'nullable|string',
            'authorised_signatory' => 'nullable|string',
        ]);

        $withdrawalEntry = WithdrawalEntry::find($validated['withdrawal_entry_id']);

        Voucher::create([
            'voucher_number' => $validated['voucher_number'],
            'voucher_type' => $validated['voucher_type'],
            'account' => $validated['account'],
            'through' => $validated['through'] ?? null,
            'on_account_of' => $validated['on_account_of'] ?? $withdrawalEntry->narration,
            'date' => $validated['date'],
            'amount' => $validated['amount'],
            'amount_in_words' => $validated['amount_in_words'] ?? null,
            'description' => $validated['description'] ?? $withdrawalEntry->narration,
            'receiver_signature' => $validated['receiver_signature'] ?? null,
            'authorised_signatory' => $validated['authorised_signatory'] ?? null,
            'withdrawal_entry_id' => $validated['withdrawal_entry_id'],
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Voucher created.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_number' => 'sometimes|required|string|unique:vouchers,voucher_number,' . $voucher->id,
            'voucher_type' => 'sometimes|required|in:Payment,Receipt,Contra,Journal',
            'account' => 'sometimes|required|string',
            'through' => 'sometimes|nullable|string',
            'on_account_of' => 'sometimes|nullable|string',
            'date' => 'sometimes|required|date',
            'amount' => 'sometimes|required|numeric|min:0',
            'amount_in_words' => 'sometimes|nullable|string',
            'description' => 'sometimes|nullable|string',
            'receiver_signature' => 'sometimes|nullable|string',
            'authorised_signatory' => 'sometimes|nullable|string',
        ]);

        $voucher->update($validated);

        return back()->with('success', 'Voucher updated.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $voucher->delete();
        return back()->with('success', 'Voucher deleted.');
    }

    public function createFromWithdrawal(Request $request, WithdrawalEntry $withdrawalEntry): RedirectResponse
    {
        $exists = Voucher::where('withdrawal_entry_id', $withdrawalEntry->id)->first();

        if ($exists) {
            return back()->with('error', 'A voucher already exists for this withdrawal entry.');
        }

        $lastVoucher = Voucher::orderBy('id', 'desc')->first();
        $nextNumber = $lastVoucher ? (int) preg_replace('/\D/', '', $lastVoucher->voucher_number) + 1 : 1;
        $voucherNumber = 'VCH-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

        // Parse the account and particulars from the final two narration segments.
        $narration = trim((string) $withdrawalEntry->narration);
        $parts = array_map('trim', explode('-', $narration));
        $account = null;
        $onAccountOf = $narration;
        if (count($parts) > 1) {
            $account = array_pop($parts);
            $onAccountOf = implode('-', $parts);
        }

        $voucher = Voucher::create([
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'Payment',
            'account' => $account,
            'through' => null,
            'on_account_of' => $onAccountOf,
            'date' => $withdrawalEntry->transaction_date,
            'amount' => $withdrawalEntry->withdrawal_amount,
            'amount_in_words' => null,
            'description' => $narration,
            'receiver_signature' => null,
            'authorised_signatory' => null,
            'withdrawal_entry_id' => $withdrawalEntry->id,
            'created_by' => $request->user()?->id,
        ]);

        $withdrawalEntry->update(['voucher_description' => $narration]);

        return back()->with('success', "Voucher {$voucherNumber} created from withdrawal entry.");
    }

    public function slip(Voucher $voucher)
    {
        $voucher->load('withdrawalEntry.bankStatement', 'creator');

        return view('pdf.vouchers.slip', [
            'voucher' => $voucher,
        ]);
    }
}
