<?php

namespace App\Models;

use App\Services\BeemSmsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventMc extends Model
{
    protected $fillable = [
        'event_id',
        'name',
        'tag',
        'description',
        'photo_path',
        'instagram',
        'facebook',
        'whatsapp',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = collect($parts)
            ->filter()
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        return $letters !== '' ? $letters : 'MC';
    }

    public function instagramUrl(): ?string
    {
        return $this->profileUrl($this->instagram, 'instagram.com');
    }

    public function facebookUrl(): ?string
    {
        return $this->profileUrl($this->facebook, 'facebook.com');
    }

    public function whatsappUrl(): ?string
    {
        $value = trim((string) $this->whatsapp);

        if ($value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }

        $normalized = app(BeemSmsService::class)->normalizePhone($value);
        if ($normalized) {
            return 'https://wa.me/'.$normalized;
        }

        $digits = preg_replace('/\D+/', '', $value) ?: '';

        return $digits !== '' ? 'https://wa.me/'.$digits : null;
    }

    /**
     * @return list<array{platform: string, label: string, url: string}>
     */
    public function socialLinks(): array
    {
        $links = [];

        if ($url = $this->instagramUrl()) {
            $links[] = ['platform' => 'instagram', 'label' => 'Instagram', 'url' => $url];
        }
        if ($url = $this->facebookUrl()) {
            $links[] = ['platform' => 'facebook', 'label' => 'Facebook', 'url' => $url];
        }
        if ($url = $this->whatsappUrl()) {
            $links[] = ['platform' => 'whatsapp', 'label' => 'WhatsApp', 'url' => $url];
        }

        return $links;
    }

    protected function profileUrl(?string $value, string $host): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }

        $value = ltrim($value, '@/');
        $value = preg_replace('#^(www\.)?'.preg_quote($host, '#').'/#i', '', $value) ?? $value;
        $value = ltrim($value, '/');

        if ($value === '') {
            return null;
        }

        return 'https://www.'.$host.'/'.$value;
    }
}
