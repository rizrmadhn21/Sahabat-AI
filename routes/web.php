<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\MissionController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\AiEscalationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::view('/privacy', 'privacy')->name('privacy');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/profile/photo', [DashboardController::class, 'profilePhoto'])->name('profile.photo');

    Route::prefix('/api')->name('api.')->group(function () {
        Route::get('/ai-escalations', [AiEscalationController::class, 'index'])->middleware('permission:ai.escalation.view')->name('ai-escalations');
        Route::post('/ai-escalations/{escalationId}/claim', [AiEscalationController::class, 'claim'])->whereNumber('escalationId')->middleware('permission:ai.escalation.view')->name('ai-escalation-claim');
        Route::post('/ai-escalations/{escalationId}/resolve', [AiEscalationController::class, 'resolve'])->whereNumber('escalationId')->middleware('permission:ai.escalation.view')->name('ai-escalation-resolve');
        Route::get('/management', [ManagementController::class, 'overview'])->name('management-overview');
        Route::post('/management/institutions', [ManagementController::class, 'createInstitution'])->middleware('permission:platform.manage')->name('management-institution-create');
        Route::patch('/management/institutions/{institutionId}', [ManagementController::class, 'updateInstitution'])->whereNumber('institutionId')->middleware('permission:platform.manage')->name('management-institution-update');
        Route::put('/management/roles/{roleId}/permissions', [ManagementController::class, 'updateRolePermissions'])->whereNumber('roleId')->middleware('permission:role.manage')->name('management-role-permissions');
        Route::post('/management/users', [ManagementController::class, 'createUser'])->middleware('permission:user.manage')->name('management-user-create');
        Route::patch('/management/users/{userId}', [ManagementController::class, 'updateUser'])->whereNumber('userId')->middleware('permission:user.manage')->name('management-user-update');
        Route::post('/management/guardian-links', [ManagementController::class, 'linkGuardian'])->middleware('permission:user.manage')->name('management-guardian-link');
        Route::post('/management/classes', [ManagementController::class, 'createClass'])->middleware('permission:class.manage')->name('management-class-create');
        Route::post('/management/modules', [ManagementController::class, 'createModule'])->middleware('permission:content.review')->name('management-module-create');
        Route::post('/management/contents', [ManagementController::class, 'createContent'])->middleware('permission:content.review')->name('management-content-create');
        Route::post('/management/quizzes', [ManagementController::class, 'createQuiz'])->middleware('permission:content.review')->name('management-quiz-create');
        Route::post('/management/quizzes/{quizId}/questions', [ManagementController::class, 'createQuizQuestion'])->whereNumber('quizId')->middleware('permission:content.review')->name('management-quiz-question-create');
        Route::post('/management/quiz-questions/{questionId}/options', [ManagementController::class, 'createQuizOption'])->whereNumber('questionId')->middleware('permission:content.review')->name('management-quiz-option-create');
        Route::post('/management/quizzes/{quizId}/activate', [ManagementController::class, 'activateQuiz'])->whereNumber('quizId')->middleware('permission:content.review')->name('management-quiz-activate');
        Route::post('/management/missions', [ManagementController::class, 'createMission'])->middleware('permission:mission.manage')->name('management-mission-create');
        Route::post('/management/campaigns', [ManagementController::class, 'createCampaign'])->middleware('permission:campaign.manage')->name('management-campaign-create');
        Route::post('/management/surveys', [ManagementController::class, 'createSurvey'])->middleware('permission:survey.manage')->name('management-survey-create');
        Route::post('/management/surveys/{surveyId}/questions', [ManagementController::class, 'createSurveyQuestion'])->whereNumber('surveyId')->middleware('permission:survey.manage')->name('management-survey-question');
        Route::post('/management/announcements', [ManagementController::class, 'announce'])->middleware('permission:notification.manage')->name('management-announcement');
        Route::get('/bootstrap', [DashboardController::class, 'bootstrap'])->name('bootstrap');
        Route::post('/notifications/read', [DashboardController::class, 'markNotificationsRead'])->name('notifications-read');
        Route::post('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::post('/consent-records', [DashboardController::class, 'recordConsent'])->name('consent-records.store');
        Route::get('/case_summary', [DashboardController::class, 'caseSummary'])->middleware('permission:report.review')->name('case-summary');
        Route::get('/cases', [DashboardController::class, 'caseQueue'])->middleware('permission:report.review')->name('cases');
        Route::get('/case-staff', [DashboardController::class, 'caseStaff'])->middleware('permission:case.assign')->name('case-staff');
        Route::get('/cases/{reportId}', [DashboardController::class, 'caseDetail'])->whereNumber('reportId')->middleware('permission:report.review')->name('case-detail');
        Route::get('/cases/{reportId}/evidence/{evidenceId}', [DashboardController::class, 'downloadEvidence'])->whereNumber('reportId')->whereNumber('evidenceId')->middleware('permission:report.review')->name('case-evidence');
        Route::patch('/cases/{reportId}', [DashboardController::class, 'updateCase'])->whereNumber('reportId')->middleware('permission:report.review')->name('case-update');
        Route::post('/cases/{reportId}/assignment', [DashboardController::class, 'assignCase'])->whereNumber('reportId')->middleware('permission:case.assign')->name('case-assignment');
        Route::get('/cases/{reportId}/support-sessions', [DashboardController::class, 'supportSessions'])->whereNumber('reportId')->middleware('permission:support.manage')->name('case-support-sessions');
        Route::post('/cases/{reportId}/support-sessions', [DashboardController::class, 'storeSupportSession'])->whereNumber('reportId')->middleware('permission:support.manage')->name('case-support-session-store');
        Route::get('/cases/{reportId}/safety-assessments', [DashboardController::class, 'safetyAssessments'])->whereNumber('reportId')->middleware('permission:support.manage')->name('case-safety-assessments');
        Route::post('/cases/{reportId}/safety-assessments', [DashboardController::class, 'storeSafetyAssessment'])->whereNumber('reportId')->middleware('permission:support.manage')->name('case-safety-assessment-store');
        Route::get('/cases/{reportId}/referrals', [DashboardController::class, 'referrals'])->whereNumber('reportId')->middleware('permission:referral.manage')->name('case-referrals');
        Route::post('/cases/{reportId}/referrals', [DashboardController::class, 'storeReferral'])->whereNumber('reportId')->middleware('permission:referral.manage')->name('case-referral-store');
        Route::get('/modules/{moduleId}', [LearningController::class, 'module'])->whereNumber('moduleId')->middleware('permission:learning.view')->name('learning.module');
        Route::post('/modules/{moduleId}/start', [LearningController::class, 'start'])->whereNumber('moduleId')->middleware('permission:learning.take')->name('learning.start');
        Route::post('/modules/{moduleId}/attempts', [LearningController::class, 'submitQuiz'])->whereNumber('moduleId')->middleware('permission:learning.take')->name('learning.submit-quiz');
        Route::post('/submit_mission', [DashboardController::class, 'submitMission'])->middleware('permission:mission.submit')->name('submit-mission');
        Route::post('/campaigns/{campaignId}/join', [DashboardController::class, 'joinCampaign'])->whereNumber('campaignId')->middleware('permission:campaign.view')->name('campaign-join');
        Route::get('/mission-submissions', [MissionController::class, 'submissions'])->middleware('permission:mission.review')->name('mission-submissions');
        Route::patch('/mission-submissions/{submissionId}', [MissionController::class, 'review'])->whereNumber('submissionId')->middleware('permission:mission.review')->name('mission-submission-review');
        Route::post('/join_ambassador', [DashboardController::class, 'joinAmbassador'])->middleware('permission:ambassador.join')->name('join-ambassador');
        Route::post('/submit_report', [DashboardController::class, 'submitReport'])->middleware('permission:report.create')->name('submit-report');
        Route::post('/track_report', [DashboardController::class, 'trackReport'])->name('track-report');
    });
});
