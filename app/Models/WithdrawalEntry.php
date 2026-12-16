<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WithdrawalEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'bank_statement_id',
        'transaction_date',
        'narration',
        'ref_no',
        'value_date',
        'withdrawal_amount',
        'closing_balance',
        'voucher_id',
        'voucher_description',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'value_date' => 'date',
        'withdrawal_amount' => 'decimal:2',
        'closing_balance' => 'decimal:2',
    ];

    public function bankStatement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class);
    }

    public function voucher(): HasOne
    {
        return $this->hasOne(Voucher::class);
    }
}
