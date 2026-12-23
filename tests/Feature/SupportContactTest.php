<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\BookingStatus;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Salon;
use App\Models\SupportOption;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupportContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_form_lists_admin_options_and_accepts_ticket(): void
    {
        $this->getJson('/api/support/form')
            ->assertOk()
            ->assertJsonPath('topics.0.label', 'مشكلة في الحجز')
            ->assertJsonStructure(['topics', 'related', 'success_message']);

        $topicOther = SupportOption::query()->where('field', 'topic')->where('is_other', true)->firstOrFail();
        $related = SupportOption::query()->where('field', 'related')->where('is_other', false)->firstOrFail();

        $user = User::query()->create([
            'name' => 'عميل',
            'email' => 'client@test.local',
            'phone' => '01011112222',
            'password' => 'secret12',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
        $user->forceFill(['api_token' => hash('sha256', 'plain-token')])->save();
        $token = 'plain-token';

        $this->postJson('/api/support/tickets', [
            'topic_option_id' => $topicOther->id,
            'related_option_id' => $related->id,
        ], ['Authorization' => 'Bearer '.$token])
            ->assertStatus(422);

        $this->postJson('/api/support/tickets', [
            'topic_option_id' => $topicOther->id,
            'topic_custom' => 'لا أستطيع تعديل ملفي',
            'related_option_id' => $related->id,
            'message' => 'تفاصيل إضافية',
        ], ['Authorization' => 'Bearer '.$token])
            ->assertCreated()
            ->assertJsonPath('message', 'تم استلام رسالتك. سيتواصل معك فريق الدعم خلال 48 ساعة.');

        $this->assertSame(1, SupportTicket::query()->count());
        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertSame('لا أستطيع تعديل ملفي', $ticket->topic_custom);
        $this->assertSame($user->id, $ticket->user_id);

        $this->actingAs(User::query()->create([
            'name' => 'مدير',
            'email' => 'admin-support@test.local',
            'phone' => '0100000001',
            'password' => 'secret12',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]));

        $this->get('/admin/support-options')->assertOk()->assertSee('خيارات الدعم');
        $this->get('/admin/support-tickets')->assertOk()->assertSee('رسائل الدعم');
    }

    public function test_complaint_ticket_requires_booking_and_lists_replies(): void
    {
        $topicComplaint = SupportOption::query()
            ->where('field', 'topic')
            ->where('label', 'شكوى على صالون')
            ->firstOrFail();

        $user = User::query()->create([
            'name' => 'عميل شكوى',
            'email' => 'complaint@test.local',
            'phone' => '01033334444',
            'password' => 'secret12',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
        $token = $this->tokenFor($user);

        $category = Category::query()->create([
            'name' => 'رجالي',
            'slug' => 'men-'.Str::lower(Str::random(4)),
            'is_active' => true,
        ]);
        $salon = Salon::query()->create([
            'category_id' => $category->id,
            'name' => 'صالون تجريبي',
            'name_en' => 'Test salon',
            'phone' => '01022223333',
            'city' => 'القاهرة',
            'address' => 'شارع تجريبي',
            'verification_status' => VerificationStatus::Verified,
            'is_active' => true,
        ]);
        $service = $salon->services()->create([
            'name' => 'تصفيف',
            'price' => 100,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);
        $specialist = $salon->specialists()->create([
            'name' => 'سارة',
            'title' => 'مصففة',
            'is_active' => true,
        ]);
        $booking = Booking::query()->create([
            'salon_id' => $salon->id,
            'service_id' => $service->id,
            'specialist_id' => $specialist->id,
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_phone' => $user->phone,
            'booked_on' => now()->toDateString(),
            'booked_time' => '10:00',
            'status' => BookingStatus::Confirmed,
        ]);

        $this->getJson('/api/support/form', ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('complaint_bookings.0.id', $booking->id)
            ->assertJsonFragment(['requires_booking' => true]);

        $this->postJson('/api/support/tickets', [
            'topic_option_id' => $topicComplaint->id,
            'message' => 'الخدمة لم تكن كما وُعدت',
        ], ['Authorization' => 'Bearer '.$token])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking_id']);

        $this->postJson('/api/support/tickets', [
            'topic_option_id' => $topicComplaint->id,
            'booking_id' => $booking->id,
            'message' => 'الخدمة لم تكن كما وُعدت',
        ], ['Authorization' => 'Bearer '.$token])
            ->assertCreated();

        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertSame($booking->id, $ticket->booking_id);
        $this->assertSame('تصفيف', $ticket->service_label);
        $this->assertSame(1, SupportTicketReply::query()->where('support_ticket_id', $ticket->id)->count());

        $admin = User::query()->create([
            'name' => 'مدير',
            'email' => 'admin-reply@test.local',
            'phone' => '0100000002',
            'password' => 'secret12',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        SupportTicketReply::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'is_staff' => true,
            'body' => 'تم التواصل مع الصالون',
        ]);

        $this->getJson('/api/support/tickets', ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('data.0.id', $ticket->id)
            ->assertJsonPath('data.0.replies.1.is_staff', true)
            ->assertJsonPath('data.0.replies.1.body', 'تم التواصل مع الصالون');
    }

    private function tokenFor(User $user): string
    {
        $raw = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $raw)])->save();

        return $raw;
    }
}
