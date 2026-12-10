<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    private const INSIGHT_ROLES = ['TEACHER', 'COUNSELOR', 'CASE_OFFICER', 'INSTITUTION_ADMIN', 'PLATFORM_ADMIN'];
    private const CASE_ROLES = ['COUNSELOR', 'CASE_OFFICER'];
    private const REPORT_ROLES = ['STUDENT', 'TEACHER', 'PARENT', 'COUNSELOR', 'CASE_OFFICER', 'INSTITUTION_ADMIN', 'PLATFORM_ADMIN'];

    public function index()
    {
        return view('dashboard');
    }

    public function bootstrap(Request $request)
    {
        $user = $request->user();
        $profile = DB::table('users as u')
            ->leftJoin('institutions as i', 'i.institution_id', '=', 'u.institution_id')
            ->leftJoin('classes as c', 'c.class_id', '=', 'u.class_id')
            ->leftJoin('education_levels as el', 'el.education_level_id', '=', 'c.education_level_id')
            ->where('u.user_id', $user->user_id)
            ->select('u.full_name', 'u.profile_photo_path', 'u.user_type', 'i.institution_name', 'c.class_name', 'el.education_level_id', 'el.level_name')
            ->first();

        if (!$profile) {
            return response()->json(['error' => 'Profil akun tidak ditemukan.'], 404);
        }

        $levelId = (int) ($profile->education_level_id ?? 3);
        $attemptSummary = DB::table('quizzes as q')->join('quiz_attempts as qa', 'qa.quiz_id', '=', 'q.quiz_id')
            ->where('q.status', 'ACTIVE')->where('qa.user_id', $user->user_id)->where('qa.attempt_status', 'EVALUATED')
            ->groupBy('q.module_id')
            ->select('q.module_id')->selectRaw('MAX(qa.score) AS best_quiz_score')
            ->selectRaw('MAX(CASE WHEN qa.score >= q.passing_score THEN 1 ELSE 0 END) AS quiz_passed');
        $modules = DB::table('learning_modules as m')
            ->leftJoin('learning_enrollments as e', function ($join) use ($user) {
                $join->on('e.module_id', '=', 'm.module_id')->where('e.user_id', '=', $user->user_id);
            })
            ->where('m.education_level_id', $levelId)
            ->where(function ($query) use ($user) { $query->whereNull('m.institution_id')->orWhere('m.institution_id', $user->institution_id); })
            ->leftJoinSub($attemptSummary, 'qr', 'qr.module_id', '=', 'm.module_id')
            ->where('m.status', 'ACTIVE')
            ->orderBy('m.sequence_no')->orderBy('m.module_id')
            ->get(['m.module_id', 'm.module_title', 'm.module_description', 'm.sequence_no', 'm.is_mandatory', DB::raw('COALESCE(qr.best_quiz_score, 0) AS best_quiz_score'), DB::raw('COALESCE(qr.quiz_passed, 0) AS quiz_passed'), DB::raw("COALESCE(e.progress_percent, 0) AS progress_percent"), DB::raw("COALESCE(e.enrollment_status, 'NOT_STARTED') AS enrollment_status")]);
        if (!$user->hasPermission('learning.view') && !$user->hasPermission('learning.manage') && !$user->hasPermission('content.review')) $modules = collect();
        $modules->each(function ($module) {
            $module->quiz_passed = (bool) $module->quiz_passed;
            if ($module->enrollment_status === 'COMPLETED' && !$module->quiz_passed) {
                $module->enrollment_status = 'IN_PROGRESS';
                $module->progress_percent = min(60, (float) $module->progress_percent);
            }
        });

        $latestSubmissions = DB::table('mission_submissions as recent')->where('recent.user_id', $user->user_id)
            ->groupBy('recent.mission_id')->select('recent.mission_id')->selectRaw('MAX(recent.submission_id) AS submission_id');
        $missions = DB::table('missions as m')
            ->leftJoinSub($latestSubmissions, 'latest', 'latest.mission_id', '=', 'm.mission_id')
            ->leftJoin('mission_submissions as ms', 'ms.submission_id', '=', 'latest.submission_id')
            ->where('m.status', 'ACTIVE')
            ->where(function ($query) use ($user) { $query->whereNull('m.institution_id')->orWhere('m.institution_id', $user->institution_id); })
            ->where(function ($query) use ($levelId) {
                $query->whereNull('m.education_level_id')->orWhere('m.education_level_id', $levelId);
            })
            ->orderBy('m.mission_id')
            ->get(['m.mission_id', 'm.mission_title', 'm.mission_description', 'm.mission_type', 'ms.verification_status', 'ms.submission_id', 'ms.submission_note', 'ms.review_note']);
        if (!$user->hasPermission('mission.submit') && !$user->hasPermission('mission.review') && !$user->hasPermission('mission.manage')) $missions = collect();
        $campaigns = $user->hasPermission('campaign.view') ? DB::table('campaigns as c')
            ->leftJoin('campaign_participants as cp', function ($join) use ($user) { $join->on('cp.campaign_id', '=', 'c.campaign_id')->where('cp.user_id', '=', $user->user_id); })
            ->where('c.institution_id', $user->institution_id)->where('c.campaign_status', 'ACTIVE')
            ->whereDate('c.start_date', '<=', today())->whereDate('c.end_date', '>=', today())->orderBy('c.start_date')
            ->get(['c.campaign_id', 'c.campaign_title', 'c.campaign_description', 'c.start_date', 'c.end_date', DB::raw('CASE WHEN cp.user_id IS NULL THEN 0 ELSE 1 END as joined')]) : collect();

        $categories = DB::table('report_categories')->orderBy('category_id')->get(['category_id', 'category_name']);
        $ambassador = DB::table('ambassador_profiles as ap')
            ->join('ambassador_levels as al', 'al.level_id', '=', 'ap.level_id')
            ->where('ap.user_id', $user->user_id)
            ->first(['ap.ambassador_id', 'ap.ambassador_status', 'ap.ambassador_number', 'ap.overall_score', 'al.level_name']);
        $ambassadorCredentials = $ambassador ? DB::table('digital_credentials')->where('ambassador_id', $ambassador->ambassador_id)->where('credential_status', 'ACTIVE')->orderBy('credential_type')->get(['credential_number', 'credential_type', 'issued_at']) : collect();
        $ambassadorCommitment = DB::table('ambassador_commitments')->where('user_id', $user->user_id)->where('agreed', 1)->latest('agreed_at')->first(['commitment_text', 'agreed_at']);
        $competencies = DB::table('ambassador_competencies as c')
            ->leftJoin('competency_assessments as a', function ($join) use ($user) {
                $join->on('a.competency_id', '=', 'c.competency_id')->where('a.user_id', '=', $user->user_id);
            })
            ->groupBy('c.competency_id', 'c.competency_code', 'c.competency_name', 'c.description')
            ->orderBy('c.competency_id')
            ->get(['c.competency_id', 'c.competency_code', 'c.competency_name', 'c.description', DB::raw('COALESCE(MAX(a.score), 0) AS score')]);

        $completedLessons = DB::table('learning_enrollments')->where('user_id', $user->user_id)->where('enrollment_status', 'COMPLETED')->count();
        $approvedMissions = DB::table('mission_submissions')->where('user_id', $user->user_id)->where('verification_status', 'APPROVED')->count();
        $notifications = DB::table('notifications')->where('user_id', $user->user_id)->orderByDesc('created_at')->limit(8)
            ->get(['notification_id', 'notification_title', 'notification_message', 'notification_type', 'is_read', 'created_at']);
        $unreadNotifications = DB::table('notifications')->where('user_id', $user->user_id)->where('is_read', 0)->count();
        $roles = $user->roles()->pluck('role_code')->all();
        $canInsight = $user->hasPermission('analytics.class') || $user->hasPermission('analytics.case') || $user->hasPermission('analytics.institution') || $user->hasPermission('analytics.global');
        $canHandleCases = (bool) $user->institution_id && $user->hasPermission('report.review');
        $canReport = (bool) $user->institution_id && $user->hasPermission('report.create');
        $insights = null;
        $caseStats = null;
        $roleMetrics = [];

        if ($canHandleCases && $user->institution_id) {
            $caseBase = DB::table('bullying_reports as r')->where('r.institution_id', $user->institution_id);
            $this->scopeCasesForUser($caseBase, $user, 'r');
            $caseStats = [
                'pending' => (clone $caseBase)->whereIn('r.report_status', ['SUBMITTED', 'UNDER_REVIEW', 'NEED_INFORMATION'])->count(),
                'in_progress' => (clone $caseBase)->whereIn('r.report_status', ['IN_PROGRESS', 'REFERRED', 'MONITORING'])->count(),
                'safety_concerns' => (clone $caseBase)->where('r.safety_concern', 1)->whereNotIn('r.report_status', ['RESOLVED', 'CLOSED'])->count(),
            ];
            if (in_array($user->user_type, ['COUNSELOR', 'CASE_OFFICER'], true)) $roleMetrics['activity_trend'] = $this->caseActivityTrend($user);
        }

        if ($user->user_type === 'PARENT' && $user->hasPermission('guardian.progress.view')) {
            $children = DB::table('guardian_links as gl')->join('users as child', 'child.user_id', '=', 'gl.student_user_id')
                ->leftJoin('classes as c', 'c.class_id', '=', 'child.class_id')
                ->where('gl.guardian_user_id', $user->user_id)->where('gl.consent_for_child', 1)
                ->get(['child.user_id', 'child.full_name', 'child.institution_id', 'c.class_name', 'c.education_level_id']);
            $roleMetrics['linked_children'] = $children->count();
            $roleMetrics['children'] = $children->map(function ($child) {
                $child->completed_lessons = DB::table('learning_enrollments')->where('user_id', $child->user_id)->where('enrollment_status', 'COMPLETED')->count();
                $child->total_lessons = DB::table('learning_modules')->where('education_level_id', $child->education_level_id)->where('status', 'ACTIVE')
                    ->where(function ($query) use ($child) { $query->whereNull('institution_id')->orWhere('institution_id', $child->institution_id); })->count();
                $child->progress_percent = $child->total_lessons ? (int) round($child->completed_lessons * 100 / $child->total_lessons) : 0;
                return $child;
            });
        } elseif (in_array($user->user_type, ['TEACHER', 'LECTURER'], true) && ($user->hasPermission('class.monitor') || $user->hasPermission('analytics.class'))) {
            $classIds = $user->institution_id
                ? DB::table('classes')->where('institution_id', $user->institution_id)->where('homeroom_teacher_id', $user->user_id)->pluck('class_id')
                : collect();
            if ($classIds->isEmpty() && $user->institution_id && $user->class_id && DB::table('classes')->where('class_id', $user->class_id)->where('institution_id', $user->institution_id)->exists()) {
                $classIds = collect([(int) $user->class_id]);
            }
            $roleMetrics['class_count'] = DB::table('classes')->whereIn('class_id', $classIds)->count();
            $roleMetrics['learners'] = DB::table('users')->whereIn('class_id', $classIds)->where('user_type', 'STUDENT')->where('account_status', 'ACTIVE')->count();
            $roleMetrics['completed_lessons'] = DB::table('learning_enrollments as e')->join('users as u', 'u.user_id', '=', 'e.user_id')->whereIn('u.class_id', $classIds)->where('e.enrollment_status', 'COMPLETED')->count();
            $roleMetrics['pending_missions'] = DB::table('mission_submissions as ms')->join('users as u', 'u.user_id', '=', 'ms.user_id')->whereIn('u.class_id', $classIds)->where('ms.verification_status', 'SUBMITTED')->count();
            if ($user->hasPermission('analytics.class')) $roleMetrics['activity_trend'] = $this->activityTrend(null, $classIds->all());
            if ($user->hasPermission('class.monitor')) {
                $learningByStudent = DB::table('learning_enrollments')->where('enrollment_status', 'COMPLETED')->groupBy('user_id')->select('user_id')->selectRaw('COUNT(*) as completed_modules');
                $quizByStudent = DB::table('quiz_attempts')->where('attempt_status', 'EVALUATED')->groupBy('user_id')->select('user_id')->selectRaw('ROUND(AVG(score),1) as average_quiz_score');
                $roleMetrics['class_students'] = DB::table('users as u')->join('classes as c', 'c.class_id', '=', 'u.class_id')
                    ->leftJoinSub($learningByStudent, 'lp', 'lp.user_id', '=', 'u.user_id')
                    ->leftJoinSub($quizByStudent, 'qp', 'qp.user_id', '=', 'u.user_id')
                    ->leftJoin('ambassador_profiles as ap', 'ap.user_id', '=', 'u.user_id')
                    ->whereIn('u.class_id', $classIds)->where('c.institution_id', $user->institution_id)->where('u.user_type', 'STUDENT')->where('u.account_status', 'ACTIVE')
                    ->orderBy('c.class_name')->orderBy('u.full_name')->limit(250)
                    ->get(['u.user_id', 'u.full_name', 'c.class_name', DB::raw('COALESCE(lp.completed_modules,0) as completed_modules'), 'qp.average_quiz_score', 'ap.ambassador_status']);
            }
        } elseif ($user->user_type === 'PLATFORM_ADMIN' && $user->hasPermission('analytics.global')) {
            $roleMetrics['institutions'] = DB::table('institutions')->count();
            $roleMetrics['active_users'] = DB::table('users')->where('account_status', 'ACTIVE')->count();
            $roleMetrics['pending_institutions'] = DB::table('institutions')->where('status', 'PENDING')->count();
        } elseif ($user->user_type === 'INSTITUTION_ADMIN' && $user->institution_id && $user->hasPermission('analytics.institution')) {
            $roleMetrics['pending_users'] = DB::table('users')->where('institution_id', $user->institution_id)->where('account_status', 'PENDING')->count();
            $roleMetrics['active_users'] = DB::table('users')->where('institution_id', $user->institution_id)->where('account_status', 'ACTIVE')->count();
            $roleMetrics['active_campaigns'] = DB::table('campaigns')->where('institution_id', $user->institution_id)->where('campaign_status', 'ACTIVE')->count();
            $roleMetrics['pending_missions'] = DB::table('mission_submissions as ms')->join('users as u', 'u.user_id', '=', 'ms.user_id')->where('u.institution_id', $user->institution_id)->where('ms.verification_status', 'SUBMITTED')->count();
        }

        if ($user->user_type === 'PLATFORM_ADMIN' && $user->hasPermission('analytics.global')) {
            $insights = [
                'active_users' => DB::table('users')->where('account_status', 'ACTIVE')->count(),
                'active_ambassadors' => DB::table('ambassador_profiles')->where('ambassador_status', 'ACTIVE')->count(),
                'completed_lessons' => DB::table('learning_enrollments')->where('enrollment_status', 'COMPLETED')->count(),
                'resolved_reports' => DB::table('bullying_reports')->whereIn('report_status', ['RESOLVED', 'CLOSED'])->count(),
                'total_reports' => DB::table('bullying_reports')->count(),
            ];
        } elseif ($user->user_type === 'INSTITUTION_ADMIN' && $user->institution_id) {
            $institutionId = $user->institution_id;
            $insights = [
                'active_users' => DB::table('users')->where('institution_id', $institutionId)->where('account_status', 'ACTIVE')->count(),
                'active_ambassadors' => DB::table('ambassador_profiles as ap')->join('users as u', 'u.user_id', '=', 'ap.user_id')->where('u.institution_id', $institutionId)->where('ap.ambassador_status', 'ACTIVE')->count(),
                'completed_lessons' => DB::table('learning_enrollments as e')->join('users as u', 'u.user_id', '=', 'e.user_id')->where('u.institution_id', $institutionId)->where('e.enrollment_status', 'COMPLETED')->count(),
                'resolved_reports' => DB::table('bullying_reports')->where('institution_id', $institutionId)->whereIn('report_status', ['RESOLVED', 'CLOSED'])->count(),
                'total_reports' => DB::table('bullying_reports')->where('institution_id', $institutionId)->count(),
            ];
        } elseif (in_array($user->user_type, ['TEACHER', 'LECTURER'], true) && $user->hasPermission('analytics.class')) {
            $classIds = DB::table('classes')->where('institution_id', $user->institution_id)->where('homeroom_teacher_id', $user->user_id)->pluck('class_id');
            if ($classIds->isEmpty() && $user->class_id) $classIds = collect([(int) $user->class_id]);
            $insights = [
                'active_users' => DB::table('users')->whereIn('class_id', $classIds)->where('user_type', 'STUDENT')->where('account_status', 'ACTIVE')->count(),
                'active_ambassadors' => DB::table('ambassador_profiles as ap')->join('users as u', 'u.user_id', '=', 'ap.user_id')->whereIn('u.class_id', $classIds)->where('ap.ambassador_status', 'ACTIVE')->count(),
                'completed_lessons' => DB::table('learning_enrollments as e')->join('users as u', 'u.user_id', '=', 'e.user_id')->whereIn('u.class_id', $classIds)->where('e.enrollment_status', 'COMPLETED')->count(),
                'resolved_reports' => null, 'total_reports' => null,
            ];
        } elseif (in_array($user->user_type, ['COUNSELOR', 'CASE_OFFICER'], true) && $user->institution_id && $user->hasPermission('analytics.case')) {
            $assigned = DB::table('bullying_reports as r')->where('r.institution_id', $user->institution_id);
            $this->scopeCasesForUser($assigned, $user, 'r');
            $insights = [
                'active_users' => (clone $assigned)->whereNotIn('r.report_status', ['RESOLVED', 'CLOSED'])->count(),
                'active_ambassadors' => (clone $assigned)->where('r.safety_concern', 1)->whereNotIn('r.report_status', ['RESOLVED', 'CLOSED'])->count(),
                'completed_lessons' => 0,
                'resolved_reports' => (clone $assigned)->whereIn('r.report_status', ['RESOLVED', 'CLOSED'])->count(),
                'total_reports' => (clone $assigned)->count(),
                'case_metrics' => true,
            ];
        }
        if ($user->user_type === 'INSTITUTION_ADMIN' && $user->institution_id && $user->hasPermission('analytics.institution')) {
            $roleMetrics['activity_trend'] = $this->activityTrend((int) $user->institution_id);
            $roleMetrics['open_reports'] = DB::table('bullying_reports')->where('institution_id', $user->institution_id)->whereNotIn('report_status', ['RESOLVED', 'CLOSED'])->count();
        } elseif ($user->user_type === 'PLATFORM_ADMIN' && $user->hasPermission('analytics.global')) {
            $roleMetrics['activity_trend'] = $this->activityTrend();
        }

        return response()->json([
            'csrf' => csrf_token(),
            'user' => ['name' => $profile->full_name, 'type' => $user->user_type, 'roles' => $roles, 'institution_id' => $user->institution_id, 'institution' => $profile->institution_name, 'class' => $profile->class_name, 'education_level_id' => $levelId, 'education_level' => $profile->level_name ?? 'Sekolah Menengah Pertama', 'avatar_url' => $profile->profile_photo_path ? route('profile.photo', ['v' => optional($user->updated_at)->timestamp ?? time()]) : null],
            'permissions' => [
                'insight' => $canInsight && $insights !== null, 'case_management' => $canHandleCases,
                'case_assignment' => $user->hasPermission('case.assign'), 'report' => (bool) $canReport,
                'management' => $user->hasPermission('class.manage') || $user->hasPermission('platform.manage'),
                'user_manage' => $user->hasPermission('user.manage'), 'class_manage' => $user->hasPermission('class.manage'),
                'role_manage' => $user->hasPermission('role.manage'),
                'content_manage' => $user->hasPermission('content.review'), 'mission_manage' => $user->hasPermission('mission.manage'),
                'campaign_manage' => $user->hasPermission('campaign.manage'), 'survey_manage' => $user->hasPermission('survey.manage'),
                'notification_manage' => $user->hasPermission('notification.manage'), 'audit_view' => $user->hasPermission('audit.view'),
                'security_monitor' => $user->hasPermission('security.monitor'),
            ],
            'modules' => $modules,
            'missions' => $missions,
            'campaigns' => $campaigns,
            'report_categories' => $categories,
            'ambassador' => $ambassador,
            'ambassador_credentials' => $ambassadorCredentials,
            'ambassador_commitment' => $ambassadorCommitment,
            'competencies' => $competencies,
            'progress' => ['completed_lessons' => $completedLessons, 'approved_missions' => $approvedMissions],
            'insights' => $insights,
            'case_stats' => $caseStats,
            'role_metrics' => $roleMetrics,
            'notifications' => $notifications,
            'unread_notifications' => $unreadNotifications,
        ]);
    }

    public function markNotificationsRead(Request $request)
    {
        DB::table('notifications')->where('user_id', $request->user()->user_id)->where('is_read', 0)->update(['is_read' => 1]);
        return response()->json(['ok' => true]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $updates = ['full_name' => trim($data['full_name']), 'updated_at' => now()];
        if ($request->boolean('remove_photo') && $user->profile_photo_path) {
            Storage::disk('local')->delete($user->profile_photo_path);
            $updates['profile_photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            if ($user->profile_photo_path) Storage::disk('local')->delete($user->profile_photo_path);
            $updates['profile_photo_path'] = $request->file('photo')->store('private/profile-photos/' . $user->user_id, 'local');
        }
        DB::table('users')->where('user_id', $user->user_id)->update($updates);

        return response()->json(['ok' => true, 'name' => $updates['full_name'], 'avatar_url' => isset($updates['profile_photo_path']) && $updates['profile_photo_path'] ? route('profile.photo', ['v' => now()->timestamp]) : null]);
    }

    public function profilePhoto(Request $request)
    {
        $path = $request->user()->profile_photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';
        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function activityTrend(?int $institutionId = null, ?array $classIds = null): array
    {
        $start = now()->startOfDay()->subDays(6);
        $dates = [];
        foreach (range(0, 6) as $offset) {
            $date = $start->copy()->addDays($offset)->toDateString();
            $dates[$date] = ['date' => $date, 'learning' => $classIds === null ? 0 : null, 'missions' => $classIds === null ? 0 : null, 'reports' => $classIds === null ? 0 : null];
        }

        $userScope = function ($query) use ($institutionId, $classIds) {
            if ($institutionId !== null) $query->where('u.institution_id', $institutionId);
            if ($classIds !== null) $query->whereIn('u.class_id', $classIds);
        };
        $learning = DB::table('learning_enrollments as e')->join('users as u', 'u.user_id', '=', 'e.user_id')
            ->where('e.enrollment_status', 'COMPLETED')->where('e.completed_at', '>=', $start)->where('e.completed_at', '<', now()->startOfDay()->addDay());
        $userScope($learning);
        foreach ($learning->selectRaw('DATE(e.completed_at) as day, COUNT(*) as amount')->groupByRaw('DATE(e.completed_at)')->get() as $row) {
            if (isset($dates[$row->day])) $dates[$row->day]['learning'] = (int) $row->amount;
        }

        $missions = DB::table('mission_submissions as ms')->join('users as u', 'u.user_id', '=', 'ms.user_id')
            ->where('ms.submitted_at', '>=', $start)->where('ms.submitted_at', '<', now()->startOfDay()->addDay());
        $userScope($missions);
        foreach ($missions->selectRaw('DATE(ms.submitted_at) as day, COUNT(*) as amount')->groupByRaw('DATE(ms.submitted_at)')->get() as $row) {
            if (isset($dates[$row->day])) $dates[$row->day]['missions'] = (int) $row->amount;
        }

        if ($classIds === null) {
            $reports = DB::table('bullying_reports')->where('submitted_at', '>=', $start)->where('submitted_at', '<', now()->startOfDay()->addDay());
            if ($institutionId !== null) $reports->where('institution_id', $institutionId);
            foreach ($reports->selectRaw('DATE(submitted_at) as day, COUNT(*) as amount')->groupByRaw('DATE(submitted_at)')->get() as $row) {
                if (isset($dates[$row->day])) $dates[$row->day]['reports'] = (int) $row->amount;
            }
        }

        return array_values($dates);
    }

    private function caseActivityTrend($user): array
    {
        $start = now()->startOfDay()->subDays(6);
        $dates = [];
        foreach (range(0, 6) as $offset) {
            $date = $start->copy()->addDays($offset)->toDateString();
            $dates[$date] = ['date' => $date, 'learning' => null, 'missions' => null, 'reports' => 0];
        }
        $query = DB::table('bullying_reports as r')->where('r.institution_id', $user->institution_id)
            ->where('r.submitted_at', '>=', $start)->where('r.submitted_at', '<', now()->startOfDay()->addDay());
        $this->scopeCasesForUser($query, $user, 'r');
        foreach ($query->selectRaw('DATE(r.submitted_at) as day, COUNT(*) as amount')->groupByRaw('DATE(r.submitted_at)')->get() as $row) {
            if (isset($dates[$row->day])) $dates[$row->day]['reports'] = (int) $row->amount;
        }
        return array_values($dates);
    }

    public function caseQueue(Request $request)
    {
        $user = $request->user();
        if (!$user->institution_id || !$user->hasRole(self::CASE_ROLES)) {
            return response()->json(['error' => 'Kotak masuk kasus hanya tersedia bagi petugas berwenang.'], 403);
        }

        $query = DB::table('bullying_reports as r')
            ->join('report_categories as c', 'c.category_id', '=', 'r.category_id')
            ->where('r.institution_id', $user->institution_id)
            ->whereNotIn('r.report_status', ['RESOLVED', 'CLOSED']);
        $this->scopeCasesForUser($query, $user, 'r');

        $reports = $query->orderByRaw('CASE WHEN r.safety_concern = 1 THEN 0 WHEN r.urgency = "HIGH" THEN 1 ELSE 2 END')
            ->orderBy('r.submitted_at')
            ->limit(100)
            ->get(['r.report_id', 'r.report_number', 'c.category_name', 'r.reporter_mode', 'r.urgency', 'r.report_status', 'r.safety_concern', 'r.submitted_at']);

        return response()->json(['reports' => $reports]);
    }

    public function caseSummary(Request $request)
    {
        $user = $request->user();
        if (!$user->institution_id || !$user->hasRole(self::CASE_ROLES)) {
            return response()->json(['error' => 'Ringkasan kasus hanya tersedia bagi petugas berwenang.'], 403);
        }
        $base = DB::table('bullying_reports as r')->where('r.institution_id', $user->institution_id);
        $this->scopeCasesForUser($base, $user, 'r');
        return response()->json([
            'new' => (clone $base)->where('r.report_status', 'SUBMITTED')->count(),
            'review' => (clone $base)->whereIn('r.report_status', ['UNDER_REVIEW', 'NEED_INFORMATION'])->count(),
            'active' => (clone $base)->whereIn('r.report_status', ['IN_PROGRESS', 'REFERRED', 'MONITORING'])->count(),
            'safety' => (clone $base)->where('r.safety_concern', 1)->whereNotIn('r.report_status', ['RESOLVED', 'CLOSED'])->count(),
        ]);
    }

    public function caseStaff(Request $request)
    {
        $user = $request->user();
        abort_unless($user->institution_id && $user->hasPermission('case.assign'), 403, 'Penugasan kasus hanya tersedia bagi petugas yang berwenang.');

        $staff = DB::table('users as u')->join('user_roles as ur', 'ur.user_id', '=', 'u.user_id')
            ->join('roles as role', 'role.role_id', '=', 'ur.role_id')
            ->where('u.institution_id', $user->institution_id)->where('u.account_status', 'ACTIVE')
            ->whereIn('role.role_code', ['CASE_OFFICER', 'COUNSELOR'])
            ->orderBy('u.full_name')->distinct()->get(['u.user_id', 'u.full_name', 'u.user_type']);

        return response()->json(['staff' => $staff]);
    }

    public function assignCase(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->institution_id && $user->hasPermission('case.assign'), 403, 'Penugasan kasus hanya tersedia bagi petugas yang berwenang.');
        $data = $request->validate([
            'officer_id' => ['required', 'integer', 'exists:users,user_id'],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $officer = DB::table('users as u')->join('user_roles as ur', 'ur.user_id', '=', 'u.user_id')
            ->join('roles as role', 'role.role_id', '=', 'ur.role_id')
            ->where('u.user_id', $data['officer_id'])->where('u.institution_id', $user->institution_id)
            ->where('u.account_status', 'ACTIVE')->whereIn('role.role_code', ['CASE_OFFICER', 'COUNSELOR'])
            ->first(['u.user_id', 'u.full_name']);
        if (!$officer) return response()->json(['error' => 'Petugas tidak ditemukan di institusi ini atau tidak memiliki role penanganan kasus.'], 422);

        DB::transaction(function () use ($request, $user, $reportId, $officer, $data) {
            $report = DB::table('bullying_reports')->where('report_id', $reportId)->where('institution_id', $user->institution_id)->lockForUpdate()->first(['report_id', 'assigned_officer_id']);
            if (!$report) abort(404, 'Laporan tidak ditemukan di institusi ini.');

            DB::table('case_assignments')->where('report_id', $reportId)->where('assignment_status', 'ACTIVE')->update(['assignment_status' => 'TRANSFERRED']);
            DB::table('case_assignments')->insert([
                'report_id' => $reportId,
                'officer_id' => $officer->user_id,
                'assigned_by' => $user->user_id,
                'assignment_note' => trim($data['note']),
                'assigned_at' => now(),
                'assignment_status' => 'ACTIVE',
            ]);
            DB::table('bullying_reports')->where('report_id', $reportId)->update(['assigned_officer_id' => $officer->user_id, 'updated_at' => now()]);
            DB::table('case_actions')->insert([
                'report_id' => $reportId, 'actor_id' => $user->user_id, 'action_type' => 'OTHER',
                'action_description' => 'Kasus ditugaskan kepada ' . $officer->full_name . '. Catatan: ' . trim($data['note']),
                'action_date' => now(), 'visibility' => 'CASE_TEAM',
            ]);
            DB::table('audit_logs')->insert([
                'user_id' => $user->user_id, 'action_name' => 'CASE_ASSIGNED', 'entity_name' => 'bullying_report',
                'entity_id' => $reportId, 'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'details' => json_encode(['officer_id' => $officer->user_id, 'assignment_note' => trim($data['note'])], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
            ]);
        });

        return response()->json(['ok' => true, 'officer' => $officer->full_name]);
    }

    public function caseDetail(Request $request, int $reportId)
    {
        $report = $this->authorizedCaseQuery($request, $reportId)
            ->join('report_categories as c', 'c.category_id', '=', 'r.category_id')
            ->leftJoin('users as assigned', 'assigned.user_id', '=', 'r.assigned_officer_id')
            ->first(['r.report_id', 'r.report_number', 'r.reporter_mode', 'r.reporter_user_id', 'r.narrative', 'r.urgency', 'r.report_status', 'r.safety_concern', 'r.submitted_at', 'r.incident_date', 'r.incident_location', 'r.assigned_officer_id', 'assigned.full_name as assigned_officer_name', 'c.category_name']);

        if (!$report) {
            $this->logSensitiveAccess($request, 'REPORT_ACCESS_DENIED', 'bullying_report', $reportId, 'DENIED', 'Outside assignment or institution scope');
            return response()->json(['error' => 'Laporan tidak ditemukan atau kamu tidak ditugaskan untuk menanganinya.'], 404);
        }
        try {
            $privateData = json_decode(Crypt::decryptString($report->narrative), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            $privateData = ['narrative' => 'Isi laporan ini menggunakan format enkripsi lama dan perlu diperiksa administrator.', 'incident_date' => null, 'incident_location' => null];
        }
        unset($report->narrative);
        $reporterIdentity = null;
        $canViewReporterIdentity = $report->reporter_mode !== 'ANONYMOUS'
            && $request->user()->user_type === 'CASE_OFFICER'
            && !$request->user()->hasRole('COUNSELOR')
            && $request->user()->hasPermission('reporter.identity.view');
        if ($canViewReporterIdentity && $report->reporter_user_id) {
            $reporterIdentity = DB::table('users')->where('user_id', $report->reporter_user_id)->value('full_name');
            DB::table('data_access_logs')->insert([
                'user_id' => $request->user()->user_id, 'institution_id' => $request->user()->institution_id,
                'role_code' => $request->user()->user_type, 'event_name' => 'REPORTER_IDENTITY_VIEWED',
                'entity_name' => 'bullying_report', 'entity_id' => $reportId, 'outcome' => 'SUCCESS',
                'purpose' => 'Authorized case handling', 'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'created_at' => now(),
            ]);
        }
        unset($report->reporter_user_id);

        $evidence = $request->user()->user_type === 'CASE_OFFICER' && !$request->user()->hasRole('COUNSELOR')
            ? DB::table('report_evidence')->where('report_id', $reportId)->orderBy('uploaded_at')->get(['evidence_id', 'evidence_type', 'original_filename', 'uploaded_at'])
            : collect();

        DB::table('data_access_logs')->insert([
            'user_id' => $request->user()->user_id, 'institution_id' => $request->user()->institution_id,
            'role_code' => $request->user()->user_type, 'event_name' => 'REPORT_DETAIL_VIEWED', 'entity_name' => 'bullying_report', 'entity_id' => $reportId, 'outcome' => 'SUCCESS',
            'purpose' => 'Case handling', 'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'created_at' => now(),
        ]);

        return response()->json([
            'report' => array_merge((array) $report, [
                'narrative' => $privateData['narrative'] ?? '',
                'incident_date' => $privateData['incident_date'] ?? $report->incident_date,
                'incident_location' => $privateData['incident_location'] ?? $report->incident_location,
                'reporter_type' => $privateData['reporter_type'] ?? null,
                'reporter_identity' => $reporterIdentity,
            ]),
            'actions' => DB::table('case_actions as a')->join('users as u', 'u.user_id', '=', 'a.actor_id')
                ->where('a.report_id', $reportId)->where('a.visibility', 'CASE_TEAM')
                ->orderByDesc('a.action_date')->limit(20)->get(['a.action_type', 'a.action_description', 'a.action_date', 'u.full_name as actor_name']),
            'evidence' => $evidence,
        ]);
    }

    public function downloadEvidence(Request $request, int $reportId, int $evidenceId)
    {
        $user = $request->user();
        if ($user->user_type !== 'CASE_OFFICER' || $user->hasRole('COUNSELOR')) {
            $this->logSensitiveAccess($request, 'REPORT_ACCESS_DENIED', 'report_evidence', $evidenceId, 'DENIED', 'Officer role required');
            abort(403, 'Bukti laporan hanya tersedia bagi Officer yang berwenang.');
        }
        if (!$this->authorizedCaseQuery($request, $reportId)->first(['r.report_id'])) {
            $this->logSensitiveAccess($request, 'REPORT_ACCESS_DENIED', 'bullying_report', $reportId, 'DENIED', 'Outside assignment or institution scope');
            abort(404, 'Kasus tidak ditemukan atau berada di luar cakupanmu.');
        }
        $evidence = DB::table('report_evidence')->where('evidence_id', $evidenceId)->where('report_id', $reportId)->first(['file_path', 'original_filename']);
        abort_unless($evidence && Storage::disk('local')->exists($evidence->file_path), 404, 'Bukti tidak ditemukan.');
        DB::table('data_access_logs')->insert([
            'user_id' => $user->user_id, 'institution_id' => $user->institution_id,
            'role_code' => $user->user_type, 'event_name' => 'REPORT_EVIDENCE_DOWNLOADED', 'entity_name' => 'report_evidence', 'entity_id' => $evidenceId, 'outcome' => 'SUCCESS',
            'purpose' => 'Case handling', 'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'created_at' => now(),
        ]);
        $downloadName = basename((string) ($evidence->original_filename ?: 'bukti-laporan'));
        return Storage::disk('local')->download($evidence->file_path, $downloadName, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function supportSessions(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->hasPermission('support.manage'), 403, 'Catatan sesi hanya tersedia bagi konselor.');
        $report = $this->authorizedCaseQuery($request, $reportId)->first(['r.report_id']);
        abort_unless($report, 404, 'Kasus tidak ditemukan atau tidak ditugaskan kepada konselor ini.');

        return response()->json(['sessions' => DB::table('support_sessions')->where('report_id', $reportId)
            ->where('counselor_id', $user->user_id)->orderByDesc('session_date')
            ->get(['session_id', 'session_type', 'session_date', 'summary', 'next_action', 'session_status'])]);
    }

    public function safetyAssessments(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->hasPermission('support.manage'), 403, 'Asesmen keselamatan hanya tersedia bagi konselor.');
        abort_unless($this->authorizedCaseQuery($request, $reportId)->first(['r.report_id']), 404, 'Kasus tidak ditemukan atau tidak ditugaskan kepada konselor ini.');
        return response()->json(['assessments' => DB::table('case_safety_assessments')->where('report_id', $reportId)->where('counselor_id', $user->user_id)
            ->orderByDesc('assessed_at')->get(['assessment_id', 'risk_level', 'assessment_notes', 'protection_actions', 'assessed_at'])]);
    }

    public function storeSafetyAssessment(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->hasPermission('support.manage'), 403, 'Asesmen keselamatan hanya tersedia bagi konselor.');
        $data = $request->validate([
            'risk_level' => ['required', 'in:LOW,MODERATE,HIGH,IMMEDIATE'],
            'assessment_notes' => ['required', 'string', 'min:5', 'max:5000'],
            'protection_actions' => ['nullable', 'string', 'max:3000'],
        ]);
        abort_unless($this->authorizedCaseQuery($request, $reportId)->first(['r.report_id']), 404, 'Kasus tidak ditemukan atau tidak ditugaskan kepada konselor ini.');
        $id = DB::table('case_safety_assessments')->insertGetId([
            'report_id' => $reportId, 'counselor_id' => $user->user_id, 'risk_level' => $data['risk_level'],
            'assessment_notes' => trim($data['assessment_notes']), 'protection_actions' => isset($data['protection_actions']) ? trim($data['protection_actions']) : null,
            'assessed_at' => now(),
        ]);
        DB::table('audit_logs')->insert([
            'user_id' => $user->user_id, 'action_name' => 'CASE_SAFETY_ASSESSED', 'entity_name' => 'case_safety_assessment',
            'entity_id' => $id, 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details' => json_encode(['report_reference' => 'restricted'], JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
        return response()->json(['ok' => true, 'assessment_id' => $id], 201);
    }

    public function storeSupportSession(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'COUNSELOR' && $user->hasPermission('support.manage'), 403, 'Catatan sesi hanya tersedia bagi konselor.');
        $data = $request->validate([
            'session_type' => ['required', 'in:INITIAL_SUPPORT,COUNSELING,FOLLOW_UP,REFERRAL'],
            'session_date' => ['required', 'date'],
            'summary' => ['required', 'string', 'min:5', 'max:5000'],
            'next_action' => ['nullable', 'string', 'max:2000'],
            'session_status' => ['required', 'in:SCHEDULED,COMPLETED,CANCELLED'],
        ]);
        $report = $this->authorizedCaseQuery($request, $reportId)->first(['r.report_id', 'r.reporter_user_id']);
        abort_unless($report, 404, 'Kasus tidak ditemukan atau tidak ditugaskan kepada konselor ini.');
        $sessionId = DB::table('support_sessions')->insertGetId([
            'report_id' => $reportId, 'user_id' => $report->reporter_user_id, 'counselor_id' => $user->user_id,
            'session_type' => $data['session_type'], 'session_date' => Carbon::parse($data['session_date'])->format('Y-m-d H:i:s'),
            'summary' => trim($data['summary']), 'next_action' => isset($data['next_action']) ? trim($data['next_action']) : null,
            'session_status' => $data['session_status'],
        ]);
        DB::table('audit_logs')->insert([
            'user_id' => $user->user_id, 'action_name' => 'SUPPORT_SESSION_RECORDED', 'entity_name' => 'support_session',
            'entity_id' => $sessionId, 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details' => json_encode(['report_id' => $reportId], JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
        return response()->json(['ok' => true, 'session_id' => $sessionId], 201);
    }

    public function referrals(Request $request, int $reportId)
    {
        abort_unless($this->authorizedCaseQuery($request, $reportId)->first(['r.report_id']), 404, 'Kasus tidak ditemukan atau berada di luar kewenanganmu.');
        return response()->json(['referrals' => DB::table('referrals')->where('report_id', $reportId)
            ->orderByDesc('referral_date')->get(['referral_id', 'destination_name', 'referral_reason', 'referral_date', 'referral_status'])]);
    }

    public function storeReferral(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('referral.manage'), 403, 'Akun ini tidak dapat mengelola rujukan.');
        $data = $request->validate([
            'destination_name' => ['required', 'string', 'max:180'],
            'referral_reason' => ['required', 'string', 'min:5', 'max:3000'],
            'referral_date' => ['nullable', 'date'],
        ]);
        $report = $this->authorizedCaseQuery($request, $reportId)->first(['r.report_id']);
        abort_unless($report, 404, 'Kasus tidak ditemukan atau berada di luar kewenanganmu.');
        $referralId = DB::table('referrals')->insertGetId([
            'report_id' => $reportId, 'referred_by' => $user->user_id, 'destination_name' => trim($data['destination_name']),
            'referral_reason' => trim($data['referral_reason']), 'referral_date' => $data['referral_date'] ?? now(), 'referral_status' => 'PENDING',
        ]);
        DB::table('audit_logs')->insert([
            'user_id' => $user->user_id, 'action_name' => 'CASE_REFERRED', 'entity_name' => 'referral', 'entity_id' => $referralId,
            'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details' => json_encode(['report_id' => $reportId], JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
        return response()->json(['ok' => true, 'referral_id' => $referralId], 201);
    }

    public function updateCase(Request $request, int $reportId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'CASE_OFFICER' && !$user->hasRole('COUNSELOR'), 403, 'Perubahan status kasus merupakan kewenangan Officer.');
        if (!$user->institution_id || !$user->hasRole(self::CASE_ROLES)) {
            return response()->json(['error' => 'Hanya petugas berwenang yang dapat memperbarui penanganan.'], 403);
        }
        $data = $request->validate([
            'status' => ['required', 'in:UNDER_REVIEW,NEED_INFORMATION,IN_PROGRESS,REFERRED,MONITORING,RESOLVED,CLOSED'],
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $report = $this->authorizedCaseQuery($request, $reportId)->first(['r.report_id', 'r.report_status']);
        if (!$report) return response()->json(['error' => 'Laporan tidak ditemukan atau kamu tidak ditugaskan untuk menanganinya.'], 404);

        DB::transaction(function () use ($report, $data, $user) {
            $update = DB::table('bullying_reports')->where('report_id', $report->report_id)->where('institution_id', $user->institution_id);
            if ($user->user_type === 'CASE_OFFICER' && !$user->hasRole('COUNSELOR')) {
                $update->where(function ($query) use ($user) { $query->whereNull('assigned_officer_id')->orWhere('assigned_officer_id', $user->user_id); });
            } elseif ($user->user_type === 'COUNSELOR') {
                $update->whereExists(function ($query) use ($user) {
                    $query->selectRaw('1')->from('case_assignments as ca')->whereColumn('ca.report_id', 'bullying_reports.report_id')
                        ->where('ca.officer_id', $user->user_id)->where('ca.assignment_status', 'ACTIVE');
                });
            }
            $changes = ['report_status' => $data['status'], 'updated_at' => now()];
            if ($user->user_type === 'CASE_OFFICER') $changes['assigned_officer_id'] = $user->user_id;
            $affected = $update->update($changes);
            if (!$affected) abort(409, 'Kasus ini baru saja ditugaskan kepada petugas lain. Muat ulang antrean.');
            DB::table('case_actions')->insert([
                'report_id' => $report->report_id,
                'actor_id' => $user->user_id,
                'action_type' => 'STATUS_CHANGE',
                'action_description' => $data['note'],
                'action_date' => now(),
                'visibility' => 'CASE_TEAM',
            ]);
        });

        return response()->json(['ok' => true, 'status' => $data['status']]);
    }

    private function authorizedCaseQuery(Request $request, int $reportId)
    {
        $user = $request->user();
        if (!$user->institution_id || !$user->hasRole(self::CASE_ROLES)) {
            abort(403, 'Akses penanganan laporan dibatasi untuk petugas berwenang.');
        }
        $query = DB::table('bullying_reports as r')->where('r.report_id', $reportId)->where('r.institution_id', $user->institution_id);
        $this->scopeCasesForUser($query, $user, 'r');
        return $query;
    }

    private function scopeCasesForUser($query, $user, string $alias)
    {
        if ($user->user_type === 'COUNSELOR' || $user->hasRole('COUNSELOR')) {
            return $query->whereExists(function ($assignment) use ($user, $alias) {
                $assignment->selectRaw('1')->from('case_assignments as ca')->whereColumn('ca.report_id', $alias . '.report_id')
                    ->where('ca.officer_id', $user->user_id)->where('ca.assignment_status', 'ACTIVE');
            });
        }

        if ($user->user_type === 'CASE_OFFICER') {
            return $query->where(function ($scope) use ($user, $alias) {
                $scope->whereNull($alias . '.assigned_officer_id')->orWhere($alias . '.assigned_officer_id', $user->user_id)
                    ->orWhereExists(function ($assignment) use ($user, $alias) {
                        $assignment->selectRaw('1')->from('case_assignments as ca')->whereColumn('ca.report_id', $alias . '.report_id')
                            ->where('ca.officer_id', $user->user_id)->where('ca.assignment_status', 'ACTIVE');
                    });
            });
        }

        return $query;
    }

    public function submitMission(Request $request)
    {
        abort_unless($request->user()->user_type === 'STUDENT', 403, 'Pengajuan misi hanya tersedia bagi peserta didik.');
        $data = $request->validate([
            'mission_id' => ['required', 'integer', 'min:1'],
            'reflection' => ['required', 'string', 'min:10', 'max:1000'],
        ]);
        $user = $request->user();
        $levelId = DB::table('classes')->where('class_id', $user->class_id)->value('education_level_id') ?: 3;
        $mission = DB::table('missions')->where('mission_id', $data['mission_id'])->where('status', 'ACTIVE')
            ->where(function ($query) use ($user) { $query->whereNull('institution_id')->orWhere('institution_id', $user->institution_id); })
            ->where(function ($query) { $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()); })
            ->where(function ($query) { $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()); })
            ->where(function ($query) use ($levelId) { $query->whereNull('education_level_id')->orWhere('education_level_id', $levelId); })->first();
        if (!$mission) return response()->json(['error' => 'Misi tidak tersedia untuk akun ini.'], 404);
        $previous = DB::table('mission_submissions')->where('mission_id', $mission->mission_id)->where('user_id', $user->user_id)->orderByDesc('submission_id')->first();
        if ($previous && in_array($previous->verification_status, ['SUBMITTED', 'APPROVED'], true)) {
            return response()->json(['error' => $previous->verification_status === 'APPROVED' ? 'Misi ini sudah diverifikasi selesai.' : 'Pengajuan misi masih menunggu verifikasi pendamping.'], 409);
        }
          if ($previous) DB::table('mission_submissions')->where('submission_id', $previous->submission_id)->update(['submission_note' => trim($data['reflection']), 'review_note' => null, 'evidence_url' => null, 'verification_status' => 'SUBMITTED', 'verified_by' => null, 'submitted_at' => now(), 'verified_at' => null]);
        else DB::table('mission_submissions')->insert(['mission_id' => $mission->mission_id, 'user_id' => $user->user_id, 'submission_note' => trim($data['reflection']), 'evidence_url' => null, 'verification_status' => 'SUBMITTED', 'submitted_at' => now()]);

        return response()->json(['ok' => true, 'status' => 'SUBMITTED']);
    }

    public function joinCampaign(Request $request, int $campaignId)
    {
        $user = $request->user();
        abort_unless(in_array($user->user_type, ['STUDENT', 'TEACHER', 'LECTURER'], true) && $user->hasPermission('campaign.view'), 403, 'Partisipasi kampanye hanya tersedia bagi peserta dan pendidik.');
        abort_unless($user->institution_id, 403, 'Akun belum terhubung dengan institusi.');
        $campaign = DB::table('campaigns')->where('campaign_id', $campaignId)->where('institution_id', $user->institution_id)
            ->where('campaign_status', 'ACTIVE')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->first(['campaign_id']);
        abort_unless($campaign, 404, 'Kampanye tidak aktif atau tidak tersedia di institusimu.');
        if (!DB::table('campaign_participants')->where('campaign_id', $campaignId)->where('user_id', $user->user_id)->exists()) {
            DB::table('campaign_participants')->insert(['campaign_id' => $campaignId, 'user_id' => $user->user_id, 'participation_role' => $user->user_type === 'STUDENT' ? 'PARTICIPANT' : 'ORGANIZER', 'joined_at' => now()]);
        }
        return response()->json(['ok' => true, 'joined' => true]);
    }

    public function joinAmbassador(Request $request)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'STUDENT', 403, 'Program Duta Anti-Bullying hanya tersedia bagi peserta didik.');
        if ($user->consent_status !== 'GRANTED') return response()->json(['error' => 'Persetujuan akun diperlukan sebelum memulai program duta.'], 403);
        $levelId = DB::table('classes')->where('class_id', $user->class_id)->value('education_level_id') ?: 3;
        $introductoryModule = DB::table('learning_modules')->where('education_level_id', $levelId)->where('status', 'ACTIVE')->where('is_mandatory', 1)
            ->where(function ($query) use ($user) { $query->whereNull('institution_id')->orWhere('institution_id', $user->institution_id); })->orderBy('sequence_no')->first();
        if (!$introductoryModule || !DB::table('learning_enrollments as e')->where('e.user_id', $user->user_id)->where('e.module_id', $introductoryModule->module_id)->where('e.enrollment_status', 'COMPLETED')
              ->whereExists(function ($query) use ($user, $introductoryModule) { $query->selectRaw('1')->from('quizzes as q')->join('quiz_attempts as qa', 'qa.quiz_id', '=', 'q.quiz_id')->where('q.module_id', $introductoryModule->module_id)->where('q.status', 'ACTIVE')->where('qa.user_id', $user->user_id)->where('qa.attempt_status', 'EVALUATED')->whereColumn('qa.score', '>=', 'q.passing_score'); })->exists()) {
            return response()->json(['error' => 'Selesaikan materi pengenalan dan kuis pertamanya sebelum menyatakan komitmen Duta.'], 422);
        }
        $candidateLevel = DB::table('ambassador_levels')->where('level_code', 'CANDIDATE')->value('level_id');
        if (!$candidateLevel) return response()->json(['error' => 'Program duta belum disiapkan oleh administrator.'], 503);

        DB::transaction(function () use ($user, $candidateLevel) {
            if (!DB::table('ambassador_profiles')->where('user_id', $user->user_id)->exists()) {
                DB::table('ambassador_profiles')->insert(['user_id' => $user->user_id, 'level_id' => $candidateLevel, 'ambassador_number' => 'AMB-' . Str::upper(Str::random(12)), 'overall_score' => 0, 'ambassador_status' => 'CANDIDATE', 'created_at' => now()]);
            }
            if (!DB::table('ambassador_commitments')->where('user_id', $user->user_id)->where('agreed', 1)->exists()) {
                DB::table('ambassador_commitments')->insert(['user_id' => $user->user_id, 'commitment_text' => 'Saya berkomitmen untuk tidak melakukan perundungan, menghargai perbedaan, menjaga perasaan orang lain, membantu teman dengan cara yang aman, dan mencari bantuan orang dewasa tepercaya saat dibutuhkan.', 'agreed' => 1, 'agreed_at' => now()]);
            }
        });

        return response()->json(['ok' => true, 'status' => 'CANDIDATE']);
    }

    public function submitReport(Request $request)
    {
        $user = $request->user();
        if (!$user->institution_id || !$user->hasRole(self::REPORT_ROLES)) return response()->json(['error' => 'Akun ini belum memiliki akses pelaporan.'], 403);
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:report_categories,category_id'],
            'narrative' => ['required', 'string', 'min:5', 'max:5000'],
            'mode' => ['required', 'in:IDENTIFIED,CONFIDENTIAL,ANONYMOUS'],
            'reporter_type' => ['required', 'in:Saksi,Korban,Orang lain'],
            'incident_date' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'location' => ['nullable', 'string', 'max:180'],
            'safety_concern' => ['required', 'boolean'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,mp4', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf,video/mp4', 'extensions:jpg,jpeg,png,webp,pdf,mp4', 'max:10240'],
        ]);
        if ($data['mode'] === 'ANONYMOUS' && $request->hasFile('evidence')
            && !in_array($request->file('evidence')->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages(['evidence' => 'Untuk laporan anonim, bukti PDF/video belum dapat diterima karena metadata file tersebut belum dapat dibersihkan.']);
        }

        $payload = json_encode([
            'narrative' => $data['narrative'],
            'incident_date' => $data['incident_date'] ?? null,
            'incident_location' => $data['location'] ?? null,
            'reporter_type' => $data['reporter_type'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $reportNumber = 'SA-' . Str::upper(bin2hex(random_bytes(16)));
        $storedEvidencePath = null;
        try {
        DB::transaction(function () use ($data, $user, $payload, $reportNumber, $request, &$storedEvidencePath) {
        $reportId = DB::table('bullying_reports')->insertGetId([
            'report_number' => $reportNumber,
            'institution_id' => $user->institution_id,
            'reporter_user_id' => $data['mode'] === 'ANONYMOUS' ? null : $user->user_id,
            'reporter_mode' => $data['mode'],
            'category_id' => $data['category_id'],
            'incident_date' => null,
            'incident_location' => null,
            'narrative' => Crypt::encryptString($payload),
            'urgency' => 'UNASSESSED',
            'report_status' => 'SUBMITTED',
            'safety_concern' => $data['safety_concern'] ? 1 : 0,
            'submitted_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            [$path, $type, $originalName, $uploadedBy] = $this->storeReportEvidence($file, $reportId, $data['mode'] === 'ANONYMOUS', $user->user_id);
            $storedEvidencePath = $path;
            DB::table('report_evidence')->insert([
                'report_id' => $reportId, 'evidence_type' => $type, 'file_path' => $path,
                'original_filename' => $originalName,
                'uploaded_by' => $data['mode'] === 'ANONYMOUS' ? null : $uploadedBy,
                'uploaded_at' => now(), 'access_level' => 'RESTRICTED',
            ]);
        }

        DB::table('audit_logs')->insert([
            'user_id' => $data['mode'] === 'ANONYMOUS' ? null : $user->user_id,
            'action_name' => 'SAFE_REPORT_SUBMITTED', 'entity_name' => 'bullying_report', 'entity_id' => $reportId,
            'ip_address' => null, 'user_agent' => null,
            'details' => json_encode(['report_number' => $reportNumber, 'reporter_mode' => $data['mode']], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
        });
        } catch (\Throwable $exception) {
            if ($storedEvidencePath) Storage::disk('local')->delete($storedEvidencePath);
            throw $exception;
        }

        return response()->json(['ok' => true, 'report_number' => $reportNumber, 'status' => 'SUBMITTED', 'evidence_attached' => $request->hasFile('evidence')], 201);
    }

    private function storeReportEvidence(\Illuminate\Http\UploadedFile $file, int $reportId, bool $anonymous, int $userId): array
    {
        if ($anonymous) {
            $mime = $file->getMimeType();
            $formats = ['image/jpeg' => ['jpg', 'jpg'], 'image/png' => ['png', 'png'], 'image/webp' => ['webp', 'webp']];
            if (!isset($formats[$mime]) || !function_exists('imagecreatefromstring')) {
                throw ValidationException::withMessages(['evidence' => 'Pembersihan metadata gambar tidak tersedia di server; kirim laporan anonim tanpa file.']);
            }
            $dimensions = @getimagesize($file->getRealPath());
            if (!$dimensions || ($dimensions[0] * $dimensions[1]) > 20000000) {
                throw ValidationException::withMessages(['evidence' => 'Gambar tidak valid atau dimensinya terlalu besar untuk diproses aman.']);
            }
            $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
            if (!$image) throw ValidationException::withMessages(['evidence' => 'Gambar tidak dapat diproses dengan aman.']);
            ob_start();
            $written = match ($mime) {
                'image/jpeg' => imagejpeg($image, null, 90),
                'image/png' => imagepng($image, null, 6),
                'image/webp' => function_exists('imagewebp') ? imagewebp($image, null, 88) : false,
            };
            $cleanImage = ob_get_clean();
            imagedestroy($image);
            if (!$written || !$cleanImage) throw ValidationException::withMessages(['evidence' => 'Metadata gambar tidak dapat dibersihkan; kirim laporan anonim tanpa file.']);
            [$extension, $storedExtension] = $formats[$mime];
            $path = 'private/report-evidence/' . $reportId . '/' . Str::uuid() . '.' . $storedExtension;
            if (!Storage::disk('local')->put($path, $cleanImage)) throw new \RuntimeException('Gagal menyimpan bukti privat.');
            return [$path, 'IMAGE', 'bukti-laporan.' . $extension, null];
        }

        $path = $file->store('private/report-evidence/' . $reportId, 'local');
        if (!$path) throw new \RuntimeException('Gagal menyimpan bukti privat.');
        $mime = $file->getMimeType();
        $type = str_starts_with((string) $mime, 'image/') ? 'IMAGE' : ($mime === 'video/mp4' ? 'VIDEO' : 'DOCUMENT');
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'bukti-laporan.' . strtolower($file->guessExtension() ?: 'bin');
        $name = mb_substr($name, 0, 180);
        return [$path, $type, $name, $userId];
    }

    private function logSensitiveAccess(Request $request, string $event, string $entity, ?int $entityId, string $outcome, string $purpose): void
    {
        try {
            DB::table('data_access_logs')->insert([
                'user_id' => $request->user()?->user_id, 'institution_id' => $request->user()?->institution_id,
                'role_code' => $request->user()?->user_type, 'event_name' => $event, 'entity_name' => $entity,
                'entity_id' => $entityId, 'outcome' => $outcome, 'purpose' => $purpose,
                'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'created_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function recordConsent(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'consent_type' => ['required', 'in:PRIVACY_NOTICE,GUARDIAN_PROCESSING'],
            'status' => ['required', 'in:GRANTED,DECLINED,WITHDRAWN,ACKNOWLEDGED'],
            'subject_user_id' => ['nullable', 'integer', 'exists:users,user_id'],
        ]);

        $subjectId = (int) ($data['subject_user_id'] ?? $user->user_id);
        $guardianConsent = $data['consent_type'] === 'GUARDIAN_PROCESSING';
        if ($guardianConsent) {
            abort_unless($user->user_type === 'PARENT' && $subjectId !== (int) $user->user_id, 403, 'Persetujuan wali harus dicatat oleh wali untuk akun anak yang terhubung.');
            abort_unless(DB::table('guardian_links')->where('guardian_user_id', $user->user_id)->where('student_user_id', $subjectId)->whereNotNull('verified_at')->exists(), 403, 'Hubungan wali dan anak belum diverifikasi oleh institusi.');
        } else {
            abort_unless($subjectId === (int) $user->user_id, 403, 'Pengguna hanya dapat mencatat persetujuan untuk dirinya sendiri.');
        }

        $purpose = $guardianConsent
            ? 'Persetujuan wali untuk pemrosesan data dan layanan pendidikan anti-perundungan anak.'
            : 'Pemberitahuan privasi dan pemrosesan data layanan SAHABAT AI.';
        DB::transaction(function () use ($data, $user, $subjectId, $guardianConsent, $purpose) {
            DB::table('consent_records')->insert([
                'subject_user_id' => $subjectId, 'recorded_by_user_id' => $user->user_id,
                'consent_type' => $data['consent_type'], 'purpose' => $purpose,
                'policy_version' => config('privacy.policy_version'), 'status' => $data['status'],
                'legal_basis' => $guardianConsent ? 'GUARDIAN_CONSENT' : ($data['status'] === 'ACKNOWLEDGED' ? 'NOTICE' : 'CONSENT'),
                'source' => 'AUTHENTICATED_ACCOUNT', 'metadata' => json_encode(['actor_role' => $user->user_type], JSON_UNESCAPED_UNICODE),
                'recorded_at' => now(), 'withdrawn_at' => $data['status'] === 'WITHDRAWN' ? now() : null,
            ]);
            if ($guardianConsent && in_array($data['status'], ['GRANTED', 'WITHDRAWN'], true)) {
                DB::table('users')->where('user_id', $subjectId)->update([
                    'consent_status' => $data['status'] === 'GRANTED' ? 'GRANTED' : 'REVOKED', 'updated_at' => now(),
                ]);
                DB::table('guardian_links')->where('student_user_id', $subjectId)->where('guardian_user_id', $user->user_id)
                    ->update(['consent_for_child' => $data['status'] === 'GRANTED' ? 1 : 0]);
            } elseif (!$guardianConsent && $user->user_type === 'STUDENT' && in_array($data['status'], ['GRANTED', 'WITHDRAWN', 'DECLINED'], true)) {
                DB::table('users')->where('user_id', $user->user_id)->update([
                    'consent_status' => $data['status'] === 'GRANTED' ? 'GRANTED' : 'REVOKED', 'updated_at' => now(),
                ]);
            }
        });

        return response()->json(['ok' => true, 'recorded' => true], 201);
    }

    public function trackReport(Request $request)
    {
        $data = $request->validate(['report_number' => ['required', 'regex:/^SA-[A-F0-9]{32}$/']]);
        $report = DB::table('bullying_reports')->where('report_number', Str::upper($data['report_number']))
            ->where('institution_id', $request->user()->institution_id)->first(['report_status', 'submitted_at']);
        if (!$report) return response()->json(['error' => 'Kode tidak ditemukan. Periksa kembali atau hubungi petugas berwenang.'], 404);

        return response()->json(['status' => $report->report_status, 'submitted_at' => $report->submitted_at]);
    }
}
