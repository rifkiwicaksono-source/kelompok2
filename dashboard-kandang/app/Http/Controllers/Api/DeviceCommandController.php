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
        $actuatorCommand = Cache::pull('actuator-command:'.$deviceId);

        return response()->json([
            'success' => true,
            'command' => $command,
            'actuator_command' => $actuatorCommand,
            'actuator_mode' => Cache::get('actuator-mode:'.$deviceId, 'auto'),
            'sensors' => $this->sensorStates(),
        ]);
    }

    public function status(string $deviceId)
    {
        $lastSeen = Cache::get('device-last-seen:'.$deviceId);

        return response()->json([
            'success' => true,
            'online' => $lastSeen !== null && now()->timestamp - (int) $lastSeen <= 90,
            'actuator_mode' => Cache::get('actuator-mode:'.$deviceId, 'auto'),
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
