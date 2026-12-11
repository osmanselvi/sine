<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\User;
use App\Notifications\ContentModeratedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class P1BNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function userWithRole(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function pendingFilm(User $owner, string $title = 'Bekleyen Film'): Film
    {
        return Film::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2024,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'pending',
            'created_by' => $owner->id,
        ]);
    }

    public function test_notification_is_written_to_database_channel(): void // T01
    {
        $user = $this->userWithRole(UserRole::Izleyici);

        $user->notify(new ContentModeratedNotification(
            contentType: 'film',
            contentId: 42,
            title: 'Test Filmi',
            status: 'approved',
            note: null,
            url: '/films/test-filmi',
        ));

        $this->assertSame(1, $user->notifications()->count());
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id]);
    }

    public function test_notification_to_array_contains_expected_fields(): void // T02
    {
        $notification = new ContentModeratedNotification(
            contentType: 'article',
            contentId: 7,
            title: 'Deneme Yazısı',
            status: 'rejected',
            note: 'İçerik eksik.',
            url: '/dashboard',
        );

        $data = $notification->toArray(new User);

        $this->assertSame(['database'], $notification->via(new User));
        $this->assertSame('content_moderated', $data['type']);
        $this->assertSame('article', $data['content_type']);
        $this->assertSame(7, $data['content_id']);
        $this->assertSame('rejected', $data['status']);
        $this->assertSame('İçerik eksik.', $data['note']);
        $this->assertSame('/dashboard', $data['url']);
        $this->assertStringContainsString('reddedildi', $data['message']);
    }

    public function test_approve_creates_log_and_notification(): void // T03
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $moderator = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->pendingFilm($owner);

        $this->actingAs($moderator)->postJson(route('dashboard.moderate'), [
            'type' => 'film',
            'id' => $film->id,
            'action' => 'approve',
        ])->assertOk()->assertJsonPath('status', 'approved')
            ->assertJsonPath('notification_sent', true);

        $this->assertDatabaseHas('moderation_logs', [
            'moderatable_type' => Film::class,
            'moderatable_id' => $film->id,
            'moderator_id' => $moderator->id,
            'action' => 'approved',
        ]);

        $notification = $owner->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('approved', $notification->data['status']);
        $this->assertSame('film', $notification->data['content_type']);
        $this->assertStringContainsString(route('films.show', $film->slug), $notification->data['url']);
    }

    public function test_reject_requires_note_and_logs_notification(): void // T04
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $moderator = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->pendingFilm($owner);

        $this->actingAs($moderator)->postJson(route('dashboard.moderate'), [
            'type' => 'film',
            'id' => $film->id,
            'action' => 'reject',
        ])->assertUnprocessable()->assertJsonValidationErrors('note');

        $this->assertSame('pending', $film->refresh()->status);

        Cache::flush();
        $this->actingAs($moderator)->postJson(route('dashboard.moderate'), [
            'type' => 'film',
            'id' => $film->id,
            'action' => 'reject',
            'note' => 'Afiş ve özet eksik.',
        ])->assertOk()->assertJsonPath('status', 'rejected');

        $this->assertDatabaseHas('moderation_logs', [
            'moderatable_type' => Film::class,
            'moderatable_id' => $film->id,
            'action' => 'rejected',
            'note' => 'Afiş ve özet eksik.',
        ]);

        $notification = $owner->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('rejected', $notification->data['status']);
        $this->assertSame(route('dashboard'), $notification->data['url']);
        $this->assertSame('Afiş ve özet eksik.', $notification->data['note']);
    }

    public function test_moderator_does_not_notify_themselves(): void // T05
    {
        $moderator = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->pendingFilm($moderator, 'Kendi Filmi');

        $this->actingAs($moderator)->postJson(route('dashboard.moderate'), [
            'type' => 'film',
            'id' => $film->id,
            'action' => 'approve',
        ])->assertOk()->assertJsonPath('notification_sent', false);

        $this->assertSame(0, $moderator->notifications()->count());
        $this->assertDatabaseHas('moderation_logs', ['action' => 'approved', 'moderator_id' => $moderator->id]);
    }

    public function test_dashboard_shows_last_moderation_note_to_owner(): void // T06
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $moderator = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->pendingFilm($owner);

        $this->actingAs($moderator)->post(route('dashboard.moderate'), [
            'type' => 'film',
            'id' => $film->id,
            'action' => 'reject',
            'note' => 'Künye bilgileri hatalı.',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Künye bilgileri hatalı.')
            ->assertSee('Reddedildi');
    }

    public function test_unauthorized_user_cannot_moderate(): void // T07
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $stranger = $this->userWithRole(UserRole::Izleyici);
        $film = $this->pendingFilm($owner);

        $this->actingAs($stranger)->postJson(route('dashboard.moderate'), [
            'type' => 'film',
            'id' => $film->id,
            'action' => 'approve',
        ])->assertForbidden();
    }

    public function test_notifications_page_requires_auth(): void // T08
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('home', ['login' => 1]));
    }

    public function test_user_sees_only_own_notifications(): void // T09
    {
        $mine = $this->userWithRole(UserRole::Izleyici);
        $theirs = $this->userWithRole(UserRole::Izleyici);

        $mine->notify(new ContentModeratedNotification('film', 1, 'Kendi Filmim', 'approved', null, '/films/kendi'));
        $theirs->notify(new ContentModeratedNotification('film', 2, 'Onların Filmi', 'rejected', 'Not', '/dashboard'));

        $this->actingAs($mine)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Kendi Filmim')
            ->assertDontSee('Onların Filmi');
    }

    public function test_mark_as_read_only_by_owner(): void // T10
    {
        $owner = $this->userWithRole(UserRole::Izleyici);
        $other = $this->userWithRole(UserRole::Izleyici);

        $owner->notify(new ContentModeratedNotification('film', 1, 'Film X', 'approved', null, '/films/x'));
        $notification = $owner->notifications()->first();

        $this->actingAs($other)->post(route('notifications.read', $notification->id))
            ->assertForbidden();

        $this->actingAs($owner)->post(route('notifications.read', $notification->id))
            ->assertRedirect('/films/x');

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_unread_count_is_correct(): void // T11
    {
        $user = $this->userWithRole(UserRole::Izleyici);
        $user->notify(new ContentModeratedNotification('film', 1, 'Bir', 'approved', null, '/a'));
        $user->notify(new ContentModeratedNotification('film', 2, 'İki', 'approved', null, '/b'));
        $user->notifications()->first()->markAsRead();

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('1 okunmamış');
    }

    public function test_mark_all_as_read(): void // T12
    {
        $user = $this->userWithRole(UserRole::Izleyici);
        $user->notify(new ContentModeratedNotification('film', 1, 'Bir', 'approved', null, '/a'));
        $user->notify(new ContentModeratedNotification('film', 2, 'İki', 'rejected', 'Sebep', '/dashboard'));

        $this->actingAs($user)->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(2, $user->notifications()->count());
    }
}
