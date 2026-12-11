# task0.md — P0: Acil Güvenlik ve Moderasyon

**Faz:** P0  
**Durum:** ✅ Tamamlandı (11 Aralık 2026)  
**Kaynak:** `/var/www/sine/markdown/yapilmayanlar.md` — P0 bölümü  
**Hedef:** Notice'teki güvenlik ve moderasyon açıklarını kapatmak; yeni özellik geliştirmeye geçmeden önce veri sızıntısı ve kötüye kullanım risklerini ortadan kaldırmak.

---

## 1. Amaç ve Kapsam

Bu fazın sonunda:

1. `/dashboard/*` rotaları kimlik doğrulamalı ve yazma uçları rate limit'li olacak.
2. `pending` / `rejected` film eleştirileri hiçbir public sayfada, API'de veya puan ortalamasında görünmeyecek.
3. Dashboard'daki film seçim listeleri, onay yetkisi olmayan kullanıcılara başka kullanıcıların `pending` / `rejected` filmlerini göstermeyecek.
4. Bu davranışlar için feature testleri eklenecek.

**Kapsam dışı:** Yeni UI özellikleri, dashboard düzenleme ekranları, bildirimler, küresel arama, backdrop/stills, puan ayrımı. Bunlar sonraki task dosyalarında ele alınacak.

---

## 2. Başlangıç Durumu

Mevcut durum ve riskler:

- `routes/web.php` içindeki `/dashboard/*` rotaları `auth` middleware grubunda değil; yetki kontrolü controller içindeki `abort_unless` çağrılarına bırakılmış.
- `/dashboard/*` POST/PUT rotalarında `throttle` yok.
- `ReviewController@index` tüm statüleri döndürüyor.
- Film detay rotası `$film->reviews` ilişkisini status filtresi olmadan yüklüyor.
- `Film::weightedRating()` ve `FilmController@index` ortalama hesaplarında review statüsünü filtrelemiyor.
- `DashboardController@index` içindeki `$films` sorgusu tüm film statülerini çekiyor; bu liste röportaj/makale/koleksiyon formlarındaki seçimlerde kullanılıyor.
- Mevcut test durumu: `php artisan test --testsuite=Feature` → 17 test, 180 assertion, tümü geçiyor.

> Not: Bu görevler yeni özellik eklemez; mevcut davranışı güvenli hale getirir. Mevcut `development-notice1.md`, `yapilmayanlar.md` ve diğer untracked dosyalar korunmalıdır.

---

## 3. Faz Haritası

Task dosyaları P0'dan başlayarak sırayla ilerleyecek:

| Dosya | Faz | Kapsam | Durum |
| :--- | :--- | :--- | :---: |
| `task0.md` | **P0** | Dashboard auth + throttle, review moderasyonu, dashboard film listesi sızıntısı | Planlandı |
| `task1.md` | **P1-A** | Dashboard içerik düzenleme, makale/röportaj yorum-beğeni-kaydetme, makale Markdown editörü | Sırada |
| `task2.md` | **P1-B** | Bildirim sistemi, küresel arama, festival/ödül filtreleri | Sırada |
| `task3.md` | **P2** | Backdrop/stills, röportaj videosu/Vimeo, eleştirmen-izleyici puan ayrımı, aktivite akışı, on yıl filtreleri | Sırada |
| `task4.md` | **P3** | Sanatçı/ekip/ödül verisi zenginleştirme, seed verileri, performans, final QA ve dokümantasyon | Sırada |

Her faz tamamlandığında ilgili dosyadaki görevler işaretlenecek ve `yapilmayanlar.md` durumu güncellenecek. `task1.md`–`task4.md` dosyaları hazırlanmıştır; uygulama P0'dan başlayarak bu sırayla ilerleyecektir.

---

## 4. Görev Listesi

### P0-00 — Baseline, dal ve doğrulama

**Öncelik:** P0  
**Bağımlılık:** Yok  
**Tahmini efor:** 15 dakika

**Adımlar:**

- [x] Depo durumunu kontrol et; mevcut değişiklikleri ve untracked dosyaları not et:
  - `git status --short`
- [x] P0 için çalışma dalı oluştur:
  - `git switch -c fix/p0-security-moderation`
  - Dal oluşturulamıyorsa mevcut dalda devam et ve bunu task notuna yaz.
- [x] Baseline testlerini çalıştır:
  - `php artisan test --testsuite=Feature`
- [x] Mevcut route listesini kaydet:
  - `php artisan route:list --except-vendor > /tmp/opencode/routes-before-p0.txt`
- [x] P0 kapsamındaki dosyaların mevcut satırlarını doğrula:
  - `routes/web.php`
  - `app/Http/Controllers/DashboardController.php`
  - `app/Http/Controllers/API/ReviewController.php`
  - `app/Http/Controllers/API/FilmController.php`
  - `app/Models/Review.php`
  - `app/Models/Film.php`

**Kabul kriteri:**

- Baseline testlerinin tamamı geçiyor.
- Çalışma dalı ve başlangıç route listesi kayıtlı.
- P0 dışındaki dosyalara dokunulmadı.

---

### P0-01 — Dashboard auth middleware ve rate limiting

**Öncelik:** P0  
**Bağımlılık:** P0-00  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `routes/web.php`
- `tests/Feature/P0SecurityModerationTest.php` (yeni)
- Gerekirse `app/Providers/AppServiceProvider.php`

**Mevcut sorun:**

- `/dashboard` ve tüm alt rotaları `auth` middleware grubunda değil.
- Dashboard yazma uçlarında `throttle` yok.
- Guest kullanıcı dashboard'a eriştiğinde controller içindeki manuel kontrole güveniliyor; bu durum yeni rotalarda unutulabilir.

**Uygulama adımları:**

- [x] `routes/web.php` içinde guest kullanıcıyı mevcut login modalına yönlendirecek named login rotası ekle:
  ```php
  Route::get('/login', fn () => redirect()->route('home', ['login' => 1]))
      ->name('login');
  ```
  Bu rota, `auth` middleware'inin `route('login')` yönlendirmesini karşılar; yeni bir login ekranı oluşturmaz.
- [x] Dashboard rotalarını `auth` middleware grubuna al; mevcut URL'leri korumak için `prefix` kullanma:
  ```php
  Route::middleware('auth')->group(function () {
      Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

      Route::middleware('throttle:30,1')->group(function () {
          Route::post('/dashboard/films', [DashboardController::class, 'storeFilm'])->name('dashboard.films.store');
          Route::post('/dashboard/interviews', [DashboardController::class, 'storeInterview'])->name('dashboard.interviews.store');
          Route::post('/dashboard/articles', [DashboardController::class, 'storeArticle'])->name('dashboard.articles.store');
          Route::post('/dashboard/collections', [DashboardController::class, 'storeCollection'])->name('dashboard.collections.store');
          Route::post('/dashboard/film-of-the-day', [DashboardController::class, 'setFilmOfTheDay'])->name('dashboard.film-of-the-day');
          Route::post('/dashboard/moderate', [DashboardController::class, 'moderate'])->name('dashboard.moderate');
          Route::put('/dashboard/users/{targetUser}/role', [DashboardController::class, 'updateUserRole'])->name('dashboard.users.role');
      });
  });
  ```
  Not: `prefix('dashboard')` kullanılırsa `Route::get('/dashboard', ...)` yolu `/dashboard/dashboard` olur. Bu nedenle ya prefix kullanılmamalı ya da grup içindeki yollar prefix'siz yazılmalıdır (`/`, `/films`, `/interviews` ...). Mevcut URL'leri korumak için prefix'siz grup tercih edilir.
- [x] Controller içindeki mevcut `abort_unless` kontrollerini kaldırma; savunma katmanı olarak bırak.
- [x] Rate limit değerini 30 istek/dakika olarak uygula. Gerekirse ileride kullanıcı bazlı named limiter'a geçmek için not düş.
- [x] `php artisan route:list --except-vendor` ile tüm dashboard rotalarının `auth` ve yazma rotalarının `throttle` middleware'ine sahip olduğunu doğrula.

**Kabul kriterleri:**

- Guest kullanıcı `/dashboard` veya herhangi bir `/dashboard/*` rotasına eriştiğinde 500 değil, login modalına yönlendirilir.
- Oturum açmış kullanıcı dashboard'a erişebilir.
- Yazma rotaları 30 istek/dakika sonrasında `429 Too Many Requests` döndürür.
- Mevcut API login → web session → dashboard akışı bozulmaz.
- `php artisan route:list` çıktısında dashboard rotaları `auth` grubunda görünür.

**Testler:**

- P0-T01: Guest `/dashboard` → login yönlendirmesi.
- P0-T02: Guest `/dashboard/films` POST → login yönlendirmesi (500 yok).
- P0-T03: Auth kullanıcı dashboard → 200.
- P0-T04: Auth kullanıcı 30+ istek → 429.
- P0-T05: API login sonrası dashboard → 200 (mevcut test korunur).

**Riskler / dikkat:**

- Laravel'in `auth` middleware'i `route('login')` bekler; login rotası eklenmezse 500 oluşur.
- Rate limit testlerinde cache/RateLimiter temizliği gerekebilir; testte `RateLimiter::clear()` veya uygun cache flush kullanılmalı.
- Dashboard GET rotasını da throttle'a almak normal kullanımı etkileyebilir; bu nedenle throttle yalnızca yazma rotalarına uygulanmalı.

---

### P0-02 — Review moderasyonunun public yüzeylerde uygulanması

**Öncelik:** P0  
**Bağımlılık:** P0-00  
**Tahmini efor:** 3–4 saat  
**Etkilenen dosyalar:**

- `app/Models/Review.php`
- `app/Models/Film.php`
- `routes/web.php`
- `app/Http/Controllers/API/ReviewController.php`
- `app/Http/Controllers/API/FilmController.php`
- `tests/Feature/P0SecurityModerationTest.php`

**Mevcut sorun:**

- Review'ların `status` alanı var ve dashboard'da moderasyon kuyruğu bulunuyor; ancak public tarafta status filtresi uygulanmıyor.
- `films/show` sayfası tüm review'ları yüklüyor.
- `ReviewController@index` tüm review'ları döndürüyor.
- `Film::weightedRating()` ve film listesi ortalamaları tüm review'ları hesaba katıyor.
- `users.show` public profil sayfası kullanıcının tüm review'larını gösteriyor.

**Uygulama adımları:**

- [x] `Review` modeline `approved` scope'u ekle:
  ```php
  public function scopeApproved(Builder $query): Builder
  {
      return $query->where('status', 'approved');
  }
  ```
- [x] Film detay rotasında (`routes/web.php`) review eager-load'unu approved ile sınırla:
  ```php
  'reviews' => fn ($query) => $query->approved()
      ->with(['user', 'likes', 'comments' => fn ($q) => $q->with(['user', 'replies.user'])])
      ->withCount('likes')
      ->latest(),
  ```
- [x] Ana sayfa Günün Filmi sorgusundaki `reviews` ilişkisini approved ile sınırla; `$fotdRating` yalnızca approved review'lardan hesaplansın.
- [x] `Film::weightedRating()` içinde vote ve ortalama sorgularını approved review'lara göre yap:
  ```php
  $votes = $this->reviews()->approved()->count();
  $rawAvg = (float) $this->reviews()->approved()->avg('rating');
  ```
  Eğer `reviews` ilişkisi daha önce yüklenmişse yalnızca approved olanları kullan; karışıklığı önlemek için her durumda sorgu kullanmak daha güvenli olabilir.
- [x] `FilmController@index` içindeki `withAvg` ve `withCount` çağrılarını approved review'larla sınırla:
  ```php
  ->withAvg(['reviews' => fn ($q) => $q->where('status', 'approved')], 'rating')
  ->withCount(['reviews' => fn ($q) => $q->where('status', 'approved')])
  ```
- [x] `ReviewController@index` sorgusuna `->where('status', 'approved')` ekle.
- [x] `ReviewController@show` içinde:
  - Review approved değilse,
  - Kullanıcı review sahibi değilse ve `canApproveContent()` yetkisi yoksa `404` döndür.
  - Yetkili sahibi/onaycı preview görebilsin.
- [x] `routes/web.php` içindeki `/users/{member}` public profil sorgusunda `$member->reviews()` yerine yalnızca approved review'ları kullan:
  ```php
  $reviews = $member->reviews()->approved()->with('film')->withCount('likes')->latest()->get();
  ```
- [x] `people.show` rotasındaki `with('reviews')` yüklemelerini gözden geçir; view'da review gösterimi yoksa dokunma, gösterim varsa approved filtrele.
- [x] Dashboard moderasyon sorgularını değiştirme; onlar tüm statüleri görmeye devam etmeli.
- [x] `profile/show` sahibin kendi review'larını görebildiği için orada filtre uygulama; public `users/show` ile karıştırma.

**Kabul kriterleri:**

- `pending` veya `rejected` bir review film detay sayfasında görünmez.
- `pending` veya `rejected` review `/api/reviews` listesinde görünmez.
- Film puanı, review sayısı ve histogram yalnızca approved review'ları içerir.
- Public kullanıcı profili yalnızca approved review'ları gösterir.
- Review sahibi veya `admin/webadmin` kendi pending review'ını API üzerinden görebilir (tercih edilen davranış).
- Mevcut 68 approved review ve puanlar değişmez.

**Testler:**

- P0-T06: Pending review film sayfasında görünmez.
- P0-T07: Rejected review film sayfasında görünmez.
- P0-T08: Pending review `/api/reviews` listesinde yok.
- P0-T09: Film ortalama puanı pending review'ı hesaba katmaz.
- P0-T10: Review sahibi kendi pending review'ını `/api/reviews/{id}` ile görebilir.
- P0-T11: Başka kullanıcı pending review'ı göremez (404).
- P0-T12: Public kullanıcı profili pending review göstermez.

**Riskler / dikkat:**

- `Review` ilişkisi dashboard ve diğer yerlerde tüm statüleri göstermeye devam etmeli; global `reviews()` ilişkisini değiştirme, sadece sorgu noktalarında filtrele.
- `withAvg` ve `withCount` closure sözdizimi Laravel sürümünde destekleniyor; testte doğrula.
- Review varsayılan status'u `approved` olduğu için mevcut veri etkilenmez; yeni testlerde status açıkça set edilmeli.

---

### P0-03 — Dashboard film seçim listelerindeki statü sızıntısını kapat

**Öncelik:** P0  
**Bağımlılık:** P0-00  
**Tahmini efor:** 1–2 saat  
**Etkilenen dosyalar:**

- `app/Http/Controllers/DashboardController.php`
- `tests/Feature/P0SecurityModerationTest.php`

**Mevcut sorun:**

- `DashboardController@index` içinde:
  ```php
  $films = Film::query()->orderBy('title')->get(['id', 'title', 'year', 'director', 'status']);
  ```
  sorgusu tüm statüleri çekiyor.
- Bu liste dashboard'daki röportaj, makale ve koleksiyon formlarında kullanılıyor.
- Onay yetkisi olmayan bir `yapimci` / `yonetmen`, başka kullanıcıların `pending` veya `rejected` film başlıklarını görebiliyor.

**Uygulama adımları:**

- [x] `DashboardController@index` içindeki `$films` sorgusunu role göre filtrele:
  - `admin` / `webadmin`: tüm filmleri görebilir.
  - Diğer roller: yalnızca `approved` filmler + kendi oluşturduğu (`created_by = $user->id`) filmler.
  Örnek:
  ```php
  $films = Film::query()
      ->when(! $user->canApproveContent(), function ($query) use ($user) {
          $query->where(function ($q) use ($user) {
              $q->where('status', 'approved')
                  ->orWhere('created_by', $user->id);
          });
      })
      ->orderBy('title')
      ->get(['id', 'title', 'year', 'director', 'status']);
  ```
- [x] Aynı `$films` listesinin dashboard Blade'inde röportaj/makale/koleksiyon seçimlerinde kullanıldığını doğrula; ekstra bir sorgu varsa onu da aynı filtreye bağla.
- [x] Form select'lerinde status bilgisini gösterip göstermemeyi kontrol et; onay yetkisi olmayan kullanıcıya yalnızca izinli filmler görünmeli.
- [x] `$pendingFilms` sorgusunu değiştirme; non-approver için kendi filmlerini göstermeye devam etmeli.
- [x] Dashboard'da başka kullanıcıların pending filmlerinin başlık/adet olarak sızmadığını test et.

**Kabul kriterleri:**

- `yapimci` / `yonetmen` / `izleyici` dashboard'unda başka kullanıcıların `pending` veya `rejected` filmleri seçim listelerinde görünmez.
- Kullanıcı kendi `pending` filmini görebilir (gerekliyse).
- `admin` / `webadmin` tüm filmleri görmeye devam eder.
- Mevcut dashboard formları çalışmaya devam eder.

**Testler:**

- P0-T13: `yapimci` başka kullanıcının pending filmini dashboard'da görmez.
- P0-T14: `yapimci` kendi pending filmini görür.
- P0-T15: `webadmin` tüm filmleri görür.
- P0-T16: `izleyici` yalnızca approved filmleri görür.

**Riskler / dikkat:**

- `created_by` alanı eski/seed filmlerde null olabilir; `orWhere('created_by', $user->id)` bu durumda etkisizdir.
- Onaycı olmayan kullanıcıların kendi pending filmlerini görmesi, içerik üretim akışını bozmamalı.

---

### P0-04 — Feature testleri ve regresyon doğrulaması

**Öncelik:** P0  
**Bağımlılık:** P0-01, P0-02, P0-03  
**Tahmini efor:** 2–3 saat  
**Etkilenen dosyalar:**

- `tests/Feature/P0SecurityModerationTest.php` (yeni)
- Mevcut `tests/Feature/CinemaPlatformTest.php` (gerekirse)

**Adımlar:**

- [x] Yeni test dosyası oluştur: `tests/Feature/P0SecurityModerationTest.php`.
- [x] Test factory'lerini ve yardımcı metotları hazırla:
  - `User::factory()` ile admin, webadmin, yapimci, izleyici.
  - `Film::create()` ile approved / pending / rejected film.
  - `Review::create()` ile approved / pending / rejected review.
- [x] Aşağıdaki test matrisini uygula:

| Test | Senaryo | Beklenen |
| :--- | :--- | :--- |
| P0-T01 | Guest `/dashboard` | Login yönlendirmesi, 500 yok |
| P0-T02 | Guest `POST /dashboard/films` | Login yönlendirmesi |
| P0-T03 | Auth kullanıcı `/dashboard` | 200 |
| P0-T04 | Yazma rotasında 31. istek | 429 |
| P0-T05 | API login → dashboard | 200 (mevcut test korunur) |
| P0-T06 | Pending review film sayfası | Görünmez |
| P0-T07 | Rejected review film sayfası | Görünmez |
| P0-T08 | Pending review `/api/reviews` | Listede yok |
| P0-T09 | Pending review film ortalaması | Ortalamaya dahil değil |
| P0-T10 | Sahibi pending review API show | 200 |
| P0-T11 | Başka kullanıcı pending review API show | 404 |
| P0-T12 | Public profil pending review | Görünmez |
| P0-T13 | Yapimci başka kullanıcının pending filmi | Dashboard'da yok |
| P0-T14 | Yapimci kendi pending filmi | Dashboard'da var |
| P0-T15 | Webadmin tüm filmler | Dashboard'da var |
| P0-T16 | Izleyici yalnızca approved | Pending film yok |

- [x] Rate limit testinde cache'i temizle:
  ```php
  RateLimiter::clear('dashboard');
  Cache::flush();
  ```
  Testin diğer testleri etkilememesini sağla.
- [x] Testleri çalıştır:
  ```bash
  php artisan test --filter=P0
  php artisan test --testsuite=Feature
  ```
- [x] Tüm testler geçmiyorsa hata nedenini düzelt; P0 kapsamı dışındaki testleri değiştirme.

**Kabul kriterleri:**

- P0 testlerinin tamamı geçer.
- Mevcut 17 feature testi bozulmaz.
- Testler, P0 kapanmadan önceki açıkları yeniden üretir ve düzeltmeyi doğrular.

---

### P0-05 — Dokümantasyon ve sonraki faza geçiş

**Öncelik:** P0  
**Bağımlılık:** P0-04  
**Tahmini efor:** 30 dakika  
**Etkilenen dosyalar:**

- `yapilmayanlar.md`
- `task0.md`
- Yeni `task1.md`

**Adımlar:**

- [x] `task0.md` içindeki P0 görevlerini durumlarına göre işaretle.
- [x] `yapilmayanlar.md` içindeki P0 maddelerini "kapandı" olarak güncelle:
  - `/dashboard/*` throttle + auth
  - Review moderasyonu
  - Dashboard film listesi sızıntısı
- [x] Test sonuçlarını ve varsa kalan riskleri task0.md sonuna ekle.
- [x] `task1.md` dosyasını oluştur:
  - P1-A: Dashboard içerik düzenleme
  - P1-A: Makale/röportaj yorum, beğeni, kaydetme
  - P1-A: Makale Markdown editörü
- [x] Bir sonraki faza geçmeden önce kısa bir "P0 kapanış notu" yaz.

**Kabul kriterleri:**

- P0 görevlerinin tümü tamamlandı olarak işaretli.
- `yapilmayanlar.md` güncel.
- `task1.md` hazır ve P1 kapsamı net.

---

## 5. Görev Takip Tablosu

| ID | Görev | Öncelik | Durum | Bağımlılık |
| :--- | :--- | :---: | :---: | :--- |
| P0-00 | Baseline, dal ve doğrulama | P0 | ✅ Tamamlandı | — |
| P0-01 | Dashboard auth + rate limiting | P0 | ✅ Tamamlandı | P0-00 |
| P0-02 | Review moderasyonu | P0 | ✅ Tamamlandı | P0-00 |
| P0-03 | Dashboard film listesi sızıntısı | P0 | ✅ Tamamlandı | P0-00 |
| P0-04 | Feature testleri ve regresyon | P0 | ✅ Tamamlandı | P0-01, P0-02, P0-03 |
| P0-05 | Dokümantasyon ve task1'e geçiş | P0 | ✅ Tamamlandı | P0-04 |

**Durum işaretleri:** ⬜ Bekliyor · 🟡 Devam ediyor · ✅ Tamamlandı · ⛔ Bloke

---

## 6. Doğrulama Komutları

```bash
# Sözdizimi ve rota kontrolü
php artisan route:list --except-vendor

# P0 testleri
php artisan test --filter=P0

# Tüm feature testleri
php artisan test --testsuite=Feature

# Tüm testler
php artisan test

# Üretim öncesi temizlik (deploy sırasında)
php artisan optimize:clear
```

---

## 7. Definition of Done (P0)

P0 aşağıdaki koşulların tamamı sağlandığında kapanır:

- [x] Tüm `/dashboard/*` rotaları `auth` middleware ile korunuyor.
- [x] Dashboard yazma rotaları `throttle:30,1` ile sınırlandırılmış.
- [x] Guest kullanıcı dashboard'a eriştiğinde login modalına yönlendiriliyor; 500 hatası yok.
- [x] Pending/rejected review'lar film sayfası, API listesi, public profil ve puan hesaplarında görünmüyor.
- [x] Dashboard film seçim listeleri başka kullanıcıların pending/rejected filmlerini sızdırmıyor.
- [x] P0 testleri ve mevcut feature testleri tamamen geçiyor.
- [x] `yapilmayanlar.md` ve `task0.md` güncellendi.
- [x] `task1.md` oluşturuldu.

---

## 8. Riskler ve Notlar

- **Auth middleware / login rotası:** Laravel `auth` middleware'i `route('login')` bekler. `/login` rotası eklenmezse guest dashboard erişimi 500 verir. Bu nedenle P0-01'deki login yönlendirme rotası zorunludur.
- **Rate limit:** 30 istek/dakika, dashboard yazma işlemleri için yeterli olmalı. Toplu içerik girişi yapan editörler için ileride named limiter ile kullanıcı bazlı esneklik düşünülebilir.
- **Review status:** Mevcut tüm review'lar `approved`; filtre eklenmesi mevcut puanları değiştirmez. Yeni testlerde `pending` / `rejected` status'ları açıkça set edilmeli.
- **Cache:** Rate limit testleri cache kullandığı için testler arasında kirlilik olmaması adına `Cache::flush()` / `RateLimiter::clear()` kullanılmalı.
- **Veri kaybı:** P0 kapsamında hiçbir migration veya veri silme işlemi yapılmayacak.
- **Kapsam kontrolü:** P0 sırasında P1/P2 özellikleri eklenmeyecek; yalnızca güvenlik ve moderasyon düzeltmeleri yapılacak.

---

## 9. P0 Kapanış Notu (11 Aralık 2026)

**Durum:** ✅ Tamamlandı

**Yapılan değişiklikler:**

- `routes/web.php`: `/login` named route eklendi; tüm dashboard rotaları `auth` grubuna, yazma rotaları `throttle:30,1` altına alındı. Ana sayfa FOTD review ilişkisi, film detay review yüklemesi ve public profil review sorgusu `approved` filtresine bağlandı.
- `bootstrap/app.php`: Guest yönlendirmesi `route('home', ['login' => 1])` olarak ayarlandı; mevcut API login → web session → dashboard akışı korundu.
- `app/Models/Review.php`: `approved` scope eklendi.
- `app/Models/Film.php`: `weightedRating()` yalnızca approved review'ları hesaplıyor.
- `app/Http/Controllers/API/FilmController.php`: `withAvg` / `withCount` approved review filtreli.
- `app/Http/Controllers/API/ReviewController.php`: Public liste approved; show'da sahibi/onaycı preview kontrolü; `user_id` artık istemciden alınmıyor, oturum sahibinden yazılıyor.
- `app/Http/Controllers/DashboardController.php`: Film seçim listesi onaycı olmayanlar için `approved` + kendi filmleriyle sınırlandı.
- `tests/Feature/P0SecurityModerationTest.php`: 16 test / 65 assertion eklendi.

**Doğrulama:**

- `php artisan test --filter=P0` → 16 test / 65 assertion geçti.
- `php artisan test --testsuite=Feature` → 33 test / 245 assertion geçti.
- `php artisan route:list --path=dashboard -v` → `Authenticate` + `ThrottleRequests:30,1` doğrulandı.
- DB yedeği: `/tmp/opencode/p0-before-task1.sql` (557 KB).

**Sonraki faz:** `task1.md` — P1-A: editoryal düzenleme, etkileşim ve Markdown.
