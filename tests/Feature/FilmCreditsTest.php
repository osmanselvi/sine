<?php

namespace Tests\Feature;

use App\Models\Film;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FilmCreditsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::fake(fn () => Http::response([], 500));
    }

    private function makeFilm(string $slug, array $attributes = []): Film
    {
        return Film::create(array_merge([
            'title' => 'Kredi Filmi '.uniqid(),
            'slug' => $slug,
            'year' => 2016,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
        ], $attributes));
    }

    public function test_enrich_credits_fills_writer_dop_composer(): void // T14
    {
        $film = $this->makeFilm('arrival');

        $this->assertSame(0, Artisan::call('cinema:enrich-credits'));

        $film->refresh();
        $this->assertSame('Eric Heisserer', $film->writer);
        $this->assertSame('Bradford Young', $film->cinematographer);
        $this->assertSame('Jóhann Jóhannsson', $film->composer);

        $this->assertTrue($film->writers()->where('name', 'Eric Heisserer')->exists());
        $this->assertTrue($film->cinematographers()->where('name', 'Bradford Young')->exists());
        $this->assertTrue($film->composers()->where('name', 'Jóhann Jóhannsson')->exists());
    }

    public function test_character_name_stored_on_existing_pivot(): void // T15
    {
        $film = $this->makeFilm('inception');
        $ken = Person::create(['name' => 'Ken Vatanabe', 'slug' => 'ken-vatanabe']);
        $film->people()->attach($ken->id, ['department' => 'acting', 'billing_order' => 3]);

        $peopleBefore = Person::count();
        $pivotsBefore = $film->people()->count();

        $this->assertSame(0, Artisan::call('cinema:enrich-credits'));

        $pivot = $film->people()
            ->wherePivot('person_id', $ken->id)
            ->wherePivot('department', 'acting')
            ->first();
        $this->assertSame('Saito', $pivot->pivot->character_name);

        // Yeni kişi/pivot üretilmemeli (yalnızca karakter adı güncellendi)
        $this->assertSame($peopleBefore, Person::count());
        $this->assertSame($pivotsBefore, $film->people()->count());
    }

    public function test_enrich_credits_preserves_existing_values_without_force(): void // T16
    {
        $film = $this->makeFilm('arrival', ['writer' => 'Özel Senarist']);
        $existing = Person::create(['name' => 'Amy Adams', 'slug' => 'amy-adams']);
        $film->people()->attach($existing->id, [
            'department' => 'acting',
            'character_name' => 'Özel Karakter',
        ]);

        $this->assertSame(0, Artisan::call('cinema:enrich-credits'));

        $film->refresh();
        $this->assertSame('Özel Senarist', $film->writer);
        // cinematographer boştu, fallback ile dolmalı
        $this->assertSame('Bradford Young', $film->cinematographer);

        $pivot = $film->people()->wherePivot('person_id', $existing->id)->first();
        $this->assertSame('Özel Karakter', $pivot->pivot->character_name);
    }

    public function test_film_without_tmdb_or_fallback_is_skipped(): void // T17
    {
        $film = $this->makeFilm('bilinmeyen-film-xyz');

        $this->assertSame(0, Artisan::call('cinema:enrich-credits'));

        $this->assertNull($film->refresh()->writer);
    }

    public function test_film_page_shows_crew_and_character(): void // T18
    {
        $film = $this->makeFilm('arrival', [
            'poster_url' => 'https://example.com/poster.jpg',
            'cast' => 'Amy Adams (Dr. Louise Banks)',
        ]);
        $amy = Person::firstOrCreate(['slug' => 'amy-adams'], ['name' => 'Amy Adams']);
        $film->people()->attach($amy->id, ['department' => 'acting', 'billing_order' => 0]);

        $this->assertSame(0, Artisan::call('cinema:enrich-credits'));

        $response = $this->get(route('films.show', $film->slug))->assertOk();
        $response->assertSee('Eric Heisserer')
            ->assertSee('Özgün Müzik')
            ->assertSee('Dr. Louise Banks');
    }
}
