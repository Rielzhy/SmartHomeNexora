<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Event;
use App\Services\TelegramNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(Event::STATUSES)],
            'limit' => ['nullable', 'integer', 'between:1,500'],
        ]);

        $events = Event::query()
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->limit($data['limit'] ?? 200)
            ->get();

        return response()->json($events->map->toApi()->values());
    }

    public function store(Request $request, TelegramNotifier $telegram): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Event::STATUSES)],
            'suhu' => ['nullable', 'numeric', 'between:-40,125'],
            'lembap' => ['nullable', 'numeric', 'between:0,100'],
            'jarak' => ['nullable', 'numeric', 'between:0,1000'],
            'device_id' => ['nullable', 'integer', 'exists:devices,id'],
        ]);

        $event = Event::create([
            'device_id' => $data['device_id'] ?? null,
            'status' => $data['status'],
            'suhu' => $data['suhu'] ?? null,
            'lembap' => isset($data['lembap']) ? (int) round($data['lembap']) : null,
            'jarak' => $data['jarak'] ?? null,
        ]);

        if ($event->device_id) {
            Device::find($event->device_id)?->tandaiTerlihat();
        }

        $event->load('device');
        $hasil = $event->isAlarm() ? $telegram->alarm($event) : TelegramNotifier::TIDAK_PERLU;

        // Sesekali bersihkan riwayat lama agar tabel tidak membengkak.
        if (random_int(1, 100) === 1) {
            Event::where('created_at', '<', now()->subDays(max(1, (int) config('dashboard.retention_days'))))->delete();
        }

        return response()->json(['id' => $event->id, 'telegram' => $hasil], 201);
    }

    public function destroy(): JsonResponse
    {
        return response()->json(['dihapus' => Event::query()->delete()]);
    }
}
