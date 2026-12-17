<?php

namespace Tests\Feature;

use App\Models\BankStatement;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WithdrawalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherFromWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_uses_the_last_two_narration_segments_for_account_and_particulars(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $statement = BankStatement::create([
            'filename' => 'statement.xls',
            'stored_path' => 'bank-statements/statement.xls',
            'uploaded_by' => $user->id,
        ]);
        $withdrawal = WithdrawalEntry::create([
            'bank_statement_id' => $statement->id,
            'transaction_date' => '2026-12-01',
            'narration' => 'UPI PAYMENT - REFERENCE 123 - Hostel Supplies',
            'withdrawal_amount' => 250,
        ]);

        $response = $this->actingAs($user)->post(route('vouchers.from-withdrawal', $withdrawal));

        $response->assertRedirect();
        $this->assertDatabaseHas('vouchers', [
            'withdrawal_entry_id' => $withdrawal->id,
            'account' => 'Hostel Supplies',
            'on_account_of' => 'REFERENCE 123',
            'description' => 'UPI PAYMENT - REFERENCE 123 - Hostel Supplies',
        ]);
    }

    public function test_voucher_uses_the_whole_narration_as_particulars_when_there_is_no_separator(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $statement = BankStatement::create([
            'filename' => 'statement.xls',
            'stored_path' => 'bank-statements/statement.xls',
            'uploaded_by' => $user->id,
        ]);
        $withdrawal = WithdrawalEntry::create([
            'bank_statement_id' => $statement->id,
            'transaction_date' => '2026-12-01',
            'narration' => 'ATM CASH WITHDRAWAL',
            'withdrawal_amount' => 250,
        ]);

        $this->actingAs($user)->post(route('vouchers.from-withdrawal', $withdrawal));

        $voucher = Voucher::where('withdrawal_entry_id', $withdrawal->id)->firstOrFail();
        $this->assertNull($voucher->account);
        $this->assertSame('ATM CASH WITHDRAWAL', $voucher->on_account_of);
    }
}
