<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    use HasFactory;

    /**
     * Status booking yang masih menahan kursi trip.
     */
    public const SEAT_HOLDING_STATUSES = ['pending', 'confirmed', 'completed', 'refund_requested'];

    public const PRIVATE_SCHEDULE_PENDING = 'pending_discussion';
    public const PRIVATE_SCHEDULE_APPROVED = 'approved';

    public const PRIVATE_SCHEDULE_STATUS_LABELS = [
        self::PRIVATE_SCHEDULE_PENDING => 'Belum ACC / Perlu Diskusi Jadwal',
        self::PRIVATE_SCHEDULE_APPROVED => 'ACC (Jadwal Disetujui)',
    ];

    protected $fillable = [
        'booking_code',
        'user_id',
        'trip_id',
        'package_id',
        'trip_type',
        'private_departure_date',
        'private_return_date',
        'include_tour_guide',
        'tour_guide_fee',
        'unit_price',

        // Data Armada
        'vehicle_id',
        'vehicle_unit_id',
        'driver_name',
        'rental_date',
        'duration',
        'rental_option',
        'rate',
        'down_payment',
        'delivery_method',
        'identity_file_path',

        // Data customer dan booking
        'customer_name',
        'customer_email',
        'customer_phone',
        'pax',
        'participants',
        'selected_armada',
        'pickup_location',
        'pickup_details',
        'total_price',
        'payment_method',
        'payment_status',
        'booking_status',
        'notes',
        'checked_in_at',
        'checked_in_by',
        'private_schedule_status',
        'private_schedule_notes',
        'private_schedule_reviewed_at',
        'private_schedule_reviewed_by',
    ];

    protected $casts = [
        'pax' => 'integer',
        'participants' => 'array',
        'total_price' => 'integer',
        'down_payment' => 'integer',
        'rate' => 'integer',
        'duration' => 'integer',
        'rental_date' => 'date',
        'private_departure_date' => 'date',
        'private_return_date' => 'date',
        'include_tour_guide' => 'boolean',
        'tour_guide_fee' => 'integer',
        'unit_price' => 'integer',
        'checked_in_at' => 'datetime',
        'private_schedule_reviewed_at' => 'datetime',
    ];

    /**
     * Mengambil daftar seluruh peserta rombongan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getParticipantsListAttribute(): array
    {
        if (!empty($this->participants) && is_array($this->participants)) {
            return $this->participants;
        }

        return [
            [
                'name' => $this->customer_name,
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
                'is_lead' => true,
            ],
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function vehicleUnit(): BelongsTo
    {
        return $this->belongsTo(VehicleUnit::class);
    }

    /**
     * Unit yang menempel pada booking: unit langsung (sewa) atau unit trip (paket).
     */
    public function getAssignedVehicleUnitAttribute(): ?VehicleUnit
    {
        if ($this->vehicle_unit_id) {
            return $this->vehicleUnit;
        }

        return $this->trip?->vehicleUnit;
    }

    /**
     * Plat hanya boleh terlihat customer setelah DP/lunas berhasil.
     */
    public function getRevealedPlateAttribute(): ?string
    {
        if (! in_array($this->payment_status, ['partial', 'paid'], true)) {
            return null;
        }

        if (in_array($this->booking_status, ['cancelled', 'canceled', 'refunded'], true)) {
            return null;
        }

        $refundStatus = strtolower((string) ($this->refund?->status ?? ''));

        if (in_array($refundStatus, ['approved', 'refunded', 'completed', 'processed'], true)) {
            return null;
        }

        return $this->assigned_vehicle_unit?->plate_number;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function isPrivateTrip(): bool
    {
        return $this->trip_type === 'private';
    }

    public function isPrivateScheduleApproved(): bool
    {
        return $this->isPrivateTrip() && $this->private_schedule_status === self::PRIVATE_SCHEDULE_APPROVED;
    }

    public function isBlockedByPrivateScheduleApproval(): bool
    {
        return $this->isPrivateTrip() && ! $this->isPrivateScheduleApproved();
    }

    public function getPrivateScheduleStatusLabelAttribute(): string
    {
        $status = $this->private_schedule_status ?: self::PRIVATE_SCHEDULE_PENDING;

        return self::PRIVATE_SCHEDULE_STATUS_LABELS[$status] ?? self::PRIVATE_SCHEDULE_STATUS_LABELS[self::PRIVATE_SCHEDULE_PENDING];
    }

    public function scheduleReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'private_schedule_reviewed_by');
    }

    public function whatsappDiscussionUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->customer_phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        $dep = $this->private_departure_date?->translatedFormat('d F Y') ?? '-';
        $ret = $this->private_return_date?->translatedFormat('d F Y') ?? '-';
        $packageName = $this->package?->name ?? 'Private Trip';
        $message = "Halo {$this->customer_name}, kami dari tim D'Java Tour & Travel terkait pengajuan Private Trip \"{$packageName}\" ({$this->booking_code}) untuk jadwal {$dep} s/d {$ret}. Kami ingin berdiskusi mengenai kecocokan waktu keberangkatan.";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    public function getTripTypeLabelAttribute(): string
    {
        if (! $this->package_id && ($this->vehicle_id || $this->rental_date)) {
            return 'Sewa Armada';
        }

        return $this->isPrivateTrip() ? 'Private Trip' : 'Sharing Trip';
    }

    public function getTravelDepartureDateAttribute()
    {
        return $this->trip?->departure_date ?? $this->private_departure_date ?? $this->rental_date;
    }

    public function getTravelReturnDateAttribute()
    {
        if ($this->trip?->return_date) {
            return $this->trip->return_date;
        }

        if ($this->private_return_date) {
            return $this->private_return_date;
        }

        if ($this->rental_date && ($this->duration ?? 1) > 1) {
            return $this->rental_date->copy()->addDays($this->duration - 1);
        }

        return null;
    }

    public function getTravelEndDateAttribute(): ?Carbon
    {
        $endDate = $this->travel_return_date ?? $this->travel_departure_date;

        if (! $endDate) {
            return null;
        }

        return Carbon::parse($endDate)->setTimezone('Asia/Jakarta')->startOfDay();
    }

    /**
     * Ulasan hanya dibuka setelah tanggal kepulangan perjalanan benar-benar berakhir (H+1 WIB).
     */
    public function hasTravelEnded(): bool
    {
        $endDate = $this->travel_end_date;

        if (! $endDate) {
            return false;
        }

        return Carbon::today('Asia/Jakarta')->gt($endDate);
    }

    /**
     * Tanggal pembukaan pembayaran pelunasan (H-3 keberangkatan WIB).
     */
    public function getPelunasanOpensAtAttribute(): ?Carbon
    {
        $depDate = $this->travel_departure_date;

        if (! $depDate) {
            return null;
        }

        return Carbon::parse($depDate)
            ->setTimezone('Asia/Jakarta')
            ->startOfDay()
            ->subDays(3);
    }

    /**
     * Pelunasan hanya dibuka mulai H-3 sebelum tanggal keberangkatan / sewa.
     */
    public function canPayPelunasan(): bool
    {
        $opensAt = $this->pelunasan_opens_at;

        if (! $opensAt) {
            return true;
        }

        return Carbon::today('Asia/Jakarta')->gte($opensAt);
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class)->latestOfMany();
    }

    public function getIsCheckedInAttribute(): bool
    {
        return $this->checked_in_at !== null;
    }

    /**
     * Check-in hanya untuk booking yang sudah terkonfirmasi dan sudah membayar (DP/lunas).
     */
    public function getCanCheckInAttribute(): bool
    {
        return in_array($this->booking_status, ['confirmed', 'completed'], true)
            && in_array($this->payment_status, ['partial', 'paid'], true);
    }

    public function getFormattedTotalPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->total_price, 0, ',', '.');
    }
}
