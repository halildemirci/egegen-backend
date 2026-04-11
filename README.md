# Egegen Backend API

Bu proje, ürün yönetimi ve ürün detay sayfası odaklı bir e-ticaret test case'i için hazırlanmış Laravel 13 tabanlı bir backend uygulamasıdır.

Backend tarafında şu başlıklar desteklenir:

- yönetici girişi ve bearer token tabanlı yetkilendirme
- ürün tipi yönetimi
- ürün yönetimi
- global dinamik alan şablonları
- ürüne özel özel alanlar
- varyasyon grupları
- ürün varyasyonları için fiyat ve stok yönetimi
- public ürün listeleme ve ürün detay uç noktaları

## Temel Bilgiler

Yerel temel adres:

```text
http://127.0.0.1:8000/api/v1
```

Production örneği:

```text
https://your-service.onrender.com/api/v1
```

Genel notlar:

- Tüm cevaplar `application/json` döner.
- Yönetim uç noktaları için `Authorization: Bearer {token}` header'ı zorunludur.
- Public ürün uç noktaları yalnızca `status=active` ürünleri döner.
- Admin ürün ve ürün tipi listeleri Laravel pagination yapısı ile döner.
- Varyasyon grupları, frontend ihtiyacına uygun olarak `success` ve `data` anahtarlarıyla döner.

## Kimlik Doğrulama

### Giriş yap

`POST /admin/auth/login`

İstek gövdesi:

```json
{
  "email": "admin@example.com",
  "password": "password",
  "token_name": "nextjs-dashboard",
  "days": 30
}
```

Alanlar:

- `email`: zorunlu
- `password`: zorunlu
- `token_name`: opsiyonel
- `device_name`: opsiyonel, `token_name` alternatifi
- `days`: opsiyonel, `1` ile `365` arası

Cevap:

```json
{
  "token": "plain-text-token",
  "token_type": "Bearer",
  "expires_at": "2026-04-11T12:00:00+00:00",
  "user": {
    "id": 1,
    "name": "Admin User",
    "email": "admin@example.com",
    "is_admin": true
  }
}
```

### Oturum bilgisi

`GET /admin/auth/me`

Header:

```text
Authorization: Bearer {token}
```

Cevap:

```json
{
  "user": {
    "id": 1,
    "name": "Admin User",
    "email": "admin@example.com",
    "is_admin": true
  }
}
```

### Çıkış yap

`POST /admin/auth/logout`

Cevap:

```json
{
  "message": "Çıkış yapıldı."
}
```

## Public Uç Noktalar

### Durum kontrolü

`GET /`

Cevap:

```json
{
  "durum": "tamam",
  "mesaj": "API calisiyor"
}
```

### Ürün listesi

`GET /products`

Alias:

`GET /api/products`

Cevap:

```json
[
  {
    "id": 1,
    "name": "Basic Shirt",
    "slug": "basic-shirt",
    "short_description": "Kısa açıklama",
    "base_price": 199.9,
    "base_stock": 10,
    "primary_media": {
      "id": 1,
      "url": "/storage/products/1/main.jpg",
      "alt_text": "Basic Shirt",
      "is_primary": true
    },
    "media": [
      {
        "id": 1,
        "url": "/storage/products/1/main.jpg",
        "alt_text": "Basic Shirt",
        "sort_order": 0,
        "is_primary": true
      }
    ],
    "has_variations": true,
    "total_stock": 14,
    "in_stock": true
  }
]
```

Notlar:

- `total_stock`, aktif varyasyonlar varsa onların toplamından hesaplanır.
- Aktif varyasyon yoksa `base_stock` kullanılır.

### Ürün detayı

`GET /products/{slug}`

Alias:

`GET /api/products/{slug}`

Örnek cevap:

```json
{
  "id": 1,
  "name": "Basic Shirt",
  "slug": "basic-shirt",
  "sku": "BS-001",
  "short_description": "Kısa açıklama",
  "description": "Uzun açıklama",
  "base_price": 199.9,
  "base_stock": 10,
  "media": [
    {
      "id": 1,
      "url": "/storage/products/1/main.jpg",
      "alt_text": "Basic Shirt",
      "sort_order": 0,
      "is_primary": true
    }
  ],
  "fields": [
    {
      "scope": "global",
      "key": "material",
      "label": "Material",
      "type": "input",
      "options": [],
      "is_interactive": false,
      "value": "Cotton"
    },
    {
      "scope": "product",
      "key": "fit_note",
      "label": "Fit Note",
      "type": "input",
      "options": [],
      "is_interactive": true,
      "value": "Oversize fit"
    }
  ],
  "variation_attributes": [
    {
      "code": "size",
      "name": "Size",
      "values": [
        {
          "label": "M",
          "value": "m"
        }
      ]
    }
  ],
  "variations": [
    {
      "id": 1,
      "sku": "BS-001-M",
      "price": 209.9,
      "stock": 5,
      "in_stock": true,
      "combination": {
        "size": {
          "label": "M",
          "value": "m"
        }
      }
    }
  ],
  "seo": {
    "title": "Basic Shirt",
    "description": "SEO açıklaması",
    "image": "/storage/products/1/main.jpg"
  }
}
```

## Yönetim Uç Noktaları

Bu bölümdeki tüm uç noktalar için bearer token zorunludur.

Header:

```text
Authorization: Bearer {token}
```

### Ürün tipleri

#### Listele

`GET /admin/product-types`

Cevap:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Clothing",
      "slug": "clothing",
      "description": "Kategori benzeri ürün tipi",
      "is_active": true
    }
  ],
  "links": {},
  "meta": {}
}
```

#### Oluştur

`POST /admin/product-types`

İstek gövdesi:

```json
{
  "name": "Clothing",
  "slug": "clothing",
  "description": "Kategori benzeri ürün tipi",
  "is_active": true
}
```

Not:

- `slug` boş bırakılırsa `name` alanından otomatik üretilir.

#### Tekil getir

`GET /admin/product-types/{id}`

#### Güncelle

`PUT /admin/product-types/{id}`

`PATCH /admin/product-types/{id}`

#### Sil

`DELETE /admin/product-types/{id}`

Not:

- Bu ürün tipi herhangi bir üründe kullanılıyorsa silinemez.

### Alan şablonları

Bu uç noktalar yalnızca global alan şablonlarını yönetir. Ürüne özel alanlar ürün payload'ı içinden yönetilir.

#### Listele

`GET /admin/field-templates`

Cevap:

```json
[
  {
    "id": 1,
    "key": "material",
    "label": "Material",
    "type": "input",
    "options": [],
    "is_required": true,
    "sort_order": 0,
    "is_active": true,
    "is_interactive": false
  }
]
```

#### Oluştur

`POST /admin/field-templates`

İstek gövdesi:

```json
{
  "key": "material",
  "label": "Material",
  "field_type": "input",
  "options": [],
  "is_required": true,
  "sort_order": 0,
  "is_active": true
}
```

Alanlar:

- `field_type`: `input`, `select`, `checkbox`, `radio`
- `options`: `select`, `checkbox`, `radio` için zorunlu

#### Tekil getir

`GET /admin/field-templates/{id}`

#### Güncelle

`PUT /admin/field-templates/{id}`

`PATCH /admin/field-templates/{id}`

#### Sil

`DELETE /admin/field-templates/{id}`

### Varyasyon grupları

Frontend tarafının beklediği özel cevap yapısı bu bölümde kullanılır.

#### Listele

`GET /admin/varyasyon-gruplari`

#### Oluştur

`POST /admin/varyasyon-gruplari`

İstek gövdesi:

```json
{
  "name": "Color",
  "code": "color",
  "sortOrder": 0,
  "values": [
    {
      "label": "Black",
      "value": "black",
      "sortOrder": 0
    },
    {
      "label": "White",
      "value": "white",
      "sortOrder": 1
    }
  ]
}
```

#### Güncelle

`PUT /admin/varyasyon-gruplari/{id}`

#### Sil

`DELETE /admin/varyasyon-gruplari/{id}`

Örnek cevap:

```json
{
  "success": true,
  "data": [
    {
      "id": "uuid",
      "name": "Color",
      "code": "color",
      "sortOrder": 0,
      "values": [
        {
          "label": "Black",
          "value": "black",
          "sortOrder": 0
        }
      ]
    }
  ]
}
```

Kurallar:

- `code` benzersiz olmalıdır.
- Aynı grup içinde `value` alanı tekrar edemez.

### Ürünler

#### Listele

`GET /admin/products`

Cevap Laravel pagination yapısı ile döner:

```json
{
  "data": [
    {
      "id": 1,
      "product_type_id": 1,
      "name": "Basic Shirt",
      "slug": "basic-shirt",
      "sku": "BS-001",
      "short_description": "Kısa açıklama",
      "description": "Uzun açıklama",
      "base_price": 199.9,
      "base_stock": 10,
      "status": "active",
      "seo_title": "Basic Shirt",
      "seo_description": "SEO açıklaması",
      "media": [],
      "fields": [],
      "variation_attributes": [],
      "variations": []
    }
  ],
  "links": {},
  "meta": {}
}
```

#### Oluştur

`POST /admin/products`

#### Tekil getir

`GET /admin/products/{id}`

#### Güncelle

`PUT /admin/products/{id}`

`PATCH /admin/products/{id}`

#### Sil

`DELETE /admin/products/{id}`

#### Ürün payload yapısı

```json
{
  "product_type_id": 1,
  "name": "Basic Shirt",
  "slug": "basic-shirt",
  "sku": "BS-001",
  "short_description": "Kısa açıklama",
  "description": "Uzun açıklama",
  "base_price": 199.9,
  "base_stock": 10,
  "status": "active",
  "seo_title": "Basic Shirt",
  "seo_description": "SEO açıklaması",
  "field_values": {
    "1": "Cotton",
    "2": "Slim",
    "3": ["light", "breathable"]
  },
  "product_specific_fields": [
    {
      "id": 12,
      "key": "fit_note",
      "label": "Fit Note",
      "field_type": "input",
      "options": [],
      "is_required": true,
      "is_active": true,
      "is_interactive": true,
      "sort_order": 1,
      "value": "Oversize fit"
    }
  ],
  "option_groups": [
    {
      "name": "Size",
      "code": "size",
      "sort_order": 0,
      "values": [
        {
          "label": "M",
          "value": "m",
          "sort_order": 0
        },
        {
          "label": "L",
          "value": "l",
          "sort_order": 1
        }
      ]
    }
  ],
  "variations": [
    {
      "sku": "BS-001-M",
      "price": 209.9,
      "stock": 5,
      "is_active": true,
      "combination": [
        {
          "group_code": "size",
          "value": "m"
        }
      ]
    }
  ],
  "existing_media": [
    {
      "id": 1,
      "alt_text": "Basic Shirt",
      "sort_order": 0,
      "is_primary": true,
      "remove": false
    }
  ]
}
```

Ürün alanları için kurallar:

- `name`, `slug`, `base_price`, `base_stock`, `status` zorunludur.
- `status`: `draft`, `active`, `archived`
- `slug` benzersiz olmalıdır.
- `sku` doluysa benzersiz olmalıdır.
- `field_values` içindeki anahtarlar global alan şablonu kimlikleridir.
- `product_specific_fields` içindeki `id` sadece mevcut ürüne ait bir alanı güncellerken gönderilir.
- `checkbox` türündeki alanlar dizi değer alır.
- `select`, `radio` ve `checkbox` için geçersiz seçenek gönderilemez.
- Global alan anahtarları ile ürün bazlı alan anahtarları çakışamaz.

Varyasyon kuralları:

- `option_groups` içindeki `code` alanları benzersiz olmalıdır.
- Aynı grup içinde aynı `value` iki kez kullanılamaz.
- Her varyasyon, tanımlı her grup için bir seçim içermelidir.
- Aynı kombinasyon birden fazla kez oluşturulamaz.

Medya kuralları:

- Yeni görseller `images[]` olarak gönderilir.
- Mevcut görseller `existing_media` üzerinden güncellenir veya silinir.
- `remove=true` gönderilen medya kaydı silinir.

#### Ürün cevap yapısı

Tekil ürün cevabı:

```json
{
  "id": 1,
  "product_type_id": 1,
  "name": "Basic Shirt",
  "slug": "basic-shirt",
  "sku": "BS-001",
  "short_description": "Kısa açıklama",
  "description": "Uzun açıklama",
  "base_price": 199.9,
  "base_stock": 10,
  "status": "active",
  "seo_title": "Basic Shirt",
  "seo_description": "SEO açıklaması",
  "media": [
    {
      "id": 1,
      "url": "/storage/products/1/main.jpg",
      "alt_text": "Basic Shirt",
      "sort_order": 0,
      "is_primary": true
    }
  ],
  "fields": [
    {
      "template_id": 1,
      "scope": "global",
      "key": "material",
      "label": "Material",
      "type": "input",
      "options": [],
      "is_required": true,
      "is_active": true,
      "is_interactive": false,
      "value": "Cotton"
    },
    {
      "template_id": 12,
      "scope": "product",
      "key": "fit_note",
      "label": "Fit Note",
      "type": "input",
      "options": [],
      "is_required": true,
      "is_active": true,
      "is_interactive": true,
      "value": "Oversize fit"
    }
  ],
  "variation_attributes": [
    {
      "code": "size",
      "name": "Size",
      "values": [
        {
          "label": "M",
          "value": "m"
        }
      ]
    }
  ],
  "variations": [
    {
      "id": 1,
      "sku": "BS-001-M",
      "price": 209.9,
      "stock": 5,
      "is_active": true,
      "combination": {
        "size": {
          "label": "M",
          "value": "m"
        }
      }
    }
  ]
}
```

## Hata Cevapları

Doğrulama hatalarında Laravel standart `422` formatı döner:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": [
      "The name field is required."
    ]
  }
}
```

Yetkisiz erişimde:

```json
{
  "message": "Kimlik dogrulamasi gerekli."
}
```

Geçersiz giriş bilgisinde:

```json
{
  "message": "Yönetici giriş bilgileri hatalı."
}
```

## Rate Limit

- Public API: `120` istek / dakika
- Admin giriş: `5` istek / dakika
- Token ile korunan yönetim uç noktaları: `180` istek / dakika

## Cache

Cache kullanılan uç noktalar:

- `GET /products`
- `GET /products/{slug}`
- `GET /admin/field-templates`
- `GET /admin/varyasyon-gruplari`

İlgili create, update ve delete işlemlerinde bu cache kayıtları temizlenir.
