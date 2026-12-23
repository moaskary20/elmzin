<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\SupportTickets\Pages\ViewSupportTicket;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserRoleEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_user_set_role_header_action_fills_form(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin-header@test.local',
            'phone' => '01088887777',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateUser::class)
            ->callAction('quickAdmin')
            ->assertHasNoActionErrors()
            ->assertSet('data.role', UserRole::Admin->value);
    }

    public function test_admin_can_create_admin_user_from_filament(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin-create@test.local',
            'phone' => '01022221111',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'مدير جديد',
                'phone' => '01077776666',
                'email' => 'panel-admin@test.local',
                'password' => 'password12',
                'role' => UserRole::Admin->value,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::query()->where('email', 'panel-admin@test.local')->first();
        $this->assertNotNull($created);
        $this->assertSame(UserRole::Admin, $created->role);
        $this->assertTrue($created->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_admin_can_change_user_role_from_filament(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin@test.local',
        ]);

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'email' => 'customer@test.local',
            'phone' => '01099998888',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm([
                'role' => UserRole::Seller->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(UserRole::Seller, $customer->fresh()->role);
    }

    public function test_change_role_header_action_updates_user(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin4@test.local',
            'phone' => '01055554444',
        ]);

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'email' => 'change@test.local',
            'phone' => '01066665555',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->callAction('quickAdmin')
            ->assertHasNoActionErrors();

        $this->assertSame(UserRole::Admin, $customer->fresh()->role);
    }

    public function test_admin_can_change_salon_user_role_like_production_user_19(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin3@test.local',
        ]);

        $salonUser = User::factory()->create([
            'role' => UserRole::Salon,
            'email' => 'alistyle@test.local',
            'phone' => '010004566897',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditUser::class, ['record' => $salonUser->getRouteKey()])
            ->assertFormSet([
                'role' => UserRole::Salon->value,
            ])
            ->fillForm([
                'role' => UserRole::Seller->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(UserRole::Seller, $salonUser->fresh()->role);
    }

    public function test_admin_can_reply_to_support_ticket_from_view_page(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin2@test.local',
        ]);

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'topic_label' => 'اختبار',
            'related_label' => '—',
            'message' => 'رسالة',
            'status' => 'new',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('replyFromHeader', data: [
                'body' => 'رد من الاختبار',
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'body' => 'رد من الاختبار',
            'is_staff' => true,
        ]);

        $this->assertSame(1, SupportTicketReply::query()->where('support_ticket_id', $ticket->id)->count());
    }

    public function test_admin_can_reply_to_closed_support_ticket_and_reopen_it(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email' => 'admin3@test.local',
        ]);

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
        ]);

        $ticket = SupportTicket::query()->create([
            'user_id' => $customer->id,
            'topic_label' => 'اختبار مغلق',
            'related_label' => '—',
            'message' => 'رسالة مغلقة',
            'status' => 'closed',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('replyFromHeader', data: [
                'body' => 'رد بعد الإغلاق',
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'body' => 'رد بعد الإغلاق',
            'is_staff' => true,
        ]);

        $this->assertSame('in_progress', $ticket->fresh()->status);
    }
}
