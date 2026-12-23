<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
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
            Action::make('changeRole')
                ->label('تغيير نوع الحساب')
                ->icon(Heroicon::OutlinedUserCircle)
                ->color('warning')
                ->schema([
                    Select::make('role')
                        ->label('نوع الحساب')
                        ->options(UserResource::roleOptions())
                        ->default(fn (): string => $this->getRecord()->role->value)
                        ->required()
                        ->native(true),
                ])
                ->modalHeading('تغيير نوع الحساب')
                ->modalSubmitActionLabel('تحديث النوع')
                ->action(function (array $data): void {
                    $this->getRecord()->update([
                        'role' => $data['role'],
                    ]);

                    $this->fillForm();

                    Notification::make()
                        ->title('تم تحديث نوع الحساب')
                        ->body(UserRole::from($data['role'])->getLabel())
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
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
}
