<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiEscalationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->institution_id && $user->hasPermission('ai.escalation.view'), 403);
        $items = DB::table('ai_escalations as e')->join('ai_conversations as c', 'c.conversation_id', '=', 'e.conversation_id')
            ->join('users as owner', 'owner.user_id', '=', 'c.user_id')->where('owner.institution_id', $user->institution_id)
            ->whereIn('e.escalation_status', ['OPEN','ASSIGNED'])
            ->where(function ($query) use ($user) { $query->whereNull('e.assigned_to')->orWhere('e.assigned_to', $user->user_id); })
            ->orderByRaw('CASE WHEN e.escalation_priority = "HIGH" THEN 0 WHEN e.escalation_priority = "MEDIUM" THEN 1 ELSE 2 END')
            ->orderBy('e.created_at')->limit(50)
            ->get(['e.escalation_id', 'e.escalation_reason', 'e.escalation_priority', 'e.escalation_status', 'e.assigned_to', 'e.created_at', 'c.conversation_topic']);
        $items->each(function ($item) use ($user) {
            $item->assigned_to_me = (int) $item->assigned_to === (int) $user->user_id;
            unset($item->assigned_to);
        });
        return response()->json(['escalations' => $items]);
    }

    public function claim(Request $request, int $escalationId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->institution_id && $user->hasPermission('ai.escalation.view'), 403);
        $affected = DB::table('ai_escalations as e')->where('e.escalation_id', $escalationId)->whereNull('e.assigned_to')
            ->where('e.escalation_status', 'OPEN')
            ->whereExists(function ($query) use ($user) {
                $query->selectRaw('1')->from('ai_conversations as c')->join('users as owner', 'owner.user_id', '=', 'c.user_id')
                    ->whereColumn('c.conversation_id', 'e.conversation_id')->where('owner.institution_id', $user->institution_id);
            })->update(['assigned_to' => $user->user_id, 'escalation_status' => 'ASSIGNED']);
        abort_unless($affected, 409, 'Eskalasi sudah ditangani atau berada di luar institusimu.');
        $this->audit($request, 'AI_ESCALATION_CLAIMED', $escalationId);
        return response()->json(['ok' => true]);
    }

    public function resolve(Request $request, int $escalationId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->institution_id && $user->hasPermission('ai.escalation.view'), 403);
        $affected = DB::table('ai_escalations as e')->where('e.escalation_id', $escalationId)->where('e.assigned_to', $user->user_id)
            ->where('e.escalation_status', 'ASSIGNED')
            ->whereExists(function ($query) use ($user) {
                $query->selectRaw('1')->from('ai_conversations as c')->join('users as owner', 'owner.user_id', '=', 'c.user_id')
                    ->whereColumn('c.conversation_id', 'e.conversation_id')->where('owner.institution_id', $user->institution_id);
            })->update(['escalation_status' => 'RESOLVED', 'resolved_at' => now()]);
        abort_unless($affected, 409, 'Eskalasi tidak lagi ditugaskan kepadamu.');
        $this->audit($request, 'AI_ESCALATION_RESOLVED', $escalationId);
        return response()->json(['ok' => true]);
    }

    private function audit(Request $request, string $action, int $escalationId): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->user_id, 'action_name' => $action, 'entity_name' => 'ai_escalation', 'entity_id' => $escalationId,
            'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details' => json_encode(['conversation_content_accessed' => false], JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
    }
}
