<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Film;
use App\Models\FilmAward;
use App\Models\Interview;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with real films, posters, collections, and multilingual reviews.
     */
    public function run(): void
    {
        // Remove legacy placeholder/fake films and orphaned people
        Film::query()
            ->where('poster_url', 'like', '%via.placeholder.com%')
            ->orWhereNull('tmdb_id')
            ->delete();

        DB::table('people')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('film_person')
                    ->whereColumn('film_person.person_id', 'people.id');
            })
            ->delete();

        $mainUser = User::updateOrCreate(
            ['email' => 'admin@cine.local'],
            [
                'name' => 'Sistem Yöneticisi',
                'password' => bcrypt('password123'),
                'role' => UserRole::Admin,
                'is_admin' => true,
            ]
        );

        $webAdminUser = User::updateOrCreate(
            ['email' => 'webadmin@cine.local'],
            [
                'name' => 'Web Editörü',
                'password' => bcrypt('password123'),
                'role' => UserRole::WebAdmin,
                'is_admin' => true,
            ]
        );

        $yonetmenUser = User::updateOrCreate(
            ['email' => 'yonetmen@cine.local'],
            [
                'name' => 'Nuri Bilge Ceylan',
                'password' => bcrypt('password123'),
                'role' => UserRole::Yonetmen,
            ]
        );

        $yapimciUser = User::updateOrCreate(
            ['email' => 'yapimci@cine.local'],
            [
                'name' => 'Zeynep Özbatur Atakan',
                'password' => bcrypt('password123'),
                'role' => UserRole::Yapimci,
            ]
        );

        $izleyiciUser = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Zeynep Kaya',
                'password' => bcrypt('password123'),
                'role' => UserRole::Izleyici,
            ]
        );

        $critics = [
            'tr' => $izleyiciUser,
            'en' => User::updateOrCreate(
                ['email' => 'arthur@cinema.org'],
                ['name' => 'Arthur Pendelton', 'password' => bcrypt('password123'), 'role' => UserRole::Izleyici]
            ),
            'fr' => User::updateOrCreate(
                ['email' => 'claire@cahiers.fr'],
                ['name' => 'Claire Moreau', 'password' => bcrypt('password123'), 'role' => UserRole::Izleyici]
            ),
            'de' => User::updateOrCreate(
                ['email' => 'hans@filmkunst.de'],
                ['name' => 'Hans Weber', 'password' => bcrypt('password123'), 'role' => UserRole::Izleyici]
            ),
            'es' => User::updateOrCreate(
                ['email' => 'mateo@cinefilo.es'],
                ['name' => 'Mateo García', 'password' => bcrypt('password123'), 'role' => UserRole::Izleyici]
            ),
            'it' => User::updateOrCreate(
                ['email' => 'elena@cinema.it'],
                ['name' => 'Elena Rossi', 'password' => bcrypt('password123'), 'role' => UserRole::Izleyici]
            ),
            'ja' => User::updateOrCreate(
                ['email' => 'kenji@kinema.jp'],
                ['name' => 'Kenji Takahashi', 'password' => bcrypt('password123'), 'role' => UserRole::Izleyici]
            ),
        ];

        $this->call(FilmSeeder::class);

        // Enrich films with runtime, writer, cinematographer, composer, and character names
        $crewAndCastEnrichment = [
            'inception' => [
                'runtime' => 148,
                'writer' => 'Christopher Nolan',
                'cinematographer' => 'Wally Pfister',
                'composer' => 'Hans Zimmer',
                'cast' => 'Leonardo DiCaprio (Dom Cobb), Joseph Gordon-Levitt (Arthur), Elliot Page (Ariadne), Tom Hardy (Eames), Cillian Murphy (Robert Fischer), Marion Cotillard (Mal)',
            ],
            'interstellar' => [
                'runtime' => 169,
                'writer' => 'Jonathan Nolan, Christopher Nolan',
                'cinematographer' => 'Hoyte van Hoytema',
                'composer' => 'Hans Zimmer',
                'cast' => 'Matthew McConaughey (Cooper), Anne Hathaway (Dr. Amelia Brand), Jessica Chastain (Murph), Michael Caine (Profesör Brand)',
            ],
            'oppenheimer' => [
                'runtime' => 180,
                'writer' => 'Christopher Nolan',
                'cinematographer' => 'Hoyte van Hoytema',
                'composer' => 'Ludwig Göransson',
                'cast' => 'Cillian Murphy (J. Robert Oppenheimer), Emily Blunt (Kitty Oppenheimer), Matt Damon (Leslie Groves), Robert Downey Jr. (Lewis Strauss)',
            ],
            'winter-sleep' => [
                'runtime' => 196,
                'writer' => 'Nuri Bilge Ceylan, Ebru Ceylan',
                'cinematographer' => 'Gökhan Tiryaki',
                'composer' => 'Franz Schubert',
                'cast' => 'Haluk Bilginer (Aydın), Melisa Sözen (Nihal), Demet Akbağ (Necla), Ayberk Pekcan (Hidayet), Nejat İşler (İsmail)',
            ],
            'once-upon-a-time-in-anatolia' => [
                'runtime' => 157,
                'writer' => 'Ercan Kesal, Ebru Ceylan, Nuri Bilge Ceylan',
                'cinematographer' => 'Gökhan Tiryaki',
                'composer' => 'Mustafa Biber',
                'cast' => 'Muhammet Uzuner (Doktor Cemal), Yılmaz Erdoğan (Komiser Naci), Taner Birsel (Savcı Nusret), Ahmet Mümtaz Taylan (Arap Ali), Ercan Kesal (Muhtar)',
            ],
            'parasite' => [
                'runtime' => 132,
                'writer' => 'Bong Joon-ho, Han Jin-won',
                'cinematographer' => 'Hong Kyung-pyo',
                'composer' => 'Jung Jae-il',
                'cast' => 'Song Kang-ho (Kim Ki-taek), Lee Sun-kyun (Park Dong-ik), Cho Yeo-jeong (Choi Yeon-gyo), Choi Woo-shik (Kim Ki-woo), Park So-dam (Kim Ki-jung)',
            ],
            'dune-part-two' => [
                'runtime' => 166,
                'writer' => 'Denis Villeneuve, Jon Spaihts',
                'cinematographer' => 'Greig Fraser',
                'composer' => 'Hans Zimmer',
                'cast' => 'Timothée Chalamet (Paul Atreides), Zendaya (Chani), Rebecca Ferguson (Lady Jessica), Javier Bardem (Stilgar)',
            ],
            'blade-runner-2049' => [
                'runtime' => 164,
                'writer' => 'Hampton Fancher, Michael Green',
                'cinematographer' => 'Roger Deakins',
                'composer' => 'Hans Zimmer, Benjamin Wallfisch',
                'cast' => 'Ryan Gosling (Memur K), Harrison Ford (Rick Deckard), Ana de Armas (Joi), Sylvia Hoeks (Luv)',
            ],
            'portrait-of-a-lady-on-fire' => [
                'runtime' => 122,
                'writer' => 'Céline Sciamma',
                'cinematographer' => 'Claire Mathon',
                'composer' => 'Jean-Baptiste de Laubier',
                'cast' => 'Noémie Merlant (Marianne), Adèle Haenel (Héloïse), Luàna Bajrami (Sophie), Valeria Golino (Kontes)',
            ],
            'in-the-mood-for-love' => [
                'runtime' => 98,
                'writer' => 'Wong Kar-wai',
                'cinematographer' => 'Christopher Doyle',
                'composer' => 'Shigeru Umebayashi, Michael Galasso',
                'cast' => 'Tony Leung Chiu-wai (Chow Mo-wan), Maggie Cheung (Su Li-zhen / Bayan Chan)',
            ],
            'pulp-fiction' => [
                'runtime' => 154,
                'writer' => 'Quentin Tarantino, Roger Avary',
                'cinematographer' => 'Andrzej Sekuła',
                'composer' => 'Dick Dale',
                'cast' => 'John Travolta (Vincent Vega), Samuel L. Jackson (Jules Winnfield), Uma Thurman (Mia Wallace), Bruce Willis (Butch Coolidge)',
            ],
            'taxi-driver' => [
                'runtime' => 114,
                'writer' => 'Paul Schrader',
                'cinematographer' => 'Michael Chapman',
                'composer' => 'Bernard Herrmann',
                'cast' => 'Robert De Niro (Travis Bickle), Jodie Foster (Iris), Cybill Shepherd (Betsy), Harvey Keitel (Sport)',
            ],
        ];

        foreach ($crewAndCastEnrichment as $slug => $meta) {
            $f = Film::where('slug', $slug)->first();
            if ($f) {
                $f->update($meta);
            }
        }

        Film::chunk(25, function ($films) {
            foreach ($films as $film) {
                if (! $film->runtime) {
                    $film->updateQuietly(['runtime' => 125]);
                }
                $film->syncPeopleFromStrings();
            }
        });

        // Enrich Artist & Director Biographies (Person)
        $peopleBiographies = [
            'nuri-bilge-ceylan' => [
                'country' => 'Türkiye',
                'birth_date' => '1959-01-26',
                'bio' => 'Çağdaş dünya sinemasının en önemli auteur yönetmenlerinden biri. Taşra sıkıntısı, aydın yabancılaşması ve insan ruhunun karanlık dehlizlerini Çehovvari diyaloglar ve şiirsel uzun planlarla işleyen Ceylan, 2014 yılında Kış Uykusu ile Cannes Film Festivali\'nde Altın Palmiye kazanmıştır.',
            ],
            'christopher-nolan' => [
                'country' => 'Birleşik Krallık / ABD',
                'birth_date' => '1970-07-30',
                'bio' => 'Doğrusal olmayan zaman kurgusu, bellek labirentleri, IMAX formatındaki fiziksel set mimarisi ve felsefi bilim kurgu anlatılarıyla 21. yüzyıl sinemasına yön veren Oscar ödüllü yönetmen ve senarist.',
            ],
            'bong-joon-ho' => [
                'country' => 'Güney Kore',
                'birth_date' => '1969-09-14',
                'bio' => 'Keskin sınıf eleştirisini kara mizah, gerilim ve kusursuz mizansen geometrisiyle harmanlayan Güney Koreli usta yönetmen. Parazit filmiyle hem Altın Palmiye hem de En İyi Film dahil 4 Oscar kazanarak sinema tarihine geçmiştir.',
            ],
            'denis-villeneuve' => [
                'country' => 'Kanada',
                'birth_date' => '1967-10-03',
                'bio' => 'Atmosferik bilim kurgu ve psikolojik gerilim türlerinde çağdaş sinemanın en güçlü görsel dünyalarını kuran Kanadalı yönetmen. Arrival, Blade Runner 2049 ve Dune serisiyle tanınır.',
            ],
            'haluk-bilginer' => [
                'country' => 'Türkiye',
                'birth_date' => '1954-06-05',
                'bio' => 'Londra Müzik ve Drama Sanatları Akademisi (LAMDA) mezunu, tiyatro ve sinema oyuncusu. Kış Uykusu filmindeki Aydın performansıyla uluslararası eleştirmenlerin büyük övgüsünü kazanmış, Uluslararası Emmy Ödülü\'ne layık görülmüştür.',
            ],
            'leonardo-dicaprio' => [
                'country' => 'ABD',
                'birth_date' => '1974-11-11',
                'bio' => 'Martin Scorsese, Christopher Nolan ve Quentin Tarantino gibi usta yönetmenlerle yaptığı işbirlikleriyle modern Amerikan sinemasının en ikonik karakterlerine hayat veren Akademi Ödüllü oyuncu.',
            ],
            'gokhan-tiryaki' => [
                'country' => 'Türkiye',
                'birth_date' => '1972-01-01',
                'bio' => 'İklimler, Üç Maymun, Bir Zamanlar Anadolu\'da, Kış Uykusu, Ahlat Ağacı ve Kuru Otlar Üstüne filmlerinin görüntü yönetmeni. Doğal ışık ve Anadolu bozkırının renk paleti üzerindeki ustalığıyla dünya çapında tanınır.',
            ],
            'hans-zimmer' => [
                'country' => 'Almanya',
                'birth_date' => '1957-09-12',
                'bio' => 'Elektronik ses tasarımı ile geleneksel senfonik orkestrayı birleştirerek modern film müziği dilini yeniden tanımlayan iki Oscar ödüllü besteci.',
            ],
            'roger-deakins' => [
                'country' => 'Birleşik Krallık',
                'birth_date' => '1949-05-24',
                'bio' => 'Işık, gölge ve silüet kullanımındaki eşsiz ustalığıyla Blade Runner 2049 ve 1917 filmleriyle En İyi Görüntü Yönetimi Oscar\'ını kazanan efsanevi görüntü yönetmeni.',
            ],
        ];

        foreach ($peopleBiographies as $pSlug => $pData) {
            Person::where('slug', $pSlug)->update($pData);
        }

        // Seed multilingual reviews & comments across films
        $multilingualReviewTemplates = [
            [
                'language' => 'tr',
                'rating' => 10,
                'contains_spoiler' => false,
                'content' => 'Zaman, bellek ve mekan kullanımındaki ustalık sinema tarihinde nadir görülen bir derinlik sunuyor. Her karesi titizlikle kurgulanmış bir başyapıt.',
                'translations' => [
                    'tr' => 'Zaman, bellek ve mekan kullanımındaki ustalık sinema tarihinde nadir görülen bir derinlik sunuyor. Her karesi titizlikle kurgulanmış bir başyapıt.',
                    'en' => 'The mastery of time, memory, and space offers a depth rarely seen in cinema history. A masterpiece meticulously crafted in every frame.',
                    'fr' => 'La maîtrise du temps, de la mémoire et de l\'espace offre une profondeur rarement vue dans l\'histoire du cinéma. Un chef-d\'œuvre minutieusement conçu.',
                    'de' => 'Die Beherrschung von Zeit, Erinnerung und Raum bietet eine in der Filmgeschichte selten gesehene Tiefe. Ein in jedem Bild sorgfältig gestaltetes Meisterwerk.',
                    'es' => 'El dominio del tiempo, la memoria y el espacio ofrece una profundidad pocas veces vista en la historia del cine. Una obra maestra meticulosamente elaborada.',
                    'it' => 'La padronanza del tempo, della memoria e dello spazio offre una profondità raramente vista nella storia del cinema. Un capolavoro meticolosamente realizzato.',
                    'ja' => '時間、記憶、空間の巧みな使い方は、映画史でも類を見ない深みを与えている。すべてのフレームが緻密に作り込まれた傑作。',
                ],
                'comment' => [
                    'language' => 'en',
                    'content' => 'Completely agree! The sound design and visual pacing elevate the narrative to pure poetry.',
                    'translations' => [
                        'tr' => 'Kesinlikle katılıyorum! Ses tasarımı ve görsel ritim anlatıyı saf bir şiire dönüştürüyor.',
                        'en' => 'Completely agree! The sound design and visual pacing elevate the narrative to pure poetry.',
                        'fr' => 'Tout à fait d\'accord ! Le design sonore et le rythme visuel élèvent le récit au rang de pure poésie.',
                        'de' => 'Stimme voll zu! Das Sounddesign und der visuelle Rhythmus erheben die Erzählung zu reiner Poesie.',
                        'es' => '¡Totalmente de acuerdo! El diseño sonoro y el ritmo visual elevan la narrativa a pura poesía.',
                        'it' => 'Assolutamente d\'accordo! Il sound design e il ritmo visivo elevano la narrazione a pura poesia.',
                        'ja' => '完全に同意します！音響デザインと視覚的なテンポが物語を純粋な詩へと昇華させています。',
                    ],
                ],
            ],
            [
                'language' => 'fr',
                'rating' => 9,
                'contains_spoiler' => false,
                'content' => 'Une mise en scène fascinante qui interroge la condition humaine avec une élégance visuelle remarquable. La photographie et le jeu des acteurs sont sublimes.',
                'translations' => [
                    'tr' => 'İnsanlık durumunu olağanüstü bir görsel zarafetle sorgulayan büyüleyici bir mizansen. Görüntü yönetimi ve oyunculuklar muazzam.',
                    'en' => 'A fascinating mise-en-scène that questions the human condition with remarkable visual elegance. The cinematography and acting are sublime.',
                    'fr' => 'Une mise en scène fascinante qui interroge la condition humaine avec une élégance visuelle remarquable. La photographie et le jeu des acteurs sont sublimes.',
                    'de' => 'Eine faszinierende Inszenierung, die die menschliche Existenz mit bemerkenswerter visueller Eleganz hinterfragt. Kameraarbeit und Schauspiel sind erhaben.',
                    'es' => 'Una puesta en escena fascinante que cuestiona la condición humana con una elegancia visual notable. La fotografía y las actuaciones son sublimes.',
                    'it' => 'Una messa in scena affascinante che interroga la condizione umana con straordinaria eleganza visiva. La fotografia e la recitazione sono sublimi.',
                    'ja' => '驚くべき視覚的優雅さで人間の 조건を問いかける魅力的な演出。撮影と俳優たちの演技が素晴らしい。',
                ],
                'comment' => [
                    'language' => 'de',
                    'content' => 'Besonders die langen Kameraeinstellungen im letzten Akt bleiben noch tagelang im Gedächtnis.',
                    'translations' => [
                        'tr' => 'Özellikle son perdedeki uzun plan sekanslar günlerce hafızadan silinmiyor.',
                        'en' => 'Especially the long camera takes in the final act stay in your memory for days.',
                        'fr' => 'Surtout les longs plans-séquences du dernier acte restent gravés dans la mémoire pendant des jours.',
                        'de' => 'Besonders die langen Kameraeinstellungen im letzten Akt bleiben noch tagelang im Gedächtnis.',
                        'es' => 'Especialmente los planos secuencia largos del último acto permanecen en la memoria durante días.',
                        'it' => 'Soprattutto i lunghi piani sequenza nell\'ultimo atto rimangono impressi nella memoria per giorni.',
                        'ja' => '特に最終幕の長回しショットは、何日も記憶に残り続けます。',
                    ],
                ],
            ],
            [
                'language' => 'en',
                'rating' => 9,
                'contains_spoiler' => false,
                'content' => 'An extraordinary achievement in modern auteur filmmaking. The tension between silence and dialogue reveals layers of psychological complexity.',
                'translations' => [
                    'tr' => 'Modern auteur sinemasında olağanüstü bir başarı. Sessizlik ve diyalog arasındaki gerilim psikolojik derinliğin katmanlarını açığa çıkarıyor.',
                    'en' => 'An extraordinary achievement in modern auteur filmmaking. The tension between silence and dialogue reveals layers of psychological complexity.',
                    'fr' => 'Une réussite extraordinaire du cinéma d\'auteur moderne. La tension entre le silence et le dialogue révèle des strates de complexité psychologique.',
                    'de' => 'Eine außergewöhnliche Leistung des modernen Autorenfilms. Die Spannung zwischen Stille und Dialog offenbart Schichten psychologischer Komplexität.',
                    'es' => 'Un logro extraordinario en el cine de autor moderno. La tensión entre el silencio y el diálogo revela capas de complejidad psicológica.',
                    'it' => 'Uno straordinario risultato nel cinema d\'autore moderno. La tensione tra silenzio e dialogo rivela strati di complessità psicologica.',
                    'ja' => '現代の作家主義映画における並外れた達成。沈黙と対話の間の緊張感が心理的な複雑さの層を明らかにしている。',
                ],
                'comment' => [
                    'language' => 'es',
                    'content' => 'El montaje y la banda sonora construyen una atmósfera hipnótica de principio a fin.',
                    'translations' => [
                        'tr' => 'Kurgu ve müzikler baştan sona hipnotik bir atmosfer inşa ediyor.',
                        'en' => 'The editing and soundtrack build a hypnotic atmosphere from start to finish.',
                        'fr' => 'Le montage et la bande originale construisent une atmosphère hypnotique du début à la fin.',
                        'de' => 'Schnitt und Soundtrack erzeugen von Anfang bis Ende eine hypnotische Atmosphäre.',
                        'es' => 'El montaje y la banda sonora construyen una atmósfera hipnótica de principio a fin.',
                        'it' => 'Il montaggio e la colonna sonora costruiscono un\'atmosfera ipnotica dall\'inizio alla fine.',
                        'ja' => '編集とサウンドトラックが最初から最後まで催眠的な雰囲気を作り出しています。',
                    ],
                ],
            ],
            [
                'language' => 'ja',
                'rating' => 10,
                'contains_spoiler' => false,
                'content' => '光と影のコントラスト、そして登場人物の繊細な感情の揺れ動きが見事に描かれた映画芸術の極致。何度観ても新しい発見がある。',
                'translations' => [
                    'tr' => 'Işık ve gölge kontrastı ile karakterlerin ince duygusal dalgalanmalarının ustalıkla işlendiği sinema sanatının zirvesi. Her izleyişte yeni bir keşif sunuyor.',
                    'en' => 'The pinnacle of film art, brilliantly depicting the contrast of light and shadow and the subtle emotional shifts of the characters. Every viewing brings a new discovery.',
                    'fr' => 'Le sommet de l\'art cinématographique, dépeignant brillamment le contraste entre l\'ombre et la lumière et les subtiles émotions des personnages.',
                    'de' => 'Der Gipfel der Filmkunst, der den Kontrast von Licht und Schatten sowie die feinen emotionalen Regungen der Figuren brillant darstellt.',
                    'es' => 'La cúspide del arte cinematográfico, retratando brillantemente el contraste de luces y sombras y los sutiles matices emocionales de los personajes.',
                    'it' => 'L\'apice dell\'arte cinematografica, che ritrae brillantemente il contrasto tra luce e ombra e le sottili sfumature emotive dei personaggi.',
                    'ja' => '光と影のコントラスト、そして登場人物の繊細な感情の揺れ動きが見事に描かれた映画芸術の極致。何度観ても新しい発見がある。',
                ],
                'comment' => [
                    'language' => 'it',
                    'content' => 'Un capolavoro senza tempo che ridefinisce il linguaggio visivo del cinema contemporaneo.',
                    'translations' => [
                        'tr' => 'Çağdaş sinemanın görsel dilini yeniden tanımlayan zamansız bir başyapıt.',
                        'en' => 'A timeless masterpiece that redefines the visual language of contemporary cinema.',
                        'fr' => 'Un chef-d\'œuvre intemporel qui redéfinit le langage visuel du cinéma contemporain.',
                        'de' => 'Ein zeitloses Meisterwerk, das die visuelle Sprache des zeitgenössischen Kinos neu definiert.',
                        'es' => 'Una obra maestra atemporal que redefine el lenguaje visual del cine contemporáneo.',
                        'it' => 'Un capolavoro senza tempo che ridefinisce il linguaggio visivo del cinema contemporaneo.',
                        'ja' => '現代映画の視覚言語を再定義する不朽の名作。',
                    ],
                ],
            ],
        ];

        $allFilms = Film::all();
        foreach ($allFilms as $idx => $film) {
            if ($film->reviews()->count() === 0) {
                $t1 = $multilingualReviewTemplates[$idx % count($multilingualReviewTemplates)];
                $t2 = $multilingualReviewTemplates[($idx + 1) % count($multilingualReviewTemplates)];

                foreach ([$t1, $t2] as $tpl) {
                    $author = $critics[$tpl['language']] ?? $mainUser;
                    $review = Review::create([
                        'user_id' => $author->id,
                        'film_id' => $film->id,
                        'rating' => $tpl['rating'],
                        'contains_spoiler' => $tpl['contains_spoiler'],
                        'language' => $tpl['language'],
                        'content' => $tpl['content'],
                        'translations' => $tpl['translations'],
                    ]);

                    if (isset($tpl['comment'])) {
                        $cTpl = $tpl['comment'];
                        $cAuthor = $critics[$cTpl['language']] ?? $mainUser;
                        Comment::create([
                            'user_id' => $cAuthor->id,
                            'review_id' => $review->id,
                            'parent_id' => 0,
                            'language' => $cTpl['language'],
                            'content' => $cTpl['content'],
                            'translations' => $cTpl['translations'],
                        ]);
                    }
                }
            }
        }

        // Rebuild editorial collections with real films
        Collection::query()->delete();

        $editorialCollections = [
            [
                'title' => 'Modern Auteur Sineması & Bilim Kurgu Seçkisi',
                'slug' => 'modern-auteur-sinemasi-seckisi',
                'description' => 'Christopher Nolan ve Denis Villeneuve sinemasından zaman, bilinç ve kozmosu sorgulayan modern klasikler.',
                'is_editorial' => true,
                'slugs' => ['inception', 'interstellar', 'oppenheimer', 'dune-part-two', 'arrival', 'blade-runner-2049'],
            ],
            [
                'title' => 'Cannes & Dünya Sineması Başyapıtları',
                'slug' => 'dunya-festivallerinden-iz-birakanlar',
                'description' => 'Bong Joon-ho, Park Chan-wook, Wim Wenders, Wong Kar-wai ve Céline Sciamma imzalı ödüllü festival başyapıtları.',
                'is_editorial' => true,
                'slugs' => ['parasite', 'oldboy', 'in-the-mood-for-love', 'portrait-of-a-lady-on-fire', 'perfect-days', 'the-great-beauty'],
            ],
            [
                'title' => 'Suç, Gerilim ve Neo-Noir Klasikleri',
                'slug' => 'suc-gerilim-ve-neo-noir-klasikleri',
                'description' => 'Martin Scorsese ve Quentin Tarantino sinemasından unutulmaz karakterler ve gerilim dolu anlatılar.',
                'is_editorial' => true,
                'slugs' => ['taxi-driver', 'goodfellas', 'the-departed', 'pulp-fiction', 'shutter-island', 'inglourious-basterds'],
            ],
        ];

        foreach ($editorialCollections as $colData) {
            $collection = Collection::create([
                'user_id' => $mainUser->id,
                'title' => $colData['title'],
                'slug' => $colData['slug'],
                'description' => $colData['description'],
                'is_editorial' => true,
            ]);

            $matchedFilms = Film::whereIn('slug', $colData['slugs'])->get();
            foreach ($matchedFilms->values() as $pos => $film) {
                $collection->films()->attach($film->id, [
                    'position' => $pos + 1,
                    'curator_note' => "{$film->director} yönetiminde, sinema dilini zirveye taşıyan seçki eseri.",
                ]);
            }
        }

        // Seed Director & Actor Interviews attached to films
        $inception = Film::where('slug', 'inception')->first();
        $winterSleep = Film::where('slug', 'winter-sleep')->first();
        $parasite = Film::where('slug', 'parasite')->first();
        $duneTwo = Film::where('slug', 'dune-part-two')->first();
        $portrait = Film::where('slug', 'portrait-of-a-lady-on-fire')->first();

        $interviewsData = [
            [
                'slug' => 'christopher-nolan-ile-ruya-mimarisi-ve-zaman-uzerine',
                'title' => 'Christopher Nolan ile Rüya Mimarisi ve Sinemada Zamanın Bükülmesi Üzerine',
                'interviewee_name' => 'Christopher Nolan',
                'interviewee_role' => 'yonetmen',
                'film_id' => $inception?->id,
                'person_id' => Person::where('slug', 'christopher-nolan')->value('id'),
                'user_id' => $yapimciUser->id,
                'approved_by' => $webAdminUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(5),
                'excerpt' => 'Bilinçaltının katmanlarını fiziksel setlerle inşa etmek ve seyircinin zaman algısını kurgu masasında yeniden şekillendirmek üzerine kapsamlı bir söyleşi.',
                'content' => "Soru: Başlangıç (Inception) filminde rüya katmanlarını tasarlarken mimariyi bir anlatı aracına dönüştürdünüz. Bu fikir nasıl doğdu?\n\nChristopher Nolan: Sinema doğası gereği rüya görmeye çok benzer. Karanlık bir salona girersiniz ve perdedeki dünyanın fizik kurallarını sorgulamadan kabul edersiniz. Cobb ve ekibinin yaptığı şey aslında film yapım sürecinin bir metaforudur: Mimar prodüksiyon tasarımcısıdır, kalpazan oyuncudur, Cobb ise yönetmendir.\n\nSoru: Bilgisayar efektleri yerine döner koridor gibi devasa fiziksel setler kurmakta neden ısrar ettiniz?\n\nChristopher Nolan: Oyuncuların yerçekimsizliği veya bükülen mekanı gerçekten deneyimlemesi gerekiyordu. Kamera önünde gerçek bir fiziksel gerilim olduğunda seyirci bunu sezgisel olarak hisseder.",
            ],
            [
                'slug' => 'leonardo-dicaprio-ile-cobb-karakterinin-vicdan-labirenti',
                'title' => 'Leonardo DiCaprio: "Cobb\'un Asıl Hapishanesi Kendi Suçluluk Duygusuydu"',
                'interviewee_name' => 'Leonardo DiCaprio',
                'interviewee_role' => 'oyuncu',
                'film_id' => $inception?->id,
                'person_id' => Person::where('slug', 'leonardo-dicaprio')->value('id'),
                'user_id' => $webAdminUser->id,
                'approved_by' => $mainUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(4),
                'excerpt' => 'Leonardo DiCaprio, yüksek tempolu bir soygun anlatısının merkezindeki duygusal yas sürecini ve karakter inşasını anlatıyor.',
                'content' => "Soru: Devasa ölçekli bir bilim kurgu filminde karakterin duygusal pusulasını nasıl korudunuz?\n\nLeonardo DiCaprio: Senaryoyu ilk okuduğumda beni çeken şey katmanlı rüya kuralları değil, Cobb ile Mal arasındaki trajik aşk hikayesiydi. Eğer Cobb'un eve dönme arzusu ve vicdan azabı gerçekçi olmasaydı, tüm o görsel ihtişam duygusal ağırlığını kaybederdi.\n\nSoru: Son sahnedeki topaç hakkında sizin yorumunuz nedir?\n\nLeonardo DiCaprio: Cobb o anda artık topaca bakmıyor bile. Çocuklarının yüzüne bakmayı seçiyor; onun için gerçeklik artık kabul ettiği duygusal hakikattir.",
            ],
            [
                'slug' => 'nuri-bilge-ceylan-ve-haluk-bilginer-ile-kis-uykusu-soylesisi',
                'title' => 'Kapadokya Bozkırında Vicdan ve Aydın İkilemi: Kış Uykusu Söyleşisi',
                'interviewee_name' => 'Haluk Bilginer',
                'interviewee_role' => 'oyuncu',
                'film_id' => $winterSleep?->id,
                'person_id' => Person::where('slug', 'haluk-bilginer')->value('id'),
                'user_id' => $yonetmenUser->id,
                'approved_by' => $webAdminUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(3),
                'excerpt' => 'Aydın karakterinin kendi kurduğu ahlaki kalenin ardına saklanışı, Çehovvari diyaloglar ve uzun planların oyunculuk disiplini üzerine.',
                'content' => "Soru: Aydın karakteri kendisini son derece rasyonel ve erdemli görürken çevresindeki insanları kelimelerle kuşatıyor. Bu karakteri canlandırırken nasıl bir yaklaşım benimsediniz?\n\nHaluk Bilginer: Aydın kötü bir insan olduğunu düşünmüyor; zaten trajedisi ve tehlikesi de burada başlıyor. Kendi zekasına ve bilgisine o kadar hayran ki, Nihal ile ya da Hamdi ailesiyle kurduğu her ilişkide aslında kendi üstünlüğünü onaylatmak istiyor.\n\nSoru: 20 dakikayı aşan kesintisiz diyalog sahnelerinde ritmi nasıl tuttunuz?\n\nHaluk Bilginer: Tiyatro disiplini burada çok yardımcı oldu ama sinemada kamera gözünüzün içindeki en ufak tereddüdü bile yakalar. Nuri Bilge ile her kelimenin alt metnini, her suskunluğun ağırlığını defalarca tartarak çalıştık.",
            ],
            [
                'slug' => 'bong-joon-ho-ve-song-kang-ho-ile-parazit-ve-dikey-mimari',
                'title' => 'Merdivenlerin Politikası: Bong Joon-ho & Song Kang-ho ile Parazit Üzerine',
                'interviewee_name' => 'Song Kang-ho',
                'interviewee_role' => 'oyuncu',
                'film_id' => $parasite?->id,
                'person_id' => Person::where('slug', 'song-kang-ho')->value('id'),
                'user_id' => $yapimciUser->id,
                'approved_by' => $webAdminUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(2),
                'excerpt' => 'Yarı bodrum kattan güneşli bahçeye uzanan sınıfsal uçurumun kamera hareketleri ve oyunculuk nüanslarıyla anlatımı.',
                'content' => "Soru: Ki-taek karakteri komediden trajediye çok keskin bir geçiş yaşıyor. Bu ton değişimini nasıl dengelediniz?\n\nSong Kang-ho: Bong Joon-ho'nun sinemasında mizah ve dehşet birbirinden ayrı durmaz; aynı madalyonun iki yüzüdür. Ki-taek'in yüzündeki o çaresiz gülümseme, koku meselesi ortaya çıktığında yavaş yavaş kırılan bir onurun maskesidir.",
            ],
            [
                'slug' => 'denis-villeneuve-ile-arrakis-colu-ve-gorsel-kehanet',
                'title' => 'Denis Villeneuve: "Diyalogdan Arınmış Saf Sinema Dilini Çölde Aradım"',
                'interviewee_name' => 'Denis Villeneuve',
                'interviewee_role' => 'yonetmen',
                'film_id' => $duneTwo?->id,
                'person_id' => Person::where('slug', 'denis-villeneuve')->value('id'),
                'user_id' => $yapimciUser->id,
                'approved_by' => null,
                'status' => 'pending',
                'published_at' => null,
                'excerpt' => 'Yapımcı tarafından sisteme yeni girilen ve WebAdmin onayı bekleyen özel röportaj kaydı.',
                'content' => "Soru: Dune: Çöl Gezegeni Bölüm İki'de Paul Atreides'in yükselişini bir kahramanlık destanı yerine trajik bir uyarı olarak kurguladınız.\n\nDenis Villeneuve: Frank Herbert kitabı yazdığında karizmatik liderlerin ve mesih figürlerinin tehlikesini anlatmak istemişti. Biz de görsel dili ve ses tasarımını bu hipnotik ama ürkütücü gücü hissettirecek şekilde kurduk.",
            ],
        ];

        foreach ($interviewsData as $intItem) {
            Interview::updateOrCreate(
                ['slug' => $intItem['slug']],
                $intItem
            );
        }

        // Seed Cinema Articles (Sinema Yazıları)
        $articlesData = [
            [
                'slug' => 'mekan-zaman-ve-tasra-nuri-bilge-ceylan-sinemasinda-sessizligin-estetigi',
                'title' => 'Mekan, Zaman ve Taşra: Nuri Bilge Ceylan Sinemasında Sessizliğin Estetiği',
                'category' => 'Auteur Kuramı',
                'excerpt' => 'Uzak\'tan Kuru Otlar Üstüne\'ye uzanan filmografide doğanın bir arka plan olmaktan çıkıp karakterlerin iç dünyasını yansıtan başat bir özneye dönüşümü.',
                'film_id' => $winterSleep?->id,
                'user_id' => $yonetmenUser->id,
                'approved_by' => $webAdminUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(6),
                'cover_image' => $winterSleep?->poster_url,
                'content' => "Çağdaş dünya sinemasında zamanı yavaşlatarak hakikatin kıyısında dolaşan çok az yönetmen vardır. Nuri Bilge Ceylan sinemasında taşra, yalnızca coğrafi bir mekan değil; insanın kendi içindeki yabancılaşmayla yüzleştiği varoluşsal bir laboratuvardır.\n\nKış Uykusu ve Bir Zamanlar Anadolu'da filmlerinde rüzgarın sesi, bozkırın sarısı ve kar altındaki sessizlik, karakterlerin söyleyemediği her cümlenin yerini alır. Kamera acele etmez; çünkü insan ruhunun çelişkileri ancak bekledikçe, sessizlik uzadıkça görünür hale gelir.\n\nÖzellikle aydın-halk gerilimi ve ahlaki üstünlük yanılsaması, Ceylan'ın Çehov ve Dostoyevski'den devralıp Anadolu coğrafyasıyla harmanladığı en güçlü dramatik damardır.",
            ],
            [
                'slug' => 'dikey-sinif-catismasi-ve-mimari-metaforlar-parazit-okumasi',
                'title' => 'Dikey Sınıf Çatışması ve Mimari Metaforlar: Parazit Okuması',
                'category' => 'Film Analizi',
                'excerpt' => 'Bong Joon-ho\'nun merdivenleri, pencereleri ve yağmur suyunu kullanarak kurduğu kusursuz görsel sınıf analizi.',
                'film_id' => $parasite?->id,
                'user_id' => $webAdminUser->id,
                'approved_by' => $mainUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(4),
                'cover_image' => $parasite?->poster_url,
                'content' => "Sinema tarihinde mekanın ideolojik bir aygıta dönüştüğü en çarpıcı örneklerden biri kuşkusuz Parazit (Gisaengchung) filmidir. Filmde sosyal hiyerarşi yatay değil, tamamen dikey bir eksende kurulur.\n\nPark ailesinin tepedeki güneş alan minimalist malikanesi ile Kim ailesinin sokak seviyesinin altındaki yarı-bodrum evi (banjiha) arasındaki mesafe, bitmek bilmeyen merdivenlerle ölçülür. Yağmur yağdığında üst sınıf için bahçede kamp kurulan romantik bir doğa olayı yaşanırken, aynı su merdivenlerden aşağı akarak alt sınıfın evini kanalizasyonla doldurur.\n\nBong Joon-ho bu keskin sosyolojik gözlemi didaktik bir söylemle değil, kusursuz bir mizansen ve kadraj geometrisiyle anlatır.",
            ],
            [
                'slug' => 'bakisin-poetikasi-alev-almis-bir-genc-kizin-portresi',
                'title' => 'Bakışın Poetikası ve Ressamın Belleği: Alev Almış Bir Genç Kızın Portresi',
                'category' => 'Sinema Estetiği',
                'excerpt' => 'Céline Sciamma sinemasında bakan ile bakılan arasındaki hiyerarşinin yıkılışı ve Orpheus mitinin yeniden yazımı.',
                'film_id' => $portrait?->id,
                'user_id' => $izleyiciUser->id,
                'approved_by' => $webAdminUser->id,
                'status' => 'approved',
                'published_at' => now()->subDays(2),
                'cover_image' => $portrait?->poster_url,
                'content' => "Sanat tarihinde portre geleneği çoğunlukla ressamın özneye yukarıdan baktığı tek yönlü bir iktidar ilişkisidir. Céline Sciamma ise Alev Almış Bir Genç Kızın Portresi'nde bu ilişkiyi eşitlikçi bir ortaklığa dönüştürür.\n\nMarianne ve Héloïse arasındaki bakış, sahiplenmeye değil hatırlamaya dayanır. Film boyunca müziğin neredeyse hiç kullanılmaması, yalnızca fırça darbelerinin, dalga seslerinin ve Vivaldi'nin Fırtına bölümünün duyulması, müziği dramatik bir dolgu malzemesi olmaktan çıkarıp başlı başına bir olaya dönüştürür.",
            ],
            [
                'slug' => 'modern-bilim-kurguda-zamanin-mimarisi-nolan-ve-villeneuve',
                'title' => 'Modern Bilim Kurguda Zamanın Mimarisi: Nolan ve Villeneuve Karşılaştırması',
                'category' => 'Karşılaştırmalı Sinema',
                'excerpt' => 'Yönetmen tarafından kaleme alınan ve WebAdmin yayın onayı bekleyen kapsamlı sinema makalesi.',
                'film_id' => $inception?->id,
                'user_id' => $yonetmenUser->id,
                'approved_by' => null,
                'status' => 'pending',
                'cover_image' => $inception?->poster_url,
                'content' => "Christopher Nolan ve Denis Villeneuve, 21. yüzyıl gişe sinemasını felsefi bilim kurguyla buluşturan iki büyük auteur olarak öne çıkıyor. Nolan zamanı mekanik bir saat hassasiyetiyle, paralel kurgular ve matematiksel yapılar üzerinden büküp yeniden inşa ederken; Villeneuve zamanı dilsel, sezgisel ve atmosferik bir deneyim olarak ele alır.\n\nInterstellar ve Arrival yan yana okunduğunda, doğrusal olmayan zaman algısının insanın kayıp ve yas duygusuyla nasıl başa çıktığını gösteren iki farklı sinematografik yanıt görürüz.",
            ],
        ];

        foreach ($articlesData as $artItem) {
            Article::updateOrCreate(
                ['slug' => $artItem['slug']],
                $artItem
            );
        }

        // Seed Festival & Award History (FilmAward)
        FilmAward::query()->delete();

        $awardsSeed = [
            ['film_slug' => 'winter-sleep', 'person_slug' => 'nuri-bilge-ceylan', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'Altın Palmiye (Palme d\'Or)', 'year' => 2014, 'result' => 'winner'],
            ['film_slug' => 'winter-sleep', 'person_slug' => 'nuri-bilge-ceylan', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'FIPRESCI Uluslararası Eleştirmenler Ödülü', 'year' => 2014, 'result' => 'winner'],
            ['film_slug' => 'once-upon-a-time-in-anatolia', 'person_slug' => 'nuri-bilge-ceylan', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'Jüri Büyük Ödülü (Grand Prix)', 'year' => 2011, 'result' => 'winner'],
            ['film_slug' => 'parasite', 'person_slug' => 'bong-joon-ho', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'Altın Palmiye (Palme d\'Or)', 'year' => 2019, 'result' => 'winner'],
            ['film_slug' => 'parasite', 'person_slug' => 'bong-joon-ho', 'festival_name' => 'Akademi Ödülleri (Oscar)', 'award_name' => 'En İyi Film & En İyi Yönetmen', 'year' => 2020, 'result' => 'winner'],
            ['film_slug' => 'oppenheimer', 'person_slug' => 'christopher-nolan', 'festival_name' => 'Akademi Ödülleri (Oscar)', 'award_name' => 'En İyi Film & En İyi Yönetmen', 'year' => 2024, 'result' => 'winner'],
            ['film_slug' => 'oppenheimer', 'person_slug' => 'cillian-murphy', 'festival_name' => 'Akademi Ödülleri (Oscar)', 'award_name' => 'En İyi Erkek Oyuncu', 'year' => 2024, 'result' => 'winner'],
            ['film_slug' => 'inception', 'person_slug' => 'wally-pfister', 'festival_name' => 'Akademi Ödülleri (Oscar)', 'award_name' => 'En İyi Görüntü Yönetimi', 'year' => 2011, 'result' => 'winner'],
            ['film_slug' => 'blade-runner-2049', 'person_slug' => 'roger-deakins', 'festival_name' => 'Akademi Ödülleri (Oscar)', 'award_name' => 'En İyi Görüntü Yönetimi', 'year' => 2018, 'result' => 'winner'],
            ['film_slug' => 'portrait-of-a-lady-on-fire', 'person_slug' => 'celine-sciamma', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'En İyi Senaryo Ödülü', 'year' => 2019, 'result' => 'winner'],
            ['film_slug' => 'in-the-mood-for-love', 'person_slug' => 'tony-leung-chiu-wai', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'En İyi Erkek Oyuncu', 'year' => 2000, 'result' => 'winner'],
            ['film_slug' => 'pulp-fiction', 'person_slug' => 'quentin-tarantino', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'Altın Palmiye (Palme d\'Or)', 'year' => 1994, 'result' => 'winner'],
            ['film_slug' => 'taxi-driver', 'person_slug' => 'martin-scorsese', 'festival_name' => 'Cannes Film Festivali', 'award_name' => 'Altın Palmiye (Palme d\'Or)', 'year' => 1976, 'result' => 'winner'],
        ];

        foreach ($awardsSeed as $aw) {
            $film = Film::where('slug', $aw['film_slug'])->first();
            if ($film) {
                $person = Person::where('slug', $aw['person_slug'])->first();
                FilmAward::create([
                    'film_id' => $film->id,
                    'person_id' => $person?->id,
                    'festival_name' => $aw['festival_name'],
                    'award_name' => $aw['award_name'],
                    'year' => $aw['year'],
                    'result' => $aw['result'],
                ]);
            }
        }

        // Set "Film of the Day" (Günün Filmi) showcase & User Favorite 4 Films ("Vitrin")
        if ($winterSleep) {
            Film::query()->where('is_film_of_the_day', true)->update(['is_film_of_the_day' => false]);
            $winterSleep->update([
                'is_film_of_the_day' => true,
                'curator_pitch' => 'Kapadokya\'nın karlı bozkırında, kendi kurduğu ahlaki fildişi kulede yaşayan emekli tiyatrocu Aydın\'ın vicdan, kibir ve taşra gerçekliğiyle yüzleşmesi. Çehov öykülerinden beslenen diyalogları ve Gökhan Tiryaki\'nin dingin kamerasıyla modern dünya sinemasının zirvelerinden biri.',
            ]);
        }

        $yonetmenUser->update([
            'bio' => 'Fotoğraf ve sinemada zamanın akışını, taşranın sessizliğini ve insan ruhunun çelişkilerini araştıran yönetmen ve senarist.',
        ]);

        $favSlugs = ['winter-sleep', 'once-upon-a-time-in-anatolia', 'in-the-mood-for-love', 'taxi-driver'];
        $favFilms = Film::whereIn('slug', $favSlugs)->pluck('id')->all();
        if (! empty($favFilms)) {
            $syncFavs = [];
            foreach (array_values($favFilms) as $idx => $fId) {
                $syncFavs[$fId] = ['position' => $idx + 1];
            }
            $yonetmenUser->favoriteFilms()->sync($syncFavs);
            $izleyiciUser->favoriteFilms()->sync($syncFavs);
        }

        $this->call(FilmAwardSeeder::class);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSocialSeeder::class);
        }
    }
}
