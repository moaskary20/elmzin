<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('setRole')
                ->label('تحديد نوع الحساب')
                ->icon(Heroicon::OutlinedUserCircle)
                ->color('warning')
                ->schema([
                    Select::make('role')
                        ->label('نوع الحساب')
                        ->options(UserResource::roleOptions())
                        ->default(UserRole::Customer->value)
                        ->native(true)
                        ->required(),
                ])
                ->modalHeading('تحديد نوع الحساب')
                ->modalSubmitActionLabel('تطبيق')
                ->action(function (array $data): void {
                    $this->data['role'] = $data['role'];

                    Notification::make()
                        ->title('تم اختيار النوع')
                        ->body(UserRole::from($data['role'])->getLabel())
                        ->success()
                        ->send();
                }),
        ];
    }
}