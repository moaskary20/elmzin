<?php

namespace App\Filament\Resources\Users\Concerns;

use App\Enums\UserRole;
use Filament\Notifications\Notification;

trait AssignsUserRole
{
    public function assignRoleFromUi(string $roleValue): void
    {
        $role = UserRole::from($roleValue);
        $this->data['role'] = $role->value;

        if (method_exists($this, 'persistRoleOnRecord')) {
            $this->persistRoleOnRecord($role);
        }

        Notification::make()
            ->title('نوع الحساب')
            ->body('تم اختيار: '.$role->getLabel())
            ->success()
            ->send();
    }
}
