<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LearningController extends Controller
{
    public function module(Request $request, int $moduleId)
    {
        $module = $this->findModuleForUser($request, $moduleId);
        if (!$this->hasPassedPrerequisites($request->user()->user_id, $module)) {
            return response()->json(['error' => 'Selesaikan materi dan kuis wajib sebelumnya untuk membuka modul ini.'], 422);
        }
        $contents = DB::table('module_contents as mc')
            ->join('learning_contents as lc', 'lc.content_id', '=', 'mc.content_id')
            ->leftJoin('learning_categories as cat', 'cat.category_id', '=', 'lc.category_id')
            ->where('mc.module_id', $moduleId)->where('lc.status', 'PUBLISHED')
            ->where(function ($query) use ($request) { $query->whereNull('lc.institution_id')->orWhere('lc.institution_id', $request->user()->institution_id); })
            ->orderBy('mc.sequence_no')->get(['lc.content_id', 'lc.title', 'lc.content_type', 'lc.content_body', 'lc.difficulty', 'cat.category_name']);
        $quiz = DB::table('quizzes')->where('module_id', $moduleId)->where('status', 'ACTIVE')->first();
        if ($contents->isEmpty() || !$quiz) return response()->json(['error' => 'Materi atau kuis modul ini belum disiapkan. Hubungi pengelola pembelajaran.'], 503);
        $questions = DB::table('quiz_questions as q')->where('q.quiz_id', $quiz->quiz_id)->orderBy('q.sequence_no')->get(['q.question_id', 'q.question_text', 'q.question_type', 'q.sequence_no']);
        if ($questions->isEmpty()) return response()->json(['error' => 'Kuis modul ini belum memiliki soal.'], 503);
        $questionIds = $questions->pluck('question_id');
        $options = DB::table('quiz_options')->whereIn('question_id', $questionIds)->orderBy('option_id')->get(['option_id', 'question_id', 'option_text']);
        $byQuestion = $options->groupBy('question_id');
        $questions = $questions->map(function ($question) use ($byQuestion) {
            $question->options = $byQuestion->get($question->question_id, collect())->values();
            return $question;
        });
        $attempts = DB::table('quiz_attempts')->where('quiz_id', $quiz->quiz_id)->where('user_id', $request->user()->user_id);

        return response()->json([
            'module' => $module,
            'contents' => $contents,
            'quiz' => ['quiz_id' => (int) $quiz->quiz_id, 'title' => $quiz->quiz_title, 'passing_score' => (float) $quiz->passing_score, 'questions' => $questions],
            'attempt_count' => (clone $attempts)->where('attempt_status', 'EVALUATED')->count(),
            'best_score' => (float) ((clone $attempts)->where('attempt_status', 'EVALUATED')->max('score') ?? 0),
            'enrollment_status' => DB::table('learning_enrollments')->where('user_id', $request->user()->user_id)->where('module_id', $moduleId)->value('enrollment_status') ?? 'NOT_STARTED',
        ]);
    }

    public function start(Request $request, int $moduleId)
    {
        $this->requireStudent($request);
        $module = $this->findModuleForUser($request, $moduleId);
        if (!$this->hasPassedPrerequisites($request->user()->user_id, $module)) {
            return response()->json(['error' => 'Selesaikan materi dan kuis wajib sebelumnya terlebih dahulu.'], 422);
        }
        if (!DB::table('module_contents as mc')->join('learning_contents as lc', 'lc.content_id', '=', 'mc.content_id')->where('mc.module_id', $moduleId)->where('lc.status', 'PUBLISHED')
            ->where(function ($query) use ($request) { $query->whereNull('lc.institution_id')->orWhere('lc.institution_id', $request->user()->institution_id); })->exists()) {
            return response()->json(['error' => 'Materi untuk modul ini belum tersedia.'], 503);
        }

        $userId = $request->user()->user_id;
        DB::transaction(function () use ($userId, $moduleId) {
            $enrollment = DB::table('learning_enrollments')->where('user_id', $userId)->where('module_id', $moduleId)->first();
            $passed = $this->hasPassedModuleQuiz($userId, $moduleId);
            if ($enrollment) {
                if (!$passed && $enrollment->enrollment_status !== 'IN_PROGRESS') {
                    DB::table('learning_enrollments')->where('enrollment_id', $enrollment->enrollment_id)->update([
                        'progress_percent' => 25, 'enrollment_status' => 'IN_PROGRESS', 'started_at' => $enrollment->started_at ?: now(), 'completed_at' => null,
                    ]);
                } elseif (!$passed) {
                    DB::table('learning_enrollments')->where('enrollment_id', $enrollment->enrollment_id)->update(['progress_percent' => max(25, min(60, (float) $enrollment->progress_percent))]);
                }
            } else {
                DB::table('learning_enrollments')->insert(['user_id' => $userId, 'module_id' => $moduleId, 'progress_percent' => 25, 'enrollment_status' => 'IN_PROGRESS', 'started_at' => now()]);
            }
        });
        return response()->json(['ok' => true]);
    }

    public function submitQuiz(Request $request, int $moduleId)
    {
        $this->requireStudent($request);
        $payload = $request->validate([
            'quiz_id' => ['required', 'integer', 'min:1'],
            'answers' => ['required', 'array', 'min:1', 'max:30'],
            'answers.*.question_id' => ['required', 'integer', 'distinct'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);
        $module = $this->findModuleForUser($request, $moduleId);
        if (!$this->hasPassedPrerequisites($request->user()->user_id, $module)) {
            return response()->json(['error' => 'Selesaikan modul wajib sebelumnya untuk membuka kuis ini.'], 422);
        }
        $quiz = DB::table('quizzes')->where('quiz_id', $payload['quiz_id'])->where('module_id', $moduleId)->where('status', 'ACTIVE')->first();
        $enrollment = DB::table('learning_enrollments')->where('user_id', $request->user()->user_id)->where('module_id', $moduleId)->first();
        if (!$quiz || !$enrollment) return response()->json(['error' => 'Mulai materi terlebih dahulu sebelum mengerjakan kuis.'], 422);
        $questions = DB::table('quiz_questions')->where('quiz_id', $quiz->quiz_id)->orderBy('sequence_no')->get();
        if ($questions->isEmpty() || count($payload['answers']) !== $questions->count()) {
            throw ValidationException::withMessages(['answers' => 'Jawab semua pertanyaan sebelum mengirim kuis.']);
        }
        $answers = collect($payload['answers'])->keyBy('question_id');
        if ($answers->count() !== $questions->count() || $questions->contains(fn ($question) => !$answers->has($question->question_id))) {
            throw ValidationException::withMessages(['answers' => 'Jawaban tidak cocok dengan soal kuis ini.']);
        }

        $result = DB::transaction(function () use ($request, $module, $moduleId, $quiz, $questions, $answers, $enrollment) {
            $userId = $request->user()->user_id;
            $attemptId = DB::table('quiz_attempts')->insertGetId(['quiz_id' => $quiz->quiz_id, 'user_id' => $userId, 'score' => 0, 'attempt_status' => 'STARTED', 'started_at' => now()]);
            $correctCount = 0;
            $possiblePoints = (float) $questions->sum('points');
            $awarded = 0.0;
            $feedback = [];
            foreach ($questions as $question) {
                $answer = $answers->get($question->question_id);
                $option = DB::table('quiz_options')->where('option_id', $answer['option_id'])->where('question_id', $question->question_id)->first();
                if (!$option) throw ValidationException::withMessages(['answers' => 'Salah satu pilihan jawaban tidak valid.']);
                $points = (float) ($option->is_correct ? $question->points : 0);
                $awarded += $points;
                if ($option->is_correct) $correctCount++;
                DB::table('quiz_answers')->insert(['attempt_id' => $attemptId, 'question_id' => $question->question_id, 'selected_option_id' => $option->option_id, 'answer_text' => null, 'awarded_points' => $points]);
                $feedback[] = ['question_id' => (int) $question->question_id, 'correct' => (bool) $option->is_correct, 'message' => $option->feedback];
            }
            $score = $possiblePoints > 0 ? round($awarded * 100 / $possiblePoints, 2) : 0;
            $passed = $score >= (float) $quiz->passing_score;
            DB::table('quiz_attempts')->where('attempt_id', $attemptId)->update(['score' => $score, 'attempt_status' => 'EVALUATED', 'submitted_at' => now()]);

            $competencyCode = [1 => 'AWARENESS', 2 => 'EMPATHY', 3 => 'EMPATHY', 4 => 'PROTECTION', 5 => 'PREVENTION', 6 => 'INSPIRATION'][(int) $module->sequence_no] ?? 'AWARENESS';
            $competencyId = DB::table('ambassador_competencies')->where('competency_code', $competencyCode)->value('competency_id');
            if ($competencyId) DB::table('competency_assessments')->insert(['user_id' => $userId, 'competency_id' => $competencyId, 'assessor_id' => null, 'assessment_type' => 'QUIZ', 'score' => $score, 'feedback' => "Kuis {$quiz->quiz_title}: {$correctCount}/{$questions->count()} jawaban benar.", 'assessed_at' => now()]);

            $alreadyPassed = $this->hasPassedModuleQuiz($userId, $moduleId);
            $moduleComplete = $passed || $alreadyPassed;
            DB::table('learning_enrollments')->where('enrollment_id', $enrollment->enrollment_id)->update([
                'progress_percent' => $moduleComplete ? 100 : 60,
                'enrollment_status' => $moduleComplete ? 'COMPLETED' : 'IN_PROGRESS',
                'completed_at' => $moduleComplete ? ($enrollment->completed_at ?: now()) : null,
            ]);
            $ambassador = $this->updateAmbassadorProgress($userId, (int) $module->education_level_id, $request->user()->institution_id);
            return ['score' => $score, 'passed' => $passed, 'module_complete' => $moduleComplete, 'passing_score' => (float) $quiz->passing_score, 'correct_count' => $correctCount, 'question_count' => $questions->count(), 'feedback' => $feedback, 'ambassador' => $ambassador];
        });

        return response()->json(['ok' => true] + $result);
    }

    private function findModuleForUser(Request $request, int $moduleId): object
    {
        $levelId = (int) DB::table('classes')->where('class_id', $request->user()->class_id)->value('education_level_id');
        if (!$levelId) $levelId = 3;
        $module = DB::table('learning_modules')->where('module_id', $moduleId)->where('education_level_id', $levelId)->where('status', 'ACTIVE')
            ->where(function ($query) use ($request) { $query->whereNull('institution_id')->orWhere('institution_id', $request->user()->institution_id); })->first();
        abort_unless($module, 404, 'Modul tidak tersedia untuk jenjang akun ini.');
        return $module;
    }

    private function requireStudent(Request $request): void
    {
        abort_unless($request->user()->user_type === 'STUDENT', 403, 'Aksi belajar ini hanya tersedia bagi peserta didik.');
    }

    private function hasPassedPrerequisites(int $userId, object $module): bool
    {
        return !DB::table('learning_modules as pr')
            ->where('pr.education_level_id', $module->education_level_id)->where('pr.institution_id', $module->institution_id)
            ->where('pr.is_mandatory', 1)->where('pr.sequence_no', '<', $module->sequence_no)
            ->whereNotExists(function ($query) use ($userId) {
                $query->selectRaw('1')->from('learning_enrollments as e')->join('quizzes as q', 'q.module_id', '=', 'e.module_id')
                    ->join('quiz_attempts as qa', 'qa.quiz_id', '=', 'q.quiz_id')
                    ->whereColumn('e.module_id', 'pr.module_id')->where('e.user_id', $userId)->where('e.enrollment_status', 'COMPLETED')
                    ->where('q.status', 'ACTIVE')->where('qa.user_id', $userId)->where('qa.attempt_status', 'EVALUATED')->whereColumn('qa.score', '>=', 'q.passing_score');
            })->exists();
    }

    private function hasPassedModuleQuiz(int $userId, int $moduleId): bool
    {
        return DB::table('quizzes as q')->join('quiz_attempts as qa', 'qa.quiz_id', '=', 'q.quiz_id')
            ->where('q.module_id', $moduleId)->where('q.status', 'ACTIVE')->where('qa.user_id', $userId)
            ->where('qa.attempt_status', 'EVALUATED')->whereColumn('qa.score', '>=', 'q.passing_score')->exists();
    }

    private function updateAmbassadorProgress(int $userId, int $levelId, ?int $institutionId): array
    {
        $profile = DB::table('ambassador_profiles')->where('user_id', $userId)->lockForUpdate()->first();
        if (!$profile) return ['qualified' => false];
        $mandatoryCount = DB::table('learning_modules')->where('education_level_id', $levelId)
            ->where(function ($query) use ($institutionId) { $query->whereNull('institution_id')->orWhere('institution_id', $institutionId); })
            ->where('is_mandatory', 1)->where('status', 'ACTIVE')->count();
        $passedCount = DB::table('learning_enrollments as e')->join('learning_modules as m', 'm.module_id', '=', 'e.module_id')
            ->where('e.user_id', $userId)->where('m.education_level_id', $levelId)->where('e.enrollment_status', 'COMPLETED')->where('m.is_mandatory', 1)
            ->where(function ($query) use ($institutionId) { $query->whereNull('m.institution_id')->orWhere('m.institution_id', $institutionId); })
            ->whereExists(function ($query) use ($userId) { $query->selectRaw('1')->from('quizzes as q')->join('quiz_attempts as qa', 'qa.quiz_id', '=', 'q.quiz_id')->whereColumn('q.module_id', 'm.module_id')->where('q.status', 'ACTIVE')->where('qa.user_id', $userId)->where('qa.attempt_status', 'EVALUATED')->whereColumn('qa.score', '>=', 'q.passing_score'); })->count();
        $scores = DB::table('ambassador_competencies as c')->leftJoin('competency_assessments as a', function ($join) use ($userId) { $join->on('a.competency_id', '=', 'c.competency_id')->where('a.user_id', '=', $userId); })
            ->groupBy('c.competency_id', 'c.competency_code', 'c.weight_percent')->get(['c.competency_code', 'c.weight_percent', DB::raw('COALESCE(MAX(a.score),0) as score')]);
        $overall = $scores->sum(fn ($item) => (float) $item->score * (float) $item->weight_percent / 100);
        $qualified = $mandatoryCount > 0 && $passedCount >= $mandatoryCount && $scores->isNotEmpty() && $overall >= 75;
        DB::table('ambassador_profiles')->where('ambassador_id', $profile->ambassador_id)->update(['overall_score' => round($overall, 2)]);
        if ($qualified && $profile->ambassador_status === 'CANDIDATE') {
            $sahabatLevel = DB::table('ambassador_levels')->where('level_code', 'SAHABAT')->value('level_id');
            if ($sahabatLevel) {
                DB::table('ambassador_profiles')->where('ambassador_id', $profile->ambassador_id)->update(['level_id' => $sahabatLevel, 'ambassador_status' => 'ACTIVE', 'appointed_at' => now()->toDateString()]);
                DB::table('ambassador_level_history')->insert(['ambassador_id' => $profile->ambassador_id, 'old_level_id' => $profile->level_id, 'new_level_id' => $sahabatLevel, 'change_reason' => 'Menyelesaikan seluruh modul wajib dan memenuhi ambang kompetensi 75.', 'changed_by' => null, 'changed_at' => now()]);
                foreach (['DIGITAL_CARD', 'CERTIFICATE'] as $type) {
                    if (!DB::table('digital_credentials')->where('ambassador_id', $profile->ambassador_id)->where('credential_type', $type)->exists()) {
                        DB::table('digital_credentials')->insert(['ambassador_id' => $profile->ambassador_id, 'credential_number' => 'SAH-' . strtoupper(bin2hex(random_bytes(10))), 'credential_type' => $type, 'issued_at' => now(), 'credential_status' => 'ACTIVE']);
                    }
                }
            }
        }
        return ['qualified' => $qualified, 'overall_score' => round($overall, 2), 'completed_mandatory' => $passedCount, 'mandatory_total' => $mandatoryCount];
    }
}
