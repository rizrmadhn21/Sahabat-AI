<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MissionController extends Controller
{
    public function submissions(Request $request)
    {
        $user = $request->user();
        abort_unless($user->institution_id && in_array($user->user_type, ['TEACHER', 'LECTURER', 'INSTITUTION_ADMIN'], true), 403, 'Daftar ini hanya tersedia bagi pendamping dan admin institusi.');
        $query = DB::table('mission_submissions as ms')->join('missions as m', 'm.mission_id', '=', 'ms.mission_id')
            ->join('users as student', 'student.user_id', '=', 'ms.user_id')
            ->join('classes as c', 'c.class_id', '=', 'student.class_id')
            ->where('student.institution_id', $user->institution_id)->where('ms.verification_status', 'SUBMITTED');
        if (in_array($user->user_type, ['TEACHER', 'LECTURER'], true)) {
            $classIds = DB::table('classes')->where('institution_id', $user->institution_id)->where('homeroom_teacher_id', $user->user_id)->pluck('class_id');
            if ($user->class_id && !$classIds->contains((int) $user->class_id)) $classIds->push((int) $user->class_id);
            if ($classIds->isEmpty()) return response()->json(['submissions' => []]);
            $query->whereIn('student.class_id', $classIds);
        }
        $submissions = $query->orderBy('ms.submitted_at')->limit(100)->get([
            'ms.submission_id', 'ms.submission_note', 'ms.submitted_at', 'm.mission_title', 'student.full_name', 'c.class_name',
        ]);
        return response()->json(['submissions' => $submissions]);
    }

    public function review(Request $request, int $submissionId)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:APPROVED,REVISION_REQUIRED,REJECTED'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $user = $request->user();
        abort_unless($user->institution_id && in_array($user->user_type, ['TEACHER', 'LECTURER', 'INSTITUTION_ADMIN'], true), 403, 'Aksi ini hanya tersedia bagi pendamping institusi.');
        if ($data['decision'] !== 'APPROVED' && mb_strlen(trim($data['note'] ?? '')) < 5) {
            return response()->json(['error' => 'Tuliskan arahan singkat yang aman agar siswa tahu langkah berikutnya.'], 422);
        }
        $query = DB::table('mission_submissions as ms')->join('users as student', 'student.user_id', '=', 'ms.user_id')
            ->where('ms.submission_id', $submissionId)->where('student.institution_id', $user->institution_id)->where('ms.verification_status', 'SUBMITTED');
        if (in_array($user->user_type, ['TEACHER', 'LECTURER'], true)) {
            $classIds = DB::table('classes')->where('institution_id', $user->institution_id)->where('homeroom_teacher_id', $user->user_id)->pluck('class_id');
            if ($user->class_id && !$classIds->contains((int) $user->class_id)) $classIds->push((int) $user->class_id);
            $query->whereIn('student.class_id', $classIds);
        }
        $submission = $query->first(['ms.submission_id', 'ms.user_id', 'ms.mission_id']);
        if (!$submission) return response()->json(['error' => 'Pengajuan tidak ditemukan atau berada di luar kelas/institusi yang menjadi kewenanganmu.'], 404);

        DB::transaction(function () use ($data, $user, $submission) {
            DB::table('mission_submissions')->where('submission_id', $submission->submission_id)->update([
                'verification_status' => $data['decision'], 'verified_by' => $user->user_id, 'verified_at' => now(),
                'review_note' => trim($data['note'] ?? '') ?: null,
            ]);
            DB::table('notifications')->insert([
                'user_id' => $submission->user_id,
                'notification_title' => $data['decision'] === 'APPROVED' ? 'Misi kamu telah diverifikasi' : 'Ada arahan untuk misi kamu',
                'notification_message' => trim($data['note'] ?? '') ?: 'Refleksi misimu sudah ditinjau oleh pendamping.',
                'notification_type' => 'SYSTEM',
                'reference_type' => 'mission_submission',
                'reference_id' => $submission->submission_id,
                'is_read' => 0,
                'created_at' => now(),
            ]);
            DB::table('audit_logs')->insert([
                'user_id' => $user->user_id, 'action_name' => 'MISSION_' . $data['decision'], 'entity_name' => 'mission_submission',
                'entity_id' => $submission->submission_id, 'ip_address' => request()->ip(), 'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                'details' => json_encode(['student_user_id' => $submission->user_id, 'mission_id' => $submission->mission_id, 'review_note' => $data['note'] ?? null], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
            ]);
        });
        return response()->json(['ok' => true, 'decision' => $data['decision']]);
    }
}
