<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\FilmAward;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class P1BAwardsTest extends TestCase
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

    private function makeFilm(string $title, int $year = 2020): Film
    {
        return Film::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => $year,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
        ]);
    }

    private function addAward(Film $film, string $festival = 'Cannes Film Festivali', string $result = 'winner', int $year = 2024, ?Person $person = null): FilmAward
    {
        return FilmAward::create([
            'film_id' => $film->id,
            'person_id' => $person?->id,
            'festival_name' => $festival,
            'award_name' => 'En İyi Film',
            'year' => $year,
            'result' => $result,
        ]);
    }

    public function test_awarded_filter_returns_only_awarded_films(): void // T26
    {
        $awarded = $this->makeFilm('Ödüllü Film');
        $this->makeFilm('Ödülsüz Film');
        $this->addAward($awarded);

        $this->getJson('/api/films?awarded=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', 'Ödüllü Film')
            ->assertJsonPath('data.data.0.awards_count', 1)
            ->assertJsonPath('data.data.0.latest_award.festival_name', 'Cannes Film Festivali');
    }

    public function test_festival_and_result_filters(): void // T27
    {
        $cannes = $this->makeFilm('Cannes Filmi');
        $oscar = $this->makeFilm('Oscar Filmi');
        $this->addAward($cannes, 'Cannes Film Festivali', 'winner');
        $this->addAward($oscar, 'Akademi Ödülleri (Oscar)', 'nominee');

        $this->getJson('/api/films?'.urlencode('festival').'='.urlencode('Cannes Film Festivali'))
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', 'Cannes Filmi');

        $this->getJson('/api/films?award_result=nominee')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', 'Oscar Filmi');
    }

    public function test_awards_desc_sort(): void
    {
        $one = $this->makeFilm('Tek Ödüllü');
        $two = $this->makeFilm('Çift Ödüllü');
        $this->addAward($one);
        $this->addAward($two);
        $this->addAward($two, 'Akademi Ödülleri (Oscar)', 'winner', 2023);

        $this->getJson('/api/films?sort=awards_desc')
            ->assertOk()
            ->assertJsonPath('data.data.0.title', 'Çift Ödüllü')
            ->assertJsonPath('data.data.0.awards_count', 2);
    }

    public function test_home_shows_award_badge_section_and_no_badge_for_unawarded(): void // T28, T29
    {
        $awarded = $this->makeFilm('Vitrin Ödüllü Film');
        $this->makeFilm('Vitrin Ödülsüz Film');
        $this->addAward($awarded);
        $this->addAward($awarded, 'Akademi Ödülleri (Oscar)', 'winner', 2023);

        $this->get('/')
            ->assertOk()
            ->assertSee('Vitrin Ödüllü Film')
            ->assertSee('🏆 2')
            ->assertSee('Ödüllü &amp; Festival Filmleri', false)
            ->assertDontSee('Vitrin Ödülsüz Film');
    }

    public function test_awarded_films_api_does_not_n_plus_one(): void // T30
    {
        for ($i = 0; $i < 6; $i++) {
            $film = $this->makeFilm('Sorgu Filmi '.$i);
            $this->addAward($film);
        }

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $this->getJson('/api/films?awarded=1&per_page=6')
            ->assertOk()
            ->assertJsonCount(6, 'data.data');

        $this->assertLessThan(10, $queryCount, "Çok fazla sorgu çalıştı: {$queryCount}");
    }

    public function test_festivals_index_lists_festivals(): void // T31
    {
        $film = $this->makeFilm('Arşiv Filmi');
        $this->addAward($film, 'Cannes Film Festivali');
        $this->addAward($film, 'Akademi Ödülleri (Oscar)', 'winner', 2023);

        $this->get(route('festivals.index'))
            ->assertOk()
            ->assertSee('Cannes Film Festivali')
            ->assertSee('Akademi Ödülleri (Oscar)')
            ->assertSee('Festival Arşivi');
    }

    public function test_festival_detail_shows_films_grouped_by_year(): void // T32, T34
    {
        $film2024 = $this->makeFilm('Arşiv 2024 Filmi', 2024);
        $film2020 = $this->makeFilm('Arşiv 2020 Filmi', 2020);
        $this->addAward($film2024, 'Cannes Film Festivali', 'winner', 2024);
        $this->addAward($film2020, 'Cannes Film Festivali', 'nominee', 2020);

        $this->get(route('festivals.show', urlencode('Cannes Film Festivali')))
            ->assertOk()
            ->assertSee('Arşiv 2024 Filmi')
            ->assertSee('Arşiv 2020 Filmi')
            ->assertSee('Kazanan')
            ->assertSee('Aday');
    }

    public function test_unknown_festival_returns_404(): void // T33
    {
        $this->get(route('festivals.show', urlencode('Olmayan Festival')))
            ->assertNotFound();
    }

    public function test_festival_detail_person_link(): void // T35
    {
        $person = Person::create(['name' => 'Ödüllü Oyuncu', 'slug' => 'odullu-oyuncu']);
        $film = $this->makeFilm('Kişili Film');
        $this->addAward($film, 'Cannes Film Festivali', 'winner', 2024, $person);

        $this->get(route('festivals.show', urlencode('Cannes Film Festivali')))
            ->assertOk()
            ->assertSee(route('people.show', 'odullu-oyuncu'), false)
            ->assertSee('Ödüllü Oyuncu');
    }

    public function test_approver_can_add_award(): void // T36
    {
        $approver = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->makeFilm('Ödül Eklenecek Film');

        $this->actingAs($approver)->post(route('dashboard.films.awards.store', $film), [
            'festival_name' => 'Venedik Film Festivali',
            'award_name' => 'Altın Aslan',
            'year' => 2024,
            'result' => 'winner',
        ])->assertRedirect(route('dashboard.films.edit', $film));

        $this->assertDatabaseHas('film_awards', [
            'film_id' => $film->id,
            'festival_name' => 'Venedik Film Festivali',
            'award_name' => 'Altın Aslan',
            'result' => 'winner',
        ]);

        $this->get(route('films.show', $film->slug))
            ->assertOk()
            ->assertSee('Altın Aslan');
    }

    public function test_non_approver_cannot_add_award(): void // T37
    {
        $stranger = $this->userWithRole(UserRole::Izleyici);
        $film = $this->makeFilm('Korunan Film');

        $this->actingAs($stranger)->post(route('dashboard.films.awards.store', $film), [
            'festival_name' => 'Venedik Film Festivali',
            'award_name' => 'Altın Aslan',
            'year' => 2024,
            'result' => 'winner',
        ])->assertForbidden();

        $this->assertSame(0, FilmAward::where('film_id', $film->id)->count());
    }

    public function test_duplicate_award_is_not_created_twice(): void // T38
    {
        $approver = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->makeFilm('Tekrarlı Film');

        $payload = [
            'festival_name' => 'Berlinale',
            'award_name' => 'Altın Ayı',
            'year' => 2023,
            'result' => 'winner',
        ];

        $this->actingAs($approver)->postJson(route('dashboard.films.awards.store', $film), $payload)
            ->assertCreated();
        $this->actingAs($approver)->postJson(route('dashboard.films.awards.store', $film), $payload)
            ->assertCreated();

        $this->assertSame(1, FilmAward::where('film_id', $film->id)->count());
    }

    public function test_award_can_be_updated_and_deleted(): void // T39
    {
        $approver = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->makeFilm('Güncellenecek Film');
        $award = $this->addAward($film);

        $this->actingAs($approver)->putJson(route('dashboard.awards.update', $award), [
            'award_name' => 'Büyük Jüri Ödülü',
            'result' => 'nominee',
        ])->assertOk()->assertJsonPath('data.award_name', 'Büyük Jüri Ödülü');

        $this->assertSame($film->id, $award->refresh()->film_id);

        $this->actingAs($approver)->deleteJson(route('dashboard.awards.destroy', $award))
            ->assertOk();

        $this->assertDatabaseMissing('film_awards', ['id' => $award->id]);
    }

    public function test_invalid_award_result_is_rejected(): void // T40
    {
        $approver = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->makeFilm('Geçersiz Ödüllü Film');

        $this->actingAs($approver)->postJson(route('dashboard.films.awards.store', $film), [
            'festival_name' => 'Berlinale',
            'award_name' => 'Altın Ayı',
            'year' => 1800,
            'result' => 'şampiyon',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['result', 'year']);
    }
}
