<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    // السماح بالدخول للقائمة
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager', 'sales_manager']);
    }

    // السماح برؤية التفاصيل
    public function view(User $user, Asset $asset): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager', 'sales_manager']);
    }

    // الإنشاء: مسموح للـ IT والمبيعات
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager', 'sales_manager']);
    }

    // التعديل: مسموح للـ IT فقط (المبيعات يضيف ولا يعدل بعد الحفظ لضمان المصداقية)
    public function update(User $user, Asset $asset): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager']);
    }

    // الحذف: IT فقط
    public function delete(User $user, Asset $asset): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager']);
    }

    // صلاحيات مخصصة للأزرار (Custom Actions)

    // هل يحق له الاعتماد؟
    public function approve(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager']);
    }

    // هل يحق له النقل؟
    public function transfer(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager']);
    }

    // هل يحق له الصرف؟
    public function checkout(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'it_manager']);
    }
}
