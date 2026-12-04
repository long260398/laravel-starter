<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Khuôn giống hệt `password_reset_tokens` (bảng chuẩn của Laravel) —
        // broker 'invites' trong config/auth.php chỉ khác bảng + thời hạn.
        Schema::create('invite_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invite_tokens');
    }
};
