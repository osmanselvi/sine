# task1.md — P1-A: Editoryal Düzenleme, Etkileşim ve Zengin Metin

**Faz:** P1-A  
**Durum:** ✅ Tamamlandı (11 Aralık 2026)
**Dal:** `feat/p1a-editorial`
**Doğrulama:** `tests/Feature/P1AEditorialInteractionsTest.php` (31 test) — tüm suite 65 test / 369 assertion yeşil.  
**Kaynak:** `/var/www/sine/markdown/yapilmayanlar.md` — E1, E2, E3; `development-notice1.md` — 3.5  
**Bağımlılık:** `task0.md` (P0) tamamlanmış olmalı  
**Hedef:** Notice 3.5'in "editoryal yayıncılık" eksiklerini kapatmak: içerik düzenleme, okuyucu etkileşimi ve zengin metin.

---

## 1. Amaç ve Kapsam

Bu fazın sonunda:

1. `webadmin`/`admin` ve içerik sahibi; dashboard üzerinden film, makale ve röportaj **düzenleyebilecek**.
2. Okuyucular makale ve röportajlara **yorum yapabilecek**, **beğenebilecek** ve **kaydedebilecek**.
3. Makaleler güvenli **Markdown** ile ara başlık, alıntı, liste, bağlantı, görsel ve **film kartı** içerebilecek.
4. Makale kapak görseli hem dashboard formunda hem ön yüzde kullanılacak.
5. Röportaj `video_url` alanı dashboard formuna eklenecek (oynatıcı Faz P2'de).
6. Tüm bu davranışlar feature testleriyle doğrulanacak.

**Kapsam dışı:** Bildirim sistemi, küresel arama, festival filtreleri (task2); backdrop/stills, video oynatıcı, puan ayrımı, aktivite akışı (task3); veri zenginleştirme (task4).

---

## 2. Başlangıç Durumu

Mevcut kod ve veri durumu:

- `routes/web.php` içinde yalnızca `POST /dashboard/films`, `/dashboard/interviews`, `/dashboard/articles` var; `PUT/PATCH` ve `edit` rotası yok.
- `DashboardController` içinde `storeFilm`, `storeInterview`, `storeArticle` var; `updateFilm`, `updateArticle`, `updateInterview` yok.
- `dashboard/index.blade.php` yalnızca ekleme formları ve onay/red butonları içeriyor; "Düzenle" bağlantısı yok.
- `resources/views/articles/show.blade.php` içeriği boş satırlara bölüp düz `<p>` olarak basıyor; Markdown/başlık/alıntı/film kartı yok.
- `comments` tablosunda `review_id` **NOT NULL**; `article_id` / `interview_id` yok. `Comment` modeli yalnızca `review()` ilişkisine sahip.
- Beğeni altyapısı yalnızca `review_likes` tablosunda; makale/röportaj beğenisi ve kaydetme yok.
- `articles.cover_image` sütunu 4 makalede dolu; ancak `articles/index.blade.php` ve `articles/show.blade.php` bu görseli göstermiyor. Dashboard makale formunda `cover_image` girişi de yok.
- `interviews.video_url` sütunu var ve `storeInterview` doğrulamasında kabul ediliyor; dashboard formunda giriş alanı yok, ön yüzde gösterilmiyor.
- `league/commonmark` 2.10.6 kurulu (`composer show league/commonmark`), ancak projede kullanılmıyor.
- `@tailwindcss/typography` kurulu değil; makale tipografisi için özel CSS veya plugin eklenecek.
- Röportajlarda `formattedBlocks()` ile Soru/Cevap blokları çalışıyor; bu davranış korunacak.
- Mevcut veri: 4 makale, 5 röportaj, 68 eleştiri. Feature testleri: 17 test / 180 assertion.

> Not: `task0.md` tamamlanmadan bu faza başlanmamalı. P0; dashboard auth/throttle, review moderasyonu ve dashboard film listesi sızıntısını kapatır. Bu fazın testleri P0 sonrası yeşil baseline üzerine kurulmalıdır.

---

## 3. Faz Haritası

| Alt faz | Kapsam | Ana çıktı | Durum |
| :--- | :--- | :--- | :---: |
| **P1A-1** | Dashboard içerik düzenleme (E1) | Film/makale/röportaj edit + update rotaları, formlar, policy | Planlandı |
| **P1A-2** | Makale/röportaj etkileşimi (E2) | Yorum, beğeni, kaydetme; profil kaydedilenler | Planlandı |
| **P1A-3** | Zengin metin ve kapak görseli (E3) | Markdown renderer, film kartı, makale tipografisi, kapak | Planlandı |
| **P1A-4** | Test, regresyon ve kapanış | Feature testleri, dokümantasyon, durum güncellemesi | Planlandı |

---

## 4. Görev Listesi

### P1A-00 — Baseline ve çalışma dalı

**Öncelik:** P1  
**Bağımlılık:** P0 tamamlandı  
**Tahmini efor:** 15 dakika

**Adımlar:**

- [x] `git status --short` ile mevcut değişiklikleri not et; `development-notice1.md`, `yapilmayanlar.md`, `task*.md` gibi untracked dosyalara dokunma.
- [x] Dal oluştur: `git switch -c feat/p1a-editorial`
- [x] Baseline testleri çalıştır: `php artisan test --testsuite=Feature`
- [x] Route listesini kaydet: `php artisan route:list --except-vendor > /tmp/opencode/routes-before-p1a.txt`
- [x] `composer show league/commonmark` ve `npm ls @tailwindcss/typography` çıktılarını doğrula.
- [x] Mevcut makale/röportaj/yorum verilerinin yedeğini al:
  ```bash
  mysqldump -ucineuser -p'56b38BQoi^' cine_db articles interviews comments review_likes > /tmp/opencode/p1a-before.sql
  ```

**Kabul kriteri:** Baseline testleri yeşil; dal ve yedek hazır; P1-A dışındaki dosyalar değişmemiş.

---

### P1A-01 — Film düzenleme rotaları ve controller

**Öncelik:** P1  
**Bağımlılık:** P1A-00  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Policies/FilmPolicy.php` (yeni)
- `tests/Feature/P1AEditorialTest.php` (yeni)

**Uygulama adımları:**

- [x] `routes/web.php` içine ekle:
  ```php
  Route::get('/dashboard/films/{film}/edit', [DashboardController::class, 'editFilm'])
      ->name('dashboard.films.edit');
  Route::put('/dashboard/films/{film}', [DashboardController::class, 'updateFilm'])
      ->name('dashboard.films.update');
  ```
  Bu rotalar `task0.md` ile eklenen `auth` grubunun içinde ve yazma rotası `throttle:30,1` grubunda olmalı.
- [x] `FilmPolicy` oluştur:
  - `update(User $user, Film $film)`: `$user->canApproveContent() || $film->created_by === $user->id`
  - `delete`: aynı kural
  - `moderate`: `$user->canApproveContent()`
  - `view`: `approved` veya sahip/onaycı
- [x] `DashboardController@editFilm(Request $request, Film $film)`:
  - `Gate::authorize('update', $film);` (`use Illuminate\Support\Facades\Gate;` ekle; base `Controller` sınıfında `AuthorizesRequests` trait'i yok).
  - Film ile birlikte `awards`, `directors`, `writers`, `cinematographers`, `composers`, `actors` ilişkilerini yükle.
  - `dashboard.films.edit` view'ına `$film` ve `$films` (varsa) gönder.
- [x] `DashboardController@updateFilm(Request $request, Film $film)`:
  - `Gate::authorize('update', $film);`
  - `storeFilm` ile aynı doğrulama kurallarını kullan: `title`, `original_title`, `year`, `runtime`, `country`, `genre`, `director`, `writer`, `cinematographer`, `composer`, `cast`, `description`, `poster_url`, `trailer_url`.
  - **Slug'ı değiştirme.** Mevcut URL'lerin kırılmaması için `slug` alanı güncellenmemeli; yalnızca ilk oluşturmada üretilmeli.
  - `status` kullanıcı girdisiyle değiştirilmemeli. Kural:
    - Onaycı (`canApproveContent`) düzenlerse içerik mevcut statüsünde kalır; istenirse ayrı "Onayla" aksiyonu kullanılır.
    - İçerik sahibi `rejected` bir filmi düzenlerse statü otomatik `pending` olur, `approved_by = null`, `published_at = null`.
    - İçerik sahibi `approved` bir filmi düzenlerse içerik `pending`'e düşer (yeniden moderasyon). Bu davranış notice'in moderasyon modeline uygundur; ürün kararı task notuna yazılmalı.
  - `syncPeopleFromStrings()` çağır; `director`, `writer`, `cinematographer`, `composer`, `cast` değiştiyse pivotlar güncellensin.
  - Başarı mesajı ve `redirect()->route('dashboard')`.
- [x] Aynı deseni makale ve röportaj için uygula (P1A-02).
- [x] Mevcut `storeFilm` içindeki slug üretimini ortak bir private metoda çıkar (`uniqueSlug`), böylece store/update tutarlı olur.

**Kabul kriterleri:**

- Sahip veya onaycı film düzenleme formunu açabilir.
- Başka bir kullanıcı `403` alır; guest login'e yönlendirilir.
- Güncelleme sonrası slug değişmez; eski film URL'si çalışmaya devam eder.
- `rejected` içerik sahibi tarafından düzenlenince `pending` olur.
- `syncPeopleFromStrings` güncellenen ekip alanlarını yansıtır.
- P0 testleri ve mevcut testler bozulmaz.

**Testler:**

- P1A-T01: Sahip `GET /dashboard/films/{film}/edit` → 200.
- P1A-T02: Başka kullanıcı → 403.
- P1A-T03: Onaycı başka kullanıcının filmini düzenleyebilir → 200.
- P1A-T04: `PUT` ile başlık/özet güncellenir; slug sabit kalır.
- P1A-T05: Rejected film sahibi düzenleyince `status = pending`.
- P1A-T06: Onaycı düzenleyince statü korunur.
- P1A-T07: `writer`/`cinematographer`/`composer` güncellenince pivotlar senkronize olur.

**Riskler:**

- Slug değişikliği SEO ve dış bağlantıları kırar; bu nedenle güncellemede slug üretilmemeli.
- `syncPeopleFromStrings` mevcut manuel pivotları silebilir; `Film` modelindeki senkronizasyon davranışı test edilmeli.
- Onaycı olmayan kullanıcının approved içeriği düzenlemesi moderasyon kuyruğunu büyütebilir; ürün kararı netleştirilmeli.

---

### P1A-02 — Makale ve röportaj düzenleme

**Öncelik:** P1  
**Bağımlılık:** P1A-00  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Policies/ArticlePolicy.php` (yeni)
- `app/Policies/InterviewPolicy.php` (yeni)

**Uygulama adımları:**

- [x] Rotalar:
  ```php
  Route::get('/dashboard/articles/{article}/edit', [DashboardController::class, 'editArticle'])
      ->name('dashboard.articles.edit');
  Route::put('/dashboard/articles/{article}', [DashboardController::class, 'updateArticle'])
      ->name('dashboard.articles.update');

  Route::get('/dashboard/interviews/{interview}/edit', [DashboardController::class, 'editInterview'])
      ->name('dashboard.interviews.edit');
  Route::put('/dashboard/interviews/{interview}', [DashboardController::class, 'updateInterview'])
      ->name('dashboard.interviews.update');
  ```
- [x] `ArticlePolicy@update/delete`: yazar veya `canApproveContent()`.
- [x] `InterviewPolicy@update/delete`: yazar veya `canApproveContent()`.
- [x] `editArticle`: `Gate::authorize('update', $article);` → `dashboard.articles.edit`.
- [x] `updateArticle`:
  - `title`, `category`, `film_id`, `excerpt`, `content`, `cover_image` doğrula.
  - `reading_time` yeniden hesapla: `max(2, ceil(str_word_count(strip_tags($content)) / 180))`.
  - Slug sabit kalsın.
  - `rejected` içerik sahibi düzenlerse `pending`; `published_at = null`.
  - `approved` içerik sahibi düzenlerse `pending` (yeniden moderasyon).
  - Onaycı düzenlerse statü korunur; `approved` ise `published_at` boşsa `now()` yap.
- [x] `editInterview`: `Gate::authorize('update', $interview);` → `dashboard.interviews.edit`.
- [x] `updateInterview`:
  - `film_id`, `title`, `interviewee_name`, `interviewee_role`, `excerpt`, `content`, `video_url` doğrula.
  - `Person::findOrCreateByName` ile kişi bağlantısını güncelle.
  - Slug sabit kalsın; `published_at` ve statü aynı kuralla.
- [x] Dashboard listelerinde "Düzenle" bağlantısı göster (P1A-03).

**Kabul kriterleri:**

- Yazar/onaycı makale ve röportajı düzenleyebilir; diğerleri 403.
- `reading_time` içerik uzunluğuna göre güncellenir.
- Slug değişmez; eski URL çalışır.
- `rejected` içerik düzenlenince `pending` olur.
- `video_url` kaydedilir (görüntüleme P2'de).

**Testler:**

- P1A-T08: Yazar makalesini düzenler → 200/redirect; içerik güncellenir.
- P1A-T09: Başka kullanıcı makale düzenleyemez → 403.
- P1A-T10: `reading_time` yeniden hesaplanır.
- P1A-T11: Röportaj `video_url` kaydedilir.
- P1A-T12: Rejected makale düzenlenince `pending`.

---

### P1A-03 — Dashboard düzenleme arayüzü

**Öncelik:** P1  
**Bağımlılık:** P1A-01, P1A-02  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `resources/views/dashboard/index.blade.php`
- `resources/views/dashboard/films/edit.blade.php` (yeni)
- `resources/views/dashboard/articles/edit.blade.php` (yeni)
- `resources/views/dashboard/interviews/edit.blade.php` (yeni)
- `resources/views/dashboard/partials/film-form.blade.php` (yeni, opsiyonel)
- `resources/views/dashboard/partials/article-form.blade.php` (yeni, opsiyonel)
- `resources/views/dashboard/partials/interview-form.blade.php` (yeni, opsiyonel)

**Uygulama adımları:**

- [x] Dashboard'daki film/makale/röportaj listelerinde her kayıt için "Düzenle" butonu ekle:
  ```blade
  <a href="{{ route('dashboard.films.edit', $film) }}" class="btn btn-sm btn-outline">Düzenle</a>
  ```
- [x] Ekleme ve düzenleme formlarını ortak partial'a taşı; `$film`, `$article`, `$interview` null ise "create" modu, doluysa "edit" modu.
- [x] Formlarda `@method('PUT')` ve `action` değerini koşullu üret.
- [x] Edit sayfalarında üstte durum bandı göster:
  - `pending`: "Onay bekliyor"
  - `rejected`: "Reddedildi" (varsa moderasyon notu task2'de eklenecek)
  - `approved`: "Yayında"
- [x] Makale formuna **kapak görseli URL** alanı ekle (`cover_image`), mevcut değeri doldur.
- [x] Röportaj formuna **video URL** alanı ekle (`video_url`), yardım metni: "YouTube veya Vimeo bağlantısı".
- [x] Film formunda mevcut `writer`, `cinematographer`, `composer`, `runtime`, `cast` alanlarının düzenlenebilir olduğunu doğrula.
- [x] Form doğrulama hatalarını `@error` ile göster; eski değerleri `old()` ile koru.
- [x] Mobil görünümü kontrol et (form alanları tek kolon).

**Kabul kriterleri:**

- Dashboard'dan her içerik türü için düzenleme formuna ulaşılır.
- Formlar mevcut değerlerle dolu açılır.
- Kaydetme sonrası dashboard'a dönülür ve başarı mesajı görünür.
- Makale kapağı ve röportaj video URL'si formda yer alır.
- Formlar responsive ve erişilebilir (label/for, aria-invalid).

**Testler:**

- P1A-T13: Dashboard edit sayfası 200 ve mevcut başlığı içerir.
- P1A-T14: Formda `cover_image` ve `video_url` alanları bulunur.
- P1A-T15: Geçersiz form gönderimi hata mesajlarıyla geri döner.

---

### P1A-04 — Yorum veri modeli: makale ve röportaj desteği

**Öncelik:** P1  
**Bağımlılık:** P1A-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_add_article_and_interview_to_comments_table.php` (yeni)
- `app/Models/Comment.php`
- `app/Models/Article.php`
- `app/Models/Interview.php`
- `app/Http/Controllers/API/CommentController.php`
- `tests/Feature/P1AEditorialTest.php`

**Karar:** Mevcut `comments` tablosu `review_id` üzerine kurulu. Polimorfik `commentable` dönüşümü veri göçü ve mevcut review yorumlarını riske atar. Bu nedenle **nullable `article_id` ve `interview_id`** eklenir; `review_id` nullable yapılır. Uygulama katmanında "tam olarak bir hedef" kuralı uygulanır.

**Uygulama adımları:**

- [x] Migration:
  ```php
  Schema::table('comments', function (Blueprint $table) {
      $table->foreignId('review_id')->nullable()->change();
      $table->foreignId('article_id')->nullable()->after('review_id')
          ->constrained()->cascadeOnDelete();
      $table->foreignId('interview_id')->nullable()->after('article_id')
          ->constrained()->cascadeOnDelete();
      $table->index(['article_id', 'parent_id']);
      $table->index(['interview_id', 'parent_id']);
  });
  ```
  Migration'ı geri alma (`down`) da yazılmalı; `article_id`/`interview_id` drop, `review_id` tekrar nullable değilse dikkatli ol (mevcut veri tümü review'e bağlı olduğu için sorun yok).
- [x] `Comment::$fillable` içine `article_id`, `interview_id` ekle.
- [x] `Comment` ilişkileri:
  ```php
  public function article(): BelongsTo { return $this->belongsTo(Article::class); }
  public function interview(): BelongsTo { return $this->belongsTo(Interview::class); }
  ```
- [x] `Article::comments(): HasMany` → `$this->hasMany(Comment::class)->where('parent_id', 0);` `Interview::comments()` aynı. Reply'lar `parent_id` ile ayrı yüklenir; `orWhere` kullanma.
- [x] `CommentController@index`: `with('user', 'review', 'article', 'interview')`; yalnızca hedefi `approved` olan yorumları listele. Yetkisiz/pending içerik yorumları public listede görünmemeli.
- [x] `CommentController@store` doğrulamasını genişlet:
  - `review_id`, `article_id`, `interview_id` alanlarından **tam olarak biri** dolu olmalı.
  - Hedefin var olduğunu ve `approved` olduğunu doğrula (sahibi/onaycı preview istisnası).
  - `parent_id` verilmişse parent'ın aynı hedefe ait olduğunu doğrula.
  - `user_id`'yi istemciden alma; `$request->user()->id` kullan (mevcut kod user_id'yi istemciden kabul ediyor; bu bir güvenlik açığıdır, düzelt).
- [x] `show/update/destroy` yetkileri `CommentPolicy` üzerinden çalışmaya devam etsin; policy yoksa oluştur.
- [x] API rotaları mevcut `/api/comments` ile çalışır; ayrı route gerekmez. İleride okunabilirlik için `/api/articles/{article}/comments` alias'ı eklenebilir (opsiyonel).

**Kabul kriterleri:**

- Makale ve röportaj yorumları `comments` tablosunda hedef ID ile saklanır.
- `review_id` boş olabilir; mevcut review yorumları bozulmaz.
- Aynı yorumun iki hedefe bağlanması engellenir.
- Yorum yalnızca oturum açmış kullanıcı tarafından ve approved içeriğe yapılır.
- `user_id` istemci tarafından değiştirilemez.

**Testler:**

- P1A-T16: Makaleye yorum yapılır → 201, `article_id` dolu.
- P1A-T17: Röportaja yorum yapılır → 201, `interview_id` dolu.
- P1A-T18: İki hedef birlikte gönderilirse 422.
- P1A-T19: Pending makaleye yorum → 404/403.
- P1A-T20: Başka kullanıcının `user_id`'si gönderilse de yorum sahibi oturumdaki kullanıcı olur.
- P1A-T21: Review yorumları hâlâ çalışır.

**Riskler:**

- `change()` migration'ı SQLite testlerinde desteklenir (Laravel 11+), ancak MySQL üretimde yedek alınmalı.
- `parent_id` mevcut şemada `NOT NULL default 0`; yeni yorumlarda 0 kullanılmaya devam etmeli.
- Yorum sayfalarında N+1 oluşmaması için `with('user')` kullanılmalı.

---

### P1A-05 — Beğeni ve kaydetme altyapısı

**Öncelik:** P1  
**Bağımlılık:** P1A-04  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_create_article_and_interview_interactions_tables.php` (yeni)
- `app/Models/Article.php`
- `app/Models/Interview.php`
- `app/Models/User.php`
- `app/Http/Controllers/API/ArticleInteractionController.php` (yeni)
- `app/Http/Controllers/API/InterviewInteractionController.php` (yeni)
- `routes/api.php`
- `routes/web.php` (profil kaydedilenler)

**Karar:** Mevcut `review_likes` desenine uygun **açık tablolar** kullanılır:

| Tablo | Alanlar | Amaç |
| :--- | :--- | :--- |
| `article_likes` | `article_id`, `user_id`, timestamps, unique | Makale beğenisi |
| `interview_likes` | `interview_id`, `user_id`, timestamps, unique | Röportaj beğenisi |
| `article_bookmarks` | `article_id`, `user_id`, timestamps, unique | Makaleyi kaydet |
| `interview_bookmarks` | `interview_id`, `user_id`, timestamps, unique | Röportajı kaydet |

**Uygulama adımları:**

- [x] Migration'da dört tabloyu da oluştur; foreign key `cascadeOnDelete`, unique çift.
- [x] Modeller:
  - `Article::likes(): BelongsToMany` → `belongsToMany(User::class, 'article_likes')->withTimestamps()`
  - `Article::bookmarkedBy(): BelongsToMany` → `belongsToMany(User::class, 'article_bookmarks')->withTimestamps()`
  - `Interview` için aynıları.
  - `User::likedArticles()`, `bookmarkedArticles()`, `likedInterviews()`, `bookmarkedInterviews()`.
- [x] API controller'ları:
  - `POST /api/articles/{article}/like` → toggle; JSON `{liked, likes_count}`.
  - `POST /api/articles/{article}/bookmark` → toggle; JSON `{bookmarked, bookmarks_count}`.
  - `POST /api/interviews/{interview}/like`
  - `POST /api/interviews/{interview}/bookmark`
  - Tümü `auth:sanctum` altında.
  - İçerik `approved` değilse 404.
- [x] Web rotaları (JS olmadan da çalışsın):
  - `POST /articles/{article}/like`, `/bookmark`
  - `POST /interviews/{interview}/like`, `/bookmark`
  - `auth` middleware; redirect back with status.
  - Alternatif: yalnızca API + JS yeterliyse web rotaları opsiyonel; ancak no-JS fallback için eklenmesi önerilir.
- [x] `GET /profile/bookmarks` (auth): kullanıcının kaydettiği makale ve röportajları listele; profile sayfasına "Kaydedilenler" bağlantısı ekle.
- [x] Beğeni/kaydetme sayıları için `withCount` kullan; film sayfasındaki review beğeni deseniyle tutarlı ol.

**Kabul kriterleri:**

- Beğeni/kaydetme toggle'ı idempotent; aynı kullanıcı iki kez ekleyemez.
- Sayılar doğru döner; içerik sahibine self-like engeli yok (ürün kararı: serbest).
- Guest kullanıcı 401/login'e yönlendirilir.
- Kaydedilenler yalnızca sahibine görünür.
- Pending içerik etkileşimi engellenir.

**Testler:**

- P1A-T22: Makale beğenisi eklenir/kaldırılır; count doğru.
- P1A-T23: Aynı kullanıcı iki kez beğenemez (unique).
- P1A-T24: Röportaj kaydetme toggle çalışır.
- P1A-T25: Guest 401.
- P1A-T26: `/profile/bookmarks` yalnızca kendi kayıtlarını gösterir.
- P1A-T27: Pending makale beğenilemez.

---

### P1A-06 — Güvenli Markdown renderer ve film kartı

**Öncelik:** P1  
**Bağımlılık:** P1A-00  
**Tahmini efor:** 4–5 saat  
**Etkilenen dosyalar:**

- `app/Support/MarkdownRenderer.php` (yeni)
- `app/Support/VideoEmbed.php` (task3'te; burada sadece film kartı)
- `resources/views/partials/film-card.blade.php` (yeni)
- `resources/views/articles/show.blade.php`
- `resources/css/app.css`
- `tests/Unit/MarkdownRendererTest.php` (yeni)
- `tests/Feature/P1AEditorialTest.php`

**Uygulama adımları:**

- [x] `MarkdownRenderer` servisi oluştur:
  ```php
  final class MarkdownRenderer
  {
      public function render(string $markdown): string
      {
          // 1) [[film:slug]] yer tutucularını çıkar
          // 2) CommonMark ile güvenli HTML üret
          // 3) yer tutucuları film kartı HTML'i ile değiştir
      }
  }
  ```
- [x] CommonMark yapılandırması:
  - `html_input => 'escape'` (kullanıcı HTML'i kaçırılır)
  - `allow_unsafe_links => false` (`javascript:`, `data:` linkleri engellenir)
  - `DisallowedRawHtmlExtension` ile `script`, `iframe`, `object`, `embed`, `style` yasaklanır.
  - `AutolinkExtension`, `StrikethroughExtension`, `TableExtension` (opsiyonel) ekle.
- [x] Film kartı sözdizimi: `[[film:inception]]`
  - Regex: `/\[\[film:([a-z0-9-]+)\]\]/i`
  - Film `approved`/`status null` değilse yer tutucu düz metin olarak kalır.
  - Render sırası: film kartı HTML'i **markdown render sonrası** yerleştirilir; böylece kullanıcı HTML'i Markdown motoruna sokulmaz.
  - Kart HTML'i `resources/views/partials/film-card.blade.php` üzerinden üretilir; tüm DB alanları `e()` ile kaçırılır.
- [x] `articles/show.blade.php`:
  - `$paragraphs` döngüsünü kaldır.
  - Controller/route closure'da `$contentHtml = app(MarkdownRenderer::class)->render($article->content);` üret.
  - Blade: `<div class="article-prose">{!! $contentHtml !!}</div>`
  - `excerpt` varsa mevcut pull-quote olarak kalsın.
- [x] `resources/css/app.css` içine `.article-prose` stilleri ekle:
  - `h2`, `h3`, `p`, `blockquote`, `ul/ol`, `a`, `img`, `code`, `pre`, `table`, `hr`
  - Tailwind v4 `@theme` değişkenleriyle uyumlu renkler.
  - Alternatif: `@tailwindcss/typography` ekle ve `prose prose-invert` kullan; ancak yeni bağımlılık istemiyorsan özel CSS tercih et.
- [x] Dashboard makale formuna Markdown yardım metni ve toolbar ekle:
  - `H2`, `Alıntı`, `Kalın`, `İtalik`, `Bağlantı`, `Film Kartı` düğmeleri textarea'ya snippet ekler.
  - Canlı preview opsiyonel: `POST /dashboard/markdown/preview` (auth) endpoint'i aynı renderer'ı kullanır; XSS riski yok.
- [x] Röportajlarda `formattedBlocks()` korunur; yalnızca `paragraph` tipi bloklarda inline Markdown uygulanabilir (opsiyonel). Q&A güvenliği için `e()` kullanılmaya devam eder.

**Kabul kriterleri:**

- `<h2>`, `> alıntı`, `**kalın**`, liste ve bağlantılar doğru render edilir.
- `<script>alert(1)</script>` kaçırılır; `javascript:` linki çalışmaz.
- `[[film:inception]]` kart olarak görünür; geçersiz slug düz metin kalır.
- Film kartı tıklanınca doğru film sayfasına gider.
- Mevcut makale içerikleri (düz paragraflar) bozulmadan görünür.
- `npm run build` başarılı; CSS üretimi çalışır.

**Testler:**

- P1A-T28: Başlık ve blockquote render edilir.
- P1A-T29: Script/iframe kaçırılır.
- P1A-T30: `javascript:` linki render edilmez.
- P1A-T31: Film kartı doğru filmi gösterir.
- P1A-T32: Geçersiz film slug'ı düz metin kalır.
- P1A-T33: Boş içerik hata vermez.

**Riskler:**

- `html_input => 'escape'` mevcut HTML içeren makaleleri görünür şekilde bozabilir; mevcut 4 makale düz metin olduğu için beklenen etki yok.
- Film kartı HTML'i güvenli üretilmeli; kullanıcı girdisi asla `{!! !!}` ile basılmamalı.
- `league/commonmark` sürümü 2.10.6; API uyumluluğu test edilmeli.

---

### P1A-07 — Makale kapak görseli ve tipografi

**Öncelik:** P1  
**Bağımlılık:** P1A-03  
**Tahmini efor:** 1–2 saat  
**Etkilenen dosyalar:**

- `resources/views/articles/index.blade.php`
- `resources/views/articles/show.blade.php`
- `resources/views/dashboard/index.blade.php` (form)
- `resources/css/app.css`

**Uygulama adımları:**

- [x] `articles/index.blade.php` kartlarında `cover_image` varsa üst görsel olarak göster; yoksa mevcut gradient/placeholder korunur.
- [x] `articles/show.blade.php` başlık altında geniş kapak görseli göster:
  ```blade
  @if($article->cover_image)
      <img src="{{ $article->cover_image }}" alt="{{ $article->title }}" class="w-full h-64 md:h-96 object-cover rounded-xl" loading="eager">
  @endif
  ```
- [x] Görsel `onerror` ile placeholder'a düşsün; `alt` metni anlamlı olsun.
- [x] Dashboard makale create/edit formunda `cover_image` URL alanı (P1A-03'te eklendi) doğrulansın.
- [x] Kapak görseli için `loading`, `decoding`, boyut/CLS kontrolleri.

**Kabul kriterleri:**

- Kapak görseli olan makale kartında ve detayda görünür.
- Kapak yoksa düzen bozulmaz.
- Geçersiz URL placeholder'a düşer.
- Dashboard'dan kapak URL'si kaydedilir.

**Testler:**

- P1A-T34: `cover_image` dolu makale sayfasında `<img>` bulunur.
- P1A-T35: `cover_image` null ise görsel basılmaz, sayfa 200.

---

### P1A-08 — Makale/röportaj etkileşim arayüzü

**Öncelik:** P1  
**Bağımlılık:** P1A-04, P1A-05  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `resources/views/articles/show.blade.php`
- `resources/views/interviews/show.blade.php`
- `resources/js/app.js`
- `resources/views/profile/bookmarks.blade.php` (yeni)
- `resources/views/profile/show.blade.php`

**Uygulama adımları:**

- [x] Makale ve röportaj başlık altına aksiyon çubuğu ekle:
  - Beğeni butonu + sayı (`aria-pressed`)
  - Kaydet butonu + durum ("Kaydedildi")
  - Yorum sayısı ve "Yorumlara git" bağlantısı
- [x] Yorum bölümü:
  - Onaylı yorumları listele; `user`, `created_at`, içerik.
  - Reply formu (parent_id) ve ana yorum formu.
  - Guest için "Yorum yapmak için giriş yapın" ve login modalını açan buton.
  - Yorum silme yetkisi sahibi/onaycı; mevcut `CommentPolicy` kullanılır.
- [x] JS:
  - `toggleArticleLike`, `toggleArticleBookmark`, `toggleInterviewLike`, `toggleInterviewBookmark` fonksiyonları.
  - Token varsa `Authorization: Bearer`, yoksa session cookie; mevcut review beğeni desenini izle.
  - Hata durumunda buton durumunu geri al; flash mesaj göster.
  - `AbortController` ve debounce ile çift tıklamayı engelle.
- [x] Profil "Kaydedilenler" sayfası:
  - `/profile/bookmarks` rotası, `auth` middleware.
  - Makaleler ve röportajlar iki sekme veya bölüm.
  - Kayıt yoksa boş durum metni.
  - `profile/show.blade.php` içine bağlantı ekle.

**Kabul kriterleri:**

- Beğeni/kaydetme butonları oturum açmış kullanıcıda çalışır, guest'te login çağırır.
- Yorum formu çalışır; yeni yorum sayfada görünür (sayfa yenileme veya JS append).
- Yorumlar XSS'e karşı kaçırılır.
- Kaydedilenler sayfası yalnızca kullanıcıya açıktır.
- Mobilde butonlar ve formlar kullanılabilir.

**Testler:**

- P1A-T36: Makale sayfasında beğeni butonu ve yorum formu render edilir.
- P1A-T37: Yorum gönderimi sonrası DB'de kayıt oluşur.
- P1A-T38: Guest yorum gönderemez.
- P1A-T39: `/profile/bookmarks` auth gerektirir.
- P1A-T40: Kaydedilen makale listede görünür.

---

### P1A-09 — Test matrisi, regresyon ve dokümantasyon

**Öncelik:** P1  
**Bağımlılık:** P1A-01 … P1A-08  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `tests/Feature/P1AEditorialTest.php`
- `tests/Unit/MarkdownRendererTest.php`
- `tests/Feature/CinemaPlatformTest.php` (gerekirse)
- `yapilmayanlar.md`
- `task1.md`

**Adımlar:**

- [x] Yukarıdaki P1A-T01 … P1A-T40 testlerini uygula; testleri gruplara ayır:
  - `edit authorization`
  - `update behavior`
  - `comments`
  - `likes/bookmarks`
  - `markdown`
  - `cover image`
- [x] Test verisi için factory veya doğrudan model create kullan; mevcut test desenini izle.
- [x] `php artisan test --filter=P1A` ve `php artisan test --testsuite=Feature` çalıştır.
- [x] Mevcut 17 feature testinin bozulmadığını doğrula.
- [x] `yapilmayanlar.md` içindeki E1, E2, E3 durumlarını güncelle:
  - E1: kapandı
  - E2: kapandı
  - E3: kapandı (röportaj Q&A zaten vardı; makale Markdown eklendi)
- [x] `task1.md` görev kutularını işaretle; kalan riskleri not et.
- [x] `task2.md`'ye geçiş notu yaz.

**Kabul kriterleri:**

- P1A testlerinin tamamı geçer.
- Feature test paketi tamamen yeşil.
- Dokümantasyon ve durum dosyaları güncel.
- Yeni migration'lar temiz bir veritabanında çalışır (`php artisan migrate:fresh --seed` test ortamında).

---

## 5. Görev Takip Tablosu

| ID | Görev | Öncelik | Durum | Bağımlılık |
| :--- | :--- | :---: | :---: | :--- |
| P1A-00 | Baseline ve dal | P1 | ✅ Tamam | P0 |
| P1A-01 | Film düzenleme | P1 | ✅ Tamam | P1A-00 |
| P1A-02 | Makale/röportaj düzenleme | P1 | ✅ Tamam | P1A-00 |
| P1A-03 | Dashboard düzenleme UI | P1 | ✅ Tamam | P1A-01, P1A-02 |
| P1A-04 | Yorum veri modeli | P1 | ✅ Tamam | P1A-00 |
| P1A-05 | Beğeni/kaydetme | P1 | ✅ Tamam | P1A-04 |
| P1A-06 | Markdown renderer | P1 | ✅ Tamam | P1A-00 |
| P1A-07 | Kapak görseli | P1 | ✅ Tamam | P1A-03 |
| P1A-08 | Etkileşim arayüzü | P1 | ✅ Tamam | P1A-04, P1A-05 |
| P1A-09 | Test ve kapanış | P1 | ✅ Tamam | P1A-01 … P1A-08 |

**Durum işaretleri:** ⬜ Bekliyor · 🟡 Devam ediyor · ✅ Tamamlandı · ⛔ Bloke

---

## 6. Doğrulama Komutları

```bash
# Migration ve seed (test ortamı)
php artisan migrate:fresh --seed

# Route kontrolü
php artisan route:list --except-vendor | grep -E "dashboard/(films|articles|interviews)"

# P1A testleri
php artisan test --filter=P1A

# Tüm feature testleri
php artisan test --testsuite=Feature

# Frontend build
npm run build

# Manuel kontrol
php artisan serve --host=127.0.0.1 --port=8123
```

**Manuel smoke listesi:**

- [ ] `yapimci@cine.local` ile giriş → dashboard → film düzenle → kaydet.
- [ ] `webadmin@cine.local` ile giriş → başka kullanıcının makalesini düzenle.
- [ ] `test@example.com` ile giriş → makaleye yorum yap, beğen, kaydet.
- [ ] Guest olarak makale/röportaj sayfasında yorum formunun login çağırdığını doğrula.
- [ ] `[[film:inception]]` içeren bir makale oluştur → kart görünür.
- [ ] `<script>alert(1)</script>` içeren makale → script çalışmaz.
- [ ] Kapak görseli olan makale → kart ve detayda görünür.

---

## 7. Definition of Done (P1-A)

P1-A aşağıdaki koşulların tamamı sağlandığında kapanır:

- [x] Dashboard'dan film, makale ve röportaj düzenleme çalışıyor.
- [x] Düzenleme yetkisi sahibi/onaycı ile sınırlı; diğerleri 403.
- [x] Slug'lar güncellemede korunuyor.
- [x] Rejected içerik düzenlenince yeniden onaya düşüyor.
- [x] Makale ve röportaj yorumları çalışıyor; review yorumları bozulmadı.
- [x] Makale/röportaj beğeni ve kaydetme çalışıyor.
- [x] `/profile/bookmarks` yalnızca sahibine açık.
- [x] Markdown güvenli render ediliyor; XSS yok.
- [x] `[[film:slug]]` film kartı çalışıyor.
- [x] Makale kapak görseli formda ve ön yüzde görünüyor.
- [x] Röportaj video URL'si formda kaydediliyor.
- [x] P1A testleri ve mevcut testler yeşil.
- [x] `yapilmayanlar.md` ve `task1.md` güncel.

---

## 8. Riskler ve Notlar

- **Migration geri uyumluluğu:** `comments.review_id` nullable yapılırken mevcut 68 review yorumu korunmalı; üretim öncesi yedek alınmalı.
- **Yorum güvenliği:** Mevcut `CommentController@store` `user_id`'yi istemciden kabul ediyor; bu fazda mutlaka oturum kullanıcısına sabitlenmeli.
- **Markdown XSS:** `html_input => 'escape'` ve film kartı sonradan yerleştirme stratejisi korunmalı; kullanıcı HTML'i asla doğrudan render edilmemeli.
- **Slug:** Güncellemede slug üretilmemeli; aksi halde dış bağlantılar ve SEO zarar görür.
- **Moderasyon:** Onaycı olmayan kullanıcının approved içeriği düzenlemesi içeriği `pending`'e düşürür; bu davranış kullanıcıya formda açıkça bildirilmeli.
- **Kapsam:** Video oynatıcı, backdrop/stills ve bildirimler bu faza dahil değil; task2/task3 ile koordine edilmeli.
- **Test veritabanı:** `phpunit.xml` SQLite `:memory:` kullanıyor; migration'ların SQLite uyumluluğu test edilmeli.


---

## 9. Kapanış Notu (11 Aralık 2026)

P1-A tamamlandı. Uygulananlar:

- **Film/makale/röportaj düzenleme:** `FilmPolicy`, `ArticlePolicy`, `InterviewPolicy`; `GET /dashboard/{films|articles|interviews}/{x}/edit` ve `PUT` update rotaları (auth + throttle:30,1); slug güncellemede sabit; onaycı olmayan sahip approved/rejected içeriği düzenlerse `pending`'e düşer (formda uyarı gösterilir); film ekip alanları (`writer`, `cinematographer`, `composer`, `cast`) değişince ilgili pivot departmanı detach edilip `syncPeopleFromStrings()` ile yeniden senkronize edilir; makalede `reading_time` yeniden hesaplanır; röportajda `video_url` ve kişi bağlantısı güncellenir.
- **Dashboard UI:** Bekleyen içerik listelerine "✎ Düzenle" bağlantıları; `dashboard/films|articles|interviews/edit.blade.php` formları (durum bandı + yeniden moderasyon uyarısı); makale formunda `cover_image`, röportaj formunda `video_url`.
- **Yorumlar:** Migration ile `comments.review_id` nullable + `article_id`/`interview_id` FK; API tek hedef zorlar, `user_id` istemciden alınmaz, pending hedefe yorum 404, yanıt aynı hedefe ait olmalı; review yorumları geriye uyumlu.
- **Beğeni/kaydetme:** `article_likes`, `interview_likes`, `article_bookmarks`, `interview_bookmarks` tabloları (unique); web (`articles.like` vb.) ve API toggle uçları; pending içerik etkileşimi engellenir; `/profile/bookmarks` yalnızca sahibine görünür.
- **Markdown:** `App\Support\MarkdownRenderer` (`html_input=escape`, `allow_unsafe_links=false`, GFM); `[[film:slug]]` → `partials/film-card` (yalnızca approved/null statülü film); `.article-prose` tipografisi; makale kapak görseli detay + listede.
- **Testler:** `P1AEditorialInteractionsTest` — P1A-T01…T40 kapsanır (31 test metodu). Çalıştırma: `php artisan test` → 65 test / 369 assertion başarılı.

Canlı DB'ye migration'lar uygulandı (`2026_12_11_100000`, `2026_12_11_100100`); uygulama öncesi yedek: `/tmp/opencode/p1a-before.sql`.
