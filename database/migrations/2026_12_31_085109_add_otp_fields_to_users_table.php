<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('otp')->nullable();
        $table->timestamp('otp_expires_at')->nullable();
        $table->unsignedTinyInteger('otp_attempts')->default(0);
        $table->timestamp('phone_verified_at')->nullable();
    });
}

    /**
     * Reverse the migrations.
     */
public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn([
            'otp',
            'otp_expires_at',
            'otp_attempts',
            'phone_verified_at'
        ]);
    });
}
};