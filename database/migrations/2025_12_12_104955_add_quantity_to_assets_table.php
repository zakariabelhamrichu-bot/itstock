<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->integer('quantity')->default(1)->after('name'); // الكمية
            $table->string('serial_number')->nullable()->change(); // السيريال اختياري
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('quantity');
            $table->string('serial_number')->change(); // رجعإ للاختياري إذا أردت، لكن عادة نتركه
        });
    }
};
