<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول المخازن (رئيسي، فرعي، غرفة سيرفرات)
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_main')->default(false); // لتمييز المخزن الرئيسي للمشتريات
            $table->timestamps();
        });

        // 2. جدول الفئات (لابتوب، شاشة، ماوس)
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('require_return')->default(true); // هل يجب استرجاعه؟
            $table->timestamps();
        });

        // 3. جدول الأصول (الجدول الرئيسي)
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('serial_number')->unique()->nullable(); // المستهلكات قد لا تملك سيريال
            $table->foreignId('category_id')->constrained();
            $table->foreignId('warehouse_id')->nullable()->constrained();
            $table->foreignId('assigned_to')->nullable()->constrained('users'); // الموظف المستلم

            // الحالة: (انتظار، بالمخزن، مصروف)
            $table->enum('status', ['pending_approval', 'in_stock', 'deployed'])->default('pending_approval');

            // هل تم اعتماده من الـ IT؟ (للمشتريات الجديدة)
            $table->boolean('is_approved_by_it')->default(false);

            $table->timestamps();
        });

        // 4. جدول سجل الحركات (لتتبع التواقيع والتنقلات)
        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users'); // من قام بالعملية
            $table->foreignId('target_user_id')->nullable()->constrained('users'); // الموظف المستهدف (في حالة الصرف)
            $table->foreignId('from_warehouse_id')->nullable()->constrained('warehouses');
            $table->foreignId('to_warehouse_id')->nullable()->constrained('warehouses');

            $table->string('action_type'); // (purchase, approve, transfer, checkout, checkin)
            $table->text('signature_path')->nullable(); // مسار صورة التوقيع
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('warehouses');
    }
};
