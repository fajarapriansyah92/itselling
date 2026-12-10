<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

class ApiMonitorController extends Controller
{
    /**
     * Tampilkan halaman monitor Web Service beserta statistik QoS dan log trafik real-time.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->has('poll')) {
            $afterId = (int) $request->query('after_id', 0);
            $latestId = (int) (ApiLog::max('id') ?? 0);

            // Jika belum ada request baru, kembalikan respons super ringan (hemat CPU & bandwidth hosting)
            if ($afterId > 0 && $latestId <= $afterId) {
                return response()->json(['unchanged' => true]);
            }

            $metrics = $this->computeMetrics();
            $latestLogs = ApiLog::latest('id')->take(25)->get();

            return response()->json([
                'unchanged' => false,
                'metrics' => [
                    'total' => number_format($metrics['totalRequests']),
                    'mobile' => number_format($metrics['mobileRequests']),
                    'web' => number_format($metrics['webRequests']),
                    'success_rate' => $metrics['successRate'],
                    'avg_time' => $metrics['avgResponseTime'],
                    'min_time' => $metrics['minResponseTime'],
                    'max_time' => $metrics['maxResponseTime'],
                ],
                'logs' => $latestLogs->map(fn (ApiLog $log): array => [
                    'id' => $log->id,
                    'time' => $log->created_at->format('H:i:s'),
                    'date' => $log->created_at->format('d/m/Y'),
                    'method' => $log->method,
                    'endpoint' => $log->endpoint,
                    'client_type' => $log->client_type,
                    'ip_address' => $log->ip_address,
                    'status_code' => $log->status_code,
                    'response_time_ms' => $log->response_time_ms,
                    'payload' => $log->request_payload,
                ]),
            ]);
        }

        $logs = ApiLog::latest('id')->take(25)->get();
        $metrics = $this->computeMetrics();

        // Ambil daftar token aktif yang di-hash SHA-256 di database sebagai bukti keamanan API
        $activeTokensCount = PersonalAccessToken::count();
        $activeTokens = PersonalAccessToken::with('tokenable')->latest()->take(10)->get();

        return view('admin.api-monitor.index', [
            'logs' => $logs,
            'totalRequests' => $metrics['totalRequests'],
            'successRate' => $metrics['successRate'],
            'avgResponseTime' => $metrics['avgResponseTime'],
            'minResponseTime' => $metrics['minResponseTime'],
            'maxResponseTime' => $metrics['maxResponseTime'],
            'mobileRequests' => $metrics['mobileRequests'],
            'webRequests' => $metrics['webRequests'],
            'activeTokensCount' => $activeTokensCount,
            'activeTokens' => $activeTokens,
        ]);
    }

    /**
     * Hitung seluruh metrik QoS dalam 1 query agregat agar sangat ringan di shared hosting.
     *
     * @return array{totalRequests: int, successRate: float|int, avgResponseTime: int, minResponseTime: int, maxResponseTime: int, mobileRequests: int, webRequests: int}
     */
    private function computeMetrics(): array
    {
        $stats = ApiLog::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status_code BETWEEN 200 AND 299 THEN 1 ELSE 0 END) as success_count')
            ->selectRaw('AVG(response_time_ms) as avg_ms')
            ->selectRaw('MIN(response_time_ms) as min_ms')
            ->selectRaw('MAX(response_time_ms) as max_ms')
            ->selectRaw("SUM(CASE WHEN client_type LIKE '%Mobile%' OR client_type LIKE '%Flutter%' THEN 1 ELSE 0 END) as mobile_count")
            ->selectRaw("SUM(CASE WHEN client_type LIKE '%Web%' OR client_type LIKE '%Admin%' THEN 1 ELSE 0 END) as web_count")
            ->first();

        $totalRequests = (int) ($stats->total ?? 0);
        $successRequests = (int) ($stats->success_count ?? 0);

        return [
            'totalRequests' => $totalRequests,
            'successRate' => $totalRequests > 0 ? round(($successRequests / $totalRequests) * 100, 1) : 100,
            'avgResponseTime' => (int) round((float) ($stats->avg_ms ?? 0)),
            'minResponseTime' => (int) ($stats->min_ms ?? 0),
            'maxResponseTime' => (int) ($stats->max_ms ?? 0),
            'mobileRequests' => (int) ($stats->mobile_count ?? 0),
            'webRequests' => (int) ($stats->web_count ?? 0),
        ];
    }

    /**
     * Kosongkan seluruh isi tabel log Web Service kalau tombol Reset Log ditekan.
     */
    public function clear(): RedirectResponse
    {
        ApiLog::truncate();

        return redirect()->route('admin.api-monitor.index')
            ->with('status', 'Log lalu lintas Web Service berhasil dikosongkan.');
    }
}
