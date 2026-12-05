<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Append-only, so no updated_at column
    public function up(): void
    {
        Schema::create('request_activity', function (Blueprint $table) {
            $table->increments('request_activity_id');
            $table->unsignedInteger('request_id')->index('idx_request_activity_request_id');
            $table->foreign('request_id')->references('request_id')->on('request')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->index('idx_request_activity_type');
            $table->text('body')->nullable();
            $table->string('field', 40)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->boolean('is_internal_comment')->default(false);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_activity');
    }
};
