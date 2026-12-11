<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P2RatingTest extends TestCase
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

    private function makeFilm(string $title = 'Puan Filmi'): Film
    {
        return Film::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2020,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
        ]);
    }

    private function makeReview(Film $film, User $user, int $rating, string $status = 'approved'): Review
    {
        return Review::create([
            'user_id' => $user->id,
            'film_id' => $film->id,
            'rating' => $rating,
            'content' => 'Eleştiri '.uniqid(),
            'status' => $status,
        ]);
    }

    public function test_critic_review_counted_only_in_critic_average(): void // T27
    {
        $film = $this->makeFilm();
        $critic = $this->userWithRole(UserRole::Yonetmen);
        $audience = $this->userWithRole(UserRole::Izleyici);
        $this->makeReview($film, $critic, 10);
        $this->makeReview($film, $audience, 4);

        $criticRating = $film->fresh()->criticRating();
        $audienceRating = $film->fresh()->audienceRating();

        $this->assertSame(10.0, $criticRating['average']);
        $this->assertSame(1, $criticRating['count']);
        $this->assertSame(4.0, $audienceRating['average']);
        $this->assertSame(1, $audienceRating['count']);
    }

    public function test_audience_review_counted_only_in_audience_average(): void // T28
    {
        $film = $this->makeFilm();
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 6);
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 8);

        $rating = $film->fresh()->audienceRating();
        $critic = $film->fresh()->criticRating();

        $this->assertSame(7.0, $rating['average']);
        $this->assertSame(2, $rating['count']);
        $this->assertNull($critic['average']);
        $this->assertSame(0, $critic['count']);
    }

    public function test_pending_review_excluded_from_both_averages(): void // T29
    {
        $film = $this->makeFilm();
        $this->makeReview($film, $this->userWithRole(UserRole::WebAdmin), 10, 'pending');
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 2, 'pending');

        $this->assertNull($film->fresh()->criticRating()['average']);
        $this->assertNull($film->fresh()->audienceRating()['average']);
    }

    public function test_no_votes_returns_null(): void // T30
    {
        $film = $this->makeFilm();

        $this->assertNull($film->criticRating()['average']);
        $this->assertNull($film->audienceRating()['average']);
        $this->assertNull($film->criticWeightedRating());
        $this->assertNull($film->audienceWeightedRating());
        $this->assertNull($film->weightedRating());
    }

    public function test_film_page_shows_critic_and_audience_cards(): void // T31
    {
        $film = $this->makeFilm();
        $film->poster_url = 'https://example.com/poster.jpg';
        $film->saveQuietly();
        $this->makeReview($film, $this->userWithRole(UserRole::Yonetmen), 9);
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 5);

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertSee('Küratör / Sinefil Puanı')
            ->assertSee('Genel İzleyici Puanı');
    }

    public function test_weighted_rating_updated_on_review_create(): void // T32
    {
        $film = $this->makeFilm();
        $user = $this->userWithRole(UserRole::Izleyici);

        $this->assertNull($film->weighted_rating);

        $this->makeReview($film, $user, 10);

        $film->refresh();
        $this->assertNotNull($film->weighted_rating);
        // (1/(1+3))*10 + (3/(1+3))*8.4 = 2.5 + 6.3 = 8.8
        $this->assertEqualsWithDelta(8.8, (float) $film->weighted_rating, 0.01);
    }

    public function test_weighted_rating_updated_on_review_delete(): void // T33
    {
        $film = $this->makeFilm();
        $review = $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 9);
        $this->assertNotNull($film->fresh()->weighted_rating);

        $review->delete();

        $this->assertNull($film->fresh()->weighted_rating);
    }

    public function test_weighted_rating_excludes_rejected_review(): void // T34
    {
        $film = $this->makeFilm();
        $user = $this->userWithRole(UserRole::Izleyici);
        $this->makeReview($film, $user, 10);
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 4);

        $before = (float) $film->fresh()->weighted_rating;

        $review = $film->reviews()->where('rating', 10)->first();
        $review->update(['status' => 'rejected']);

        $after = (float) $film->fresh()->weighted_rating;
        $this->assertLessThan($before, $after);

        $this->actingAs($user)->post(route('dashboard.moderate'), [
            'type' => 'review',
            'id' => $review->id,
            'action' => 'approve',
            'note' => 'Onaylandı',
        ]);
        // (moderasyon webadmin gerektirir; yetkisiz çağrı puanı değiştirmemeli)
        $this->assertEqualsWithDelta($after, (float) $film->fresh()->weighted_rating, 0.01);
    }

    public function test_rating_desc_sorts_by_weighted_rating(): void // T35
    {
        $singlePerfect = $this->makeFilm('Tek Mükemmel Oy');
        $this->makeReview($singlePerfect, $this->userWithRole(UserRole::Izleyici), 10);

        $loved = $this->makeFilm('Çok Sevilen Film');
        for ($i = 0; $i < 6; $i++) {
            $this->makeReview($loved, $this->userWithRole(UserRole::Izleyici), 9);
        }
        // loved ham ort: 9, weighted: (6/9)*9 + (3/9)*8.4 = 6 + 2.8 = 8.8
        // singlePerfect ham ort: 10, weighted: 2.5 + 6.3 = 8.8 -> eşitlikte reviews_count devreye girer, loved önde

        $response = $this->getJson('/api/films?sort=rating_desc')->assertOk();
        $titles = collect($response->json('data.data'))->pluck('title')->all();
        $this->assertSame('Çok Sevilen Film', $titles[0]);
    }

    public function test_recalculate_command_fills_all_films(): void // T36
    {
        $withReview = $this->makeFilm('Puanlı Film');
        $this->makeReview($withReview, $this->userWithRole(UserRole::Izleyici), 8);

        // Observer zaten doldurur; sütunu elle boşaltıp komutu doğrula
        $withReview->forceFill(['weighted_rating' => null])->saveQuietly();
        $this->assertNull($withReview->fresh()->weighted_rating);

        $this->assertSame(0, Artisan::call('cinema:recalculate-ratings'));

        $this->assertNotNull($withReview->fresh()->weighted_rating);
    }

    public function test_histogram_half_star_buckets_on_film_page(): void // T37, T38, T39
    {
        $film = $this->makeFilm();
        $film->poster_url = 'https://example.com/poster.jpg';
        $film->saveQuietly();
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 1);
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 9);
        $this->makeReview($film, $this->userWithRole(UserRole::Izleyici), 9);

        $response = $this->get(route('films.show', $film->slug))->assertOk();
        $response->assertSee('0,5 ★')
            ->assertSee('4,5 yıldız: 2 oy')
            ->assertSee('0,5 yıldız: 1 oy')
            ->assertSee('Toplam 3 oy');
    }

    public function test_histogram_absent_for_film_without_reviews(): void // T40
    {
        $film = $this->makeFilm();
        $film->poster_url = 'https://example.com/poster.jpg';
        $film->saveQuietly();

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertDontSee('Puan Dağılımı');
    }

    public function test_is_critic_handles_all_roles_and_null(): void
    {
        $this->assertTrue($this->userWithRole(UserRole::Admin)->isCritic());
        $this->assertTrue($this->userWithRole(UserRole::WebAdmin)->isCritic());
        $this->assertTrue($this->userWithRole(UserRole::Yonetmen)->isCritic());
        $this->assertTrue($this->userWithRole(UserRole::Yapimci)->isCritic());
        $this->assertFalse($this->userWithRole(UserRole::Izleyici)->isCritic());

        $noRole = new User(['name' => 'Rolüz']);
        $noRole->role = null;
        $this->assertFalse($noRole->isCritic());
    }
}
