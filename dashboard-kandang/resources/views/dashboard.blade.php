<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Coop Monitoring</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-slate-50 text-slate-800 antialiased">

    @php
        $labels = $history->map(fn($item) => $item->created_at->format('H:i:s'));
        $temperatures = $history->pluck('temperature');
        $humidities = $history->pluck('humidity');
    @endphp

    <div class="min-h-screen md:flex">

        <!-- Sidebar -->
        <aside class="w-full md:w-64 bg-slate-950 text-white md:min-h-screen p-6">
            <div class="flex items-center gap-3 mb-10">
                <div class="w-11 h-11 rounded-xl bg-emerald-500 flex items-center justify-center font-bold text-xl">
                    SC
                </div>
                <div>
                    <h1 class="font-bold text-lg">Smart Coop</h1>
                    <p class="text-xs text-slate-400">Monitoring System</p>
                </div>
            </div>

            <p class="text-xs uppercase tracking-wider text-slate-500 mb-3">
                Main Menu
            </p>

            <nav class="space-y-2">
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl bg-emerald-500 text-white font-medium">
                    <span>▦</span> Dashboard
                </a>

                <a href="#monitoring"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800">
                    <span>◉</span> Monitoring
                </a>

                <a href="#history"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800">
                    <span>◷</span> Riwayat Data
                </a>
            </nav>

            <div class="mt-12 rounded-2xl bg-slate-900 p-4">
                <p class="text-sm font-semibold">IoT Device</p>
                <p class="text-xs text-slate-400 mt-1">ESP32 Development Board</p>
                <div class="flex items-center gap-2 mt-4 text-sm">
                    <span id="sidebar-device-dot"
                        class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-emerald-400' : 'bg-red-400' }}"></span>
                    <span id="sidebar-device-status">{{ $isOnline ? 'Device Online' : 'Device Offline' }}</span>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 min-w-0 p-5 md:p-8">

            <!-- Header -->
            <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
                <div>
                    <p class="text-sm text-slate-500">Overview / Dashboard</p>
                    <h2 class="text-2xl md:text-3xl font-bold mt-1">Dashboard Monitoring</h2>
                    <p class="text-sm text-slate-500 mt-1">
                        Pantau kondisi lingkungan kandang secara real-time.
                    </p>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm shadow-sm">
                    <span class="text-slate-400">Device ID</span>
                    <p class="font-semibold mt-1">ESP32-KANDANG-001</p>
                </div>
            </header>

            <!-- Status Banner -->
            <section
                class="bg-white border border-slate-200 rounded-2xl p-5 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm">
                <div>
                    <p class="text-sm text-slate-500">Device Connection</p>
                    <h3 id="device-connection-heading" class="text-lg font-bold mt-1">
                        {{ $isOnline ? 'Perangkat Terhubung' : 'Perangkat Tidak Terhubung' }}
                    </h3>
                    <p class="text-sm text-slate-500 mt-1">
                        Terakhir menerima data:
                        <span id="latest-received-at">
                            {{ $latestTelemetry?->created_at?->format('d M Y, H:i:s') ?? 'Belum ada data' }}
                        </span>
                    </p>
                </div>

                <div class="flex flex-col sm:items-end gap-3">
                    <span
                        id="device-connection-badge"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold w-fit
                    {{ $isOnline ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                        <span id="device-connection-dot"
                            class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                        <span id="device-connection-label">{{ $isOnline ? 'ONLINE' : 'OFFLINE' }}</span>
                    </span>
                    <form id="sensor-trigger-form" action="{{ route('dashboard.sensor.trigger') }}" method="POST">
                        @csrf
                        <button type="submit" id="sensor-trigger-button"
                            class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-60">
                            Baca Sensor Sekarang
                        </button>
                    </form>
                    <p id="sensor-trigger-status" class="text-xs text-slate-500 sm:text-right" role="status"
                        aria-live="polite">{{ session('status') }}</p>
                </div>
            </section>

            <!-- Sensor Controls -->
            <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-lg font-bold">Kontrol Sensor</h3>
                    <p class="mt-1 text-sm text-slate-500">Aktifkan atau nonaktifkan pembacaan sensor dari dashboard.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="font-semibold">Sensor Suhu (DHT22)</h4>
                            <span data-sensor-status="temperature"
                                @class([
                                    'rounded-full px-3 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $sensorStates['temperature'],
                                    'bg-slate-100 text-slate-700' => ! $sensorStates['temperature'],
                                ])>
                                {{ $sensorStates['temperature'] ? 'AKTIF' : 'NONAKTIF' }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-slate-500">
                            Jika nonaktif, pembacaan suhu berhenti dan kipas tidak lagi dikendalikan berdasarkan suhu.
                        </p>
                        <button type="button" data-sensor-toggle="temperature"
                            data-enabled="{{ $sensorStates['temperature'] ? 'true' : 'false' }}"
                            data-url="{{ route('dashboard.sensor.state', 'temperature') }}"
                            class="mt-4 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:cursor-wait disabled:opacity-60">
                            {{ $sensorStates['temperature'] ? 'Matikan sensor suhu' : 'Aktifkan sensor suhu' }}
                        </button>
                    </article>

                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="font-semibold">Sensor Gas (MQ2)</h4>
                            <span data-sensor-status="gas"
                                @class([
                                    'rounded-full px-3 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $sensorStates['gas'],
                                    'bg-slate-100 text-slate-700' => ! $sensorStates['gas'],
                                ])>
                                {{ $sensorStates['gas'] ? 'AKTIF' : 'NONAKTIF' }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-slate-500">
                            Jika nonaktif, deteksi gas serta alarm LED dan buzzer tidak berjalan.
                        </p>
                        <button type="button" data-sensor-toggle="gas"
                            data-enabled="{{ $sensorStates['gas'] ? 'true' : 'false' }}"
                            data-url="{{ route('dashboard.sensor.state', 'gas') }}"
                            class="mt-4 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:cursor-wait disabled:opacity-60">
                            {{ $sensorStates['gas'] ? 'Matikan sensor gas' : 'Aktifkan sensor gas' }}
                        </button>
                    </article>
                </div>
                <p id="sensor-control-status" class="mt-4 text-sm text-slate-600" role="status" aria-live="polite"></p>
            </section>

            <!-- Paired Actuator Controls -->
            <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-lg font-bold">Kontrol Kipas + Ventilator</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Kipas dan ventilator dikendalikan bersamaan. Mode otomatis mengikuti kondisi suhu.
                    </p>
                    <p class="mt-2 text-sm font-medium text-red-700">
                        Peringatan gas berbahaya tetap memaksa kipas ON dan ventilator OPEN, termasuk pada mode Manual OFF.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="button" data-actuator-mode="auto"
                        data-url="{{ route('dashboard.actuators.control') }}" aria-pressed="{{ $actuatorMode === 'auto' ? 'true' : 'false' }}"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        Otomatis
                    </button>
                    <button type="button" data-actuator-mode="manual_on"
                        data-url="{{ route('dashboard.actuators.control') }}" aria-pressed="{{ $actuatorMode === 'manual_on' ? 'true' : 'false' }}"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        Manual ON
                    </button>
                    <button type="button" data-actuator-mode="manual_off"
                        data-url="{{ route('dashboard.actuators.control') }}" aria-pressed="{{ $actuatorMode === 'manual_off' ? 'true' : 'false' }}"
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        Manual OFF
                    </button>
                </div>
                <p id="actuator-mode-state" class="mt-3 text-sm text-slate-600">
                    Perintah dashboard terakhir: {{ strtoupper(str_replace('_', ' ', $actuatorMode)) }}
                </p>
                <p id="actuator-control-status" class="mt-1 text-sm text-slate-500" role="status" aria-live="polite"></p>
            </section>

            <!-- Coop Condition -->
            <section id="condition-card"
                @class([
                    'mb-6 rounded-2xl border p-5 shadow-sm',
                    'border-emerald-200 bg-emerald-50' => $condition['level'] === 'good',
                    'border-yellow-300 bg-yellow-50' => $condition['level'] === 'caution',
                    'border-red-200 bg-red-50' => $condition['level'] === 'danger',
                    'border-slate-200 bg-white' => $condition['level'] === 'unknown',
                ])>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600">Kondisi Kandang</p>
                        <h3 id="condition-label" class="mt-1 text-xl font-bold"
                            @class([
                                'text-emerald-700' => $condition['level'] === 'good',
                                'text-yellow-800' => $condition['level'] === 'caution',
                                'text-red-700' => $condition['level'] === 'danger',
                                'text-slate-600' => $condition['level'] === 'unknown',
                            ])>
                            {{ $condition['label'] }}
                        </h3>
                        <p id="condition-description" class="mt-1 text-sm text-slate-600">{{ $condition['description'] }}</p>
                    </div>
                    <span id="condition-badge"
                        @class([
                            'w-fit rounded-full px-4 py-2 text-sm font-semibold',
                            'bg-emerald-100 text-emerald-800' => $condition['level'] === 'good',
                            'bg-yellow-200 text-yellow-900' => $condition['level'] === 'caution',
                            'bg-red-100 text-red-800' => $condition['level'] === 'danger',
                            'bg-slate-100 text-slate-700' => $condition['level'] === 'unknown',
                        ])>
                        {{ $condition['label'] }}
                    </span>
                </div>
                <p class="mt-4 border-t border-slate-200/70 pt-3 text-xs text-slate-500">
                    Baik: 20–30°C dan 50–70% RH · Hati-hati: 18–&lt;20 atau &gt;30–34°C / 40–&lt;50 atau &gt;70–80% RH ·
                    Bahaya: di luar batas tersebut
                </p>
            </section>

            <!-- Summary Cards -->
            <section id="monitoring" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <div class="flex justify-between items-center">
                        <p class="text-sm text-slate-500">Temperature</p>
                        <span
                            class="w-10 h-10 rounded-xl bg-orange-50 text-orange-500 flex items-center justify-center text-xl">♨</span>
                    </div>
                    <h3 class="text-3xl font-bold mt-4">
                        <span id="temperature-value">{{ $latestTelemetry ? number_format($latestTelemetry->temperature, 1) : '--' }}</span>
                        <span class="text-base text-slate-400">°C</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-2">Suhu lingkungan kandang</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <div class="flex justify-between items-center">
                        <p class="text-sm text-slate-500">Humidity</p>
                        <span
                            class="w-10 h-10 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center text-xl">◉</span>
                    </div>
                    <h3 class="text-3xl font-bold mt-4">
                        <span id="humidity-value">{{ $latestTelemetry ? number_format($latestTelemetry->humidity, 1) : '--' }}</span>
                        <span class="text-base text-slate-400">%</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-2">Kelembapan lingkungan</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <div class="flex justify-between items-center">
                        <p class="text-sm text-slate-500">Device Status</p>
                        <span
                            class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">⌁</span>
                    </div>
                    <h3 id="device-status-value" class="text-2xl font-bold mt-4 {{ $isOnline ? 'text-emerald-600' : 'text-red-500' }}">
                        {{ $isOnline ? 'Online' : 'Offline' }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-2">Status berdasarkan data terakhir</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <div class="flex justify-between items-center">
                        <p class="text-sm text-slate-500">Total Records</p>
                        <span
                            class="w-10 h-10 rounded-xl bg-violet-50 text-violet-500 flex items-center justify-center text-xl">▤</span>
                    </div>
                    <h3 id="total-records" class="text-3xl font-bold mt-4">
                        {{ number_format($totalTelemetry) }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-2">Data tersimpan di database</p>
                </div>

            </section>

            <!-- Chart -->
            <section class="bg-white border border-slate-200 rounded-2xl p-5 md:p-6 shadow-sm mb-8">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-6">
                    <div>
                        <h3 class="font-bold text-lg">Sensor Analytics</h3>
                        <p class="text-sm text-slate-500">Riwayat perubahan suhu dan kelembapan</p>
                    </div>
                    <span class="text-xs text-slate-400">20 data terakhir · pembaruan otomatis</span>
                </div>

                <div class="h-72">
                    <canvas id="telemetryChart"></canvas>
                </div>
            </section>

            <!-- History Table -->
            <section id="history" class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 border-b border-slate-100">
                    <h3 class="font-bold text-lg">Recent Telemetry</h3>
                    <p class="text-sm text-slate-500 mt-1">Data sensor yang diterima sistem</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-slate-500">
                            <tr>
                                <th class="px-6 py-4 font-medium">No.</th>
                                <th class="px-6 py-4 font-medium">Device</th>
                                <th class="px-6 py-4 font-medium">Temperature</th>
                                <th class="px-6 py-4 font-medium">Humidity</th>
                                <th class="px-6 py-4 font-medium">Timestamp</th>
                            </tr>
                        </thead>

                        <tbody id="telemetry-history-body" data-current-page="{{ $history->currentPage() }}"
                            class="divide-y divide-slate-100">
                            @forelse($history as $index => $item)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 text-slate-400">
                                        {{ $history->firstItem() + $index }}
                                    </td>
                                    <td class="px-6 py-4 font-medium">
                                        {{ $item->device_id }}
                                    </td>
                                    <td class="px-6 py-4">
                                        {{ number_format($item->temperature, 1) }} °C
                                    </td>
                                    <td class="px-6 py-4">
                                        {{ number_format($item->humidity, 1) }} %
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">
                                        {{ $item->created_at->format('d M Y, H:i:s') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                        Belum ada data telemetry.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>


                    <div class="px-6 py-4 border-t border-slate-100">
                        {{ $history->links() }}
                    </div>

                </div>
            </section>

            <footer class="text-center text-xs text-slate-400 mt-8">
                Smart Coop Monitoring System · Laravel & ESP32
            </footer>

        </main>
    </div>

    <script>
        const sensorTriggerForm = document.getElementById('sensor-trigger-form');
        const sensorTriggerButton = document.getElementById('sensor-trigger-button');
        const sensorTriggerStatus = document.getElementById('sensor-trigger-status');
        const sensorControlStatus = document.getElementById('sensor-control-status');
        const sensorToggleButtons = document.querySelectorAll('[data-sensor-toggle]');
        const actuatorControlStatus = document.getElementById('actuator-control-status');
        const actuatorModeState = document.getElementById('actuator-mode-state');
        const actuatorModeButtons = document.querySelectorAll('[data-actuator-mode]');
        const csrfToken = sensorTriggerForm.querySelector('input[name="_token"]').value;
        let currentSensorStates = @json($sensorStates);
        let currentActuatorMode = @json($actuatorMode);

        actuatorModeButtons.forEach((button) => {
            button.addEventListener('click', async () => {
                actuatorModeButtons.forEach((control) => {
                    control.disabled = true;
                });
                actuatorControlStatus.textContent = 'Mengirim perintah ke perangkat...';

                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ mode: button.dataset.actuatorMode })
                    });
                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Perintah aktuator gagal dikirim.');
                    }

                    currentActuatorMode = result.mode;
                    updateActuatorControls(currentActuatorMode);
                    actuatorControlStatus.textContent = result.message;
                    refreshDashboardTelemetry();
                } catch (error) {
                    actuatorControlStatus.textContent =
                        error.message || 'Perintah aktuator gagal dikirim.';
                } finally {
                    actuatorModeButtons.forEach((control) => {
                        control.disabled = false;
                    });
                }
            });
        });

        sensorToggleButtons.forEach((button) => {
            button.addEventListener('click', async () => {
                const sensor = button.dataset.sensorToggle;
                const enabled = button.dataset.enabled !== 'true';
                button.disabled = true;
                sensorControlStatus.textContent = 'Menyimpan perintah sensor...';

                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ enabled })
                    });
                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Status sensor gagal diubah.');
                    }

                    currentSensorStates[sensor] = result.enabled;
                    updateSensorControls(currentSensorStates);
                    sensorControlStatus.textContent = result.message;
                } catch (error) {
                    sensorControlStatus.textContent = error.message || 'Status sensor gagal diubah.';
                } finally {
                    button.disabled = false;
                }
            });
        });

        sensorTriggerForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            sensorTriggerButton.disabled = true;
            sensorTriggerStatus.textContent = 'Mengirim perintah ke perangkat...';

            try {
                const response = await fetch(sensorTriggerForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Perintah gagal dikirim.');
                }

                sensorTriggerStatus.textContent =
                    `${result.message} Pastikan simulasi Wokwi aktif.`;
                refreshDashboardTelemetry();
            } catch (error) {
                sensorTriggerStatus.textContent = error.message || 'Perintah gagal dikirim.';
            } finally {
                sensorTriggerButton.disabled = false;
            }
        });

        const labels = @json($chartHistory->map(fn($item) => $item->created_at->format('H:i:s')));

        const temperatures = @json($chartHistory->pluck('temperature'));
        const humidities = @json($chartHistory->pluck('humidity'));

        const telemetryChart = new Chart(document.getElementById('telemetryChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                        label: 'Temperature (°C)',
                        data: temperatures,
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.08)',
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Humidity (%)',
                        data: humidities,
                        borderColor: '#0ea5e9',
                        backgroundColor: 'rgba(14, 165, 233, 0.08)',
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Temperature (°C)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Humidity (%)'
                        },
                        grid: {
                            drawOnChartArea: false
                        },
                        min: 0,
                        max: 100
                    }
                }
            }
        });

        const conditionStyles = {
            good: {
                card: 'border-emerald-200 bg-emerald-50',
                label: 'text-emerald-700',
                badge: 'bg-emerald-100 text-emerald-800'
            },
            caution: {
                card: 'border-yellow-300 bg-yellow-50',
                label: 'text-yellow-800',
                badge: 'bg-yellow-200 text-yellow-900'
            },
            danger: {
                card: 'border-red-200 bg-red-50',
                label: 'text-red-700',
                badge: 'bg-red-100 text-red-800'
            },
            unknown: {
                card: 'border-slate-200 bg-white',
                label: 'text-slate-600',
                badge: 'bg-slate-100 text-slate-700'
            }
        };

        const dashboardElements = {
            sidebarDot: document.getElementById('sidebar-device-dot'),
            sidebarStatus: document.getElementById('sidebar-device-status'),
            connectionHeading: document.getElementById('device-connection-heading'),
            connectionBadge: document.getElementById('device-connection-badge'),
            connectionDot: document.getElementById('device-connection-dot'),
            connectionLabel: document.getElementById('device-connection-label'),
            latestReceivedAt: document.getElementById('latest-received-at'),
            conditionCard: document.getElementById('condition-card'),
            conditionLabel: document.getElementById('condition-label'),
            conditionDescription: document.getElementById('condition-description'),
            conditionBadge: document.getElementById('condition-badge'),
            temperature: document.getElementById('temperature-value'),
            humidity: document.getElementById('humidity-value'),
            deviceStatus: document.getElementById('device-status-value'),
            totalRecords: document.getElementById('total-records'),
            historyBody: document.getElementById('telemetry-history-body')
        };
        dashboardElements.sensorControlStatus = sensorControlStatus;

        function formatTimestamp(timestamp) {
            const date = new Date(timestamp);

            return Number.isNaN(date.getTime())
                ? 'Belum ada data'
                : new Intl.DateTimeFormat('id-ID', {
                    dateStyle: 'medium',
                    timeStyle: 'medium'
                }).format(date);
        }

        function evaluateCondition(telemetry, sensorStates) {
            if (!sensorStates.temperature) {
                return {
                    level: 'unknown',
                    label: 'Sensor suhu nonaktif',
                    description: 'Aktifkan sensor suhu untuk menilai kondisi kandang.'
                };
            }

            if (!telemetry) {
                return {
                    level: 'unknown',
                    label: 'Belum ada data',
                    description: 'Belum ada data sensor untuk menilai kondisi kandang.'
                };
            }

            const timestamp = Date.parse(telemetry.created_at);
            const isOnline = Number.isFinite(timestamp) && Date.now() - timestamp <= 90000;

            if (!isOnline) {
                return {
                    level: 'unknown',
                    label: 'Data tidak terbaru',
                    description: 'Data terakhir lebih dari 90 detik. Kondisi kandang saat ini belum dapat dipastikan.'
                };
            }

            const temperature = Number(telemetry.temperature);
            const humidity = Number(telemetry.humidity);

            if (!Number.isFinite(temperature) || !Number.isFinite(humidity)) {
                return {
                    level: 'unknown',
                    label: 'Data tidak valid',
                    description: 'Pembacaan sensor tidak dapat digunakan untuk menilai kondisi kandang.'
                };
            }

            if (temperature < 18 || temperature > 34 || humidity < 40 || humidity > 80) {
                return {
                    level: 'danger',
                    label: 'Bahaya',
                    description: 'Suhu atau kelembapan berada di luar batas aman. Segera periksa kondisi kandang.'
                };
            }

            if (temperature < 20 || temperature > 30 || humidity < 50 || humidity > 70) {
                return {
                    level: 'caution',
                    label: 'Hati-hati',
                    description: 'Suhu atau kelembapan di luar rentang ideal. Pantau kondisi kandang.'
                };
            }

            return {
                level: 'good',
                label: 'Baik',
                description: 'Suhu dan kelembapan berada dalam rentang ideal.'
            };
        }

        function updateCondition(condition) {
            const styles = conditionStyles[condition.level] || conditionStyles.unknown;

            dashboardElements.conditionCard.className =
                `mb-6 rounded-2xl border p-5 shadow-sm ${styles.card}`;
            dashboardElements.conditionLabel.className = `mt-1 text-xl font-bold ${styles.label}`;
            dashboardElements.conditionBadge.className =
                `w-fit rounded-full px-4 py-2 text-sm font-semibold ${styles.badge}`;
            dashboardElements.conditionLabel.textContent = condition.label;
            dashboardElements.conditionBadge.textContent = condition.label;
            dashboardElements.conditionDescription.textContent = condition.description;
        }

        function updateSensorControls(states) {
            sensorToggleButtons.forEach((button) => {
                const sensor = button.dataset.sensorToggle;
                const enabled = Boolean(states[sensor]);
                const status = document.querySelector(`[data-sensor-status="${sensor}"]`);
                const sensorName = sensor === 'temperature' ? 'sensor suhu' : 'sensor gas';

                button.dataset.enabled = String(enabled);
                button.setAttribute('aria-pressed', String(enabled));
                button.textContent = enabled
                    ? `Matikan ${sensorName}`
                    : `Aktifkan ${sensorName}`;
                button.className =
                    `mt-4 rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-60 ${
                        enabled ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700'
                    }`;
                status.className =
                    `rounded-full px-3 py-1 text-xs font-semibold ${
                        enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700'
                    }`;
                status.textContent = enabled ? 'AKTIF' : 'NONAKTIF';
            });
        }

        function updateActuatorControls(mode) {
            const labels = {
                auto: 'Otomatis',
                manual_on: 'Manual ON — kipas menyala, ventilator terbuka',
                manual_off: 'Manual OFF — kipas mati, ventilator tertutup'
            };
            const activeStyles = {
                auto: 'bg-blue-600 hover:bg-blue-700',
                manual_on: 'bg-emerald-600 hover:bg-emerald-700',
                manual_off: 'bg-slate-700 hover:bg-slate-800'
            };

            actuatorModeButtons.forEach((button) => {
                const active = button.dataset.actuatorMode === mode;
                button.setAttribute('aria-pressed', String(active));
                button.className =
                    `rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-60 ${
                        active
                            ? activeStyles[mode]
                            : 'bg-slate-900 hover:bg-slate-700'
                    }`;
            });

            actuatorModeState.textContent =
                `Perintah dashboard terakhir: ${labels[mode] || 'Otomatis'}`;
        }

        function updateConnection(isOnline, timestamp) {
            dashboardElements.sidebarDot.className =
                `w-2 h-2 rounded-full ${isOnline ? 'bg-emerald-400' : 'bg-red-400'}`;
            dashboardElements.sidebarStatus.textContent =
                isOnline ? 'Device Online' : 'Device Offline';
            dashboardElements.connectionHeading.textContent =
                isOnline ? 'Perangkat Terhubung' : 'Perangkat Tidak Terhubung';
            dashboardElements.connectionBadge.className =
                `inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold w-fit ${
                    isOnline ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'
                }`;
            dashboardElements.connectionDot.className =
                `w-2 h-2 rounded-full ${isOnline ? 'bg-emerald-500' : 'bg-red-500'}`;
            dashboardElements.connectionLabel.textContent = isOnline ? 'ONLINE' : 'OFFLINE';
            dashboardElements.deviceStatus.className =
                `text-2xl font-bold mt-4 ${isOnline ? 'text-emerald-600' : 'text-red-500'}`;
            dashboardElements.deviceStatus.textContent = isOnline ? 'Online' : 'Offline';

            if (timestamp) {
                dashboardElements.latestReceivedAt.textContent = formatTimestamp(timestamp);
            } else if (!dashboardElements.latestReceivedAt.textContent.trim()) {
                dashboardElements.latestReceivedAt.textContent = 'Belum ada data';
            }
        }

        updateSensorControls(currentSensorStates);
        updateActuatorControls(currentActuatorMode);

        function updateHistory(records) {
            if (dashboardElements.historyBody.dataset.currentPage !== '1') {
                return;
            }

            dashboardElements.historyBody.replaceChildren();

            if (records.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.className = 'px-6 py-8 text-center text-slate-400';
                cell.textContent = 'Belum ada data telemetry.';
                row.appendChild(cell);
                dashboardElements.historyBody.appendChild(row);
                return;
            }

            records.slice(0, 10).forEach((item, index) => {
                const row = document.createElement('tr');
                row.className = 'hover:bg-slate-50';

                [
                    [String(index + 1), 'px-6 py-4 text-slate-400'],
                    [item.device_id, 'px-6 py-4 font-medium'],
                    [`${Number(item.temperature).toFixed(1)} °C`, 'px-6 py-4'],
                    [`${Number(item.humidity).toFixed(1)} %`, 'px-6 py-4'],
                    [formatTimestamp(item.created_at), 'px-6 py-4 text-slate-500']
                ].forEach(([value, className]) => {
                    const cell = document.createElement('td');
                    cell.className = className;
                    cell.textContent = value;
                    row.appendChild(cell);
                });

                dashboardElements.historyBody.appendChild(row);
            });
        }

        let isRefreshing = false;

        async function refreshDashboardTelemetry() {
            if (isRefreshing) {
                return;
            }

            isRefreshing = true;

            try {
                const [telemetryResponse, statusResponse] = await Promise.all([
                    fetch('/api/telemetry', {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    }),
                    fetch('/api/device/ESP32-KANDANG-001/status', {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    })
                ]);
                const [result, deviceStatus] = await Promise.all([
                    telemetryResponse.json(),
                    statusResponse.json()
                ]);

                if (!telemetryResponse.ok || !result.success || !Array.isArray(result.data)
                    || !statusResponse.ok || !deviceStatus.success || !deviceStatus.sensors
                    || typeof deviceStatus.actuator_mode !== 'string') {
                    throw new Error('API telemetry memberikan respons yang tidak valid.');
                }

                const latest = result.data[0] || null;
                currentSensorStates = deviceStatus.sensors;
                currentActuatorMode = deviceStatus.actuator_mode;
                const condition = evaluateCondition(latest, currentSensorStates);

                dashboardElements.totalRecords.textContent =
                    new Intl.NumberFormat('id-ID').format(result.total ?? result.data.length);
                dashboardElements.temperature.textContent =
                    latest ? Number(latest.temperature).toFixed(1) : '--';
                dashboardElements.humidity.textContent =
                    latest ? Number(latest.humidity).toFixed(1) : '--';

                updateConnection(deviceStatus.online, latest?.created_at);
                updateCondition(condition);
                updateSensorControls(currentSensorStates);
                updateActuatorControls(currentActuatorMode);
                updateHistory(result.data);

                const chartData = result.data.slice(0, 20).reverse();
                telemetryChart.data.labels = chartData.map((item) =>
                    new Date(item.created_at).toLocaleTimeString('id-ID')
                );
                telemetryChart.data.datasets[0].data =
                    chartData.map((item) => Number(item.temperature));
                telemetryChart.data.datasets[1].data =
                    chartData.map((item) => Number(item.humidity));
                telemetryChart.update('none');
            } catch (error) {
                console.error('Gagal memperbarui telemetry dashboard:', error);
                updateConnection(false, null);
                updateCondition({
                    level: 'unknown',
                    label: 'Koneksi terputus',
                    description: 'Dashboard tidak dapat mengambil data sensor dari API.'
                });
            } finally {
                isRefreshing = false;
            }
        }

        refreshDashboardTelemetry();
        window.setInterval(refreshDashboardTelemetry, 5000);
    </script>

</body>

</html>
