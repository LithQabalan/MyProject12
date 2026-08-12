<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\VideoController;

use App\Http\Controllers\WeebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\CommentController;

use App\Http\Controllers\CourseController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\SectionController;
use Illuminate\Http\Request;
use App\Http\Controllers\LessonProgressController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('change-password', [AuthController::class, 'changePassword']);
    Route::post('/Resend-otp', [AuthController::class, 'ResendOtpUser']);
});
Route::prefix('teacher')->group(function () {
    Route::post('/register', [AuthController::class, 'registerTeacher']);
    Route::post('/Authverify-otp', [AuthController::class, 'verifyOtpTeacher']);
    Route::post('/login', [AuthController::class, 'loginTeacher'])->middleware('throttle:login');
    Route::post('reset-password', [AuthController::class, 'resetPasswordTeacher']);
    Route::post('change-password', [AuthController::class, 'changePasswordTeacher']);
    Route::post('/Resend-otp', [AuthController::class, 'ResendOtpTeacher']);
});

Route::prefix('student')->middleware('auth:student')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
    //Route sections and courses
    Route::get('/sections/active', [SectionController::class, 'getActiveSections']);
    Route::get('/sections/{id}/courses', [SectionController::class, 'getCoursesBySection']);
    Route::get('videosByCourse/{id}', [VideoController::class, 'getVideosByCourse']);

    Route::post('/order', [OrderController::class, 'create']);
    Route::get('/videos/{id}', [VideoController::class, 'show']);
    Route::get('/videos/{id}/stream', [VideoController::class, 'stream']);


    //Evaluation Routes
    Route::post('/evaluations/{courseId}', [EvaluationController::class, 'store']);
    Route::get('/courses/{id}/evaluations', [EvaluationController::class, 'getEvaluationsPerCourse']);
    Route::post('/evaluations/{courseId}', [EvaluationController::class, 'update']);
    //Route search courses and filter
    Route::get('/courses/search/{sectionId}/{query}', [CourseController::class, 'search']);
    Route::get('/courses/filter', [CourseController::class, 'Filter']);
    //progress routes
    Route::post('/progress', [LessonProgressController::class, 'update']);
    Route::get('/students-report', [LessonProgressController::class, 'getStudentProgressReportWithEachCourse']);

    // Quiz Routes
    Route::post('/quizzes/{id}/submit', [QuizController::class, 'submit']);
    Route::get('getQuizForStudent/{videoId}', [QuizController::class, 'getQuizPerVedio']);



    //profile
    Route::post('/createOrUpdateProfile', [ProfileController::class, 'createOrUpdateProfile']);
    //teacher dashboard
    Route::get('/getTeacher', [AuthController::class, 'getTeacher']);
    Route::get('/getCourseByTeacherId/{teacherId}', [CourseController::class, 'getCourseByTeacherId']);
    // order Course
    Route::get('getCourseByStudentId/{studentId}', [CourseController::class, 'getCourseByStudentId']);
    Route::put('/updateUser', [AuthController::class, 'updateUser']);
    Route::put('/updateUser', [ProfileController::class, 'updateUser']);
});


Route::post('/mux/webhook', [WeebhookController::class, 'handle']);

Route::prefix('teacher')->middleware('auth:teacher')->group(function () {
    Route::post('/logout', [AuthController::class, 'logoutTeacher']);
    Route::post('/videos/create', [VideoController::class, 'store']);
    Route::post('/createCourse', [CourseController::class, 'create']);
    Route::post('courses/{id}/update', [CourseController::class, 'updateCourse']);
    Route::post('/videos/{id}/update', [VideoController::class, 'update']);
    Route::delete('/videos/{id}/delete', [VideoController::class, 'destroy']);
    Route::delete('/courses/{id}/delete', [CourseController::class, 'deleteCourse']);
    Route::get('/videos/{id}/play', [VideoController::class, 'play']);
    Route::get('/video/courses/{id}', [VideoController::class, 'getVideoByCourseIdForTeacher']);

    Route::get('allCourse', [CourseController::class, 'CourseWithvedio']);

    Route::post('/suggestSections', [SectionController::class, 'suggestSections']);
    //Route progress report for instructor

    Route::delete('/delete-account', [AuthController::class, 'deleteTeacherAccount']);
    Route::get('getCoursesbyTeacher', [CourseController::class, 'getCoursesbyTeacher']);
    Route::get('/getMyCourses', [LessonProgressController::class, 'getMyCourses']);
    // Quiz Routes
    Route::post('/quizzes/create', [QuizController::class, 'create']);
    Route::get('/quizzes/{id}', [QuizController::class, 'show']);
    Route::post('/quizzes/{id}/update', [QuizController::class, 'updateQuizInfo']);
    Route::put('/quizzes/questions/{question_id}/update', [QuizController::class, 'update']);
    Route::post('/quizzes/{quiz_id}/questions/add', [QuizController::class, 'addQuestion']);
    Route::delete('/quizzes/{id}/delete', [QuizController::class, 'destroy']);

    // profile routes

    Route::get('/profile', [ProfileController::class, 'getTeacherProfile']);
    Route::post('/createOrUpdateProfile', [ProfileController::class, 'TeacherProfile']);
    // section routes
    Route::get('/sections/active', [SectionController::class, 'getActiveSections']);
    //home
    Route::get('/CountStudentAndCoursePerTeacher', [CourseController::class, 'CountStudentAndCoursePerTeacher']);
    Route::get('/getEvaluationsAndProfitsForTeacher', [CourseController::class, 'getEvaluationsAndProfitsForTeacher']);
    Route::get('/BestSellingAndNewCourses', [CourseController::class, 'BestSellingAndNewCourses']);

    //Block and unblock students
    Route::post('/block-student', [BlockController::class, 'blockStudent']);
    Route::post('/unblock-student', [BlockController::class, 'unblockStudent']);
});


Route::post('admin/login', [AuthController::class, 'LoginAdmin']);
Route::prefix('admin')->middleware(['auth:student', 'checkIfAdmin'])->group(function () {

    // Course Routes
    Route::post('/courses/{id}/publish', [CourseController::class, 'publish']);
    Route::post('/courses/{id}/reject', [CourseController::class, 'reject']);
    // Section Routes
    Route::post('/sections/create', [SectionController::class, 'create']);
    Route::put('/sections/{id}/update', [SectionController::class, 'update']);
    Route::put('/sections/{id}/activate', [SectionController::class, 'updateStatusToActive']);
    Route::get('/sections/active', [SectionController::class, 'getActiveSections']);
    Route::get('/sections/inactive', [SectionController::class, 'getInactiveSections']);
    Route::delete('/sections/{id}/delete', [SectionController::class, 'delete']);
    Route::get('/sections/{id}/courses', [SectionController::class, 'getCoursesBySection']);
    // Admin Dashboard Routes
    Route::get('/dashboard/section-comparison', [AdminController::class, 'SectionComparison']);
    Route::get('/dashboard/student-activity', [AdminController::class, 'StudentActiveOrNot']);
    Route::get('/dashboard/recent-events', [AdminController::class, 'ResentFiveEvent']);
    Route::get('/dashboard/latest-courses', [AdminController::class, 'LatestCourses']);
    Route::get('/dashboard/pending-orders', [AdminController::class, 'OrderPending']);
    Route::get('/dashboard/statistics', [AdminController::class, 'Statistics']);
    //Student Management Routes
    Route::get('/dashboard/students', [AdminController::class, 'studentDashboard']);
    Route::get('students/{id}', [AdminController::class, 'studentDetails']);
    // Teacher Management Routes
    Route::get('/dashboard/teachers', [AdminController::class, 'getTeacherWithSearchAndFilter']);
    Route::get('/dashboard/teachers/{id}', [AdminController::class, 'getTeacherDetails']);
    Route::get('/dashboard/teachers/performanceStats/{id}', [AdminController::class, 'getPerformanceStats']);
    //course routes
    Route::get('/dashboard/course/pending', [AdminController::class, 'PendingCourses']);
    Route::get('/dashboard/course', [AdminController::class, 'getCourse']);
    Route::get('/dashboard/course/{id}', [AdminController::class, 'getCourseDetails']);
    Route::get('/dashboard/course/{id}/statistics', [AdminController::class, 'getCourseStatistics']);
    //Route Revenue
        Route::get('/dashboard/revenue/report', [AdminController::class, 'getAdminProfitsReport']);
    Route::get('/dashboard/revenue', [AdminController::class, 'RevenueStatistics']);
    Route::get('/dashboard/revenue/{period}', [AdminController::class, 'getRevenueChartData']);
    Route::get('/dashboard/BestSellingCourses', [AdminController::class, 'BestSellingCourses']);
    Route::get('/dashboard/selling-orders', [AdminController::class, 'OrdersPaid']);
    //pending orders
    Route::get('/dashboard/courses/teacher', [AdminController::class, 'getCourse']);
    Route::get('/dashboard/orders', [AdminController::class, 'Orders']);
    Route::put('/dashboard/updateStatusToPaid/{orderId}',[OrderController::class, 'PaidOrder']);
    Route::put('/dashboard/updateStatusToFailed/{orderId}', [OrderController::class, 'FailedOrder']);
    Route::get('/dashboard/order/details/{orderId}', [AdminController::class, 'OrderDetails']);

});
Route::get('student/videos/{id}/comments', [CommentController::class, 'index'])->middleware('auth:student');
Route::get('/videos/{id}/comments', [CommentController::class, 'getCommentsForTeacher'])->middleware('auth:teacher');
Route::post('/videos/{id}/comments/user', [CommentController::class, 'storeuser'])->middleware('auth:student');
Route::post('/videos/{id}/comments/teacher', [CommentController::class, 'storeTeacher'])->middleware('auth:teacher');

// Comments that mention the authenticated teacher or student
Route::get('/teacher/comments/mentions', [CommentController::class, 'mentionsForTeacher'])->middleware('auth:teacher');
Route::get('/user/comments/mentions', [CommentController::class, 'mentionsForUser'])->middleware('auth:student');
Route::put('/comments/{id}/update', [CommentController::class, 'updateComment'])->middleware('auth:student,teacher');
Route::delete('/comments/{id}/delete', [CommentController::class, 'deleteComment'])->middleware('auth:student,teacher');
// Notifications routes
Route::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:student,teacher');
Route::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:student,teacher');
Route::post('/notifications/read-all', [NotificationsController::class, 'markAllRead'])->middleware('auth:student,teacher');
Route::delete('/notifications/{id}', [NotificationsController::class, 'delete'])->middleware('auth:student,teacher');
Route::delete('/notifications/delete-all', [NotificationsController::class, 'deleteAll'])->middleware('auth:student,teacher');
Route::get('/notifications/unread', [NotificationsController::class, 'getNotificationNotRead'])->middleware('auth:student,teacher');
Route::get('/getlatest-five-notifications', [NotificationsController::class, 'getLatestFiveNotifications'])->middleware('auth:student,teacher');
