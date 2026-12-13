<x-layouts.admin title="Web Service Monitor">
    <div class="space-y-5">
        {{-- 1. 4 Kartu Metrik Ringkas (KPI Real-Time) --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Kartu 1: Total Request --}}
            <div style="background: linear-gradient(135deg, #1E64F0 0%, #1552D6 100%);"
                 class="bg-[#1B64F2] rounded-2xl p-5 text-white shadow-lg shadow-blue-600/20 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span style="color: #FFFFFF !important;" class="text-sm font-bold">Total Request</span>
                    <div class="size-9 rounded-xl bg-white text-[#1B64F2] flex items-center justify-center shadow-xs shrink-0">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p id="metric-total" style="color: #FFFFFF !important;" class="text-3xl font-extrabold tabular-nums">{{ number_format($totalRequests) }}</p>
                    <p style="color: #DBEAFE !important;" class="text-xs font-medium mt-1">Trafik tercatat di server</p>
                </div>
            </div>

            {{-- Kartu 2: 2 Platform Client (Mobile + Web) --}}
            <div class="card p-5 bg-white flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-sm font-bold text-slate-800">2 Platform Client</span>
                    <div class="size-6 rounded-md bg-[#1B64F2] text-white flex items-center justify-center shrink-0">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <div class="flex items-baseline gap-2">
                        <p class="text-lg font-extrabold text-[#1B64F2] tabular-nums"><span id="metric-mobile">{{ number_format($mobileRequests) }}</span> <span class="text-[11px] font-semibold text-slate-500">Mobile</span></p>
                        <span class="text-slate-300">•</span>
                        <p class="text-lg font-extrabold text-emerald-600 tabular-nums"><span id="metric-web">{{ number_format($webRequests ?? 0) }}</span> <span class="text-[11px] font-semibold text-slate-500">Web</span></p>
                    </div>
                    <p class="text-xs font-medium text-slate-400 mt-1">Flutter Android &amp; Web Admin</p>
                </div>
            </div>

            {{-- Kartu 3: Success Rate --}}
            <div class="card p-5 bg-white flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-sm font-bold text-slate-800">Success Rate</span>
                    <div class="size-6 rounded-md bg-emerald-500 text-white flex items-center justify-center shrink-0">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p id="metric-success-rate" class="text-2xl font-extrabold text-emerald-600 tabular-nums">{{ $successRate }}%</p>
                    <p class="text-xs font-medium text-slate-400 mt-1">Status HTTP 2xx OK</p>
                </div>
            </div>

            {{-- Kartu 4: Rata-Rata Respon --}}
            <div class="card p-5 bg-white flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-sm font-bold text-slate-800">Rata-Rata Respon</span>
                    <div class="size-6 rounded-md bg-[#1B64F2] text-white flex items-center justify-center shrink-0">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <p class="text-2xl font-extrabold text-slate-900 tabular-nums">
                        <span id="metric-avg-time">{{ $avgResponseTime }}</span>
                        <span class="text-xs font-semibold text-slate-400">ms</span>
                    </p>
                    <p class="text-xs font-medium text-slate-400 mt-1">
                        Min <span id="qos-min-time">{{ $minResponseTime ?? 0 }} ms</span> · Max <span id="qos-max-time">{{ $maxResponseTime ?? 0 }} ms</span>
                    </p>
                </div>
            </div>
        </section>

        {{-- 2. Tabel Utama: Lalu Lintas HTTP Request & Response Real-Time (Langsung di Atas) --}}
        <section class="card overflow-hidden bg-white">
            <div class="p-4 sm:px-6 border-b border-slate-100 bg-[#F8FAFC] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Lalu Lintas HTTP Request &amp; Response Real-Time</h2>
                        <span id="live-indicator" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                            <span class="size-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                            LIVE
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">Menampilkan 25 trafik terbaru dari aplikasi Mobile &amp; Web Admin (auto-refresh setiap 1 detik).</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button id="toggle-poll-btn" onclick="toggleAutoRefresh()"
                            class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:border-blue-300 transition cursor-pointer">
                        <span id="poll-dot" class="size-2 rounded-full bg-emerald-500"></span>
                        <span id="poll-text">Auto: ON (1s)</span>
                    </button>
                    <button onclick="fetchLatestLogs(true)"
                            class="inline-flex items-center gap-1.5 rounded-full border border-[#60A5FA] bg-white px-3.5 py-1.5 text-xs font-bold text-[#1B64F2] hover:bg-[#1B64F2] hover:text-white transition cursor-pointer">
                        <span>Refresh</span>
                    </button>
                    <form method="POST" action="{{ route('admin.api-monitor.clear') }}"
                          onsubmit="return confirm('Bersihkan seluruh log lalu lintas Web Service?')">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-3.5 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-600 hover:text-white transition cursor-pointer">
                            <span>Bersihkan Log</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th class="text-left">Waktu</th>
                            <th class="text-left">Method</th>
                            <th class="text-left">Endpoint Web Service</th>
                            <th class="text-left">Client &amp; IP Asal</th>
                            <th class="text-center">Status HTTP</th>
                            <th class="text-right">Durasi</th>
                        </tr>
                    </thead>
                    <tbody id="logs-table-body" class="font-mono text-xs">
                        @forelse ($logs as $log)
                            <tr class="transition" data-log-id="{{ $log->id }}">
                                <td class="whitespace-nowrap text-slate-600">
                                    <span class="font-bold text-slate-800">{{ $log->created_at->format('H:i:s') }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ $log->created_at->format('d/m/Y') }}</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    @php
                                        $methodColors = [
                                            'GET' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'POST' => 'bg-blue-50 text-[#1B64F2] border-blue-200',
                                            'PUT' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'PATCH' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        ];
                                        $color = $methodColors[$log->method] ?? 'bg-slate-100 text-slate-600 border-slate-200';
                                    @endphp
                                    <span class="rounded-lg border px-2.5 py-1 text-[11px] font-extrabold {{ $color }}">
                                        {{ $log->method }}
                                    </span>
                                </td>
                                <td class="font-bold text-slate-800">
                                    {{ $log->endpoint }}
                                    @if ($log->request_payload)
                                        <details class="mt-1 text-[10px] text-slate-500 cursor-pointer font-sans">
                                            <summary class="font-bold text-[#1B64F2] hover:underline">Lihat Payload</summary>
                                            <pre style="max-height: 140px; overflow-y: auto;" class="mt-1 p-2.5 bg-[#F8FAFC] border border-slate-200 rounded-xl text-slate-700 font-mono whitespace-pre-wrap">{{ $log->request_payload }}</pre>
                                        </details>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap font-sans">
                                    @if (str_contains($log->client_type, 'Flutter') || str_contains($log->client_type, 'Mobile'))
                                        <span class="inline-flex items-center gap-1.5 font-bold text-[#1B64F2]">
                                            <span class="size-2 rounded-full bg-[#1B64F2]"></span>
                                            {{ $log->client_type }}
                                        </span>
                                    @elseif (str_contains($log->client_type, 'Web') || str_contains($log->client_type, 'Admin'))
                                        <span class="inline-flex items-center gap-1.5 font-bold text-emerald-600">
                                            <span class="size-2 rounded-full bg-emerald-500"></span>
                                            {{ $log->client_type }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 font-bold text-amber-600">
                                            <span class="size-2 rounded-full bg-amber-500"></span>
                                            {{ $log->client_type }}
                                        </span>
                                    @endif
                                    <span class="text-[10px] text-slate-400 block font-mono">{{ $log->ip_address ?? '-' }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    @if ($log->status_code >= 200 && $log->status_code < 300)
                                        <span class="rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold">
                                            {{ $log->status_code }} OK
                                        </span>
                                    @elseif ($log->status_code >= 400 && $log->status_code < 500)
                                        <span class="rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold">
                                            {{ $log->status_code }} Client Err
                                        </span>
                                    @else
                                        <span class="rounded-full bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-0.5 text-[11px] font-bold">
                                            {{ $log->status_code }} Server Err
                                        </span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap font-mono font-bold text-slate-700">
                                    {{ $log->response_time_ms }} ms
                                </td>
                            </tr>
                        @empty
                            <tr id="empty-row">
                                <td colspan="6" class="py-12 text-center font-sans text-slate-400">
                                    Belum ada trafik Web Service tercatat. Coba buka aplikasi Mobile atau klik tombol Uji Endpoint di bawah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Panel Ringkas: Uji Cepat Endpoint (Built-In API Tester) --}}
        <section class="card p-5 bg-white space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Uji Cepat Endpoint Web Service</h2>
                    <p class="text-xs text-slate-400">Tes langsung respon JSON &amp; proteksi JWT Bearer Token dari browser.</p>
                </div>
                <span id="tester-qos-badge" class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                    Siap Diuji
                </span>
            </div>

            <div class="flex flex-col sm:flex-row gap-2">
                <select id="tester-endpoint" class="w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:border-[#1B64F2] focus:outline-none">
                    <option value="/api/v1/products">GET /api/v1/products (Katalog Produk Publik)</option>
                    <option value="/api/v1/categories">GET /api/v1/categories (Daftar Kategori Publik)</option>
                    <option value="/api/v1/orders">GET /api/v1/orders (Uji Proteksi JWT Tanpa Token &rarr; 401)</option>
                    <option value="/api/v1/vouchers">GET /api/v1/vouchers (Uji Proteksi JWT Tanpa Token &rarr; 401)</option>
                    <option value="/api/v1/admin/dashboard">GET /api/v1/admin/dashboard (Uji Proteksi JWT Admin &rarr; 401)</option>
                </select>
                <button type="button" onclick="runBuiltInApiTest()" id="tester-btn"
                        class="btn-primary rounded-xl px-4 py-2 text-xs font-bold whitespace-nowrap cursor-pointer shrink-0">
                    Uji Endpoint
                </button>
            </div>

            {{-- Kotak Output JSON (otomatis tampil setelah tombol Uji Endpoint diklik) --}}
            <div id="tester-output-wrapper" class="hidden rounded-xl border border-blue-100 bg-[#F8FAFC] p-3.5 font-mono text-[11px]">
                <div class="flex items-center justify-between gap-2 text-[10px] text-slate-500 mb-2 pb-1.5 border-b border-slate-200/80">
                    <span id="tester-status-label" class="font-bold text-slate-700"></span>
                </div>
                <pre id="tester-json-output" style="max-height: 160px; overflow-y: auto; overflow-x: auto; margin: 0;" class="text-[11px] text-slate-700 bg-white border border-slate-200/80 rounded-lg p-2.5 whitespace-pre-wrap leading-relaxed"></pre>
            </div>
        </section>
    </div>

    <script>
        let isPolling = true;
        let pollTimer = null;
        let isFetchingLogs = false;
        let lastKnownId = {{ $logs->first()?->id ?? 0 }};

        // Sakelar jeda / lanjutkan auto-refresh 1 detik
        function toggleAutoRefresh() {
            isPolling = !isPolling;
            const dot = document.getElementById('poll-dot');
            const text = document.getElementById('poll-text');
            const indicator = document.getElementById('live-indicator');

            if (isPolling) {
                dot.className = 'size-2 rounded-full bg-emerald-500';
                text.textContent = 'Auto: ON (1s)';
                indicator.style.display = 'inline-flex';
                startPolling();
            } else {
                dot.className = 'size-2 rounded-full bg-slate-400';
                text.textContent = 'Auto: PAUSED';
                indicator.style.display = 'none';
                clearInterval(pollTimer);
            }
        }

        // Ambil log terbaru via AJAX polling ringan (?after_id=...) agar hemat resource hosting
        async function fetchLatestLogs(force = false) {
            if (isFetchingLogs || (!force && document.hidden)) return;
            isFetchingLogs = true;

            try {
                const afterParam = force ? 0 : lastKnownId;
                const response = await fetch(`{{ route('admin.api-monitor.index') }}?poll=1&after_id=${afterParam}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) return;

                const data = await response.json();
                if (data.unchanged && !force) return;

                if (data.metrics) {
                    document.getElementById('metric-total').textContent = data.metrics.total;
                    document.getElementById('metric-mobile').textContent = data.metrics.mobile;
                    if (document.getElementById('metric-web') && data.metrics.web !== undefined) {
                        document.getElementById('metric-web').textContent = data.metrics.web;
                    }
                    document.getElementById('metric-success-rate').textContent = data.metrics.success_rate + '%';
                    document.getElementById('metric-avg-time').textContent = data.metrics.avg_time;
                    if (document.getElementById('qos-min-time') && data.metrics.min_time !== undefined) {
                        document.getElementById('qos-min-time').textContent = data.metrics.min_time + ' ms';
                    }
                    if (document.getElementById('qos-max-time') && data.metrics.max_time !== undefined) {
                        document.getElementById('qos-max-time').textContent = data.metrics.max_time + ' ms';
                    }
                }

                if (!data.logs || data.logs.length === 0) return;

                const newestLog = data.logs[0];
                const previousKnownId = lastKnownId;
                if (!force && newestLog.id <= lastKnownId) {
                    return;
                }

                lastKnownId = newestLog.id;
                renderRows(data.logs, previousKnownId);
            } catch (err) {
                console.error('Gagal polling API monitor:', err);
            } finally {
                isFetchingLogs = false;
            }
        }

        // Render ulang baris tabel dengan highlight biru lembut untuk request yang baru masuk
        function renderRows(logs, previousKnownId = 0) {
            const tbody = document.getElementById('logs-table-body');
            const emptyRow = document.getElementById('empty-row');
            if (emptyRow) emptyRow.remove();

            const rowsHtml = logs.map(log => {
                let methodColor = 'bg-slate-100 text-slate-600 border-slate-200';
                if (log.method === 'GET') methodColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                else if (log.method === 'POST') methodColor = 'bg-blue-50 text-[#1B64F2] border-blue-200';
                else if (log.method === 'PUT' || log.method === 'PATCH') methodColor = 'bg-amber-50 text-amber-700 border-amber-200';
                else if (log.method === 'DELETE') methodColor = 'bg-rose-50 text-rose-700 border-rose-200';

                let clientBadge = `<span class="inline-flex items-center gap-1.5 font-bold text-amber-600"><span class="size-2 rounded-full bg-amber-500"></span>${escapeHtml(log.client_type)}</span>`;
                if (log.client_type.includes('Flutter') || log.client_type.includes('Mobile')) {
                    clientBadge = `<span class="inline-flex items-center gap-1.5 font-bold text-[#1B64F2]"><span class="size-2 rounded-full bg-[#1B64F2]"></span>${escapeHtml(log.client_type)}</span>`;
                } else if (log.client_type.includes('Web') || log.client_type.includes('Admin')) {
                    clientBadge = `<span class="inline-flex items-center gap-1.5 font-bold text-emerald-600"><span class="size-2 rounded-full bg-emerald-500"></span>${escapeHtml(log.client_type)}</span>`;
                }

                let statusBadge = `<span class="rounded-full bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-0.5 text-[11px] font-bold">${log.status_code} Server Err</span>`;
                if (log.status_code >= 200 && log.status_code < 300) {
                    statusBadge = `<span class="rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold">${log.status_code} OK</span>`;
                } else if (log.status_code >= 400 && log.status_code < 500) {
                    statusBadge = `<span class="rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold">${log.status_code} Client Err</span>`;
                }

                let payloadHtml = '';
                if (log.payload) {
                    payloadHtml = `
                        <details class="mt-1 text-[10px] text-slate-500 cursor-pointer font-sans">
                            <summary class="font-bold text-[#1B64F2] hover:underline">Lihat Payload</summary>
                            <pre style="max-height: 140px; overflow-y: auto;" class="mt-1 p-2.5 bg-[#F8FAFC] border border-slate-200 rounded-xl text-slate-700 font-mono whitespace-pre-wrap">${escapeHtml(log.payload)}</pre>
                        </details>
                    `;
                }

                const isNewRow = previousKnownId > 0 && log.id > previousKnownId;

                return `
                    <tr class="transition ${isNewRow ? 'bg-blue-50/90' : ''}" data-log-id="${log.id}">
                        <td class="whitespace-nowrap text-slate-600">
                            <span class="font-bold text-slate-800">${log.time}</span>
                            <span class="text-[10px] text-slate-400 block">${log.date}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="rounded-lg border px-2.5 py-1 text-[11px] font-extrabold ${methodColor}">
                                ${log.method}
                            </span>
                        </td>
                        <td class="font-bold text-slate-800">
                            ${escapeHtml(log.endpoint)}
                            ${payloadHtml}
                        </td>
                        <td class="whitespace-nowrap font-sans">
                            ${clientBadge}
                            <span class="text-[10px] text-slate-400 block font-mono">${escapeHtml(log.ip_address || '-')}</span>
                        </td>
                        <td class="whitespace-nowrap text-center">
                            ${statusBadge}
                        </td>
                        <td class="text-right whitespace-nowrap font-mono font-bold text-slate-700">
                            ${log.response_time_ms} ms
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.innerHTML = rowsHtml;
        }

        function escapeHtml(string) {
            if (!string) return '';
            return String(string)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Uji endpoint Web Service langsung dari browser
        async function runBuiltInApiTest() {
            const endpoint = document.getElementById('tester-endpoint').value;
            const wrapper = document.getElementById('tester-output-wrapper');
            const statusLabel = document.getElementById('tester-status-label');
            const qosBadge = document.getElementById('tester-qos-badge');
            const jsonOutput = document.getElementById('tester-json-output');
            const btn = document.getElementById('tester-btn');

            wrapper.classList.remove('hidden');
            btn.disabled = true;
            btn.textContent = 'Menguji...';
            statusLabel.textContent = `GET ${endpoint} ...`;
            qosBadge.textContent = 'Mengirim...';
            qosBadge.className = 'rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-[10px] text-[#1B64F2] font-bold';

            const startTime = performance.now();

            try {
                const response = await fetch(endpoint, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Client-Platform': 'Web Control Panel (Tester)'
                    }
                });

                const durationMs = Math.round(performance.now() - startTime);
                const data = await response.json();

                statusLabel.textContent = `HTTP ${response.status} · GET ${endpoint} · ${durationMs} ms`;

                if (response.ok) {
                    qosBadge.textContent = `200 OK (${durationMs} ms)`;
                    qosBadge.className = 'rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] text-emerald-700 font-bold';
                    jsonOutput.style.color = '#1E293B';
                } else {
                    qosBadge.textContent = `Proteksi JWT Aktif (${response.status})`;
                    qosBadge.className = 'rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[10px] text-amber-700 font-bold';
                    jsonOutput.style.color = '#B45309';
                }

                jsonOutput.textContent = JSON.stringify(data, null, 2);
                fetchLatestLogs(true);
            } catch (error) {
                statusLabel.textContent = 'Gagal menghubungi endpoint Web Service';
                qosBadge.textContent = 'Error Koneksi';
                qosBadge.className = 'rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-[10px] text-rose-700 font-bold';
                jsonOutput.textContent = String(error);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Uji Endpoint';
            }
        }

        function startPolling() {
            clearInterval(pollTimer);
            pollTimer = setInterval(() => {
                if (isPolling && !document.hidden) {
                    fetchLatestLogs();
                }
            }, 1000);
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && isPolling) {
                fetchLatestLogs();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            startPolling();
        });
    </script>
</x-layouts.admin>
