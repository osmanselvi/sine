<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Collection;
use App\Models\Film;
use App\Models\Interview;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P1BSearchTest extends TestCase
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

    private function makeFilm(array $overrides = []): Film
    {
        $title = $overrides['title'] ?? 'Arama Filmi '.uniqid();

        return Film::create(array_merge([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2022,
            'director' => 'Deniz Yönetmen',
            'cast' => 'Elif Oyuncu (Ana Karakter)',
            'genre' => 'Drama',
            'country' => 'Türkiye',
            'description' => 'Açıklama',
            'status' => 'approved',
        ], $overrides));
    }

    public function test_search_finds_film_by_title(): void // T13
    {
        $this->makeFilm(['title' => 'Eşsiz Başiklik']);

        $this->getJson('/api/search?q=Başiklik')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('groups.films.total', 1)
            ->assertJsonPath('groups.films.items.0.title', 'Eşsiz Başiklik');
    }

    public function test_search_finds_film_by_director_and_actor(): void // T14
    {
        $this->makeFilm();

        $this->getJson('/api/search?q=Deniz')
            ->assertOk()->assertJsonPath('groups.films.total', 1);

        $this->getJson('/api/search?q=Elif')
            ->assertOk()->assertJsonPath('groups.films.total', 1);
    }

    public function test_search_finds_person_by_name_and_bio(): void // T15
    {
        Person::create([
            'name' => 'Zeynep Sinemacı',
            'slug' => 'zeynep-sinemaci',
            'bio' => 'Belgesel alanındaki çalışmalarıyla tanınan yönetmen.',
            'country' => 'Türkiye',
        ]);

        $this->getJson('/api/search?q=Zeynep')
            ->assertOk()->assertJsonPath('groups.people.total', 1)
            ->assertJsonPath('groups.people.items.0.url', route('people.show', 'zeynep-sinemaci'));

        $this->getJson('/api/search?q=Belgesel')
            ->assertOk()->assertJsonPath('groups.people.total', 1);
    }

    public function test_search_finds_article_by_title_and_content(): void // T16
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        Article::create([
            'user_id' => $author->id,
            'title' => 'Kış Sinemasında Sessizlik',
            'slug' => 'kis-sinemasinda-sessizlik',
            'category' => 'Deneme',
            'content' => 'Kar altında bir kasaba ve içsel yolculuk üzerine özel bir terim: buzullanma.',
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->getJson('/api/search?q=Sessizlik')
            ->assertOk()->assertJsonPath('groups.articles.total', 1);

        $this->getJson('/api/search?q=buzullanma')
            ->assertOk()->assertJsonPath('groups.articles.total', 1);
    }

    public function test_search_finds_interview(): void // T17
    {
        $author = $this->userWithRole(UserRole::Yonetmen);
        $film = $this->makeFilm();
        Interview::create([
            'film_id' => $film->id,
            'user_id' => $author->id,
            'title' => 'Işık Üzerine Söyleşi',
            'slug' => 'isik-uzerine-soylesi',
            'interviewee_name' => 'Mert Görüntücü',
            'interviewee_role' => 'yonetmen',
            'content' => "Soru: Işık?\n\nCevap: Doğal ışık.",
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->getJson('/api/search?q=Söyleşi')
            ->assertOk()->assertJsonPath('groups.interviews.total', 1);

        $this->getJson('/api/search?q=Mert')
            ->assertOk()->assertJsonPath('groups.interviews.total', 1);
    }

    public function test_search_finds_collection(): void
    {
        $owner = $this->userWithRole(UserRole::Izleyici);
        $film = $this->makeFilm();
        $collection = Collection::create([
            'user_id' => $owner->id,
            'title' => 'Geceyarısı Seçkisi',
            'slug' => 'geceyarisi-seckisi',
            'description' => 'Noir ruhu taşıyan filmler',
        ]);
        $collection->films()->attach($film->id);

        $this->getJson('/api/search?q=Geceyarısı')
            ->assertOk()->assertJsonPath('groups.collections.total', 1);
    }

    public function test_pending_content_is_not_in_search_results(): void // T18
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        Article::create([
            'user_id' => $author->id,
            'title' => 'Gizli Taslak Yazı',
            'slug' => 'gizli-taslak-yazi',
            'category' => 'Deneme',
            'content' => 'Henüz onaylanmadı.',
            'status' => 'pending',
        ]);
        $this->makeFilm(['title' => 'Gizli Film', 'status' => 'pending']);

        $this->getJson('/api/search?q=Gizli')
            ->assertOk()
            ->assertJsonPath('groups.articles.total', 0)
            ->assertJsonPath('groups.films.total', 0);
    }

    public function test_like_wildcards_are_escaped(): void // T19
    {
        $this->makeFilm(['title' => 'Normal Film']);
        $this->makeFilm(['title' => 'İkinci Film']);

        $this->getJson('/api/search?q=%25a%25')
            ->assertOk()
            ->assertJsonPath('groups.films.total', 0);

        $this->getJson('/api/search?q=__')
            ->assertOk()
            ->assertJsonPath('groups.films.total', 0);
    }

    public function test_type_filter_returns_only_that_group(): void // T20
    {
        $this->makeFilm(['title' => 'Filtre Test Filmi']);
        $author = $this->userWithRole(UserRole::Izleyici);
        Article::create([
            'user_id' => $author->id,
            'title' => 'Filtre Test Filmi Üzerine',
            'slug' => 'filtre-test-filmi-uzerine',
            'category' => 'Deneme',
            'content' => 'İçerik',
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->getJson('/api/search?q=Filtre&type=film')
            ->assertOk()
            ->assertJsonPath('groups.films.total', 1)
            ->assertJsonPath('groups.articles.total', 0)
            ->assertJsonPath('groups.people.total', 0);
    }

    public function test_search_page_renders_results(): void // T21
    {
        $this->makeFilm(['title' => 'Sayfa Arama Filmi']);

        $this->get('/search?q=Sayfa+Arama')
            ->assertOk()
            ->assertSee('Sayfa Arama Filmi')
            ->assertSee('Filmler');
    }

    public function test_global_search_partial_is_rendered_in_layout(): void // T22
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sitede ara')
            ->assertSee('data-global-search', false);
    }

    public function test_search_page_shows_empty_state(): void // T23
    {
        $this->get('/search?q=zzqqxx')
            ->assertOk()
            ->assertSee('Sonuç bulunamadı');
    }

    public function test_search_type_tab_shows_only_that_type(): void // T24
    {
        $this->makeFilm(['title' => 'Sekme Filmi']);
        $author = $this->userWithRole(UserRole::Izleyici);
        Article::create([
            'user_id' => $author->id,
            'title' => 'Sekme Filmi Analizi',
            'slug' => 'sekme-filmi-analizi',
            'category' => 'Deneme',
            'content' => 'İçerik',
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->get('/search?q=Sekme&type=article')
            ->assertOk()
            ->assertSee('Sekme Filmi Analizi')
            ->assertDontSee('>Sekme Filmi<');
    }

    public function test_home_decade_and_film_filters_still_work(): void // T25 (regresyon)
    {
        $this->makeFilm(['title' => 'Yeni Film', 'year' => 2024]);
        $this->makeFilm(['title' => 'Eski Film', 'year' => 1995]);

        $this->getJson('/api/films?decade=2020')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', 'Yeni Film');

        $this->get('/')
            ->assertOk()
            ->assertSee("2020'ler")
            ->assertSee('Ödüllü');
    }

    public function test_short_query_returns_empty_groups_without_error(): void
    {
        $this->makeFilm();

        $this->getJson('/api/search?q=a')
            ->assertOk()
            ->assertJsonPath('groups.films.total', 0);

        $this->getJson('/api/search')
            ->assertOk()
            ->assertJsonPath('groups.films.total', 0);

        $this->get('/search')
            ->assertOk()
            ->assertSee('Aramak için bir şey yazın');
    }
}
