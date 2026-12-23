<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    public const STATUSES = [
        'new' => 'جديدة',
        'in_progress' => 'قيد المتابعة',
        'closed' => 'مغلقة',
    ];

    protected $fillable = [
        'user_id',
        'topic_option_id',
        'topic_label',
        'topic_custom',
        'related_option_id',
        'related_label',
        'related_custom',
        'booking_id',
        'message',
        'salon_label',
        'service_label',
        'status',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topicOption(): BelongsTo
    {
        return $this->belongsTo(SupportOption::class, 'topic_option_id');
    }

    public function relatedOption(): BelongsTo
    {
        return $this->belongsTo(SupportOption::class, 'related_option_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function addStaffReply(string $body, ?int $staffUserId = null): SupportTicketReply
    {
        $reply = $this->replies()->create([
            'user_id' => $staffUserId,
            'is_staff' => true,
            'body' => trim($body),
        ]);

        if ($this->status !== 'in_progress') {
            $this->update(['status' => 'in_progress']);
        }

        return $reply;
    }
}
