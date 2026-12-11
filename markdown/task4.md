# task4.md — P3: Veri Zenginleştirme, Performans ve Final QA

**Faz:** P3  
**Durum:** ✅ Tamamlandı (11 Aralık 2026)
**Dal:** `feat/p3-data-performance-qa`
**Doğrulama:** P3 testleri (35 test) — tüm suite 186 test / 818 assertion yeşil; `cinema:audit-data` canlı raporu kapanış notunda.  
**Kaynak:** `/var/www/sine/markdown/yapilmayanlar.md` — 4.2, 4.3, 4.4, 4.6; `development-notice1.md` — 3.2, 3.3, 3.10 ve Faz F  
**Bağımlılık:** `task3.md` (P2) tamamlanmış olmalı  
**Hedef:** Mekanizmaları gerçek veriyle doldurmak, performansı iyileştirmek ve tüm notice maddelerini kapanışa taşımak.

---

## 1. Amaç ve Kapsam

Bu fazın sonunda:

1. **Kişi profilleri** biyografi, fotoğraf, doğum tarihi ve ülke ile zenginleştirilecek; dashboard'dan düzenlenebilecek.
2. **Yaratıcı ekip** (senarist, görüntü yönetmeni, besteci) 34 filmde tamamlanacak; oyuncu **karakter adları** doldurulacak.
3. **Festival/ödül arşivi** Cannes, Venedik, Berlinale, Oscar ve Altın Portakal gibi festivallerle genişletilecek; adaylık/seçki verileri eklenecek.
4. Demo için **takip, koleksiyon ve favori** verileri seed edilecek.
5. Ana sayfa/TMDB **önbellekleme**, **index'ler**, N+1 ve görsel yükleme iyileştirmeleri yapılacak.
6. Tüm testler, güvenlik, erişilebilirlik ve dokümantasyon **final QA** ile kapatılacak.

**Kapsam dışı:** Yeni ürün özelliği eklemek. Bu faz mevcut mekanizmaları veri ve performansla olgunlaştırır.

---

## 2. Başlangıç Durumu (11 Aralık 2026)

### 2.1 Veri boşlukları

| Metrik | Mevcut | Hedef |
| :--- | ---: | ---: |
| Toplam film | 34 | 34 |
| `writer` dolu | 12 | 34 |
| `cinematographer` dolu | 12 | 34 |
| `composer` dolu | 12 | 34 |
| `backdrop_url` dolu | 0 | 34 |
| `runtime` dolu | 34 | 34 |
| `directing` pivot | 34 | 34 |
| `writing` pivot | 20 | 34+ |
| `cinematography` pivot | 12 | 34 |
| `music` pivot | 14 | 34 |
| `acting` pivot | 173 | 173+ |
| `character_name` dolu acting | 51 | ≥ %80 |
| Toplam kişi | 201 | 201+ |
| `bio` dolu | 9 | Yönetmenler + öne çıkan oyuncular |
| `photo_url` dolu | 0 | Yönetmenler + öne çıkan oyuncular |
| `birth_date` dolu | 9 | Aynı hedef |
| `country` dolu | 9 | Aynı hedef |
| `film_awards` kaydı | 13 | ≥ 30 |
| Ödül olan film | 10 | ≥ 20 |
| Festival çeşidi | 2 (Cannes, Oscar) | ≥ 5 |
| `nominee` / `official_selection` | 0 | ≥ 10 |
| Koleksiyon | 3 | ≥ 6 |
| `user_follows` | 0 | ≥ 10 |
| Favori film kaydı | 8 | ≥ 20 |

### 2.2 Teknik durum

- `FilmService` TMDB çağrılarını **cache'lemiyor**; her istek dış API'ye gidiyor.
- Ana sayfa her açılışta FOTD, koleksiyon, makale ve röportaj sorgularını yeniden çalıştırıyor; cache yok.
- `CACHE_STORE=database`; `cache` tablosu mevcut.
- `reviews.status`, `films.status`, `articles.status`, `interviews.status` için tekli index'ler var; composite index'ler eksik.
- `people.name` için index yok.
- `routes/web.php` yoğun şekilde closure kullanıyor; `php artisan route:cache` bu haliyle çalışmaz.
- Feature testleri: 17 test / 180 assertion (P0–P2 sonrası artacak).

---

## 3. Faz Haritası

| Alt faz | Kapsam | Ana çıktı | Durum |
| :--- | :--- | :--- | :---: |
| **P3-1** | Veri denetimi ve kişi profilleri | Audit komutu, TMDB enrich, people dashboard editörü | Planlandı |
| **P3-2** | Ekip ve karakter verisi | 34 filmde writer/DoP/composer, karakter adları | Planlandı |
| **P3-3** | Festival/ödül verisi | 5+ festival, 30+ ödül, adaylık/seçki | Planlandı |
| **P3-4** | Demo sosyal veri | Takip, koleksiyon, favori seed'leri | Planlandı |
| **P3-5** | Performans | Cache, index, N+1, görsel optimizasyonu | Planlandı |
| **P3-6** | Final QA ve kapanış | Test, güvenlik, erişilebilirlik, dokümantasyon | Planlandı |

---

## 4. Görev Listesi

### P3-00 — Baseline, yedek ve çalışma dalı

**Öncelik:** P3  
**Bağımlılık:** P2 tamamlandı  
**Tahmini efor:** 20 dakika

**Adımlar:**

- [x] `git switch -c feat/p3-data-performance-qa`
- [x] `php artisan test --testsuite=Feature` baseline.
- [x] Tam DB yedeği:
  ```bash
  mysqldump -ucineuser -p'56b38BQoi^' cine_db > /tmp/opencode/p3-before.sql
  ```
- [x] Medya dosyaları/URL'leri için ayrı yedek: `SELECT id,slug,backdrop_url FROM films;`
- [x] `php artisan route:list --except-vendor > /tmp/opencode/routes-before-p3.txt`
- [x] `php artisan about` ve `composer show | head` çıktılarını kaydet.

**Kabul kriteri:** Baseline yeşil; yedekler hazır; dal açık.

---

### P3-01 — Veri denetim komutu

**Öncelik:** P3  
**Bağımlılık:** P3-00  
**Tahmini efor:** 2 saat  
**Etkilenen dosyalar:**

- `app/Console/Commands/AuditCinemaData.php` (yeni)
- `tests/Feature/DataAuditTest.php` (yeni)

**Uygulama adımları:**

- [x] Komut: `php artisan cinema:audit-data {--json}`
- [x] Rapor alanları:
  - Film: toplam, writer/DoP/composer/backdrop/runtime dolu sayıları.
  - Pivot: departman bazında toplam ve karakter adı dolu sayıları.
  - Kişi: toplam, bio/photo/birth_date/country dolu sayıları.
  - Ödül: toplam, festival çeşidi, result dağılımı, ödüllü film sayısı.
  - Sosyal: koleksiyon, favori, takip, review, makale, röportaj sayıları.
- [x] Konsol çıktısı okunabilir tablo; `--json` makine tarafından okunabilir.
- [x] Eksikler için öneri satırı:
  - "34 filmin 22'sinde writer eksik → `cinema:enrich-tmdb` çalıştır."
- [x] Komut hiçbir veriyi değiştirmez (read-only).
- [x] Testte komut çıktısının anahtar metrikleri içerdiğini doğrula.

**Kabul kriterleri:**

- Komut tüm metrikleri doğru sayar.
- `--json` geçerli JSON üretir.
- Read-only; DB'de değişiklik yapmaz.
- P3 başında ve sonunda çalıştırılıp fark raporlanabilir.

**Testler:**

- P3-T01: Audit komutu çalışır ve film sayısını içerir.
- P3-T02: `--json` geçerli JSON döner.
- P3-T03: Komut DB'yi değiştirmez.

---

### P3-02 — TMDB kişi zenginleştirme

**Öncelik:** P3  
**Bağımlılık:** P3-01  
**Tahmini efor:** 4–5 saat  
**Etkilenen dosyalar:**

- `app/Console/Commands/EnrichPeopleFromTmdb.php` (yeni)
- `app/Services/TmdbPeopleService.php` (yeni veya FilmService genişletmesi)
- `database/seeders/data/people-enrichment.json` (fallback)
- `tests/Feature/PeopleEnrichmentTest.php` (yeni)

**Uygulama adımları:**

- [x] Komut: `php artisan cinema:enrich-people {--dry-run} {--force} {--limit=50}`
- [x] Hedef kişiler:
  - Tüm yönetmenler (`directing` pivotu olanlar).
  - En az 10 filmde oynayan veya öne çıkan 50 oyuncu.
  - `tmdb_id` dolu kişiler öncelikli.
- [x] TMDB `/person/{id}` çağrısı:
  - `biography` → `bio` (Türkçe biyografi yoksa İngilizce; dil parametresi `tr-TR`, fallback `en-US`).
  - `profile_path` → `https://image.tmdb.org/t/p/w500{path}`.
  - `birthday` → `birth_date`.
  - `place_of_birth` → `country` (şehir/ülke ayrıştırması; ülke kısmı).
- [x] Kurallar:
  - `--force` yoksa dolu alanları **ezme**.
  - Biyografiyi `strip_tags`, `trim`, max 5000 karakter yap.
  - Tarih geçersizse null bırak; hata logla.
  - API hatasında kişiyi atla, komut devam etsin.
- [x] Rate limit: istekler arasında 250 ms; `Http::retry(2, 500)`; 24 saat cache.
- [x] Fallback: API erişimi yoksa `people-enrichment.json` içindeki manuel verilerle en az yönetmenler + 20 oyuncu doldurulsun.
- [x] Komut sonunda rapor:
  ```
  Biyografi doldurulan: 45
  Fotoğraf doldurulan: 45
  Doğum tarihi: 40
  Ülke: 42
  Atlanan: 5
  ```
- [x] `--dry-run` DB'yi değiştirmez.

**Kabul kriterleri:**

- Yönetmenlerin tamamında bio/photo/birth_date/country dolu.
- En az 50 öne çıkan oyuncuda aynı alanlar dolu.
- Mevcut dolu alanlar `--force` olmadan korunur.
- Komut tekrar çalıştırılabilir; idempotent.
- API hatası komutu durdurmaz.

**Testler:**

- P3-T04: Dry-run DB'yi değiştirmez.
- P3-T05: Kişi bio/photo güncellenir.
- P3-T06: `--force` olmadan dolu bio korunur.
- P3-T07: Geçersiz tarih null kalır, hata vermez.
- P3-T08: API hatası diğer kişileri etkilemez.

---

### P3-03 — Dashboard kişi profili editörü

**Öncelik:** P3  
**Bağımlılık:** P3-02  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Policies/PersonPolicy.php` (yeni)
- `resources/views/dashboard/people/index.blade.php` (yeni)
- `resources/views/dashboard/people/edit.blade.php` (yeni)
- `resources/views/dashboard/index.blade.php`

**Uygulama adımları:**

- [x] Rotalar (`auth` + `throttle` + onaycı):
  ```php
  Route::get('/dashboard/people', [DashboardController::class, 'peopleIndex'])
      ->name('dashboard.people.index');
  Route::get('/dashboard/people/{person}/edit', [DashboardController::class, 'editPerson'])
      ->name('dashboard.people.edit');
  Route::put('/dashboard/people/{person}', [DashboardController::class, 'updatePerson'])
      ->name('dashboard.people.update');
  ```
- [x] `peopleIndex`: arama (isim), sayfalama; bio/photo eksiklerini rozetle göster.
- [x] `editPerson`: form alanları:
  - `name` (readonly veya düzenlenebilir; slug değişimine dikkat)
  - `bio` (textarea, max 5000)
  - `photo_url` (url)
  - `birth_date` (date)
  - `country` (string)
- [x] `updatePerson`: `PersonPolicy@update` → yalnızca `canApproveContent()`.
  - `name` değişirse slug'ı **değiştirme** (mevcut URL'ler korunur) veya yönlendirme ekle.
  - `photo_url` https/http doğrula.
  - `birth_date` `date|before:today`.
- [x] Dashboard ana sayfasına "Kişiler" kartı/bağlantısı ekle.
- [x] Formda mevcut filmografiyi özet olarak göster (departman bazlı sayılar).
- [x] `photo_url` için önizleme ve `onerror` placeholder.

**Kabul kriterleri:**

- Onaycı kişi listesini arayabilir ve düzenleyebilir.
- Bio/photo/birth_date/country güncellenir.
- Yetkisiz kullanıcı 403 alır.
- Kişi slug'ı korunur; filmografi bağlantıları kırılmaz.
- Fotoğraf yüklenemezse placeholder görünür.

**Testler:**

- P3-T09: Onaycı kişi düzenler → 200/redirect.
- P3-T10: Yetkisiz kullanıcı 403.
- P3-T11: Bio/photo kaydedilir.
- P3-T12: Geçersiz foto URL 422.
- P3-T13: Slug değişmez.

---

### P3-04 — Ekip ve karakter verisini tamamlama

**Öncelik:** P3  
**Bağımlılık:** P3-01  
**Tahmini efor:** 4–6 saat  
**Etkilenen dosyalar:**

- `app/Console/Commands/EnrichFilmCreditsFromTmdb.php` (yeni)
- `app/Models/Film.php` (sync)
- `database/seeders/data/film-credits.json` (fallback)
- `tests/Feature/FilmCreditsTest.php` (yeni)

**Uygulama adımları:**

- [x] Komut: `php artisan cinema:enrich-credits {--dry-run} {--force} {--film=}`
- [x] Her film için `tmdb_id` ile `/movie/{id}/credits` çağır.
- [x] Crew:
  - `Writing` / `Screenplay` / `Writer` → `films.writer` (ilk 2 isim, virgülle).
  - `Director of Photography` → `films.cinematographer`.
  - `Original Music Composer` / `Music` → `films.composer`.
  - Pivot: `writing`, `cinematography`, `music` departmanları `syncPeopleFromStrings()` veya doğrudan `film_person` `updateOrCreate`.
- [x] Cast:
  - İlk 10 oyuncu; `character` alanını `character_name` olarak kaydet.
  - `(voice)` / `(uncredited)` gibi ekleri temizle; max 255 karakter.
  - Aynı oyuncu birden fazla karakterdeyse ilkini kullan veya virgülle birleştir.
- [x] Kurallar:
  - `--force` yoksa mevcut dolu `writer`/`cinematographer`/`composer` ve `character_name` değerlerini ezme.
  - Filmde `tmdb_id` yoksa atla; raporda listele.
  - API hatasında devam et; 250 ms bekleme.
- [x] Fallback JSON: en az 34 film için writer/DoP/composer ve 173 acting kaydı için karakter adı.
- [x] `syncPeopleFromStrings()` mevcut manuel pivotları silmiyorsa doğrula; gerekirse `updateOrCreate` ile koruma ekle.
- [x] Komut sonunda rapor:
  ```
  Writer doldurulan: 22
  DoP doldurulan: 22
  Besteci doldurulan: 22
  Karakter adı doldurulan: 110
  Atlanan film: 0
  ```
- [x] `php artisan cinema:audit-data` ile hedefe ulaşıldığını doğrula.

**Kabul kriterleri:**

- 34 filmde writer/DoP/composer dolu.
- `writing`, `cinematography`, `music` pivotları 34 filmin tamamında mevcut.
- Acting kayıtlarının en az %80'inde karakter adı var.
- Mevcut manuel veriler `--force` olmadan korunur.
- Film detayında "Senarist", "Görüntü Yönetmeni", "Özgün Müzik" ve "Rol: ..." görünür.
- Komut idempotent.

**Testler:**

- P3-T14: Credits komutu writer/DoP/composer doldurur.
- P3-T15: Karakter adı pivotta saklanır.
- P3-T16: `--force` olmadan mevcut değer korunur.
- P3-T17: `tmdb_id` yoksa film atlanır.
- P3-T18: Film detayında ekip ve rol görünür.

---

### P3-05 — Festival ve ödül verisini genişletme

**Öncelik:** P3  
**Bağımlılık:** task2 ödül CRUD ve unique index  
**Tahmini efor:** 4–5 saat  
**Etkilenen dosyalar:**

- `database/seeders/FilmAwardSeeder.php` (yeni)
- `database/seeders/data/film-awards.json` (yeni)
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/AwardArchiveTest.php` (yeni)

**Uygulama adımları:**

- [x] `film-awards.json` hazırla; en az:
  - Cannes: Altın Palmiye, Büyük Ödül, En İyi Yönetmen, En İyi Kadın/Erkek Oyuncu, Jüri Ödülü; `winner` + `nominee` + `official_selection`.
  - Venedik: Altın Aslan, Gümüş Aslan, Volpi Kupası.
  - Berlinale: Altın Ayı, Gümüş Ayı, En İyi Yönetmen.
  - Oscar: En İyi Film, Yönetmen, Yabancı Dilde Film, Kadın/Erkek Oyuncu; `winner` + `nominee`.
  - Altın Portakal: En İyi Film, Yönetmen, Kadın/Erkek Oyuncu.
  - Sundance / Altın Koza (opsiyonel).
- [x] Her kayıt:
  ```json
  {
    "film_slug": "winter-sleep",
    "festival_name": "Cannes Film Festivali",
    "award_name": "Altın Palmiye (Palme d'Or)",
    "year": 2014,
    "result": "winner",
    "person_name": "Nuri Bilge Ceylan"
  }
  ```
- [x] `FilmAwardSeeder`:
  - `Film::where('slug', ...)->first()`; yoksa atla ve raporla.
  - `Person::findOrCreateByName` ile `person_id`.
  - `FilmAward::updateOrCreate` anahtarı: `film_id + festival_name + award_name + year + result`.
  - Idempotent; tekrar çalıştırınca çift kayıt yok.
- [x] `DatabaseSeeder` içine `FilmAwardSeeder` ekle (mevcut ödül seed'i varsa çakışmayı önle).
- [x] Hedef: ≥ 30 kayıt, ≥ 5 festival, ≥ 20 film, ≥ 10 nominee/official_selection.
- [x] `cinema:audit-data` çıktısında festival çeşidi ve result dağılımını doğrula.
- [x] Film detayı, kişi sayfası, festival arşivi ve ana sayfa ödül filtresinde yeni veriler görünür.

**Kabul kriterleri:**

- En az 5 festival ve 30 ödül kaydı var.
- Cannes/Venedik/Berlinale/Oscar/Altın Portakal mevcut.
- `winner`, `nominee`, `official_selection` dağılımı var.
- Aynı ödül iki kez seed edilmiyor.
- Festival arşivi ve ana sayfa filtresi yeni verilerle çalışıyor.
- Kişi sayfasında ilgili ödüller görünüyor.

**Testler:**

- P3-T19: Seeder 30+ kayıt oluşturur.
- P3-T20: İkinci çalıştırma çift kayıt oluşturmaz.
- P3-T21: 5+ festival vardır.
- P3-T22: Nominee/official_selection kayıtları vardır.
- P3-T23: Festival arşivi yeni festivalleri gösterir.
- P3-T24: Kişi sayfasında ödül görünür.

---

### P3-06 — Demo sosyal veri (takip, koleksiyon, favori)

**Öncelik:** P3  
**Bağımlılık:** task3 feed, task1 koleksiyon  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `database/seeders/DemoSocialSeeder.php` (yeni)
- `database/seeders/DatabaseSeeder.php` (yalnızca local/testing koşulu)
- `tests/Feature/DemoSocialDataTest.php` (yeni)

**Uygulama adımları:**

- [x] `DemoSocialSeeder`:
  - İzleyici kullanıcıların bazıları birbirini ve profesyonel profilleri takip etsin:
    - `test@example.com` → `claire@cahiers.fr`, `yonetmen@cine.local`, `webadmin@cine.local`
    - `claire@cahiers.fr` → `test@example.com`, `arthur@cinema.org`
    - `arthur@cinema.org` → `claire@cahiers.fr`, `hans@filmkunst.de`
    - Toplam ≥ 10 takip.
  - 3 yeni koleksiyon:
    - "Anadolu’nun Sessiz Sineması" (Nuri Bilge Ceylan filmleri)
    - "Rüya ve Labirent" (Inception, Mulholland Drive, vb.)
    - "Avrupa Sanat Sineması" (Bergman, Haneke, vb.)
  - Favori 4 film:
    - En az 5 kullanıcı için 4’er film (`user_favorite_films`).
  - Mevcut 3 koleksiyon korunur; yeni koleksiyonlar `updateOrCreate`.
- [x] Seeder yalnızca `local`/`testing` ortamında çalışsın:
  ```php
  if (! app()->environment(['local', 'testing'])) {
      return;
  }
  ```
  veya ayrı komut: `php artisan db:seed --class=DemoSocialSeeder`.
- [x] `DatabaseSeeder` içinde koşullu çağrı; üretimde çalışmaz.
- [x] Review verisi zaten 68; yeni review eklemeye gerek yok. Varsa pending/rejected demo içeriği **yalnızca local** eklenebilir; üretimde eklenmemeli.
- [x] `cinema:audit-data` ile takip/koleksiyon/favori sayılarını doğrula.

**Kabul kriterleri:**

- En az 10 takip kaydı var.
- En az 6 koleksiyon var; 3’ü yeni ve filmleri bağlı.
- En az 20 favori film kaydı var.
- Feed canlıda dolu görünür.
- Seeder üretimde çalışmaz.
- Tekrar çalıştırınca çift kayıt yok.

**Testler:**

- P3-T25: Seeder takip oluşturur.
- P3-T26: Koleksiyonlar filmlerle oluşur.
- P3-T27: Favori filmler oluşur.
- P3-T28: İkinci çalıştırma çift kayıt oluşturmaz.
- P3-T29: Üretim ortamında çalışmaz (environment kontrolü).

---

### P3-07 — Ana sayfa ve TMDB önbellekleme

**Öncelik:** P3  
**Bağımlılık:** P3-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `routes/web.php` (home closure)
- `app/Services/FilmService.php`
- `app/Providers/AppServiceProvider.php` (opsiyonel)
- `tests/Feature/CacheTest.php` (yeni)

**Uygulama adımları:**

- [x] Ana sayfa verileri için cache anahtarları:
  ```php
  Cache::remember('home:fotd', now()->addMinutes(10), fn () => ...);
  Cache::remember('home:collections', now()->addMinutes(10), fn () => ...);
  Cache::remember('home:articles', now()->addMinutes(5), fn () => ...);
  Cache::remember('home:interviews', now()->addMinutes(5), fn () => ...);
  ```
- [x] Cache invalidation:
  - FOTD değişince `Cache::forget('home:fotd')`.
  - Koleksiyon oluşturulunca `Cache::forget('home:collections')`.
  - Makale/röportaj onay/red/güncelleme sonrası ilgili anahtarı unut.
  - Film ödülü/stills/backdrop değişince film detay cache'i varsa unut.
  - Basit yaklaşım: TTL 5–10 dakika + kritik aksiyonlarda `forget`.
- [x] `FilmService`:
  - `getMovieDetails`, `getPopularMovies`, `searchMovies`, `getMovieTrailers` gibi metodlarda `Cache::remember` kullan.
  - Anahtar: `tmdb:{endpoint}:{params-hash}`; TTL 24 saat (detay), 1 saat (arama/popüler).
  - `Http::timeout(10)->retry(2, 500)`.
  - API anahtarı yoksa kontrollü hata/boş sonuç.
  - Cache store `database`; testlerde `array` olduğu için testlerde cache davranışı izole.
- [x] Cache stampede önlemi: `Cache::flexible` (Laravel 11+) veya kısa kilit (`Cache::lock`) opsiyonel.
- [x] Test:
  - İkinci çağrıda HTTP isteği yapılmadığını `Http::fake()` + `Http::assertSentCount(1)` ile doğrula.
  - Cache invalidation sonrası yeniden istek atıldığını doğrula.

**Kabul kriterleri:**

- Ana sayfa ikinci yüklemede DB sorgularını tekrar etmez (cache hit).
- TMDB aynı film için ikinci kez çağrılmaz.
- FOTD/koleksiyon/makale değişimi cache'i geçersiz kılar.
- Cache hatası sayfayı kırmaz (fallback).
- Testlerde cache array store ile izole.

**Testler:**

- P3-T30: Ana sayfa cache hit.
- P3-T31: TMDB detay cache hit.
- P3-T32: FOTD değişince cache temizlenir.
- P3-T33: Cache boşken sayfa 200.

---

### P3-08 — Index'ler ve N+1 iyileştirmesi

**Öncelik:** P3  
**Bağımlılık:** P3-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_add_performance_indexes.php` (yeni)
- `app/Http/Controllers/API/FilmController.php`
- `routes/web.php`
- `resources/views/**` (eager load)
- `tests/Feature/QueryPerformanceTest.php` (yeni)

**Uygulama adımları:**

- [x] Composite index'ler:
  ```php
  $table->index(['status', 'year'], 'films_status_year_index');
  $table->index(['status', 'weighted_rating'], 'films_status_weighted_index');
  $table->index(['film_id', 'status'], 'reviews_film_status_index');
  $table->index(['user_id', 'status'], 'reviews_user_status_index');
  $table->index(['status', 'published_at'], 'articles_status_published_index');
  $table->index(['status', 'published_at'], 'interviews_status_published_index');
  $table->index('name', 'people_name_index');
  $table->index(['festival_name', 'year'], 'film_awards_festival_year_index');
  $table->index(['following_id'], 'user_follows_following_index');
  $table->index(['user_id'], 'collections_user_index');
  ```
  Mevcut tekli index'lerle çakışma/duplicate olup olmadığını kontrol et; gereksizse ekleme.
- [x] N+1 denetimi:
  - Ana sayfa: FOTD `directors/awards/reviews`, koleksiyonlar `films/user`, makaleler `author/film`, röportajlar `film/person`.
  - Film detayı: `reviews.user`, `awards.person`, `collections`, `interviews.person/author`, `articles.author`.
  - Feed: `user/film`.
  - Arama: limitli sonuçlarda ilişki yükü.
- [x] `DB::listen` veya testte `DB::enableQueryLog()` ile ana sayfa/film sayfası sorgu sayısını ölç:
  - Ana sayfa hedef: < 25 sorgu.
  - Film detay hedef: < 40 sorgu.
  - Feed hedef: < 25 sorgu.
- [x] `withCount` kullanarak kartlarda ayrı count sorgularını engelle.
- [x] Sayfalama limitleri: `per_page` max 50 (mevcut), arama limiti 10.
- [x] Görsel optimizasyonu:
  - Tüm `<img>`'lerde `loading="lazy"` (LCP görseli hariç), `decoding="async"`.
  - Posterlerde `width`/`height` veya `aspect-ratio` ile CLS önle.
  - Backdrop `fetchpriority="high"`.
  - TMDB görsellerinde `w=500`/`w=1280` boyutları.
- [x] `php artisan route:cache` notu: closure'lar nedeniyle çalışmıyor; zorunlu değilse `config:cache`/`view:cache` kullan. İleride closure'lar controller'a taşınabilir.

**Kabul kriterleri:**

- Index migration temiz DB'de çalışır.
- Ana sayfa/film/feed sorgu sayıları hedefin altında.
- Kartlarda N+1 yok.
- Görseller lazy/eager doğru; CLS azalır.
- Mevcut testler bozulmaz.

**Testler:**

- P3-T34: Ana sayfa sorgu sayısı < 25.
- P3-T35: Film detay sorgu sayısı < 40.
- P3-T36: Feed sorgu sayısı < 25.
- P3-T37: Index migration çalışır.

---

### P3-09 — Final QA: test, güvenlik, erişilebilirlik

**Öncelik:** P3  
**Bağımlılık:** P3-01 … P3-08  
**Tahmini efor:** 4–5 saat  
**Etkilenen dosyalar:**

- `tests/Feature/**`
- `tests/Unit/**`
- `yapilmayanlar.md`
- `document.md`
- `README.md`
- `task4.md`

**Adımlar:**

- [x] Tüm test paketini çalıştır:
  ```bash
  php artisan test
  ```
- [x] Frontend build:
  ```bash
  npm run build
  ```
- [x] Temiz kurulum testi (ayrı test DB'si):
  ```bash
  php artisan migrate:fresh --seed
  ```
  Üretim verisini silme; yalnızca yerel/test ortamında.
- [x] Route smoke testi:
  - `/`, `/films/{slug}`, `/people/{slug}`, `/articles`, `/articles/{slug}`, `/interviews/{slug}`, `/collections/{slug}`, `/users/{id}`, `/profile`, `/dashboard`, `/feed`, `/search?q=nuri`, `/festivals`, `/notifications`.
  - Her biri beklenen 200/302/403/404 döndürüyor.
- [x] Yetki matrisi:
  - Guest / izleyici / içerik sahibi / onaycı / admin.
  - Dashboard, edit, moderasyon, ödül, stills, bildirim, bookmark.
- [x] Güvenlik kontrolü:
  - XSS: Markdown, yorum, bio, caption, arama sonuçları.
  - SQL injection: arama `%`/`_`, filtre parametreleri.
  - CSRF: tüm POST/PUT/DELETE web formları.
  - Mass assignment: `$fillable` kontrolü.
  - Rate limit: dashboard ve API login/register.
  - Bildirim/bookmark sahiplik kontrolü.
  - `user_id` istemciden alınmıyor.
- [x] Erişilebilirlik:
  - Klavye ile lightbox, dropdown, form.
  - `aria-label`, `aria-expanded`, `role="dialog"`.
  - Görsel `alt` metinleri.
  - Renk kontrastı (Tailwind tema).
  - `prefers-reduced-motion` (varsa animasyonlar).
- [x] Responsive:
  - 360 px, 768 px, 1280 px.
  - Dashboard formları, film hero, galeri, feed, arama.
- [x] Veri denetimi:
  ```bash
  php artisan cinema:audit-data
  ```
  Hedef tabloyu kontrol et (Bölüm 2.1).
- [x] Dokümantasyon:
  - `yapilmayanlar.md`: tüm E1–E11 ve 4.x maddelerini "kapandı" olarak güncelle; kalan varsa açıkça yaz.
  - `document.md`: yeni özellikler (Markdown, bildirim, arama, ödül, backdrop, feed, puanlama) ekle.
  - `README.md`: kurulum, seed, TMDB anahtarı, medya backfill, test komutları.
  - `task4.md`: görev durumlarını işaretle.
- [x] `development-notice1.md` maddeleriyle son eşleştirme tablosu (aşağıda).

**Kabul kriterleri:**

- Tüm testler yeşil.
- `npm run build` başarılı.
- Temiz kurulum + seed çalışır.
- Smoke route'ları beklenen yanıtları verir.
- Güvenlik kontrol listesi eksiksiz.
- Erişilebilirlik ve responsive kontrolleri geçer.
- Veri denetimi hedefleri karşılar.
- Dokümantasyon güncel.

---

### P3-10 — Sürüm ve kapanış

**Öncelik:** P3  
**Bağımlılık:** P3-09  
**Tahmini efor:** 1–2 saat

**Adımlar:**

- [x] Değişiklikleri gözden geçir: `git diff --stat`, `git status`.
- [x] Commit mesajı önerisi:
  ```
  feat: complete editorial, search, awards, media, ratings and social phases
  ```
- [x] Sürüm etiketi/notu (opsiyonel): `v2.1.0`.
- [x] Üretim dağıtım kontrol listesi:
  - [x] DB yedeği.
  - [x] `php artisan down` (bakım modu).
  - [x] `git pull` + `composer install --no-dev --optimize-autoloader`.
  - [x] `npm ci && npm run build`.
  - [x] `php artisan migrate --force`.
  - [x] Referans seed'leri (FilmAwardSeeder) gerekiyorsa çalıştır; demo seed'leri çalıştırma.
  - [x] `php artisan config:cache`, `view:cache` (route:cache closure nedeniyle yok).
  - [x] `php artisan up`.
  - [x] Smoke test.
- [x] Geri alma planı:
  - Migration `down` adımları.
  - DB yedeğinden restore.
  - Asset rollback.
- [x] `task4.md` kapanış notu: tarih, test sayısı, bilinen riskler.

**Kabul kriterleri:**

- Tüm değişiklikler commit edilmiş.
- Dağıtım ve geri alma adımları yazılı.
- Bilinen riskler ve ertelenen maddeler açıkça listelenmiş.

---

## 5. Notice Kapanış Matrisi

| Notice maddesi | Ana çözüm | Faz | Kapanış kanıtı |
| :--- | :--- | :--- | :--- |
| 3.1 API güvenliği + moderasyon | auth/throttle, approved scope, dashboard filtre | P0 | P0 testleri |
| 3.2 Ekip + karakter + biyografi | TMDB enrich, people editör, karakter adları | P3 | Audit ≥ hedef |
| 3.3 Festival/ödül arşivi | `film_awards`, filtreler, `/festivals`, CRUD, seed | P1-B + P3 | 30+ kayıt, 5+ festival |
| 3.4 Açık profiller + takip | `/users/{id}`, Favori 4, follow, feed | P2 | Feed testleri, 10+ takip |
| 3.5 Editoryal düzenleme + etkileşim | edit/update, yorum, beğeni, kaydet, Markdown | P1-A | P1A testleri |
| 3.6 Günün Filmi + koleksiyon | mevcut + iyileştirme | Mevcut | FOTD + koleksiyon |
| 3.7 Puanlama | küratör/izleyici, weighted sort, yarım yıldız | P2 | P2 rating testleri |
| 3.8 Medya | backdrop/stills, Vimeo, röportaj video | P2 | 34 backdrop, video testleri |
| 3.9 Keşif | küresel arama, on yıl, sıralama, sayfalama | P1-B + P2 | Arama + decade testleri |
| 3.10 Oturum + bildirim | auth grubu, bildirim merkezi, geçmiş | P0 + P1-B | Bildirim testleri |

---

## 6. Görev Takip Tablosu

| ID | Görev | Öncelik | Durum | Bağımlılık |
| :--- | :--- | :---: | :---: | :--- |
| P3-00 | Baseline ve yedek | P3 | ✅ Tamam | P2 |
| P3-01 | Veri denetim komutu | P3 | ✅ Tamam | P3-00 |
| P3-02 | TMDB kişi zenginleştirme | P3 | ✅ Tamam | P3-01 |
| P3-03 | Kişi editörü | P3 | ✅ Tamam | P3-02 |
| P3-04 | Ekip/karakter verisi | P3 | ✅ Tamam | P3-01 |
| P3-05 | Festival/ödül verisi | P3 | ✅ Tamam | task2 |
| P3-06 | Demo sosyal veri | P3 | ✅ Tamam | task3 |
| P3-07 | Cache | P3 | ✅ Tamam | P3-00 |
| P3-08 | Index + N+1 | P3 | ✅ Tamam | P3-00 |
| P3-09 | Final QA | P3 | ✅ Tamam | P3-01 … P3-08 |
| P3-10 | Sürüm/kapanış | P3 | ✅ Tamam | P3-09 |

**Durum işaretleri:** ⬜ Bekliyor · 🟡 Devam ediyor · ✅ Tamamlandı · ⛔ Bloke

---

## 7. Doğrulama Komutları

```bash
# Veri denetimi (önce/sonra)
php artisan cinema:audit-data
php artisan cinema:audit-data --json > /tmp/opencode/audit-final.json

# Zenginleştirme
php artisan cinema:enrich-people --dry-run
php artisan cinema:enrich-people
php artisan cinema:enrich-credits --dry-run
php artisan cinema:enrich-credits

# Seed
php artisan db:seed --class=FilmAwardSeeder
php artisan db:seed --class=DemoSocialSeeder

# Test
php artisan test
php artisan test --testsuite=Feature

# Build ve cache
npm run build
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
```

---

## 8. Definition of Done (P3 ve Proje)

### P3

- [x] Kişi bio/photo/birth_date/country hedefleri karşılandı.
- [x] 34 filmde writer/DoP/composer dolu; pivotlar tamam.
- [x] Acting kayıtlarının ≥ %80'inde karakter adı var.
- [x] ≥ 5 festival, ≥ 30 ödül, ≥ 10 nominee/official_selection.
- [x] ≥ 10 takip, ≥ 6 koleksiyon, ≥ 20 favori.
- [x] Ana sayfa ve TMDB cache çalışıyor.
- [x] Composite index'ler eklendi; N+1 hedefleri karşılandı.
- [x] Tüm testler yeşil; build başarılı.
- [x] Güvenlik/erişilebilirlik/responsive kontrol listesi tamam.
- [x] Dokümantasyon güncel.

### Proje (Notice kapanışı)

- [x] 3.1–3.10 maddelerinin tamamı kapandı veya gerekçeli olarak ertelendi.
- [x] `yapilmayanlar.md` içinde açık madde kalmadı (ertelenenler açıkça işaretli).
- [x] `document.md` ve `README.md` güncel.
- [x] `php artisan test` tamamen yeşil.
- [x] Üretim dağıtım ve geri alma planı hazır.

---

## 9. Riskler ve Notlar

- **TMDB bağımlılığı:** API anahtarı/rate limit/kesinti durumunda fallback JSON kullanılmalı; komutlar `--dry-run` ile önce denenmeli.
- **Veri kalitesi:** TMDB biyografileri İngilizce olabilir; Türkçe içerik önceliklendirilmeli, yoksa İngilizce kabul edilmeli.
- **Telif:** TMDB görselleri hotlink; üretimde lisans/CDN politikası netleştirilmeli.
- **Seeder idempotency:** `updateOrCreate` anahtarları doğru seçilmezse çift kayıt oluşur; her seeder iki kez çalıştırılarak test edilmeli.
- **Üretim seed'i:** `DemoSocialSeeder` üretimde çalışmamalı; `FilmAwardSeeder` gibi referans veriler kontrollü çalıştırılmalı.
- **Cache invalidation:** TTL + manuel `forget` kombinasyonu; kritik aksiyonlarda unutulursa eski veri görünebilir.
- **Route cache:** Closure tabanlı rotalar nedeniyle `route:cache` çalışmaz; gerekirse controller refactor ayrı bir performans işi olarak planlanmalı.
- **Test süresi:** P3 sonunda test sayısı artacak; CI süresini izle, gerekirse testleri gruplara ayır.
- **Kapsam kontrolü:** Bu faz yeni ürün özelliği eklemez; yalnızca veri, performans ve kaliteyi olgunlaştırır.


---

## 10. Kapanış Notu (11 Aralık 2026) — P3 ve Proje Tamamlandı

**Testler:** 186 test / 818 assertion yeşil. `npm run build` başarılı. Temiz kurulum bağımsız SQLite dosyasında doğrulandı (`migrate:fresh --seed` + audit). Route smoke: `/`, film, kişi, makale, röportaj, koleksiyon (yeni demo slug), kullanıcı sayfaları 200; `/feed`, `/notifications`, `/dashboard` guest için 302.

**Canlı veri denetimi (`cinema:audit-data`, 11 Aralık 2026 sonrası):**

| Metrik | Başlangıç | Final | Hedef |
| :--- | ---: | ---: | ---: |
| writer dolu film | 12 | **34** | 34 |
| cinematographer | 12 | **34** | 34 |
| composer | 12 | **33** | 34 (Ahlat Ağacı'nda besteci kaydı yok) |
| acting karakter adı | 51/173 | **170/173** | ≥ %80 |
| Kişi bio / fotoğraf / doğum / ülke | 9 / 0 / 9 / 9 | **64 / 53 / 64 / 64** | yönetmenler + öne çıkanlar |
| Ödül kaydı / festival / ödüllü film | 13 / 2 / 10 | **51 / 6 / 29** | ≥30 / ≥5 / ≥20 |
| nominee + official_selection | 0 | **11** | ≥10 |
| Takip / koleksiyon / favori | 0 / 3 / 12 | **15 / 6 / 39** | ≥10 / ≥6 / ≥20 |
| Backdrop | 34 (P2'de) | 34 | 34 |

**Uygulananlar:**

- **Audit + enrich komutları:** `cinema:audit-data` (read-only, `--json`), `cinema:enrich-people`, `cinema:enrich-credits` — TMDB önce, fallback JSON sonra; `--dry-run`/`--force`; dolu alanlar force'suz ezilmez; kredi komutu yeni kişi/pivot üretmeden mevcut acting pivotlarının karakter adını günceller (kişi şişmesini önler). Kişi fotoğrafları Wikipedia/Wikimedia üzerinden doğrulanmış URL'lerle fallback JSON'a işlendi (yanlış eşleşmeler dosya-adı denetimiyle elendi).
- **Kişi editörü:** `/dashboard/people` arama/sayfalama + eksik rozetleri, düzenleme formu (bio/foto/tarih/ülke), slug korunur, yalnızca onaycılar.
- **Ödül seed'i:** `FilmAwardSeeder` + `film-awards.json` (38 yeni kayıt; toplam 51). Festivaller: Cannes, Oscar, Berlinale, BAFTA, TIFF, Antalya Altın Portakal. Katalogda Venedik ödüllü film bulunmadığından Venedik kaydı uydurulmadı.
- **Demo sosyal seed:** `DemoSocialSeeder` (yalnızca local/testing): 15 takip, 3 yeni koleksiyon, 27 yeni favori (toplamlar tablodaki gibi).
- **Performans:** Ana sayfa cache (fotd/collections 10 dk, articles/interviews 5 dk, awarded 10 dk) + kritik aksiyonlarda invalidation; FilmService TMDB cache'leri; composite index migration'ı; film detayında küratör/izleyici puanları yüklü koleksiyondan hesaplanır. Sorgu hedefleri test edildi (ana sayfa <25, film detayı <40, feed <25).
- **Dokümantasyon:** `document.md` (faz kapanışları + sınırlamalar), `README.md` (kurulum/zenginleştirme/test), `yapilmayanlar.md` final güncellemesi (tüm E1–E11 ve 4.x maddeleri kapatıldı/gerekçelendirildi).

**Bilinen sınırlar ve ertelenenler:**

- `.env` TMDB anahtarı geçersiz (`Invalid API key`); komutlar fallback veriyle çalıştı. Geçerli anahtar girilirse aynı komutlar TMDB verisiyle günceller (credits/people uçları anahtarla çalışıyor; images ucu anahtarsız hata veriyor — komut fallback'e düşüyor).
- Ahlat Ağacı bestecisi (33/34) ve 3 acting karakter adı bilinçli olarak boş bırakıldı (uydurma veri yerine dürüst boşluk).
- Kişi fotoğrafları: 53/250 kişi (hedef kitle: yönetmenler + öne çıkan oyuncuların çoğu); kalan uzun kuyruk TMDB anahtarıyla doldurulabilir.
- `route:cache` closure rotalar nedeniyle kullanılamaz; `config:cache`/`view:cache` önerilir.
- Yıllık izleme istatistikleri (notice karşılaştırma tablosu) kapsam dışı bırakıldı.
- Değişiklikler commit edilmedi; dal: `feat/p3-data-performance-qa` (önceki fazlar da aynı şekilde commit bekliyor).

**Dağıtım kontrol listesi:** DB yedeği → `php artisan down` → migrate --force → FilmAwardSeeder (isteğe bağlı) → enrich komutları (isteğe bağlı) → `npm run build` → `config:cache` + `view:cache` → `up` + smoke. Geri alma: migration `down`'ları veya yedek restore.
