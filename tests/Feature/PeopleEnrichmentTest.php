<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PeopleEnrichmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function makeDirectorWithFilm(string $name, array $personAttributes = []): Person
    {
        $person = Person::create(array_merge([
            'name' => $name,
            'slug' => str($name)->slug().'-'.uniqid(),
        ], $personAttributes));

        $film = Film::create([
            'title' => 'Yönetmen Filmi '.uniqid(),
            'slug' => 'yonetmen-filmi-'.uniqid(),
            'year' => 2020,
            'status' => 'approved',
        ]);

        $film->people()->attach($person->id, ['department' => 'directing']);

        return $person;
    }

    public function test_enrich_people_dry_run_does_not_change_db(): void // T04
    {
        Http::fake(fn () => Http::response([], 500));
        $person = $this->makeDirectorWithFilm('Céline Sciamma');

        $this->assertSame(0, Artisan::call('cinema:enrich-people', ['--dry-run' => true]));

        $this->assertNull($person->refresh()->bio);
    }

    public function test_enrich_people_fills_bio_photo_birth_country(): void // T05
    {
        Http::fake(fn () => Http::response([], 500));
        $person = $this->makeDirectorWithFilm('Céline Sciamma');

        $this->assertSame(0, Artisan::call('cinema:enrich-people'));

        $person->refresh();
        $this->assertNotEmpty($person->bio);
        $this->assertSame('1980-11-12', $person->birth_date?->format('Y-m-d'));
        $this->assertSame('Fransa', $person->country);
        $this->assertNotEmpty($person->photo_url);
    }

    public function test_enrich_people_preserves_existing_bio_without_force(): void // T06
    {
        Http::fake(fn () => Http::response([], 500));
        $person = $this->makeDirectorWithFilm('Céline Sciamma', ['bio' => 'Özel mevcut biyografi.']);

        $this->assertSame(0, Artisan::call('cinema:enrich-people'));
        $this->assertSame('Özel mevcut biyografi.', $person->refresh()->bio);

        Cache::flush();
        $this->assertSame(0, Artisan::call('cinema:enrich-people', ['--force' => true]));
        $this->assertStringContainsString('Fransız senarist', $person->refresh()->bio);
    }

    public function test_invalid_birth_date_is_ignored(): void // T07
    {
        config(['services.tmdb_api_key' => 'test-key']);
        Cache::flush();
        Http::fake(fn () => Http::response([
            'biography' => 'TMDB biyografisi.',
            'profile_path' => '/abc.jpg',
            'birthday' => 'tarih-degil',
            'place_of_birth' => 'Paris, Fransa',
        ]));

        $person = $this->makeDirectorWithFilm('Bilinmeyen Yönetmen', ['tmdb_id' => 12345]);

        $this->assertSame(0, Artisan::call('cinema:enrich-people'));

        $person->refresh();
        $this->assertSame('TMDB biyografisi.', $person->bio);
        $this->assertNull($person->birth_date);
        $this->assertSame('Fransa', $person->country);
    }

    public function test_api_error_does_not_stop_other_people(): void // T08
    {
        Http::fake(fn () => Http::response([], 500));
        $known = $this->makeDirectorWithFilm('Hayao Miyazaki');
        $unknown = $this->makeDirectorWithFilm('Bilinmeyen Yönetmen');

        $this->assertSame(0, Artisan::call('cinema:enrich-people'));

        $this->assertNotEmpty($known->refresh()->bio);
        $this->assertNull($unknown->refresh()->bio);
    }

    // --- Dashboard kişi editörü ---

    private function approver(): User
    {
        return User::factory()->create(['role' => UserRole::WebAdmin]);
    }

    public function test_approver_can_open_and_update_person(): void // T09, T11, T13
    {
        $approver = $this->approver();
        $person = Person::create(['name' => 'Düzenlenecek Kişi', 'slug' => 'duzenlenecek-kisi']);
        $originalSlug = $person->slug;

        $this->actingAs($approver)->get(route('dashboard.people.index'))
            ->assertOk()
            ->assertSee('Düzenlenecek Kişi');

        $this->actingAs($approver)->get(route('dashboard.people.edit', $person))
            ->assertOk()
            ->assertSee('Düzenlenecek Kişi');

        $this->actingAs($approver)->put(route('dashboard.people.update', $person), [
            'name' => 'Düzenlenecek Kişi',
            'bio' => 'Yeni biyografi metni.',
            'photo_url' => 'https://example.com/photo.jpg',
            'birth_date' => '1980-01-15',
            'country' => 'Türkiye',
        ])->assertRedirect(route('dashboard.people.edit', $person));

        $person->refresh();
        $this->assertSame('Yeni biyografi metni.', $person->bio);
        $this->assertSame('https://example.com/photo.jpg', $person->photo_url);
        $this->assertSame($originalSlug, $person->slug);
    }

    public function test_non_approver_cannot_edit_person(): void // T10
    {
        $viewer = User::factory()->create(['role' => UserRole::Izleyici]);
        $person = Person::create(['name' => 'Korunan Kişi', 'slug' => 'korunan-kisi']);

        $this->actingAs($viewer)->get(route('dashboard.people.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('dashboard.people.edit', $person))->assertForbidden();
        $this->actingAs($viewer)->put(route('dashboard.people.update', $person), [
            'bio' => 'Hack',
        ])->assertForbidden();
    }

    public function test_invalid_photo_url_is_rejected(): void // T12
    {
        $approver = $this->approver();
        $person = Person::create(['name' => 'Foto Kişi', 'slug' => 'foto-kisi']);

        $this->actingAs($approver)->putJson(route('dashboard.people.update', $person), [
            'photo_url' => 'javascript:alert(1)',
            'birth_date' => '2999-01-01',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['photo_url', 'birth_date']);
    }
}
