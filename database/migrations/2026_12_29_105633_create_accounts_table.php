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
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id');
            $table->string('account_number', 50)->unique();
            $table->decimal('balance', 18, 4)->default(0);
            $table->char('currency', 3);
            $table->string('phone', 32)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['client_id', 'currency'],
                'idx_accounts_client_currency'
            );

            $table->foreign('client_id')
                ->references('id')
                ->on('clients')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
