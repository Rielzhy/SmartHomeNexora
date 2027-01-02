<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    private function data(Request $request): array
    {
        $d = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'hubungan' => ['nullable', 'string', 'max:80'],
            'telegram_chat_id' => ['nullable', 'string', 'regex:/^-?\d{1,20}$/'],
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[0-9\s-]{8,20}$/'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $d['telegram_chat_id'] = ($d['telegram_chat_id'] ?? '') === '' ? null : $d['telegram_chat_id'];
        $d['whatsapp'] = Contact::normalWa($d['whatsapp'] ?? null);

        if ($d['telegram_chat_id'] === null && $d['whatsapp'] === null) {
            throw ValidationException::withMessages(['telegram_chat_id' => 'Isi Chat ID Telegram atau nomor WhatsApp.']);
        }

        return $d;
    }

    public function index(): JsonResponse
    {
        return response()->json(Contact::orderBy('id')->get()->map->toApi()->values());
    }

    public function store(Request $request): JsonResponse
    {
        if (Contact::count() >= Contact::MAKS) {
            return response()->json(['message' => 'Maksimal '.Contact::MAKS.' kontak.'], 422);
        }

        $d = $this->data($request);
        $d['aktif'] = $d['aktif'] ?? true;

        return response()->json(Contact::create($d)->refresh()->toApi(), 201);
    }

    public function update(Request $request, Contact $contact): JsonResponse
    {
        $d = $this->data($request);
        $d['aktif'] = $d['aktif'] ?? $contact->aktif;
        $contact->update($d);

        return response()->json($contact->refresh()->toApi());
    }

    public function destroy(Contact $contact): JsonResponse
    {
        $contact->delete();

        return response()->json(['dihapus' => true]);
    }
}
