<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_id')->constrained()->onDelete('cascade');
            $table->date('transaction_date');
            $table->text('narration');
            $table->string('ref_no')->nullable();
            $table->date('value_date')->nullable();
            $table->decimal('withdrawal_amount', 15, 2);
            $table->decimal('closing_balance', 15, 2)->nullable();
            $table->unsignedBigInteger('voucher_id')->nullable(); // No ->constrained() yet
            // $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->onDelete('set null');
            $table->text('voucher_description')->nullable(); // editable voucher description
            $table->timestamps();

            $table->index(['bank_statement_id', 'transaction_date']);
            $table->index('voucher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawal_entries');
    }
};
