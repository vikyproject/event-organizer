<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\Api\SurveyController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\VenueMapController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\FinancialController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\CommitteeController;
use App\Http\Controllers\Api\LogisticsController;
use App\Http\Controllers\Api\LivePublicController;
use App\Http\Controllers\Api\TournamentController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\PerformanceController;
use App\Http\Controllers\Api\FormBuilderController;
use App\Http\Controllers\Api\SponsorshipController;
use App\Http\Controllers\Api\VenueLayoutController;
use App\Http\Controllers\Api\ParticipantController;
use App\Http\Controllers\Api\LiveSessionController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TaskTemplateController;
use App\Http\Controllers\Api\KnowledgeBaseController;
use App\Http\Controllers\Api\RiskAssessmentController;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Public routes — tidak butuh login
Route::prefix('public')->group(function () {
    Route::get('/events',                               [PublicController::class, 'events']);
    Route::get('/events/{slug}',                        [PublicController::class, 'eventDetail']);
    Route::get('/events/{slug}/forms',                  [PublicController::class, 'eventForms']);
    Route::get('/events/{slug}/venue-map',              [PublicController::class, 'venueMap']);
    Route::get('/events/{slug}/venue-layouts',          [PublicController::class, 'venueLayouts']);
    Route::post('/events/{slug}/register',              [PublicController::class, 'register']);
    Route::post('/events/{slug}/check-registration',    [PublicController::class, 'checkRegistration']);
    Route::get('/events/{eventId}/survey-questions',    fn($eventId) => response()->json(['data' => \App\Models\SurveyQuestion::where('event_id', $eventId)->orderBy('order')->get()]));
    Route::post('/events/{eventId}/survey-response',    [SurveyController::class, 'submitResponse']);
});

Route::get('/public/forms/{formId}',        [PublicController::class, 'getForm']);
Route::post('/public/forms/{formId}/submit',[PublicController::class, 'submitForm']);

// Chatbot
Route::post('/chatbot/public', [ChatbotController::class, 'publicChat']);

//survey
Route::get('/public/events/{eventId}/survey-questions', function ($eventId) {
    $questions = \App\Models\SurveyQuestion::where('event_id', $eventId)->orderBy('order')->get();
    return response()->json(['data' => $questions]);
});
Route::post('/public/events/{eventId}/survey-response', [SurveyController::class, 'submitResponse']);

//certificate
Route::get('/verify-certificate/{code}', [CertificateController::class, 'verify']);

// Live session public
Route::post('/live/join',                           [LivePublicController::class, 'join'])->withoutMiddleware('auth:sanctum');
Route::post('/live/polls/{poll}/vote',              [LivePublicController::class, 'vote'])->withoutMiddleware('auth:sanctum');
Route::post('/live/sessions/{liveSession}/ask',     [LivePublicController::class, 'askQuestion'])->withoutMiddleware('auth:sanctum');
Route::post('/live/questions/{question}/upvote',    [LivePublicController::class, 'upvoteQuestion'])->withoutMiddleware('auth:sanctum');
Route::get('/live/sessions/{liveSession}/stream',   [LivePublicController::class, 'participantStream'])->withoutMiddleware('auth:sanctum');

// Protected routes admin
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/documents/{document}/file', [DocumentController::class, 'serveFile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Events & Organizations
    Route::apiResource('events', EventController::class);
    Route::apiResource('organizations', OrganizationController::class);

    // AI Routes
    Route::prefix('ai')->group(function () {
        Route::post('/concept',  [AiController::class, 'generateConcept']);
        Route::post('/proposal', [AiController::class, 'generateProposal']);
        Route::post('/rundown',  [AiController::class, 'generateRundown']);
        Route::post('/letter',   [AiController::class, 'generateLetter']);
    });

    // Participants & Attendance
    Route::get('/participants/template',             [ParticipantController::class, 'downloadTemplate']);
    Route::post('/participants/import',              [ParticipantController::class, 'import']);
    Route::get('/participants',                      [ParticipantController::class, 'index']);
    Route::post('/participants',                     [ParticipantController::class, 'store']);
    Route::delete('/participants/{participant}',     [ParticipantController::class, 'destroy']);
    Route::get('/participants/{participant}/qr',     [ParticipantController::class, 'getQr']);
    Route::post('/attendance/checkin',               [ParticipantController::class, 'checkIn']);
    Route::get('/attendance/stats',                  [ParticipantController::class, 'stats']);

    // Financial Routes
    Route::prefix('financial')->group(function () {
        Route::get('/summary',      [FinancialController::class, 'summary']);
        Route::post('/ai-analysis', [FinancialController::class, 'aiAnalysis']);
    });
    Route::get('/transactions',                  [FinancialController::class, 'index']);
    Route::post('/transactions',                 [FinancialController::class, 'store']);
    Route::put('/transactions/{transaction}',    [FinancialController::class, 'update']);
    Route::delete('/transactions/{transaction}', [FinancialController::class, 'destroy']);

    // Tournament Routes
    Route::get('/tournaments/team-template',                        [TournamentController::class, 'downloadTeamTemplate']);
    Route::get('/tournaments',                                      [TournamentController::class, 'index']);
    Route::post('/tournaments',                                     [TournamentController::class, 'store']);
    Route::put('/tournaments/{tournament}',                         [TournamentController::class, 'update']);
    Route::delete('/tournaments/{tournament}',                      [TournamentController::class, 'destroy']);
    Route::post('/tournaments/{tournament}/teams',                  [TournamentController::class, 'registerTeam']);
    Route::post('/tournaments/{tournament}/import-teams',           [TournamentController::class, 'importTeams']);
    Route::post('/tournaments/{tournament}/bracket',                [TournamentController::class, 'generateBracket']);
    Route::get('/tournaments/{tournament}/bracket',                 [TournamentController::class, 'getBracket']);
    Route::put('/matches/{match}',                                  [TournamentController::class, 'updateMatch']);
    Route::post('/tournaments/{tournament}/rulebook',               [TournamentController::class, 'generateRulebook']);

    // Analytics
    Route::get('/analytics/overview',      [AnalyticsController::class, 'overview']);
    Route::get('/analytics/event-detail',  [AnalyticsController::class, 'eventDetail']);

    // Committee AI Routes — taruh SEBELUM resource routes
    // Ganti POST jadi PUT untuk AI routes
    Route::put('/committees/ai-assignment',     [CommitteeController::class, 'aiAssignment']);
    Route::put('/committees/ai-recommendation', [CommitteeController::class, 'aiRecommendation']);

    // Committee CRUD
    Route::get('/committees',                [CommitteeController::class, 'index']);
    Route::post('/committees',               [CommitteeController::class, 'store']);
    Route::put('/committees/{committee}',    [CommitteeController::class, 'update']);
    Route::delete('/committees/{committee}', [CommitteeController::class, 'destroy']);

    // User Management
    Route::get('/users',          [UserController::class, 'index']);
    Route::post('/users',         [UserController::class, 'store']);
    Route::put('/users/{user}',   [UserController::class, 'update']);
    Route::delete('/users/{user}',[UserController::class, 'destroy']);
    Route::get('/roles',          [UserController::class, 'roles']);

    // Profile
    Route::get('/profile',         [ProfileController::class, 'show']);
    Route::put('/profile',         [ProfileController::class, 'update']);
    Route::put('/profile/password',[ProfileController::class, 'changePassword']);

    // Settings
    Route::get('/settings',             [SettingsController::class, 'index']);
    Route::put('/settings',             [SettingsController::class, 'update']);
    Route::post('/settings/test-ai',    [SettingsController::class, 'testAiConnection']);

    // Documents
    Route::post('/documents/generate-lpj',       [DocumentController::class, 'generateLpj']);
    Route::post('/documents/import',             [DocumentController::class, 'importFile']);
    Route::get('/documents/{document}/file',     [DocumentController::class, 'serveFile']);
    Route::get('/documents',                     [DocumentController::class, 'index']);
    Route::post('/documents',                    [DocumentController::class, 'store']);
    Route::delete('/documents/{document}',       [DocumentController::class, 'destroy']);

    // Form Builder
    Route::get('/forms',                          [FormBuilderController::class, 'index']);
    Route::post('/forms',                         [FormBuilderController::class, 'store']);
    Route::put('/forms/{eventForm}',              [FormBuilderController::class, 'update']);
    Route::delete('/forms/{eventForm}',           [FormBuilderController::class, 'destroy']);
    Route::post('/forms/{eventForm}/fields',      [FormBuilderController::class, 'saveFields']);
    Route::get('/forms/{eventForm}/submissions',  [FormBuilderController::class, 'submissions']);
    Route::post('/forms/verify',                  [FormBuilderController::class, 'verify']);
    Route::get('/forms/{eventForm}/export',       [FormBuilderController::class, 'exportSubmissions']);

    //risk-assessments
    Route::get('/risk-assessments',                 [RiskAssessmentController::class, 'index']);
    Route::post('/risk-assessments/generate',        [RiskAssessmentController::class, 'generate']);
    Route::delete('/risk-assessments/{riskAssessment}', [RiskAssessmentController::class, 'destroy']);

    //notifications
    Route::get('/notifications',              [NotificationController::class, 'index']);
    Route::get('/notifications/recipients',   [NotificationController::class, 'recipients']);
    Route::post('/notifications/send',        [NotificationController::class, 'send']);
    Route::post('/notifications/{notificationLog}/resend', [NotificationController::class, 'resend']);

    //performance taks
    Route::get('/performance/tasks',        [PerformanceController::class, 'tasks']);
    Route::post('/performance/tasks',       [PerformanceController::class, 'storeTask']);
    Route::put('/performance/tasks/{committeeTask}', [PerformanceController::class, 'updateTask']);
    Route::delete('/performance/tasks/{committeeTask}', [PerformanceController::class, 'deleteTask']);
    Route::post('/performance/calculate',   [PerformanceController::class, 'calculateScore']);
    Route::get('/performance/leaderboard',  [PerformanceController::class, 'leaderboard']);
    Route::get('/performance/committee/{committee}', [PerformanceController::class, 'detail']);

    // Task Templates (CRUD)
    Route::get('/task-templates/categories',     [TaskTemplateController::class, 'categories']);
    Route::get('/task-templates',                [TaskTemplateController::class, 'index']);
    Route::post('/task-templates',               [TaskTemplateController::class, 'store']);
    Route::put('/task-templates/{taskTemplate}', [TaskTemplateController::class, 'update']);
    Route::delete('/task-templates/{taskTemplate}', [TaskTemplateController::class, 'destroy']);

    // Assign task dari template
    Route::post('/performance/tasks/from-template', [PerformanceController::class, 'storeFromTemplate']);

    //Sponsorship
    Route::get('/sponsorship/kanban',     [SponsorshipController::class, 'kanban']);
    Route::post('/sponsorship/recommend', [SponsorshipController::class, 'recommend']);
    Route::get('/sponsorship',            [SponsorshipController::class, 'index']);
    Route::post('/sponsorship',           [SponsorshipController::class, 'store']);
    Route::put('/sponsorship/{sponsorshipProspect}', [SponsorshipController::class, 'update']);
    Route::delete('/sponsorship/{sponsorshipProspect}', [SponsorshipController::class, 'destroy']);
    Route::post('/sponsorship/{sponsorshipProspect}/predict', [SponsorshipController::class, 'predictAcceptance']);

    //Knowledge Base
    Route::get('/knowledge-base/status',      [KnowledgeBaseController::class, 'status']);
    Route::post('/knowledge-base/index-event',[KnowledgeBaseController::class, 'indexEvent']);
    Route::post('/knowledge-base/index-all',  [KnowledgeBaseController::class, 'indexAll']);
    Route::post('/knowledge-base/ask',        [KnowledgeBaseController::class, 'ask']);

    //audit-logs
    Route::get('/audit-logs/stats',    [AuditLogController::class, 'stats']);
    Route::get('/audit-logs',          [AuditLogController::class, 'index']);
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show']);

    //venue-map
    Route::get('/venue-maps',                       [VenueMapController::class, 'index']);
    Route::post('/venue-maps',                      [VenueMapController::class, 'store']);
    Route::get('/venue-maps/{venueMap}',             [VenueMapController::class, 'show']);
    Route::put('/venue-maps/{venueMap}',             [VenueMapController::class, 'update']);
    Route::delete('/venue-maps/{venueMap}',          [VenueMapController::class, 'destroy']);
    Route::post('/venue-maps/{venueMap}/background',   [VenueMapController::class, 'uploadBackground']);
    Route::delete('/venue-maps/{venueMap}/background',  [VenueMapController::class, 'removeBackground']);

    //venue-elements
    Route::post('/venue-maps/{venueMap}/elements',   [VenueMapController::class, 'addElement']);
    Route::post('/venue-elements/bulk-positions',    [VenueMapController::class, 'bulkUpdatePositions']);
    Route::put('/venue-elements/{element}',          [VenueMapController::class, 'updateElement']);
    Route::put('/venue-elements/{element}/assign',   [VenueMapController::class, 'assign']);
    Route::delete('/venue-elements/{element}',       [VenueMapController::class, 'deleteElement']);

    //venue-layouts
    Route::get('/venue-layouts',                [VenueLayoutController::class, 'index']);
    Route::post('/venue-layouts',               [VenueLayoutController::class, 'store']);
    Route::put('/venue-layouts/{venueLayout}',  [VenueLayoutController::class, 'update']);
    Route::delete('/venue-layouts/{venueLayout}', [VenueLayoutController::class, 'destroy']);

    //vendor
    Route::get('/vendors/summary',              [VendorController::class, 'summary']);
    Route::get('/vendors',                      [VendorController::class, 'index']);
    Route::post('/vendors',                     [VendorController::class, 'store']);
    Route::put('/vendors/{vendor}',              [VendorController::class, 'update']);
    Route::delete('/vendors/{vendor}',           [VendorController::class, 'destroy']);

    Route::post('/vendors/{vendor}/contracts',   [VendorController::class, 'storeContract']);
    Route::put('/vendor-contracts/{contract}',   [VendorController::class, 'updateContract']);
    Route::delete('/vendor-contracts/{contract}',[VendorController::class, 'deleteContract']);
    Route::post('/vendor-contracts/{contract}/document', [VendorController::class, 'uploadContractDocument']);

    Route::get('/logistics/alerts',              [LogisticsController::class, 'alerts']);
    Route::get('/logistics',                     [LogisticsController::class, 'index']);
    Route::post('/logistics',                    [LogisticsController::class, 'store']);
    Route::put('/logistics/{logisticsItem}',     [LogisticsController::class, 'update']);
    Route::delete('/logistics/{logisticsItem}',  [LogisticsController::class, 'destroy']);

    //schedule
    Route::get('/schedule/calendar',      [ScheduleController::class, 'calendar']);
    Route::get('/schedule/day-detail',    [ScheduleController::class, 'dayDetail']);
    Route::get('/schedule-items',         [ScheduleController::class, 'index']);
    Route::post('/schedule-items',        [ScheduleController::class, 'store']);
    Route::put('/schedule-items/{scheduleItem}', [ScheduleController::class, 'update']);
    Route::delete('/schedule-items/{scheduleItem}', [ScheduleController::class, 'destroy']);

    //survey
    Route::get('/survey/questions',           [SurveyController::class, 'questions']);
    Route::post('/survey/questions',          [SurveyController::class, 'saveQuestions']);
    Route::post('/survey/questions/default',  [SurveyController::class, 'generateDefaultQuestions']);
    Route::get('/survey/responses',           [SurveyController::class, 'responses']);
    Route::get('/survey/summary',             [SurveyController::class, 'summary']);
    Route::post('/survey/insight',            [SurveyController::class, 'generateInsight']);

    //certificate
    Route::get('/certificate-templates',                [CertificateController::class, 'templates']);
    Route::post('/certificate-templates',                [CertificateController::class, 'storeTemplate']);
    Route::post('/certificate-templates/{certificateTemplate}/logo', [CertificateController::class, 'uploadLogo']);
    Route::post('/certificate-templates/{certificateTemplate}/design',         [CertificateController::class, 'uploadDesign']);
    Route::post('/certificate-templates/{certificateTemplate}/text-positions', [CertificateController::class, 'saveTextPositions']);
    Route::post('/certificate-templates/{certificateTemplate}/elements',       [CertificateController::class, 'saveElements']);
    Route::post('/certificate-templates/{certificateTemplate}/element-image',  [CertificateController::class, 'uploadElementImage']);

    Route::post('/certificates/generate-participants',  [CertificateController::class, 'generateForParticipants']);
    Route::post('/certificates/generate-committees',    [CertificateController::class, 'generateForCommittees']);
    Route::get('/certificates',                          [CertificateController::class, 'index']);
    Route::delete('/certificates/{certificate}',         [CertificateController::class, 'destroy']);

    // Live Sessions & Polls & Q&A
    Route::get('/live-sessions',                          [LiveSessionController::class, 'index']);
    Route::post('/live-sessions',                         [LiveSessionController::class, 'store']);
    Route::put('/live-sessions/{liveSession}/status',     [LiveSessionController::class, 'updateStatus']);
    Route::delete('/live-sessions/{liveSession}',         [LiveSessionController::class, 'destroy']);
    Route::get('/live-sessions/{liveSession}',            [LiveSessionController::class, 'sessionDetail']);
    Route::get('/live-sessions/{liveSession}/stream',     [LiveSessionController::class, 'stream']);

    Route::post('/live-sessions/{liveSession}/polls',     [LiveSessionController::class, 'storePoll']);
    Route::put('/live-polls/{poll}/activate',             [LiveSessionController::class, 'activatePoll']);
    Route::put('/live-polls/{poll}/toggle-results',       [LiveSessionController::class, 'toggleResults']);
    Route::delete('/live-polls/{poll}',                   [LiveSessionController::class, 'destroyPoll']);
    Route::get('/live-polls/{poll}/results',              [LiveSessionController::class, 'pollResults']);

    Route::put('/live-questions/{question}/answer',       [LiveSessionController::class, 'answerQuestion']);
    Route::put('/live-questions/{question}/highlight',    [LiveSessionController::class, 'highlightQuestion']);
    Route::delete('/live-questions/{question}',           [LiveSessionController::class, 'destroyQuestion']);
});