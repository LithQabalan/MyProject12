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
         
          $table->enum('type_of_payment', ['syriatelCash', 'shamCash','Haram'])->default('syriatelCash')->change();
          $table->string('image_path')->nullable()->after('number_of_messages_payment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
         
            $table->enum('type_of_payment', ['syriatelCash', 'shamCash'])->default('syriatelCash')->change();
            $table->dropColumn('image_path');
        });
    }
};
