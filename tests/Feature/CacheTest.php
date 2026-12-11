<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\User;
use App\Services\FilmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function homeQueryCount(): int
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/')->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_home_second_load_uses_cache(): void // T30
    {
        Film::create([
            'title' => 'Cache Filmi',
            'slug' => 'cache-filmi',
            'year' => 2020,
            'status' => 'approved',
            'is_film_of_the_day' => true,
        ]);

        $first = $this->homeQueryCount();
        $this->assertNotNull(Cache::get('home:fotd'));

        $second = $this->homeQueryCount();
        $this->assertLessThan($first, $second, "İkinci yükleme daha az sorgu yapmalıydı (ilk: {$first}, ikinci: {$second})");
    }

    public function test_tmdb_details_cached_second_call_no_http(): void // T31
    {
        Http::fake(fn () => Http::response(['id' => 42, 'title' => 'Cache Film']));

        $service = app(FilmService::class);
        $first = $service->getMovieDetails(42);
        $second = $service->getMovieDetails(42);

        $this->assertSame($first, $second);
        Http::assertSentCount(1);
    }

    public function test_film_of_the_day_change_invalidates_cache(): void // T32
    {
        $approver = User::factory()->create(['role' => UserRole::WebAdmin]);
        $old = Film::create([
            'title' => 'Eski Günün Filmi',
            'slug' => 'eski-gunun-filmi',
            'year' => 2020,
            'status' => 'approved',
            'is_film_of_the_day' => true,
        ]);
        $new = Film::create([
            'title' => 'Yeni Günün Filmi',
            'slug' => 'yeni-gunun-filmi',
            'year' => 2021,
            'status' => 'approved',
        ]);

        $this->get('/')->assertOk();
        $this->assertNotNull(Cache::get('home:fotd'));

        $this->actingAs($approver)->post(route('dashboard.film-of-the-day'), [
            'film_id' => $new->id,
            'curator_pitch' => 'Yeni vitrin',
        ]);

        $this->assertNull(Cache::get('home:fotd'));

        $this->get('/')->assertOk()->assertSee('Yeni Günün Filmi');
    }

    public function test_home_renders_when_cache_empty(): void // T33
    {
        Cache::flush();

        $this->get('/')->assertOk()->assertSee('Cinema Culture');
    }
}
