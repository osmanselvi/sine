# Cinema Culture — Development Notice & Mimari Yol Haritası

**Tarih:** 31 Ekim 2026  
**Proje:** Cinema Culture (`Laravel 13 + Tailwind CSS v4 + SQLite/MySQL`)  
**Referans Platformlar:** Letterboxd, MUBI, The Criterion Channel, RateYourMusic (Ciné), IMDb

---

## 1. Yönetici Özeti (Executive Summary)

**Cinema Culture**, standart bir "film kataloglama" sitesinden öte, yönetmen-oyuncu-akım ilişkilerini, derinlikli film eleştirilerini ve izleyici topluluğunu merkeze alan bir **Sinema Kültür Platformu** olma hedefi taşımaktadır.

Bu teknik bildiri (Development Notice); mevcut kod tabanının mimari analizini, yapılan son geliştirmeleri ve projeyi **MUBI / Letterboxd** seviyesinde yetkin bir sinema kültür platformuna dönüştürmek için uygulanması gereken veri modeli, ürün özellikleri ve mühendislik standartlarını içerir.

---

## 2. Mevcut Durum ve Son Güncellemeler

### 2.1 Tamamlanan Temel Yetenekler
- **Ana Sayfa ve Canlı Keşif (`/`)**: Film kartları, canlı arama (`?search=`), son eleştiriler akışı ve aktif filtre rozetleri (`?director=`, `?actor=`, `?genre=`, `?year=`, `?country=`).
- **Film Detay Sayfası (`/films/{slug}`)**:
  - Film afişi, özet, fragman bağlantısı, ortalama puan ve eleştiri sayısı.
  - **Tıklanabilir Yönetmen & Oyuncu Bağlantıları**: Yönetmen adına veya oyuncu kadrosundaki herhangi bir isme tıklandığında ilgili kişinin tüm filmlerini filtreleyen bağlantılar.
  - **Aynı Yönetmenin Diğer Filmleri**: Detay sayfasında yönetmenin diğer yapımlarının otomatik listelenmesi.
  - **Oyuncuların Rol Aldığı Diğer Filmler**: Filmdeki her bir oyuncunun platformdaki diğer filmlerinin gruplanmış kartlar halinde sunulması.
  - **Film Eleştirisi & Puanlama Formu**: Oturum açmış kullanıcıların doğrudan film detay sayfasından 1-10 arası puan ve eleştiri gönderebilmesi.

---

## 3. Yetkin Film Kültür Platformları Kıyaslaması (Benchmark)

Yetkin bir sinema kültür platformunu sıradan bir dizi/film veritabanından ayıran temel unsurlar şunlardır:

| Boyut | Sıradan Film Sitesi | Yetkin Sinema Kültür Platformu (MUBI / Letterboxd) | Cinema Culture Mevcut Durum |
| :--- | :--- | :--- | :--- |
| **Kişi & Ekip İlişkisi** | Düz metin (`director`, `cast` string) | İlişkisel Graf: Yönetmen, Senarist, Görüntü Yönetmeni (DoP), Besteci, Kurgucu, Oyuncu + Rol Adı | `films` tablosunda metin tabanlı (İlk aşama çalışıyor, normalize edilmeli) |
| **Kürasyon & Seçkiler** | Sadece "Son Eklenenler / Popüler" | Tematik Seçkiler, Retrospektifler, Festival Seçkileri (Cannes, Berlinale), Günün Filmi | Yalnızca "Popüler Filmler" |
| **Eleştiri Kültürü** | Tek satırlık yorumlar | Spoiler korumalı derinlikli incelemeler, beğeni/tartışma ağacı, öne çıkan eleştirmenler | `reviews` + threaded `comments` (Spoiler ve beğeni eksik) |
| **Kişisel Sinema Belleği** | Yok veya basit favori | Seyir Günlüğü (Diary + İzleme Tarihi), Watchlist (İzleme Listesi), Profilde "Favori 4 Film" | Henüz yok (`User::favoritedFilms` yorum satırında) |
| **Puanlama Analitiği** | Tekil ortalama sayı | Puan dağılım histogramı (1-10 çubuk grafiği), ağırlıklı ortalama (Bayesian average) | Aritmetik ortalama (`avg('rating')`) |

---

## 4. Kritik MimariEksiklikler ve Geliştirme Önerileri

### 4.1 Veri Modelinin İlişkisel Sinema Grafına Dönüştürülmesi (Öncelik: Yüksek)
**Mevcut Durum:** `films` tablosunda `director` (`string`), `cast` (`text` - virgülle ayrılmış) ve `genre` (`string`) sütunları düz metin olarak tutulmaktadır.  
**Risk & Kısıt:**
- `LIKE '%Oyuncu Adı%'` sorguları film sayısı 10.000+ olduğunda tam tablo taraması (Full Table Scan) yapar ve performansı düşürür.
- Yönetmen veya oyuncunun kendi biyografisi, fotoğrafı, doğum yılı/ülkesi ve ödülleri tutulamaz.
- Aynı kişinin bir filmde hem yönetmen hem senarist hem oyuncu olması (örn. Charlie Chaplin, Nuri Bilge Ceylan, Orson Welles) modellenemez.

**Önerilen Şema (`people` & `film_person`):**
```
people
├── id (PK)
├── name
├── slug (unique, indexed)
├── bio (text, nullable)
├── photo_url (nullable)
├── birth_date (date, nullable)
├── country (nullable)
└── tmdb_id (unique, nullable)

film_person (Pivot)
├── id (PK)
├── film_id (FK -> films.id)
├── person_id (FK -> people.id)
├── department (enum: 'directing', 'acting', 'writing', 'cinematography', 'music', 'editing')
├── character_name (nullable - oyuncular için)
└── billing_order (integer - jenerik sırası)
```
Bu yapı ile `/people/{person:slug}` (Örn: `/people/nuri-bilge-ceylan` veya `/people/leonardo-dicaprio`) şeklinde özel **Sanatçı / Yönetmen Filmografi Sayfaları** oluşturulmalıdır.

---

### 4.2 Kişisel Sinema Belleği: İzleme Günlüğü, Watchlist ve Favoriler (Öncelik: Yüksek)
Sinema kültür platformlarında kullanıcı bağlılığını (retention) sağlayan ana mekanizma kişisel arşivlemedir:
1. **Watchlist (`watchlists` tablosu)**: Kullanıcının "Daha Sonra İzle" listesi.
2. **Seyir Günlüğü (`film_logs` / `watched_films` tablosu)**:
   - `user_id`, `film_id`, `watched_at` (izlediği tarih), `is_rewatch` (tekrar izleme mi?), `liked` (kalp).
3. **Kullanıcı Profili (`/users/{username}`)**:
   - Kullanıcının **Favori 4 Filmi (Vitrin)**,
   - Bu yıl izlediği film sayısı / toplam izlediği film sayısı,
   - Son yazdığı eleştiriler ve oluşturduğu listeler.

---

### 4.3 Kürasyon, Tematik Koleksiyonlar ve Listeler (Öncelik: Orta-Yüksek)
MUBI ve Criterion Channel'ın en güçlü yanı **bağlam (context)** sunmasıdır:
- **`collections` / `lists` ve `collection_film` Tabloları**:
  - Editoryal seçkiler: *"Fransız Yeni Dalgası Temel Eserler"*, *"1990'lar Bağımsız Amerikan Sineması"*, *"Altın Palmiye Kazananlar"*.
  - Kullanıcı listeleri: Kullanıcıların kendi sıralı veya sırasız film listelerini oluşturup açıklama yazabilmesi (Örn: *"Tek Mekanda Geçen En İyi 15 Gerilim Filmi"*).
- **Editoryal Not ("Neden İzlemeli?")**: Film detay sayfasında standart özetin yanı sıra küratörün 2-3 cümlelik sinemasal değerlendirmesi.

---

### 4.4 Derinlikli Eleştiri ve Tartışma Sistemi (Öncelik: Orta)
- **Spoiler Koruması (`reviews.contains_spoiler` boolean)**: Spoiler içeren eleştirilerin bulanık (blur) gösterilmesi ve *"Spoiler içerir — okumak için tıklayın"* butonuyla açılması.
- **Eleştiri Beğenileri (`review_likes` tablosu)**: En nitelikli film analizlerinin film sayfasında üstte ("Öne Çıkan Eleştiriler") listelenmesi.
- **Puan Dağılım Histogramı**: Film detay sayfasında 1'den 10'a kadar hangi puandan kaç adet verildiğini gösteren görsel bar grafiği ve **Bayesian Ağırlıklı Ortalama** (tek bir 10 puan alan filmin, 500 adet 9 puan alan filmin üstüne çıkmasını engellemek için).
- **Yetkilendirme Politikaları (`ReviewPolicy`, `CommentPolicy`)**:
  - Bir eleştiriyi veya yorumu yalnızca yazan kullanıcı veya moderatör düzenleyebilmeli/silebilmelidir (`Gate::authorize('update', $review)`).
  - Film ekleme/güncelleme/silme (`POST/PUT/DELETE /api/films`) rotaları yalnızca `is_admin` / `moderator` yetkisine sahip kullanıcılara sınırlandırılmalıdır.

---

### 4.5 Arama, TMDB Senkronizasyonu ve SEO Altyapısı (Öncelik: Orta)
1. **TMDB Genişletilmiş Senkronizasyon (`FilmService`)**:
   - TMDB `/movie/{id}?append_to_response=credits,videos,images,release_dates` uç noktası kullanılarak tek bir HTTP isteğiyle yönetmen, senarist, görüntü yönetmeni, ilk 10 oyuncu ve YouTube fragmanı çekilmelidir.
   - `config/services.php` içindeki TMDB anahtarı ile çalışan `php artisan films:sync-tmdb` konsol komutu eklenmelidir.
2. **SEO & Yapısal Veri (Schema.org JSON-LD)**:
   - Film detay sayfalarında (`resources/views/films/show.blade.php`) Google zengin sonuçları (Rich Snippets) için `@context: "https://schema.org"`, `@type: "Movie"`, `director`, `actor`, `aggregateRating` JSON-LD çıktısı üretilmelidir.
   - Dinamik `<title>` ve OpenGraph (`og:title`, `og:image`, `og:description`) etiketleri her film sayfasına özel üretilmelidir.

---

## 5. Önerilen Geliştirme Fazları (Actionable Roadmap)

| Faz | Kapsam | Tahmini Süre | Çıktılar |
| :--- | :--- | :--- | :--- |
| **Faz A (Hemen)** | Güvenlik & Yetkilendirme | 2 Gün | `ReviewPolicy`, `CommentPolicy`, Admin middleware, FormRequest sınıfları |
| **Faz B (Kısa Vade)** | Sanatçı & Ekip Normalizasyonu | 4 Gün | `people` ve `film_person` tabloları, `/people/{slug}` yönetmen/oyuncu sayfaları, TMDB Credits entegrasyonu |
| **Faz C (Orta Vade)** | Kişisel Arşiv & Etkileşim | 5 Gün | Watchlist, İzlendi işaretleme (Diary), Spoiler koruması, Eleştiri beğeni sistemi, Puan histogramı |
| **Faz D (Uzun Vade)** | Kürasyon & Keşif Motoru | 5 Gün | Kullanıcı ve Editör Listeleri (`FilmList`), Benzer Film Öneri Algoritması, Schema.org JSON-LD & Tam Metin Arama |
