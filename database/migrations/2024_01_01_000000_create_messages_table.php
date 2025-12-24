<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number', 20)->index();
            $table->text('content');
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending')->index();
            $table->string('message_id')->nullable()->unique();
            $table->timestamp('sent_at')->nullable()->index();
            $table->json('error_details')->nullable();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
