<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete(); // المنتج الأصلي
            $table->foreignId('user_id')->constrained(); // الموظف المستلم
            $table->integer('quantity'); // الكمية التي بحوزته
            $table->text('signature_path')->nullable(); // توقيعه لهذه العهدة بالتحديد
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};
