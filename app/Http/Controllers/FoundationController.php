<?php

namespace App\Http\Controllers;

use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Serves the Phase 4 foundational entry page, database health probe, and local UI showcase.
 */
final class FoundationController extends Controller
{
    public function __construct(
        private readonly ServerClockInterface $clock,
    ) {}

    public function landing(): View
    {
        return view('public.landing', [
            'utcNow' => $this->clock->nowUtc()->format('Y-m-d H:i:s').' UTC',
        ]);
    }

    public function technicalRequirements(): View
    {
        return view('public.technical-requirements');
    }

    public function privacy(): View
    {
        return view('public.legal', ['activeTab' => 'privacy']);
    }

    public function terms(): View
    {
        return view('public.legal', ['activeTab' => 'terms']);
    }

    public function health(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');

            return response()->json([
                'status' => 'ok',
                'database' => 'connected',
                'driver' => config('database.default'),
                'utc_now' => $this->clock->nowUtc()->format('Y-m-d\TH:i:s\Z'),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'degraded',
                'database' => 'unavailable',
                'utc_now' => $this->clock->nowUtc()->format('Y-m-d\TH:i:s\Z'),
            ], 503);
        }
    }

    public function uiKit(): View
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return view('public.ui-kit');
    }
}
