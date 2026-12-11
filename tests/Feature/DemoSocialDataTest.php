<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Collection;
use App\Models\Film;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSocialDataTest extends TestCase
{
    use RefreshDatabase;

    private function seedBaseUsersAndFilms(): void
    {
        foreach ([
            'test@example.com' => UserRole::Izleyici,
            'claire@cahiers.fr' => UserRole::Izleyici,
            'arthur@cinema.org' => UserRole::Izleyici,
            'hans@filmkunst.de' => UserRole::Izleyici,
            'elena@cinema.it' => UserRole::Izleyici,
            'kenji@kinema.jp' => UserRole::Izleyici,
            'mateo@cinefilo.es' => UserRole::Izleyici,
            'yonetmen@cine.local' => UserRole::Yonetmen,
            'webadmin@cine.local' => UserRole::WebAdmin,
        ] as $email => $role) {
            User::factory()->create(['email' => $email, 'role' => $role]);
        }

        foreach ([
            'winter-sleep', 'the-wild-pear-tree', 'once-upon-a-time-in-anatolia', 'inception', 'shutter-island',
            'portrait-of-a-lady-on-fire', 'the-great-beauty', 'in-the-mood-for-love', 'mommy', 'taxi-driver',
            'pulp-fiction', 'goodfellas', 'the-prestige', 'blade-runner-2049', 'interstellar', 'dune-part-two',
            'arrival', 'spirited-away', 'perfect-days', 'oldboy', 'memories-of-murder', 'once-upon-a-time-in-hollywood',
            'django-unchained', 'inglourious-basterds', 'green-book', 'parasite', 'the-dark-knight', 'incendies',
            'the-handmaiden',
        ] as $slug) {
            Film::create([
                'title' => 'Demo Film '.$slug,
                'slug' => $slug,
                'year' => 2010,
                'status' => 'approved',
            ]);
        }
    }

    public function test_demo_seeder_creates_follows(): void // T25
    {
        $this->seedBaseUsersAndFilms();

        Artisan::call('db:seed', ['--class' => 'DemoSocialSeeder']);

        $this->assertGreaterThanOrEqual(10, DB::table('user_follows')->count());
    }

    public function test_demo_seeder_creates_collections_with_films(): void // T26
    {
        $this->seedBaseUsersAndFilms();

        $owner = User::where('email', 'test@example.com')->first();
        foreach (['Mevcut Seçki 1', 'Mevcut Seçki 2', 'Mevcut Seçki 3'] as $i => $title) {
            Collection::create([
                'user_id' => $owner->id,
                'title' => $title,
                'slug' => 'mevcut-secki-'.($i + 1),
                'description' => 'Önceden var olan seçki.',
            ]);
        }

        Artisan::call('db:seed', ['--class' => 'DemoSocialSeeder']);

        $this->assertGreaterThanOrEqual(6, Collection::count());
        $collection = Collection::where('slug', 'anadolunun-sessiz-sinemasi')->first();
        $this->assertNotNull($collection);
        $this->assertSame(3, $collection->films()->count());
    }

    public function test_demo_seeder_creates_favorites(): void // T27
    {
        $this->seedBaseUsersAndFilms();

        Artisan::call('db:seed', ['--class' => 'DemoSocialSeeder']);

        $this->assertGreaterThanOrEqual(20, DB::table('user_favorite_films')->count());
    }

    public function test_demo_seeder_is_idempotent(): void // T28
    {
        $this->seedBaseUsersAndFilms();

        Artisan::call('db:seed', ['--class' => 'DemoSocialSeeder']);
        $counts = [
            DB::table('user_follows')->count(),
            Collection::count(),
            DB::table('user_favorite_films')->count(),
        ];

        Artisan::call('db:seed', ['--class' => 'DemoSocialSeeder']);

        $this->assertSame($counts, [
            DB::table('user_follows')->count(),
            Collection::count(),
            DB::table('user_favorite_films')->count(),
        ]);
    }

    public function test_demo_seeder_does_not_run_in_production(): void // T29
    {
        $this->seedBaseUsersAndFilms();

        $original = $this->app['env'];
        $this->app->instance('env', 'production');

        try {
            Artisan::call('db:seed', ['--class' => 'DemoSocialSeeder']);
        } finally {
            $this->app->instance('env', $original);
        }

        $this->assertSame(0, DB::table('user_follows')->count());
    }
}
