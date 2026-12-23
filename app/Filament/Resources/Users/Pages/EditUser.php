<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\Users\Concerns\AssignsUserRole;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditUser extends EditRecord
{
    use AssignsUserRole;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('quickAdmin')
                    ->label('مدير')
                    ->action(fn () => $this->assignRoleFromUi(UserRole::Admin->value)),
                Action::make('quickCustomer')
                    ->label('عميل')
                    ->action(fn () => $this->assignRoleFromUi(UserRole::Customer->value)),
                Action::make('quickSalon')
                    ->label('صالون')
                    ->action(fn () => $this->assignRoleFromUi(UserRole::Salon->value)),
                Action::make('quickSeller')
                    ->label('بائع')
                    ->action(fn () => $this->assignRoleFromUi(UserRole::Seller->value)),
            ])
                ->label('نوع الحساب (أعلى الصفحة)')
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
                    $this->assignRoleFromUi($data['role']);
                }),
            DeleteAction::make(),
        ];
    }

    protected function persistRoleOnRecord(UserRole $role): void
    {
        $this->getRecord()->update(['role' => $role->value]);
        $this->fillForm();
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
