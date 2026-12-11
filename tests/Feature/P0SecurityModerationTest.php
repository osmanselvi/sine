<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P0SecurityModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function userWithRole(UserRole $role, bool $isAdmin = false): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_admin' => $isAdmin,
        ]);
    }

    private function makeFilm(string $title, string $status = 'approved', ?int $createdBy = null): Film
    {
        return Film::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2024,
            'director' => 'Test Yönetmen',
            'status' => $status,
            'created_by' => $createdBy,
        ]);
    }

    private function makeReview(Film $film, User $user, string $status, int $rating = 8, ?string $content = null): Review
    {
        return Review::create([
            'user_id' => $user->id,
            'film_id' => $film->id,
            'rating' => $rating,
            'content' => $content ?? 'Test eleştirisi '.uniqid(),
            'status' => $status,
        ]);
    }

    public function test_guest_dashboard_redirects_to_login_modal(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('home', ['login' => 1]));
    }

    public function test_guest_dashboard_write_redirects_instead_of_erroring(): void
    {
        $this->post('/dashboard/films', [])
            ->assertRedirect(route('home', ['login' => 1]));
    }

    public function test_authenticated_user_can_open_dashboard(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Izleyici))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Yönetim & Üretim Paneli');
    }

    public function test_dashboard_write_routes_are_rate_limited(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Yapimci));

        for ($i = 0; $i < 30; $i++) {
            $this->post('/dashboard/films', [])->assertStatus(302);
        }

        $this->post('/dashboard/films', [])->assertStatus(429);
    }

    public function test_api_login_persists_web_session_for_dashboard_access(): void
    {
        User::factory()->create([
            'email' => 'p0-editor@cine.local',
            'password' => bcrypt('password123'),
            'role' => UserRole::Yapimci,
        ]);

        $this->postJson('/api/login', [
            'email' => 'p0-editor@cine.local',
            'password' => 'password123',
        ])->assertOk();

        $this->get('/dashboard')->assertOk();
    }

    public function test_pending_review_is_hidden_from_film_page(): void
    {
        $film = $this->makeFilm('Bekleyen Eleştiri Filmi');
        $user = $this->userWithRole(UserRole::Izleyici);

        $this->makeReview($film, $user, 'approved', 8, 'Onaylı yorum metni.');
        $this->makeReview($film, $user, 'pending', 2, 'Gizli bekleyen yorum metni.');

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertSee('Onaylı yorum metni.')
            ->assertDontSee('Gizli bekleyen yorum metni.');
    }

    public function test_rejected_review_is_hidden_from_film_page(): void
    {
        $film = $this->makeFilm('Reddedilen Eleştiri Filmi');
        $user = $this->userWithRole(UserRole::Izleyici);

        $this->makeReview($film, $user, 'rejected', 1, 'Reddedilmiş gizli yorum.');

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertDontSee('Reddedilmiş gizli yorum.');
    }

    public function test_pending_review_is_hidden_from_public_review_api(): void
    {
        $film = $this->makeFilm('API Moderasyon Filmi');
        $user = $this->userWithRole(UserRole::Izleyici);

        $approved = $this->makeReview($film, $user, 'approved', 8);
        $pending = $this->makeReview($film, $user, 'pending', 3);

        $this->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonFragment(['id' => $approved->id])
            ->assertJsonMissing(['id' => $pending->id]);
    }

    public function test_film_average_ignores_pending_review(): void
    {
        $film = $this->makeFilm('Ağırlıklı Ortalama Filmi');
        $user = $this->userWithRole(UserRole::Izleyici);

        $this->makeReview($film, $user, 'approved', 8);
        $this->makeReview($film, $user, 'pending', 2);

        $response = $this->getJson('/api/films?search=Ağırlıklı Ortalama Filmi')
            ->assertOk()
            ->assertJsonPath('data.data.0.reviews_count', 1);

        $this->assertEquals(8, $response->json('data.data.0.reviews_avg_rating'));
    }

    public function test_review_owner_can_preview_own_pending_review(): void
    {
        $film = $this->makeFilm('Sahip Önizleme Filmi');
        $owner = $this->userWithRole(UserRole::Izleyici);
        $review = $this->makeReview($film, $owner, 'pending', 7);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/reviews/{$review->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $review->id);
    }

    public function test_other_user_cannot_preview_pending_review(): void
    {
        $film = $this->makeFilm('Yabancı Önizleme Filmi');
        $owner = $this->userWithRole(UserRole::Izleyici);
        $other = $this->userWithRole(UserRole::Izleyici);
        $review = $this->makeReview($film, $owner, 'pending', 7);

        $this->actingAs($other, 'sanctum')
            ->getJson("/api/reviews/{$review->id}")
            ->assertNotFound();
    }

    public function test_public_profile_only_shows_approved_reviews(): void
    {
        $film = $this->makeFilm('Profil Moderasyon Filmi');
        $member = $this->userWithRole(UserRole::Izleyici);

        $this->makeReview($film, $member, 'approved', 9, 'Profilde görünen onaylı yorum.');
        $this->makeReview($film, $member, 'pending', 2, 'Profilde görünmeyen bekleyen yorum.');

        $this->get(route('users.show', $member->id))
            ->assertOk()
            ->assertSee('Profilde görünen onaylı yorum.')
            ->assertDontSee('Profilde görünmeyen bekleyen yorum.');
    }

    public function test_producer_cannot_see_another_users_pending_film_in_dashboard(): void
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $otherProducer = $this->userWithRole(UserRole::Yapimci);

        $this->makeFilm('Başka Yapımcının Gizli Filmi', 'pending', $owner->id);

        $this->actingAs($otherProducer)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Başka Yapımcının Gizli Filmi');
    }

    public function test_producer_can_see_own_pending_film_in_dashboard(): void
    {
        $owner = $this->userWithRole(UserRole::Yapimci);

        $this->makeFilm('Kendi Bekleyen Filmim', 'pending', $owner->id);

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Kendi Bekleyen Filmim');
    }

    public function test_webadmin_sees_all_films_in_dashboard(): void
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $webAdmin = $this->userWithRole(UserRole::WebAdmin, true);

        $this->makeFilm('Onaycının Gördüğü Bekleyen Film', 'pending', $owner->id);

        $this->actingAs($webAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Onaycının Gördüğü Bekleyen Film');
    }

    public function test_viewer_dashboard_only_lists_approved_films(): void
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $viewer = $this->userWithRole(UserRole::Izleyici);

        $this->makeFilm('İzleyiciye Gizli Bekleyen Film', 'pending', $owner->id);
        $this->makeFilm('İzleyiciye Görünen Onaylı Film', 'approved');

        $this->actingAs($viewer)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('İzleyiciye Görünen Onaylı Film')
            ->assertDontSee('İzleyiciye Gizli Bekleyen Film');
    }
}
