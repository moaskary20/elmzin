<?php

namespace App\Filament\Resources\SupportTickets\Pages;

use App\Filament\Resources\SupportTicketResource;
use App\Models\SupportTicketReply;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewSupportTicket extends ViewRecord
{
    protected static string $resource = SupportTicketResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record->status === 'new') {
            $this->record->update([
                'status' => 'in_progress',
                'read_at' => $this->record->read_at ?? now(),
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')
                ->label('رد على الرسالة')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->form([
                    Textarea::make('body')
                        ->label('نص الرد')
                        ->required()
                        ->rows(4)
                        ->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    SupportTicketReply::query()->create([
                        'support_ticket_id' => $this->record->id,
                        'user_id' => auth()->id(),
                        'is_staff' => true,
                        'body' => trim($data['body']),
                    ]);

                    if ($this->record->status !== 'closed') {
                        $this->record->update(['status' => 'in_progress']);
                    }

                    $this->record->load('replies');

                    Notification::make()
                        ->title('تم إرسال الرد')
                        ->success()
                        ->send();
                }),
        ];
    }
}