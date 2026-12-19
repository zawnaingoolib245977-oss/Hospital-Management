<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\InAppNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_is_created_for_its_owner_once_and_includes_destination(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $service = app(InAppNotifications::class);

        DB::transaction(fn () => $service->send($user, 'appointment:42:confirmed', 'Appointment confirmed', 'Your appointment is confirmed.', '/my/appointments'));
        DB::transaction(fn () => $service->send($user, 'appointment:42:confirmed', 'Appointment confirmed', 'Your appointment is confirmed.', '/my/appointments'));
        DB::transaction(fn () => $service->send($otherUser, 'appointment:42:confirmed', 'Appointment confirmed', 'Your appointment is confirmed.', '/my/appointments'));

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame(1, $user->unreadNotifications()->count());
        $this->assertSame('/my/appointments', $user->notifications()->firstOrFail()->data['action_url']);
        $this->assertSame(1, $otherUser->notifications()->count());
    }

    public function test_authenticated_roles_can_open_shared_notification_list_and_header_menu(): void
    {
        foreach (['Hospital Admin', 'Doctor', 'Nurse', 'Receptionist', 'Accountant', 'Pharmacist', 'Patient'] as $roleName) {
            $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create();
            $user->assignRole($role);
            app(InAppNotifications::class)->send($user, 'welcome:'.$user->id, 'Welcome', 'Your notification is ready.');

            $this->actingAs($user)
                ->get(route('notifications.index'))
                ->assertOk()
                ->assertSee('Notifications')
                ->assertSee('Your notification is ready.')
                ->assertSee('aria-label="Notifications, 1 unread"', false)
                ->assertSee('Mark all as read');
        }
    }

    public function test_users_can_only_list_and_mark_their_own_notifications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = app(InAppNotifications::class);
        DB::transaction(fn () => $service->send($owner, 'owner:event', 'Owner notice', 'Private message.'));
        DB::transaction(fn () => $service->send($other, 'other:event', 'Other notice', 'Other private message.'));
        $ownerNotice = $owner->notifications()->firstOrFail();
        $otherNotice = $other->notifications()->firstOrFail();

        $this->actingAs($owner)->get(route('notifications.index'))
            ->assertOk()->assertSee('Owner notice')->assertDontSee('Other notice');
        $this->actingAs($owner)->patch(route('notifications.read', ['notification' => $otherNotice->id]))->assertNotFound();
        $this->actingAs($owner)->patch(route('notifications.read', ['notification' => $ownerNotice->id]))->assertRedirect();
        $this->assertNotNull($ownerNotice->fresh()->read_at);
        $this->assertNull($otherNotice->fresh()->read_at);
    }

    public function test_filtering_and_mark_all_read_update_only_the_current_users_unread_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $service = app(InAppNotifications::class);
        DB::transaction(fn () => $service->send($user, 'read:first', 'Read notice', 'Already read.'));
        DB::transaction(fn () => $service->send($user, 'unread:first', 'Unread notice', 'Needs reading.'));
        DB::transaction(fn () => $service->send($other, 'other:unread', 'Other notice', 'Keep unread.'));
        $user->notifications()->where('data->event_key', 'read:first')->firstOrFail()->markAsRead();

        $this->actingAs($user)->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()->assertSee('Unread notice')
            ->assertViewHas('notifications', fn ($notifications) => $notifications->getCollection()->pluck('id')->contains($user->notifications()->where('data->event_key', 'unread:first')->value('id'))
                && ! $notifications->getCollection()->pluck('id')->contains($user->notifications()->where('data->event_key', 'read:first')->value('id')));
        $this->actingAs($user)->get(route('notifications.index', ['filter' => 'read']))
            ->assertOk()->assertSee('Read notice')
            ->assertViewHas('notifications', fn ($notifications) => $notifications->getCollection()->pluck('id')->contains($user->notifications()->where('data->event_key', 'read:first')->value('id'))
                && ! $notifications->getCollection()->pluck('id')->contains($user->notifications()->where('data->event_key', 'unread:first')->value('id')));
        $this->actingAs($user)->patch(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_notification_destination_keeps_its_normal_route_authorization(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'Pharmacist', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);
        $destination = route('role.patients.index', ['roleSlug' => 'pharmacist']);
        $path = parse_url($destination, PHP_URL_PATH);
        DB::transaction(fn () => app(InAppNotifications::class)->send($user, 'patient:list:notice', 'Patient list', 'Open patients.', $path));

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee($path, false);
        $this->actingAs($user)->get($destination)->assertForbidden();
    }
}
