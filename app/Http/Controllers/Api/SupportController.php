<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SupportOption;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    public function form(Request $request): JsonResponse
    {
        $options = SupportOption::query()->active()->get()->groupBy('field');
        $user = User::findByBearer($request->bearerToken());

        return response()->json([
            'topic_label' => 'موضوع الرسالة',
            'topic_label_en' => 'Message topic',
            'related_label' => 'يتعلق بـ',
            'related_label_en' => 'Related to',
            'booking_label' => 'الخدمة / الحجز',
            'booking_label_en' => 'Service / booking',
            'success_message' => 'تم استلام رسالتك. سيتواصل معك فريق الدعم خلال 48 ساعة.',
            'success_message_en' => 'Your message was received. Our support team will contact you within 48 hours.',
            'topics' => ($options->get('topic') ?? collect())->values()->map->toApiArray(),
            'related' => ($options->get('related') ?? collect())->values()->map->toApiArray(),
            'complaint_bookings' => $user ? $this->complaintBookings($user) : [],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $tickets = SupportTicket::query()
            ->where('user_id', $user->id)
            ->with(['replies' => fn ($query) => $query->orderBy('id')])
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (SupportTicket $ticket): array => $this->ticketPayload($ticket));

        return response()->json(['data' => $tickets]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $data = $request->validate([
            'topic_option_id' => ['required', 'integer', 'exists:support_options,id'],
            'topic_custom' => ['nullable', 'string', 'max:500'],
            'related_option_id' => ['nullable', 'integer', 'exists:support_options,id'],
            'related_custom' => ['nullable', 'string', 'max:500'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $topic = SupportOption::query()
            ->where('field', 'topic')
            ->where('is_active', true)
            ->findOrFail($data['topic_option_id']);

        $requiresBooking = (bool) $topic->requires_booking;

        if ($requiresBooking && blank($data['booking_id'] ?? null)) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => ['booking_id' => ['اختر الحجز أو الخدمة محل الشكوى.']],
            ], 422);
        }

        $booking = null;
        $salonLabel = null;
        $serviceLabel = null;

        if (filled($data['booking_id'] ?? null)) {
            $booking = Booking::query()
                ->with(['salon:id,name,name_en', 'service:id,name,name_en'])
                ->where('user_id', $user->id)
                ->findOrFail($data['booking_id']);
            $salonLabel = $booking->salon?->name;
            $serviceLabel = $booking->service?->name;
        }

        $related = null;
        $relatedLabel = '—';
        $relatedCustom = null;

        if (filled($data['related_option_id'] ?? null)) {
            $related = SupportOption::query()
                ->where('field', 'related')
                ->where('is_active', true)
                ->findOrFail($data['related_option_id']);
            $relatedLabel = $related->label;
            if ($related->is_other && blank($data['related_custom'] ?? null)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => ['related_custom' => ['اكتب تفاصيل ما يتعلق به الطلب.']],
                ], 422);
            }
            $relatedCustom = $related->is_other ? trim((string) $data['related_custom']) : null;
        } elseif (! $requiresBooking) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => ['related_option_id' => ['اختر ما يتعلق به الطلب.']],
            ], 422);
        }

        if ($topic->is_other && blank($data['topic_custom'] ?? null)) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => ['topic_custom' => ['اكتب تفاصيل الموضوع.']],
            ], 422);
        }

        if ($requiresBooking && blank($data['message'] ?? null)) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => ['message' => ['اكتب تفاصيل الشكوى.']],
            ], 422);
        }

        $ticket = SupportTicket::query()->create([
            'user_id' => $user->id,
            'booking_id' => $booking?->id,
            'topic_option_id' => $topic->id,
            'topic_label' => $topic->label,
            'topic_custom' => $topic->is_other ? trim((string) $data['topic_custom']) : null,
            'related_option_id' => $related?->id,
            'related_label' => $relatedLabel,
            'related_custom' => $relatedCustom,
            'salon_label' => $salonLabel,
            'service_label' => $serviceLabel,
            'message' => filled($data['message'] ?? null) ? trim((string) $data['message']) : null,
            'status' => 'new',
        ]);

        if (filled($data['message'] ?? null)) {
            SupportTicketReply::query()->create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'is_staff' => false,
                'body' => trim((string) $data['message']),
            ]);
        }

        return response()->json([
            'message' => 'تم استلام رسالتك. سيتواصل معك فريق الدعم خلال 48 ساعة.',
            'message_en' => 'Your message was received. Our support team will contact you within 48 hours.',
            'data' => $this->ticketPayload($ticket->fresh('replies')),
        ], 201);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function complaintBookings(User $user): array
    {
        return Booking::query()
            ->where('user_id', $user->id)
            ->with(['salon:id,name,name_en', 'service:id,name,name_en'])
            ->orderByDesc('booked_on')
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(function (Booking $booking): array {
                $salon = $booking->salon?->name ?? '';
                $service = $booking->service?->name ?? '';
                $date = $booking->booked_on?->format('Y-m-d') ?? '';
                $time = $booking->booked_time ?? '';

                return [
                    'id' => $booking->id,
                    'label' => trim("$service — $salon ($date $time)"),
                    'label_en' => trim("$service — $salon ($date $time)"),
                    'salon_name' => $salon,
                    'salon_name_en' => $booking->salon?->name_en,
                    'service_name' => $service,
                    'service_name_en' => $booking->service?->name_en,
                    'booked_on' => $date,
                    'booked_time' => $time,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketPayload(SupportTicket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'topic_label' => $ticket->topic_label,
            'topic_custom' => $ticket->topic_custom,
            'related_label' => $ticket->related_label,
            'related_custom' => $ticket->related_custom,
            'salon_label' => $ticket->salon_label,
            'service_label' => $ticket->service_label,
            'message' => $ticket->message,
            'status' => $ticket->status,
            'created_at' => $ticket->created_at?->toIso8601String(),
            'replies' => $ticket->replies->map(fn (SupportTicketReply $reply): array => [
                'id' => $reply->id,
                'body' => $reply->body,
                'is_staff' => (bool) $reply->is_staff,
                'created_at' => $reply->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    private function user(Request $request): User
    {
        $user = User::findByBearer($request->bearerToken());
        abort_unless($user, 401);

        return $user;
    }
}