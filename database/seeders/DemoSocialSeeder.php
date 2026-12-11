<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Film;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSocialSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoSocialSeeder yalnızca local/testing ortamında çalışır; atlandı.');

            return;
        }

        // --- Takipler ---
        $follows = [
            'test@example.com' => ['claire@cahiers.fr', 'yonetmen@cine.local', 'webadmin@cine.local'],
            'claire@cahiers.fr' => ['test@example.com', 'arthur@cinema.org'],
            'arthur@cinema.org' => ['claire@cahiers.fr', 'hans@filmkunst.de'],
            'hans@filmkunst.de' => ['test@example.com', 'arthur@cinema.org'],
            'elena@cinema.it' => ['claire@cahiers.fr', 'test@example.com'],
            'kenji@kinema.jp' => ['hans@filmkunst.de'],
            'mateo@cinefilo.es' => ['arthur@cinema.org', 'claire@cahiers.fr'],
        ];

        foreach ($follows as $followerEmail => $followingEmails) {
            $follower = User::where('email', $followerEmail)->first();
            if (! $follower) {
                continue;
            }
            foreach ($followingEmails as $followingEmail) {
                $following = User::where('email', $followingEmail)->first();
                if ($following && $following->id !== $follower->id) {
                    $follower->following()->syncWithoutDetaching($following->id);
                }
            }
        }

        // --- Koleksiyonlar ---
        $collections = [
            [
                'title' => 'Anadolu’nun Sessiz Sineması',
                'slug' => 'anadolunun-sessiz-sinemasi',
                'description' => 'Nuri Bilge Ceylan’ın taşra ve iç yolculuk filmleri: Kış Uykusu, Ahlat Ağacı ve Bir Zamanlar Anadolu’da.',
                'owner' => 'claire@cahiers.fr',
                'films' => ['winter-sleep', 'the-wild-pear-tree', 'once-upon-a-time-in-anatolia'],
            ],
            [
                'title' => 'Rüya ve Labirent',
                'slug' => 'ruya-ve-labirent',
                'description' => 'Rüya mantığıyla akan, labirent gibi kurgular: Başlangıç ve Zindan Adası.',
                'owner' => 'arthur@cinema.org',
                'films' => ['inception', 'shutter-island'],
            ],
            [
                'title' => 'Avrupa Sanat Sineması',
                'slug' => 'avrupa-sanat-sinemasi',
                'description' => 'Alev Almış Bir Genç Kızın Portresi, Muhteşem Güzellik ve Aşk Zamanı ile Avrupa auteur sinemasından seçkiler.',
                'owner' => 'test@example.com',
                'films' => ['portrait-of-a-lady-on-fire', 'the-great-beauty', 'in-the-mood-for-love', 'mommy'],
            ],
        ];

        foreach ($collections as $data) {
            $owner = User::where('email', $data['owner'])->first();
            if (! $owner) {
                continue;
            }

            $collection = Collection::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'user_id' => $owner->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                ]
            );

            $filmIds = Film::whereIn('slug', $data['films'])->pluck('id')->all();
            $collection->films()->syncWithoutDetaching($filmIds);
        }

        // --- Favori 4 film vitrinleri ---
        $favoriteSlugs = [
            'test@example.com' => ['winter-sleep', 'inception', 'the-dark-knight', 'parasite'],
            'claire@cahiers.fr' => ['portrait-of-a-lady-on-fire', 'in-the-mood-for-love', 'spirited-away', 'perfect-days'],
            'arthur@cinema.org' => ['taxi-driver', 'pulp-fiction', 'goodfellas', 'the-prestige'],
            'hans@filmkunst.de' => ['blade-runner-2049', 'interstellar', 'dune-part-two', 'arrival'],
            'elena@cinema.it' => ['the-great-beauty', 'incendies', 'mommy', 'the-handmaiden'],
            'kenji@kinema.jp' => ['spirited-away', 'perfect-days', 'oldboy', 'memories-of-murder'],
            'mateo@cinefilo.es' => ['once-upon-a-time-in-hollywood', 'django-unchained', 'inglourious-basterds', 'green-book'],
        ];

        foreach ($favoriteSlugs as $email => $slugs) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            $ids = Film::whereIn('slug', $slugs)->pluck('id')->all();
            foreach ($ids as $index => $filmId) {
                $user->favoriteFilms()->syncWithoutDetaching([$filmId => ['position' => $index]]);
            }
        }

        $this->command?->info('DemoSocialSeeder tamamlandı.');
    }
}
