<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClinicDashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ClinicSettingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PatientReportController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\NursingController;
use App\Http\Controllers\PoliController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AttendanceSettingController;
use App\Http\Controllers\StaffScheduleController;
use App\Http\Controllers\WorkShiftController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\MedicalLetterController;
use App\Http\Controllers\SupportOrderController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PharmacyDashboardController;
use App\Http\Controllers\PharmacyPrescriptionController;
use App\Http\Controllers\PharmacySaleController;
use App\Http\Controllers\SalaryProfileController;
use App\Http\Controllers\ServiceFeeController;

/************************ Clinic Routes ******************************/
/*
 | Every route requires login. Access per menu is controlled by the
 | "permission:" middleware; permission keys live in config/permissions.php
 | and are assigned to roles in Pengaturan > Manajemen Role.
 | "permission:a,b" means the user needs a OR b.
 */
Route::group(['middleware' => 'auth'], function () {
    Route::group(['prefix' => '{language}'], function () {
        Route::group(['prefix' => 'clinic', 'as' => 'clinic.'], function () {

            // Dashboard: open to every logged-in user; finance widgets are hidden without reports.finance
            Route::get('dashboard', [ClinicDashboardController::class, 'index'])->name('dashboard');

            // Patients
            Route::group(['prefix' => 'patients', 'as' => 'patients.'], function () {
                Route::get('/', [PatientController::class, 'index'])->name('index')->middleware('permission:patients.view');
                Route::get('create', [PatientController::class, 'create'])->name('create')->middleware('permission:patients.manage');
                Route::post('store', [PatientController::class, 'store'])->name('store')->middleware('permission:patients.manage');
                Route::get('{id}', [PatientController::class, 'show'])->name('show')->middleware('permission:patients.view');
                Route::get('{id}/edit', [PatientController::class, 'edit'])->name('edit')->middleware('permission:patients.manage');
                Route::put('{id}', [PatientController::class, 'update'])->name('update')->middleware('permission:patients.manage');
                Route::delete('{id}', [PatientController::class, 'destroy'])->name('destroy')->middleware('permission:patients.delete');
                Route::get('api/search', [PatientController::class, 'search'])->name('search')->middleware('permission:patients.view,appointments.manage');
            });

            // Doctors
            Route::group(['prefix' => 'doctors', 'as' => 'doctors.'], function () {
                Route::get('/', [DoctorController::class, 'index'])->name('index')->middleware('permission:doctors.view');
                Route::get('create', [DoctorController::class, 'create'])->name('create')->middleware('permission:doctors.manage');
                Route::post('store', [DoctorController::class, 'store'])->name('store')->middleware('permission:doctors.manage');
                Route::get('{id}', [DoctorController::class, 'show'])->name('show')->middleware('permission:doctors.view');
                Route::get('{id}/edit', [DoctorController::class, 'edit'])->name('edit')->middleware('permission:doctors.manage');
                Route::put('{id}', [DoctorController::class, 'update'])->name('update')->middleware('permission:doctors.manage');
                Route::delete('{id}', [DoctorController::class, 'destroy'])->name('destroy')->middleware('permission:doctors.delete');
                Route::get('api/active', [DoctorController::class, 'getActive'])->name('active')->middleware('permission:doctors.view,appointments.manage');
            });

            // Poli (master data)
            Route::group(['prefix' => 'polis', 'as' => 'polis.', 'middleware' => 'permission:polis.manage'], function () {
                Route::get('/', [PoliController::class, 'index'])->name('index');
                Route::post('store', [PoliController::class, 'store'])->name('store');
                Route::get('{id}/edit', [PoliController::class, 'edit'])->name('edit')->whereNumber('id');
                Route::put('{id}', [PoliController::class, 'update'])->name('update')->whereNumber('id');
                Route::delete('{id}', [PoliController::class, 'destroy'])->name('destroy')->whereNumber('id');
            });

            // Nurse step: anamnesis, vital signs, triage, poli & doctor
            Route::group(['prefix' => 'nursing', 'as' => 'nursing.', 'middleware' => 'permission:nursing.manage'], function () {
                Route::get('/', [NursingController::class, 'index'])->name('index');
                Route::get('{appointmentId}', [NursingController::class, 'edit'])->name('edit')->whereNumber('appointmentId');
                Route::put('{appointmentId}', [NursingController::class, 'update'])->name('update')->whereNumber('appointmentId');
            });

            // Poli penunjang: orders, results and private result files
            Route::group(['prefix' => 'support-orders', 'as' => 'support-orders.'], function () {
                Route::get('/', [SupportOrderController::class, 'index'])->name('index')->middleware('permission:support.view,support.manage');
                Route::get('create/{appointmentId}', [SupportOrderController::class, 'create'])->name('create')->middleware('permission:support.order')->whereNumber('appointmentId');
                Route::post('store/{appointmentId}', [SupportOrderController::class, 'store'])->name('store')->middleware('permission:support.order')->whereNumber('appointmentId');
                Route::get('{id}/result', [SupportOrderController::class, 'edit'])->name('edit')->middleware('permission:support.manage')->whereNumber('id');
                Route::put('{id}', [SupportOrderController::class, 'update'])->name('update')->middleware('permission:support.manage')->whereNumber('id');
                Route::post('{id}/cancel', [SupportOrderController::class, 'cancel'])->name('cancel')->middleware('permission:support.order,support.manage')->whereNumber('id');
                Route::post('complete-visit/{appointmentId}', [SupportOrderController::class, 'completeVisit'])->name('complete-visit')
                    ->middleware('permission:support.manage,payments.manage,appointments.manage')->whereNumber('appointmentId');
            });
            Route::get('support-files/{id}', [SupportOrderController::class, 'download'])->name('support-files.show')
                ->middleware('permission:support.view,support.manage,medical_records.view')->whereNumber('id');
            Route::delete('support-files/{id}', [SupportOrderController::class, 'destroyFile'])->name('support-files.destroy')
                ->middleware('permission:support.manage')->whereNumber('id');

            // Services
            Route::group(['prefix' => 'services', 'as' => 'services.'], function () {
                Route::get('/', [ServiceController::class, 'index'])->name('index')->middleware('permission:services.view');
                Route::get('create', [ServiceController::class, 'create'])->name('create')->middleware('permission:services.manage');
                Route::post('store', [ServiceController::class, 'store'])->name('store')->middleware('permission:services.manage');
                Route::get('{id}/edit', [ServiceController::class, 'edit'])->name('edit')->middleware('permission:services.manage');
                Route::put('{id}', [ServiceController::class, 'update'])->name('update')->middleware('permission:services.manage');
                Route::delete('{id}', [ServiceController::class, 'destroy'])->name('destroy')->middleware('permission:services.delete');
                Route::get('api/active', [ServiceController::class, 'getActive'])->name('active')->middleware('permission:services.view,medical_records.manage');
            });

            // Medicines
            Route::group(['prefix' => 'medicines', 'as' => 'medicines.'], function () {
                Route::get('/', [MedicineController::class, 'index'])->name('index')->middleware('permission:medicines.view');
                Route::get('create', [MedicineController::class, 'create'])->name('create')->middleware('permission:medicines.manage');
                Route::post('store', [MedicineController::class, 'store'])->name('store')->middleware('permission:medicines.manage');
                Route::get('low-stock', [MedicineController::class, 'lowStock'])->name('low-stock')->middleware('permission:medicines.view');
                Route::get('{id}/edit', [MedicineController::class, 'edit'])->name('edit')->middleware('permission:medicines.manage');
                Route::put('{id}', [MedicineController::class, 'update'])->name('update')->middleware('permission:medicines.manage');
                Route::delete('{id}', [MedicineController::class, 'destroy'])->name('destroy')->middleware('permission:medicines.delete');
                Route::get('api/active', [MedicineController::class, 'getActive'])->name('active')->middleware('permission:medicines.view,medical_records.manage');
                Route::patch('{id}/stock', [MedicineController::class, 'updateStock'])->name('update-stock')->middleware('permission:medicines.stock');
                Route::get('{id}/stock-card', [MedicineController::class, 'stockCard'])->name('stock-card')->middleware('permission:medicines.view');
                Route::post('{id}/stock-movements', [MedicineController::class, 'storeMovement'])->name('stock-movements.store')->middleware('permission:medicines.stock');
            });

            // Farmasi: suppliers, purchase receipts, returns to suppliers
            Route::group(['prefix' => 'suppliers', 'as' => 'suppliers.', 'middleware' => 'permission:suppliers.manage'], function () {
                Route::get('/', [SupplierController::class, 'index'])->name('index');
                Route::post('store', [SupplierController::class, 'store'])->name('store');
                Route::get('{id}/edit', [SupplierController::class, 'edit'])->name('edit')->whereNumber('id');
                Route::put('{id}', [SupplierController::class, 'update'])->name('update')->whereNumber('id');
                Route::delete('{id}', [SupplierController::class, 'destroy'])->name('destroy')->whereNumber('id');
            });
            Route::group(['prefix' => 'purchases', 'as' => 'purchases.', 'middleware' => 'permission:purchases.manage'], function () {
                Route::get('/', [PurchaseController::class, 'index'])->name('index');
                Route::get('create', [PurchaseController::class, 'create'])->name('create');
                Route::post('store', [PurchaseController::class, 'store'])->name('store');
                Route::get('{id}', [PurchaseController::class, 'show'])->name('show')->whereNumber('id');
            });
            Route::group(['prefix' => 'purchase-returns', 'as' => 'purchase-returns.', 'middleware' => 'permission:purchases.return'], function () {
                Route::get('/', [PurchaseController::class, 'returns'])->name('index');
                Route::get('create', [PurchaseController::class, 'createReturn'])->name('create');
                Route::post('store', [PurchaseController::class, 'storeReturn'])->name('store');
                Route::get('{id}', [PurchaseController::class, 'showReturn'])->name('show')->whereNumber('id');
            });
            Route::get('pharmacy', [PharmacyDashboardController::class, 'index'])->name('pharmacy.dashboard')->middleware('permission:pharmacy.dashboard');
            // Farmasi: correct clinic prescriptions (doctor is notified), resep luar & penjualan obat generik
            Route::group(['prefix' => 'pharmacy', 'as' => 'pharmacy.'], function () {
                Route::get('prescriptions/{id}/edit', [PharmacyPrescriptionController::class, 'edit'])->name('prescriptions.edit')
                    ->middleware('permission:pharmacy.prescriptions')->whereNumber('id');
                Route::put('prescriptions/{id}', [PharmacyPrescriptionController::class, 'update'])->name('prescriptions.update')
                    ->middleware('permission:pharmacy.prescriptions')->whereNumber('id');
                Route::group(['prefix' => 'sales', 'as' => 'sales.', 'middleware' => 'permission:pharmacy.sales'], function () {
                    Route::get('create/{type}', [PharmacySaleController::class, 'create'])->name('create')->whereIn('type', ['external', 'generic']);
                    Route::post('store/{type}', [PharmacySaleController::class, 'store'])->name('store')->whereIn('type', ['external', 'generic']);
                    Route::get('{id}', [PharmacySaleController::class, 'show'])->name('show')->whereNumber('id');
                    Route::get('{id}/print', [PharmacySaleController::class, 'print'])->name('print')->whereNumber('id');
                });
            });

            // Appointments
            Route::group(['prefix' => 'appointments', 'as' => 'appointments.'], function () {
                Route::get('/', [AppointmentController::class, 'index'])->name('index')->middleware('permission:appointments.view');
                Route::get('today', [AppointmentController::class, 'today'])->name('today')->middleware('permission:appointments.view');
                Route::get('create', [AppointmentController::class, 'create'])->name('create')->middleware('permission:appointments.manage');
                Route::get('display', [AppointmentController::class, 'display'])->name('display')->middleware('permission:queue.display');
                Route::get('waiting', [AppointmentController::class, 'getWaitingQueue'])->name('waiting')->middleware('permission:queue.display,appointments.view');
                Route::post('store', [AppointmentController::class, 'store'])->name('store')->middleware('permission:appointments.manage');
                Route::post('call-next', [AppointmentController::class, 'callNext'])->name('call-next')->middleware('permission:appointments.call');
                Route::get('{id}/print-struk', [AppointmentController::class, 'printStruk'])->name('print-struk')->middleware('permission:appointments.view');
                Route::get('{id}', [AppointmentController::class, 'show'])->name('show')->middleware('permission:appointments.view');
                Route::get('{id}/edit', [AppointmentController::class, 'edit'])->name('edit')->middleware('permission:appointments.manage');
                Route::put('{id}', [AppointmentController::class, 'update'])->name('update')->middleware('permission:appointments.manage');
                Route::delete('{id}', [AppointmentController::class, 'destroy'])->name('destroy')->middleware('permission:appointments.delete');
                Route::patch('{id}/status', [AppointmentController::class, 'updateStatus'])->name('update-status')->middleware('permission:appointments.call');
                Route::post('{id}/call', [AppointmentController::class, 'callSpecific'])->name('call-specific')->middleware('permission:appointments.call');
            });

            // Medical Records
            Route::group(['prefix' => 'medical-records', 'as' => 'medical-records.'], function () {
                Route::get('/', [MedicalRecordController::class, 'index'])->name('index')->middleware('permission:medical_records.view');
                Route::get('create/{appointmentId?}', [MedicalRecordController::class, 'create'])->name('create')->middleware('permission:medical_records.manage');
                Route::post('store', [MedicalRecordController::class, 'store'])->name('store')->middleware('permission:medical_records.manage');
                Route::get('queue', [MedicalRecordController::class, 'queue'])->name('queue')->middleware('permission:medical_records.manage');
                Route::get('{id}/edit', [MedicalRecordController::class, 'edit'])->name('edit')->middleware('permission:medical_records.edit')->whereNumber('id');
                Route::put('{id}', [MedicalRecordController::class, 'update'])->name('update')->middleware('permission:medical_records.edit')->whereNumber('id');
                Route::get('{id}', [MedicalRecordController::class, 'show'])->name('show')->middleware('permission:medical_records.view');
                Route::get('{id}/print', [MedicalRecordController::class, 'print'])->name('print')->middleware('permission:medical_records.view');
                Route::get('patient/{patientId}/history', [MedicalRecordController::class, 'patientHistory'])->name('patient-history')->middleware('permission:medical_records.view');
            });

            // Surat medis (sehat, sakit, rujukan)
            Route::group(['prefix' => 'letters', 'as' => 'letters.'], function () {
                Route::get('/', [MedicalLetterController::class, 'index'])->name('index')->middleware('permission:letters.view');
                Route::get('create', [MedicalLetterController::class, 'create'])->name('create')->middleware('permission:letters.manage');
                Route::post('store', [MedicalLetterController::class, 'store'])->name('store')->middleware('permission:letters.manage');
                Route::get('{id}/edit', [MedicalLetterController::class, 'edit'])->name('edit')->middleware('permission:letters.manage')->whereNumber('id');
                Route::put('{id}', [MedicalLetterController::class, 'update'])->name('update')->middleware('permission:letters.manage')->whereNumber('id');
                Route::post('{id}/void', [MedicalLetterController::class, 'void'])->name('void')->middleware('permission:letters.manage')->whereNumber('id');
                Route::get('{id}/print', [MedicalLetterController::class, 'print'])->name('print')->middleware('permission:letters.view')->whereNumber('id');
            });

            // Payments
            Route::group(['prefix' => 'payments', 'as' => 'payments.'], function () {
                Route::get('/', [PaymentController::class, 'index'])->name('index')->middleware('permission:payments.view');
                Route::get('create/{appointmentId?}', [PaymentController::class, 'create'])->name('create')->middleware('permission:payments.manage');
                Route::post('store', [PaymentController::class, 'store'])->name('store')->middleware('permission:payments.manage');
                Route::get('report', [PaymentController::class, 'report'])->name('report')->middleware('permission:reports.finance');
                Route::get('{id}', [PaymentController::class, 'show'])->name('show')->middleware('permission:payments.view');
                Route::get('{id}/invoice', [PaymentController::class, 'invoice'])->name('invoice')->middleware('permission:payments.view');
                Route::get('{id}/receipt', [PaymentController::class, 'receipt'])->name('receipt')->middleware('permission:payments.view');
                Route::delete('{id}', [PaymentController::class, 'destroy'])->name('destroy')->middleware('permission:payments.cancel');
                Route::patch('{id}/status', [PaymentController::class, 'updateStatus'])->name('update-status')->middleware('permission:payments.cancel');
                Route::get('{id}/refund', [PaymentController::class, 'refundForm'])->name('refund-form')->middleware('permission:payments.refund');
                Route::post('{id}/refund', [PaymentController::class, 'refund'])->name('refund')->middleware('permission:payments.refund');
            });

            // Reports
            Route::group(['prefix' => 'reports', 'as' => 'reports.', 'middleware' => 'permission:reports.finance'], function () {
                Route::get('daily', [ReportController::class, 'daily'])->name('daily');
                Route::get('monthly', [ReportController::class, 'monthly'])->name('monthly');
                Route::get('yearly', [ReportController::class, 'yearly'])->name('yearly');
            });

            // Patient Reports (KB, Imunisasi, Ibu Hamil, Melahirkan, Umum)
            Route::group(['prefix' => 'patient-reports', 'as' => 'patient-reports.', 'middleware' => 'permission:reports.patients'], function () {
                Route::get('kb', [PatientReportController::class, 'kb'])->name('kb');
                Route::get('imunisasi', [PatientReportController::class, 'imunisasi'])->name('imunisasi');
                Route::get('ibu-hamil', [PatientReportController::class, 'ibuHamil'])->name('ibu-hamil');
                Route::get('melahirkan', [PatientReportController::class, 'melahirkan'])->name('melahirkan');
                Route::get('umum', [PatientReportController::class, 'umum'])->name('umum');
            });

            // Settings
            Route::group(['prefix' => 'settings', 'as' => 'settings.', 'middleware' => 'permission:settings.manage'], function () {
                Route::get('profile', [ClinicSettingController::class, 'index'])->name('profile');
                Route::put('profile', [ClinicSettingController::class, 'update'])->name('profile.update');
            });

            // User Management
            Route::group(['prefix' => 'users', 'as' => 'users.', 'middleware' => 'permission:users.manage'], function () {
                Route::get('/', [UserManagementController::class, 'index'])->name('index');
                Route::get('create', [UserManagementController::class, 'create'])->name('create');
                Route::post('store', [UserManagementController::class, 'store'])->name('store');
                Route::get('{id}/edit', [UserManagementController::class, 'edit'])->name('edit');
                Route::put('{id}', [UserManagementController::class, 'update'])->name('update');
                Route::delete('{id}', [UserManagementController::class, 'destroy'])->name('destroy');
            });

            // Role & permission management
            Route::group(['prefix' => 'roles', 'as' => 'roles.', 'middleware' => 'permission:roles.manage'], function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::get('create', [RoleController::class, 'create'])->name('create');
                Route::post('store', [RoleController::class, 'store'])->name('store');
                Route::get('{id}/edit', [RoleController::class, 'edit'])->name('edit');
                Route::put('{id}', [RoleController::class, 'update'])->name('update');
                Route::delete('{id}', [RoleController::class, 'destroy'])->name('destroy');
            });

            // Arsip Data (soft-deleted records)
            Route::group(['prefix' => 'archive', 'as' => 'archive.', 'middleware' => 'permission:archive.manage'], function () {
                Route::get('/', [ArchiveController::class, 'index'])->name('index');
                Route::post('{type}/{id}/restore', [ArchiveController::class, 'restore'])->name('restore')->whereNumber('id');
            });

            // Absensi karyawan: own check-in/out
            Route::group(['prefix' => 'attendance', 'as' => 'attendance.', 'middleware' => 'permission:attendance.self'], function () {
                Route::get('/', [AttendanceController::class, 'index'])->name('my');
                Route::post('check-in', [AttendanceController::class, 'checkIn'])->name('check-in')->middleware('throttle:20,1');
                Route::post('check-out', [AttendanceController::class, 'checkOut'])->name('check-out')->middleware('throttle:20,1');
            });

            // Shifts, roster and attendance location settings
            Route::group(['middleware' => 'permission:attendance.manage'], function () {
                Route::group(['prefix' => 'work-shifts', 'as' => 'work-shifts.'], function () {
                    Route::get('/', [WorkShiftController::class, 'index'])->name('index');
                    Route::post('store', [WorkShiftController::class, 'store'])->name('store');
                    Route::get('{id}/edit', [WorkShiftController::class, 'edit'])->name('edit')->whereNumber('id');
                    Route::put('{id}', [WorkShiftController::class, 'update'])->name('update')->whereNumber('id');
                    Route::delete('{id}', [WorkShiftController::class, 'destroy'])->name('destroy')->whereNumber('id');
                });
                Route::group(['prefix' => 'schedules', 'as' => 'schedules.'], function () {
                    Route::get('/', [StaffScheduleController::class, 'index'])->name('index');
                    Route::post('update', [StaffScheduleController::class, 'update'])->name('update');
                    Route::post('copy-previous', [StaffScheduleController::class, 'copyPrevious'])->name('copy-previous');
                });
                Route::get('attendance-settings', [AttendanceSettingController::class, 'edit'])->name('attendance-settings.edit');
                Route::put('attendance-settings', [AttendanceSettingController::class, 'update'])->name('attendance-settings.update');
            });

            // Attendance report and corrections
            Route::group(['prefix' => 'attendance-report', 'as' => 'attendance-report.', 'middleware' => 'permission:attendance.report'], function () {
                Route::get('/', [AttendanceReportController::class, 'index'])->name('index');
                Route::get('export', [AttendanceReportController::class, 'export'])->name('export');
                Route::get('{userId}/{date}/edit', [AttendanceReportController::class, 'edit'])->name('edit')->whereNumber('userId');
                Route::put('{userId}/{date}', [AttendanceReportController::class, 'update'])->name('update')->whereNumber('userId');
            });

            // Payroll
            Route::group(['middleware' => 'permission:payroll.manage'], function () {
                Route::get('salary-profiles', [SalaryProfileController::class, 'index'])->name('salary-profiles.index');
                Route::get('salary-profiles/{userId}/edit', [SalaryProfileController::class, 'edit'])->name('salary-profiles.edit')->whereNumber('userId');
                Route::put('salary-profiles/{userId}', [SalaryProfileController::class, 'update'])->name('salary-profiles.update')->whereNumber('userId');
                Route::get('service-fees', [ServiceFeeController::class, 'index'])->name('service-fees.index');
                Route::post('service-fees', [ServiceFeeController::class, 'update'])->name('service-fees.update');

                Route::group(['prefix' => 'payroll', 'as' => 'payroll.'], function () {
                    Route::get('/', [PayrollController::class, 'index'])->name('index');
                    Route::post('store', [PayrollController::class, 'store'])->name('store');
                    Route::get('{id}', [PayrollController::class, 'show'])->name('show')->whereNumber('id');
                    Route::post('{id}/recalculate', [PayrollController::class, 'recalculate'])->name('recalculate')->whereNumber('id');
                    Route::post('{id}/status', [PayrollController::class, 'changeStatus'])->name('status')->whereNumber('id');
                    Route::get('{id}/export', [PayrollController::class, 'export'])->name('export')->whereNumber('id');
                });
                Route::get('payslips/{id}', [PayrollController::class, 'payslip'])->name('payslips.show')->whereNumber('id');
                Route::post('payslips/{id}/adjust', [PayrollController::class, 'adjust'])->name('payslips.adjust')->whereNumber('id');
            });
            // Employees print their own published payslip; the controller checks ownership
            Route::get('payslips/{id}/print', [PayrollController::class, 'print'])->name('payslips.print')->whereNumber('id')
                ->middleware('permission:payroll.manage,payroll.self');
            Route::get('my-payslips', [PayrollController::class, 'mine'])->name('payroll.mine')->middleware('permission:payroll.self');

            // Audit Log (read only)
            Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:audit.view');

            // Backup Database
            Route::group(['prefix' => 'backup', 'as' => 'backup.', 'middleware' => 'permission:backup.manage'], function () {
                Route::get('/', [BackupController::class, 'index'])->name('index');
                Route::post('create', [BackupController::class, 'create'])->name('create');
                Route::get('download/{filename}', [BackupController::class, 'download'])->name('download');
                Route::delete('{filename}', [BackupController::class, 'destroy'])->name('destroy');
            });

        });
    });
});
