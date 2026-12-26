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
        Schema::create('links', function (Blueprint $table) {
            $table->string('code', 32)->primary();
            $table->text('long_url');
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('delete_token_hash', 64)->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('purge_at')->index();
            $table->dateTime('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('links');
    }
};
