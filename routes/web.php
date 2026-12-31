<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\PublicWebsiteController;
use App\Http\Controllers\WebsiteManagerController;
use App\Http\Controllers\CbtAdminController;
use App\Http\Controllers\CbtStudentController;
use App\Http\Controllers\CbtTeacherController;
use App\Http\Controllers\ParentController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::controller(PublicWebsiteController::class)->group(function () {
    Route::get('/health', function () {
        try {
            DB::select('select 1');
            return response()->json(['status'=>'ok','database'=>'connected'],200);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['status'=>'error','database'=>'unavailable'],503);
        }
    })->name('health');
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/proprietor-speech', 'proprietorsSpeech')->name('proprietor-speech');
    Route::get('/teachers', 'teachers')->name('teachers');
    Route::get('/academics', 'academics')->name('academics');
    Route::get('/student-life', 'studentLife')->name('student-life');
    Route::get('/prefects', 'prefects')->name('prefects');
    Route::get('/gallery', 'gallery')->name('gallery');
    Route::get('/news', 'news')->name('news');
    Route::get('/news/{newsPost:slug}', 'newsPost')->name('news.post');
    Route::get('/admissions', 'admissions')->name('admissions');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/uniforms', 'uniforms')->name('uniforms');
    Route::get('/verify/report-card/{code}', 'verifyReportCard')->name('report-card.verify');
});

Route::get('/manager/login', [WebsiteManagerController::class, 'loginForm'])->name('manager.login');
Route::post('/manager/login', [WebsiteManagerController::class, 'login'])->middleware('throttle:5,1')->name('manager.authenticate');
Route::post('/manager/logout', [WebsiteManagerController::class, 'logout'])->name('manager.logout');

Route::middleware('website.manager')->prefix('manager')->name('manager.')->group(function () {
    Route::get('/', [WebsiteManagerController::class, 'dashboard'])->name('dashboard');
    Route::post('/settings', [WebsiteManagerController::class, 'saveSettings'])->name('settings.save');
    Route::post('/news', [WebsiteManagerController::class, 'newsStore'])->name('news.store');
    Route::delete('/news/{newsPost}', [WebsiteManagerController::class, 'newsDestroy'])->name('news.destroy');
    Route::post('/events', [WebsiteManagerController::class, 'eventStore'])->name('events.store');
    Route::post('/teachers', [WebsiteManagerController::class, 'teacherStore'])->name('teachers.store');
    Route::post('/prefects', [WebsiteManagerController::class, 'prefectStore'])->name('prefects.store');
    Route::post('/gallery', [WebsiteManagerController::class, 'galleryStore'])->name('gallery.store');
});

Route::get('/cbt/admin/login', [CbtAdminController::class,'loginForm'])->name('cbt.admin.login');
Route::post('/cbt/admin/login', [CbtAdminController::class,'login'])->middleware('throttle:10,1')->name('cbt.admin.authenticate');
Route::post('/cbt/admin/logout', [CbtAdminController::class,'logout'])->name('cbt.admin.logout');

Route::middleware('cbt.admin')->prefix('cbt/admin')->name('cbt.admin.')->group(function () {
    Route::get('/', [CbtAdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/classes', [CbtAdminController::class, 'storeClass'])->name('classes.store');
    Route::put('/classes/{schoolClass}', [CbtAdminController::class, 'updateClass'])->name('classes.update');
    Route::delete('/classes/{schoolClass}', [CbtAdminController::class, 'deleteClass'])->name('classes.delete');
    Route::post('/subjects', [CbtAdminController::class, 'storeSubject'])->name('subjects.store');
    Route::put('/subjects/{subject}', [CbtAdminController::class, 'updateSubject'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [CbtAdminController::class, 'deleteSubject'])->name('subjects.delete');
    Route::post('/terms', [CbtAdminController::class, 'storeTerm'])->name('terms.store');
    Route::put('/terms/{term}', [CbtAdminController::class, 'updateTerm'])->name('terms.update');
    Route::delete('/terms/{term}', [CbtAdminController::class, 'deleteTerm'])->name('terms.delete');
    Route::post('/students', [CbtAdminController::class, 'storeStudent'])->name('students.store');
    Route::put('/students/{student}', [CbtAdminController::class, 'updateStudent'])->name('students.update');
    Route::delete('/students/{student}', [CbtAdminController::class, 'deleteStudent'])->name('students.delete');
    Route::post('/staff', [CbtAdminController::class, 'storeStaff'])->name('staff.store');
    Route::post('/staff/{staff}/reset', [CbtAdminController::class, 'resetStaffPassword'])->name('staff.reset');
    Route::post('/staff/{staff}/toggle', [CbtAdminController::class, 'toggleStaff'])->name('staff.toggle');
    Route::put('/staff/{staff}', [CbtAdminController::class, 'updateStaff'])->name('staff.update');
    Route::delete('/staff/{staff}', [CbtAdminController::class, 'deleteStaff'])->name('staff.delete');
    Route::post('/exams', [CbtAdminController::class, 'storeExam'])->name('exams.store');
    Route::put('/exams/{exam}', [CbtAdminController::class, 'updateExam'])->name('exams.update');
    Route::delete('/exams/{exam}', [CbtAdminController::class, 'deleteExam'])->name('exams.delete');
    Route::post('/exams/{exam}/questions', [CbtAdminController::class, 'storeQuestion'])->name('questions.store');
    Route::put('/exams/{exam}/questions/{question}', [CbtAdminController::class, 'updateQuestion'])->name('questions.update');
    Route::delete('/exams/{exam}/questions/{question}', [CbtAdminController::class, 'deleteQuestion'])->name('questions.delete');
    Route::post('/exams/{exam}/publish', [CbtAdminController::class, 'toggleExam'])->name('exams.publish');
    Route::post('/cards/{student}/{term}/release', [CbtAdminController::class, 'releaseCard'])->name('cards.release');
    Route::post('/cards/{card}/release', [CbtAdminController::class, 'releaseGeneratedCard'])->name('cards.publish');
    Route::post('/cards/{card}/retract', [CbtAdminController::class, 'retractGeneratedCard'])->name('cards.retract');
    Route::get('/cards/{card}/preview', [CbtAdminController::class, 'previewCard'])->name('cards.preview');
    Route::put('/cards/{card}/details', [CbtAdminController::class, 'updateCardDetails'])->name('cards.details');
    Route::post('/cards/{card}/principal-review', [CbtAdminController::class, 'principalReviewCard'])->name('cards.principal-review');
    Route::post('/cards/{schoolClass}/{term}/generate', [CbtAdminController::class, 'generateCards'])->name('cards.generate');
    Route::post('/assignments', [CbtAdminController::class, 'assignSubject'])->name('assignments.store');
    Route::delete('/assignments/{assignment}', [CbtAdminController::class, 'removeAssignment'])->name('assignments.delete');
    Route::post('/class-teachers', [CbtAdminController::class, 'assignClassTeacher'])->name('class-teachers.store');
    Route::put('/class-teachers/{schoolClass}', [CbtAdminController::class, 'updateClassTeacher'])->name('class-teachers.update');
    Route::delete('/class-teachers/{schoolClass}', [CbtAdminController::class, 'removeClassTeacher'])->name('class-teachers.delete');
    Route::post('/password', [CbtAdminController::class, 'changePassword'])->name('password');
    Route::post('/attempts/{attempt}/reopen', [CbtAdminController::class, 'reopenAttempt'])->name('attempts.reopen');
});

Route::get('/student/login', [CbtStudentController::class, 'loginForm'])->name('student.login');
Route::post('/student/login', [CbtStudentController::class, 'login'])->middleware('throttle:5,1')->name('student.authenticate');
Route::post('/student/logout', [CbtStudentController::class, 'logout'])->name('student.logout');
Route::middleware('cbt.student')->prefix('student/cbt')->name('student.cbt.')->group(function () {
    Route::get('/', [CbtStudentController::class, 'dashboard'])->name('dashboard');
    Route::post('/password', [CbtStudentController::class, 'changePassword'])->name('password');
    Route::post('/exam/{exam}/start', [CbtStudentController::class, 'start'])->middleware('cbt.lan')->name('start');
    Route::post('/attempt/{attempt}/autosave', [CbtStudentController::class, 'autosave'])->middleware('cbt.lan')->name('autosave');
    Route::post('/attempt/{attempt}/submit', [CbtStudentController::class, 'submit'])->middleware('cbt.lan')->name('submit');
    Route::get('/attempt/{attempt}/result', [CbtStudentController::class, 'result'])->name('result');
});

Route::get('/staff/login', [CbtTeacherController::class, 'loginForm'])->name('staff.login');
Route::post('/staff/login', [CbtTeacherController::class, 'login'])->middleware('throttle:5,1')->name('staff.authenticate');
Route::post('/staff/logout', [CbtTeacherController::class, 'logout'])->name('staff.logout');
Route::middleware('cbt.staff')->prefix('staff/cbt')->name('staff.cbt.')->group(function () {
    Route::get('/', [CbtTeacherController::class, 'dashboard'])->name('dashboard');
    Route::post('/password', [CbtTeacherController::class, 'changePassword'])->name('password');
    Route::post('/signature', [CbtTeacherController::class, 'changeSignature'])->name('signature');
    Route::post('/exams', [CbtTeacherController::class, 'storeCbtExam'])->name('exams.store');
    Route::post('/exams/{exam}/publish', [CbtTeacherController::class, 'toggleCbtExam'])->name('exams.publish');
    Route::post('/exams/{exam}/questions', [CbtTeacherController::class, 'storeCbtQuestion'])->name('exams.questions.store');
    Route::delete('/exams/{exam}/questions/{question}', [CbtTeacherController::class, 'deleteCbtQuestion'])->name('exams.questions.delete');
    Route::post('/students', [CbtTeacherController::class, 'storeStudent'])->name('students.store');
    Route::put('/students/{student}', [CbtTeacherController::class, 'updateStudent'])->name('students.update');
    Route::get('/template/{schoolClass}/{subject}', [CbtTeacherController::class, 'downloadTemplate'])->name('template');
    Route::post('/import/{schoolClass}/{subject}', [CbtTeacherController::class, 'importMarks'])->name('import');
    Route::get('/report-cards/{card}', [CbtTeacherController::class, 'previewReportCard'])->name('report-cards.preview');
    Route::post('/report-cards/{card}/release', [CbtTeacherController::class, 'releaseReportCard'])->name('report-cards.release');
    Route::post('/report-cards/{card}/retract', [CbtTeacherController::class, 'retractReportCard'])->name('report-cards.retract');
    Route::put('/report-cards/{card}/details', [CbtTeacherController::class, 'updateReportCardDetails'])->name('report-cards.details');
    Route::post('/report-cards/{card}/generate-comment', [CbtTeacherController::class, 'generateComment'])->name('report-cards.generate-comment');
    Route::post('/report-cards/{card}/class-teacher-save', [CbtTeacherController::class, 'classTeacherSaveCard'])->name('report-cards.class-teacher-save');
    Route::post('/report-cards/save-class/{schoolClass}/{term}', [CbtTeacherController::class, 'classTeacherSaveClass'])->name('report-cards.save-class');
    Route::post('/class-term-subjects/{schoolClass}/{term}', [CbtTeacherController::class, 'saveClassTermSubjects'])->name('class-term-subjects.save');
    Route::post('/report-cards/{card}/principal-review', [CbtTeacherController::class, 'principalReviewCard'])->name('report-cards.principal-review');
    Route::post('/report-cards/review-class/{schoolClass}/{term}', [CbtTeacherController::class, 'principalReviewClass'])->name('report-cards.review-class');
    Route::get('/sheet/{schoolClass}/{subject}', [CbtTeacherController::class, 'sheet'])->name('sheet');
    Route::post('/sheet/{schoolClass}/{subject}', [CbtTeacherController::class, 'saveSheet'])->name('sheet.save');
});

Route::get('/parent/login', [ParentController::class,'loginForm'])->name('parent.login');
Route::post('/parent/login', [ParentController::class,'login'])->middleware('throttle:5,1')->name('parent.authenticate');
Route::get('/parent/signup', [ParentController::class,'signupForm'])->name('parent.signup');
Route::post('/parent/signup', [ParentController::class,'signup'])->name('parent.signup.store');
Route::post('/parent/logout', [ParentController::class,'logout'])->name('parent.logout');
Route::middleware('cbt.parent')->prefix('parent')->name('parent.')->group(function () {
    Route::get('/', [ParentController::class,'dashboard'])->name('dashboard');
    Route::post('/password', [ParentController::class,'changePassword'])->name('password');
    Route::get('/report-card/{card}', [ParentController::class,'card'])->name('card');
});
