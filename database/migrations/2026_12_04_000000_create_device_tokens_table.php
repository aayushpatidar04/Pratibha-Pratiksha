<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            // Which auth guard owns this token: "web" (users table) or "resident".
            $table->string('guard')->default('web');
            $table->unsignedBigInteger('user_id');
            $table->string('token');                 // FCM / APNs registration token
            $table->string('platform')->nullable();  // android | ios | web
            $table->string('device_name')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            // One row per device per user (per guard); re-syncing updates it.
            $table->unique(['guard', 'user_id', 'token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};