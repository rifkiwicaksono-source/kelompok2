<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;

class DeviceCommandController extends Controller
{
    public function poll(string $deviceId)
    {
        $command = Cache::pull('sensor-trigger:'.$deviceId)
            ? 'trigger_sensor'
            : null;

        return response()->json([
            'success' => true,
            'command' => $command,
        ]);
    }
}
