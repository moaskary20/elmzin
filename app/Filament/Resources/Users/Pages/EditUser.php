<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('quickAdmin')
                    ->label('مدير')
                    ->action(fn () => $this->assignRole(UserRole::Admin)),
                Action::make('quickCustomer')
                    ->label('عميل')
                    ->action(fn () => $this->assignRole(UserRole::Customer)),
                Action::make('quickSalon')
                    ->label('صالون')
                    ->action(fn () => $this->assignRole(UserRole::Salon)),
                Action::make('quickSeller')
                    ->label('بائع')
                    ->action(fn () => $this->assignRole(UserRole::Seller)),
            ])
                ->label('نوع الحساب (اضغط هنا)')
                ->icon(Heroicon::OutlinedUserCircle)
                ->color('warning')
                ->button(),
            Action::make('changeRole')
                ->label('من قائمة')
                ->icon(Heroicon::OutlinedChevronDown)
                ->schema([
                    Select::make('role')
                        ->label('نوع الحساب')
                        ->options(UserResource::roleOptions())
                        ->default(fn (): string => $this->getRecord()->role->value)
                        ->native(true)
                        ->required(),
                ])
                ->modalHeading('تغيير نوع الحساب')
                ->modalSubmitActionLabel('تحديث النوع')
                ->action(function (array $data): void {
                    $this->assignRole(UserRole::from($data['role']));
                }),
            DeleteAction::make(),
        ];
    }

    protected function assignRole(UserRole $role): void
    {
        $this->getRecord()->update(['role' => $role->value]);
        $this->data['role'] = $role->value;
        $this->fillForm();

        Notification::make()
            ->title('تم تحديث نوع الحساب')
            ->body($role->getLabel())
            ->success()
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['role'] ?? null) instanceof UserRole) {
            $data['role'] = $data['role']->value;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($this->data['role'] ?? null)) {
            $data['role'] = $this->data['role'];
        }

        return $data;
    }
}
