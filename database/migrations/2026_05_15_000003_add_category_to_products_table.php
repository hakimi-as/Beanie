<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category')->default('hot')->after('img');
        });

        $hot = ['Americano', 'Espresso', 'Latte', 'Cappuccino', 'Mocha',
                'Flat White', 'Macchiato', 'Chai Latte', 'Caramel Macchiato', 'Vanilla Latte'];
        $cold = ['Iced Coffee', 'Cold Brew'];
        $special = ['Affogato', 'Matcha Latte', 'Hot Chocolate'];

        DB::table('products')->whereIn('name', $hot)->update(['category' => 'hot']);
        DB::table('products')->whereIn('name', $cold)->update(['category' => 'cold']);
        DB::table('products')->whereIn('name', $special)->update(['category' => 'special']);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
