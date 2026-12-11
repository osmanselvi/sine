# task2.md — P1-B: Bildirimler, Küresel Arama ve Festival/Ödül Keşfi

**Faz:** P1-B  
**Durum:** ✅ Tamamlandı (11 Aralık 2026)
**Dal:** `feat/p1b-notifications-search-awards`
**Doğrulama:** `P1BNotificationsTest` + `P1BSearchTest` + `P1BAwardsTest` (41 test) — tüm suite 106 test / 533 assertion yeşil.  
**Kaynak:** `/var/www/sine/markdown/yapilmayanlar.md` — E4, E8, E9; `development-notice1.md` — 3.3, 3.9, 3.10  
**Bağımlılık:** `task1.md` (P1-A) tamamlanmış olmalı  
**Hedef:** İçerik üreticisine geri bildirim, tüm platformda arama ve festival/ödül keşfini çalışır hale getirmek.

---

## 1. Amaç ve Kapsam

Bu fazın sonunda:

1. İçerik onaylandığında/reddedildiğinde gönderene **veritabanı bildirimi** gidecek; dashboard'da **moderasyon geçmişi** görünecek.
2. Üst çubukta **küresel arama** olacak; film, kişi, makale, röportaj ve koleksiyonlar tek aramada bulunacak.
3. Ana sayfada **"Ödüllü & Festival Filmleri"** filtresi, film kartlarında ödül rozeti ve ayrı bir **festival arşivi** olacak.
4. Dashboard'dan film ödülü ekleme/düzenleme/silme yapılabilecek.
5. Tüm davranışlar feature testleriyle doğrulanacak.

**Kapsam dışı:** Backdrop/stills, röportaj video oynatıcısı, eleştirmen/izleyici puan ayrımı (task3); veri setinin toplu zenginleştirilmesi (task4).

---

## 2. Başlangıç Durumu

- `notifications` tablosu yok; `User` modelinde yalnızca `Notifiable` trait'i var.
- `notifications` sınıfı, `notify()` çağrısı veya bildirim UI'ı yok.
- `DashboardController@moderate` yalnızca `status` ve `approved_by` güncelliyor; red nedeni, geçmiş veya bildirim yok.
- Arama yalnızca `/api/films` üzerinden filmleri kapsıyor; `resources/js/app.js` `fetchFilms()` kullanıyor.
- Arama çubuğu yalnızca `resources/views/home.blade.php` içinde (`#searchInput`); diğer sayfalarda yok.
- `film_awards` tablosu ve `FilmAward` modeli var; 13 kayıt (Cannes 8, Oscar 5), tamamı `winner`.
- Ödül rozetleri yalnızca film detayında ve Günün Filmi vitrininde (en fazla 2) gösteriliyor.
- Ana sayfada ödül/festival filtresi, film kartlarında ödül rozeti, festival arşiv sayfası ve dashboard ödül CRUD'u yok.
- `FilmController@index` `award`, `festival`, `awarded` parametrelerini desteklemiyor.
- Feature testleri: 17 test / 180 assertion.

---

## 3. Faz Haritası

| Alt faz | Kapsam | Ana çıktı | Durum |
| :--- | :--- | :--- | :---: |
| **P1B-1** | Bildirim ve moderasyon geçmişi | `notifications` tablosu, sınıflar, bell UI, `moderation_logs` | ✅ Tamam |
| **P1B-2** | Küresel arama | `/search`, `/api/search`, üst çubuk arama, gruplu sonuçlar | ✅ Tamam |
| **P1B-3** | Festival/ödül keşfi | Ana sayfa filtresi, kart rozetleri, `/festivals`, ödül CRUD | ✅ Tamam |
| **P1B-4** | Test ve kapanış | Feature testleri, dokümantasyon, durum güncellemesi | ✅ Tamam |

---

## 4. Görev Listesi

### P1B-00 — Baseline ve çalışma dalı

**Öncelik:** P1  
**Bağımlılık:** P1-A tamamlandı  
**Tahmini efor:** 15 dakika

**Adımlar:**

- [x] `git switch -c feat/p1b-notifications-search-awards`
- [x] `php artisan test --testsuite=Feature` ile baseline doğrula.
- [x] `php artisan route:list --except-vendor > /tmp/opencode/routes-before-p1b.txt`
- [x] DB yedeği: `mysqldump -ucineuser -p'56b38BQoi^' cine_db > /tmp/opencode/p1b-before.sql`
- [x] Mevcut ödül verisini dışa aktar: `SELECT * FROM film_awards;`

**Kabul kriteri:** Baseline yeşil; yedek ve route listesi hazır.

---

### P1B-01 — Bildirim altyapısı

**Öncelik:** P1  
**Bağımlılık:** P1B-00  
**Tahmini efor:** 2 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_create_notifications_table.php` (Laravel üretir)
- `app/Notifications/ContentModeratedNotification.php` (yeni)
- `app/Notifications/ContentSubmittedNotification.php` (opsiyonel)
- `app/Models/User.php` (gerekirse)

**Uygulama adımları:**

- [x] `php artisan notifications:table` ile migration üret, ardından `php artisan migrate`.
- [x] `ContentModeratedNotification` oluştur:
  - Kanallar: `['database']`
  - Girdi: `$contentType` (`film|article|interview|review`), `$contentId`, `$title`, `$status` (`approved|rejected`), `$note` (nullable), `$url` (nullable).
  - `toArray()`:
    ```php
    [
        'type' => 'content_moderated',
        'content_type' => $this->contentType,
        'content_id' => $this->contentId,
        'title' => $this->title,
        'status' => $this->status,
        'note' => $this->note,
        'url' => $this->url,
        'message' => $this->status === 'approved'
            ? "“{$this->title}” yayına alındı."
            : "“{$this->title}” reddedildi.",
    ]
    ```
- [x] `ContentSubmittedNotification` (opsiyonel): yeni içerik onaya düştüğünde `admin`/`webadmin` kullanıcılarına bildirim. Bu, notice'in doğrudan şartı değil; moderasyon kuyruğu zaten var. Kapsamı şişirmemek için opsiyonel bırak.
- [x] Bildirim gönderiminde `Notification::send()` veya `$user->notify()` kullan; kuyruk kullanılacaksa `ShouldQueue` ve `php artisan queue:work` dokümantasyonu ekle. Varsayılan senkron çalışsın.
- [x] `User` modelinde `notifications()` ilişkisi `Notifiable` trait'inden gelir; ek tanım gerekmez.

**Kabul kriterleri:**

- `php artisan migrate` sonrası `notifications` tablosu oluşur.
- Bir kullanıcıya `notify()` çağrıldığında `notifications` tablosunda kayıt oluşur.
- Bildirim verisi tip, başlık, durum, not ve URL içerir.
- Bildirim oluşturma hatası moderasyon işlemini bloke etmez (try/catch veya transaction dışı).

**Testler:**

- P1B-T01: `ContentModeratedNotification` database kanalına yazılır.
- P1B-T02: `toArray()` beklenen alanları içerir.

---

### P1B-02 — Moderasyon geçmişi ve red nedeni

**Öncelik:** P1  
**Bağımlılık:** P1B-01  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `database/migrations/xxxx_create_moderation_logs_table.php` (yeni)
- `app/Models/ModerationLog.php` (yeni)
- `app/Http/Controllers/DashboardController.php`
- `resources/views/dashboard/index.blade.php`
- `app/Models/Film.php`, `Article.php`, `Interview.php`, `Review.php` (ilişki)

**Uygulama adımları:**

- [x] `moderation_logs` tablosu:
  ```php
  Schema::create('moderation_logs', function (Blueprint $table) {
      $table->id();
      $table->morphs('moderatable'); // moderatable_type, moderatable_id
      $table->foreignId('moderator_id')->constrained('users')->cascadeOnDelete();
      $table->string('action', 20); // submitted, approved, rejected
      $table->text('note')->nullable();
      $table->timestamps();
      $table->index(['moderatable_type', 'moderatable_id', 'created_at']);
  });
  ```
- [x] `ModerationLog` modeli: `$fillable`, `moderatable(): MorphTo`, `moderator(): BelongsTo`.
- [x] İçerik modellerine `moderationLogs(): MorphMany` ilişkisi ekle.
- [x] `DashboardController@moderate`:
  - `note` doğrula: `nullable|string|max:1000`.
  - **Red işleminde not zorunlu olsun**: `action = reject` ise `note` `required`.
  - İçerik güncellendikten sonra `ModerationLog::create([...])`.
  - İçerik sahibine bildirim gönder:
    - Film: `$model->created_by`
    - Makale/Röportaj/Eleştiri: `$model->user_id`
    - Moderator kendisiyse bildirim gönderme.
  - Onay bildirimi URL'si:
    - Film → `route('films.show', $model->slug)`
    - Makale → `route('articles.show', $model->slug)`
    - Röportaj → `route('interviews.show', $model->slug)`
    - Eleştiri → `route('films.show', $model->film->slug) . '#review-' . $model->id`
    - Red durumunda URL `route('dashboard')` olsun (içerik yayında değil).
  - Bildirim gönderimi `try/catch` ile sarılsın; moderasyon başarısız olmasın.
- [x] Dashboard moderasyon kuyruğunda:
  - Her içerik için durum rozeti (`pending`, `approved`, `rejected`).
  - Son moderasyon notu (`$item->moderationLogs->last()->note`) göster.
  - "Geçmiş" için son 5 log (tarih, moderatör, aksiyon, not).
  - Reddet butonu bir modal/prompt ile not istesin; boş not gönderilemesin.
- [x] Dashboard'da "Benim İçeriklerim" listesinde rejected içerikler için "Düzenle ve yeniden gönder" bağlantısı (task1 edit rotası).
- [x] API `moderate` yanıtına `notification_sent` ve `status` ekle (opsiyonel).

**Kabul kriterleri:**

- Onay/red işlemi `moderation_logs` kaydı oluşturur.
- Red işleminde not zorunlu; boş not 422 döner.
- İçerik sahibi bildirim alır; moderatör kendine bildirim almaz.
- Dashboard'da durum ve son not görünür.
- Mevcut moderasyon akışı bozulmaz; review moderasyonu da loglanır.

**Testler:**

- P1B-T03: Onay → log + bildirim.
- P1B-T04: Red → not zorunlu; notla log + bildirim.
- P1B-T05: Moderatör kendi içeriğini onaylarsa bildirim gitmez.
- P1B-T06: Dashboard son notu gösterir.
- P1B-T07: Yetkisiz kullanıcı moderasyon yapamaz (P0 testi korunur).

---

### P1B-03 — Bildirim merkezi ve üst çubuk zili

**Öncelik:** P1  
**Bağımlılık:** P1B-01, P1B-02  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/NotificationController.php` (yeni)
- `resources/views/notifications/index.blade.php` (yeni)
- `resources/views/partials/notification-bell.blade.php` (yeni)
- `resources/views/layouts/app.blade.php`
- `resources/js/app.js`

**Uygulama adımları:**

- [x] Rotalar (`auth` grubu):
  ```php
  Route::get('/notifications', [NotificationController::class, 'index'])
      ->name('notifications.index');
  Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
      ->name('notifications.read');
  Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
      ->name('notifications.read-all');
  ```
- [x] `NotificationController@index`: `$request->user()->notifications()->paginate(20)`; okunmamış sayısı.
- [x] `markAsRead`: bildirimin `notifiable_id` ve `notifiable_type` sahibi oturumdaki kullanıcı mı kontrol et; değilse 403.
- [x] `markAllAsRead`: `$user->unreadNotifications->markAsRead()`.
- [x] `notification-bell` partial:
  - Zil ikonu + okunmamış sayı badge'i.
  - Dropdown: son 5 bildirim, "Tümünü gör", "Tümünü okundu işaretle".
  - Her bildirimde başlık, mesaj, zaman, durum rengi; tıklayınca `read` POST + hedef URL'ye git.
- [x] `layouts/app.blade.php` üst çubuğa partial'ı ekle; yalnızca `auth()->check()` ise göster.
- [x] JS: dropdown aç/kapat, dışarı tıklayınca kapan, `fetch` ile okundu işaretle, badge güncelle. Basit polling (60 sn) opsiyonel; sayfa yenilemede güncel olması yeterli.
- [x] `/notifications` sayfası: tüm bildirimler, okundu/okunmadı filtresi, sayfalama, boş durum.
- [x] Bildirim metinleri Türkçe ve erişilebilir (`aria-label`, `role="status"`).

**Kabul kriterleri:**

- Giriş yapan kullanıcı zil ikonunu ve okunmamış sayısını görür.
- Bildirim tıklanınca okundu olur ve ilgili sayfaya gider.
- "Tümünü okundu işaretle" çalışır.
- Başka kullanıcının bildirimi okunamaz.
- Guest bildirim sayfasına erişemez.

**Testler:**

- P1B-T08: `/notifications` auth gerektirir.
- P1B-T09: Kullanıcı yalnızca kendi bildirimlerini görür.
- P1B-T10: Okundu işaretleme yalnızca sahibi tarafından yapılır.
- P1B-T11: Okunmamış sayısı doğru.
- P1B-T12: Tümünü okundu işaretle çalışır.

---

### P1B-04 — Küresel arama servisi ve API

**Öncelik:** P1  
**Bağımlılık:** P1B-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `app/Services/GlobalSearchService.php` (yeni)
- `app/Http/Controllers/SearchController.php` (yeni)
- `routes/web.php`
- `routes/api.php`
- `tests/Feature/P1BSearchTest.php` (yeni)

**Uygulama adımları:**

- [x] `GlobalSearchService::search(string $query, ?string $type = null, int $limit = 10): array`:
  - Filmler: `status approved` veya `null`; `title`, `original_title`, `director`, `cast`, `genre`, `country`, `year`.
  - Kişiler: `name`, `bio`, `country`; kişi sayfası URL'si.
  - Makaleler: `approved`; `title`, `excerpt`, `content`.
  - Röportajlar: `approved`; `title`, `excerpt`, `content`, `interviewee_name`.
  - Koleksiyonlar: `title`, `description` (opsiyonel; notice'te doğrudan yok, ancak platform aramasında değerli).
  - Her grup için `total` ve `items` döndür.
- [x] Sorgu güvenliği:
  - `%` ve `_` karakterlerini `LIKE` için escape et.
  - Laravel `whereLike` kullan (Laravel 11+); yoksa `where(..., 'like', ...)` + escape.
  - Kullanıcı girdisini asla ham SQL'e koyma.
- [x] Sıralama:
  - Tam başlık eşleşmesi → başlık "starts with" → içerikte geçen.
  - Basit `orderByRaw('CASE WHEN title = ? THEN 0 WHEN title LIKE ? THEN 1 ELSE 2 END', ...)`.
  - Filmlerde `weighted_rating` (task3) varsa ikincil sıralama; yoksa `year desc`.
- [x] `SearchController@index`:
  - Web: `GET /search?q=...&type=film|person|article|interview|collection`; gruplu sonuçları `search/index.blade.php`'ye gönder.
  - API: `GET /api/search?q=...&type=...&limit=5`; JSON.
  - Boş `q` → boş sonuç + "Aramak için bir şey yazın".
  - `q` min 2 karakter; kısa sorguda boş sonuç.
- [x] JSON formatı:
  ```json
  {
    "success": true,
    "query": "nuri",
    "groups": {
      "films": {"total": 3, "items": [{"id":1,"title":"...","url":"/films/...","subtitle":"...","image":"..."}]},
      "people": {"total": 1, "items": [...]},
      "articles": {"total": 0, "items": []},
      "interviews": {"total": 0, "items": []},
      "collections": {"total": 0, "items": []}
    }
  }
  ```
- [x] Yalnızca `approved` içerik döndür; pending/rejected sızıntısı olmasın.
- [x] Sonuç URL'leri `route()` ile üret; JSON'da mutlak yol yeterli.

**Kabul kriterleri:**

- Film, kişi, makale, röportaj ve koleksiyon araması çalışır.
- Pending/rejected içerik sonuçlarda yok.
- `%`, `_`, `'` gibi karakterler güvenli.
- Sonuçlar tür ve toplam sayı ile gruplanır.
- Boş/kısa sorgu hata vermez.

**Testler:**

- P1B-T13: Film adı aranınca film bulunur.
- P1B-T14: Yönetmen/oyuncu adı aranınca film bulunur.
- P1B-T15: Kişi adı/biyografisi aranınca kişi bulunur.
- P1B-T16: Makale başlığı/içeriği aranınca makale bulunur.
- P1B-T17: Röportaj başlığı/içeriği aranınca röportaj bulunur.
- P1B-T18: Pending makale sonuçta yok.
- P1B-T19: `%` ve `_` sorgusu tüm kayıtları döndürmez.
- P1B-T20: `type=film` yalnızca film döndürür.

---

### P1B-05 — Üst çubuk arama deneyimi

**Öncelik:** P1  
**Bağımlılık:** P1B-04  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `resources/views/partials/global-search.blade.php` (yeni)
- `resources/views/layouts/app.blade.php`
- `resources/js/app.js`
- `resources/views/home.blade.php`
- `resources/views/search/index.blade.php` (yeni)

**Uygulama adımları:**

- [x] `global-search` partial:
  - Masaüstünde üst çubukta input + büyüteç.
  - Mobilde ikon; tıklayınca tam ekran overlay.
  - Form `action="{{ route('search.index') }}" method="GET"`; `name="q"`.
  - `aria-label="Sitede ara"`, `role="search"`.
- [x] `layouts/app.blade.php` üst çubuğa partial'ı ekle; her sayfada görünür.
- [x] Canlı öneri:
  - Input'a 300 ms debounce; `fetch('/api/search?q=...&limit=3')`.
  - Dropdown'da gruplu ilk 3 sonuç + "Tüm sonuçları gör".
  - `AbortController` ile eski isteği iptal et.
  - Klavye: `ArrowDown/Up`, `Enter`, `Escape`; `aria-expanded`, `role="listbox"`.
  - Dışarı tıklayınca kapan.
  - Sonuç metinleri `textContent` ile basılmalı (XSS yok).
- [x] `search/index.blade.php`:
  - Başlık: "Arama: {q}".
  - Sekmeler: Tümü, Filmler, Kişiler, Yazılar, Röportajlar, Seçkiler.
  - Tümü: her gruptan ilk 5, "Tümünü gör" bağlantısı.
  - Tür sekmesi: sayfalı tam liste.
  - Sonuç kartları: görsel, başlık, alt başlık, tür rozeti.
  - Sonuç yoksa öneriler (popüler filmler, son makaleler).
- [x] Ana sayfa `#searchInput` davranışını güncelle:
  - Artık film filtresi yerine küresel arama önerileri göstersin.
  - Enter → `/search?q=...`.
  - Dönem/sıralama/sayfalama `fetchFilms()` çağrıları etkilenmesin; arama parametresi `fetchFilms`'ten ayrılsın.
  - Mevcut `currentSearch` kullanımını gözden geçir; `fetchFilms('')` ile filtre listesi korunur.
- [x] Arama sonuç sayfasında `noindex` meta etiketi (opsiyonel; özel arama sayfaları için).

**Kabul kriterleri:**

- Arama çubuğu tüm sayfalarda görünür.
- Yazarken gruplu öneriler gelir; Enter sonuç sayfasına gider.
- Sonuç sayfası sekmeli ve sayfalı çalışır.
- Ana sayfadaki dönem/sıralama filtreleri bozulmaz.
- Mobil overlay kullanılabilir; klavye erişimi vardır.
- XSS yok; sonuçlar kaçırılmış basılır.

**Testler:**

- P1B-T21: `/search?q=...` 200 ve sonuçları içerir.
- P1B-T22: Arama partial'ı layout'ta render edilir.
- P1B-T23: Sonuç yoksa boş durum gösterilir.
- P1B-T24: `type=article` sekmesi yalnızca makale gösterir.
- P1B-T25: Ana sayfa dönem filtresi hâlâ çalışır (regresyon).

---

### P1B-06 — Ödül filtreleri ve film kartı rozetleri

**Öncelik:** P1  
**Bağımlılık:** P1B-00  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `app/Http/Controllers/API/FilmController.php`
- `app/Models/Film.php`
- `resources/js/app.js`
- `resources/views/home.blade.php`
- `resources/views/partials/film-card.blade.php` (varsa) / film kartı partial'ı
- `tests/Feature/P1BAwardsTest.php` (yeni)

**Uygulama adımları:**

- [x] `Film` modeline ilişkiler:
  - `awards(): HasMany` zaten var.
  - `latestAward(): HasOne` → `$this->hasOne(FilmAward::class)->latestOfMany('year')` (veya `latestOfMany()`).
- [x] `FilmController@index`:
  - `withCount('awards')` ve `with('latestAward')`.
  - `awarded` parametresi: `awarded=1` → `whereHas('awards')`.
  - `festival` parametresi: `whereHas('awards', fn ($q) => $q->where('festival_name', $festival))`.
  - `award_result` opsiyonel: `winner`/`nominee`/`official_selection`.
  - `sort=awards_desc` → `orderByDesc('awards_count')`.
- [x] Ana sayfa filtre çubuğuna "Ödüllü & Festival Filmleri" butonu ekle:
  - `onclick="window.setFilmAwardFilter('awarded')"` veya mevcut filtre desenine uygun.
  - Festival kısayolları: Cannes, Oscar, Venedik, Berlinale, Altın Portakal (veri varsa).
  - Aktif filtreyi `currentAwardFilter` durumunda tut; `fetchFilms` parametrelerine ekle.
- [x] Film kartlarında:
  - `awards_count > 0` ise `🏆 {count}` rozeti.
  - `latestAward` varsa festival adı tooltip/alt metin.
  - Kartlarda N+1 oluşmaması için `withCount`/`with` kullan.
- [x] Ana sayfada "Ödüllü & Festival Filmleri" bölümü:
  - En az 4 ödüllü film kartı.
  - "Tüm festival arşivi →" bağlantısı.
- [x] API yanıtında `awards_count` ve `latest_award` alanlarının bulunduğunu doğrula.

**Kabul kriterleri:**

- `awarded=1` yalnızca ödüllü filmleri döndürür.
- `festival=Cannes Film Festivali` yalnızca o festivalde ödülü olan filmleri döndürür.
- Film kartında ödül rozeti görünür.
- Ödülsüz filmlerde rozet yok.
- Mevcut sıralama/on yıl/sayfalama bozulmaz.

**Testler:**

- P1B-T26: `awarded=1` yalnızca ödüllü filmleri döndürür.
- P1B-T27: Festival filtresi doğru çalışır.
- P1B-T28: Kartta `awards_count` rozeti render edilir.
- P1B-T29: Ödülsüz filmde rozet yok.
- P1B-T30: N+1 yok (film sayısı + sabit sorgu sayısı; `DB::listen` ile kontrol).

---

### P1B-07 — Festival arşivi sayfası

**Öncelik:** P1  
**Bağımlılık:** P1B-06  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `app/Http/Controllers/FestivalController.php` (yeni)
- `routes/web.php`
- `resources/views/festivals/index.blade.php` (yeni)
- `resources/views/festivals/show.blade.php` (yeni)
- `resources/views/partials/film-card.blade.php`

**Uygulama adımları:**

- [x] `GET /festivals` → festival listesi:
  - `film_awards` kayıtlarını `festival_name` bazında grupla.
  - Her festival için: toplam ödül, film sayısı, yıl aralığı, son yıl, `winner`/`nominee` sayıları.
  - Ödül sayısına göre sırala.
- [x] `GET /festivals/{festival}` → festival detayı:
  - `where('festival_name', urldecode($festival))`.
  - Yıla göre grupla; her yıl için winner/nominee/official_selection ayrımı.
  - Film kartı + ödül adı + varsa `person` adı.
  - Kişiye tıklanınca `/people/{slug}`; filme tıklanınca `/films/{slug}`.
  - Festival bulunamazsa 404.
- [x] URL üretimi:
  - `route('festivals.show', urlencode($festivalName))` veya `Str::slug` eşlemesi.
  - Türkçe karakterlerde `urlencode`/`rawurlencode` tutarlılığını test et.
  - Alternatif: `/festivals?festival=...` query param; slug çakışması yoksa path tercih edilir.
- [x] Ana sayfa ve film detayındaki ödül rozetlerinden festival sayfasına bağlantı ver.
- [x] Sayfalarda breadcrumb ve geri dönüş bağlantısı.
- [x] SEO: `title`, `meta_description`, canonical.

**Kabul kriterleri:**

- `/festivals` tüm festivalleri ödül sayısıyla listeler.
- `/festivals/{festival}` o festivalin yıllara göre ödüllerini gösterir.
- Film ve kişi bağlantıları doğru.
- Bilinmeyen festival 404.
- Türkçe festival adları URL'de çalışır.

**Testler:**

- P1B-T31: `/festivals` 200 ve Cannes/Oscar görünür.
- P1B-T32: Festival detayı doğru filmleri gösterir.
- P1B-T33: Bilinmeyen festival 404.
- P1B-T34: Ödül sonucu (winner/nominee) doğru etiketlenir.
- P1B-T35: Kişi bağlantısı doğru profile gider.

---

### P1B-08 — Dashboard ödül yönetimi

**Öncelik:** P1  
**Bağımlılık:** P1B-06, task1 film edit formu  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Models/FilmAward.php`
- `resources/views/dashboard/films/edit.blade.php`
- `database/migrations/xxxx_add_unique_index_to_film_awards_table.php` (yeni)

**Uygulama adımları:**

- [x] Migration: `film_awards` için unique index:
  ```php
  $table->unique(
      ['film_id', 'festival_name', 'award_name', 'year', 'result'],
      'film_awards_unique'
  );
  ```
  Mevcut veride çift kayıt varsa önce temizle; migration öncesi kontrol et.
- [x] Rotalar (`auth` + `throttle` + onaycı):
  ```php
  Route::post('/dashboard/films/{film}/awards', [DashboardController::class, 'storeAward'])
      ->name('dashboard.films.awards.store');
  Route::put('/dashboard/awards/{award}', [DashboardController::class, 'updateAward'])
      ->name('dashboard.awards.update');
  Route::delete('/dashboard/awards/{award}', [DashboardController::class, 'destroyAward'])
      ->name('dashboard.awards.destroy');
  ```
- [x] `storeAward`:
  - `abort_unless($user->canApproveContent(), 403)`.
  - Doğrulama: `festival_name` required max 150; `award_name` required max 200; `year` required integer 1920–2030; `result` in `winner,nominee,official_selection`; `person_id` nullable exists.
  - `updateOrCreate` ile çift kayıt engeli.
- [x] `updateAward`: aynı doğrulama; `film_id` değiştirilemez.
- [x] `destroyAward`: onaycı; sil.
- [x] Film edit sayfasında "Ödüller" bölümü:
  - Mevcut ödülleri tablo halinde göster (festival, ödül, yıl, sonuç, kişi, sil).
  - Yeni ödül ekleme formu.
  - Ödül yoksa boş durum.
- [x] Dashboard'da ödül ekleme/silme sonrası flash mesaj.
- [x] Ödül değişikliklerinde ana sayfa/film önbelleği varsa temizle (task4 cache ile koordine).

**Kabul kriterleri:**

- Onaycı film için ödül ekleyebilir, düzenleyebilir, silebilir.
- Yetkisiz kullanıcı 403 alır.
- Aynı ödül iki kez eklenemez.
- Geçersiz yıl/sonuç 422 döner.
- Film detayında yeni ödül görünür.
- Mevcut 13 ödül kaydı korunur.

**Testler:**

- P1B-T36: Onaycı ödül ekler → DB'de kayıt.
- P1B-T37: Yetkisiz kullanıcı 403.
- P1B-T38: Aynı ödül ikinci kez eklenince tek kayıt.
- P1B-T39: Ödül güncellenir/silinir.
- P1B-T40: Geçersiz `result` 422.

---

### P1B-09 — Test matrisi, regresyon ve dokümantasyon

**Öncelik:** P1  
**Bağımlılık:** P1B-01 … P1B-08  
**Tahmini efor:** 3 saat  
**Etkilenen dosyalar:**

- `tests/Feature/P1BNotificationsTest.php`
- `tests/Feature/P1BSearchTest.php`
- `tests/Feature/P1BAwardsTest.php`
- `yapilmayanlar.md`
- `task2.md`

**Adımlar:**

- [x] P1B-T01 … T40 testlerini uygula.
- [x] `php artisan test --filter=P1B` ve `php artisan test --testsuite=Feature` çalıştır.
- [x] P1-A testlerinin bozulmadığını doğrula.
- [x] Arama performansını kontrol et:
  - 34 film / 201 kişi / 4 makale / 5 röportaj için sorgu süresi < 200 ms (yerel).
  - `EXPLAIN` ile `LIKE` sorgularının index kullanımını incele; gerekirse task4'te full-text index.
- [x] `yapilmayanlar.md` E4, E8, E9 durumlarını güncelle.
- [x] `task2.md` görev kutularını işaretle.
- [x] `task3.md`'ye geçiş notu yaz.

**Kabul kriterleri:**

- Tüm P1B testleri geçer.
- Feature test paketi yeşil.
- Arama sonuçları pending içerik sızdırmaz.
- Bildirimler moderasyonu bloke etmez.
- Dokümantasyon güncel.

---

## 5. Görev Takip Tablosu

| ID | Görev | Öncelik | Durum | Bağımlılık |
| :--- | :--- | :---: | :---: | :--- |
| P1B-00 | Baseline ve dal | P1 | ✅ Tamam | P1-A |
| P1B-01 | Bildirim altyapısı | P1 | ✅ Tamam | P1B-00 |
| P1B-02 | Moderasyon geçmişi | P1 | ✅ Tamam | P1B-01 |
| P1B-03 | Bildirim merkezi | P1 | ✅ Tamam | P1B-01, P1B-02 |
| P1B-04 | Arama servisi/API | P1 | ✅ Tamam | P1B-00 |
| P1B-05 | Arama UI | P1 | ✅ Tamam | P1B-04 |
| P1B-06 | Ödül filtreleri | P1 | ✅ Tamam | P1B-00 |
| P1B-07 | Festival arşivi | P1 | ✅ Tamam | P1B-06 |
| P1B-08 | Ödül CRUD | P1 | ✅ Tamam | P1B-06, task1 |
| P1B-09 | Test ve kapanış | P1 | ✅ Tamam | P1B-01 … P1B-08 |

**Durum işaretleri:** ⬜ Bekliyor · 🟡 Devam ediyor · ✅ Tamamlandı · ⛔ Bloke

---

## 6. Doğrulama Komutları

```bash
# Bildirim tablosu ve migration
php artisan notifications:table
php artisan migrate

# Route kontrolü
php artisan route:list --except-vendor | grep -E "notifications|search|festivals|awards"

# P1B testleri
php artisan test --filter=P1B

# Tüm feature testleri
php artisan test --testsuite=Feature

# Frontend build
npm run build

# Manuel arama testi
curl -s "http://127.0.0.1:8123/api/search?q=nuri" | head
```

**Manuel smoke listesi:**

- [ ] `yapimci@cine.local` ile film gönder → `webadmin` reddet (not yaz) → `yapimci` bildirimi görür.
- [ ] Bildirim ziline tıkla → okundu → dashboard'da red notu görünür.
- [ ] Üst çubukta "nuri" ara → film + kişi sonuçları gelir.
- [ ] "inception" ara → film sonucu gelir.
- [ ] Ana sayfada "Ödüllü & Festival Filmleri" filtresini aç → yalnızca ödüllü filmler.
- [ ] `/festivals` → Cannes → filmleri ve yılları gör.
- [ ] `webadmin` ile film düzenle → ödül ekle → film detayında görünür.

---

## 7. Definition of Done (P1-B)

- [x] Onay/red işleminde içerik sahibine bildirim gidiyor.
- [x] Dashboard'da moderasyon notu ve geçmişi görünüyor.
- [x] Bildirim merkezi, okundu işaretleme ve zil sayacı çalışıyor.
- [x] Küresel arama film, kişi, makale, röportaj ve koleksiyonları kapsıyor.
- [x] Arama çubuğu tüm sayfalarda ve mobilde çalışıyor.
- [x] Ödüllü film filtresi ve kart rozetleri çalışıyor.
- [x] Festival arşivi sayfaları çalışıyor.
- [x] Dashboard'dan ödül ekleme/düzenleme/silme çalışıyor.
- [x] P1B testleri ve mevcut testler yeşil.
- [x] `yapilmayanlar.md` ve `task2.md` güncel.

---

## 8. Riskler ve Notlar

- **Bildirim güvenilirliği:** Bildirim gönderimi moderasyonu bloke etmemeli; `try/catch` ve log kullanılmalı.
- **Kuyruk:** `ShouldQueue` kullanılırsa queue worker çalışmazsa bildirim gitmez; varsayılan senkron, ileride kuyruk opsiyonu.
- **Moderasyon notu:** Red işleminde not zorunluluğu mevcut dashboard akışını değiştirir; butonlar modal/prompt ile güncellenmeli.
- **Arama performansı:** `LIKE %...%` büyük veride yavaşlar; 201 kişi/34 film için sorun değil, ölçekte full-text index (task4).
- **Arama XSS:** Sonuç başlıkları `textContent` ile basılmalı; JSON içinde HTML yok.
- **Festival adları:** Serbest metin; aynı festival farklı yazımlarla çoğalabilir. Task4'te normalizasyon veya `festivals` tablosu düşünülebilir.
- **Ödül unique index:** Mevcut veride çift kayıt varsa migration öncesi temizlik gerekir.
- **Kapsam:** Backdrop/stills ve puan ayrımı task3'te; bu fazda eklenmemeli.


---

## 9. Kapanış Notu (11 Aralık 2026)

P1-B tamamlandı. Uygulananlar:

- **Bildirimler (P1B-01…03):** `notifications` tablosu + senkron `ContentModeratedNotification` (database kanalı). Moderasyon sonrası içerik sahibine bildirim (moderatör kendine gönderilmez, hata moderasyonu bloke etmez — try/catch + log). Üst çubukta zil + okunmamış rozeti (son 5, native dropdown), `/notifications` sayfası (filtreli, sayfalı), okundu/tümünü-okundu (sahip dışı 403).
- **Moderasyon geçmişi (P1B-02):** `moderation_logs` (morphs + moderator + action + note); redde not zorunlu (422), onayda opsiyonel. Dashboard kuyruğunda durum rozeti, son not ve son 5 kayıt geçmişi; onaycı olmayanlara "Benim İçeriklerim" bölümü (durum + not + geçmiş + "Düzenle ve yeniden gönder").
- **Küresel arama (P1B-04…05):** `GlobalSearchService` (film/kişi/makale/röportaj/koleksiyon; LIKE escape, başlık öncelikli sıralama, yalnızca approved) + web `/search` (sekmeli) ve API `/api/search`. Layout üst çubukta arama (canlı öneriler: debounce, AbortController, klavye) + mobilde kullanılabilir; ana sayfa kutusu Enter ile `/search`'e gider, yazarken film filtresi korunur.
- **Ödüller (P1B-06…08):** `Film.latestAward`, API'de `awarded=1` / `festival=` / `award_result=` / `sort=awards_desc` (eager `withCount`+`with`, kartlarda 🏆 rozeti); ana sayfada "Ödüllü & Festival Filmleri" filtresi + festival kısayolları + ödüllü filmler bölümü; `/festivals` ve `/festivals/{festival}` (yıllara göre, sonuç etiketli, kişi/film linkli, bilinmeyen 404); dashboard ödül CRUD (onaycıya özel, unique index + `updateOrCreate`), film edit sayfasında ödül tablosu/formu. Mevcut 13 ödül kaydı korundu.
- **Testler:** P1B-T01…T40 (41 test metodu; T30 N+1 sorgu sayımı dahil). `php artisan test` → 106 test / 533 assertion başarılı.

Canlı DB'ye migration'lar uygulandı (`create_notifications_table`, `create_moderation_logs_table`, `add_unique_index_to_film_awards_table`); uygulama öncesi yedek: `/tmp/opencode/p1b-before.sql`.

**Sonraki faz:** task3 (P2) — backdrop/stills, röportaj video oynatıcısı, eleştirmen/izleyici ayrımı, on yıl gezgini iyileştirmeleri.
