<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:80'],
            'ruangan' => ['nullable', 'string', 'max:80'],
            'ip' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9.-]+(:\d{1,5})?$/'],
            'batas_suhu' => ['nullable', 'numeric', 'between:20,100'],
            'batas_jarak' => ['nullable', 'integer', 'between:2,400'],
            'siaga' => ['nullable', 'boolean'],
        ];
    }

    public function index(): JsonResponse
    {
        return response()->json(Device::orderBy('id')->get()->map->toApi()->values());
    }

    public function store(Request $request): JsonResponse
    {
        if (Device::count() >= Device::MAKS) {
            return response()->json(['message' => 'Maksimal '.Device::MAKS.' perangkat.'], 422);
        }

        $data = $request->validate($this->aturan());
        $device = Device::create(array_filter($data, fn ($v) => $v !== null && $v !== ''));

        return response()->json($device->refresh()->toApi(), 201);
    }

    public function update(Request $request, Device $device): JsonResponse
    {
        $data = $request->validate($this->aturan());
        $device->update([
            'nama' => $data['nama'],
            'ruangan' => $data['ruangan'] ?? null,
            'ip' => ($data['ip'] ?? '') === '' ? null : $data['ip'],
            'batas_suhu' => $data['batas_suhu'] ?? $device->batas_suhu,
            'batas_jarak' => $data['batas_jarak'] ?? $device->batas_jarak,
            'siaga' => $data['siaga'] ?? $device->siaga,
        ]);

        return response()->json($device->refresh()->toApi());
    }

    public function destroy(Device $device): JsonResponse
    {
        $device->delete();

        return response()->json(['dihapus' => true]);
    }
}
