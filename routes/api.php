<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SpecialtyController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\PatientController;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class,'register']);
    Route::post('/login', [AuthController::class,'login']);
    Route::middleware('auth:api')->group(function () {
        Route::post('/logout', [AuthController::class,'logout']);
        Route::post('/refresh', [AuthController::class,'refresh']);
        Route::get('/me', [AuthController::class,'me'])->middleware('permission:profile.view');
        Route::get('/specialties', [SpecialtyController::class,'index'])->middleware('permission:specialties.view');
        Route::get('/doctors', [DoctorController::class,'index'])->middleware('permission:doctors.view');
        Route::get('/doctors/{doctor}/available-slots', [ScheduleController::class,'available'])->middleware('permission:availability.view');
        Route::get('/patients/me/appointments', [AppointmentController::class,'myAppointments'])->middleware('permission:appointments.view-own');
        Route::post('/appointments', [AppointmentController::class,'store'])->middleware('permission:appointments.book');
        Route::get('/appointments', [AppointmentController::class,'index'])->middleware('permission:appointments.view-all');
        Route::get('/appointments/{appointment}', [AppointmentController::class,'show'])->middleware('permission:appointments.view');
        Route::post('/appointments/{appointment}/confirm', [AppointmentController::class,'confirm'])->middleware('permission:appointments.confirm');
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class,'cancel'])->middleware('permission:appointments.cancel');

        Route::middleware('permission:roles.view')->group(function () {
            Route::get('/roles', [RoleController::class,'index']);
            Route::get('/roles/{role}/permissions', [RoleController::class,'showPermissions']);
        });
        Route::get('/permissions', [RoleController::class,'permissions'])->middleware('permission:permissions.view');
        Route::post('/roles', [RoleController::class,'store'])->middleware('permission:roles.create');
        Route::put('/roles/{role}', [RoleController::class,'update'])->middleware('permission:roles.update');
        Route::delete('/roles/{role}', [RoleController::class,'destroy'])->middleware('permission:roles.delete');
        Route::post('/roles/{role}/permissions', [RoleController::class,'syncPermissions'])->middleware('permission:roles.permissions.manage');
        Route::post('/users/{user}/roles', [RoleController::class,'assignRole'])->middleware('permission:users.roles.assign');

        Route::post('/specialties', [SpecialtyController::class,'store'])->middleware('permission:specialties.manage');
        Route::put('/specialties/{specialty}', [SpecialtyController::class,'update'])->middleware('permission:specialties.manage');
        Route::delete('/specialties/{specialty}', [SpecialtyController::class,'destroy'])->middleware('permission:specialties.manage');
        Route::post('/doctors', [DoctorController::class,'store'])->middleware('permission:doctors.manage');
        Route::put('/doctors/{doctor}', [DoctorController::class,'update'])->middleware('permission:doctors.manage');
        Route::put('/doctors/{doctor}/specialties', [DoctorController::class,'syncSpecialties'])->middleware('permission:doctors.specialties.manage');
        Route::put('/doctors/{doctor}/schedules', [ScheduleController::class,'updateWeekly'])->middleware('permission:schedules.manage');
        Route::get('/doctors/me/appointments', [AppointmentController::class,'doctorSchedule'])->middleware('permission:appointments.view-doctor-schedule');
        Route::post('/appointments/{appointment}/check-in', [AppointmentController::class,'checkIn'])->middleware('permission:appointments.check-in');
        Route::post('/appointments/{appointment}/no-show', [AppointmentController::class,'markNoShow'])->middleware('permission:appointments.mark-no-show');
        Route::put('/appointments/{appointment}/medical-record', [MedicalRecordController::class,'upsert'])->middleware('permission:medical-records.write');
        Route::get('/appointments/{appointment}/medical-record', [MedicalRecordController::class,'show'])->middleware('permission:medical-records.view');
        Route::post('/patients/{patient}/unrestrict', [PatientController::class,'unrestrict'])->middleware('permission:patients.unrestrict');
        Route::get('/patients', [PatientController::class,'index'])->middleware('permission:patients.view');
        Route::post('/patients', [PatientController::class,'store'])->middleware('permission:patients.create');
    });
});
