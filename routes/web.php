<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\AccountManagementController;
use App\Http\Controllers\ProgramHead\AccountManagementController as PHAccountManagementController;
use App\Http\Controllers\Secretary\AccountManagementController as SecAccountManagementController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\OnlyOfficeController;
use App\Http\Controllers\SystemCmsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\TemplateTypeController as AdminTemplateTypeController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\Admin\RolesPermissionsController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\ProgramHead\AnnouncementController as PHAnnouncementController;
use App\Http\Controllers\Secretary\AnnouncementController as SecAnnouncementController;
use App\Http\Controllers\Faculty\AnnouncementController as FacultyAnnouncementController;
use App\Http\Controllers\ProgramHead\CourseOversightController;
use App\Http\Controllers\ProgramHead\ProgramAssignmentController as PHProgramAssignmentController;
use App\Http\Controllers\Faculty\CourseCoordinationController;
use App\Http\Controllers\Faculty\CollaborationController;
use App\Http\Controllers\Faculty\TemplateController;
use App\Http\Controllers\ProgramHead\TemplateReviewController;
use App\Http\Controllers\Admin\TemplateApprovalController;
use App\Http\Controllers\Secretary\TemplateDistributionController;
use App\Http\Controllers\AnalyticsListController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ExamViewController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\ProgramHead\DashboardController as PHDashboardController;
use App\Http\Controllers\Secretary\DashboardController as SecDashboardController;
use App\Http\Controllers\Faculty\DashboardController as FacultyDashboardController;
use App\Http\Controllers\Secretary\DocumentRepositoryController;
use App\Http\Controllers\Secretary\CourseFilingController;
use App\Http\Controllers\Faculty\SharedLibraryController;
use App\Http\Controllers\ProgramHead\SubmissionController as PHSubmissionController;
use App\Http\Controllers\Faculty\SubmissionController as FacultySubmissionController;
use App\Http\Controllers\Faculty\ExamGeneratorController;
use App\Http\Controllers\Faculty\ContentModuleController;
use App\Http\Controllers\Admin\ProgramAssignmentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Faculty\AnalyticsController as FacultyAnalyticsController;
use App\Http\Controllers\ProgramHead\AnalyticsController as PHAnalyticsController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::get('/', [AuthController::class, 'showLogin']);
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Forgot Password
Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])->name('password.email');

// Reset Password
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'update'])->name('password.update');

// Change Password
Route::get('/change-password', [ChangePasswordController::class, 'show']);
Route::post('/change-password', [ChangePasswordController::class, 'update']);

// Shared file viewer for every role; access is checked per file in FileController.
// Called by the document editor service, not by a browser (see OnlyOfficeController).
Route::whereIn('source', ['modules', 'system-documents', 'templates'])->whereNumber('id')->group(function () {
    Route::get('/onlyoffice/{source}/{id}/file', [OnlyOfficeController::class, 'file'])
        ->middleware('signed:relative')->name('onlyoffice.file');
    Route::post('/onlyoffice/{source}/{id}/callback', [OnlyOfficeController::class, 'callback'])
        ->name('onlyoffice.callback');
});

// A generated file for the document editor service to turn into a PDF preview
// (see App\Services\PrintPreview). Signed and short-lived.
Route::get('/print-preview/{token}', [OnlyOfficeController::class, 'previewCopy'])
    ->middleware('signed:relative')->where('token', '[A-Za-z0-9]{40}')->name('print-preview.file');

// Images on the login page, shown before anyone has signed in.
Route::get('/site-content/{key}', [SystemCmsController::class, 'image']);

// The bell at the top of every page.
Route::middleware('auth')->group(function () {
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::get('/notifications/{id}', [NotificationController::class, 'open']);
});

Route::middleware('auth')->prefix('files')->whereIn('source', ['template', 'material', 'topic', 'shared', 'repository', 'submission', 'module', 'system', 'version'])->group(function () {
    Route::get('/{source}/{id}', [FileController::class, 'show'])->whereNumber('id');
    Route::get('/{source}/{id}/raw', [FileController::class, 'raw'])->whereNumber('id');
    Route::get('/{source}/{id}/pdf', [FileController::class, 'pdf'])->whereNumber('id');
    Route::get('/{source}/{id}/download', [FileController::class, 'download'])->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| Faculty
|--------------------------------------------------------------------------
*/

Route::middleware('role:faculty')->prefix('faculty')->group(function () {
    Route::get('/dashboard', [FacultyDashboardController::class, 'index']);
    Route::get('/my-template', [TemplateController::class, 'index']);
    Route::post('/my-template/{template}/view', [TemplateController::class, 'markViewed']);
    Route::post('/my-template/{template}/use', [TemplateController::class, 'useTemplate']);
    Route::get('/exam-generator', [ExamGeneratorController::class, 'index']);
    Route::post('/exam-generator', [ExamGeneratorController::class, 'store']);
    // Literal routes must come before the {exam} wildcard below so they aren't swallowed by it
    Route::post('/exam-generator/tos-target', [ExamGeneratorController::class, 'tosTarget']);
    Route::post('/exam-generator/generate-questions', [ExamGeneratorController::class, 'generateQuestions']);
    Route::get('/exam-generator/item-bank', [ExamGeneratorController::class, 'bankItems']);
    Route::post('/exam-generator/item-bank/{question}/reuse', [ExamGeneratorController::class, 'reuseItem']);
    Route::post('/exam-generator/item-bank/archive', [ExamGeneratorController::class, 'archiveBankItems']);
    Route::get('/exam-generator/{exam}', [ExamGeneratorController::class, 'show']);
    Route::put('/exam-generator/{exam}', [ExamGeneratorController::class, 'update']);
    Route::get('/exam-generator/{exam}/tos', [ExamGeneratorController::class, 'tos']);
    Route::get('/exam-generator/{exam}/tos/download', [ExamGeneratorController::class, 'tosDownload']);
    Route::get('/exam-generator/{exam}/tos/preview/file', [ExamGeneratorController::class, 'tosPreviewFile']);
    Route::post('/exam-generator/{exam}/finalize', [ExamGeneratorController::class, 'finalize']);
    Route::get('/exam-generator/{exam}/download', [ExamGeneratorController::class, 'download']);
    Route::get('/exam-generator/{exam}/answer-key', [ExamGeneratorController::class, 'answerKey']);
    Route::post('/exam-generator/{exam}/print-options', [ExamGeneratorController::class, 'savePrintOptions']);
    Route::get('/exam-generator/{exam}/preview', [ExamGeneratorController::class, 'preview']);
    Route::get('/exam-generator/{exam}/preview/file', [ExamGeneratorController::class, 'previewFile']);
    Route::delete('/exam-generator/{exam}', [ExamGeneratorController::class, 'destroy']);
    Route::get('/shared-library', [SharedLibraryController::class, 'index']);
    Route::post('/shared-library', [SharedLibraryController::class, 'store']);
    Route::delete('/shared-library/{resource}', [SharedLibraryController::class, 'destroy']);
    Route::get('/shared-library/{resource}/edit', [SharedLibraryController::class, 'edit']);
    Route::get('/shared-library/{resource}/versions', [SharedLibraryController::class, 'versions']);
    Route::post('/shared-library/{resource}/versions/{version}/restore', [SharedLibraryController::class, 'restoreVersion']);
    Route::get('/course-coordination', [CourseCoordinationController::class, 'index']);
    Route::post('/course-coordination/course-topics', [CourseCoordinationController::class, 'storeCourseTopic']);
    Route::post('/course-coordination/module-key-points', [CourseCoordinationController::class, 'suggestKeyPoints']);
    Route::post('/course-coordination/course-topics/{courseTopic}', [CourseCoordinationController::class, 'updateCourseTopic']);
    Route::delete('/course-coordination/course-topics/{courseTopic}', [CourseCoordinationController::class, 'destroyCourseTopic']);
    Route::post('/course-coordination/materials', [CourseCoordinationController::class, 'storeMaterial']);
    Route::delete('/course-coordination/materials/{material}', [CourseCoordinationController::class, 'destroyMaterial']);
    Route::get('/analytics', [FacultyAnalyticsController::class, 'index']);
    Route::get('/analytics/{list}', [AnalyticsListController::class, 'show'])->whereIn('list', array_keys(AnalyticsListController::LISTS));
    Route::get('/calendar', [CalendarController::class, 'index']);
    Route::get('/announcements', [FacultyAnnouncementController::class, 'index']);
    Route::get('/submissions', [FacultySubmissionController::class, 'index']);
    Route::post('/submissions/{requirement}', [FacultySubmissionController::class, 'store']);
    // No CMS page for faculty for now; the editor opens from Templates.
    Route::redirect('/cms', '/faculty/my-template');
    Route::post('/cms', [ContentModuleController::class, 'store']);
    Route::get('/cms/{module}/edit', [ContentModuleController::class, 'edit']);
    Route::put('/cms/{module}', [ContentModuleController::class, 'update']);
    Route::post('/cms/{module}/share', [ContentModuleController::class, 'share']);
    Route::post('/cms/{module}/library/prepare', [ContentModuleController::class, 'prepareLibraryShare']);
    Route::get('/cms/{module}/library/status', [ContentModuleController::class, 'libraryShareStatus']);
    Route::post('/cms/{module}/library', [ContentModuleController::class, 'shareToLibrary']);
    Route::get('/cms/{module}/versions', [ContentModuleController::class, 'versions']);
    Route::post('/cms/{module}/versions/{version}/restore', [ContentModuleController::class, 'restoreVersion']);
    Route::post('/cms/{module}/convert', [ContentModuleController::class, 'convert']);
    Route::patch('/cms/{module}/archive', [ContentModuleController::class, 'archive']);
    Route::patch('/cms/{module}/restore', [ContentModuleController::class, 'restore']);

    // Collaboration API (Google Docs-backed)
    Route::get('/collab/courses/{course}/documents', [CollaborationController::class, 'index']);
    Route::post('/collab/courses/{course}/documents', [CollaborationController::class, 'store']);
    Route::get('/collab/documents/{document}', [CollaborationController::class, 'show']);
    Route::post('/collab/documents/{document}/resync', [CollaborationController::class, 'resync']);
    Route::post('/collab/documents/{document}/snapshot', [CollaborationController::class, 'snapshot']);
    Route::delete('/collab/documents/{document}', [CollaborationController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::middleware('role:admin')->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);

    // Account Management
    Route::get('/account-management', [AccountManagementController::class, 'index']);
    Route::post('/account-management', [AccountManagementController::class, 'store']);
    Route::put('/account-management/{user}', [AccountManagementController::class, 'update']);
    Route::patch('/account-management/{user}/archive', [AccountManagementController::class, 'archive']);
    Route::patch('/account-management/{user}/unarchive', [AccountManagementController::class, 'unarchive']);

    // Roles & Permissions
    Route::get('/roles-permissions', [RolesPermissionsController::class, 'index']);
    Route::get('/roles-permissions/{role}', [RolesPermissionsController::class, 'show']);
    Route::post('/roles-permissions/{role}', [RolesPermissionsController::class, 'update']);

    // Template Approvals (dating System Approvals)
    Route::get('/template-approvals', [TemplateApprovalController::class, 'index']);
    Route::post('/template-approvals/{template}/approve', [TemplateApprovalController::class, 'approve']);
    Route::post('/template-approvals/{template}/send', [TemplateApprovalController::class, 'send']);
    Route::post('/template-approvals/{template}/return', [TemplateApprovalController::class, 'returnToSecretary']);
    Route::get('/template-approvals/{template}/versions', [TemplateApprovalController::class, 'versions']);
    Route::get('/template-approvals/{template}/review', [TemplateApprovalController::class, 'review']);
    Route::post('/template-approvals/{template}/prepare', [TemplateApprovalController::class, 'prepare']);
    Route::get('/template-approvals/{template}/status', [TemplateApprovalController::class, 'saveStatus']);
    Route::delete('/template-approvals/{template}', [TemplateApprovalController::class, 'destroy']);

    Route::get('/audit-logs', [AuditLogController::class, 'index']);

    // Announcements
    Route::get('/announcements', [AdminAnnouncementController::class, 'index']);
    Route::post('/announcements', [AdminAnnouncementController::class, 'store']);
    Route::delete('/announcements/{announcement}', [AdminAnnouncementController::class, 'destroy']);

    Route::get('/calendar', [CalendarController::class, 'index']);
    Route::post('/calendar', [CalendarController::class, 'store']);
    Route::put('/calendar/{activity}', [CalendarController::class, 'update']);
    Route::delete('/calendar/{activity}', [CalendarController::class, 'destroy']);

    Route::get('/program-assignment', [ProgramAssignmentController::class, 'index']);
    Route::post('/program-assignment', [ProgramAssignmentController::class, 'store']);
    Route::delete('/program-assignment/{assignment}', [ProgramAssignmentController::class, 'destroy']);

    Route::get('/analytics', [AdminAnalyticsController::class, 'index']);
    Route::get('/analytics/exams/{exam}', [ExamViewController::class, 'viewOnly'])->whereNumber('exam');
    Route::get('/analytics/exams/{exam}/file', [ExamViewController::class, 'viewOnlyFile'])->whereNumber('exam');
    Route::get('/analytics/{list}', [AnalyticsListController::class, 'show'])->whereIn('list', array_keys(AnalyticsListController::LISTS));
    Route::get('/settings', [AdminSettingsController::class, 'index']);
    Route::put('/settings', [AdminSettingsController::class, 'update']);
    Route::post('/settings/school-years', [AdminSettingsController::class, 'addSchoolYear']);
    Route::put('/settings/school-years/{option}', [AdminSettingsController::class, 'toggleSchoolYear']);
    Route::get('/system-cms', [SystemCmsController::class, 'index']);
    Route::put('/system-cms/site', [SystemCmsController::class, 'updateSite']);
    Route::post('/system-cms/lists', [\App\Http\Controllers\Admin\CmsListController::class, 'store']);
    Route::put('/system-cms/lists/{option}', [\App\Http\Controllers\Admin\CmsListController::class, 'update']);
    Route::put('/system-cms/layouts/{document}', [\App\Http\Controllers\Admin\DocumentLayoutController::class, 'update']);
    Route::get('/system-cms/layouts/image/{document}/{side}', [\App\Http\Controllers\Admin\DocumentLayoutController::class, 'image']);
    Route::get('/system-cms/layouts/{document}/template', [\App\Http\Controllers\Admin\DocumentLayoutController::class, 'template']);
    Route::post('/template-types', [AdminTemplateTypeController::class, 'store']);
    Route::put('/template-types/{templateType}', [AdminTemplateTypeController::class, 'update']);
    Route::post('/template-types/{templateType}/toggle', [AdminTemplateTypeController::class, 'toggle']);
    Route::delete('/template-types/{templateType}', [AdminTemplateTypeController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Program Head
|--------------------------------------------------------------------------
*/

Route::middleware(['role:program_head', \App\Http\Middleware\UseActiveProgram::class])->prefix('program-head')->group(function () {
    Route::post('/active-program', function (\Illuminate\Http\Request $request) {
        abort_unless(in_array($request->program, auth()->user()->programCodes(), true), 403);
        $request->session()->put(\App\Http\Middleware\UseActiveProgram::SESSION_KEY, $request->program);

        return back()->with('success', 'Now showing ' . $request->program . '.');
    });
    // Official documents are managed by the Admin/Dean in the System CMS.
    Route::redirect('/official-documents', '/program-head/dashboard');
    Route::get('/dashboard', [PHDashboardController::class, 'index']);
    Route::get('/template-review', [TemplateReviewController::class, 'index']);
    Route::get('/course-oversight', [CourseOversightController::class, 'index']);
    Route::post('/course-oversight/materials', [CourseOversightController::class, 'store']);
    Route::delete('/course-oversight/materials/{material}', [CourseOversightController::class, 'destroy']);
    Route::post('/course-oversight/program-outcomes', [CourseOversightController::class, 'storeProgramOutcome']);
    Route::put('/course-oversight/program-outcomes/{programOutcome}', [CourseOversightController::class, 'updateProgramOutcome']);
    Route::delete('/course-oversight/program-outcomes/{programOutcome}', [CourseOversightController::class, 'destroyProgramOutcome']);
    Route::post('/course-oversight/course-outcomes', [CourseOversightController::class, 'storeCourseOutcome']);
    Route::put('/course-oversight/course-outcomes/{courseOutcome}', [CourseOversightController::class, 'updateCourseOutcome']);
    Route::delete('/course-oversight/course-outcomes/{courseOutcome}', [CourseOversightController::class, 'destroyCourseOutcome']);
    Route::post('/course-oversight/course-outcomes/{courseOutcome}/mapping/{programOutcome}', [CourseOversightController::class, 'toggleMapping']);

    Route::get('/program-assignment', [PHProgramAssignmentController::class, 'index']);
    Route::post('/program-assignment', [PHProgramAssignmentController::class, 'store']);
    Route::delete('/program-assignment/{assignment}', [PHProgramAssignmentController::class, 'destroy']);

    // Account Management
    Route::get('/account-management', [PHAccountManagementController::class, 'index']);
    Route::post('/account-management', [PHAccountManagementController::class, 'store']);
    Route::put('/account-management/{user}', [PHAccountManagementController::class, 'update']);
    Route::patch('/account-management/{user}/archive', [PHAccountManagementController::class, 'archive']);
    Route::patch('/account-management/{user}/unarchive', [PHAccountManagementController::class, 'unarchive']);

    // Announcements
    Route::get('/announcements', [PHAnnouncementController::class, 'index']);
    Route::post('/announcements', [PHAnnouncementController::class, 'store']);
    Route::delete('/announcements/{announcement}', [PHAnnouncementController::class, 'destroy']);

    Route::get('/calendar', [CalendarController::class, 'index']);

    Route::get('/submissions', [PHSubmissionController::class, 'index']);
    Route::post('/submissions', [PHSubmissionController::class, 'store']);
    Route::put('/submissions/{requirement}', [PHSubmissionController::class, 'update']);
    Route::delete('/submissions/{requirement}', [PHSubmissionController::class, 'destroy']);

    Route::get('/analytics', [PHAnalyticsController::class, 'index']);
    Route::get('/analytics/exams/{exam}', [ExamViewController::class, 'viewOnly'])->whereNumber('exam');
    Route::get('/analytics/exams/{exam}/file', [ExamViewController::class, 'viewOnlyFile'])->whereNumber('exam');
    Route::get('/analytics/{list}', [AnalyticsListController::class, 'show'])->whereIn('list', array_keys(AnalyticsListController::LISTS));
});

/*
|--------------------------------------------------------------------------
| Secretary
|--------------------------------------------------------------------------
*/

Route::middleware('role:secretary')->prefix('secretary')->group(function () {
    // The System CMS is the Admin/Dean's; the old address goes to the dashboard.
    Route::redirect('/system-cms', '/secretary/dashboard');
    Route::post('/template-distribution/{template}/edit', [TemplateDistributionController::class, 'startEditing']);
    Route::get('/template-distribution/{template}/editor', [TemplateDistributionController::class, 'editor']);
    Route::post('/template-distribution/{template}/submit', [TemplateDistributionController::class, 'submitDraft']);
    Route::post('/template-distribution/{template}/prepare', [TemplateDistributionController::class, 'prepareSubmit']);
    Route::get('/template-distribution/{template}/status', [TemplateDistributionController::class, 'saveStatus']);
    Route::get('/dashboard', [SecDashboardController::class, 'index']);
    Route::get('/document-repository', [DocumentRepositoryController::class, 'index']);
    Route::post('/document-repository', [DocumentRepositoryController::class, 'store']);
    Route::delete('/document-repository/{document}', [DocumentRepositoryController::class, 'destroy']);
    Route::get('/template-distribution', [TemplateDistributionController::class, 'index']);
    Route::post('/template-distribution', [TemplateDistributionController::class, 'store']);
    Route::post('/template-distribution/{template}/new-version', [TemplateDistributionController::class, 'newVersion']);
    Route::delete('/template-distribution/{template}', [TemplateDistributionController::class, 'destroy']);
    Route::get('/submission-tracking', [\App\Http\Controllers\Secretary\SubmissionTrackingController::class, 'index']);
    Route::get('/course-filing', [CourseFilingController::class, 'index']);
    Route::post('/course-filing/submissions/{submission}/review', [CourseFilingController::class, 'review']);

    // Account Management
    Route::get('/account-management', [SecAccountManagementController::class, 'index']);
    Route::post('/account-management', [SecAccountManagementController::class, 'store']);
    Route::put('/account-management/{user}', [SecAccountManagementController::class, 'update']);
    Route::patch('/account-management/{user}/archive', [SecAccountManagementController::class, 'archive']);
    Route::patch('/account-management/{user}/unarchive', [SecAccountManagementController::class, 'unarchive']);

    // Announcements
    Route::get('/announcements', [SecAnnouncementController::class, 'index']);
    Route::post('/announcements', [SecAnnouncementController::class, 'store']);
    Route::delete('/announcements/{announcement}', [SecAnnouncementController::class, 'destroy']);

    Route::get('/calendar', [CalendarController::class, 'index']);
    Route::post('/calendar', [CalendarController::class, 'store']);
    Route::put('/calendar/{activity}', [CalendarController::class, 'update']);
    Route::delete('/calendar/{activity}', [CalendarController::class, 'destroy']);
});