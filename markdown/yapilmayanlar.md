# Cinema Culture — `development-notice1.md` Karşılaştırma Raporu: Yapılmayanlar

**Tarih:** 11 Aralık 2026  
**İncelenen notice:** `/var/www/sine/markdown/development-notice1.md` (Development Notice II — Faz 2 Mimari ve Ürün Denetim Raporu)  
**İncelenen site:** `/var/www/sine` Laravel uygulaması, MySQL `cine_db`, yerel çalışan kopya (`http://127.0.0.1:8123`)  
**Yöntem:** Notice maddelerinin `routes`, controller, model, migration, Blade, JavaScript ve MySQL verileriyle karşılaştırılması; canlı sayfa çıktılarının ve feature testlerinin kontrol edilmesi.

---

## 1. Kısa Sonuç

Notice'teki 10 kritik başlığın **tamamı P0→P3 fazlarıyla kapatıldı** (3.1 ve 3.6 ✅ Tamam, 3.7 ✅ Tamam; diğerleri ✅ Büyük ölçüde tamam). Son durum: editoryal düzenleme/etkileşim (P1-A), bildirimler/küresel arama/ödül keşfi (P1-B), medya/puanlama/aktivite akışı/on yıl gezgini (P2), veri zenginleştirme/performans/final QA (P3). Kalan bilinçli sınırlar Bölüm 8'de listelidir.

Kodda yapılan güçlü işler:

- API yazma rotalarının `auth:sanctum` + rol kontrolüne alınması
- `pending` / `rejected` film, makale ve röportajların detay sayfalarında yetkisiz kullanıcılara kapatılması
- Günün Filmi vitrini, küratör sunumu ve dashboard'dan seçim
- Koleksiyon oluşturma ekranı
- Herkese açık `/users/{member}` profili, Favori 4 Film Vitrini ve takip butonu
- Röportajlarda otomatik Soru-Cevap blokları
- Fragman lightbox'ı, `runtime` gösterimi ve Bayesian ağırlıklı puan
- Ana sayfada sıralama, on yıl filtresi ve sayfalama

---

## 2. Madde Bazında Durum Tablosu

| Notice maddesi | Konu | Durum | Eksik kalan özeti |
| :--- | :--- | :---: | :--- |
| **3.1** | API güvenliği ve moderasyon | ✅ Tamam | API yazma uçları korunuyor; `/dashboard/*` yazma uçları `auth + throttle:30,1` altına alındı. Review moderasyonu film sayfası, `/api/reviews` ve public profillerde uygulanıyor. Dashboard film seçim listeleri role göre filtreleniyor. |
| **3.2** | Teknik ekip, karakter adları, sanatçı biyografileri | ✅ Büyük ölçüde tamam (P3) | 34/34 writer+DoP, 33/34 composer (Ahlat Ağacı'nın bestecisi yok), acting karakter adları 170/173, kişi bio 64 / fotoğraf 53 / doğum+ülke 64. Dashboard kişi editörü var. Canlı zenginleştirme TMDB+fallback ile yapıldı. |
| **3.3** | Festival ve ödül arşivi | ✅ Büyük ölçüde tamam (P1-B + P3) | 51 kayıt, 6 festival (Cannes/Oscar/Berlinale/BAFTA/TIFF/Antalya), 29 film; filtreler, rozetler, `/festivals` arşivi ve dashboard ödül CRUD mevcut. |
| **3.4** | Açık profiller, Favori 4 Film, takip | ✅ Büyük ölçüde tamam (P2+P3) | Profil/favori/takip + `/feed` aktivite akışı (P2) ve demo sosyal veri (P3, local). |
| **3.5** | Editoryal zengin içerik, düzenleme, etkileşim | ✅ Büyük ölçüde tamam (P1-A) | Dashboard düzenleme (film/makale/röportaj), güvenli Markdown + `[[film:slug]]` kartı, kapak görseli, makale/röportaj yorum-beğeni-kaydetme ve `/profile/bookmarks` eklendi. Röportaj video oynatıcısı P2 (task3) kapsamında. |
| **3.6** | Günün Filmi ve koleksiyon oluşturucu | ✅ Tamam | Vitrin, küratör sunumu ve dashboard koleksiyon formu mevcut. |
| **3.7** | Bayesian puanlama ve eleştirmen/izleyici ayrımı | ✅ Tamam (P2) | Küratör/Sinefil ve Genel İzleyici puanları ayrı; `weighted_rating` önbelleği + observer; `rating_desc` ağırlıklı skoru kullanır; yarım yıldız histogramı var. |
| **3.8** | Fragman/lightbox, runtime, backdrop/stills | ✅ Büyük ölçüde tamam (P2) | Backdrop (34/34) + stills galerisi (197) + lightbox; YouTube+Vimeo embed; röportaj video oynatıcısı. Canlı görseller TMDB anahtarı geçersiz olduğu için fallback veriden geldi. |
| **3.9** | Sıralama, on yıl gezgini, sayfalama, arama | ✅ Büyük ölçüde tamam (P1-B) | Küresel arama (film/kişi/makale/röportaj/koleksiyon) web + API ve üst çubuk UI ile çalışıyor. Sıralama/on yıl/sayfalama korunuyor. |
| **3.10** | Oturum senkronizasyonu ve bildirimler | ✅ Büyük ölçüde tamam (P1-B) | Moderasyon bildirimleri (onay/red + not), zil ve bildirim merkezi çalışıyor; moderasyon geçmişi dashboard'da görünüyor. |

---

## 3. Tam Olarak Yapılmayanlar

### E1. Dashboard üzerinden içerik düzenleme (film / makale / röportaj)

**Durum:** ✅ Kapatıldı (P1-A, 11 Aralık 2026)

- `routes/web.php` içinde yalnızca `POST /dashboard/films`, `POST /dashboard/articles`, `POST /dashboard/interviews` ve `POST /dashboard/moderate` rotaları var.
- `php artisan route:list` çıktısında `PUT/PATCH /dashboard/films/{film}`, `/dashboard/articles/{article}` veya `/dashboard/interviews/{interview}` rotası bulunmuyor.
- `DashboardController` içinde `storeFilm`, `storeInterview`, `storeArticle` ve `moderate` var; `updateFilm`, `updateArticle`, `updateInterview` yok.
- Film için yalnızca API tarafında `PUT /api/films/{film}` mevcut; bu dashboard arayüzünden kullanılamıyor. Makale ve röportaj için hiçbir update ucu yok.
- `dashboard/index.blade.php` içinde yalnızca "ekle" formları ve "onayla/reddet" butonları var; düzenleme formu veya "Düzenle" bağlantısı yok.

**Etki:** Yazım hatası, eksik metadata veya reddedilen içerik düzeltilemiyor; notice 3.5'in "Dashboard'a içerik düzenleme yeteneği eklenmelidir" maddesi karşılanmamış.

**Kapanış kanıtı (P1-A):** `FilmPolicy`/`ArticlePolicy`/`InterviewPolicy` + `dashboard.{films,articles,interviews}.{edit,update}` rotaları; slug sabit, sahip düzenlemesi `pending`'e düşürür, ekip pivotları senkronize edilir; dashboard bekleyen listelerinde "Düzenle" bağlantıları. Testler: P1A-T01…T09, T12, T13…T15.

**Öncelik:** P1

---

### E2. Makale ve röportajlara yorum, beğeni ve kaydetme

**Durum:** ✅ Kapatıldı (P1-A, 11 Aralık 2026)

- `comments` tablosu ve `Comment` modeli yalnızca `review_id` üzerinden çalışıyor (`app/Models/Comment.php`); `article_id` veya `interview_id` alanı yok.
- `articles/show.blade.php` ve `interviews/show.blade.php` içinde yorum formu, yorum listesi, beğeni butonu veya "kaydet" butonu bulunmuyor.
- `article_likes`, `article_saves`, `interview_likes` gibi tablolar/migration'lar yok.
- Beğeni altyapısı yalnızca film eleştirileri için var (`review_likes`).

**Etki:** Okuyucular sinema yazılarına ve röportajlara etkileşim veremiyor; notice 3.5'in "okuyucular ... yorum yapamamakta ve yazıları kaydedememektedir" tespiti hâlâ geçerli.

**Kapanış kanıtı (P1-A):** `comments.article_id/interview_id` migration'ı (review yorumları geriye uyumlu), tek-hedef + oturumdan `user_id` zorlaması; `article/interview_likes` ve `article/interview_bookmarks` tabloları (unique) ile web+API toggle uçları; makale/röportaj detaylarında beğeni/kaydetme/yorum UI; `/profile/bookmarks` yalnızca sahibine. Testler: P1A-T16…T27, T36…T40.

**Öncelik:** P1

---

### E3. Makalelerde zengin metin / Markdown / alıntı / film kartı

**Durum:** ✅ Kapatıldı (P1-A, 11 Aralık 2026; röportaj Q&A zaten vardı)

- `resources/views/articles/show.blade.php` içeriği yalnızca boş satırlara bölüp düz paragraf olarak basıyor:

  ```blade
  $paragraphs = preg_split('/\R{2,}/', trim((string) $article->content)) ?: [];
  ...
  <p>{{ trim($para) }}</p>
  ```

- Markdown, HTML render, ara başlık (`<h2>`), blockquote / pull-quote, dipnot, sahne fotoğrafı, makale içi film kartı (embed) veya video essay desteği yok.
- Röportajlarda `formattedBlocks()` ile Soru/Cevap blokları başarıyla uygulanmış; ancak bu yalnızca röportajlarla sınırlı.
- `articles.cover_image` alanı 4 makalede dolu olmasına rağmen `articles/show.blade.php` ve `articles/index.blade.php` içinde hiç gösterilmiyor; dashboard makale formunda da kapak görseli alanı yok.

**Etki:** Notice 3.5'in editoryal zengin içerik beklentisi karşılanmıyor; makaleler düz metin görünümünde kalıyor.

**Kapanış kanıtı (P1-A):** `App\Support\MarkdownRenderer` (CommonMark GFM, `html_input=escape`, `allow_unsafe_links=false`) başlık/alıntı/liste/tablo render eder; `[[film:slug]]` film kartına dönüşür (yalnızca approved film); `.article-prose` tipografisi; `cover_image` makale detay+liste+formda. Testler: P1A-T28…T35.

**Öncelik:** P1

---

### E4. Bildirim sistemi (onay / red bildirimi)

**Durum:** ✅ Kapatıldı (P1-B, 11 Aralık 2026)

- Veritabanında `notifications` tablosu yok (`SHOW TABLES` çıktısında yalnızca standart Laravel tabloları ve proje tabloları var).
- `User` modelinde yalnızca `Notifiable` trait'i var; hiçbir `Notification` sınıfı veya `notify()` çağrısı bulunmuyor.
- `DashboardController@moderate` içerik durumunu güncelliyor, ancak içeriği gönderen kullanıcıya bildirim göndermiyor.
- Dashboard'da onay/red durum geçmişi veya durum rozeti gösterilmiyor; kullanıcı yalnızca kendi kayıtlarını listede görüyor.

**Etki:** Notice 3.10'un "onaylandığında veya reddedildiğinde kullanıcıya bildirim gösterilmemektedir" tespiti aynen geçerli.

**Kapanış kanıtı (P1-B):** `notifications` tablosu + `ContentModeratedNotification`; `moderation_logs` geçmişi (redde zorunlu not); üst çubuk zili + `/notifications` merkezi; dashboard'da durum/not/geçmiş ve "Benim İçeriklerim". Testler: P1B-T01…T12.

**Öncelik:** P1

---

### E5. Takip edilen kullanıcıların aktivite akışı

**Durum:** ✅ Kapatıldı (P2, 11 Aralık 2026; canlıda takip verisi hâlâ 0 — demo veri task4)

- `user_follows` tablosu, `followers()` / `following()` ilişkileri ve `POST /users/{member}/follow` rotası mevcut.
- Ancak takip edilen kişilerin eleştirilerini, makalelerini, röportajlarını veya koleksiyonlarını gösteren bir "akış" (feed) sorgusu, controller'ı veya Blade sayfası yok.
- Veritabanında `user_follows` kaydı da **0**; sosyal graf canlı veride hiç oluşmamış.

**Etki:** Notice'in karşılaştırma tablosundaki "Arkadaş Aktivite Akışı" beklentisi karşılanmıyor; takip etmek tek başına görünür bir sosyal fayda üretmiyor.

**Kapanış kanıtı (P2):** `/feed` sekmeli akış (eleştiri/yazı/röportaj/seçki), yalnızca takip edilenlerin approved içerikleri, boş durumda önerilen üyeler. Testler: P2-T41…T46.

**Öncelik:** P2

---

### E6. Backdrop (yatay sahne görseli) ve Stills galerisi

**Durum:** ✅ Kapatıldı (P2, 11 Aralık 2026)

- `films.backdrop_url` sütunu migration ile eklenmiş ve `Film::$fillable` içinde var; ancak:
  - Veritabanında **34 filmin 0'ında** `backdrop_url` dolu.
  - `resources/views/films/show.blade.php` içinde `backdrop_url` hiç kullanılmıyor.
  - Ayrı bir `film_stills` / galeri tablosu veya bileşeni yok.
- `runtime` alanı 34/34 dolu ve film sayfasında gösteriliyor; bu kısım tamam.

**Etki:** Notice 3.8'in "film kareleri galerisi (Stills/Backdrop) yok" tespiti devam ediyor.

**Kapanış kanıtı (P2):** `film_stills` (197 kare, 34 film), `cinema:backfill-media` (TMDB + `film-media.json` fallback, idempotent), backdrop hero + galeri/lightbox, dashboard yönetimi. Canlıda 34/34 backdrop dolu. Testler: P2-T01…T17.

**Öncelik:** P1/P2

---

### E7. Röportaj videosu ve video essay

**Durum:** ✅ Kapatıldı (P2, 11 Aralık 2026)

- `interviews.video_url` alanı `DashboardController@storeInterview` doğrulamasında var ve kaydediliyor; ancak:
  - Dashboard röportaj formunda `video_url` giriş alanı yok.
  - `interviews/show.blade.php` içinde video veya iframe gösterimi yok.
  - Veritabanında 5 röportajın **0'ında** `video_url` dolu.
- Video essay / sayfa içi video oynatıcı konsepti yok.
- Fragman lightbox'ı yalnızca YouTube URL'lerini destekliyor; `Film::embedTrailerUrl()` regex'i Vimeo'yu kapsamıyor. Diğer URL'lerde yeni sekme davranışı devam ediyor.

**Etki:** Notice 3.8'in "fragmanlar ve röportaj videoları sayfa içi sinema modunda oynatılmalıdır" hedefi yalnızca YouTube fragmanları için kısmen karşılanmış durumda.

**Kapanış kanıtı (P2):** `VideoEmbed` servisi (YouTube+Vimeo, nocookie/dnt), röportaj sayfasında sayfa içi oynatıcı + global sinema lightbox, dashboard video_url alanı (P1-A). Testler: P2-T18…T26.

**Öncelik:** P2

---

### E8. Küresel arama (film + kişi + makale + röportaj)

**Durum:** ✅ Kapatıldı (P1-B, 11 Aralık 2026)

- Üst arama çubuğu `resources/views/home.blade.php` içinde ve yalnızca ana sayfada var.
- `resources/js/app.js` içindeki arama, `fetchFilms()` üzerinden yalnızca `/api/films?search=...` çağırıyor.
- `FilmController@index` araması şu alanlarla sınırlı: `title`, `original_title`, `translations`, `director`, `cast`, `genre`, `country`, `year`.
- Kişi biyografileri (`people.bio`), makale başlık/içerikleri ve röportaj başlık/içerikleri için arama ucu veya sonuç sayfası yok.
- Diğer sayfalarda (film detayı, makale, röportaj, profil) global arama kutusu bulunmuyor.

**Etki:** Notice 3.9'un "Üst arama çubuğu yalnızca filmleri aramakta; yönetmen biyografilerini, röportajları ve sinema yazılarını arama sonuçlarına dahil etmemektedir" tespiti aynen geçerli.

**Kapanış kanıtı (P1-B):** `GlobalSearchService` + `/search` (sekmeli) ve `/api/search`; yalnızca approved içerik, LIKE escape, başlık öncelikli sıralama; layout üst çubuğunda canlı önerili arama; ana sayfa kutusu Enter ile sonuç sayfasına. Testler: P1B-T13…T25.

**Öncelik:** P1

---

### E9. Festival / ödül filtreleri ve kart rozetleri

**Durum:** ✅ Kapatıldı (P1-B, 11 Aralık 2026)

- Film detay sayfasında `film_awards` rozetleri ve ödül listesi gösteriliyor (`films/show.blade.php`); Günün Filmi vitrininde de en fazla 2 ödül gösteriliyor.
- Ana sayfada "Ödüllü & Festival Filmleri", "Cannes Seçkisi", "Oscar Kazananlar" gibi bir filtre veya bölüm yok.
- `/api/films` ucu `award`, `festival` veya `awarded` parametresi kabul etmiyor; film kartlarında ödül rozeti üretilmiyor.
- Ayrı bir festival arşiv sayfası / festival listesi yok.
- Dashboard'da ödül ekleme/düzenleme arayüzü yok; `film_awards` yalnızca seed/manual veriyle doluyor.

**Etki:** Notice 3.3'ün "ana sayfa filtrelerinde Ödüllü & Festival Filmleri rozetleri gösterilmelidir" ve festival arşivi beklentisi karşılanmıyor.

**Kapanış kanıtı (P1-B):** API `awarded/festival/award_result/awards_desc` + kart rozetleri; ana sayfa filtresi ve ödüllü bölümü; `/festivals` arşivi (yıl/result gruplu); dashboard ödül CRUD + unique index. Testler: P1B-T26…T40.

**Öncelik:** P1

---

### E10. Eleştirmen vs. izleyici puan ayrımı

**Durum:** ✅ Kapatıldı (P2, 11 Aralık 2026)

- `Film::weightedRating()` ile Bayesian ağırlıklı skor hesaplanıyor ve film sayfasında "⚖️ Ağırlıklı Skor" olarak gösteriliyor.
- Ancak puanlar kullanıcı rolüne göre ayrıştırılmıyor: "Küratör / Sinefil Ortalaması" ile "Genel İzleyici Ortalaması" ayrı hesaplanmıyor.
- `rating_desc` sıralaması `reviews_avg_rating` (ham aritmetik ortalama) kullanıyor; ağırlıklı skor sıralamaya dahil edilmiyor.
- Yarım yıldız / 0.5 hassasiyetli histogram yok; histogram 1–10 tam sayı puanlarla çalışıyor.

**Etki:** Notice 3.7'nin "eleştirmen vs izleyici ayrımı" beklentisi karşılanmıyor; yalnızca genel ağırlıklı skor eklenmiş.

**Kapanış kanıtı (P2):** `User::isCritic()` + ayrı puan kartları; observer ile canlı `weighted_rating`; `rating_desc` ağırlıklı sıralama; yarım yıldız histogramı. Testler: P2-T27…T40.

**Öncelik:** P2

---

### E11. Dashboard rotalarında rate limiting

**Durum:** ✅ Tamam (P0)

- `routes/api.php` içinde `/api/login` ve `/api/register` için `throttle:30,1` var.
- `routes/web.php` içindeki tüm `/dashboard/*` rotaları `auth` middleware grubuna alındı; guest kullanıcı `/?login=1` adresine yönlendiriliyor.
- Dashboard yazma uçları `throttle:30,1` altında:
  - `/dashboard/films`
  - `/dashboard/interviews`
  - `/dashboard/articles`
  - `/dashboard/collections`
  - `/dashboard/film-of-the-day`
  - `/dashboard/moderate`
  - `/dashboard/users/{targetUser}/role`
- `php artisan route:list --path=dashboard -v` çıktısında `Authenticate` ve `ThrottleRequests:30,1` doğrulandı.
- P0 testleri: `P0SecurityModerationTest` (16 test / 65 assertion) geçiyor.

**Etki:** Notice 3.1'in dashboard güvenlik ve rate-limit açığı kapatıldı.

**Öncelik:** ✅ Kapandı

---

## 4. Kısmen Yapılanlar ve Veri Eksikleri

### 4.1 Notice 3.1 — API güvenliği: yapılanlar ve kalanlar

**Yapılan:**

- `POST/PUT/DELETE /api/films` rotaları `auth:sanctum` grubuna alınmış (`routes/api.php`).
- `FilmController@store` `canSubmitFilms()`, `update` yazar/onaycı, `destroy` `canApproveContent()` kontrolü yapıyor.
- Film, makale ve röportaj detay rotalarında `pending` / `rejected` içerik yalnızca içerik sahibine veya `admin/webadmin` rolüne gösteriliyor.
- `/api/login` ve `/api/register` throttle altında.
- `/dashboard/*` rotaları `auth` middleware grubunda; yazma uçları `throttle:30,1` ile sınırlandırıldı.
- Review moderasyonu public yüzeylerde uygulanıyor: film sayfası, `/api/reviews`, film ortalamaları ve public kullanıcı profilleri yalnızca `approved` review kullanıyor. Review sahibi/onaycı pending review'ı API'den önizleyebiliyor.
- Dashboard film seçim listesi onaycı olmayan kullanıcılar için `approved` + kendi filmleriyle sınırlandırıldı.

**P0 kapanışı (11 Aralık 2026):** `/dashboard/*` throttle ve auth, review moderasyonu ve dashboard film listesi sızıntısı kapatıldı. Kalanlar:

- `FilmPolicy` P1-A ile oluşturuldu (`ArticlePolicy`/`InterviewPolicy` ile birlikte); dashboard düzenleme uçları policy üzerinden yetkilendiriliyor.

**Öncelik:** P1 (kalan: FilmPolicy)

---

### 4.2 Notice 3.2 — Yaratıcı ekip ve sanatçı verileri

**Yapılan:**

- `films` tablosuna `writer`, `cinematographer`, `composer` alanları eklendi.
- `Film::syncPeopleFromStrings()` artık `directing`, `writing`, `cinematography` ve `music` departmanlarını senkronize ediyor.
- Oyuncu kadrosunda `Oyuncu Adı (Karakter Adı)` ayrıştırması ve `film_person.character_name` desteği var.
- Film sayfasında "Senarist", "Görüntü Yönetmeni", "Özgün Müzik" ve "rol: ..." gösterimleri var.
- `people/show.blade.php` biyografi, ülke, doğum yılı, ödüller ve departman bazlı filmografiyi gösteriyor.

**Eksik veri (11 Aralık 2026, `cine_db`):**

| Metrik | Değer |
| :--- | ---: |
| Toplam film | 34 |
| `writer` dolu film | 12 |
| `cinematographer` dolu film | 12 |
| `composer` dolu film | 12 |
| `directing` pivot kaydı | 34 |
| `writing` pivot kaydı | 20 |
| `cinematography` pivot kaydı | 12 |
| `music` pivot kaydı | 14 |
| `acting` pivot kaydı | 173 |
| `character_name` dolu acting kaydı | 51 |
| Toplam kişi | 201 |
| `bio` dolu kişi | 9 |
| `photo_url` dolu kişi | 0 |
| `birth_date` dolu kişi | 9 |
| `country` dolu kişi | 9 |

**Sonuç:** "Tam yaratıcı ekip grafiği" ve "sanatçı portresi/biyografisi" hedefi kod olarak destekleniyor, ancak veri olarak büyük ölçüde boş. Kişi biyografisi/fotoğrafı için dashboard'da bir düzenleme arayüzü de yok.

**Öncelik:** P2

---

### 4.3 Notice 3.3 — Ödül arşivi verisi

**Yapılan:** `film_awards` tablosu, `FilmAward` modeli, film detayında ödül listesi ve kişi sayfasında ödül rozetleri var.

**Eksik veri:**

| Metrik | Değer |
| :--- | ---: |
| Toplam ödül kaydı | 13 |
| Cannes Film Festivali | 8 |
| Akademi Ödülleri (Oscar) | 5 |
| Ödülü olan film | 10 |
| `winner` kaydı | 13 |
| `nominee` / `official_selection` | 0 |
| Venedik / Berlinale / Altın Portakal | 0 |

Ayrıca ödül ekleme/düzenleme için dashboard arayüzü yok; veri yalnızca seed veya manuel DB müdahalesiyle girilebiliyor.

**Öncelik:** P2

---

### 4.4 Notice 3.4 — Açık profiller: kalan bağlantı ve akış eksikleri

**Yapılan:**

- `/users/{member}` herkese açık profil sayfası var.
- Rol rozeti, biyografi, Favori 4 Film Vitrini, makaleler, röportajlar, koleksiyonlar ve eleştiriler gösteriliyor.
- `POST /users/{member}/follow` ile takip etme/bırakma çalışıyor.
- Profil sahibi `/profile` üzerinden biyografisini ve favori 4 filmini güncelleyebiliyor.
- Feature testleri bu akışı doğruluyor.

**Kalanlar:**

- Film detay sayfasındaki eleştiri yazarı adları `users.show` bağlantısı içermiyor; `films/show.blade.php` içinde yalnızca düz metin olarak basılıyor. Bu nedenle bir eleştirmenin profiline film eleştirisi kartından gidilemiyor.
- Takip edilen kullanıcıların aktivite akışı yok (E5).
- Canlı veride `user_follows` 0 kayıt; takip özelliği test edilmiş olsa da sitede sosyal graf görünmüyor.

**Öncelik:** P2

---

### 4.5 Notice 3.9 — Keşif motoru: kalanlar

**Yapılan:**

- Ana sayfada `latest`, `rating_desc`, `year_desc`, `year_asc`, `reviews_desc`, `title_asc` sıralamaları var.
- On yıl filtresi butonları var (`2020`, `2010`, `2000`, `1990`, `1980`, `1970`, `1960`, `1950`) — P2 ile 1960/1980 ayrıldı, 1950 özel kuralı kaldırıldı.
- Sayfalama (önceki/sonraki ve sayfa numaraları) çalışıyor.
- API `decade`, `sort`, `page`, `per_page` parametrelerini işliyor.

**Kalanlar:**

- Arama yalnızca filmleri kapsıyor; kişi, makale, röportaj araması yok (E8).
- ~~On yıl gezgininde 1960'lar ayrı bir seçenek değil~~ **(P2 ile giderildi)** API decade genelleştirildi (1900–2020, 10'un katı); butonlar 1960 ve 1980'i de içeriyor. Testler: P2-T47…T51.
- Arama çubuğu yalnızca ana sayfada; diğer sayfalarda global arama yok.

**Öncelik:** P2

---

### 4.6 Notice 3.10 — Oturum senkronizasyonu: kalanlar

**Yapılan:**

- `/api/user` çağrısı, Sanctum token'ı ile gelen kullanıcıyı `Auth::guard('web')->login()` ile web oturumuna bağlıyor.
- `resources/js/app.js`, localStorage'daki token'ı `/api/user` ile doğruluyor; geçerliyse web oturumu açılıyor.
- `/dashboard` ve `/profile`, oturum yoksa `/?login=1` adresine yönlendiriyor; ana sayfadaki JS tekrar oturum açıp dashboard'a dönebiliyor.

**Kalanlar:**

- `/dashboard` ve `/profile` rotaları `auth` middleware grubunda değil; sunucu tarafında token → session köprüsü yok, bu iş JavaScript'e bırakılmış.
- Doğrudan `/profile` açıldığında token ile oturum açılsa bile JS kullanıcıyı `/dashboard`'a gönderiyor; hedef sayfaya (profile) geri dönüş yok.
- Bildirim sistemi tamamen yok (E4).

**Öncelik:** P2

---

## 5. Notice Karşılaştırma Tablosundan Kalan Ek Beklentiler

Bunlar 10 kritik maddenin dışında, notice'in MUBI/Letterboxd/Criterion karşılaştırma tablosunda geçen ancak sitede karşılığı bulunmayan başlıklardır:

| Beklenti | Durum | Not |
| :--- | :---: | :--- |
| Arkadaş aktivite akışı | ✅ | `/feed` (P2) sekmeli akış; demo takipler local seed ile (P3). |
| Yıllık izleme istatistikleri | ❌ | Profilde yalnızca toplam izlenen/watchlist/eleştiri sayıları var; yıllık kırılım yok. |
| Makale içi film kartı gömme | ✅ | `[[film:slug]]` Markdown kartı (P1-A). |
| Video essay oynatıcı | ✅ | YouTube+Vimeo embed, röportaj video oynatıcı ve sinema lightbox (P2). |
| Film kareleri galerisi (stills) | ✅ | Backdrop hero + 197 still + galeri/lightbox (P2+P3 backfill). |
| Festival listeleri / ödül filtreleri | ✅ | Filtreler, rozetler, `/festivals` arşivi, 51 kayıt/6 festival (P1-B+P3). |
| Eleştirmen konsensüsü vs. izleyici puanı | ✅ | Küratör/Sinefil vs Genel İzleyici ayrı kartlar (P2). |
| Yarım yıldız histogramı | ✅ | 0,5–5,0 yıldız histogramı (P2). |

---

## 6. Öncelik Sırası (Yapılacaklar)

### P0 — Hemen

**Durum:** ✅ Tamamlandı (11 Aralık 2026)

1. ✅ `/dashboard/*` rotalarına `throttle` eklendi; dashboard yazma uçları `auth` middleware grubuna alındı.
2. ✅ Review moderasyonu ön yüzde uygulandı: film sayfası ve `/api/reviews` yalnızca `approved` review'ları döndürüyor.
3. ✅ Dashboard film seçim listeleri `pending` / `rejected` içerikleri yetkisiz kullanıcılara göstermeyecek şekilde filtrelendi.

Kanıt: `tests/Feature/P0SecurityModerationTest.php` — 16 test / 65 assertion; tam paket 33 test / 245 assertion yeşil.

### P1 — Notice'in ana eksikleri

**Durum:** ✅ Tamamlandı (P1-A + P1-B, 11 Aralık 2026)

1. ✅ Dashboard'a film / makale / röportaj düzenleme ekranları ve `PUT/PATCH` rotaları eklendi.
2. ✅ Makale ve röportajlara yorum, beğeni ve kaydetme özellikleri eklendi.
3. ✅ Makale içeriğine güvenli Markdown biçimlendirici eklendi: ara başlık, blockquote, film kartı.
4. ✅ Bildirim sistemi kuruldu: onay/red bildirimi ve dashboard moderasyon geçmişi.
5. ✅ Küresel arama: film + kişi + makale + röportaj tek arama deneyiminde.
6. ✅ Ana sayfa festival/ödül filtreleri ve film kartı ödül rozetleri eklendi.

### P2 — Zenginleştirme

**Durum:** ✅ Tamamlandı (P2 + P3, 11 Aralık 2026)

1. ✅ `backdrop_url` dolduruldu (34/34); film detayında sahne görseli + stills galerisi var.
2. ✅ Röportaj video oynatıcısı ve Vimeo embed desteği eklendi.
3. ✅ Eleştirmen/izleyici puan ayrımı ve ağırlıklı sıralama eklendi.
4. ✅ Takip akışı `/feed` oluşturuldu.
5. ✅ Sanatçı biyografisi/fotoğrafı, ekip grafiği ve festival/ödül verileri zenginleştirildi; dashboard kişi editörü eklendi.
6. ✅ 1960'lar ve 1980'ler için ayrı on yıl filtreleri eklendi.
7. ✅ Makale kapak görseli formda ve ön yüzde kullanılıyor.

---

## 7. Doğrulama Notları

- `php artisan test` → **186 test, 818 assertion, tümü geçti.** (P3 final durumu)
- `php artisan cinema:audit-data` canlı çıktısı: writer 34/34, DoP 34/34, composer 33/34, backdrop 34/34, acting karakter 170/173, kişi bio 64/foto 53, ödül 51 kayıt/6 festival/29 film, takip 15, koleksiyon 6, favori 39.
- Canlı kontrol:
  - `GET /` → 200; Günün Filmi vitrini görünüyor.
  - `GET /films/winter-sleep` → 200; "Ağırlıklı Skor", "Fragmanı Sinema Modunda İzle", "Festival Seçkileri", runtime ve karakter rolleri render ediliyor.
  - `GET /people/nuri-bilge-ceylan` → 200; filmografi ve departmanlar render ediliyor.
  - `GET /users/3` → 200; Favori 4 Film Vitrini ve profil sekmeleri görünüyor.
- Testler yapılan özellikleri doğruluyor; dashboard düzenleme, makale/röportaj yorumları, bildirimler, küresel arama, ödül filtreleri, backdrop/stills ve eleştirmen/izleyici ayrımı için P0–P3 test paketleri mevcut.

---

## 8. Sonuç

Notice'in Faz E–H hedefleri P0→P3 fazlarıyla kapatıldı: güvenlik/moderasyon (P0), editoryal düzenleme ve etkileşim (P1-A), bildirim/arama/ödül (P1-B), medya/puanlama/sosyal akış (P2) ve veri zenginleştirme/performans/final QA (P3). Kalan bilinen sınırlar: TMDB anahtarı geçersiz olduğundan zenginleştirme fallback verisiyle yapıldı (geçerli anahtarla komutlar gerçek TMDB verisine günceller), Ahlat Ağacı'nın bestecisi kayıtlarda yok (33/34), Venedik ödüllü filmi katalogda bulunmadığı için festival çeşitliliği Cannes/Oscar/Berlinale/BAFTA/TIFF/Antalya üzerinden sağlandı, yıllık izleme istatistikleri kapsam dışı bırakıldı.
