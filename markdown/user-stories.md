# Kullanıcı Hikayeleri (User Stories) - FASE 1

## Kullanıcı Profilleri

### 1. Film Uzmanı (Cinema Enthusiast)
- **Hikaye**: "Film sevinciyim, yeni estrenleri ve klasik filmleri keşfetmek için bir platform arıyorum. Filmler hakkında detaylı bilgi, eleştiriler ve öneriler istiyorum."
- **Aciliyet**: Yüksek - Kullanıcı platformu açılışından itibaren bu özellikleri kullanmalı
- **Kriterler**:
  - Film listesi ve arama functionality
  - Film detay sayfaları (poster, synopsis, oyuncular, yönetmen)
  - Öneri sistemleri

### 2. Yazar / Eleştirmen
- **Hikaye**: "Filmlere yaptığım eleştirileri platformda paylaşmak ve diğer cinefillerle tartışmak istiyorum. Kullanıcı profili oluşturmak ve eleştirilerim yayınlamak istiyorum."
- **Aciliyet**: Yüksek - Kullanıcıların içerik üretimine dayanır
- **Kriterler**:
  - Kayıt/Giriş yapma
  - Eleştiri oluşturma ve gönderme
  - Eleştirilerimin görüntülenmesi

### 3. Görsel Arıcı (Visual Researcher)
- **Hikaye**: "Film posterleri, trailer'lar ve görsel materyeller bulmak istiyorum. Film hakkında görsel bilgiye ihtiyacım var."
- **Aciliyet**: Orta - Film detay sayfalarında
- **Kriterler**:
  - Film poster görselleri
  - Trailer entegrasyonu
  - Görsel galeriler

### 4. Sosyal Medya Kullanıcı
- **Hikaye**: "Beğenileri paylaşmak, filmleri sosyal medyada paylaşmak ve arkadaşlarımla tartışmak istiyorum."
- **Aciliyet**: Orta - Platform kullanımının bir parçası
- **Kriterler**:
  - Sosyal medya paylaşım butonları
  - Favori filmleri paylaşma
  - Link kopma

## İşlevsel Hikayeler

### 5. Film Arama
- **Hikaye**: "İstediğim film türünü, yılı veya yönetmeni ile aramak istiyorum. 500+ film verisi arasında hızlı bulmalıyım."
- **Aciliyet**: Yüksek
- **Kriterler**:
  - Başlık, yönetmen, yil, genre filtreleri
  - Arama inputu
  - Sayfalama (sonuçlar 20'şer)

### 6. Film Detayları
- **Hikaye**: "Bir filmi tıkladığımda tüm bilgilerini, posterini ve trailer linkini görmek istiyorum."
- **Aciliyet**: Yüksek
- **Kriterler**:
  - Tüm film metadatası (year, country, genre, director, cast)
  - Poster görsel
  - Trailer YouTube embedding
  - Related films

### 7. Eleştiri Okuma
- **Hikaye**: "Filmlere yaptığım eleştirileri ve diğer kullanıcıların eleştirilerini okumak istiyorum."
- **Aciliyet**: Orta
- **Kriterler**:
  - Film bazlı eleştiriler listesi
  - Puanlama (1-5 veya 1-10)
  - Yorumlar ve threaded replies

### 8. Kullanıcı Authentication
- **Hikaye**: "Hesap oluşturmak, giriş yapmak ve çıkış yapmak istiyorum. Profilim ve favori filmlerim olmalı."
- **Aciliyet**: Yüksek - Tüm içerik oluşturucu özellikler için gerekli
- **Kriterler**:
  - Email/şifre kayıt
  - Email doğrulama
  - Giriş/çıkış
  - Parola sıfırlama
  - Remember me

### 9. Mobil Erişim
- **Hikaye**: "Telefonumdan film aratmak ve görüntülemek istiyorum. Tüm özellikler mobilde çalışmalı."
- **Aciliyet**: Yüksek - Modern web standardı
- **Kriterler**:
  - Responsive tasarım (mobile-first)
  - Touch friendly interactions
  - Mobil navigasyon

## Non-Functional Stories

### 10. Performance
- **Hikaye**: "Sayfalar hızlı yüklenmeli. 3 saniye içinde görüntülenmelidir."
- **Aciliyet**: Yüksek
- **Kriterler**:
  - Sayfa yükleme < 3s (3G network)
  - Görsel optimized (lazy loading)
  - API response < 500ms

### 11. Accessibility
- **Hikaye**: "Engelli kullanıcıların da web sitesini kullanabilmesi için tasarlanmalı."
- **Aciliyet**: Orta
- **Kriterler**:
  - WCAG 2.1 AA conformance
  - Alt text'ler için görseller
  - Klavye navigasyonu
  - Renk kontrastı (minimum 4.5:1)

### 12. SEO
- **Hikeye**: "Arama motorlarında görünür olmalıyım. Google ve diğer arama motorları film verilerimimi indeksleyebilmeli."
- **Aciliyet**: Yüksek
- **Kriterler**:
  - Semantic HTML yapısı
  - Meta title ve description'lar
  - Structured data (JSON-LD için film schema)
  - Önek etiketler (og:title, og:description)

## MVP (Minimum Viable Product) Scope - FASE 1

**İlk 2 hafta için kritik kullanıcı hikayeleri:**

1. **US-8**: Kullanıcı Authentication (kayıt, giriş, çıkış) - *Tüm diğer özelliklerin temelidir*
2. **US-5**: Film Arama (başlık, genre, yıl) - *İçerik keşfedebilmek için temel*
3. **US-6**: Film Detayları (poster, bilgi, trailer) - *En temel içerik sunumu*
4. **US-1**: Film Listesi (sayfalama ile) - *Verileri görüntülemek için*
5. **US-2**: Film Filtreleme (tarih, genre) - *Aramayı kısıtlamak için*
6. **US-10**: Performance (sayfa hızları) - *Kullanıcı deneyimi için*

**Bağımlılıklar:**
- US-8 (Authentication) → US-7 (Eleştiri Okuma), US-9 (Kullanıcı Profili)
- US-5 (Arama) → US-6 (Film Detayları)
- US-4 (Sosyal Medya) → US-8 (Authentication - paylaşım için)

## ER Diagramı (Baskı Hali)

```
┌─────────────┐     ┌────────────────┐     ┌─────────────────┐
│    users    │────▶│    films     │────▶│    reviews      │
│-------------│     │--------------│     │───────────────│
│ id (PK)     │     │ id (PK)      │     │ id (PK)         │
│ name        │     │ title        │     │ content         │
│ email       │     │ slug         │     │ rating          │
│ password    │     │ description  │     │ user_id (FK)    │
│ remember_token │   │ poster_url  │     │ film_id (FK)   │
│ created_at  │     │ year         │     │ created_at      │
│ updated_at  │     │ country      │     │                 │
└─────────────┘     │ genre        │     └─────────────────┘
                    │ director     │              ┌───────────────┐
                    │ cast         │              │    comments   │
                    └──────────────│              │───────────────│
                                   │ id (PK)      │ id (PK)       │
                                   ...           │ content       │
                                                │ user_id (FK) │
                                                │ review_id (FK)│
                                                │ parent_id     │
                                                │ created_at    │
                                                └───────────────┘
```

## Başarılı Kriterler (Definition of Done - FASE 1)

- [ ] Tüm migration'lar veritabanına uygulandık
- [ ] Tüm modeller Eloquent ilişkileri tanımlı
- [ ] Auth santrili (Register, Login, Logout) çalışıyor
- [ ] Film CRUD operations (en az READ operations) çalışıyor
- [ ] API endpoint'ler test ediliyor (Postman veya similar)
- [ ] Frontend bileşenleri responsive
- [ ] User stories tamamlanmış ve belgelendi
- [ ] Git repo'su güncellendi (commit'ler)
- [ ] Test coverage %50 hedefine ulaşacak basit testler
- [ ] Documentation (README, implementation plan) güncel

## Faz 1 Tamamlanma Kontrol Listesi

- [x] Laravel projesi başlatıldı (composer create-project)
- [x] Node.js / npm / Vite kurulumu tamamlandı
- [x] Git reposu başlatıldı ve commit'ler yapıldı
- [x] Kullanıcı hikayeleri (user-stories.md) oluşturuldu
- [x] ER diagramı tasarlandı
- [ ] SQLite veritabanı konfigüre edildi (başarılı)
- [ ] .env dosyası düzenlendi
- [ ] Tailwind CSS v4 konfigüre edildi
- [ ] First commit ve repo yapısı tamamlandı

**Sonraki Adım**: FASE 2 - Backend Temeller (Hafta 3-4) - Model ve Migration oluşturma