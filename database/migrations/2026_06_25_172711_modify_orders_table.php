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
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('number_of_messages_syriatelCash');
            $table->enum('type_of_payment', ['syriatelCash', 'shamCash'])->default('syriatelCash');
            
            $table->integer('number_of_messages_payment')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('number_of_messages_syriatelCash');
            $table->dropColumn('type_of_payment');
            $table->dropColumn('number_of_messages_payment');
        });
    }
};
