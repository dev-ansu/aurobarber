<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Services\TenantService;
use Illuminate\View\View;

class BarbershopDirectoryController extends Controller
{
    public function index(): View
    {
        app(TenantService::class)->switchToPublic();

        $todayKey = strtolower(now()->format('D'));
        $nowHi = now()->format('H:i');

        $barbershops = Barbershop::query()
            ->where('is_active', true)
            ->where('show_in_directory', true)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->where('slug', '!=', (string) config('demo.slug', 'demo'))
            ->orderBy('name')
            ->get()
            ->filter(fn (Barbershop $shop): bool => $shop->isLicenseActive())
            ->map(function (Barbershop $shop) use ($todayKey, $nowHi): array {
                $logoUrl = ! empty($shop->logo_url)
                    ? (str_starts_with($shop->logo_url, 'http') ? $shop->logo_url : asset('storage/'.$shop->logo_url))
                    : null;

                $openingHours = $shop->opening_hours ?? [];
                $openDays = $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
                $openStart = substr((string) ($openingHours['start_time'] ?? '08:00'), 0, 5);
                $openEnd = substr((string) ($openingHours['end_time'] ?? '19:30'), 0, 5);
                $isOpenNow = in_array($todayKey, $openDays, true) && $nowHi >= $openStart && $nowHi <= $openEnd;

                return [
                    'id' => (int) $shop->id,
                    'name' => (string) $shop->name,
                    'slug' => (string) $shop->slug,
                    'url' => route('barbershop.show', ['slug' => $shop->slug]),
                    'city' => (string) ($shop->city ?? ''),
                    'address' => (string) ($shop->address ?? ''),
                    'logoUrl' => $logoUrl,
                    'brandColor' => (string) ($shop->brand_color ?: '#d97706'),
                    'latitude' => $shop->latitude !== null ? (float) $shop->latitude : null,
                    'longitude' => $shop->longitude !== null ? (float) $shop->longitude : null,
                    'ratingAvg' => $shop->cached_rating_avg !== null ? round((float) $shop->cached_rating_avg, 1) : null,
                    'ratingCount' => (int) ($shop->cached_rating_count ?? 0),
                    'isOpenNow' => $isOpenNow,
                ];
            })
            ->values();

        $cities = $barbershops
            ->pluck('city')
            ->filter(fn (string $city): bool => trim($city) !== '')
            ->unique()
            ->sort()
            ->values();

        return view('public.barbershop-directory', [
            'barbershops' => $barbershops,
            'cities' => $cities,
        ]);
    }
}
