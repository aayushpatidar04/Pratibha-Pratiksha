<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_number',
        'voucher_type',
        'account',
        'through',
        'on_account_of',
        'date',
        'amount',
        'amount_in_words',
        'description',
        'receiver_signature',
        'authorised_signatory',
        'status',
        'withdrawal_entry_id',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function withdrawalEntry(): BelongsTo
    {
        return $this->belongsTo(WithdrawalEntry::class);
    }
}
