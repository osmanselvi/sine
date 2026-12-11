<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Film;
use App\Models\Interview;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P2SocialFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function userWithRole(UserRole $role, string $name = 'Kullanıcı'): User
    {
        return User::factory()->create(['role' => $role, 'name' => $name.' '.uniqid()]);
    }

    private function makeFilm(string $title): Film
    {
        return Film::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2022,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
        ]);
    }

    public function test_guest_redirected_from_feed(): void // T41
    {
        $this->get(route('feed'))
            ->assertRedirect(route('home', ['login' => 1]));
    }

    public function test_followed_users_review_appears_in_feed(): void // T42
    {
        $me = $this->userWithRole(UserRole::Izleyici, 'Ben');
        $followed = $this->userWithRole(UserRole::Yonetmen, 'TakipEdilen');
        $me->following()->attach($followed->id);

        $film = $this->makeFilm('Akış Filmi');
        Review::create([
            'user_id' => $followed->id,
            'film_id' => $film->id,
            'rating' => 9,
            'content' => 'Harika bir deneyimdi.',
            'status' => 'approved',
        ]);

        $this->actingAs($me)->get(route('feed'))
            ->assertOk()
            ->assertSee('Akış Filmi')
            ->assertSee('★ 9/10');
    }

    public function test_unfollowed_users_content_not_in_feed(): void // T43
    {
        $me = $this->userWithRole(UserRole::Izleyici, 'Ben');
        $followed = $this->userWithRole(UserRole::Yonetmen, 'Takip');
        $stranger = $this->userWithRole(UserRole::Izleyici, 'Yabancı');
        $me->following()->attach($followed->id);

        $film = $this->makeFilm('Yabancı Filmi');
        Review::create([
            'user_id' => $stranger->id,
            'film_id' => $film->id,
            'rating' => 8,
            'content' => 'Yabancının yorumu.',
            'status' => 'approved',
        ]);

        $this->actingAs($me)->get(route('feed'))
            ->assertOk()
            ->assertDontSee('Yabancı Filmi');
    }

    public function test_pending_article_not_in_feed(): void // T44
    {
        $me = $this->userWithRole(UserRole::Izleyici, 'Ben');
        $author = $this->userWithRole(UserRole::Izleyici, 'Yazar');
        $me->following()->attach($author->id);

        Article::create([
            'user_id' => $author->id,
            'title' => 'Bekleyen Akış Yazısı',
            'slug' => 'bekleyen-akis-yazisi',
            'category' => 'Deneme',
            'content' => 'İçerik',
            'status' => 'pending',
        ]);

        $this->actingAs($me)->get(route('feed'))
            ->assertOk()
            ->assertDontSee('Bekleyen Akış Yazısı');
    }

    public function test_empty_feed_shows_suggestions(): void // T45
    {
        $me = $this->userWithRole(UserRole::Izleyici, 'Ben');
        $suggested = $this->userWithRole(UserRole::Yonetmen, 'ÖnerilenÜye');

        $this->actingAs($me)->get(route('feed'))
            ->assertOk()
            ->assertSee('Henüz kimseyi takip etmiyorsun.')
            ->assertSee($suggested->name);
    }

    public function test_feed_tab_filter_articles_only(): void // T46
    {
        $me = $this->userWithRole(UserRole::Izleyici, 'Ben');
        $author = $this->userWithRole(UserRole::Izleyici, 'Yazar');
        $me->following()->attach($author->id);

        Article::create([
            'user_id' => $author->id,
            'title' => 'Akış Yazısı Başlığı',
            'slug' => 'akis-yazisi-basligi',
            'category' => 'Kuram',
            'content' => 'İçerik',
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $film = $this->makeFilm('Eleştiri Filmi');
        Review::create([
            'user_id' => $author->id,
            'film_id' => $film->id,
            'rating' => 7,
            'content' => 'Eleştiri metni.',
            'status' => 'approved',
        ]);

        $this->actingAs($me)->get(route('feed', ['tab' => 'articles']))
            ->assertOk()
            ->assertSee('Akış Yazısı Başlığı')
            ->assertDontSee('Eleştiri Filmi');
    }

    public function test_feed_shows_followed_interview(): void
    {
        $me = $this->userWithRole(UserRole::Izleyici, 'Ben');
        $author = $this->userWithRole(UserRole::Yonetmen, 'Röportajcı');
        $me->following()->attach($author->id);
        $film = $this->makeFilm('Röportaj Filmi');

        Interview::create([
            'film_id' => $film->id,
            'user_id' => $author->id,
            'title' => 'Özel Akış Röportajı',
            'slug' => 'ozel-akis-roportaji',
            'interviewee_name' => 'Konuk',
            'interviewee_role' => 'oyuncu',
            'content' => "Soru: Nasılsınız?\n\nCevap: İyiyim.",
            'status' => 'approved',
            'published_at' => now(),
        ]);

        $this->actingAs($me)->get(route('feed', ['tab' => 'interviews']))
            ->assertOk()
            ->assertSee('Özel Akış Röportajı');
    }
}
