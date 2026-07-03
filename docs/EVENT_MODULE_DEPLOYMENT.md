# Wedding & Event Module — Deployment Guide

## Requirements

- PHP 8.2+, Laravel 12
- MySQL or SQLite
- Queue worker for guest imports and bulk QR generation
- HTTPS (required for camera-based QR scanner)

## Environment Variables

```env
QUEUE_CONNECTION=database
CACHE_STORE=database
# For production at scale:
# QUEUE_CONNECTION=redis
# CACHE_STORE=redis
# FILESYSTEM_DISK=s3
```

## Deployment Steps

1. **Install dependencies**
   ```bash
   composer install --no-dev
   npm ci && npm run build
   ```

2. **Run migrations**
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=RolePermissionSeeder
   ```

3. **Storage link**
   ```bash
   php artisan storage:link
   ```

4. **Start queue worker** (imports, QR batch jobs)
   ```bash
   php artisan queue:work --queue=default --tries=3 --timeout=600
   ```

5. **Optional: Redis for 10k+ guest events**
   - Set `CACHE_STORE=redis` and `QUEUE_CONNECTION=redis`
   - Check-in counter uses `Cache::increment` for live stats

## Invitation Links

Guests receive **short invite links** (~40 characters):

```
https://linkcard.co.tz/g/ABC23XYZ45
```

QR codes encode this short URL (not long signed URLs). Legacy long links (`/i/{slug}?...`) still work for backward compatibility.

Backfill short codes for existing guests:
```bash
php artisan events:backfill-invite-codes
```

## Performance Notes

- Guest import processes in queued job (500-row chunks internally)
- QR codes pre-generated and stored on disk (not generated at scan time)
- Scanner verify: single indexed lookup on `guest_qr_codes.token_hash`
- Composite indexes on `guests(event_id, phone)`, `scan_logs(event_id, scanned_at)`

## Security Checklist

- [ ] HTTPS enabled
- [ ] `APP_KEY` set and never rotated without re-issuing QR codes
- [ ] Scanner endpoint rate-limited (30/min per IP)
- [ ] Admin routes behind `auth` + `admin` middleware
- [ ] File uploads restricted to jpg/png/webp, max 5MB

## Load Testing

For 10,000 guests / 50 concurrent scanners, run load tests against:
- `POST /admin/events/{slug}/scanner/verify`
- Guest import with 10k row Excel file

Target: p95 verify latency < 200ms
