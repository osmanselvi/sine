<?php

namespace Tests\Feature;

use App\Models\Film;
use App\Models\FilmAward;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AwardArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function seedAwardFilms(): void
    {
        $slugs = collect(json_decode((string) file_get_contents(database_path('seeders/data/film-awards.json')), true)['awards'])
            ->pluck('film_slug')->unique();

        foreach ($slugs as $slug) {
            Film::create([
                'title' => 'Ödül Filmi '.$slug,
                'slug' => $slug,
                'year' => 2010,
                'status' => 'approved',
            ]);
        }
    }

    public function test_award_seeder_creates_at_least_30_records(): void // T19
    {
        $this->seedAwardFilms();

        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);

        $this->assertGreaterThanOrEqual(30, FilmAward::count());
    }

    public function test_award_seeder_is_idempotent(): void // T20
    {
        $this->seedAwardFilms();

        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);
        $first = FilmAward::count();

        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);

        $this->assertGreaterThan(0, $first);
        $this->assertSame($first, FilmAward::count());
    }

    public function test_at_least_five_festivals_exist(): void // T21
    {
        $this->seedAwardFilms();
        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);

        $festivals = FilmAward::distinct()->pluck('festival_name');
        $this->assertGreaterThanOrEqual(5, $festivals->count());
        $this->assertTrue($festivals->contains('Cannes Film Festivali'));
        $this->assertTrue($festivals->contains('Akademi Ödülleri (Oscar)'));
        $this->assertTrue($festivals->contains('Berlinale'));
    }

    public function test_nominee_and_official_selection_records_exist(): void // T22
    {
        $this->seedAwardFilms();
        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);

        $nonWinners = FilmAward::whereIn('result', ['nominee', 'official_selection'])->count();
        $this->assertGreaterThanOrEqual(10, $nonWinners);
    }

    public function test_festival_archive_shows_new_festivals(): void // T23
    {
        $this->seedAwardFilms();
        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);

        $this->get(route('festivals.index'))
            ->assertOk()
            ->assertSee('Berlinale')
            ->assertSee('Toronto Uluslararası Film Festivali');
    }

    public function test_person_page_shows_award(): void // T24
    {
        $this->seedAwardFilms();
        Artisan::call('db:seed', ['--class' => 'FilmAwardSeeder']);

        $person = Person::where('name', 'Heath Ledger')->first();
        $this->assertNotNull($person);

        $this->get(route('people.show', $person->slug))
            ->assertOk()
            ->assertSee('Akademi Ödülleri (Oscar)')
            ->assertSee('En İyi Yardımcı Erkek Oyuncu');
    }
}
