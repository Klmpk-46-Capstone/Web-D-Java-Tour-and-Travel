<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    /**
     * Kategori armada yang dipakai pada filter katalog.
     */
    public const CATEGORIES = [
        'mpv' => 'MPV Keluarga',
        'premium' => 'Premium & Hybrid',
        'minibus' => 'Minibus Rombongan',
    ];

    public const CATEGORIES_EN = [
        'mpv' => 'Family MPV',
        'premium' => 'Premium & Hybrid',
        'minibus' => 'Group Minibus',
    ];

    /**
     * Label kategori sesuai bahasa aktif.
     *
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return app()->getLocale() === 'en'
            ? self::CATEGORIES_EN
            : self::CATEGORIES;
    }

    protected $fillable = [
        'name',
        'slug',
        'category',
        'image_path',
        'description',
        'badge',
        'seats',
        'luggage_capacity',
        'transmission',
        'price_per_day',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'luggage_capacity' => 'integer',
            'price_per_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the vehicle photo: absolute URLs are used as-is,
     * relative paths are served from the public storage disk.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $path = $this->image_path;

            if (blank($path)) {
                return null;
            }

            if (Str::startsWith($path, ['http://', 'https://'])) {
                return $path;
            }

            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk('public');

            return $disk->url(ltrim($path, '/'));
        });
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::categoryOptions()[$this->category] ?? (app()->getLocale() === 'en' ? 'Vehicle' : 'Armada')
        );
    }

    public function getFormattedPriceAttribute(): string
    {
        return $this->formatRupiah((float) $this->price_per_day);
    }

    /**
     * Opsi sewa unit armada (selalu termasuk supir).
     * Harga satu-satunya adalah price_per_day.
     *
     * @return array<int, array{key: string, label: string, price: int, description: string}>
     */
    public function rentalOptions(): array
    {
        $withDriver = $this->price_per_day;

        $options = [];

        $isEnglish = app()->getLocale() === 'en';

        if ($withDriver) {
            $options[] = [
                'key' => 'with_driver',
                'label' => $isEnglish ? 'With Driver' : 'Dengan Supir',
                'price' => (int) $withDriver,
                'description' => $isEnglish
                    ? 'Includes a professional driver for your entire travel route.'
                    : 'Termasuk driver profesional untuk seluruh rute perjalanan Anda.',
            ];
        }

        return $options;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(VehicleUnit::class);
    }

    public function activeUnits(): HasMany
    {
        return $this->units()->where('status', VehicleUnit::STATUS_ACTIVE);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)
            ->where('is_approved', true)
            ->where('is_hidden', false);
    }

    public function getRatingAttribute(): float
    {
        if ($this->relationLoaded('reviews')) {
            return $this->reviews->isNotEmpty()
                ? round((float) $this->reviews->avg('rating'), 2)
                : 5.0;
        }

        if (array_key_exists('reviews_avg_rating', $this->attributes)) {
            $avg = $this->attributes['reviews_avg_rating'];

            return $avg !== null ? round((float) $avg, 2) : 5.0;
        }

        $avg = $this->reviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 2) : 5.0;
    }

    public function getTotalReviewsAttribute(): int
    {
        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }

        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) ($this->attributes['reviews_count'] ?? 0);
        }

        return (int) $this->reviews()->count();
    }

    /**
     * Format nominal rupiah sesuai bahasa aktif.
     */
    private function formatRupiah(float $amount): string
    {
        return app()->getLocale() === 'en'
            ? 'Rp ' . number_format($amount, 0, '.', ',')
            : 'Rp ' . number_format($amount, 0, ',', '.');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
