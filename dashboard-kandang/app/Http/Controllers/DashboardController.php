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
        $sensorStates = [
            'temperature' => (bool) Cache::get('sensor-enabled:temperature', true),
            'gas' => (bool) Cache::get('sensor-enabled:gas', true),
        ];
        $actuatorMode = Cache::get('actuator-mode:'.self::DEVICE_ID, 'auto');
        $lastSeen = Cache::get('device-last-seen:'.self::DEVICE_ID);
        $isOnline = ($lastSeen !== null && now()->timestamp - (int) $lastSeen <= 90)
            || ($latestTelemetry && $latestTelemetry->created_at->gt(now()->subSeconds(90)));
        $telemetryIsFresh = $latestTelemetry
            && $latestTelemetry->created_at->gt(now()->subSeconds(90));

        $totalTelemetry = Telemetry::count();

        $condition = [
            'level' => 'unknown',
            'label' => 'Belum ada data',
            'description' => 'Belum ada data sensor untuk menilai kondisi kandang.',
        ];

        if (! $sensorStates['temperature']) {
            $condition = [
                'level' => 'unknown',
                'label' => 'Sensor suhu nonaktif',
                'description' => 'Aktifkan sensor suhu untuk menilai kondisi kandang.',
            ];
        } elseif ($latestTelemetry && ! $telemetryIsFresh) {
            $condition = [
                'level' => 'unknown',
                'label' => 'Data tidak terbaru',
                'description' => 'Data terakhir lebih dari 90 detik. Kondisi kandang saat ini belum dapat dipastikan.',
            ];
        } elseif ($latestTelemetry && $telemetryIsFresh) {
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
        } elseif ($latestTelemetry) {
            $condition = [
                'level' => 'unknown',
                'label' => 'Data tidak terbaru',
                'description' => 'Data terakhir lebih dari 90 detik. Kondisi kandang saat ini belum dapat dipastikan.',
            ];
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
            'sensorStates',
            'actuatorMode',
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

    public function updateSensorState(Request $request, string $sensor)
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);
        $enabled = $request->boolean('enabled');

        Cache::forever('sensor-enabled:'.$sensor, $enabled);

        $sensorName = $sensor === 'temperature' ? 'Sensor suhu' : 'Sensor gas';

        return response()->json([
            'success' => true,
            'sensor' => $sensor,
            'enabled' => $enabled,
            'message' => $sensorName.' '.($enabled ? 'diaktifkan' : 'dinonaktifkan').'. Perangkat menerapkan perubahan saat terhubung.',
        ], 202);
    }

    public function controlActuators(Request $request)
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:auto,manual_on,manual_off'],
        ]);
        $mode = $validated['mode'];

        Cache::forever('actuator-mode:'.self::DEVICE_ID, $mode);
        Cache::put(
            'actuator-command:'.self::DEVICE_ID,
            $mode,
            now()->addMinutes(5)
        );

        $message = match ($mode) {
            'auto' => 'Perintah mode otomatis dikirim.',
            'manual_on' => 'Perintah menyalakan kipas dan membuka ventilator dikirim. Bahaya gas tetap memaksa keduanya aktif.',
            'manual_off' => 'Perintah mematikan kipas dan menutup ventilator dikirim. Jika gas berbahaya, keduanya tetap aktif.',
        };

        return response()->json([
            'success' => true,
            'mode' => $mode,
            'message' => $message,
        ], 202);
    }
}
