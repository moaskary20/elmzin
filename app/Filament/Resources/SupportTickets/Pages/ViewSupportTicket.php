<?php

namespace App\Filament\Resources\SupportTickets\Pages;

use App\Filament\Resources\SupportTicketResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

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
            SupportTicketResource::makeReplyAction(
                afterReply: fn () => $this->record = $this->record->fresh(['user', 'replies']),
                name: 'replyFromHeader',
            ),
            Action::make('reopen')
                ->label('إعادة فتح')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->visible(fn (): bool => $this->record->status === 'closed')
                ->action(function (): void {
                    $this->record->update(['status' => 'in_progress']);
                    $this->record = $this->record->fresh(['user', 'replies']);
                }),
            Action::make('close')
                ->label('إغلاق')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => $this->record->status !== 'closed')
                ->action(function (): void {
                    $this->record->update(['status' => 'closed']);
                    $this->record = $this->record->fresh(['user', 'replies']);
                }),
        ];
    }
}
