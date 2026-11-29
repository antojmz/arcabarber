<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A transaction keeps a snapshot of the promotion it
     * used, and each service stores its share of the discount, so the amounts
     * remain what was actually charged.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('promotion_id')->nullable()->after('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('promotion_name', 50)->nullable()->after('barber_commission_rate');
            $table->string('discount_type', 20)->nullable()->after('promotion_name');
            $table->decimal('discount_value', 10, 2)->nullable()->after('discount_type');
            $table->unsignedInteger('discount_amount')->default(0)->after('amount');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedInteger('discount_amount')->default(0)->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('discount_amount');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_id');
            $table->dropColumn(['promotion_name', 'discount_type', 'discount_value', 'discount_amount']);
        });
    }
};
