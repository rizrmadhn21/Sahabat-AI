<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ManagementController extends Controller
{
    public function overview(Request $request)
    {
        $user = $request->user();
        $institutionId = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('class.manage') || $user->hasPermission('platform.manage'), 403);

        $classes = DB::table('classes')->when($institutionId, fn ($q) => $q->where('classes.institution_id', $institutionId))
            ->leftJoin('users as teacher', 'teacher.user_id', '=', 'classes.homeroom_teacher_id')
            ->orderBy('classes.class_name')->get(['classes.class_id', 'classes.class_name', 'classes.academic_year', 'classes.education_level_id', 'classes.institution_id', 'teacher.full_name as teacher_name']);
        $users = $user->hasPermission('user.manage')
            ? DB::table('users as u')->when($institutionId, fn ($q) => $q->where('u.institution_id', $institutionId))
                ->leftJoin('classes as c', 'c.class_id', '=', 'u.class_id')->orderBy('u.full_name')->limit(300)
                ->get(['u.user_id', 'u.full_name', 'u.username', 'u.email', 'u.user_type', 'u.account_status', 'u.consent_status', 'u.institution_id', 'u.class_id', 'c.class_name'])
            : DB::table('users as u')->when($institutionId, fn ($q) => $q->where('u.institution_id', $institutionId))
                ->whereIn('u.user_type', ['TEACHER','LECTURER'])->orderBy('u.full_name')->limit(300)
                ->get(['u.user_id', 'u.full_name', 'u.user_type']);
        $institutions = $user->user_type === 'PLATFORM_ADMIN'
            ? DB::table('institutions')->orderBy('institution_name')->get(['institution_id', 'institution_name', 'institution_code', 'status'])
            : collect();
        $permissions = $user->user_type === 'PLATFORM_ADMIN' ? DB::table('permissions')->orderBy('module_name')->orderBy('permission_code')->get(['permission_id', 'permission_code', 'permission_name', 'module_name']) : collect();
        $rolePermissionMap = [];
        if ($user->user_type === 'PLATFORM_ADMIN') {
            foreach (DB::table('roles')->get(['role_id', 'role_code']) as $role) {
                $rolePermissionMap[$role->role_id] = DB::table('role_permissions as rp')->join('permissions as p', 'p.permission_id', '=', 'rp.permission_id')
                    ->where('rp.role_id', $role->role_id)->pluck('p.permission_id')->map(fn ($id) => (int) $id)->all();
            }
        }
        $quizzes = ($user->hasPermission('content.review') || $user->hasPermission('learning.manage'))
            ? DB::table('quizzes as q')->join('learning_modules as m', 'm.module_id', '=', 'q.module_id')
                ->when($institutionId, fn ($q) => $q->where(fn ($scope) => $scope->whereNull('m.institution_id')->orWhere('m.institution_id', $institutionId)))
                ->orderBy('m.module_title')->get(['q.quiz_id', 'q.module_id', 'q.quiz_title', 'q.passing_score', 'q.status', 'm.module_title', 'm.institution_id']) : collect();
        $quizQuestions = ($user->hasPermission('content.review') || $user->hasPermission('learning.manage'))
            ? DB::table('quiz_questions as qq')->join('quizzes as q', 'q.quiz_id', '=', 'qq.quiz_id')
                ->join('learning_modules as m', 'm.module_id', '=', 'q.module_id')
                ->when($institutionId, fn ($q) => $q->where(fn ($scope) => $scope->whereNull('m.institution_id')->orWhere('m.institution_id', $institutionId)))
                ->orderBy('q.quiz_title')->orderBy('qq.sequence_no')->get(['qq.question_id', 'qq.quiz_id', 'qq.question_text', 'qq.sequence_no', 'q.quiz_title', 'm.institution_id']) : collect();

        return response()->json([
            'classes' => $classes, 'users' => $users, 'institutions' => $institutions,
            'roles' => DB::table('roles')->orderBy('role_name')->get(['role_id', 'role_code', 'role_name']),
            'permissions' => $permissions, 'role_permission_map' => $rolePermissionMap,
            'quizzes' => $quizzes, 'quiz_questions' => $quizQuestions,
            'education_levels' => DB::table('education_levels')->orderBy('education_level_id')->get(['education_level_id', 'level_name']),
            'modules' => $user->hasPermission('content.review') || $user->hasPermission('learning.manage')
                ? DB::table('learning_modules')->when($institutionId, fn ($q) => $q->where(fn ($scope) => $scope->whereNull('institution_id')->orWhere('institution_id', $institutionId)))
                    ->orderBy('education_level_id')->orderBy('sequence_no')->get(['module_id', 'institution_id', 'education_level_id', 'module_title', 'module_description', 'sequence_no', 'is_mandatory', 'status']) : [],
            'categories' => $user->hasPermission('content.review') ? DB::table('learning_categories')->orderBy('category_name')->get(['category_id', 'category_name']) : [],
            'campaigns' => $user->hasPermission('campaign.manage') || $user->hasPermission('campaign.view')
                ? DB::table('campaigns')->when($institutionId, fn ($q) => $q->where('institution_id', $institutionId))->orderByDesc('start_date')->get() : [],
            'missions' => $user->hasPermission('mission.manage') || $user->hasPermission('mission.review')
                ? DB::table('missions')->when($institutionId, fn ($q) => $q->where(fn ($scope) => $scope->whereNull('institution_id')->orWhere('institution_id', $institutionId)))->orderBy('mission_title')->get() : [],
            'surveys' => $user->hasPermission('survey.manage') ? DB::table('surveys')->where('institution_id', $institutionId)->orderByDesc('start_date')->get() : [],
            'audit_logs' => $user->hasPermission('audit.view') ? DB::table('audit_logs as a')->leftJoin('users as u', 'u.user_id', '=', 'a.user_id')
                ->when($institutionId, fn ($q) => $q->where('u.institution_id', $institutionId))
                ->orderByDesc('a.created_at')->limit(50)->get(['a.audit_id', 'a.action_name', 'a.entity_name', 'a.entity_id', 'a.created_at', 'u.full_name as actor_name']) : [],
            'sensitive_access_logs' => $user->hasPermission('security.monitor') ? DB::table('data_access_logs as d')->leftJoin('users as u', 'u.user_id', '=', 'd.user_id')
                ->orderByDesc('d.created_at')->limit(100)->get(['d.access_log_id', 'd.event_name', 'd.entity_name', 'd.entity_id', 'd.purpose', 'd.ip_address', 'd.created_at', 'u.full_name as actor_name']) : [],
        ]);
    }

    public function createUser(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('user.manage'), 403);
        $platform = $user->user_type === 'PLATFORM_ADMIN';
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash', 'max:80', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'max:100'],
            'user_type' => ['required', Rule::in($platform ? ['STUDENT','TEACHER','LECTURER','PARENT','COUNSELOR','CASE_OFFICER','INSTITUTION_ADMIN','PLATFORM_ADMIN'] : ['STUDENT','TEACHER','LECTURER','PARENT','COUNSELOR','CASE_OFFICER','INSTITUTION_ADMIN'])],
            'institution_id' => [$platform && $request->input('user_type') !== 'PLATFORM_ADMIN' ? 'required' : 'nullable', 'integer', 'exists:institutions,institution_id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,class_id'],
        ]);
        abort_if($data['user_type'] !== null && !$user->hasPermission('role.manage'), 403, 'Perubahan role memerlukan izin role.manage.');
        $institutionId = $platform
            ? ($data['user_type'] === 'PLATFORM_ADMIN' ? (isset($data['institution_id']) ? (int) $data['institution_id'] : null) : (int) $data['institution_id'])
            : $user->institution_id;
        abort_unless($platform || $institutionId, 403, 'Admin harus terhubung ke institusi.');
        if (!empty($data['class_id'])) abort_unless(DB::table('classes')->where('class_id', $data['class_id'])->where('institution_id', $institutionId)->exists(), 422, 'Kelas harus berada di institusi yang dipilih.');
        $roleId = DB::table('roles')->where('role_code', $data['user_type'])->value('role_id');
        abort_unless($roleId, 422, 'Role belum tersedia di database.');

        $userId = DB::table('users')->insertGetId([
            'institution_id' => $institutionId, 'class_id' => $data['class_id'] ?? null,
            'full_name' => trim($data['full_name']), 'username' => $data['username'], 'email' => $data['email'] ?? null,
            'password_hash' => Hash::make($data['password']), 'user_type' => $data['user_type'],
            'account_status' => $data['user_type'] === 'STUDENT' ? 'PENDING' : 'ACTIVE',
            'consent_status' => $data['user_type'] === 'STUDENT' ? 'PENDING' : 'NOT_REQUIRED', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId]);
        $this->audit($request, 'USER_CREATED', 'user', $userId, ['user_type' => $data['user_type'], 'institution_id' => $institutionId]);
        return response()->json(['ok' => true, 'user_id' => $userId], 201);
    }

    public function updateUser(Request $request, int $userId)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('user.manage'), 403);
        $target = DB::table('users')->where('user_id', $userId)->first(['user_id', 'institution_id', 'user_type']);
        abort_unless($target && ($user->user_type === 'PLATFORM_ADMIN' || $target->institution_id === $user->institution_id), 404, 'Akun tidak ditemukan dalam cakupanmu.');
        abort_if($target->user_type === 'PLATFORM_ADMIN' && $user->user_type !== 'PLATFORM_ADMIN', 403);
        $allowedRoles = $user->user_type === 'PLATFORM_ADMIN'
            ? ['STUDENT','TEACHER','LECTURER','PARENT','COUNSELOR','CASE_OFFICER','INSTITUTION_ADMIN','PLATFORM_ADMIN']
            : ['STUDENT','TEACHER','LECTURER','PARENT','COUNSELOR','CASE_OFFICER','INSTITUTION_ADMIN'];
        $data = $request->validate([
            'account_status' => ['required', Rule::in(['ACTIVE','INACTIVE','SUSPENDED','PENDING'])],
            'user_type' => ['nullable', Rule::in($allowedRoles)],
        ]);
        abort_if(!empty($data['user_type']) && !$user->hasPermission('role.manage'), 403, 'Perubahan role memerlukan izin role.manage.');
        $effectiveType = $data['user_type'] ?? $target->user_type;
        if ($effectiveType === 'STUDENT' && $data['account_status'] === 'ACTIVE') {
            $guardianConsent = DB::table('consent_records')->where('subject_user_id', $userId)->where('consent_type', 'GUARDIAN_PROCESSING')->where('status', 'GRANTED')->exists();
            $verifiedLink = DB::table('guardian_links')->where('student_user_id', $userId)->where('consent_for_child', 1)->whereNotNull('verified_at')->exists();
            abort_unless($guardianConsent && $verifiedLink, 422, 'Akun siswa hanya bisa diaktifkan setelah persetujuan wali tercatat dan relasinya diverifikasi.');
        }
        DB::transaction(function () use ($request, $userId, $data) {
            DB::table('users')->where('user_id', $userId)->update(array_filter(['account_status' => $data['account_status'], 'user_type' => $data['user_type'] ?? null, 'updated_at' => now()]));
            if (!empty($data['user_type'])) {
                $roleId = DB::table('roles')->where('role_code', $data['user_type'])->value('role_id');
                abort_unless($roleId, 422, 'Role belum tersedia di database.');
                DB::table('user_roles')->where('user_id', $userId)->delete();
                DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId]);
            }
            $this->audit($request, 'USER_ACCESS_UPDATED', 'user', $userId, ['account_status' => $data['account_status'], 'user_type' => $data['user_type'] ?? null]);
        });
        return response()->json(['ok' => true]);
    }

    public function linkGuardian(Request $request)
    {
        $admin = $request->user();
        abort_unless($admin->user_type === 'INSTITUTION_ADMIN' && $admin->hasPermission('user.manage') && $admin->institution_id, 403);
        $data = $request->validate([
            'student_user_id' => ['required', 'integer', 'exists:users,user_id'],
            'guardian_user_id' => ['required', 'integer', 'different:student_user_id', 'exists:users,user_id'],
            'relationship_type' => ['required', Rule::in(['PARENT','LEGAL_GUARDIAN','OTHER_GUARDIAN'])],
        ]);
        $student = DB::table('users')->where('user_id', $data['student_user_id'])->where('user_type', 'STUDENT')->where('institution_id', $admin->institution_id)->first(['user_id']);
        $guardian = DB::table('users')->where('user_id', $data['guardian_user_id'])->where('user_type', 'PARENT')->where('institution_id', $admin->institution_id)->first(['user_id']);
        abort_unless($student && $guardian, 422, 'Siswa dan wali harus memiliki role yang benar di institusi ini.');
        DB::table('guardian_links')->updateOrInsert(
            ['student_user_id' => $student->user_id, 'guardian_user_id' => $guardian->user_id],
            ['relationship_type' => $data['relationship_type'], 'consent_for_child' => 0, 'verified_at' => now()]
        );
        $this->audit($request, 'GUARDIAN_LINK_VERIFIED', 'guardian_link', $student->user_id, ['guardian_user_id' => $guardian->user_id, 'verification' => 'institution_admin']);
        return response()->json(['ok' => true, 'verified' => true, 'consent_recorded' => false], 201);
    }

    public function createInstitution(Request $request)
    {
        abort_unless($request->user()->user_type === 'PLATFORM_ADMIN' && $request->user()->hasPermission('platform.manage'), 403);
        $data = $request->validate([
            'institution_code' => ['required', 'string', 'max:40', 'unique:institutions,institution_code'],
            'institution_name' => ['required', 'string', 'max:180'],
            'institution_type' => ['required', Rule::in(['PAUD_TK','SD','SMP','SMA_SMK','PERGURUAN_TINGGI','LAINNYA'])],
            'contact_email' => ['nullable', 'email', 'max:180'], 'city' => ['nullable', 'string', 'max:100'],
        ]);
        $id = DB::table('institutions')->insertGetId($data + ['status' => 'PENDING', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'INSTITUTION_CREATED', 'institution', $id, ['institution_code' => $data['institution_code']]);
        return response()->json(['ok' => true, 'institution_id' => $id], 201);
    }

    public function updateInstitution(Request $request, int $institutionId)
    {
        abort_unless($request->user()->user_type === 'PLATFORM_ADMIN' && $request->user()->hasPermission('platform.manage'), 403);
        $data = $request->validate(['status' => ['required', Rule::in(['PENDING','ACTIVE','INACTIVE'])]]);
        abort_unless(DB::table('institutions')->where('institution_id', $institutionId)->exists(), 404, 'Institusi tidak ditemukan.');
        DB::table('institutions')->where('institution_id', $institutionId)->update(['status' => $data['status'], 'updated_at' => now()]);
        $this->audit($request, 'INSTITUTION_STATUS_UPDATED', 'institution', $institutionId, $data);
        return response()->json(['ok' => true]);
    }

    public function updateRolePermissions(Request $request, int $roleId)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'PLATFORM_ADMIN' && $user->hasPermission('role.manage'), 403);
        $role = DB::table('roles')->where('role_id', $roleId)->first(['role_id', 'role_code']);
        abort_unless($role, 404, 'Role tidak ditemukan.');
        $data = $request->validate(['permission_ids' => ['present', 'array'], 'permission_ids.*' => ['integer', 'exists:permissions,permission_id']]);
        $permissionIds = array_values(array_unique(array_map('intval', $data['permission_ids'])));
        $identityPermissionId = DB::table('permissions')->where('permission_code', 'reporter.identity.view')->value('permission_id');
        if ($identityPermissionId && $role->role_code !== 'CASE_OFFICER') {
            $permissionIds = array_values(array_diff($permissionIds, [(int) $identityPermissionId]));
        }
        if ($role->role_code === 'PLATFORM_ADMIN') {
            $required = DB::table('permissions')->whereIn('permission_code', ['platform.manage','role.manage','audit.view','security.monitor','analytics.global','user.manage'])->pluck('permission_id')->map(fn ($id) => (int) $id)->all();
            $permissionIds = array_values(array_unique(array_merge($permissionIds, $required)));
        }
        DB::transaction(function () use ($request, $roleId, $role, $permissionIds) {
            DB::table('role_permissions')->where('role_id', $roleId)->delete();
            if ($permissionIds) DB::table('role_permissions')->insert(array_map(fn ($permissionId) => ['role_id' => $roleId, 'permission_id' => $permissionId], $permissionIds));
            $this->audit($request, 'ROLE_PERMISSIONS_UPDATED', 'role', $roleId, ['role_code' => $role->role_code, 'permission_ids' => $permissionIds]);
        });
        return response()->json(['ok' => true, 'permission_ids' => $permissionIds]);
    }

    public function createClass(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('class.manage') && $user->institution_id, 403);
        $data = $request->validate([
            'class_name' => ['required', 'string', 'max:100'], 'academic_year' => ['required', 'string', 'max:20'],
            'education_level_id' => ['required', 'integer', 'exists:education_levels,education_level_id'],
            'homeroom_teacher_id' => ['nullable', 'integer', 'exists:users,user_id'],
        ]);
        if (!empty($data['homeroom_teacher_id'])) abort_unless(DB::table('users')->where('user_id', $data['homeroom_teacher_id'])->where('institution_id', $user->institution_id)->whereIn('user_type', ['TEACHER','LECTURER'])->exists(), 422, 'Guru harus berasal dari institusi ini.');
        $id = DB::table('classes')->insertGetId($data + ['institution_id' => $user->institution_id, 'created_at' => now()]);
        $this->audit($request, 'CLASS_CREATED', 'class', $id, $data);
        return response()->json(['ok' => true, 'class_id' => $id], 201);
    }

    public function createModule(Request $request)
    {
        $user = $request->user();
        $scopeInstitution = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('content.review') && ($scopeInstitution || $user->user_type === 'PLATFORM_ADMIN'), 403);
        $data = $request->validate([
            'education_level_id' => ['required', 'integer', 'exists:education_levels,education_level_id'],
            'module_title' => ['required', 'string', 'max:180'], 'module_description' => ['nullable', 'string', 'max:3000'],
            'sequence_no' => ['required', 'integer', 'min:1', 'max:999'], 'is_mandatory' => ['required', 'boolean'],
        ]);
        $id = DB::table('learning_modules')->insertGetId($data + ['institution_id' => $scopeInstitution, 'status' => 'ACTIVE']);
        $this->audit($request, 'LEARNING_MODULE_CREATED', 'learning_module', $id, $data);
        return response()->json(['ok' => true, 'module_id' => $id], 201);
    }

    public function createContent(Request $request)
    {
        $user = $request->user();
        $scopeInstitution = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('content.review') && ($scopeInstitution || $user->user_type === 'PLATFORM_ADMIN'), 403);
        $data = $request->validate([
            'module_id' => ['required', 'integer', 'exists:learning_modules,module_id'],
            'category_id' => ['required', 'integer', 'exists:learning_categories,category_id'],
            'title' => ['required', 'string', 'max:180'],
            'content_type' => ['required', Rule::in(['STORY','COMIC','VIDEO','ANIMATION','GAME','ARTICLE','POSTER','MODULE'])],
            'content_body' => ['nullable', 'string', 'max:50000'], 'media_url' => ['nullable', 'url', 'max:500'],
            'difficulty' => ['required', Rule::in(['BASIC','INTERMEDIATE','ADVANCED'])],
            'sequence_no' => ['required', 'integer', 'min:1', 'max:999'],
        ]);
        $module = DB::table('learning_modules')->where('module_id', $data['module_id'])->where('institution_id', $scopeInstitution)->first(['module_id', 'education_level_id']);
        abort_unless($module, 422, 'Pilih modul milik institusimu.');
        abort_unless(!empty($data['content_body']) || !empty($data['media_url']), 422, 'Isi materi atau URL media harus diisi.');
        $contentId = DB::table('learning_contents')->insertGetId([
            'institution_id' => $scopeInstitution, 'category_id' => $data['category_id'], 'education_level_id' => $module->education_level_id,
            'title' => trim($data['title']), 'content_type' => $data['content_type'], 'content_body' => $data['content_body'] ?? null,
            'media_url' => $data['media_url'] ?? null, 'difficulty' => $data['difficulty'], 'status' => 'PUBLISHED',
            'created_by' => $user->user_id, 'published_at' => now(), 'created_at' => now(),
        ]);
        DB::table('module_contents')->insert(['module_id' => $module->module_id, 'content_id' => $contentId, 'sequence_no' => $data['sequence_no']]);
        $this->audit($request, 'LEARNING_CONTENT_PUBLISHED', 'learning_content', $contentId, ['module_id' => $module->module_id]);
        return response()->json(['ok' => true, 'content_id' => $contentId], 201);
    }

    public function createQuiz(Request $request)
    {
        $user = $request->user();
        $scopeInstitution = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('content.review') && ($scopeInstitution || $user->user_type === 'PLATFORM_ADMIN'), 403);
        $data = $request->validate([
            'module_id' => ['required', 'integer', 'exists:learning_modules,module_id'],
            'quiz_title' => ['required', 'string', 'max:160'], 'passing_score' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);
        abort_unless(DB::table('learning_modules')->where('module_id', $data['module_id'])->where('institution_id', $scopeInstitution)->exists(), 422, 'Pilih modul yang dikelola oleh akunmu.');
        $id = DB::table('quizzes')->insertGetId(['module_id' => $data['module_id'], 'quiz_title' => trim($data['quiz_title']), 'passing_score' => $data['passing_score'], 'status' => 'INACTIVE']);
        $this->audit($request, 'QUIZ_CREATED', 'quiz', $id, ['module_id' => $data['module_id']]);
        return response()->json(['ok' => true, 'quiz_id' => $id], 201);
    }

    public function createQuizQuestion(Request $request, int $quizId)
    {
        $user = $request->user();
        $scopeInstitution = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('content.review') && ($scopeInstitution || $user->user_type === 'PLATFORM_ADMIN'), 403);
        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:5000'], 'question_type' => ['required', Rule::in(['SINGLE_CHOICE','TRUE_FALSE'])],
            'points' => ['required', 'numeric', 'min:0.1', 'max:100'], 'sequence_no' => ['required', 'integer', 'min:1', 'max:200'],
        ]);
        $quiz = DB::table('quizzes as q')->join('learning_modules as m', 'm.module_id', '=', 'q.module_id')->where('q.quiz_id', $quizId)->where('m.institution_id', $scopeInstitution)->first(['q.quiz_id']);
        abort_unless($quiz, 404, 'Kuis tidak ditemukan di cakupanmu.');
        $id = DB::table('quiz_questions')->insertGetId($data + ['quiz_id' => $quizId]);
        DB::table('quizzes')->where('quiz_id', $quizId)->update(['status' => 'INACTIVE']);
        $this->audit($request, 'QUIZ_QUESTION_CREATED', 'quiz_question', $id, ['quiz_id' => $quizId]);
        return response()->json(['ok' => true, 'question_id' => $id], 201);
    }

    public function createQuizOption(Request $request, int $questionId)
    {
        $user = $request->user();
        $scopeInstitution = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('content.review') && ($scopeInstitution || $user->user_type === 'PLATFORM_ADMIN'), 403);
        $data = $request->validate([
            'option_text' => ['required', 'string', 'max:2000'], 'is_correct' => ['required', 'boolean'], 'feedback' => ['nullable', 'string', 'max:1000'],
        ]);
        $question = DB::table('quiz_questions as qq')->join('quizzes as q', 'q.quiz_id', '=', 'qq.quiz_id')->join('learning_modules as m', 'm.module_id', '=', 'q.module_id')
            ->where('qq.question_id', $questionId)->where('m.institution_id', $scopeInstitution)->first(['qq.question_id', 'q.quiz_id']);
        abort_unless($question, 404, 'Pertanyaan tidak ditemukan di cakupanmu.');
        $id = DB::table('quiz_options')->insertGetId(['question_id' => $questionId, 'option_text' => trim($data['option_text']), 'is_correct' => $data['is_correct'], 'feedback' => isset($data['feedback']) ? trim($data['feedback']) : null]);
        DB::table('quizzes')->where('quiz_id', $question->quiz_id)->update(['status' => 'INACTIVE']);
        $this->audit($request, 'QUIZ_OPTION_CREATED', 'quiz_option', $id, ['quiz_id' => $question->quiz_id]);
        return response()->json(['ok' => true, 'option_id' => $id], 201);
    }

    public function activateQuiz(Request $request, int $quizId)
    {
        $user = $request->user();
        $scopeInstitution = $user->user_type === 'PLATFORM_ADMIN' ? null : $user->institution_id;
        abort_unless($user->hasPermission('content.review') && ($scopeInstitution || $user->user_type === 'PLATFORM_ADMIN'), 403);
        $quiz = DB::table('quizzes as q')->join('learning_modules as m', 'm.module_id', '=', 'q.module_id')->where('q.quiz_id', $quizId)->where('m.institution_id', $scopeInstitution)->first(['q.quiz_id', 'q.module_id']);
        abort_unless($quiz, 404, 'Kuis tidak ditemukan di cakupanmu.');
        $contentCount = DB::table('module_contents as mc')->join('learning_contents as lc', 'lc.content_id', '=', 'mc.content_id')
            ->where('mc.module_id', $quiz->module_id)->where('lc.status', 'PUBLISHED')
            ->where(function ($query) use ($scopeInstitution) { $query->whereNull('lc.institution_id')->orWhere('lc.institution_id', $scopeInstitution); })->count();
        $questions = DB::table('quiz_questions')->where('quiz_id', $quizId)->get(['question_id', 'question_type']);
        abort_unless($contentCount > 0 && $questions->isNotEmpty(), 422, 'Tambahkan konten terbit dan pertanyaan sebelum mengaktifkan kuis.');
        foreach ($questions as $question) {
            $options = DB::table('quiz_options')->where('question_id', $question->question_id);
            $optionCount = (clone $options)->count();
            $correctCount = (clone $options)->where('is_correct', 1)->count();
            abort_unless($optionCount >= 2 && $correctCount === 1, 422, 'Setiap pertanyaan memerlukan sedikitnya dua opsi dan tepat satu jawaban benar.');
            if ($question->question_type === 'TRUE_FALSE') abort_unless($optionCount === 2, 422, 'Pertanyaan benar/salah harus memiliki tepat dua opsi.');
        }
        DB::transaction(function () use ($request, $quiz) {
            DB::table('quizzes')->where('module_id', $quiz->module_id)->update(['status' => 'INACTIVE']);
            DB::table('quizzes')->where('quiz_id', $quiz->quiz_id)->update(['status' => 'ACTIVE']);
            $this->audit($request, 'QUIZ_ACTIVATED', 'quiz', $quiz->quiz_id, ['module_id' => $quiz->module_id]);
        });
        return response()->json(['ok' => true]);
    }

    public function createMission(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('mission.manage') && $user->institution_id, 403);
        $data = $request->validate([
            'education_level_id' => ['nullable', 'integer', 'exists:education_levels,education_level_id'],
            'mission_title' => ['required', 'string', 'max:160'], 'mission_description' => ['required', 'string', 'max:3000'],
            'mission_type' => ['required', Rule::in(['KINDNESS','EDUCATION','CAMPAIGN','SIMULATION'])],
            'points_reward' => ['nullable', 'integer', 'min:0', 'max:500'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $id = DB::table('missions')->insertGetId($data + ['institution_id' => $user->institution_id, 'created_by' => $user->user_id, 'status' => 'ACTIVE']);
        $this->audit($request, 'MISSION_CREATED', 'mission', $id, ['mission_title' => $data['mission_title']]);
        return response()->json(['ok' => true, 'mission_id' => $id], 201);
    }

    public function createCampaign(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('campaign.manage') && $user->institution_id, 403);
        $data = $request->validate([
            'campaign_title' => ['required', 'string', 'max:180'], 'campaign_description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'campaign_status' => ['required', Rule::in(['DRAFT','ACTIVE','COMPLETED','CANCELLED'])],
        ]);
        $id = DB::table('campaigns')->insertGetId($data + ['institution_id' => $user->institution_id, 'created_by' => $user->user_id]);
        $this->audit($request, 'CAMPAIGN_CREATED', 'campaign', $id, ['campaign_title' => $data['campaign_title']]);
        return response()->json(['ok' => true, 'campaign_id' => $id], 201);
    }

    public function createSurvey(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('survey.manage') && $user->institution_id, 403);
        $data = $request->validate([
            'survey_title' => ['required', 'string', 'max:180'], 'survey_purpose' => ['required', 'string', 'max:180'],
            'survey_phase' => ['required', Rule::in(['PRE_TEST','POST_TEST','PERIODIC'])], 'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'status' => ['required', Rule::in(['DRAFT','ACTIVE','CLOSED'])],
        ]);
        $id = DB::table('surveys')->insertGetId($data + ['institution_id' => $user->institution_id, 'created_by' => $user->user_id]);
        $this->audit($request, 'SURVEY_CREATED', 'survey', $id, ['survey_title' => $data['survey_title']]);
        return response()->json(['ok' => true, 'survey_id' => $id], 201);
    }

    public function createSurveyQuestion(Request $request, int $surveyId)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('survey.manage') && $user->institution_id, 403);
        abort_unless(DB::table('surveys')->where('survey_id', $surveyId)->where('institution_id', $user->institution_id)->exists(), 404, 'Survei tidak ditemukan di institusimu.');
        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:3000'],
            'question_type' => ['required', Rule::in(['LIKERT','SINGLE_CHOICE','TEXT'])],
            'sequence_no' => ['required', 'integer', 'min:1', 'max:200'],
        ]);
        $id = DB::table('survey_questions')->insertGetId($data + ['survey_id' => $surveyId]);
        $this->audit($request, 'SURVEY_QUESTION_CREATED', 'survey_question', $id, ['survey_id' => $surveyId]);
        return response()->json(['ok' => true, 'survey_question_id' => $id], 201);
    }

    public function announce(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('notification.manage') && $user->institution_id, 403);
        $data = $request->validate([
            'notification_title' => ['required', 'string', 'max:180'], 'notification_message' => ['required', 'string', 'max:3000'],
            'audience' => ['required', Rule::in(['ALL','STUDENT','TEACHER','PARENT'])],
        ]);
        $recipients = DB::table('users')->where('institution_id', $user->institution_id)->where('account_status', 'ACTIVE')
            ->when($data['audience'] !== 'ALL', fn ($q) => $q->where('user_type', $data['audience']))->pluck('user_id');
        foreach ($recipients->chunk(500) as $chunk) {
            $rows = $chunk->map(fn ($id) => ['user_id' => $id, 'notification_title' => trim($data['notification_title']), 'notification_message' => trim($data['notification_message']), 'notification_type' => 'SYSTEM', 'is_read' => 0, 'created_at' => now()])->all();
            DB::table('notifications')->insert($rows);
        }
        $this->audit($request, 'INSTITUTION_ANNOUNCEMENT_SENT', 'notification', null, ['recipients' => $recipients->count(), 'audience' => $data['audience']]);
        return response()->json(['ok' => true, 'recipients' => $recipients->count()], 201);
    }

    private function audit(Request $request, string $action, string $entity, ?int $id, array $details): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->user_id, 'action_name' => $action, 'entity_name' => $entity, 'entity_id' => $id,
            'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
    }
}
