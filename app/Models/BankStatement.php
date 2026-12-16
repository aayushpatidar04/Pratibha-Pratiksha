<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankStatement extends Model
{
    use HasFactory;

    protected $fillable = [
        'filename',
        'stored_path',
        'account_number',
        'account_holder_name',
        'statement_from',
        'statement_to',
        'opening_balance',
        'closing_balance',
        'total_debits',
        'total_credits',
        'dr_count',
        'cr_count',
        'uploaded_by',
    ];

    protected $casts = [
        'statement_from' => 'date',
        'statement_to' => 'date',
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'total_debits' => 'decimal:2',
        'total_credits' => 'decimal:2',
        'dr_count' => 'integer',
        'cr_count' => 'integer',
    ];

    public function uploadUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function withdrawalEntries(): HasMany
    {
        return $this->hasMany(WithdrawalEntry::class)->orderBy('transaction_date');
    }
}
