<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QueryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function countQueries(callable $request): int
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $request();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_home_query_count_under_25(): void // T34
    {
        $owner = User::factory()->create(['role' => UserRole::Admin]);
        Film::create([
            'title' => 'Perf Filmi',
            'slug' => 'perf-filmi',
            'year' => 2020,
            'status' => 'approved',
            'poster_url' => 'https://example.com/p.jpg',
            'created_by' => $owner->id,
        ]);

        $count = $this->countQueries(fn () => $this->get('/')->assertOk());

        $this->assertLessThan(25, $count, "Ana sayfa {$count} sorgu yaptı (hedef < 25)");
    }

    public function test_film_detail_query_count_under_40(): void // T35
    {
        $user = User::factory()->create(['role' => UserRole::Izleyici]);
        $film = Film::create([
            'title' => 'Detay Filmi',
            'slug' => 'detay-filmi',
            'year' => 2020,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
            'poster_url' => 'https://example.com/p.jpg',
        ]);
        Review::create([
            'user_id' => $user->id,
            'film_id' => $film->id,
            'rating' => 8,
            'content' => 'İyi film.',
            'status' => 'approved',
        ]);

        $count = $this->countQueries(fn () => $this->get(route('films.show', $film->slug))->assertOk());

        $this->assertLessThan(40, $count, "Film detayı {$count} sorgu yaptı (hedef < 40)");
    }

    public function test_feed_query_count_under_25(): void // T36
    {
        $me = User::factory()->create(['role' => UserRole::Izleyici]);
        $author = User::factory()->create(['role' => UserRole::Yonetmen]);
        $me->following()->attach($author->id);

        $film = Film::create([
            'title' => 'Feed Filmi',
            'slug' => 'feed-filmi',
            'year' => 2020,
            'status' => 'approved',
        ]);
        Review::create([
            'user_id' => $author->id,
            'film_id' => $film->id,
            'rating' => 9,
            'content' => 'Akış eleştirisi.',
            'status' => 'approved',
        ]);

        $count = $this->countQueries(fn () => $this->actingAs($me)->get(route('feed'))->assertOk());

        $this->assertLessThan(25, $count, "Feed {$count} sorgu yaptı (hedef < 25)");
    }

    public function test_performance_indexes_exist(): void // T37
    {
        $filmIndexes = collect(Schema::getIndexes('films'))->pluck('name');
        $this->assertTrue($filmIndexes->contains('films_status_year_index'));
        $this->assertTrue($filmIndexes->contains('films_status_weighted_index'));

        $reviewIndexes = collect(Schema::getIndexes('reviews'))->pluck('name');
        $this->assertTrue($reviewIndexes->contains('reviews_film_status_index'));
        $this->assertTrue($reviewIndexes->contains('reviews_user_status_index'));

        $peopleIndexes = collect(Schema::getIndexes('people'))->pluck('name');
        $this->assertTrue($peopleIndexes->contains('people_name_index'));

        $awardIndexes = collect(Schema::getIndexes('film_awards'))->pluck('name');
        $this->assertTrue($awardIndexes->contains('film_awards_festival_year_index'));
    }
}
