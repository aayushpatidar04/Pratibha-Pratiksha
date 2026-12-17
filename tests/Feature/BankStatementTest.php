<?php

namespace Tests\Feature;

use App\Models\BankStatement;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WithdrawalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BankStatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_bank_statement_deletes_its_withdrawals_vouchers_and_file(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'super_admin']);
        $statement = BankStatement::create([
            'filename' => 'statement.xls',
            'stored_path' => 'bank-statements/statement.xls',
            'uploaded_by' => $user->id,
        ]);
        Storage::disk('public')->put($statement->stored_path, 'statement');

        $withdrawalLinkedToVoucher = WithdrawalEntry::create([
            'bank_statement_id' => $statement->id,
            'transaction_date' => '2026-12-01',
            'narration' => 'First withdrawal',
            'withdrawal_amount' => 100,
        ]);
        $voucherLinkedByWithdrawal = Voucher::create([
            'voucher_number' => 'VCH-000001',
            'date' => '2026-12-01',
            'amount' => 100,
            'withdrawal_entry_id' => $withdrawalLinkedToVoucher->id,
            'created_by' => $user->id,
        ]);
        $withdrawalLinkedToVoucher->update(['voucher_id' => $voucherLinkedByWithdrawal->id]);

        $withdrawalLinkedByVoucherId = WithdrawalEntry::create([
            'bank_statement_id' => $statement->id,
            'transaction_date' => '2026-12-02',
            'narration' => 'Second withdrawal',
            'withdrawal_amount' => 200,
        ]);
        $voucherLinkedByVoucherId = Voucher::create([
            'voucher_number' => 'VCH-000002',
            'date' => '2026-12-02',
            'amount' => 200,
            'created_by' => $user->id,
        ]);
        $withdrawalLinkedByVoucherId->update(['voucher_id' => $voucherLinkedByVoucherId->id]);

        $otherStatement = BankStatement::create([
            'filename' => 'other.xls',
            'stored_path' => 'bank-statements/other.xls',
            'uploaded_by' => $user->id,
        ]);
        $otherWithdrawal = WithdrawalEntry::create([
            'bank_statement_id' => $otherStatement->id,
            'transaction_date' => '2026-12-03',
            'narration' => 'Unrelated withdrawal',
            'withdrawal_amount' => 300,
        ]);
        $otherVoucher = Voucher::create([
            'voucher_number' => 'VCH-000003',
            'date' => '2026-12-03',
            'amount' => 300,
            'withdrawal_entry_id' => $otherWithdrawal->id,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('bank-statements.destroy', $statement));

        $response->assertRedirect(route('bank-statements.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('bank_statements', ['id' => $statement->id]);
        $this->assertDatabaseMissing('withdrawal_entries', ['id' => $withdrawalLinkedToVoucher->id]);
        $this->assertDatabaseMissing('withdrawal_entries', ['id' => $withdrawalLinkedByVoucherId->id]);
        $this->assertDatabaseMissing('vouchers', ['id' => $voucherLinkedByWithdrawal->id]);
        $this->assertDatabaseMissing('vouchers', ['id' => $voucherLinkedByVoucherId->id]);
        Storage::disk('public')->assertMissing($statement->stored_path);
        $this->assertDatabaseHas('bank_statements', ['id' => $otherStatement->id]);
        $this->assertDatabaseHas('withdrawal_entries', ['id' => $otherWithdrawal->id]);
        $this->assertDatabaseHas('vouchers', ['id' => $otherVoucher->id]);
    }

    public function test_withdrawal_statement_page_includes_linked_voucher_for_preview(): void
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
            'narration' => 'Withdrawal with voucher',
            'withdrawal_amount' => 100,
        ]);
        $voucher = Voucher::create([
            'voucher_number' => 'VCH-000001',
            'date' => '2026-12-01',
            'amount' => 100,
            'withdrawal_entry_id' => $withdrawal->id,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('bank-statements.show', $statement));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('BankStatement/Withdrawals')
            ->where('withdrawals.0.voucher.id', $voucher->id));
    }

    public function test_user_without_delete_permission_cannot_delete_a_bank_statement(): void
    {
        $user = User::factory()->create([
            'role' => 'staff',
            'permissions' => ['bank_statements' => ['view']],
        ]);
        $statement = BankStatement::create([
            'filename' => 'statement.xls',
            'stored_path' => 'bank-statements/statement.xls',
            'uploaded_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('bank-statements.destroy', $statement));

        $response->assertForbidden();
        $this->assertModelExists($statement);
    }
}
