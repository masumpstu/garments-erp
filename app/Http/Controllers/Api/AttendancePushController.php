<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

/**
 * Devices (ZKTeco middleware, face terminals, a small sync script…) push punches here.
 *
 * POST /api/attendance/push   header: X-Device-Token: <token from Attendance → Devices>
 * JSON: {"punches":[{"card_no":"900012","time":"2026-12-12 07:58:10","direction":"in"}]}
 * or plain text body, one punch per line: "900012,2026-12-12 07:58:10" (tab or comma).
 */
class AttendancePushController extends Controller
{
    public function push(Request $r)
    {
        $token = $r->header('X-Device-Token') ?: $r->input('token');
        $device = $token ? AttendanceDevice::withoutGlobalScopes()->where('api_token', $token)->first() : null;
        if (! $device) {
            return response()->json(['ok' => false, 'error' => 'invalid device token'], 401);
        }
        $records = [];
        if (is_array($r->input('punches'))) {
            foreach ($r->input('punches') as $p) {
                $records[] = ['card_no' => $p['card_no'] ?? $p['user_id'] ?? $p['pin'] ?? null, 'time' => $p['time'] ?? $p['timestamp'] ?? null, 'direction' => $p['direction'] ?? null];
            }
        } else {
            foreach (preg_split('/\r?\n/', trim((string) $r->getContent())) as $line) {
                $parts = preg_split('/[\t,;]+/', trim($line));
                if (count($parts) >= 2) {
                    $records[] = ['card_no' => $parts[0], 'time' => $parts[1].(isset($parts[2]) && preg_match('/^\d{1,2}:\d{2}/', $parts[2]) ? ' '.$parts[2] : '')];
                }
            }
        }
        $records = array_filter($records, fn ($x) => $x['card_no'] && $x['time']);
        if (count($records) > 5000) {
            return response()->json(['ok' => false, 'error' => 'max 5000 punches per request'], 422);
        }
        $dir = $device->type === 'gate' ? 'gate' : null;
        $res = AttendanceService::storePunches($device->company_id, array_map(fn ($x) => $x + ['direction' => $x['direction'] ?? $dir], $records), $device->id, 'api');
        $device->forceFill(['last_push_at' => now()])->saveQuietly();

        return response()->json(['ok' => true, 'received' => count($records)] + $res);
    }
}
