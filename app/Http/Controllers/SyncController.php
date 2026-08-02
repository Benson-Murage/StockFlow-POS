<?php

namespace App\Http\Controllers;

use App\Services\CheckoutService;
use App\Services\SyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    public function __construct(private SyncService $syncService, private CheckoutService $checkoutService) {}

    public function healthCheck()
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function fetch(Request $request)
    {
        $table = $request->query('table');

        return $this->syncService->fetch($request, $table);
    }

    public function push(Request $request)
    {
        $table = $request->query('table');

        return $this->syncService->push($request, $table);
    }
}