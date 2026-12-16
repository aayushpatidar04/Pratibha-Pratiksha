<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('voucher_type')->default('Payment')->after('id');
            $table->string('account')->nullable()->after('voucher_number');
            $table->string('through')->nullable()->after('account');
            $table->text('on_account_of')->nullable()->after('through');
            $table->text('amount_in_words')->nullable()->after('amount');
            $table->string('receiver_signature')->nullable()->after('amount_in_words');
            $table->string('authorised_signatory')->nullable()->after('receiver_signature');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'voucher_type',
                'account',
                'through',
                'on_account_of',
                'amount_in_words',
                'receiver_signature',
                'authorised_signatory',
            ]);
        });
    }
};
