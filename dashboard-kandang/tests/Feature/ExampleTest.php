<?php

namespace Tests\Feature;

use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Belum ada data');
    }

    public function test_dashboard_shows_good_condition_for_ideal_readings(): void
    {
        Telemetry::create([
            'device_id' => 'coop-1',
            'temperature' => 25,
            'humidity' => 60,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Baik')
            ->assertSee('bg-emerald-50')
            ->assertSee('Suhu dan kelembapan berada dalam rentang ideal.');
    }

    public function test_dashboard_shows_caution_for_readings_outside_ideal_range(): void
    {
        Telemetry::create([
            'device_id' => 'coop-1',
            'temperature' => 31,
            'humidity' => 65,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Hati-hati')
            ->assertSee('bg-yellow-50')
            ->assertSee('di luar rentang ideal');
    }

    public function test_dashboard_shows_danger_for_readings_outside_safe_limits(): void
    {
        Telemetry::create([
            'device_id' => 'coop-1',
            'temperature' => 35,
            'humidity' => 60,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bahaya')
            ->assertSee('bg-red-50')
            ->assertSee('di luar batas aman');
    }

    public function test_dashboard_does_not_grade_stale_telemetry(): void
    {
        $telemetry = Telemetry::create([
            'device_id' => 'coop-1',
            'temperature' => 25,
            'humidity' => 60,
        ]);
        $telemetry->created_at = now()->subSeconds(91);
        $telemetry->save();

        $this->get('/')
            ->assertOk()
            ->assertSee('Data tidak terbaru')
            ->assertSee('Kondisi kandang saat ini belum dapat dipastikan.');
    }

    public function test_telemetry_can_be_retrieved_with_get(): void
    {
        $telemetry = Telemetry::create([
            'device_id' => 'coop-1',
            'temperature' => 28.5,
            'humidity' => 70,
        ]);

        $this->getJson('/api/telemetry')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $telemetry->id)
            ->assertJsonPath('data.0.device_id', 'coop-1');
    }

    public function test_telemetry_can_still_be_stored_with_post(): void
    {
        $this->postJson('/api/telemetry', [
            'device_id' => 'coop-1',
            'temperature' => 28.5,
            'humidity' => 70,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.device_id', 'coop-1');
    }

    public function test_dashboard_can_queue_a_sensor_read_for_the_device(): void
    {
        $this->postJson('/sensor/trigger')
            ->assertAccepted()
            ->assertJsonPath('success', true);

        $this->getJson('/api/device/ESP32-KANDANG-001/command')
            ->assertOk()
            ->assertJsonPath('command', 'trigger_sensor');

        $this->getJson('/api/device/ESP32-KANDANG-001/command')
            ->assertOk()
            ->assertJsonPath('command', null);
    }

    public function test_dashboard_can_toggle_temperature_and_gas_sensors(): void
    {
        $this->postJson('/sensor/temperature/state', ['enabled' => false])
            ->assertAccepted()
            ->assertJsonPath('sensor', 'temperature')
            ->assertJsonPath('enabled', false);

        $this->postJson('/sensor/gas/state', ['enabled' => false])
            ->assertAccepted()
            ->assertJsonPath('sensor', 'gas')
            ->assertJsonPath('enabled', false);

        $this->getJson('/api/device/ESP32-KANDANG-001/command')
            ->assertOk()
            ->assertJsonPath('sensors.temperature', false)
            ->assertJsonPath('sensors.gas', false);

        $this->getJson('/api/device/ESP32-KANDANG-001/status')
            ->assertOk()
            ->assertJsonPath('online', true)
            ->assertJsonPath('sensors.temperature', false)
            ->assertJsonPath('sensors.gas', false);
    }

    public function test_dashboard_can_control_the_fan_and_ventilator_as_a_pair(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Kontrol Kipas + Ventilator')
            ->assertSee('Manual ON')
            ->assertSee('Manual OFF');

        $this->postJson('/actuators/control', ['mode' => 'manual_on'])
            ->assertAccepted()
            ->assertJsonPath('mode', 'manual_on');

        $this->getJson('/api/device/ESP32-KANDANG-001/command')
            ->assertOk()
            ->assertJsonPath('actuator_command', 'manual_on')
            ->assertJsonPath('actuator_mode', 'manual_on');

        $this->postJson('/actuators/control', ['mode' => 'manual_off'])
            ->assertAccepted()
            ->assertJsonPath('mode', 'manual_off')
            ->assertJsonPath('message', 'Perintah mematikan kipas dan menutup ventilator dikirim. Jika gas berbahaya, keduanya tetap aktif.');

        $this->getJson('/api/device/ESP32-KANDANG-001/command')
            ->assertOk()
            ->assertJsonPath('actuator_command', 'manual_off')
            ->assertJsonPath('actuator_mode', 'manual_off');

        $this->postJson('/actuators/control', ['mode' => 'auto'])
            ->assertAccepted()
            ->assertJsonPath('mode', 'auto');

        $this->getJson('/api/device/ESP32-KANDANG-001/command')
            ->assertOk()
            ->assertJsonPath('actuator_command', 'auto')
            ->assertJsonPath('actuator_mode', 'auto');
    }
}
