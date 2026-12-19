<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Package extends Model
{
    use HasFactory;

    /**
     * Master pilihan kategori wisata utama.
     */
    public const MASTER_CATEGORIES = [
        'Wisata Bahari & Island Hopping',
        'Mountain Trekking & Sunrise',
        'Cultural, Heritage & City Tour',
    ];

    /**
     * Master pilihan tipe rute wilayah yang selaras dengan titik peta Jawa Timur.
     */
    public const ROUTE_TYPES = [
        'madakaripura' => 'Air Terjun Madakaripura (Probolinggo)',
        'bromo' => 'Gunung Bromo (Kawasan Bromo Tengger Semeru)',
        'ijen' => 'Kawah Ijen (Banyuwangi / Blue Fire)',
        'gili_ketapang' => 'Gili Ketapang (Probolinggo / Snorkeling)',
        'tumpak_sewu' => 'Air Terjun Tumpak Sewu (Lumajang / Pronojiwo)',
        'bahari' => 'Bahari (Karimunjawa / Jepara)',
        'gunung' => 'Gunung / Dataran Tinggi Lainnya (Dieng / dsb)',
        'heritage' => 'Heritage & Budaya (Jogja / Borobudur)',
    ];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'route_type',
        'duration',
        'price',
        'private_pricing',
        'tour_guide_fee',
        'image_url',
        'badge',
        'rating',
        'total_reviews',
        'description',
        'is_featured',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'private_pricing' => 'array',
        'tour_guide_fee' => 'integer',
        'rating' => 'float',
        'total_reviews' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function ($package) {
            if (empty($package->slug)) {
                $package->slug = Str::slug($package->name) . '-' . Str::random(5);
            }
        });
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class)->orderBy('day_number');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class)->orderBy('departure_date');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->where('is_hidden', false);
    }

    public function allReviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Paket yang masih layak tampil ke customer.
     *
     * Paket tanpa jadwal mendatang tetap tampil sebagai informasi paket.
     * Paket yang memiliki jadwal mendatang tetap tampil (baik armada belum ditentukan
     * maupun armada yang telah memiliki unit operasional aktif).
     */
    public function scopeVisibleToCustomer($query)
    {
        $today = now()->toDateString();

        return $query->where(function ($subQuery) use ($today) {
            $subQuery->whereDoesntHave('trips', function ($tripQuery) use ($today) {
                $tripQuery->where('status', '!=', 'cancelled')
                    ->whereDate('departure_date', '>=', $today);
            })->orWhereHas('trips', function ($tripQuery) use ($today) {
                $tripQuery->where('status', '!=', 'cancelled')
                    ->whereDate('departure_date', '>=', $today)
                    ->where(function ($vq) {
                        $vq->whereNull('vehicle_id')
                            ->orWhereHas('vehicle', fn ($vehicleQuery) => $vehicleQuery->whereHas('activeUnits'));
                    });
            });
        });
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    /**
     * Menghasilkan skema tier harga default Private Trip berjenjang turun
     * berdasarkan harga Sharing Trip (semakin sedikit pax semakin mahal,
     * semakin banyak pax semakin murah, dan selalu lebih tinggi dari Sharing).
     *
     * @return array<int, array{min_pax: int, max_pax: ?int, price: int}>
     */
    public static function defaultPrivatePriceTiers(int $sharingPrice): array
    {
        $base = max(0, $sharingPrice);

        if ($base === 0) {
            return [
                ['min_pax' => 1, 'max_pax' => 1, 'price' => 0],
                ['min_pax' => 2, 'max_pax' => 3, 'price' => 0],
                ['min_pax' => 4, 'max_pax' => 6, 'price' => 0],
                ['min_pax' => 7, 'max_pax' => null, 'price' => 0],
            ];
        }

        $roundThousand = static fn (float $value): int => (int) (round($value / 1000) * 1000);

        return [
            ['min_pax' => 1, 'max_pax' => 1, 'price' => max($base + 300000, $roundThousand($base * 2.20))],
            ['min_pax' => 2, 'max_pax' => 3, 'price' => max($base + 200000, $roundThousand($base * 1.75))],
            ['min_pax' => 4, 'max_pax' => 6, 'price' => max($base + 125000, $roundThousand($base * 1.45))],
            ['min_pax' => 7, 'max_pax' => null, 'price' => max($base + 50000, $roundThousand($base * 1.25))],
        ];
    }

    /**
     * Mengambil daftar tier harga Private Trip yang ternormalisasi dan terurut.
     *
     * @return array<int, array{min_pax: int, max_pax: ?int, price: int, label: string}>
     */
    public function getPrivatePriceTiers(): array
    {
        $raw = $this->private_pricing;
        $tiers = [];

        if (is_array($raw) && ! empty($raw)) {
            foreach ($raw as $tier) {
                if (! is_array($tier) || ! isset($tier['price'])) {
                    continue;
                }

                $minPax = max(1, (int) ($tier['min_pax'] ?? 1));
                $maxPaxRaw = $tier['max_pax'] ?? null;
                $maxPax = ($maxPaxRaw !== null && $maxPaxRaw !== '') ? max($minPax, (int) $maxPaxRaw) : null;
                $price = max(0, (int) $tier['price']);

                $tiers[] = [
                    'min_pax' => $minPax,
                    'max_pax' => $maxPax,
                    'price' => $price,
                ];
            }
        }

        if (empty($tiers)) {
            $tiers = self::defaultPrivatePriceTiers((int) $this->price);
        }

        usort($tiers, static fn (array $a, array $b): int => $a['min_pax'] <=> $b['min_pax']);

        return array_map(static function (array $tier): array {
            $label = $tier['max_pax'] === null
                ? "{$tier['min_pax']}+ Orang"
                : ($tier['min_pax'] === $tier['max_pax']
                    ? "{$tier['min_pax']} Orang"
                    : "{$tier['min_pax']}–{$tier['max_pax']} Orang");

            return [
                ...$tier,
                'label' => $label,
            ];
        }, $tiers);
    }

    /**
     * Mengambil harga per orang (pax) untuk Private Trip berdasarkan jumlah peserta.
     */
    public function getPrivatePricePerPax(int $pax): int
    {
        $safePax = max(1, $pax);
        $tiers = $this->getPrivatePriceTiers();

        foreach ($tiers as $tier) {
            if ($safePax >= $tier['min_pax'] && ($tier['max_pax'] === null || $safePax <= $tier['max_pax'])) {
                return (int) $tier['price'];
            }
        }

        $lastTier = end($tiers);

        return $lastTier ? (int) $lastTier['price'] : (int) $this->price;
    }

    /**
     * Mengambil biaya add-on Tour Guide untuk Private Trip.
     */
    public function getEffectiveTourGuideFee(): int
    {
        return max(0, (int) ($this->tour_guide_fee ?? 350000));
    }

    /**
     * Menghitung ringkasan harga otoritatif di server untuk Sharing maupun Private Trip.
     *
     * @return array{
     *     trip_type: string,
     *     pax: int,
     *     unit_price: int,
     *     package_subtotal: int,
     *     include_tour_guide: bool,
     *     tour_guide_fee: int,
     *     total_price: int,
     *     down_payment: int,
     *     remaining_payment: int
     * }
     */
    public function calculateBookingPricing(string $tripType, int $pax, bool $includeTourGuide = false): array
    {
        $normalizedType = $tripType === 'private' ? 'private' : 'sharing';
        $safePax = max(1, $pax);

        $unitPrice = $normalizedType === 'private'
            ? $this->getPrivatePricePerPax($safePax)
            : max(0, (int) $this->price);

        $packageSubtotal = $unitPrice * $safePax;
        $applyGuide = $normalizedType === 'private' && $includeTourGuide;
        $tourGuideFee = $applyGuide ? $this->getEffectiveTourGuideFee() : 0;

        $totalPrice = $packageSubtotal + $tourGuideFee;
        $downPayment = (int) round($totalPrice * 0.30);
        $remainingPayment = max(0, $totalPrice - $downPayment);

        return [
            'trip_type' => $normalizedType,
            'pax' => $safePax,
            'unit_price' => $unitPrice,
            'package_subtotal' => $packageSubtotal,
            'include_tour_guide' => $applyGuide,
            'tour_guide_fee' => $tourGuideFee,
            'total_price' => $totalPrice,
            'down_payment' => $downPayment,
            'remaining_payment' => $remainingPayment,
        ];
    }

    /**
     * Mengambil daftar master kategori wisata yang dikelola dan terdaftar di database.
     * Digunakan secara sinkron oleh panel Admin (tambah/edit paket) dan filter katalog Customer.
     *
     * @return array<int, string>
     */
    public static function getAvailableCategories(): array
    {
        $dbCategories = static::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->all();

        return array_values(array_unique(array_merge(self::MASTER_CATEGORIES, $dbCategories)));
    }

    /**
     * Menghitung format teks durasi perjalanan otomatis berdasarkan jumlah hari itinerary.
     * Aturan:
     * - 1 Hari: "1 Hari" (One-Day Trip tanpa malam)
     * - 2 Hari: "2 Hari 1 Malam"
     * - 3 Hari: "3 Hari 2 Malam"
     * - N Hari: "N Hari (N - 1) Malam"
     */
    public static function calculateDurationFromDays(int $days): string
    {
        if ($days <= 1) {
            return '1 Hari';
        }

        $nights = $days - 1;
        return "{$days} Hari {$nights} Malam";
    }

    /**
     * Menghitung durasi perjalanan dalam jumlah hari.
     * Contoh: "3 Hari 2 Malam" => 3, "2 Hari 1 Malam" => 2, "Midnight (1 Hari)" => 1.
     */
    public function durationInDays(): int
    {
        if (!empty($this->duration)) {
            if (preg_match('/(\d+)\s*(?:hari|day|d)/i', $this->duration, $matches)) {
                return max(1, (int) $matches[1]);
            }
        }

        $itineraryCount = $this->relationLoaded('itineraries')
            ? $this->itineraries->count()
            : $this->itineraries()->count();

        if ($itineraryCount > 0) {
            return $itineraryCount;
        }

        return 1;
    }

    /**
     * Label rute wilayah yang mudah dibaca.
     */
    public function getRouteTypeLabelAttribute(): string
    {
        return self::ROUTE_TYPES[$this->route_type] ?? ucfirst((string) $this->route_type);
    }

    /**
     * Memeriksa apakah paket wisata ini cocok dengan salah satu dari 5 destinasi peta Jawa Timur:
     * 'madakaripura', 'bromo', 'ijen', 'gili_ketapang', 'tumpak_sewu'.
     *
     * Prioritas kecocokan:
     * 1. route_type eksplisit yang dipilih admin
     * 2. Kompatibilitas data lama/seeder: route_type 'gunung' yang mengandung kata kunci pada teks
     * 3. Kata kunci destinasi pada nama, kategori, deskripsi, atau slug paket
     */
    public function matchesMapDestination(string $destinationKey): bool
    {
        $key = strtolower(trim($destinationKey));
        $route = strtolower((string) $this->route_type);
        $text = strtolower($this->name . ' ' . $this->category . ' ' . $this->description . ' ' . $this->slug);

        return match ($key) {
            'madakaripura' => $route === 'madakaripura'
                || in_array($route, ['air_terjun_madakaripura', 'air-terjun-madakaripura'])
                || str_contains($text, 'madakaripura'),

            'bromo' => $route === 'bromo'
                || in_array($route, ['gunung_bromo', 'gunung-bromo'])
                || ($route === 'gunung' && str_contains($text, 'bromo'))
                || str_contains($text, 'bromo'),

            'ijen' => $route === 'ijen'
                || in_array($route, ['kawah_ijen', 'kawah-ijen'])
                || ($route === 'gunung' && str_contains($text, 'ijen'))
                || str_contains($text, 'ijen'),

            'gili_ketapang' => $route === 'gili_ketapang'
                || in_array($route, ['gili-ketapang', 'giliketapang'])
                || str_contains($text, 'gili ketapang')
                || str_contains($text, 'giliketapang')
                || str_contains($text, 'ketapang'),

            'tumpak_sewu' => $route === 'tumpak_sewu'
                || in_array($route, ['tumpaksewu', 'air_terjun', 'air-terjun', 'air_terjun_tumpak_sewu'])
                || str_contains($text, 'tumpak sewu')
                || str_contains($text, 'tumpaksewu')
                || str_contains($text, 'sewu'),

            default => false,
        };
    }
}
