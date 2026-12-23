<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\Users\Concerns\AssignsUserRole;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;

class CreateUser extends CreateRecord
{
    use AssignsUserRole;

    protected static string $resource = UserResource::class;

    public function mount(): void
    {
        parent::mount();

        if (! filled($this->data['role'] ?? null)) {
            $this->data['role'] = UserRole::Customer->value;
        }
    }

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
            Action::make('setRole')
                ->label('من قائمة')
                ->icon(Heroicon::OutlinedChevronDown)
                ->schema([
                    Select::make('role')
                        ->label('نوع الحساب')
                        ->options(UserResource::roleOptions())
                        ->default(fn (): string => (string) ($this->data['role'] ?? UserRole::Customer->value))
                        ->native(true)
                        ->required(),
                ])
                ->modalHeading('تحديد نوع الحساب')
                ->modalSubmitActionLabel('تطبيق')
                ->action(function (array $data): void {
                    $this->assignRoleFromUi($data['role']);
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $role = $this->data['role'] ?? $data['role'] ?? UserRole::Customer->value;

        if ($role instanceof UserRole) {
            $role = $role->value;
        }

        $data['role'] = $role;

        return $data;
    }
}
