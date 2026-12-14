<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Itinerary;
use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPackageController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('category');
        $routeType = $request->query('route_type');
        $search = $request->query('search');

        $packages = Package::with(['itineraries', 'trips'])
            ->when($category, fn($q) => $q->where('category', $category))
            ->when($routeType, fn($q) => $q->where('route_type', $routeType))
            ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10);

        return view('admin.packages.index', compact('packages', 'category', 'routeType', 'search'));
    }

    public function featured(): View
    {
        $featuredPackages = Package::with(['itineraries', 'trips'])
            ->where('is_featured', true)
            ->latest()
            ->get();

        $availablePackages = Package::where('is_featured', false)->get();

        return view('admin.packages.featured', compact('featuredPackages', 'availablePackages'));
    }

    public function create(): View
    {
        $categories = Package::getAvailableCategories();
        $routeTypes = Package::ROUTE_TYPES;
        return view('admin.packages.create', compact('categories', 'routeTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedRouteTypes = implode(',', array_keys(Package::ROUTE_TYPES));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'route_type' => ['required', 'string', "in:{$allowedRouteTypes}"],
            'duration' => ['nullable', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:0'],
            'tour_guide_fee' => ['nullable', 'integer', 'min:0'],
            'private_pricing' => ['nullable', 'array'],
            'private_pricing.*.min_pax' => ['required_with:private_pricing', 'integer', 'min:1', 'max:50'],
            'private_pricing.*.max_pax' => ['nullable', 'integer', 'min:1', 'max:100'],
            'private_pricing.*.price' => ['required_with:private_pricing', 'integer', 'min:0'],
            'badge' => ['nullable', 'string', 'max:80'],
            'image_url' => ['nullable', 'url'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'itineraries' => ['nullable', 'array'],
            'itineraries.*.title' => ['required_with:itineraries', 'string'],
            'itineraries.*.description' => ['nullable', 'string'],
        ]);

        $validated['tour_guide_fee'] = array_key_exists('tour_guide_fee', $validated) && $validated['tour_guide_fee'] !== null
            ? (int) $validated['tour_guide_fee']
            : 350000;

        if ($request->has('private_pricing')) {
            $validated['private_pricing'] = $this->validateAndNormalizePrivatePricing(
                $request->input('private_pricing'),
                (int) $validated['price']
            );
        } else {
            unset($validated['private_pricing']);
        }

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(4);
        unset($validated['image']);

        $uploadedImageUrl = $this->storeUploadedImage($request);
        $validated['image_url'] = $uploadedImageUrl ?? ($validated['image_url'] ?? null);

        $itinerariesData = $request->input('itineraries', []);
        $validItineraries = is_array($itinerariesData)
            ? array_values(array_filter($itinerariesData, fn($it) => !empty($it['title'])))
            : [];
        $dayCount = max(1, count($validItineraries));
        $validated['duration'] = Package::calculateDurationFromDays($dayCount);

        $package = Package::create($validated);

        if (!empty($validItineraries)) {
            foreach ($validItineraries as $idx => $it) {
                Itinerary::create([
                    'package_id' => $package->id,
                    'day_number' => $idx + 1,
                    'title' => $it['title'],
                    'description' => $it['description'] ?? '',
                ]);
            }
        }

        return redirect()->route('admin.packages.index')
            ->with('success', "Paket wisata '{$package->name}' berhasil ditambahkan ke katalog.");
    }

    public function show(Package $package): View
    {
        $package->load([
            'itineraries' => fn($q) => $q->orderBy('day_number'),
            'trips' => fn($q) => $q->orderBy('departure_date'),
            'reviews' => fn($q) => $q->latest(),
        ]);

        return view('admin.packages.show', compact('package'));
    }

    public function edit(Package $package): View
    {
        $package->load(['itineraries' => fn($q) => $q->orderBy('day_number')]);
        $categories = Package::getAvailableCategories();
        $routeTypes = Package::ROUTE_TYPES;
        return view('admin.packages.edit', compact('package', 'categories', 'routeTypes'));
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $allowedRouteTypes = implode(',', array_keys(Package::ROUTE_TYPES));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'route_type' => ['required', 'string', "in:{$allowedRouteTypes}"],
            'duration' => ['nullable', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:0'],
            'tour_guide_fee' => ['nullable', 'integer', 'min:0'],
            'private_pricing' => ['nullable', 'array'],
            'private_pricing.*.min_pax' => ['required_with:private_pricing', 'integer', 'min:1', 'max:50'],
            'private_pricing.*.max_pax' => ['nullable', 'integer', 'min:1', 'max:100'],
            'private_pricing.*.price' => ['required_with:private_pricing', 'integer', 'min:0'],
            'badge' => ['nullable', 'string', 'max:80'],
            'image_url' => ['nullable', 'url'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'itineraries' => ['nullable', 'array'],
            'itineraries.*.title' => ['required_with:itineraries', 'string'],
            'itineraries.*.description' => ['nullable', 'string'],
        ]);

        $validated['tour_guide_fee'] = array_key_exists('tour_guide_fee', $validated) && $validated['tour_guide_fee'] !== null
            ? (int) $validated['tour_guide_fee']
            : $package->getEffectiveTourGuideFee();

        if ($request->has('private_pricing')) {
            $validated['private_pricing'] = $this->validateAndNormalizePrivatePricing(
                $request->input('private_pricing'),
                (int) $validated['price']
            );
        } else {
            unset($validated['private_pricing']);
        }

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active'] = $request->boolean('is_active');
        unset($validated['image']);

        $uploadedImageUrl = $this->storeUploadedImage($request);
        $newImageUrl = $uploadedImageUrl ?? ($validated['image_url'] ?? null);

        if ($newImageUrl !== $package->image_url) {
            $this->deleteStoredImage($package->image_url);
        }

        $validated['image_url'] = $newImageUrl;
        $itinerariesData = $validated['itineraries'] ?? null;
        unset($validated['itineraries']);

        if ($request->has('itineraries')) {
            $validItineraries = is_array($itinerariesData)
                ? array_values(array_filter($itinerariesData, fn($it) => !empty($it['title'])))
                : [];
            $dayCount = max(1, count($validItineraries));
            $validated['duration'] = Package::calculateDurationFromDays($dayCount);
        }

        DB::transaction(function () use ($package, $validated, $itinerariesData, $request) {
            $package->update($validated);

            if ($request->has('itineraries')) {
                $package->itineraries()->delete();
                if (!empty($itinerariesData) && is_array($itinerariesData)) {
                    $day = 1;
                    foreach ($itinerariesData as $it) {
                        if (!empty($it['title'])) {
                            Itinerary::create([
                                'package_id' => $package->id,
                                'day_number' => $day++,
                                'title' => $it['title'],
                                'description' => $it['description'] ?? '',
                            ]);
                        }
                    }
                }
            }
        });

        return redirect()->route('admin.packages.index')
            ->with('success', "Paket wisata '{$package->name}' dan susunan itinerary berhasil diperbarui.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->bookings()->exists()) {
            return redirect()
                ->route('admin.packages.index')
                ->with(
                    'error',
                    "Paket '{$package->name}' tidak dapat dihapus karena sudah memiliki riwayat booking. Nonaktifkan paket ini sebagai gantinya."
                );
        }

        $name = $package->name;
        $imageUrl = $package->image_url;

        $package->delete();

        $this->deleteStoredImage($imageUrl);

        return redirect()->route('admin.packages.index')
            ->with('success', "Paket '{$name}' telah dihapus dari sistem.");
    }

    public function toggleFeatured(Request $request, Package $package): JsonResponse|RedirectResponse
    {
        $package->is_featured = !$package->is_featured;
        $package->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_featured' => $package->is_featured,
                'message' => $package->is_featured
                    ? "Paket '{$package->name}' kini berstatus Rekomendasi Utama (Featured) di beranda customer."
                    : "Paket '{$package->name}' ditarik dari Rekomendasi Utama.",
            ]);
        }

        return back()->with('success', "Status Rekomendasi Utama paket '{$package->name}' berhasil diubah.");
    }

    public function toggleStatus(Request $request, Package $package): JsonResponse|RedirectResponse
    {
        $package->is_active = !$package->is_active;
        $package->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => $package->is_active,
                'message' => $package->is_active
                    ? "Paket '{$package->name}' telah diaktifkan."
                    : "Paket '{$package->name}' telah dinonaktifkan.",
            ]);
        }

        return back()->with('success', "Status aktif paket '{$package->name}' diperbarui.");
    }

    private function storeUploadedImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('packages', 'public');

        if (! is_string($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    private function deleteStoredImage(?string $imageUrl): void
    {
        if (blank($imageUrl)) {
            return;
        }

        $urlPath = parse_url($imageUrl, PHP_URL_PATH);

        if (is_string($urlPath) && Str::startsWith($urlPath, '/storage/')) {
            $imageHost = parse_url($imageUrl, PHP_URL_HOST);
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($imageHost && $appHost && $imageHost !== $appHost) {
                return;
            }

            $relativePath = ltrim(Str::after($urlPath, '/storage/'), '/');
        } elseif (! Str::startsWith($imageUrl, ['http://', 'https://'])) {
            $relativePath = ltrim($imageUrl, '/');
        } else {
            return;
        }

        if (
            $relativePath === ''
            || ! Str::startsWith($relativePath, 'packages/')
            || Str::contains($relativePath, '..')
        ) {
            return;
        }

        Storage::disk('public')->delete($relativePath);
    }

    /**
     * Memvalidasi aturan skema harga berjenjang Private Trip dan menormalisasi urutannya.
     *
     * @param  array<int, array<string, mixed>>|null  $rawTiers
     * @return array<int, array{min_pax: int, max_pax: ?int, price: int}>|null
     */
    private function validateAndNormalizePrivatePricing(?array $rawTiers, int $sharingPrice): ?array
    {
        if (empty($rawTiers)) {
            return null;
        }

        $tiers = [];
        foreach ($rawTiers as $tier) {
            if (! is_array($tier)) {
                continue;
            }
            $minPax = max(1, (int) ($tier['min_pax'] ?? 1));
            $maxPaxRaw = $tier['max_pax'] ?? null;
            $maxPax = ($maxPaxRaw !== null && $maxPaxRaw !== '') ? (int) $maxPaxRaw : null;

            if ($maxPax !== null && $maxPax < $minPax) {
                throw ValidationException::withMessages([
                    'private_pricing' => "Maksimal pax ({$maxPax}) tidak boleh lebih kecil dari minimal pax ({$minPax}).",
                ]);
            }

            $tiers[] = [
                'min_pax' => $minPax,
                'max_pax' => $maxPax,
                'price' => max(0, (int) ($tier['price'] ?? 0)),
            ];
        }

        if (empty($tiers)) {
            return null;
        }

        usort($tiers, static fn (array $a, array $b): int => $a['min_pax'] <=> $b['min_pax']);

        $prevPrice = null;
        foreach ($tiers as $tier) {
            $label = $tier['max_pax'] === null
                ? "{$tier['min_pax']}+ Orang"
                : ($tier['min_pax'] === $tier['max_pax'] ? "{$tier['min_pax']} Orang" : "{$tier['min_pax']}-{$tier['max_pax']} Orang");

            if ($sharingPrice > 0 && $tier['price'] <= $sharingPrice) {
                throw ValidationException::withMessages([
                    'private_pricing' => "Harga Private Trip untuk {$label} (Rp " . number_format($tier['price'], 0, ',', '.') . ') harus lebih mahal daripada harga Sharing Trip (Rp ' . number_format($sharingPrice, 0, ',', '.') . ').',
                ]);
            }

            if ($prevPrice !== null && $tier['price'] >= $prevPrice) {
                throw ValidationException::withMessages([
                    'private_pricing' => "Harga Private Trip untuk {$label} harus lebih murah dibandingkan tier jumlah peserta yang lebih sedikit (berbanding terbalik dengan jumlah pax).",
                ]);
            }

            $prevPrice = $tier['price'];
        }

        return $tiers;
    }
}
