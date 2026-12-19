<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\CourseCatalogController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseSectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\InstructorProfileController;
use App\Http\Controllers\InstructorReviewController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Guests can browse; signing in is only needed to enroll
Route::get('courses', CourseCatalogController::class)->name('courses.index');

Route::view('sign-in', 'login')->name('login')->middleware('guest');
Route::post('login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');

Route::view('register', 'register')->name('register')->middleware('guest');
Route::post('sign-up', [AuthController::class, 'register'])->name('register.post')->middleware('guest');

Route::post('logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::view('forgot-password', 'auth.forgot-password')->name('password.request')->middleware('guest');
Route::post('forgot-password', [PasswordResetController::class, 'store'])->name('password.email')->middleware(['guest', 'throttle:5,1']);
Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset')->middleware('guest');
Route::post('reset-password', [PasswordResetController::class, 'update'])->name('password.update')->middleware('guest');
Route::post('send-message', [MessageController::class, '__invoke'])->name('send-message')->middleware('auth');

// Students and instructors both open profiles, so these sit outside the student/instructor prefixes
Route::middleware('auth')->group(function () {
    Route::get('instructors/{user}/profile', [InstructorProfileController::class, 'show'])->name('instructors.show');
    Route::put('instructors/{user}/update-profile', [InstructorProfileController::class, 'update'])->name('instructors.update');
    Route::delete('delete-profile/{user}', [InstructorProfileController::class, 'deleteProfile'])->name('instructors.delete');

    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

Route::prefix('student')->middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('role-redirect');
    Route::get('courses/{course:slug}', [DashboardController::class, 'show'])->name('courses.show')->can('view', 'course')->withoutMiddleware('auth');
    Route::get('courses/{course:slug}/learn', [DashboardController::class, 'learn'])->name('courses.learn');
    Route::get('my-courses', [DashboardController::class, 'myCourses'])->name('my-courses');
    Route::get('courses/{course}/enroll', [CourseController::class, 'enroll'])->name('courses.enroll')->can('enroll', 'course');
    Route::post('courses/{course}/checkout', [CourseController::class, 'checkout'])->name('courses.checkout');
    Route::get('courses/{course}/paid', [CourseController::class, 'paid'])->name('courses.paid');
    Route::get('courses/{course}/grades', [CourseController::class, 'showGrades'])->name('course.grades');
    Route::get('courses/{course}/messages', [MessageController::class, 'showMessages'])->name('course.messages')->can('enrolled', 'course');
    Route::post('courses/{course}/review', [InstructorReviewController::class, 'store'])->name('course.review')->can('enrolled', 'course');
    Route::post('submit-assignment/{courseSectionContent}', [CourseController::class, 'submitAssignment'])->name('courses.submit-assignment');
    Route::post('contents/{courseSectionsContent}/complete', [CourseController::class, 'completeContent'])->name('contents.complete');
    Route::delete('contents/{courseSectionsContent}/complete', [CourseController::class, 'uncompleteContent'])->name('contents.uncomplete');
    Route::post('sections/{courseSection}/complete', [CourseController::class, 'completeSection'])->name('sections.complete');
    Route::delete('sections/{courseSection}/complete', [CourseController::class, 'uncompleteSection'])->name('sections.uncomplete');
});

Route::prefix('admin')->middleware(['auth'])->group(function () {
    Route::get('courses/create', [CourseController::class, 'create'])->name('courses.create')->can('create', App\Models\Course::class);
    Route::post('courses/store', [CourseController::class, 'store'])->name('courses.store');
    Route::delete('courses/{course}/delete', [CourseController::class, 'delete'])->name('courses.destroy')->can('manage', 'course');
    Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit')->can('manage', 'course');
    Route::put('courses/{course}/update', [CourseController::class, 'update'])->name('courses.update')->can('manage', 'course');
});

Route::prefix('instructor')->middleware(['auth', 'role-redirect'])->group(function () {
    Route::get('my-courses', [DashboardController::class, 'instructorCourses'])->name('instructor.courses');
    Route::get('dashboard', [DashboardController::class, 'instructorDashboard'])->name('instructor.dashboard')->middleware('role-redirect');
    Route::get('courses/{course}/manage', [InstructorController::class, 'showCourseManagementPage'])->name('instructor.courses.manage')->can('manage', 'course');
    Route::get('courses/{course}/assignments', [InstructorController::class, 'assignments'])->name('instructor.courses.assignments')->can('manage', 'course');
    Route::get('courses/{course}/assignments/{assignment}/students', [InstructorController::class, 'assignmentStudents'])->name('instructor.courses.assignment.students')->can('manage', 'course');
    Route::get('courses/{course}/my-students', [InstructorController::class, 'manageStudents'])->name('instructor.courses.students')->can('manage', 'course');
    Route::get('courses/{course}/students/{student}/messages', [MessageController::class, 'conversation'])->name('instructor.courses.conversation')->can('manage', 'course');
    Route::patch('courses/{course}/messages/read', [MessageController::class, 'markRead'])->name('instructor.courses.messages.read')->can('manage', 'course');
    Route::get('courses/{course}/sections/create', [CourseSectionController::class, 'create'])->name('instructor.courses.sections.create')->can('manage', 'course');
    Route::post('courses/{course}/sections', [CourseSectionController::class, 'store'])->name('instructor.courses.sections.store')->can('manage', 'course');
    Route::get('courses/{course}/sections/{courseSection}/edit', [CourseSectionController::class, 'edit'])->name('instructor.courses.sections.edit')->can('manage', 'course')->scopeBindings();
    Route::put('courses/{course}/sections/{courseSection}', [CourseSectionController::class, 'update'])->name('instructor.courses.sections.update')->can('manage', 'course')->scopeBindings();
    Route::delete('courses/{course}/sections/{courseSection}', [CourseSectionController::class, 'destroy'])->name('instructor.courses.sections.destroy')->can('manage', 'course')->scopeBindings();
    Route::patch('courses/{course}/sections/{courseSection}/name', [CourseSectionController::class, 'rename'])->name('instructor.courses.sections.rename')->can('manage', 'course')->scopeBindings();

    Route::post('courses/{course}/submissions/{submission}/grade', [InstructorController::class, 'grade'])->name('instructor.submissions.grade');
    Route::get('courses/{course}/assignments/{assignment}/students/{student}/download-zip', [InstructorController::class, 'downloadZip'])->name('instructor.submissions.download-zip');
});
/*
Route::get('test', function (Request $request) {
    \App\Events\OrderShipmentUpdated::dispatch();
}); */
