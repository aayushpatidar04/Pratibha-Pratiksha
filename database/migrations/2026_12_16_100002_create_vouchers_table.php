<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number')->unique();
            $table->date('date');
            $table->decimal('amount', 15, 2);
            $table->text('description')->nullable(); // editable voucher description
            $table->enum('status', ['draft', 'posted'])->default('draft');
            $table->foreignId('withdrawal_entry_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->index('voucher_number');
            $table->index('date');
            $table->index('status');
        });

        Schema::table('withdrawal_entries', function (Blueprint $table) {
            $table->foreign('voucher_id')
                ->references('id')
                ->on('vouchers')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
