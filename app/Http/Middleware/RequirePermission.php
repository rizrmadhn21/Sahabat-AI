<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!$request->user()?->hasPermission($permission)) {
            $routeName = (string) optional($request->route())->getName();
            if ($permission === 'report.review' && (str_contains($routeName, 'case-detail') || str_contains($routeName, 'case-evidence'))) {
                try {
                    if (Schema::hasTable('data_access_logs')) {
                        $evidence = str_contains($routeName, 'case-evidence');
                        DB::table('data_access_logs')->insert([
                            'user_id' => $request->user()?->user_id,
                            'institution_id' => $request->user()?->institution_id,
                            'role_code' => $request->user()?->user_type,
                            'event_name' => 'REPORT_ACCESS_DENIED',
                            'entity_name' => $evidence ? 'report_evidence' : 'bullying_report',
                            'entity_id' => $evidence ? $request->route('evidenceId') : $request->route('reportId'),
                            'outcome' => 'DENIED', 'purpose' => 'Permission denied',
                            'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'created_at' => now(),
                        ]);
                    }
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
            abort(403, 'Akun ini tidak memiliki izin untuk tindakan tersebut.');
        }
        return $next($request);
    }
}
