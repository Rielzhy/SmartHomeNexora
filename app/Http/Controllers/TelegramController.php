<?php

namespace App\Http\Controllers;

use App\Services\TelegramNotifier;
use Illuminate\Http\JsonResponse;

class TelegramController extends Controller
{
    public function test(TelegramNotifier $telegram): JsonResponse
    {
        return response()->json(['hasil' => $telegram->test()]);
    }
}
