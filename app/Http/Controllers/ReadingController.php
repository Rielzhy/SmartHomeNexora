<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Reading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    private const TITIK = 120;

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['nullable', 'integer', 'exists:devices,id'],
            'suhu' => ['nullable', 'numeric', 'between:-40,125'],
            'lembap' => ['nullable', 'numeric', 'between:0,100'],
            'jarak' => ['nullable', 'numeric', 'between:0,1000'],
        ]);

        $reading = Reading::create([
            'device_id' => $data['device_id'] ?? null,
            'suhu' => $data['suhu'] ?? null,
            'lembap' => isset($data['lembap']) ? (int) round($data['lembap']) : null,
            'jarak' => $data['jarak'] ?? null,
        ]);

        if (! empty($data['device_id'])) {
            Device::find($data['device_id'])?->tandaiTerlihat();
        }

        if (random_int(1, 100) === 1) {
            Reading::where('created_at', '<', now()->subDays(max(1, (int) config('dashboard.readings_retention_days'))))->delete();
        }

        return response()->json(['id' => $reading->id], 201);
    }

    /** Rata-rata per rentang waktu, maksimal 120 titik, urut dari lama ke baru. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jam' => ['nullable', 'integer', 'between:1,168'],
            'device_id' => ['nullable', 'integer'],
        ]);

        $jam = (int) ($data['jam'] ?? 24);
        $mulai = now()->subHours($jam);
        $ukuran = max(1, intdiv($jam * 3600, self::TITIK));

        $baris = Reading::query()
            ->where('created_at', '>=', $mulai)
            ->when($data['device_id'] ?? null, fn ($q, $id) => $q->where('device_id', $id))
            ->orderBy('id')
            ->get(['suhu', 'lembap', 'jarak', 'created_at']);

        $kelompok = [];
        foreach ($baris as $r) {
            $kelompok[intdiv($r->created_at->getTimestamp() - $mulai->getTimestamp(), $ukuran)][] = $r;
        }

        $hasil = [];
        foreach ($kelompok as $i => $rs) {
            $rs = collect($rs);
            $avg = fn (string $k) => ($v = $rs->pluck($k)->filter(fn ($x) => $x !== null))->isEmpty() ? null : round($v->avg(), 1);
            $suhu = $rs->pluck('suhu')->filter(fn ($x) => $x !== null);

            $hasil[] = [
                'waktu' => $mulai->copy()->addSeconds($i * $ukuran)->toIso8601String(),
                'suhu' => $avg('suhu'),
                'suhu_maks' => $suhu->isEmpty() ? null : $suhu->max(),
                'lembap' => $avg('lembap'),
                'jarak' => $avg('jarak'),
            ];
        }

        return response()->json($hasil);
    }
}
