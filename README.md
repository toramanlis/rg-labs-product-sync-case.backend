# Veri Senkronizasyon Sistemi

## Genel Bakış

## Kurulum

### Gereksinimler

### Adımlar

## Çalıştırma

### Backend

### Queue Worker

### Cron/Scheduler Setup

### Frontend

## Teknik Kararlar ve Gerekçeleri

### Hash Calculation Stratejisi

#### Hangi Alanlar Hash'e Dahil

#### Hash Algoritması Seçimi

### Job Uniqueness Implementasyonu

#### Çözüm Yaklaşımı

#### WithoutOverlapping Middleware Kullanımı

#### Cache Key Stratejisi

#### TTL ve Expiration

### Delta Sync (Hash-based) Implementasyonu

#### Change Detection Mekanizması

#### Yeni Ürün Tespiti

#### Güncellenen Ürün Tespiti

#### Silinen Ürün Tespiti (Soft Delete)

### Rate Limiting & Throttling

#### Cache-based Tracking

#### Request Delay Hesaplama

## API Dokümantasyonu

### POST /api/sync/trigger

### GET /api/sync/status

### GET /api/sync/history

### GET /api/sync/failed-jobs

### POST /api/sync/retry/{jobId}

### GET /api/products

### GET /api/health

## Test Stratejisi

### Test Senaryoları

#### Hash Calculation Doğruluğu

#### Delta Sync Senaryoları

#### Rate Limiting Testleri

## Configuration

### Environment Variables

### Provider Configuration

### Sync Configuration

## Bonus Özellikler

### Docker Setup (Gelecek)

## Troubleshooting

### Yaygın Sorunlar

### Debug Adımları

## Katkıda Bulunma
