<?php

namespace App\Http\Controllers;

use App\Models\Telemetry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    private const DEVICE_ID = 'ESP32-KANDANG-001';

    public function index()
    {
        $latestTelemetry = Telemetry::latest()->first();
        $isOnline = $latestTelemetry
            && $latestTelemetry->created_at->gt(now()->subSeconds(90));

        $totalTelemetry = Telemetry::count();

        $condition = [
            'level' => 'unknown',
            'label' => $latestTelemetry ? 'Data tidak terbaru' : 'Belum ada data',
            'description' => $latestTelemetry
                ? 'Data terakhir lebih dari 90 detik. Kondisi kandang saat ini belum dapat dipastikan.'
                : 'Belum ada data sensor untuk menilai kondisi kandang.',
        ];

        if ($isOnline) {
            $temperature = (float) $latestTelemetry->temperature;
            $humidity = (float) $latestTelemetry->humidity;

            if ($temperature < 18 || $temperature > 34 || $humidity < 40 || $humidity > 80) {
                $condition = [
                    'level' => 'danger',
                    'label' => 'Bahaya',
                    'description' => 'Suhu atau kelembapan berada di luar batas aman. Segera periksa kondisi kandang.',
                ];
            } elseif ($temperature < 20 || $temperature > 30 || $humidity < 50 || $humidity > 70) {
                $condition = [
                    'level' => 'caution',
                    'label' => 'Hati-hati',
                    'description' => 'Suhu atau kelembapan di luar rentang ideal. Pantau kondisi kandang.',
                ];
            } else {
                $condition = [
                    'level' => 'good',
                    'label' => 'Baik',
                    'description' => 'Suhu dan kelembapan berada dalam rentang ideal.',
                ];
            }
        }

        $history = Telemetry::latest()
            ->paginate(10);

        $chartHistory = Telemetry::latest()
            ->take(20)
            ->get()
            ->reverse()
            ->values();

        return view('dashboard', compact(
            'latestTelemetry',
            'isOnline',
            'condition',
            'totalTelemetry',
            'history',
            'chartHistory'
        ));
    }

    public function triggerSensor(Request $request)
    {
        Cache::put(
            'sensor-trigger:'.self::DEVICE_ID,
            true,
            now()->addMinutes(5)
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Perintah membaca sensor sudah diantrekan.',
            ], 202);
        }

        return back()->with('status', 'Perintah membaca sensor sudah diantrekan.');
    }
}
