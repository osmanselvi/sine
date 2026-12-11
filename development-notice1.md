# Cinema Culture — Development Notice II (Faz 2 Mimari ve Ürün Denetim Raporu)

**Tarih:** 31 Ekim 2026  
**Proje:** Cinema Culture (`Laravel 13 + Tailwind CSS v4 + MySQL cine_db`)  
**Kıyaslanan Küresel Platformlar:** MUBI & MUBI Notebook, Letterboxd & Letterboxd Journal, The Criterion Channel & Current, Sight & Sound (BFI), Cahiers du Cinéma  
**Önceki Rapor:** [development-notice.md](file:///var/www/sine/development-notice.md)

---

## 1. Yönetici Özeti ve Mevcut Durum (v2.0 Baseline)

İlk [development-notice.md](file:///var/www/sine/development-notice.md) raporundan bu yana **Cinema Culture** önemli bir dönüşüm geçirmiştir:
- **Altyapı & Veritabanı:** SQLite'tan MySQL (`cine_db`) mimarisine geçilmiş; Tailwind CSS v4 derleme hattı ve çok dilli (7 dil: `TR, EN, FR, DE, ES, IT, JA`) içerik/eleştiri sistemi devreye alınmıştır.
- **Gerçek Sinema Kataloğu:** TMDB tabanlı 34 gerçek dünya sineması klasiği, orijinal afişleri ve çok dilli özetleriyle sisteme işlenmiştir.
- **Rol Tabanlı Yönetim & Moderasyon (`Dashboard`):** `admin`, `webadmin`, `yonetmen`, `yapimci` ve `izleyici` olmak üzere 5 katmanlı rol yapısı ([`UserRole`](file:///var/www/sine/app/Enums/UserRole.php)) ve onay kuyruğu ([`DashboardController`](file:///var/www/sine/app/Http/Controllers/DashboardController.php)) kurulmuştur.
- **Editoryal Derinlik:** Filmlere ve sanatçılara bağlı **Yönetmen & Oyuncu Röportajları (`interviews`)** ile bağımsız **Sinema Yazıları (`articles`)** modülleri yayına alınmıştır.

Buna karşın, projeyi **MUBI Notebook**, **The Criterion Channel** ve **Letterboxd** gibi küresel ölçekte referans kabul edilen bir **Sinema Kültür Platformu** ile satır satır karşılaştırdığımızda; **veri grafı derinliği, editoryal yayıncılık araçları, sosyal sinema belleği, festival/ödül arşivi ve API güvenliği** alanlarında **10 kritik eksiklik** tespit edilmiştir.

---

## 2. Küresel Sinema Kültür Platformları ile Derinlemesine Kıyaslama

| Yetenek Kümesi | MUBI / Notebook & Criterion | Letterboxd | Cinema Culture (Mevcut v2.0) | Boşluk / Eksiklik Derecesi |
| :--- | :--- | :--- | :--- | :--- |
| **Yaratıcı Ekip (Crew) Grafı** | Yönetmen, Senarist, Görüntü Yönetmeni (DoP), Kurgucu, Besteci, Yapımcı, Kostüm/Sanat Yönetmeni | Tam ekip + Oyuncuların canlandırdığı **Karakter Adları** ve jenerik sırası | Sadece `directing` ve `acting` (`film_person`). Senarist, DoP, Müzik ve Karakter adı boş (`null`). | **Yüksek** |
| **Sanatçı & Auteur Biyografisi** | Sanatçı portresi, biyografi, sinema anlayışı, ödülleri, işbirliği yaptığı yönetmenler | Fotoğraflı filmografi, rol/departman kırılımı, ortalama film puanı | [`Person`](file:///var/www/sine/app/Models/Person.php) tablosunda `bio`, `photo_url`, `birth_date`, `country` sütunları var ancak tamamı **boş (`null`)**. | **Yüksek** |
| **Festival & Ödül Belleği** | Cannes, Venedik, Berlinale, Oscar, Altın Portakal ödül/adaylık rozetleri ve festival yılı | Festival listeleri ve ödül filtreleri | Hiç yok (`festivals` veya `film_awards` tablosu mevcut değil). | **Yüksek** |
| **Sinema Yazıları & Röportaj Deneyimi** | Zengin metin (Markdown/HTML), ara başlıklar, alıntı blokları (Pull-quote), sahne fotoğrafları, dipnotlar, video essay | Letterboxd Journal: Makale içi film kartı gömme (embed), yazar profili, makale yorumları | Düz metin (`nl2br`), makale/röportaj düzenleme (edit) yok, makalelere yorum/beğeni yapılamıyor. | **Orta-Yüksek** |
| **Günün Filmi & Küratöryel Seçki** | *"Film of the Day"* (Günün Filmi + Küratörün "Neden İzlemeli?" sunumu), Yönetmen Retrospektifleri | Haftalık vitrin, kullanıcıların ve yönetmenlerin kendi listelerini oluşturması | 3 sabit editoryal koleksiyon var; kullanıcıların/yönetmenlerin arayüzden **Liste Oluşturma** ekranı yok. | **Orta-Yüksek** |
| **Sosyal Sinema Grafı & Açık Profiller** | Eleştirmen ve küratör profilleri | Açık kullanıcı profili (`/@username`), **Favori 4 Film Vitrini**, Takip Etme (Follow) ve Arkadaş Aktivite Akışı | Sadece kişinin kendisinin görebildiği `/profile` var; başka bir eleştirmenin/yönetmenin profiline gidilemiyor. | **Yüksek** |
| **Puanlama & İstatistik Motoru** | Eleştirmen konsensüsü vs. İzleyici puanı ayrımı | Bayesian ağırlıklı ortalama, yarım yıldız histogramı, yıllık izleme istatistikleri | Basit aritmetik ortalama (`avg('rating')`); 1 oy alan film 50 oy alan filmi geçebiliyor. | **Orta** |
| **Görsel-İşitsel Medya & Fragman** | Sayfa içi sinema modunda fragman / Video Essay oynatıcı, film kareleri galerisi (Stills) | Sayfa içi YouTube/Vimeo modal oynatıcı | `trailer_url` dış bağlantı olarak yeni sekmede açılıyor; film kareleri galerisi (Stills/Backdrop) yok. | **Orta** |

---

## 3. Kod Tabanında ve Ürün Mimarisinde Tespit Edilen 10 Kritik Eksiklik

### 3.1 [GÜVENLİK & YETKİ] `routes/api.php` Üzerindeki Korumasız Yazma Rotaları ve Onaysız İçerik Erişimi
- **Tespit 1 (API Güvenlik Açığı):** [routes/api.php](file:///var/www/sine/routes/api.php#L18-L22) dosyasında `POST /api/films`, `PUT /api/films/{film}` ve `DELETE /api/films/{film}` uç noktaları `auth:sanctum` korumasının **dışında** (herkese açık) bırakılmıştır. Herhangi bir anonim kullanıcı API üzerinden film ekleyip silebilir.
- **Tespit 2 (Moderasyon Sızıntısı):** [routes/web.php](file:///var/www/sine/routes/web.php#L52-L125) içindeki `/films/{film:slug}`, `/articles/{article:slug}` ve `/interviews/{interview:slug}` rotaları `status === 'approved'` kontrolü yapmamaktadır. URL'yi tahmin eden bir ziyaretçi `pending` (onay bekleyen) veya `rejected` (reddedilen) bir kaydı doğrudan görüntüleyebilmektedir.
- **Tespit 3 (Rate Limiting Eksikliği):** `/api/login`, `/api/register` ve `/dashboard/*` gönderim rotalarında `throttle` middleware'i tanımlı değildir.
- **Çözüm:**
  - `FilmController` yazma metodları `auth:sanctum` altına alınmalı ve `FilmPolicy` (`canSubmitFilms` / `canApproveContent`) ile korunmalıdır.
  - Detay rotalarında içerik `approved` değilse yalnızca içeriği üreten kullanıcıya veya `webadmin`/`admin` rolüne gösterilmeli, aksi halde `404` döndürülmelidir.

---

### 3.2 [VERİ MODELİ] Teknik Ekip (Görüntü Yönetmeni, Senarist, Besteci, Kurgu) ve Karakter İsimlerinin Eksikliği
- **Tespit:** Sinema kültürünü popüler dizi sitelerinden ayıran en önemli unsur **kamera arkası yaratıcı emeğin** görünür olmasıdır (Örn. Nuri Bilge Ceylan filmlerinde görüntü yönetmeni *Gökhan Tiryaki*, Wong Kar-wai filmlerinde *Christopher Doyle*, Denis Villeneuve filmlerinde besteci *Hans Zimmer*).
  - Mevcut [`Film::syncPeopleFromStrings()`](file:///var/www/sine/app/Models/Film.php) yalnızca `directing` ve `acting` departmanlarını senkronize etmektedir.
  - `film_person` pivot tablosunda `character_name` alanı bulunmasına rağmen hiçbir oyuncunun filmde hangi karakteri canlandırdığı (Örn. *Haluk Bilginer -> Aydın*, *Leonardo DiCaprio -> Dom Cobb*) veri tabanına işlenmemiştir ve film detay sayfasında gösterilmemektedir.
  - [`Person`](file:///var/www/sine/app/Models/Person.php) tablosundaki `bio`, `photo_url`, `birth_date`, `country` alanları boştur; `/people/{slug}` sayfası biyografisiz ve fotoğrafsız görünmektedir.
- **Çözüm:**
  - `films` ve `film_person` yapısına **Senarist (`writing`)**, **Görüntü Yönetmeni (`cinematography`)** ve **Müzik (`music`)** departmanları eklenmelidir.
  - Oyuncu kadrosunda `Oyuncu Adı (Karakter Adı)` desteği ve sanatçı biyografi/fotoğraf verileri zenginleştirilmelidir.

---

### 3.3 [SİNEMA KÜLTÜRÜ] Festival Seçkileri ve Ödül Arşivi (`festivals` & `awards`) Eksikliği
- **Tespit:** MUBI ve Criterion Channel'da bir filmin kimliğini belirleyen temel unsurlardan biri festival yolculuğudur (*Cannes Altın Palmiye, Venedik Altın Aslan, Berlinale Altın Ayı, Akademi Ödülleri, Adana Altın Koza*). Projede şu an hiçbir filmin ödül veya festival geçmişi tutulmamaktadır.
- **Çözüm:**
  - `film_awards` tablosu (`film_id`, `person_id`, `festival_name`, `award_name`, `year`, `result` [`winner` / `nominee`]) oluşturulmalıdır.
  - Film detay sayfasında ve ana sayfa filtrelerinde **"Ödüllü & Festival Filmleri"** (Örn. *Cannes Seçkisi*, *Oscar Kazananlar*) rozetleri gösterilmelidir.

---

### 3.4 [SOSYAL GRAF & PROFİL] Açık Kullanıcı/Sanatçı Profilleri, "Vitrin 4 Film" ve Takip Sistemi Eksikliği
- **Tespit:**
  - [routes/web.php](file:///var/www/sine/routes/web.php#L193-L209) içindeki `/profile` rotası yalnızca oturum açmış kullanıcının kendi sayfasını açmaktadır. Bir eleştirmenin (`Claire Moreau`), yönetmenin (`Nuri Bilge Ceylan - yonetmen@cine.local`) veya yapımcının adına tıklandığında gidilebilecek **herkese açık bir profil sayfası (`/users/{user}`)** yoktur.
  - Letterboxd'ın imzası olan **"Favori 4 Film Vitrini" (Four Favorites)** profilde yer almamaktadır.
  - Kullanıcıların beğendikleri eleştirmenleri veya yönetmenleri takip edebileceği `user_follows` yapısı yoktur.
- **Çözüm:**
  - Herkese açık `/users/{user}` profil sayfası oluşturulmalı; kullanıcının rol rozeti (`Yönetmen`, `Yapımcı`, `Web Editörü`, `Eleştirmen`), biyografisi, Favori 4 Filmi, yazdığı sinema yazıları, yaptığı röportajlar ve eleştirileri tek sayfada toplanmalıdır.

---

### 3.5 [EDİTORYAL YAYINCILIK] Sinema Yazıları ve Röportajlarda Zengin İçerik, Düzenleme ve Etkileşim Eksikliği
- **Tespit:**
  - [resources/views/articles/show.blade.php](file:///var/www/sine/resources/views/articles/show.blade.php) ve [resources/views/interviews/show.blade.php](file:///var/www/sine/resources/views/interviews/show.blade.php) metinleri yalnızca düz metin olarak basmaktadır. Röportajlarda **Soru / Cevap** blokları görsel olarak ayrıştırılmamakta, sinema yazılarında ara başlık veya alıntı (blockquote) biçimlendirmesi desteklenmemektedir.
  - Dashboard üzerinden gönderilen bir film, röportaj veya sinema yazısı üzerinde `webadmin` veya yazar tarafından **düzenleme (Edit/Update)** yapılamamaktadır (yalnızca Onayla / Reddet mevcuttur).
  - Okuyucular sinema yazılarına veya röportajlara **yorum yapamamakta** ve yazıları **kaydedememektedir**.
- **Çözüm:**
  - Röportaj sayfasında `"Soru:"` veya konuşmacı adıyla başlayan paragrafları otomatik olarak şık editoryal soru-cevap bloklarına dönüştüren güvenli bir içerik biçimlendirici (Markdown / Q&A parser) eklenmelidir.
  - Dashboard'a içerik düzenleme (`PUT /dashboard/films/{film}`, `PUT /dashboard/articles/{article}`) yeteneği eklenmelidir.

---

### 3.6 [KÜRASYON] Günün Filmi ("Film of the Day") ve Kullanıcı/Yönetmen Liste Oluşturma Arayüzü
- **Tespit:**
  - MUBI'nin ana sayfasını ikonik kılan **"Günün Filmi" (Film of the Day + Editörün Seçim Gerekçesi)** vitrini ana sayfada bulunmamaktadır.
  - `collections` tablosu yalnızca seeder ile doldurulmaktadır; bir `yonetmen`, `webadmin` veya `izleyici` Dashboard üzerinden yeni bir **Tematik Seçki / Film Listesi** oluşturup içine film ekleyememektedir.
- **Çözüm:**
  - Ana sayfaya sinematik geniş ekran **"Günün Filmi (Küratörün Seçimi)"** hero alanı eklenmelidir.
  - Dashboard'a **Koleksiyon / Seçki Oluşturma** modülü eklenmelidir.

---

### 3.7 [ANALİTİK & PUANLAMA] Bayesian Ağırlıklı Puanlama ve Eleştirmen vs. İzleyici Ayrımı
- **Tespit:**
  - [`Film::averageRating()`](file:///var/www/sine/app/Models/Film.php) doğrudan aritmetik ortalama hesaplamaktadır.
  - Platformda `yonetmen`, `yapimci` ve `webadmin` gibi profesyonel roller bulunmasına rağmen, bu rollerin verdiği puanlar ile genel izleyici puanları arasında **"Küratör / Sinefil Ortalaması" vs. "Genel Ortalaması"** veya ağırlıklı ortalama (Bayesian average) ayrımı yoktur.
- **Çözüm:**
  - `Film` modeline Bayesian ağırlıklı puan hesaplaması ($WR = \frac{v}{v+m} R + \frac{m}{v+m} C$) eklenmeli ve film sayfasında hem genel ortalama hem de ağırlıklı skor sunulmalıdır.

---

### 3.8 [MEDYA DENEYİMİ] Sayfa İçi Fragman/Video Essay Oynatıcı (Modal) ve Film Kareleri (Backdrop)
- **Tespit:**
  - Film detay sayfasındaki `"Fragmanı İzle"` butonu kullanıcıyı siteden kopararak yeni sekmede YouTube'a göndermektedir.
  - Filmlerin yalnızca dikey posteri (`poster_url`) tutulmakta, yatay sinematik sahne görseli (`backdrop_url` / `stills`) ve süre (`runtime_minutes` / dakika) bilgisi bulunmamaktadır.
- **Çözüm:**
  - `films` tablosuna `runtime` (dakika) ve `backdrop_url` alanları eklenmeli; fragmanlar ve röportaj videoları sayfa içi sinema modunda (Lightbox Modal) oynatılmalıdır.

---

### 3.9 [KEŞİF MOTORU] Çok Boyutlu Filtreleme, Sıralama, On Yıl (Decade) Gezgini ve Sayfalama
- **Tespit:**
  - Ana sayfadaki film listesi yalnızca ilk 20 filmi (`paginate(20)`) çekmekte, ancak önyüzde (JavaScript) **Sayfalama (Pagination / Daha Fazla Yükle)** veya **Sıralama** (*En Yüksek Puanlılar, Yıla Göre, İisme Göre, En Çok İncelenenler*) kontrolleri bulunmamaktadır.
  - Sinema tarihinde gezinti için kritik olan **On Yıl (Decade) Filtresi** (*1950'ler, 1960'lar, 1970'ler, 1990'lar, 2000'ler, 2010'lar, 2020'ler*) mevcut değildir.
  - Üst arama çubuğu yalnızca filmleri aramakta; yönetmen biyografilerini, röportajları ve sinema yazılarını arama sonuçlarına dahil etmemektedir.

---

### 3.10 [OTURUM MİMARİSİ] Web Oturumu ile Sanctum Token Senkronizasyonu ve Bildirimler
- **Tespit:**
  - Kullanıcı giriş yaptığında token `localStorage` içine kaydedilmekte ve `Auth::login($user)` ile web session açılmaktadır; ancak web oturumu düştüğünde `localStorage`'daki token kalsa bile `/dashboard` ve `/profile` sayfaları sessizce ana sayfaya yönlendirmektedir.
  - Bir `yapimci` veya `yonetmen`'in gönderdiği film/röportaj/yazı `webadmin` tarafından onaylandığında veya reddedildiğinde kullanıcıya Dashboard üzerinde durum geçmişi dışında bildirim gösterilmemektedir.

---

## 4. Faz 2 Uygulama Yol Haritası (Actionable Roadmap: Faz E – H)

| Faz | Odak Alanı | Kapsam ve Teslimatlar | Öncelik |
| :--- | :--- | :--- | :--- |
| **Faz E** | **API Güvenliği, Moderasyon Koruması & Gelişmiş Keşif** | 1. `POST/PUT/DELETE /api/films` rotalarının `auth:sanctum` ve rol kontrolüne alınması.<br>2. Onaysız (`pending`/`rejected`) içeriklerin yetkisiz kullanıcılara kapatılması.<br>3. Ana sayfada **Sıralama** (Puan, Yıl, Başlık), **On Yıl (Decade) Gezgini** (`1950s–2020s`) ve **Sayfalama (Pagination)** kontrolleri. | **Kritik (Hemen)** |
| **Faz F** | **Tam Yaratıcı Ekip Grafı, Sanatçı Biyografileri & Festival/Ödül Arşivi** | 1. `people` tablosunun yönetmen/oyuncu biyografileri, doğum yılları, ülkeleri ve portreleriyle zenginleştirilmesi.<br>2. Senarist (`writing`), Görüntü Yönetmeni (`cinematography`), Besteci (`music`) ve Oyuncu **Karakter Adı (`character_name`)** desteği.<br>3. `film_awards` tablosu ile Cannes, Venedik, Berlinale ve Oscar ödül rozetleri. | **Yüksek** |
| **Faz G** | **Günün Filmi Vitrini, Açık Kullanıcı Profilleri & Koleksiyon Oluşturucu** | 1. Ana sayfada **"Günün Filmi (Küratörün Seçimi)"** sinematik vitrini.<br>2. Herkese açık `/users/{user}` profilleri ve **Favori 4 Film Vitrini**.<br>3. Dashboard üzerinden yeni **Film Seçkisi / Koleksiyon** oluşturma ve film ekleme arayüzü. | **Orta-Yüksek** |
| **Faz H** | **Editoryal Biçimlendirici, Fragman Lightbox & Bayesian Puanlama** | 1. Röportajlarda otomatik Soru-Cevap (Q&A) tasarım blokları ve makale okuma iyileştirmeleri.<br>2. Sayfa içi YouTube Fragman / Video Söyleşi Lightbox oynatıcısı.<br>3. Bayesian ağırlıklı puanlama ve film süresi (`runtime`) gösterimi. | **Orta** |

---

## 5. Önerilen Veritabanı Genişletmeleri (Faz E–H Şema Özeti)

```sql
-- 1. Festival ve Ödül Arşivi (film_awards)
CREATE TABLE film_awards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    film_id BIGINT UNSIGNED NOT NULL,
    person_id BIGINT UNSIGNED NULL,
    festival_name VARCHAR(150) NOT NULL, -- Örn: 'Cannes Film Festivali', 'Akademi Ödülleri (Oscar)'
    award_name VARCHAR(200) NOT NULL,    -- Örn: 'Altın Palmiye (Palme d''Or)', 'En İyi Kadın Oyuncu'
    year SMALLINT UNSIGNED NOT NULL,
    result ENUM('winner', 'nominee', 'official_selection') DEFAULT 'winner',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (film_id) REFERENCES films(id) ON DELETE CASCADE,
    FOREIGN KEY (person_id) REFERENCES people(id) ON DELETE SET NULL
);

-- 2. Filmlere Süre (Runtime), Yatay Sahne Görseli (Backdrop) ve Günün Filmi Bayrağı
ALTER TABLE films
    ADD COLUMN runtime SMALLINT UNSIGNED NULL AFTER year,
    ADD COLUMN backdrop_url VARCHAR(255) NULL AFTER poster_url,
    ADD COLUMN is_film_of_the_day BOOLEAN DEFAULT FALSE AFTER status,
    ADD COLUMN curator_pitch TEXT NULL AFTER is_film_of_the_day;

-- 3. Kullanıcı Takip Grafı ve Favori 4 Film Vitrini
CREATE TABLE user_follows (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    follower_id BIGINT UNSIGNED NOT NULL,
    following_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    UNIQUE KEY unique_follow (follower_id, following_id),
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE user_favorite_films (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    film_id BIGINT UNSIGNED NOT NULL,
    position TINYINT UNSIGNED DEFAULT 1, -- 1..4 arası vitrin sırası
    created_at TIMESTAMP NULL,
    UNIQUE KEY unique_user_fav_film (user_id, film_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (film_id) REFERENCES films(id) ON DELETE CASCADE
);
```
