<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;

class DeviceCommandController extends Controller
{
    public function poll(string $deviceId)
    {
        Cache::put(
            'device-last-seen:'.$deviceId,
            now()->timestamp,
            now()->addSeconds(90)
        );

        $command = Cache::pull('sensor-trigger:'.$deviceId)
            ? 'trigger_sensor'
            : null;

        return response()->json([
            'success' => true,
            'command' => $command,
            'sensors' => $this->sensorStates(),
        ]);
    }

    public function status(string $deviceId)
    {
        $lastSeen = Cache::get('device-last-seen:'.$deviceId);

        return response()->json([
            'success' => true,
            'online' => $lastSeen !== null && now()->timestamp - (int) $lastSeen <= 90,
            'sensors' => $this->sensorStates(),
        ]);
    }

    private function sensorStates(): array
    {
        return [
            'temperature' => (bool) Cache::get('sensor-enabled:temperature', true),
            'gas' => (bool) Cache::get('sensor-enabled:gas', true),
        ];
    }
}
