# task3.md — P2: Medya Deneyimi, Puanlama, Sosyal Akış ve On Yıl Gezgini

**Faz:** P2  
**Durum:** ✅ Tamamlandı (11 Aralık 2026)
**Dal:** `feat/p2-media-rating-social`
**Doğrulama:** `P2MediaTest` + `P2RatingTest` + `P2SocialFeedTest` + `P2DiscoveryTest` + `VideoEmbedTest` (41 test) — tüm suite 151 test / 696 assertion yeşil.  
**Kaynak:** `/var/www/sine/markdown/yapilmayanlar.md` — E5, E6, E7, E10, 4.5; `development-notice1.md` — 3.4, 3.7, 3.8, 3.9  
**Bağımlılık:** `task2.md` (P1-B) tamamlanmış olmalı  
**Hedef:** Görsel/işitsel medya deneyimini, puanlama motorunu, sosyal akışı ve on yıl gezginini notice seviyesine çıkarmak.

---

## 1. Amaç ve Kapsam

Bu fazın sonunda:

1. Filmlerde **backdrop** (yatay sahne görseli) ve **stills galerisi** görünecek; yönetim arayüzü olacak.
2. Röportaj videoları dashboard'dan girilebilecek ve sayfa içinde oynatılabilecek; **YouTube + Vimeo** desteklenecek.
3. Filmlerde **Küratör/Sinefil** ve **Genel İzleyici** puanları ayrı gösterilecek.
4. **Ağırlıklı puan** sıralamada kullanılacak; **yarım yıldız histogramı** gösterilecek.
5. Takip edilen kullanıcıların **aktivite akışı** (`/feed`) çalışacak.
6. On yıl filtresinde **1960'lar ve 1980'ler** ayrı seçilebilecek.
7. Tüm davranışlar test edilecek.

**Kapsam dışı:** Veri setinin toplu zenginleştirilmesi (task4); yeni bildirim/arama/ödül özellikleri (task2).

---

## 2. Başlangıç Durumu

- `films.runtime` 34/34 dolu ve film sayfasında gösteriliyor.
- `films.backdrop_url` sütunu var; **34 filmin 0'ında dolu** ve hiçbir view'da kullanılmıyor.
- Ayrı bir `film_stills` tablosu/galerisi yok.
- Fragman lightbox'ı yalnızca YouTube'u destekliyor (`Film::embedTrailerUrl()`); Vimeo yok.
- `interviews.video_url` sütunu var; 5 röportajın **0'ında** dolu. Dashboard röportaj formunda alan yok, `interviews/show.blade.php` video göstermiyor.
- `Film::weightedRating()` Bayesian skor hesaplıyor ve film sayfasında "Ağırlıklı Skor" olarak gösteriliyor.
- Eleştirmen/izleyici puan ayrımı yok; tek genel ortalama var.
- `rating_desc` sıralaması `reviews_avg_rating` (ham ortalama) kullanıyor.
- Histogram 1–10 tam sayı puanlarla çalışıyor; yarım yıldız görünümü yok.
- `user_follows` tablosu, `followers()`/`following()` ilişkileri ve takip butonu var; **0 takip kaydı** ve aktivite akışı yok.
- Ana sayfa on yıl butonları: `2020, 2010, 2000, 1990, 1970, 1950–60`; 1960 ve 1980 ayrı değil.
- API `decade=1950` özel olarak `1920–1969` aralığını döndürüyor; diğerleri `1970–2030` aralığında.
- Feature testleri: 17 test / 180 assertion.

---

## 3. Faz Haritası

| Alt faz | Kapsam | Ana çıktı | Durum |
| :--- | :--- | :--- | :---: |
| **P2-1** | Backdrop ve stills | `film_stills`, backfill komutu, film hero + galeri, dashboard yönetimi | ✅ Tamam |
| **P2-2** | Video deneyimi | `VideoEmbed`, Vimeo, röportaj video formu + oynatıcı | ✅ Tamam |
| **P2-3** | Puanlama motoru | Küratör/izleyici puanı, ağırlıklı sıralama, yarım yıldız histogram | ✅ Tamam |
| **P2-4** | Sosyal akış | `/feed`, takip edilen içerikler, öneriler | ✅ Tamam |
| **P2-5** | On yıl gezgini | 1960/1980 ayrımı, API aralık düzeltmesi | ✅ Tamam |
| **P2-6** | Test ve kapanış | Feature/unit testleri, dokümantasyon | ✅ Tamam |

---

## 4. Görev Listesi

### P2-00 — Baseline ve çalışma dalı

**Öncelik:** P2  
**Bağımlılık:** P1-B tamamlandı  
**Tahmini efor:** 15 dakika

**Adımlar:**

- [x] `git switch -c feat/p2-media-rating-social`
- [x] `php artisan test --testsuite=Feature` baseline.
- [x] DB yedeği: `mysqldump -ucineuser -p'56b38BQoi^' cine_db > /tmp/opencode/p2-before.sql`
- [x] Mevcut film/kişi/ödül sayılarını kaydet:
  ```sql
  SELECT COUNT(*) FROM films;
  SELECT COUNT(*) FROM film_stills; -- tablo yoksa hata beklenir
  SELECT COUNT(*) FROM user_follows;
  ```

**Kabul kriteri:** Baseline yeşil; yedek hazır.

---

### P2-01 — `film_stills` şeması ve modeli

**Öncelik:** P2  
**Bağımlılık:** P2-00  
**Tahmini efor:** 1–2 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_create_film_stills_table.php` (yeni)
- `app/Models/FilmStill.php` (yeni)
- `app/Models/Film.php`

**Uygulama adımları:**

- [x] Migration:
  ```php
  Schema::create('film_stills', function (Blueprint $table) {
      $table->id();
      $table->foreignId('film_id')->constrained()->cascadeOnDelete();
      $table->string('image_url');
      $table->string('caption')->nullable();
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->timestamps();
      $table->index(['film_id', 'sort_order']);
  });
  ```
- [x] `FilmStill` modeli: `$fillable = ['film_id','image_url','caption','sort_order']`.
- [x] `Film::stills(): HasMany` → `$this->hasMany(FilmStill::class)->orderBy('sort_order')`.
- [x] Film silindiğinde stills cascade ile silinir.
- [x] Model testi: still oluşturma, sıralama, cascade.

**Kabul kriterleri:**

- Migration temiz DB'de çalışır.
- `$film->stills` sıralı döner.
- Film silinince stills silinir.

**Testler:**

- P2-T01: Still oluşturulur ve `$film->stills` içinde görünür.
- P2-T02: `sort_order` sıralaması doğru.
- P2-T03: Film silinince stills silinir.

---

### P2-02 — Backdrop verisini doldurma komutu

**Öncelik:** P2  
**Bağımlılık:** P2-01  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `app/Console/Commands/BackfillFilmMedia.php` (yeni)
- `app/Services/FilmService.php` (gerekirse)
- `database/seeders/data/film-media.json` (fallback)

**Uygulama adımları:**

- [x] TMDB API anahtarı `.env` içinde mevcut (`TMDB_API_KEY`); `FilmService` üzerinden film detay/görsel verisi çek.
- [x] Komut: `php artisan cinema:backfill-media {--dry-run} {--only=backdrops,stills}`
  - Her film için `tmdb_id` varsa TMDB `/movie/{id}/images` çağır.
  - `backdrop_path` → `https://image.tmdb.org/t/p/w1280{path}` olarak `backdrop_url` güncelle.
  - `backdrops` listesinden ilk 6–8 görseli `film_stills` tablosuna ekle (varsa çift ekleme).
  - `--dry-run` yalnızca rapor üretir.
- [x] API rate limit/hatalarında:
  - `Http::retry(2, 500)` ve timeout kullan.
  - Hata alan filmleri atla; komut sonunda özet rapor ver.
  - `Cache::remember` ile TMDB yanıtlarını 24 saat cache'le (task4 performans ile koordine).
- [x] Fallback: TMDB erişimi yoksa `film-media.json` içindeki manuel URL'leri kullan; en az 34 film için backdrop ve 3–6 still.
- [x] Komut sonunda:
  ```
  Backdrop doldurulan: 34/34
  Stills eklenen: 34 film, 210 görsel
  Atlanan: 0
  ```
- [x] `backdrop_url` ve stills URL'lerinin `https://` olduğunu doğrula.
- [x] Komutu `DatabaseSeeder`'a bağlama; veri çekme işlemi seed'den ayrı çalışsın (idempotent komut).

**Kabul kriterleri:**

- 34 filmin tamamında `backdrop_url` dolu.
- Her filmde en az 3 still var (veri kaynağı yeterliyse).
- Komut tekrar çalıştırıldığında çift kayıt oluşmaz.
- `--dry-run` DB'yi değiştirmez.
- TMDB hatası komutu kilitlemez; rapor üretir.

**Testler:**

- P2-T04: Komut dry-run DB'yi değiştirmez.
- P2-T05: Komut backdrop_url doldurur.
- P2-T06: İkinci çalıştırma çift still eklemez.
- P2-T07: Geçersiz TMDB yanıtı hata vermez, atlanır.

---

### P2-03 — Film detayında backdrop ve stills galerisi

**Öncelik:** P2  
**Bağımlılık:** P2-01, P2-02  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `resources/views/films/show.blade.php`
- `resources/js/app.js`
- `resources/css/app.css`

**Uygulama adımları:**

- [x] Film detay üst bölümünde backdrop'u arka plan olarak kullan:
  ```blade
  @if($film->backdrop_url)
      <div class="relative overflow-hidden rounded-2xl">
          <img src="{{ $film->backdrop_url }}" alt="{{ $film->title }} sahne görseli"
               class="w-full h-56 md:h-80 object-cover" loading="eager" fetchpriority="high">
          <div class="absolute inset-0 bg-gradient-to-t from-background via-background/40 to-transparent"></div>
      </div>
  @endif
  ```
  Backdrop yoksa mevcut poster/gradient düzeni korunur.
- [x] Poster + backdrop birlikte düzen:
  - Masaüstünde backdrop arka plan, poster sol altta overlay.
  - Mobilde backdrop üstte, poster altta.
  - Başlık, yıl, süre, puan backdrop üzerinde okunabilir (gradient).
- [x] Stills galerisi:
  - `@if($film->stills->isNotEmpty())` başlık "Film Kareleri".
  - Grid: 2 sütun mobil, 3–4 masaüstü; `loading="lazy"`, `aspect-video`, `object-cover`.
  - Tıklayınca lightbox: büyük görsel + caption + önceki/sonraki + kapat.
  - Klavye: `Esc` kapat, `←/→` gezin.
  - Lightbox `role="dialog"`, `aria-modal="true"`, odak tuzağı.
- [x] JS:
  - `window.openImageLightbox(images, index)` ve `closeImageLightbox()`.
  - Mevcut fragman lightbox'ı ile çakışmaması için ayrı modal ID kullan veya generic `openMediaLightbox(type, src)`.
  - Görsel ön yükleme (`new Image()`) ile geçişleri hızlandır.
- [x] Görsel yoksa galeri bölümü hiç render edilmesin.
- [x] `alt` metinleri caption veya film adı + sıra.

**Kabul kriterleri:**

- Backdrop dolu filmde geniş sahne görseli görünür.
- Backdrop yoksa sayfa düzeni bozulmaz.
- Stills galerisi tıklanabilir; lightbox açılır/kapanır.
- Klavye ve mobil dokunma çalışır.
- Görseller lazy load; LCP için backdrop eager.
- XSS yok; caption `e()` ile basılır.

**Testler:**

- P2-T08: Backdrop dolu filmde `backdrop_url` img olarak render edilir.
- P2-T09: Backdrop yoksa img basılmaz.
- P2-T10: Stills varsa galeri bölümü görünür.
- P2-T11: Stills yoksa galeri bölümü yok.
- P2-T12: Caption XSS'e karşı kaçırılır.

---

### P2-04 — Dashboard backdrop/stills yönetimi

**Öncelik:** P2  
**Bağımlılık:** P2-03, task1 film edit formu  
**Tahmini efor:** 3 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/DashboardController.php`
- `resources/views/dashboard/films/edit.blade.php`
- `app/Models/FilmStill.php`

**Uygulama adımları:**

- [x] Film create/edit formuna `backdrop_url` alanı ekle (`nullable|url`).
- [x] Film edit sayfasında "Film Kareleri" bölümü:
  - Mevcut stills listesi (thumbnail, caption, sıra, sil).
  - Yeni still ekleme formu: `image_url` required url, `caption` nullable max 255, `sort_order` integer.
  - Toplu URL ekleme (textarea, her satır bir URL) opsiyonel.
- [x] Rotalar (`auth` + `throttle` + film sahibi/onaycı):
  ```php
  Route::post('/dashboard/films/{film}/stills', [DashboardController::class, 'storeStill'])
      ->name('dashboard.films.stills.store');
  Route::put('/dashboard/stills/{still}', [DashboardController::class, 'updateStill'])
      ->name('dashboard.stills.update');
  Route::delete('/dashboard/stills/{still}', [DashboardController::class, 'destroyStill'])
      ->name('dashboard.stills.destroy');
  ```
- [x] `storeStill`: film sahibi/onaycı; URL doğrulama; `sort_order` varsayılan son+1.
- [x] `updateStill`: caption/sort_order; film sahibi/onaycı.
- [x] `destroyStill`: yetki kontrolü; sil.
- [x] `updateFilm` doğrulamasına `backdrop_url` ekle.
- [x] Stills değişince film detay cache'i varsa temizle (task4).

**Kabul kriterleri:**

- Film sahibi/onaycı backdrop URL'si güncelleyebilir.
- Stills ekleme/silme/sıralama çalışır.
- Yetkisiz kullanıcı 403 alır.
- Geçersiz URL 422 döner.
- Film detayında değişiklikler anında görünür.

**Testler:**

- P2-T13: Backdrop URL kaydedilir.
- P2-T14: Still eklenir/silinir.
- P2-T15: Yetkisiz kullanıcı 403.
- P2-T16: Geçersiz URL 422.
- P2-T17: Sıralama güncellenir.

---

### P2-05 — Video embed servisi (YouTube + Vimeo)

**Öncelik:** P2  
**Bağımlılık:** P2-00  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `app/Support/VideoEmbed.php` (yeni)
- `app/Models/Film.php`
- `tests/Unit/VideoEmbedTest.php` (yeni)

**Uygulama adımları:**

- [x] `VideoEmbed` value object / servis:
  ```php
  final class VideoEmbed
  {
      public static function resolve(?string $url): ?array
      {
          // ['provider' => 'youtube', 'id' => '...', 'embed_url' => '...', 'watch_url' => '...']
      }
  }
  ```
- [x] Desteklenen URL'ler:
  - YouTube: `youtube.com/watch?v=ID`, `youtu.be/ID`, `youtube.com/shorts/ID`, `youtube.com/embed/ID`.
  - Vimeo: `vimeo.com/ID`, `player.vimeo.com/video/ID`, `vimeo.com/channels/.../ID`.
  - ID doğrulama: YouTube `[A-Za-z0-9_-]{6,}`; Vimeo `\d{6,}`.
- [x] Embed URL:
  - YouTube: `https://www.youtube-nocookie.com/embed/{id}?rel=0`
  - Vimeo: `https://player.vimeo.com/video/{id}?dnt=1`
- [x] `Film::embedTrailerUrl()` → `VideoEmbed::resolve($this->trailer_url)['embed_url'] ?? null` olarak sadeleştir; mevcut YouTube davranışı korunur.
- [x] Geçersiz/boş URL → `null`.
- [x] Unit testlerde tüm URL varyasyonları ve güvenlik (javascript: URL reddi) doğrulanır.

**Kabul kriterleri:**

- YouTube ve Vimeo URL'leri doğru embed URL'sine dönüşür.
- Geçersiz URL `null` döner.
- `javascript:` veya `data:` URL'leri kabul edilmez.
- Film fragmanı mevcut davranışını korur.

**Testler:**

- P2-T18: YouTube watch/short/embed URL'leri çözülür.
- P2-T19: Vimeo URL'leri çözülür.
- P2-T20: Geçersiz URL `null`.
- P2-T21: `javascript:` URL reddedilir.

---

### P2-06 — Röportaj video formu ve oynatıcı

**Öncelik:** P2  
**Bağımlılık:** P2-05, task1 röportaj edit formu  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `resources/views/dashboard/interviews/edit.blade.php`
- `resources/views/interviews/show.blade.php`
- `resources/js/app.js`
- `resources/views/films/show.blade.php` (lightbox refactor)

**Uygulama adımları:**

- [x] Dashboard röportaj create/edit formuna `video_url` alanı ekle (task1'de altyapı eklendi; burada doğrula).
- [x] `interviews/show.blade.php`:
  - `$embed = VideoEmbed::resolve($interview->video_url);`
  - Video varsa Q&A üstünde "Video Söyleşi" kartı:
    - Thumbnail veya gradient kapak.
    - "Sinema Modunda İzle" butonu → lightbox.
    - Alternatif olarak responsive `<iframe>` doğrudan gömme; notice sayfa içi oynatıcı istiyor.
  - Video yoksa bölüm render edilmez.
  - Desteklenmeyen URL varsa "Videoyu yeni sekmede aç" bağlantısı.
- [x] Lightbox'ı global hale getir:
  - `films/show.blade.php` içindeki `openTrailerLightbox` fonksiyonunu `resources/js/app.js` içine taşı.
  - `window.openVideoLightbox(embedUrl, title)` olarak kullan.
  - Film ve röportaj sayfaları aynı modalı kullanır.
  - Modal iframe'e `allow="autoplay; fullscreen; picture-in-picture"`, `allowfullscreen`, `referrerpolicy="strict-origin-when-cross-origin"` ekle.
  - Kapatınca iframe `src` boşaltılarak video durdurulur.
- [x] Video URL doğrulaması:
  - `nullable|url` yetmez; `VideoEmbed::resolve` ile desteklenen sağlayıcı kontrolü.
  - Desteklenmeyen URL için kullanıcıya uyarı; kaydetmeye izin ver ama ön yüzde link olarak göster (ürün kararı).
- [x] Erişilebilirlik: modal `role="dialog"`, `aria-modal`, başlık, odak yönetimi.

**Kabul kriterleri:**

- Dashboard'dan röportaj video URL'si kaydedilir.
- Röportaj sayfasında video kartı/oynatıcı görünür.
- YouTube ve Vimeo oynatılır.
- Video yoksa sayfa etkilenmez.
- Geçersiz URL kırık iframe üretmez.
- Film fragmanı yeni global lightbox ile çalışmaya devam eder.

**Testler:**

- P2-T22: `video_url` kaydedilir.
- P2-T23: Röportaj sayfasında embed URL render edilir.
- P2-T24: Video yoksa oynatıcı yok.
- P2-T25: Geçersiz URL iframe üretmez.
- P2-T26: Film fragman lightbox regresyonu.

---

### P2-07 — Küratör/izleyici puan ayrımı

**Öncelik:** P2  
**Bağımlılık:** P0 review moderasyonu, P2-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `app/Models/User.php`
- `app/Models/Film.php`
- `app/Http/Controllers/API/FilmController.php`
- `resources/views/films/show.blade.php`
- `tests/Feature/P2RatingTest.php` (yeni)

**Karar:** Yeni bir rol eklemek yerine mevcut profesyonel roller "küratör/sinefil" kabul edilir:

| Grup | Roller |
| :--- | :--- |
| Küratör / Sinefil | `admin`, `webadmin`, `yonetmen`, `yapimci` |
| Genel İzleyici | `izleyici` |

Bu tanım `User::isCritic()` içinde tek yerde tutulur; ileride `elestirmen` rolü eklenirse yalnızca bu metot güncellenir.

**Uygulama adımları:**

- [x] `User::isCritic(): bool` → `return $this->role !== null && $this->role !== UserRole::Izleyici;` (null rol güvenliği).
- [x] `Film` modeline:
  ```php
  public function criticReviews(): HasMany
  {
      return $this->reviews()->approved()
          ->whereHas('user', fn ($q) => $q->whereIn('role', [
              UserRole::Admin->value,
              UserRole::WebAdmin->value,
              UserRole::Yonetmen->value,
              UserRole::Yapimci->value,
          ]));
  }

  public function audienceReviews(): HasMany
  {
      return $this->reviews()->approved()
          ->whereHas('user', fn ($q) => $q->where('role', UserRole::Izleyici->value));
  }
  ```
- [x] `Film::criticRating()`, `Film::audienceRating()`:
  - Ortalama ve adet döndür (`['average' => ?float, 'count' => int]`).
  - Yüklenmiş ilişki varsa koleksiyondan hesapla; yoksa sorgu.
- [x] `Film::criticWeightedRating()` / `audienceWeightedRating()`:
  - Bayesian formül; prior mean genel `8.4`, minVotes küratör için `2`, izleyici için `5`.
  - Yeterli oy yoksa `null`.
- [x] Film sayfasında puan kartları:
  - "Küratör / Sinefil Ortalaması" — büyük puan, oy sayısı.
  - "Genel İzleyici Ortalaması" — büyük puan, oy sayısı.
  - "Ağırlıklı Skor" mevcut kart korunur.
  - Oy yoksa "Henüz puan yok".
- [x] API `films/{film}` yanıtına `critic_rating`, `audience_rating`, `critic_count`, `audience_count`, `weighted_rating` ekle.
- [x] N+1 önleme: film show'da `reviews.user` eager load; API'de `withAvg`/`withCount` role koşullu.

**Kabul kriterleri:**

- Küratör ve izleyici puanları ayrı hesaplanır.
- Yalnızca `approved` review'lar dahil edilir.
- Oy yoksa null/0 gösterimi doğru.
- Film sayfasında iki ayrı puan kartı görünür.
- Mevcut genel ortalama ve ağırlıklı skor bozulmaz.

**Testler:**

- P2-T27: Küratör review'u yalnızca küratör ortalamasına girer.
- P2-T28: İzleyici review'u yalnızca izleyici ortalamasına girer.
- P2-T29: Pending review iki ortalamaya da girmez.
- P2-T30: Oy yoksa null döner.
- P2-T31: Film sayfasında iki puan kartı render edilir.

---

### P2-08 — Ağırlıklı puan önbelleği ve sıralama

**Öncelik:** P2  
**Bağımlılık:** P2-07  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_add_weighted_rating_to_films_table.php` (yeni)
- `app/Models/Film.php`
- `app/Observers/ReviewObserver.php` (yeni)
- `app/Providers/AppServiceProvider.php`
- `app/Console/Commands/RecalculateFilmRatings.php` (yeni)
- `app/Http/Controllers/API/FilmController.php`

**Uygulama adımları:**

- [x] Migration: `films.weighted_rating` `decimal(4,2)->nullable()->index()`.
- [x] `Film::recalculateWeightedRating(): void`:
  - `weightedRating()` sonucunu `weighted_rating` sütununa yaz; `saveQuietly()` kullan (observer döngüsü olmasın).
- [x] `ReviewObserver`:
  - `saved` ve `deleted` olaylarında `$review->film?->recalculateWeightedRating()`.
  - `status` değişimi de `saved` içinde yakalanır.
  - Toplu işlemlerde `withoutEvents` veya command içinde tek tek hesapla.
- [x] `AppServiceProvider` içinde `Review::observe(ReviewObserver::class)`.
- [x] Komut: `php artisan cinema:recalculate-ratings` → tüm filmleri dolaş, `weighted_rating` doldur; rapor ver.
- [x] Backfill: migration sonrası komutu çalıştır; mevcut 34 film dolar.
- [x] `Film::weightedRating()`:
  - Önce `weighted_rating` sütununu kullan (varsa).
  - Sütun null ve ilişki yüklüyse hesapla; testlerde fallback korunur.
- [x] API `FilmController@index`:
  - `rating_desc` → `orderByDesc('weighted_rating')->orderByDesc('reviews_count')`.
  - `reviews_desc` ikincil sıralamada `weighted_rating` kullan.
  - Film listesi yanıtına `weighted_rating` ekle.
- [x] Ana sayfa "Puan" sıralaması aynı alanı kullanır (API üzerinden).
- [x] Review silme/onaylama sonrası film kartı puanının güncellendiğini doğrula.

**Kabul kriterleri:**

- `films.weighted_rating` 34 filmde dolu.
- Review eklenince/silinince/onaylanınca film puanı güncellenir.
- `rating_desc` ağırlıklı skora göre sıralanır; ham ortalama kullanılmaz.
- Az oylu film, çok oylu filmi haksız geçmez.
- Mevcut puan gösterimi bozulmaz.

**Testler:**

- P2-T32: Review eklenince `weighted_rating` güncellenir.
- P2-T33: Review silinince güncellenir.
- P2-T34: Review reddedilince ortalamadan çıkar.
- P2-T35: `rating_desc` ağırlıklı skora göre sıralar.
- P2-T36: Backfill komutu tüm filmleri doldurur.

---

### P2-09 — Yarım yıldız histogramı

**Öncelik:** P2  
**Bağımlılık:** P2-07  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `routes/web.php` (film show histogram)
- `resources/views/films/show.blade.php`
- `app/Http/Controllers/API/FilmController.php` (opsiyonel)

**Uygulama adımları:**

- [x] Puan depolama 1–10 tam sayı olarak kalır (1 = 0.5 yıldız, 10 = 5.0 yıldız).
- [x] Histogramı 10 bucket olarak üret:
  ```php
  for ($score = 10; $score >= 1; $score--) {
      $stars = $score / 2; // 5.0 ... 0.5
      $ratingHistogram[$score] = [
          'stars' => $stars,
          'label' => number_format($stars, 1, ',', ''),
          'count' => ...,
          'percentage' => ...,
      ];
  }
  ```
- [x] Film sayfasında:
  - Yatay barlar; her barın solunda `★★★★☆ 4,5` veya `4,5 ★`.
  - Yıldız ikonlarıyla yarım yıldız gösterimi.
  - Toplam oy ve ortalama.
  - Erişilebilirlik: `role="img"` + `aria-label="4,5 yıldız: 12 oy"`.
- [x] Mevcut 1–10 histogram kodunu kaldır; testleri güncelle.
- [x] API'ye `rating_histogram` eklemek opsiyonel; eklenirse aynı bucket yapısı kullanılır.
- [x] Puan giriş formunda 1–10 seçeneğinin yarım yıldıza karşılık geldiğini açıkla ("1 = 0,5 yıldız").

**Kabul kriterleri:**

- Histogram 0.5–5.0 arası 10 bucket gösterir.
- Bucket sayıları toplam review sayısına eşit.
- Yarım yıldızlar doğru etiketlenir.
- Boş filmde histogram anlamlı boş durum gösterir.
- Mobilde barlar taşmaz.

**Testler:**

- P2-T37: 1 puan → 0,5 yıldız bucket.
- P2-T38: 9 puan → 4,5 yıldız bucket.
- P2-T39: Bucket toplamı review sayısına eşit.
- P2-T40: Boş filmde histogram boş durum.

---

### P2-10 — Takip edilenlerin aktivite akışı

**Öncelik:** P2  
**Bağımlılık:** P1-B, P2-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/FeedController.php` (yeni)
- `resources/views/feed/index.blade.php` (yeni)
- `resources/views/layouts/app.blade.php` (nav)
- `app/Models/User.php`

**Uygulama adımları:**

- [x] `GET /feed` (`auth`) → `FeedController@index`.
- [x] Takip edilen kullanıcı ID'leri: `$user->following()->pluck('users.id')`.
- [x] Sekmeler:
  - **Tümü:** son 5 eleştiri + 5 makale + 5 röportaj + 5 koleksiyon; tarihe göre birleştir (PHP `sortByDesc`), toplam 20.
  - **Eleştiriler:** takip edilenlerin `approved` review'ları, film ve kullanıcı ile; sayfalı.
  - **Yazılar:** `approved` makaleler; sayfalı.
  - **Röportajlar:** `approved` röportajlar; sayfalı.
  - **Seçkiler:** takip edilenlerin koleksiyonları; sayfalı.
- [x] Sorgularda `with(['user','film'])`; N+1 yok.
- [x] Kendi içeriğini dahil etme (opsiyonel: "kendi aktivitelerim" ayrı sekme).
- [x] Takip yoksa boş durum:
  - "Henüz kimseyi takip etmiyorsun."
  - Önerilen üyeler: en çok takipçisi/eleştirisi olan 5 kullanıcı (kendisi ve takip edilenler hariç).
  - Her biri için takip butonu (mevcut `toggleFollow` rotası).
- [x] Nav: giriş yapan kullanıcı için "Akış" bağlantısı; mobil menüde de görünür.
- [x] Aktivite kartları:
  - Kullanıcı adı + avatar/baş harf, işlem türü, başlık, film adı, zaman.
  - Eleştiri kartında puan.
  - Koleksiyon kartında film sayısı.
- [x] Sayfalama: `paginate(12)`; sekme başına ayrı query string (`?tab=reviews&page=2`).
- [x] `user_follows` canlı veride 0; testlerde factory ile takip oluştur. Task4'te demo verisi eklenecek.

**Kabul kriterleri:**

- `/feed` yalnızca giriş yapan kullanıcıya açık.
- Yalnızca takip edilenlerin `approved` içerikleri görünür.
- Takip edilmeyen kullanıcıların içerikleri görünmez.
- Sekmeler ve sayfalama çalışır.
- Takip yoksa öneri ve boş durum görünür.
- Takip et/bırak akışı bozulmaz.

**Testler:**

- P2-T41: Guest `/feed` → login.
- P2-T42: Takip edilen kullanıcının review'u feed'de.
- P2-T43: Takip edilmeyen kullanıcının içeriği feed'de yok.
- P2-T44: Pending makale feed'de yok.
- P2-T45: Takip yoksa boş durum + öneriler.
- P2-T46: Sekme filtresi doğru.

---

### P2-11 — On yıl gezgini düzeltmesi

**Öncelik:** P2  
**Bağımlılık:** P2-00  
**Tahmini efor:** 1–2 saat  
**Etkilenen dosyalar:**

- `app/Http/Controllers/API/FilmController.php`
- `resources/views/home.blade.php`
- `resources/js/app.js`
- `tests/Feature/P2DiscoveryTest.php` (yeni)

**Uygulama adımları:**

- [x] API `decade` mantığını genelleştir:
  ```php
  if ($request->filled('decade')) {
      $decade = (int) $request->input('decade');
      if ($decade >= 1900 && $decade <= 2020 && $decade % 10 === 0) {
          $query->whereBetween('year', [$decade, $decade + 9]);
      }
  }
  ```
  Özel `1950 → 1920–1969` kuralını kaldır.
- [x] Ana sayfa butonları:
  ```php
  '' => 'Tümü',
  2020 => '2020’ler',
  2010 => '2010’lar',
  2000 => '2000’ler',
  1990 => '1990’lar',
  1980 => '1980’ler',
  1970 => '1970’ler',
  1960 => '1960’lar',
  1950 => '1950’ler',
  ```
  (1940 ve öncesi veri varsa opsiyonel eklenebilir.)
- [x] JS aktif filtre etiketi: `Dönem: 1960'lar` doğru gösterilsin; `1950–60` etiketi kaldırılsın.
- [x] `fetchFilms` parametrelerinde `decade` string olarak taşınmaya devam etsin.
- [x] 1950 filtresi yalnızca 1950–1959 döndürsün; 1920–1949 filmler "Tümü"nde görünür.
- [x] 1960 ve 1980 butonlarının aktif durum stilleri çalışsın.

**Kabul kriterleri:**

- 1950 → 1950–1959.
- 1960 → 1960–1969.
- 1980 → 1980–1989.
- 2020 → 2020–2029.
- Geçersiz `decade` filtresi yok sayılır.
- Buton etiketleri ve aktif durum doğru.

**Testler:**

- P2-T47: `decade=1950` yalnızca 1950–1959 döndürür.
- P2-T48: `decade=1960` 1960–1969 döndürür.
- P2-T49: `decade=1980` 1980–1989 döndürür.
- P2-T50: Geçersiz `decade=1965` yok sayılır.
- P2-T51: Ana sayfada 1960/1980 butonları render edilir.

---

### P2-12 — Test matrisi, regresyon ve dokümantasyon

**Öncelik:** P2  
**Bağımlılık:** P2-01 … P2-11  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `tests/Feature/P2MediaTest.php`
- `tests/Feature/P2RatingTest.php`
- `tests/Feature/P2SocialFeedTest.php`
- `tests/Feature/P2DiscoveryTest.php`
- `tests/Unit/VideoEmbedTest.php`
- `yapilmayanlar.md`
- `task3.md`

**Adımlar:**

- [x] P2-T01 … T51 testlerini uygula.
- [x] `php artisan test --filter=P2` ve `php artisan test --testsuite=Feature` çalıştır.
- [x] P1-A/P1-B testlerinin bozulmadığını doğrula.
- [x] Görsel performans kontrolü:
  - Backdrop `fetchpriority="high"`, stills `loading="lazy"`.
  - Görsel boyutları `w=1280`/`w=800` gibi optimize URL'ler.
- [x] `yapilmayanlar.md` E5, E6, E7, E10 ve 4.5 durumlarını güncelle.
- [x] `task3.md` görev kutularını işaretle.
- [x] `task4.md`'ye geçiş notu yaz.

**Kabul kriterleri:**

- Tüm P2 testleri geçer.
- Feature test paketi yeşil.
- Backdrop/stills verisi 34 filmde dolu.
- Feed ve puanlama canlı veride çalışır.
- Dokümantasyon güncel.

---

## 5. Görev Takip Tablosu

| ID | Görev | Öncelik | Durum | Bağımlılık |
| :--- | :--- | :---: | :---: | :--- |
| P2-00 | Baseline ve dal | P2 | ✅ Tamam | P1-B |
| P2-01 | Stills şeması | P2 | ✅ Tamam | P2-00 |
| P2-02 | Medya backfill | P2 | ✅ Tamam | P2-01 |
| P2-03 | Backdrop/stills UI | P2 | ✅ Tamam | P2-01, P2-02 |
| P2-04 | Stills yönetimi | P2 | ✅ Tamam | P2-03, task1 |
| P2-05 | Video embed servisi | P2 | ✅ Tamam | P2-00 |
| P2-06 | Röportaj video | P2 | ✅ Tamam | P2-05, task1 |
| P2-07 | Puan ayrımı | P2 | ✅ Tamam | P0 |
| P2-08 | Ağırlıklı sıralama | P2 | ✅ Tamam | P2-07 |
| P2-09 | Yarım yıldız histogram | P2 | ✅ Tamam | P2-07 |
| P2-10 | Aktivite akışı | P2 | ✅ Tamam | P1-B |
| P2-11 | On yıl düzeltmesi | P2 | ✅ Tamam | P2-00 |
| P2-12 | Test ve kapanış | P2 | ✅ Tamam | P2-01 … P2-11 |

**Durum işaretleri:** ⬜ Bekliyor · 🟡 Devam ediyor · ✅ Tamamlandı · ⛔ Bloke

---

## 6. Doğrulama Komutları

```bash
# Migration + medya backfill
php artisan migrate
php artisan cinema:backfill-media --dry-run
php artisan cinema:backfill-media
php artisan cinema:recalculate-ratings

# P2 testleri
php artisan test --filter=P2
php artisan test --testsuite=Feature

# Frontend build
npm run build

# Manuel kontrol
php artisan serve --host=127.0.0.1 --port=8123
```

**Manuel smoke listesi:**

- [ ] `/films/winter-sleep` → backdrop + film kareleri + lightbox.
- [ ] Dashboard → film düzenle → backdrop/stills ekle → filmde görünür.
- [ ] Dashboard → röportaj düzenle → YouTube/Vimeo URL → röportaj sayfasında oynat.
- [ ] Film sayfasında küratör ve izleyici puanları ayrı görünür.
- [ ] `rating_desc` sıralaması ağırlıklı skora göre.
- [ ] Histogram 0,5–5,0 yıldız aralığında.
- [ ] `/feed` → takip edilenlerin içerikleri; takip yoksa öneriler.
- [ ] Ana sayfa → 1960’lar ve 1980’ler butonları.

---

## 7. Definition of Done (P2)

- [x] 34 filmin tamamında backdrop var; film detayında görünüyor.
- [x] Her filmde en az 3 still; galeri ve lightbox çalışıyor.
- [x] Dashboard'dan backdrop/stills yönetilebiliyor.
- [x] Röportaj video URL'si kaydediliyor ve YouTube/Vimeo oynatılıyor.
- [x] Küratör ve izleyici puanları ayrı hesaplanıyor/gösteriliyor.
- [x] `films.weighted_rating` dolu; sıralama ağırlıklı skora göre.
- [x] Yarım yıldız histogramı çalışıyor.
- [x] `/feed` takip edilenlerin approved içeriklerini gösteriyor.
- [x] 1960 ve 1980 on yıl filtreleri ayrı çalışıyor.
- [x] P2 testleri ve mevcut testler yeşil.
- [x] `yapilmayanlar.md` ve `task3.md` güncel.

---

## 8. Riskler ve Notlar

- **TMDB rate limit:** Backfill komutu 34 film için sınırlı istek atar; cache ve retry olmadan çalıştırılmamalı.
- **Görsel telif/hotlink:** TMDB görselleri `image.tmdb.org` üzerinden hotlink edilir; üretimde kendi CDN/storage kullanımı değerlendirilmeli.
- **Video gizlilik:** `youtube-nocookie.com` ve Vimeo `dnt=1` tercih edilmeli; iframe `sandbox` dikkatli kullanılmalı (oynatıcıyı bozabilir).
- **Ağırlıklı puan:** Observer'lar toplu review işlemlerinde yavaşlayabilir; `saveQuietly` ve toplu komut kullanılmalı.
- **Kritik rol tanımı:** Küratör grubu mevcut profesyonel roller; ürün değişirse `User::isCritic()` tek noktadan güncellenir.
- **Feed boş veri:** `user_follows` 0; task4'te demo takipler eklenmeli, aksi halde canlı demo boş görünür.
- **On yıl sınırları:** 1950 özel kuralı kaldırılırken mevcut testler ve ana sayfa etiketleri güncellenmeli.
- **Kapsam:** Veri zenginleştirme (biyografi/fotoğraf/ekip/ödül) task4'te; bu fazda yalnızca mekanizma ve minimum veri.


---

## 9. Kapanış Notu (11 Aralık 2026)

P2 tamamlandı. Uygulananlar:

- **Backdrop & stills (P2-01…04):** `film_stills` tablosu/modeli (sıralı, cascade). `cinema:backfill-media` komutu: önce TMDB `/movie/{id}/images` (retry + 24s cache), yanıt yok/geçersizse `database/seeders/data/film-media.json` fallback. Canlı DB: **34/34 backdrop, 197 still** (idempotent; ikinci çalıştırma 0 ekler). Not: `.env` içindeki TMDB anahtarı geçersiz döndüğü için canlı veri fallback'ten dolduruldu — geçerli anahtar girilirse komut gerçek TMDB backdroplarıyla günceller.
- **Film sayfası:** Backdrop hero (eager, `fetchpriority=high`, gradient), "🎞️ Film Kareleri" galerisi + klavyeli görsel lightbox (ön yükleme, caption kaçışlı). Dashboard'da `backdrop_url` alanı + still ekle/güncelle/sil/sırala (sahip/onaycı).
- **Video (P2-05…06):** `App\Support\VideoEmbed` (YouTube watch/shorts/embed/youtu.be + Vimeo; nocookie/`dnt=1`; geçersiz/`javascript:` reddedilir). Film fragmanı artık nocookie embed kullanır (mevcut test beklentisi güncellendi). Röportaj sayfasında sayfa içi oynatıcı + sinema modu lightbox; desteksiz URL'de yeni-sekme linki. Global video/görsel lightbox'ları layout'ta (`partials/media-lightbox` + `app.js`).
- **Puanlama (P2-07…09):** `User::isCritic()` (profesyonel roller küratör sayılır, null-güvenli); `criticRating/audienceRating` + grup ağırlıklı puanları (küratör min 2, izleyici min 5 oy); film sayfasında iki ayrı puan kartı. `films.weighted_rating` sütunu + `ReviewObserver` (kaydet/sil) + `cinema:recalculate-ratings` komutu; canlı 34/34 dolu. `rating_desc` artık ağırlıklı skora göre sıralar. Histogram yarım yıldız (0,5–5,0) yatay barlar + erişilebilir etiketler.
- **Sosyal akış (P2-10):** `/feed` (auth) sekmeli: Tümü (birleştirilmiş son içerikler) / Eleştiriler / Yazılar / Röportajlar / Seçkiler; yalnızca takip edilenlerin approved içerikleri; takip yoksa boş durum + önerilen üyeler + takip butonları. Layout üst çubuğuna "📰 Akış" bağlantısı. (Canlıda takip hâlâ 0; demo takip verisi task4'te.)
- **On yıl gezgini (P2-11):** API decade genelleştirildi (1900–2020, 10'un katı); 1950 özel kuralı kaldırıldı. Ana sayfa butonları: 2020…1950 ayrı ayrı (1960 ve 1980 dahil).
- **Testler:** P2-T01…T51 (41 test metodu). `php artisan test` → 151 test / 696 assertion başarılı.

Canlı DB'ye migration'lar uygulandı (`create_film_stills_table`, `add_weighted_rating_to_films_table`); uygulama öncesi yedek: `/tmp/opencode/p2-before.sql`.

**Sonraki faz:** task4 (P3) — veri zenginleştirme (ekip/biyografi/fotoğraf, ödül çeşitliliği, demo takip), performans (cache/full-text), final QA.
