<?php

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\CompanyController;
use App\Http\Controllers\Tenant\ContractorController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\ExpenseCategoryController;
use App\Http\Controllers\Tenant\ExpenseController;
use App\Http\Controllers\Tenant\FinanceDashboardController;
use App\Http\Controllers\Tenant\FinanceReportController;
use App\Http\Controllers\Tenant\FinancialYearController;
use App\Http\Controllers\Tenant\MedicalHistoryController;
use App\Http\Controllers\Tenant\MedicineController;
use App\Http\Controllers\Tenant\MedicineInventoryController;
use App\Http\Controllers\Tenant\MedicinePharmacyReportController;
use App\Http\Controllers\Tenant\MedicinePurchaseController;
use App\Http\Controllers\Tenant\MedicinePurchaseReturnController;
use App\Http\Controllers\Tenant\MedicineSupplierController;
use App\Http\Controllers\Tenant\PatientAccountController;
use App\Http\Controllers\Tenant\PatientController;
use App\Http\Controllers\Tenant\PaymentController;
use App\Http\Controllers\Tenant\PrescriptionController;
use App\Http\Controllers\Tenant\ProfileController;
use App\Http\Controllers\Tenant\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'tenant.prepare'])->prefix('clinic')->name('tenant.')->group(function () {
    Route::middleware('guest:tenant')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
        Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
        Route::post('forgot-password', [AuthController::class, 'sendOtp'])->name('password.email');
        Route::get('otp', [AuthController::class, 'showOtp'])->name('otp.show');
        Route::post('otp', [AuthController::class, 'verifyOtp'])->name('otp.verify');
        Route::post('otp/resend', [AuthController::class, 'resendOtp'])->name('otp.resend');
        Route::get('reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
    });

    Route::middleware(['tenant.identify', 'tenant.subscription', 'auth:tenant'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard', [DashboardController::class, 'index']);

        Route::resource('companies', CompanyController::class)->except(['show']);
        Route::resource('contractors', ContractorController::class)->except(['show']);

        Route::get('patients/contractors-by-company', [PatientController::class, 'contractorsByCompany'])
            ->name('patients.contractors-by-company');
        Route::get('patients/search-parents', [PatientController::class, 'searchParents'])
            ->name('patients.search-parents');
        Route::get('patients/search', [PatientController::class, 'searchPatients'])
            ->name('patients.search');
        Route::post('patients/{patient}/visits', [PatientController::class, 'storeVisit'])
            ->name('patients.visits.store');
        Route::resource('patients', PatientController::class);

        Route::resource('medicines', MedicineController::class)->except(['show']);

        Route::get('medicine-inventory', [MedicineInventoryController::class, 'dashboard'])->name('medicine-inventory.dashboard');
        Route::get('medicine-inventory/batches', [MedicineInventoryController::class, 'batches'])->name('medicine-inventory.batches');
        Route::get('medicine-inventory/stock-ledger', [MedicineInventoryController::class, 'stockLedger'])->name('medicine-inventory.stock-ledger');

        Route::get('medicine-purchases/check-duplicate', [MedicinePurchaseController::class, 'checkDuplicate'])
            ->name('medicine-purchases.check-duplicate');
        Route::get('medicine-purchases/upload', [MedicinePurchaseController::class, 'create'])->name('medicine-purchases.create');
        Route::post('medicine-purchases/upload', [MedicinePurchaseController::class, 'upload'])->name('medicine-purchases.upload');
        Route::get('medicine-purchases/{purchase}/review', [MedicinePurchaseController::class, 'review'])->name('medicine-purchases.review');
        Route::put('medicine-purchases/{purchase}/draft', [MedicinePurchaseController::class, 'updateDraft'])->name('medicine-purchases.update-draft');
        Route::post('medicine-purchases/{purchase}/confirm', [MedicinePurchaseController::class, 'confirm'])->name('medicine-purchases.confirm');
        Route::get('medicine-purchases', [MedicinePurchaseController::class, 'index'])->name('medicine-purchases.index');
        Route::get('medicine-purchases/{purchase}', [MedicinePurchaseController::class, 'show'])->name('medicine-purchases.show');
        Route::delete('medicine-purchases/{purchase}', [MedicinePurchaseController::class, 'destroy'])->name('medicine-purchases.destroy');

        Route::post('medicine-suppliers/{supplier}/payments', [MedicineSupplierController::class, 'storePayment'])
            ->name('medicine-suppliers.payments.store');
        Route::get('medicine-suppliers/{supplier}/statement', [MedicineSupplierController::class, 'statement'])
            ->name('medicine-suppliers.statement');
        Route::resource('medicine-suppliers', MedicineSupplierController::class)
            ->parameters(['medicine-suppliers' => 'supplier']);

        Route::resource('medicine-purchase-returns', MedicinePurchaseReturnController::class)
            ->only(['index', 'create', 'store']);

        Route::get('pharmacy-reports', [MedicinePharmacyReportController::class, 'index'])->name('pharmacy-reports.index');
        Route::get('pharmacy-reports/purchases', [MedicinePharmacyReportController::class, 'purchases'])->name('pharmacy-reports.purchases');
        Route::get('pharmacy-reports/stock', [MedicinePharmacyReportController::class, 'stock'])->name('pharmacy-reports.stock');
        Route::get('pharmacy-reports/batches', [MedicinePharmacyReportController::class, 'batches'])->name('pharmacy-reports.batches');
        Route::get('pharmacy-reports/expiry', [MedicinePharmacyReportController::class, 'expiry'])->name('pharmacy-reports.expiry');
        Route::get('pharmacy-reports/low-stock', [MedicinePharmacyReportController::class, 'lowStock'])->name('pharmacy-reports.low-stock');
        Route::get('pharmacy-reports/supplier-purchases', [MedicinePharmacyReportController::class, 'supplierPurchases'])->name('pharmacy-reports.supplier-purchases');
        Route::get('pharmacy-reports/supplier-outstanding', [MedicinePharmacyReportController::class, 'supplierOutstanding'])->name('pharmacy-reports.supplier-outstanding');
        Route::get('pharmacy-reports/supplier-payments', [MedicinePharmacyReportController::class, 'supplierPayments'])->name('pharmacy-reports.supplier-payments');
        Route::get('pharmacy-reports/supplier-ledger', [MedicinePharmacyReportController::class, 'supplierLedger'])->name('pharmacy-reports.supplier-ledger');
        Route::get('pharmacy-reports/purchase-returns', [MedicinePharmacyReportController::class, 'purchaseReturns'])->name('pharmacy-reports.purchase-returns');
        Route::get('pharmacy-reports/stock-movement', [MedicinePharmacyReportController::class, 'stockMovement'])->name('pharmacy-reports.stock-movement');

        Route::resource('prescriptions', PrescriptionController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('prescriptions/{prescription}/pdf', [PrescriptionController::class, 'pdf'])->name('prescriptions.pdf');
        Route::resource('medical-histories', MedicalHistoryController::class)->except(['show']);
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        // Finance module
        Route::get('finance', [FinanceDashboardController::class, 'index'])->name('finance.dashboard');

        Route::get('payments/outstanding-patients', [PaymentController::class, 'outstandingPatients'])
            ->name('payments.outstanding-patients');
        Route::get('payments/month-options', [PaymentController::class, 'monthOptions'])
            ->name('payments.month-options');
        Route::get('payments/month-clearance', [PaymentController::class, 'monthClearance'])
            ->name('payments.month-clearance');
        Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('patient-accounts', [PatientAccountController::class, 'index'])->name('patient-accounts.index');
        Route::get('patient-accounts/{patient}', [PatientAccountController::class, 'show'])->name('patient-accounts.show');
        Route::post('patient-accounts/{patient}/adjustments', [PatientAccountController::class, 'storeAdjustment'])
            ->name('patient-accounts.adjustments.store');
        Route::post('patient-accounts/{patient}/payments', [PatientAccountController::class, 'storePayment'])
            ->name('patient-accounts.payments.store');

        Route::resource('expenses', ExpenseController::class)->except(['show']);
        Route::resource('expense-categories', ExpenseCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('finance-reports', [FinanceReportController::class, 'index'])->name('finance-reports.index');
        Route::get('finance-reports/payments', [FinanceReportController::class, 'payments'])->name('finance-reports.payments');
        Route::get('finance-reports/expenses', [FinanceReportController::class, 'expenses'])->name('finance-reports.expenses');
        Route::get('finance-reports/patient-outstanding', [FinanceReportController::class, 'patientOutstanding'])->name('finance-reports.patient-outstanding');
        Route::get('finance-reports/company-outstanding', [FinanceReportController::class, 'companyOutstanding'])->name('finance-reports.company-outstanding');
        Route::get('finance-reports/contractor-outstanding', [FinanceReportController::class, 'contractorOutstanding'])->name('finance-reports.contractor-outstanding');
        Route::get('finance-reports/patient-ledger', [FinanceReportController::class, 'patientLedger'])->name('finance-reports.patient-ledger');
        Route::get('finance-reports/income-expense', [FinanceReportController::class, 'incomeExpense'])->name('finance-reports.income-expense');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('financial-year', [FinancialYearController::class, 'edit'])->name('financial-year.edit');
        Route::put('financial-year', [FinancialYearController::class, 'update'])->name('financial-year.update');
        Route::get('change-password', [ProfileController::class, 'editPassword'])->name('password.change');
        Route::put('change-password', [ProfileController::class, 'updatePassword'])->name('password.change.update');
    });
});
