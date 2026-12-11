<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class P2MediaTest extends TestCase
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

    private function makeFilm(User $owner, array $overrides = []): Film
    {
        $title = $overrides['title'] ?? 'Medya Filmi '.uniqid();

        return Film::create(array_merge([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2021,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
            'created_by' => $owner->id,
        ], $overrides));
    }

    public function test_still_created_and_visible_in_order(): void // T01, T02
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner);

        $film->stills()->create(['image_url' => 'https://example.com/b.jpg', 'caption' => 'İkinci', 'sort_order' => 2]);
        $film->stills()->create(['image_url' => 'https://example.com/a.jpg', 'caption' => 'Birinci', 'sort_order' => 1]);

        $urls = $film->fresh()->stills->pluck('image_url')->all();
        $this->assertSame(['https://example.com/a.jpg', 'https://example.com/b.jpg'], $urls);
    }

    public function test_stills_deleted_when_film_deleted(): void // T03
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner);
        $film->stills()->create(['image_url' => 'https://example.com/a.jpg']);

        $film->delete();

        $this->assertDatabaseMissing('film_stills', ['film_id' => $film->id]);
    }

    public function test_backfill_dry_run_does_not_change_db(): void // T04
    {
        $fallback = json_decode((string) file_get_contents(database_path('seeders/data/film-media.json')), true);
        $slug = array_key_first($fallback);
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, ['slug' => $slug, 'backdrop_url' => null]);

        $this->assertSame(0, Artisan::call('cinema:backfill-media', ['--dry-run' => true]));

        $this->assertNull($film->refresh()->backdrop_url);
        $this->assertSame(0, $film->stills()->count());
    }

    public function test_backfill_fills_backdrop_and_stills_and_is_idempotent(): void // T05, T06
    {
        $fallback = json_decode((string) file_get_contents(database_path('seeders/data/film-media.json')), true);
        $slug = array_key_first($fallback);
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, ['slug' => $slug, 'backdrop_url' => null]);

        $this->assertSame(0, Artisan::call('cinema:backfill-media'));

        $film->refresh();
        $this->assertNotEmpty($film->backdrop_url);
        $this->assertGreaterThanOrEqual(3, $film->stills()->count());
        $firstCount = $film->stills()->count();
        $firstBackdrop = $film->backdrop_url;

        $this->assertSame(0, Artisan::call('cinema:backfill-media'));
        $this->assertSame($firstCount, $film->fresh()->stills()->count());
        $this->assertSame($firstBackdrop, $film->backdrop_url);
    }

    public function test_backfill_skips_invalid_tmdb_response(): void // T07
    {
        Http::fake(fn () => Http::response('hata', 500));
        Cache::flush();

        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, ['slug' => 'tmdb-bozuk-film', 'tmdb_id' => 999999999]);

        $this->assertSame(0, Artisan::call('cinema:backfill-media'));

        $this->assertSame(0, $film->stills()->count());
    }

    public function test_film_page_renders_backdrop_and_stills_gallery(): void // T08, T10
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, [
            'backdrop_url' => 'https://example.com/backdrop.jpg',
            'poster_url' => 'https://example.com/poster.jpg',
        ]);
        $film->stills()->create(['image_url' => 'https://example.com/still-1.jpg', 'caption' => 'İlk kare']);
        $film->stills()->create(['image_url' => 'https://example.com/still-2.jpg', 'caption' => 'İkinci kare']);

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertSee('https://example.com/backdrop.jpg', false)
            ->assertSee('Film Kareleri')
            ->assertSee('İlk kare')
            ->assertSee('İkinci kare');
    }

    public function test_film_page_without_media_hides_backdrop_and_gallery(): void // T09, T11
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, [
            'backdrop_url' => null,
            'poster_url' => 'https://example.com/poster.jpg',
        ]);

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertDontSee('Film Kareleri');
    }

    public function test_still_caption_is_escaped(): void // T12
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, ['poster_url' => 'https://example.com/poster.jpg']);
        $film->stills()->create([
            'image_url' => 'https://example.com/still.jpg',
            'caption' => '<script>alert(1)</script>',
        ]);

        $response = $this->get(route('films.show', $film->slug))->assertOk();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
    }

    public function test_backdrop_url_saved_via_film_update(): void // T13
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner);

        $this->actingAs($owner)->put(route('dashboard.films.update', $film), [
            'title' => $film->title,
            'description' => 'Güncel açıklama.',
            'backdrop_url' => 'https://example.com/yeni-backdrop.jpg',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('https://example.com/yeni-backdrop.jpg', $film->refresh()->backdrop_url);
    }

    public function test_still_add_update_delete_and_sort(): void // T14, T17
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner);

        $this->actingAs($owner)->post(route('dashboard.films.stills.store', $film), [
            'image_url' => 'https://example.com/kare-1.jpg',
            'caption' => 'Kare 1',
        ])->assertRedirect(route('dashboard.films.edit', $film));

        $still = $film->stills()->first();
        $this->assertNotNull($still);
        $this->assertSame(1, $still->sort_order);

        $this->actingAs($owner)->put(route('dashboard.stills.update', $still), [
            'caption' => 'Güncel kare',
            'sort_order' => 7,
        ])->assertRedirect(route('dashboard.films.edit', $film));

        $still->refresh();
        $this->assertSame('Güncel kare', $still->caption);
        $this->assertSame(7, $still->sort_order);

        $this->actingAs($owner)->delete(route('dashboard.stills.destroy', $still))
            ->assertRedirect(route('dashboard.films.edit', $film));

        $this->assertSame(0, $film->stills()->count());
    }

    public function test_unauthorized_user_cannot_manage_stills(): void // T15
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $stranger = $this->userWithRole(UserRole::Izleyici);
        $film = $this->makeFilm($owner);

        $this->actingAs($stranger)->post(route('dashboard.films.stills.store', $film), [
            'image_url' => 'https://example.com/kare.jpg',
        ])->assertForbidden();
    }

    public function test_invalid_still_url_is_rejected(): void // T16
    {
        $approver = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->makeFilm($approver);

        $this->actingAs($approver)->postJson(route('dashboard.films.stills.store', $film), [
            'image_url' => 'javascript:alert(1)',
        ])->assertUnprocessable()->assertJsonValidationErrors('image_url');
    }

    public function test_interview_video_url_saved_and_rendered(): void // T22, T23
    {
        $owner = $this->userWithRole(UserRole::Yonetmen);
        $film = $this->makeFilm($owner);
        $interview = Interview::create([
            'film_id' => $film->id,
            'user_id' => $owner->id,
            'title' => 'Video Röportaj',
            'slug' => 'video-roportaj',
            'interviewee_name' => 'Konuk',
            'interviewee_role' => 'yonetmen',
            'content' => "Soru: Merhaba?\n\nCevap: Merhaba.",
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->actingAs($owner)->put(route('dashboard.interviews.update', $interview), [
            'title' => 'Video Röportaj',
            'interviewee_name' => 'Konuk',
            'interviewee_role' => 'yonetmen',
            'film_id' => $film->id,
            'content' => "Soru: Merhaba?\n\nCevap: Merhaba.",
            'video_url' => 'https://www.youtube.com/watch?v=YoHD9XEInc0',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('https://www.youtube.com/watch?v=YoHD9XEInc0', $interview->refresh()->video_url);

        $this->get(route('interviews.show', $interview->slug))
            ->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/YoHD9XEInc0?rel=0', false)
            ->assertSee('Video Söyleşi');
    }

    public function test_interview_without_video_has_no_player(): void // T24
    {
        $owner = $this->userWithRole(UserRole::Yonetmen);
        $film = $this->makeFilm($owner);
        $interview = Interview::create([
            'film_id' => $film->id,
            'user_id' => $owner->id,
            'title' => 'Vidsuz Röportaj',
            'slug' => 'videosuz-roportaj',
            'interviewee_name' => 'Konuk',
            'interviewee_role' => 'oyuncu',
            'content' => "Soru: Merhaba?\n\nCevap: Merhaba.",
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->get(route('interviews.show', $interview->slug))
            ->assertOk()
            ->assertDontSee('Video Söyleşi');
    }

    public function test_interview_invalid_video_url_shows_link_not_iframe(): void // T25
    {
        $owner = $this->userWithRole(UserRole::Yonetmen);
        $film = $this->makeFilm($owner);
        $interview = Interview::create([
            'film_id' => $film->id,
            'user_id' => $owner->id,
            'title' => 'Desteksiz Video',
            'slug' => 'desteksiz-video',
            'interviewee_name' => 'Konuk',
            'interviewee_role' => 'yapimci',
            'content' => "Soru: Merhaba?\n\nCevap: Merhaba.",
            'video_url' => 'https://example.com/some-video-page',
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $response = $this->get(route('interviews.show', $interview->slug))->assertOk();
        $response->assertSee('Videoyu yeni sekmede aç');
        // Sayfadaki tek iframe global video lightbox'ının boş iframe'i olmalı (röportaj videosu gömülmez)
        $this->assertSame(1, substr_count($response->getContent(), '<iframe'));
        $this->assertStringNotContainsString('src="https://example.com/some-video-page"', $response->getContent());
    }

    public function test_film_trailer_uses_nocookie_embed(): void // T26
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, [
            'trailer_url' => 'https://www.youtube.com/watch?v=YoHD9XEInc0',
            'poster_url' => 'https://example.com/poster.jpg',
        ]);

        $this->assertSame('https://www.youtube-nocookie.com/embed/YoHD9XEInc0?rel=0', $film->embedTrailerUrl());

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertSee('Fragmanı Sinema Modunda İzle')
            ->assertSee('trailerLightboxModal', false);
    }
}
