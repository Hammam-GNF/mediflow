<?php

use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CashierShiftController;
use App\Http\Controllers\Admin\CashierShiftReportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\FinancialReportController;
use App\Http\Controllers\Admin\InvoiceItemController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MedicalRecordReportController;
use App\Http\Controllers\Admin\MedicationController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\PatientFrontDeskController;
use App\Http\Controllers\Admin\PatientReportController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PolyclinicController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\ReceiptController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\RegistrationReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Doctor\DashboardController as DoctorDashboardController;
use App\Http\Controllers\Doctor\ExaminationController;
use App\Http\Controllers\Doctor\Icd10Controller;
use App\Http\Controllers\Doctor\MedicalRecordController;
use App\Http\Controllers\ProfileController;
use App\Services\Satusehat\SatusehatAuthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {

    /** @var \App\Models\User|null $user */
    $user = Auth::user();

    if ($user) {

        if ($user->hasRole('admin') || $user->hasRole('cashier')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('doctor')) {
            return redirect()->route('doctor.dashboard');
        }
    }

    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin|cashier'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('users', UserController::class);
    Route::get('users/{user}/change-password', [UserController::class, 'changePassword'])->name('users.change-password');
    Route::put('users/{user}/update-password', [UserController::class, 'updatePassword'])->name('users.update-password');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    Route::get('users-trash', [UserController::class, 'trash'])->name('users.trash');
    Route::put('users/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
    Route::delete('users/{user}/force-delete', [UserController::class, 'forceDelete'])->name('users.force-delete');

    Route::resource('polyclinics', PolyclinicController::class)
        ->except(['show']);

    Route::get('polyclinics-trash', [PolyclinicController::class, 'trash'])
        ->name('polyclinics.trash');

    Route::put('polyclinics/{polyclinic}/restore', [PolyclinicController::class, 'restore'])
        ->name('polyclinics.restore');

    Route::delete('polyclinics/{polyclinic}/force-delete', [PolyclinicController::class, 'forceDelete'])
        ->name('polyclinics.force-delete');

    Route::resource('doctors', DoctorController::class);
    Route::get('doctors-trash', [DoctorController::class, 'trash'])->name('doctors.trash');
    Route::put('doctors/{doctor}/restore', [DoctorController::class, 'restore'])->name('doctors.restore');
    Route::delete('doctors/{doctor}/force-delete', [DoctorController::class, 'forceDelete'])->name('doctors.force-delete');

    Route::resource('patients', PatientController::class)
        ->except(['show']);
    Route::get('patients-trash', [PatientController::class, 'trash'])
        ->name('patients.trash');

    Route::put('patients/{patient}/restore', [PatientController::class, 'restore'])
        ->name('patients.restore');

    Route::delete('patients/{patient}/force-delete', [PatientController::class, 'forceDelete'])
        ->name('patients.force-delete');

    Route::get(
        'registrations/patient-search',
        [PatientFrontDeskController::class, 'search']
    )->name('registrations.patient-search');

    Route::post(
        'registrations/patients',
        [PatientFrontDeskController::class, 'store']
    )->name('registrations.patients.store');

    Route::resource('registrations', RegistrationController::class);
    Route::post('registrations/{registration}/retry-satusehat',[RegistrationController::class, 'retrySatusehat'])->name('registrations.retry-satusehat');
    Route::get('registrations-trash', [RegistrationController::class, 'trash'])->name('registrations.trash');
    Route::put('registrations/{registration}/restore', [RegistrationController::class, 'restore'])->name('registrations.restore');
    Route::delete('registrations/{registration}/force-delete', [RegistrationController::class, 'forceDelete'])->name('registrations.force-delete');

    Route::get('queues', [QueueController::class, 'index'])
        ->name('queues.index');

    Route::patch('queues/{queue}/call', [QueueController::class, 'call'])
        ->name('queues.call');

    Route::patch('queues/{queue}/cancel', [QueueController::class, 'cancel'])
        ->name('queues.cancel');

    // Billing: Admin dan Cashier
    Route::resource('invoices', InvoiceController::class)
        ->only(['index', 'show']);

    Route::get(
        'invoices/{invoice}/payment',
        [PaymentController::class, 'create']
    )->name('payments.create');

    Route::post(
        'invoices/{invoice}/payment',
        [PaymentController::class, 'store']
    )->name('payments.store');

    Route::get(
        'receipts/{payment}',
        [ReceiptController::class, 'show']
    )->name('receipts.show');

    Route::get(
        'receipts/{payment}/pdf',
        [ReceiptController::class, 'pdf']
    )->name('receipts.pdf');

    Route::get(
        'receipts/{payment}/pdf/download',
        [ReceiptController::class, 'downloadPdf']
    )->name('receipts.pdf.download');

    Route::middleware('role:admin')->group(function () {
        Route::patch(
            'invoices/{invoice}/cancel',
            [InvoiceController::class, 'cancel']
        )->name('invoices.cancel');

        Route::patch(
            'invoices/{invoice}/discount',
            [InvoiceController::class, 'updateDiscount']
        )->name('invoices.discount');

        Route::patch(
            'invoices/{invoice}/tax',
            [InvoiceController::class, 'updateTax']
        )->name('invoices.tax');

        Route::post(
            'invoices/{invoice}/items',
            [InvoiceItemController::class, 'store']
        )->name('invoice-items.store');

        Route::delete(
            'invoice-items/{invoiceItem}',
            [InvoiceItemController::class, 'destroy']
        )->name('invoice-items.destroy');

        Route::patch(
            'payments/{payment}/approve',
            [PaymentController::class, 'approve']
        )->name('payments.approve');

        Route::patch(
            'payments/{payment}/reject',
            [PaymentController::class, 'reject']
        )->name('payments.reject');

        Route::patch(
            'payments/{payment}/refund',
            [PaymentController::class, 'refund']
        )->name('payments.refund');

        Route::get(
            'reports/financial',
            [FinancialReportController::class, 'index']
        )->name('reports.financial');

        Route::get(
            'reports/financial/pdf',
            [FinancialReportController::class, 'pdf']
        )->name('reports.financial.pdf');

        Route::get(
            'reports/financial/pdf/download',
            [FinancialReportController::class, 'downloadPdf']
        )->name('reports.financial.pdf.download');

        Route::get(
            'reports/financial/preview',
            [FinancialReportController::class, 'preview']
        )->name('reports.financial.preview');

        Route::get(
            'reports/financial/export',
            [FinancialReportController::class, 'export']
        )->name('reports.financial.export');
    });

    Route::get('reports/registrations', [RegistrationReportController::class, 'index'])
        ->name('reports.registrations');

    Route::get('reports/registrations/pdf', [RegistrationReportController::class, 'pdf'])
        ->name('reports.registrations.pdf');

    Route::get('reports/registrations/pdf/download', [RegistrationReportController::class, 'downloadPdf'])
        ->name('reports.registrations.pdf.download');

    Route::get('reports/registrations/preview', [RegistrationReportController::class, 'preview'])
        ->name('reports.registrations.preview');

    Route::get('reports/registrations/export', [RegistrationReportController::class, 'export'])
        ->name('reports.registrations.export');

    Route::get(
        'reports/patients',
        [PatientReportController::class, 'index']
    )->name('reports.patients');

    Route::get(
        'reports/patients/pdf',
        [PatientReportController::class, 'pdf']
    )->name('reports.patients.pdf');

    Route::get(
        'reports/patients/pdf/download',
        [PatientReportController::class, 'downloadPdf']
    )->name('reports.patients.pdf.download');

    Route::get('medications/{medication}/adjust-stock',[MedicationController::class, 'adjustStock'])->name('medications.adjust-stock');
    Route::post('medications/{medication}/adjust-stock',[MedicationController::class, 'storeAdjustment'])->name('medications.store-adjustment');
    Route::get('medications/{medication}/stock-history',[MedicationController::class, 'stockHistory'])->name('medications.stock-history');

    Route::resource('medications', MedicationController::class)
        ->except(['show']);

    Route::get('cashier-shifts',[CashierShiftController::class, 'index'])->name('cashier-shifts.index');
    Route::patch('cashier-shifts/{cashierShift}/close',[CashierShiftController::class, 'close'])->name('cashier-shifts.close');
    Route::post('cashier-shifts/open',[CashierShiftController::class, 'open'])->name('cashier-shifts.open');
    Route::get('cashier-shifts/{cashierShift}',[CashierShiftController::class, 'show'])->name('cashier-shifts.show');

    Route::get(
        'reports/cashier-shifts',
        [CashierShiftReportController::class, 'index']
    )->name('reports.cashier-shifts');

    Route::get(
        'reports/cashier-shifts/pdf',
        [CashierShiftReportController::class, 'pdf']
    )->name('reports.cashier-shifts.pdf');

    Route::get(
        'reports/cashier-shifts/pdf/download',
        [CashierShiftReportController::class, 'downloadPdf']
    )->name('reports.cashier-shifts.pdf.download');

    Route::get(
        'reports/cashier-shifts/preview',
        [CashierShiftReportController::class, 'preview']
    )->name('reports.cashier-shifts.preview');

    Route::get(
        'reports/cashier-shifts/export',
        [CashierShiftReportController::class, 'export']
    )->name('reports.cashier-shifts.export');

    Route::post('patients/{patient}/sync-satusehat',[PatientController::class, 'sync'])->name('patients.sync-satusehat');
    Route::post('/doctors/{doctor}/sync-satusehat',[DoctorController::class, 'sync'])->name('doctors.sync-satusehat');

    Route::post('settings/validate-organization',[SettingController::class, 'validateOrganization'])->name('settings.validate-organization');

    Route::middleware('role:admin')->group(function () {
        Route::get(
            'reports/medical-records',
            [MedicalRecordReportController::class, 'index']
        )->name('reports.medical-records');

        Route::get(
            'reports/medical-records/pdf',
            [MedicalRecordReportController::class, 'pdf']
        )->name('reports.medical-records.pdf');

        Route::get(
            'reports/medical-records/pdf/download',
            [MedicalRecordReportController::class, 'downloadPdf']
        )->name('reports.medical-records.pdf.download');
    });
});

Route::prefix('doctor')->name('doctor.')->middleware(['auth', 'role:doctor'])->group(function () {
    Route::get('/dashboard', [DoctorDashboardController::class, 'index'])->name('dashboard');
    
    Route::get('examinations',[ExaminationController::class, 'index'])->name('examinations.index');
    Route::get('examinations/{queue}/create',[ExaminationController::class, 'create'])->name('examinations.create');
    Route::patch('examinations/{queue}/start',[ExaminationController::class, 'start'])->name('examinations.start');
    Route::post('examinations/{queue}',[ExaminationController::class, 'store'])->name('examinations.store');

    Route::get('medical-records',[MedicalRecordController::class, 'index'])->name('medical-records.index');
    Route::get('medical-records/{medicalRecord}',[MedicalRecordController::class, 'show'])->name('medical-records.show');

    Route::get('icd10/search',[Icd10Controller::class, 'search'])->name('icd10.search');


});

require __DIR__.'/auth.php';
