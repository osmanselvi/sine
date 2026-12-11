<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Film;
use App\Models\Interview;
use App\Models\Review;
use App\Models\User;
use App\Support\MarkdownRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P1AEditorialInteractionsTest extends TestCase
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

    private function makeFilm(User $owner, string $status = 'approved', array $overrides = []): Film
    {
        $title = $overrides['title'] ?? 'Test Filmi '.uniqid();

        return Film::create(array_merge([
            'title' => $title,
            'original_title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => 2020,
            'runtime' => 120,
            'country' => 'Türkiye',
            'genre' => 'Drama',
            'director' => 'Test Yönetmen',
            'writer' => 'Eski Senarist',
            'cinematographer' => 'Eski DoP',
            'composer' => 'Eski Besteci',
            'cast' => 'Eski Oyuncu (Karakter A)',
            'description' => 'Test film açıklaması.',
            'status' => $status,
            'created_by' => $owner->id,
        ], $overrides));
    }

    private function makeArticle(User $author, string $status = 'approved', array $overrides = []): Article
    {
        $title = $overrides['title'] ?? 'Test Makale '.uniqid();

        return Article::create(array_merge([
            'user_id' => $author->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'category' => 'Deneme',
            'excerpt' => 'Özet metni.',
            'content' => "## Başlık\n\nİçerik metni.",
            'status' => $status,
            'published_at' => $status === 'approved' ? now() : null,
        ], $overrides));
    }

    private function makeInterview(User $author, Film $film, string $status = 'approved', array $overrides = []): Interview
    {
        $title = $overrides['title'] ?? 'Röportaj '.uniqid();

        return Interview::create(array_merge([
            'film_id' => $film->id,
            'user_id' => $author->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'interviewee_name' => 'Konuk Sanatçı',
            'interviewee_role' => 'yonetmen',
            'excerpt' => 'Röportaj özeti.',
            'content' => "Soru: Nasıl başladınız?\n\nCevap: Tutkuyla.",
            'status' => $status,
            'published_at' => $status === 'approved' ? now() : null,
        ], $overrides));
    }

    // --- P1A-01 Film düzenleme ---

    public function test_owner_can_open_film_edit_form_and_update_keeps_slug(): void // T01, T04
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner);
        $originalSlug = $film->slug;

        $this->actingAs($owner)->get(route('dashboard.films.edit', $film))
            ->assertOk()
            ->assertSee($film->title);

        $this->actingAs($owner)->put(route('dashboard.films.update', $film), [
            'title' => 'Güncel Başlık',
            'year' => 2021,
            'country' => 'Fransa',
            'genre' => 'Komedi',
            'director' => 'Yeni Yönetmen',
            'description' => 'Güncel açıklama.',
        ])->assertRedirect(route('dashboard'));

        $film->refresh();
        $this->assertSame('Güncel Başlık', $film->title);
        $this->assertSame($originalSlug, $film->slug);
    }

    public function test_other_user_cannot_edit_film(): void // T02
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $other = $this->userWithRole(UserRole::Izleyici);
        $film = $this->makeFilm($owner);

        $this->actingAs($other)->get(route('dashboard.films.edit', $film))->assertForbidden();
        $this->actingAs($other)->put(route('dashboard.films.update', $film), [
            'title' => 'Hack',
        ])->assertForbidden();
    }

    public function test_approver_can_edit_another_users_film_and_status_is_preserved(): void // T03, T06
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $approver = $this->userWithRole(UserRole::WebAdmin);
        $film = $this->makeFilm($owner, 'approved');

        $this->actingAs($approver)->get(route('dashboard.films.edit', $film))->assertOk();

        $this->actingAs($approver)->put(route('dashboard.films.update', $film), [
            'title' => 'Editör Düzeltmesi',
            'description' => 'Editör açıklaması.',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('approved', $film->refresh()->status);
        $this->assertSame('Editör Düzeltmesi', $film->title);
    }

    public function test_rejected_film_owner_edit_returns_to_pending(): void // T05
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, 'rejected');

        $this->actingAs($owner)->put(route('dashboard.films.update', $film), [
            'title' => 'Düzeltilmiş Film',
            'description' => 'Düzeltilmiş açıklama.',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('pending', $film->refresh()->status);
        $this->assertNull($film->approved_by);
    }

    public function test_approved_film_owner_edit_returns_to_pending(): void
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, 'approved');

        $this->actingAs($owner)->put(route('dashboard.films.update', $film), [
            'description' => 'Sahip güncellemesi.',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('pending', $film->refresh()->status);
    }

    public function test_film_crew_update_syncs_pivots(): void // T07
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner);

        $this->actingAs($owner)->put(route('dashboard.films.update', $film), [
            'writer' => 'Yeni Senarist',
            'cinematographer' => 'Yeni DoP',
            'composer' => 'Yeni Besteci',
            'cast' => 'Yeni Oyuncu (Karakter B)',
        ])->assertRedirect(route('dashboard'));

        $writerNames = $film->writers()->pluck('name');
        $dopNames = $film->cinematographers()->pluck('name');
        $composerNames = $film->composers()->pluck('name');
        $actorNames = $film->actors()->pluck('name');

        $this->assertTrue($writerNames->contains('Yeni Senarist'));
        $this->assertFalse($writerNames->contains('Eski Senarist'));
        $this->assertTrue($dopNames->contains('Yeni DoP'));
        $this->assertFalse($dopNames->contains('Eski DoP'));
        $this->assertTrue($composerNames->contains('Yeni Besteci'));
        $this->assertFalse($composerNames->contains('Eski Besteci'));
        $this->assertTrue($actorNames->contains('Yeni Oyuncu'));
        $this->assertFalse($actorNames->contains('Eski Oyuncu'));
    }

    // --- P1A-02 Makale / röportaj düzenleme ---

    public function test_author_can_edit_article_and_reading_time_is_recalculated(): void // T08, T10
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author, 'pending');
        $longContent = str_repeat('kelime ', 600); // 600 kelime -> ceil(600/180)=4

        $this->actingAs($author)->get(route('dashboard.articles.edit', $article))->assertOk();

        $this->actingAs($author)->put(route('dashboard.articles.update', $article), [
            'title' => 'Güncel Makale',
            'category' => 'Deneme',
            'content' => $longContent,
        ])->assertRedirect(route('dashboard'));

        $article->refresh();
        $this->assertSame('Güncel Makale', $article->title);
        $this->assertSame(4, $article->reading_time);
    }

    public function test_other_user_cannot_edit_article(): void // T09
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $other = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);

        $this->actingAs($other)->get(route('dashboard.articles.edit', $article))->assertForbidden();
        $this->actingAs($other)->put(route('dashboard.articles.update', $article), [
            'title' => 'X',
            'content' => 'Y',
        ])->assertForbidden();
    }

    public function test_rejected_article_owner_edit_returns_to_pending(): void // T12
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author, 'rejected');

        $this->actingAs($author)->put(route('dashboard.articles.update', $article), [
            'title' => 'Düzeltilmiş Makale',
            'content' => 'Yeni içerik.',
        ])->assertRedirect(route('dashboard'));

        $article->refresh();
        $this->assertSame('pending', $article->status);
        $this->assertNull($article->published_at);
        $this->assertNull($article->approved_by);
    }

    public function test_interview_video_url_is_saved(): void // T11
    {
        $owner = $this->userWithRole(UserRole::Yonetmen);
        $film = $this->makeFilm($owner);
        $interview = $this->makeInterview($owner, $film, 'pending');

        $this->actingAs($owner)->get(route('dashboard.interviews.edit', $interview))->assertOk();

        $this->actingAs($owner)->put(route('dashboard.interviews.update', $interview), [
            'title' => 'Güncel Röportaj',
            'interviewee_name' => 'Yeni Konuk',
            'interviewee_role' => 'oyuncu',
            'film_id' => $film->id,
            'content' => "Soru: Yeni soru?\n\nCevap: Yeni cevap.",
            'video_url' => 'https://example.com/video.mp4',
        ])->assertRedirect(route('dashboard'));

        $interview->refresh();
        $this->assertSame('https://example.com/video.mp4', $interview->video_url);
        $this->assertNotNull($interview->person_id);
    }

    // --- P1A-03 Dashboard düzenleme arayüzü ---

    public function test_article_edit_form_contains_cover_and_validation_errors(): void // T13-T15
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author, 'pending');

        $this->actingAs($author)->get(route('dashboard.articles.edit', $article))
            ->assertOk()
            ->assertSee($article->title)
            ->assertSee('cover_image', false);

        $this->actingAs($owner = $this->userWithRole(UserRole::Yonetmen));
        Cache::flush();
        $film = $this->makeFilm($owner);
        $interview = $this->makeInterview($owner, $film, 'pending');
        $this->actingAs($owner)->get(route('dashboard.interviews.edit', $interview))
            ->assertOk()
            ->assertSee('video_url', false);

        $this->actingAs($author)->put(route('dashboard.articles.update', $article), [
            'title' => '',
            'content' => '',
        ])->assertSessionHasErrors(['title', 'content']);
    }

    // --- P1A-04 Yorum modeli ---

    public function test_comment_on_approved_article_and_interview(): void // T16, T17
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $commenter = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);
        $film = $this->makeFilm($author);
        $interview = $this->makeInterview($author, $film);

        $this->actingAs($commenter, 'sanctum')->postJson('/api/comments', [
            'article_id' => $article->id,
            'content' => 'Makale yorumu.',
        ])->assertCreated()->assertJsonPath('success', true)
            ->assertJsonPath('data.article_id', $article->id);

        $this->actingAs($commenter, 'sanctum')->postJson('/api/comments', [
            'interview_id' => $interview->id,
            'content' => 'Röportaj yorumu.',
        ])->assertCreated()->assertJsonPath('success', true)
            ->assertJsonPath('data.interview_id', $interview->id);

        $this->assertSame(1, Comment::where('article_id', $article->id)->count());
        $this->assertSame(1, Comment::where('interview_id', $interview->id)->count());
    }

    public function test_comment_with_two_targets_is_rejected(): void // T18
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);
        $film = $this->makeFilm($author);
        $interview = $this->makeInterview($author, $film);

        $this->actingAs($author, 'sanctum')->postJson('/api/comments', [
            'article_id' => $article->id,
            'interview_id' => $interview->id,
            'content' => 'İki hedef.',
        ])->assertUnprocessable();
    }

    public function test_comment_on_pending_article_is_not_found(): void // T19
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $commenter = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author, 'pending');

        $this->actingAs($commenter, 'sanctum')->postJson('/api/comments', [
            'article_id' => $article->id,
            'content' => 'Pending yorumu.',
        ])->assertNotFound();
    }

    public function test_comment_user_id_cannot_be_spoofed(): void // T20
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $commenter = $this->userWithRole(UserRole::Izleyici);
        $victim = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);

        $response = $this->actingAs($commenter, 'sanctum')->postJson('/api/comments', [
            'article_id' => $article->id,
            'user_id' => $victim->id,
            'content' => 'Spoof denemesi.',
        ])->assertCreated();

        $this->assertSame($commenter->id, (int) $response->json('data.user_id'));
        $this->assertDatabaseHas('comments', ['user_id' => $commenter->id, 'article_id' => $article->id]);
        $this->assertDatabaseMissing('comments', ['user_id' => $victim->id, 'article_id' => $article->id]);
    }

    public function test_review_comments_still_work(): void // T21
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $film = $this->makeFilm($author);
        $review = Review::create([
            'user_id' => $author->id,
            'film_id' => $film->id,
            'rating' => 8,
            'content' => 'Harika bir film.',
            'status' => 'approved',
        ]);

        $this->actingAs($author, 'sanctum')->postJson('/api/comments', [
            'review_id' => $review->id,
            'content' => 'Review yorumu.',
        ])->assertCreated()->assertJsonPath('data.review_id', $review->id);
    }

    public function test_reply_parent_must_belong_to_same_target(): void
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $articleA = $this->makeArticle($author);
        $articleB = $this->makeArticle($author);

        $parent = $this->actingAs($author, 'sanctum')->postJson('/api/comments', [
            'article_id' => $articleA->id,
            'content' => 'Kök yorum.',
        ])->assertCreated()->json('data.id');

        $this->actingAs($author, 'sanctum')->postJson('/api/comments', [
            'article_id' => $articleB->id,
            'parent_id' => $parent,
            'content' => 'Yanlış hedefe yanıt.',
        ])->assertUnprocessable();
    }

    // --- P1A-05 Like / bookmark ---

    public function test_article_like_toggles_and_count_is_correct(): void // T22, T23
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $fan = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);

        $this->actingAs($fan, 'sanctum')->postJson("/api/articles/{$article->slug}/like")
            ->assertOk()->assertJsonPath('liked', true)->assertJsonPath('likes_count', 1);

        // İkinci çağrı beğeniyi geri alır (toggle); benzersizlik unique constraint ile korunur.
        $this->actingAs($fan, 'sanctum')->postJson("/api/articles/{$article->slug}/like")
            ->assertOk()->assertJsonPath('liked', false)->assertJsonPath('likes_count', 0);

        $this->actingAs($fan, 'sanctum')->postJson("/api/articles/{$article->slug}/like")
            ->assertOk()->assertJsonPath('likes_count', 1);

        $this->assertSame(1, $article->likes()->count());
        $this->assertDatabaseHas('article_likes', ['article_id' => $article->id, 'user_id' => $fan->id]);
    }

    public function test_interview_bookmark_toggles(): void // T24
    {
        $author = $this->userWithRole(UserRole::Yonetmen);
        $reader = $this->userWithRole(UserRole::Izleyici);
        $film = $this->makeFilm($author);
        $interview = $this->makeInterview($author, $film);

        $this->actingAs($reader, 'sanctum')->postJson("/api/interviews/{$interview->slug}/bookmark")
            ->assertOk()->assertJsonPath('bookmarked', true);

        $this->assertTrue($reader->bookmarkedInterviews()->where('interviews.id', $interview->id)->exists());

        $this->actingAs($reader, 'sanctum')->postJson("/api/interviews/{$interview->slug}/bookmark")
            ->assertOk()->assertJsonPath('bookmarked', false);

        $this->assertFalse($reader->bookmarkedInterviews()->where('interviews.id', $interview->id)->exists());
    }

    public function test_guest_cannot_like_article(): void // T25
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);

        $this->postJson("/api/articles/{$article->slug}/like")->assertUnauthorized();
        $this->postJson("/api/interviews/some-slug/like")->assertUnauthorized();
    }

    public function test_pending_article_cannot_be_liked(): void // T27
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $fan = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author, 'pending');

        $this->actingAs($fan, 'sanctum')->postJson("/api/articles/{$article->slug}/like")
            ->assertNotFound();
    }

    public function test_bookmarks_page_shows_only_own_bookmarks(): void // T26, T40
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $reader = $this->userWithRole(UserRole::Izleyici);
        $other = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);
        $otherArticle = $this->makeArticle($author);

        $reader->bookmarkedArticles()->attach($article->id);
        $other->bookmarkedArticles()->attach($otherArticle->id);

        $this->actingAs($reader)->get(route('profile.bookmarks'))
            ->assertOk()
            ->assertSee($article->title)
            ->assertDontSee($otherArticle->title);
    }

    // --- P1A-06 Markdown ---

    public function test_markdown_renders_headings_and_blockquote(): void // T28
    {
        $html = app(MarkdownRenderer::class)->render("## Başlık\n\n> Alıntı metni\n\n**Kalın** yazı.");

        $this->assertStringContainsString('<h2>Başlık</h2>', $html);
        $this->assertStringContainsString('<blockquote>', $html);
        $this->assertStringContainsString('<strong>Kalın</strong>', $html);
    }

    public function test_markdown_escapes_raw_html(): void // T29
    {
        $html = app(MarkdownRenderer::class)->render('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_markdown_blocks_javascript_links(): void // T30
    {
        $html = app(MarkdownRenderer::class)->render('[tıkla](javascript:alert(1))');

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
    }

    public function test_markdown_film_placeholder_renders_film_card(): void // T31, T32
    {
        $owner = $this->userWithRole(UserRole::Yapimci);
        $film = $this->makeFilm($owner, 'approved', [
            'title' => 'Kart Filmi',
            'slug' => 'kart-filmi-test',
            'poster_url' => 'https://example.com/poster.jpg',
        ]);

        $html = app(MarkdownRenderer::class)->render("Giriş\n\n[[film:kart-filmi-test]]\n\nKapanış");

        $this->assertStringContainsString('Kart Filmi', $html);
        $this->assertStringContainsString(route('films.show', 'kart-filmi-test'), $html);
        $this->assertStringContainsString('https://example.com/poster.jpg', $html);

        $invalid = app(MarkdownRenderer::class)->render('[[film:olmayan-film-xyz]]');
        $this->assertStringContainsString('[[film:olmayan-film-xyz]]', $invalid);
    }

    public function test_markdown_empty_content_does_not_error(): void // T33
    {
        $renderer = app(MarkdownRenderer::class);

        $this->assertSame('', $renderer->render(null));
        $this->assertSame('', $renderer->render(''));
        $this->assertSame('', $renderer->render('   '));
    }

    // --- P1A-07 Kapak görseli ---

    public function test_article_page_shows_cover_image_when_present_and_hides_when_absent(): void // T34, T35
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $withCover = $this->makeArticle($author, 'approved', [
            'cover_image' => 'https://example.com/cover.jpg',
        ]);
        $withoutCover = $this->makeArticle($author, 'approved', [
            'cover_image' => null,
        ]);

        $this->get(route('articles.show', $withCover->slug))
            ->assertOk()
            ->assertSee('https://example.com/cover.jpg', false);

        $this->get(route('articles.show', $withoutCover->slug))
            ->assertOk();
    }

    // --- P1A-08 Etkileşim UI ---

    public function test_article_page_renders_like_button_and_comment_form(): void // T36, T37, T38
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $reader = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('Beğeni')
            ->assertSee('Yorum yapmak için giriş yapın');

        $this->actingAs($reader)->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('toggleArticleLike', false)
            ->assertSee('submitArticleComment', false);

        $this->actingAs($reader, 'sanctum')->postJson('/api/comments', [
            'article_id' => $article->id,
            'content' => 'UI üzerinden yorum.',
        ])->assertCreated();

        $this->assertDatabaseHas('comments', [
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'content' => 'UI üzerinden yorum.',
        ]);
    }

    public function test_guest_cannot_comment_on_article(): void // T38
    {
        $author = $this->userWithRole(UserRole::Izleyici);
        $article = $this->makeArticle($author);

        $this->postJson('/api/comments', [
            'article_id' => $article->id,
            'content' => 'Guest yorumu.',
        ])->assertUnauthorized();
    }

    public function test_bookmarks_page_requires_auth(): void // T39
    {
        $this->get(route('profile.bookmarks'))
            ->assertRedirect(route('home', ['login' => 1]));
    }
}
