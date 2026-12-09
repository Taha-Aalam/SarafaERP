<?php

use App\Http\Controllers\AdminBranchController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerCrmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\GoldSchemeController;
use App\Http\Controllers\MetalRateController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\OldGoldController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductInventoryController;
use App\Http\Controllers\PurchaseSupplierController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WorkshopController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/demo-login/{user}', [AuthController::class, 'demoLogin'])->name('demo.login')->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Two-factor challenge (only reachable with a pending password-verified
// login in session) and password reset (Part E.3).
Route::get('/login/mfa', [MfaController::class, 'challenge'])->name('login.mfa');
Route::post('/login/mfa', [MfaController::class, 'verify'])->name('login.mfa.verify')->middleware('throttle:10,1');
Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email')->middleware('throttle:5,1');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'edit'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'update'])->name('password.update')->middleware('throttle:5,1');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    // Artisans are redirected to /workshop and roles without
    // dashboard.read are denied inside DashboardController.
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Module 4: Metal Rates (capabilities enforced via roleperm middleware)
    Route::middleware('roleperm:rates.read|rates.write|rates.approve')->group(function () {
        Route::get('/rates', [MetalRateController::class, 'index'])->name('rates.index');
    });
    Route::middleware('roleperm:rates.write|rates.request')->group(function () {
        Route::post('/rates', [MetalRateController::class, 'store'])->name('rates.store');
    });
    Route::middleware('roleperm:rates.approve')->group(function () {
        Route::post('/rates/sync', [MetalRateController::class, 'syncLiveRates'])->name('rates.sync');
        Route::post('/rates/{metalRate}/approve', [MetalRateController::class, 'approve'])->name('rates.approve');
    });
    Route::middleware('roleperm:rates.delete')->group(function () {
        Route::delete('/rates/{metalRate}', [MetalRateController::class, 'destroy'])->name('rates.destroy');
    });

    // Modules 2, 3, 13, 14, 15: Products, Inventory, Labels, Stones, Hallmarking
    Route::middleware('roleperm:products.read|products.write')->group(function () {
        Route::get('/products', [ProductInventoryController::class, 'products'])->name('products.index');
    });
    Route::middleware('roleperm:products.write')->group(function () {
        Route::post('/products', [ProductInventoryController::class, 'storeProduct'])->name('products.store');
    });
    Route::middleware('roleperm:products.delete')->group(function () {
        Route::delete('/products/{product}', [ProductInventoryController::class, 'destroyProduct'])->name('products.destroy');
    });
    Route::middleware('roleperm:inventory.read|inventory.write')->group(function () {
        Route::get('/inventory', [ProductInventoryController::class, 'inventory'])->name('inventory.index');
        Route::get('/inventory/labels', [ProductInventoryController::class, 'labels'])->name('inventory.labels');
    });
    Route::middleware('roleperm:inventory.write')->group(function () {
        Route::post('/inventory', [ProductInventoryController::class, 'storeItem'])->name('inventory.store');
        Route::post('/inventory/transfer', [ProductInventoryController::class, 'transferStock'])->name('inventory.transfer');
        Route::post('/inventory/adjust', [ProductInventoryController::class, 'adjustStock'])->name('inventory.adjust');
    });
    Route::middleware('roleperm:inventory.delete')->group(function () {
        Route::delete('/inventory/{inventoryItem}', [ProductInventoryController::class, 'destroyItem'])->name('inventory.destroy');
    });
    Route::middleware('roleperm:stones.read|stones.write')->group(function () {
        Route::get('/stones-hallmark', [ProductInventoryController::class, 'stonesAndHallmarking'])->name('stones.hallmark');
    });
    Route::middleware('roleperm:stones.write')->group(function () {
        Route::post('/stones', [ProductInventoryController::class, 'storeStone'])->name('stones.store');
        Route::post('/hallmark', [ProductInventoryController::class, 'storeHallmark'])->name('hallmark.store');
    });
    Route::middleware('roleperm:stones.delete')->group(function () {
        Route::delete('/stones/{stone}', [ProductInventoryController::class, 'destroyStone'])->name('stones.destroy');
        Route::delete('/hallmark/{hallmark}', [ProductInventoryController::class, 'destroyHallmark'])->name('hallmark.destroy');
    });

    // Modules 5, 6, 17: POS, Billing, Price Engine, Returns
    Route::middleware('roleperm:pos.read|pos.write')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/invoices', [PosController::class, 'invoices'])->name('pos.invoices');
        Route::get('/invoices/{invoice}', [PosController::class, 'showInvoice'])->name('pos.invoice');
    });
    Route::middleware('roleperm:pos.write')->group(function () {
        Route::post('/pos/calculate', [PosController::class, 'calculatePreview'])->name('pos.calculate');
        Route::post('/pos/checkout', [PosController::class, 'store'])->name('pos.store');
    });
    Route::middleware('roleperm:pos.approve')->group(function () {
        Route::post('/invoices/{invoice}/cancel', [PosController::class, 'cancelInvoice'])->name('pos.cancel');
    });
    Route::middleware('roleperm:pos.delete')->group(function () {
        Route::delete('/invoices/{invoice}', [PosController::class, 'destroyInvoice'])->name('pos.invoices.destroy');
    });
    Route::middleware('roleperm:returns.request|returns.approve')->group(function () {
        Route::post('/sales-returns', [PosController::class, 'storeReturn'])->name('pos.returns.store');
    });
    Route::middleware('roleperm:returns.delete')->group(function () {
        Route::delete('/sales-returns/{salesReturn}', [PosController::class, 'destroyReturn'])->name('pos.returns.destroy');
    });

    // Modules 7, 18, 24: CRM, Loyalty, Marketing
    Route::middleware('roleperm:crm.read|crm.write')->group(function () {
        Route::get('/customers', [CustomerCrmController::class, 'index'])->name('crm.index');
        Route::get('/customers/{customer}', [CustomerCrmController::class, 'show'])->name('crm.show');
    });
    Route::middleware('roleperm:crm.write|crm.create_customer')->group(function () {
        Route::post('/customers', [CustomerCrmController::class, 'store'])->name('crm.store');
    });
    Route::middleware('roleperm:crm.delete')->group(function () {
        Route::delete('/customers/{customer}', [CustomerCrmController::class, 'destroyCustomer'])->name('crm.customers.destroy');
    });
    Route::middleware('roleperm:crm.loyalty')->group(function () {
        Route::post('/customers/{customer}/loyalty', [CustomerCrmController::class, 'adjustLoyalty'])->name('crm.loyalty');
    });
    Route::middleware('roleperm:crm.write')->group(function () {
        Route::post('/campaigns', [CustomerCrmController::class, 'storeCampaign'])->name('crm.campaigns.store');
    });
    Route::middleware('roleperm:crm.campaign_send')->group(function () {
        Route::post('/campaigns/direct-greeting', [CustomerCrmController::class, 'sendDirectGreeting'])->name('crm.campaigns.direct');
    });
    Route::middleware('roleperm:crm.campaign_delete')->group(function () {
        Route::delete('/campaigns/{campaign}', [CustomerCrmController::class, 'destroyCampaign'])->name('crm.campaigns.destroy');
    });

    // Module 8: Old Gold Exchange & Purchase
    Route::middleware('roleperm:oldgold.read|oldgold.write|oldgold.approve')->group(function () {
        Route::get('/old-gold', [OldGoldController::class, 'index'])->name('old_gold.index');
    });
    Route::middleware('roleperm:oldgold.write|oldgold.approve')->group(function () {
        Route::post('/old-gold', [OldGoldController::class, 'store'])->name('old_gold.store');
        Route::post('/old-gold/{oldGoldPurchase}/refinery', [OldGoldController::class, 'transferRefinery'])->name('old_gold.refinery');
    });
    Route::middleware('roleperm:oldgold.delete')->group(function () {
        Route::delete('/old-gold/{oldGoldPurchase}', [OldGoldController::class, 'destroy'])->name('old_gold.destroy');
    });

    // Module 9: Purchases & Suppliers
    Route::middleware('roleperm:purchases.read|purchases.write')->group(function () {
        Route::get('/purchases', [PurchaseSupplierController::class, 'index'])->name('purchases.index');
    });
    Route::middleware('roleperm:purchases.write')->group(function () {
        Route::post('/suppliers', [PurchaseSupplierController::class, 'storeSupplier'])->name('suppliers.store');
        Route::post('/purchase-invoices', [PurchaseSupplierController::class, 'storePurchaseInvoice'])->name('purchases.store');
    });
    Route::middleware('roleperm:purchases.delete')->group(function () {
        Route::delete('/suppliers/{supplier}', [PurchaseSupplierController::class, 'destroySupplier'])->name('suppliers.destroy');
        Route::delete('/purchase-invoices/{purchaseInvoice}', [PurchaseSupplierController::class, 'destroyPurchaseInvoice'])->name('purchases.destroy');
    });
    Route::middleware('roleperm:purchases.pay')->group(function () {
        Route::post('/supplier-payments', [PurchaseSupplierController::class, 'paySupplier'])->name('suppliers.pay');
    });

    // Modules 10, 11, 16: Manufacturing, Custom Orders, Repairs
    Route::middleware('roleperm:workshop.read|workshop.write|workshop.intake|workshop.own')->group(function () {
        Route::get('/workshop', [WorkshopController::class, 'index'])->name('workshop.index');
    });
    Route::middleware('roleperm:workshop.write')->group(function () {
        Route::post('/manufacturing', [WorkshopController::class, 'storeManufacturing'])->name('workshop.mfg.store');
        Route::post('/repairs', [WorkshopController::class, 'storeRepair'])->name('workshop.repair.store');
    });
    Route::middleware('roleperm:workshop.write|workshop.intake')->group(function () {
        Route::post('/custom-orders', [WorkshopController::class, 'storeCustomOrder'])->name('workshop.custom.store');
    });
    Route::middleware('roleperm:workshop.write|workshop.own')->group(function () {
        Route::post('/manufacturing/{order}/stage', [WorkshopController::class, 'updateManufacturingStage'])->name('workshop.mfg.stage');
        Route::post('/repairs/{repairJob}/status', [WorkshopController::class, 'updateRepairStatus'])->name('workshop.repair.status');
    });
    Route::middleware('roleperm:workshop.write')->group(function () {
        Route::post('/custom-orders/{order}/status', [WorkshopController::class, 'updateCustomOrderStatus'])->name('workshop.custom.status');
    });
    Route::middleware('roleperm:workshop.delete')->group(function () {
        Route::delete('/manufacturing/{order}', [WorkshopController::class, 'destroyManufacturing'])->name('workshop.mfg.destroy');
        Route::delete('/custom-orders/{order}', [WorkshopController::class, 'destroyCustomOrder'])->name('workshop.custom.destroy');
        Route::delete('/repairs/{repairJob}', [WorkshopController::class, 'destroyRepair'])->name('workshop.repair.destroy');
    });

    // Module 12: Gold Savings Schemes
    Route::middleware('roleperm:schemes.read|schemes.write|schemes.collect')->group(function () {
        Route::get('/schemes', [GoldSchemeController::class, 'index'])->name('schemes.index');
    });
    Route::middleware('roleperm:schemes.write')->group(function () {
        Route::post('/schemes', [GoldSchemeController::class, 'store'])->name('schemes.store');
    });
    Route::middleware('roleperm:schemes.collect|schemes.write')->group(function () {
        Route::post('/schemes/installments/{installment}/pay', [GoldSchemeController::class, 'payInstallment'])->name('schemes.pay');
    });
    Route::middleware('roleperm:schemes.delete')->group(function () {
        Route::delete('/schemes/{scheme}', [GoldSchemeController::class, 'destroy'])->name('schemes.destroy');
    });

    // Module 19: Accounts & Finance
    Route::middleware('roleperm:finance.read')->group(function () {
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    });
    Route::middleware('roleperm:finance.approve')->group(function () {
        Route::post('/finance/vouchers', [FinanceController::class, 'storeVoucher'])->name('finance.vouchers.store');
    });
    Route::middleware('roleperm:finance.delete')->group(function () {
        Route::delete('/finance/vouchers/{voucher}', [FinanceController::class, 'destroyVoucher'])->name('finance.vouchers.destroy');
        Route::delete('/finance/expenses/{expense}', [FinanceController::class, 'destroyExpense'])->name('finance.expenses.destroy');
    });
    Route::middleware('roleperm:finance.expense|finance.approve')->group(function () {
        Route::post('/finance/expenses', [FinanceController::class, 'storeExpense'])->name('finance.expenses.store');
    });

    // Modules 20, 21, 22, 23: Staff, Branches, Security/Approvals, BI Reports
    Route::middleware('roleperm:staff.read|staff.write')->group(function () {
        Route::get('/staff', [AdminBranchController::class, 'staff'])->name('admin.staff');
    });
    Route::middleware('roleperm:staff.write')->group(function () {
        Route::post('/staff', [AdminBranchController::class, 'storeStaff'])->name('admin.staff.store');
    });
    Route::middleware('roleperm:staff.delete')->group(function () {
        Route::delete('/staff/{user}', [AdminBranchController::class, 'destroyStaff'])->name('admin.staff.destroy');
    });
    Route::middleware('roleperm:staff.attendance|staff.write')->group(function () {
        Route::post('/staff/attendance', [AdminBranchController::class, 'markAttendance'])->name('admin.attendance');
    });
    Route::middleware('roleperm:branches.read|branches.write')->group(function () {
        Route::get('/branches', [AdminBranchController::class, 'branches'])->name('admin.branches');
    });
    Route::middleware('roleperm:branches.write')->group(function () {
        Route::post('/branches', [AdminBranchController::class, 'storeBranch'])->name('admin.branches.store');
    });
    Route::middleware('roleperm:branches.delete')->group(function () {
        Route::delete('/branches/{branch}', [AdminBranchController::class, 'destroyBranch'])->name('admin.branches.destroy');
    });
    Route::middleware('roleperm:security.read')->group(function () {
        Route::get('/security', [AdminBranchController::class, 'securityAndApprovals'])->name('admin.security');
    });
    Route::middleware('roleperm:approvals.decide')->group(function () {
        Route::get('/approvals', [AdminBranchController::class, 'approvalsIndex'])->name('approvals.index');
        Route::post('/approvals/{approval}/decide', [AdminBranchController::class, 'decideApproval'])->name('admin.approvals.decide');
    });
    Route::middleware('roleperm:reports.read')->group(function () {
        Route::get('/reports', [AdminBranchController::class, 'reports'])->name('admin.reports');
    });

    // Own-account two-factor enrollment (any signed-in user, own record only)
    Route::get('/account/mfa', [MfaController::class, 'enroll'])->name('account.mfa');
    Route::post('/account/mfa/enable', [MfaController::class, 'enable'])->name('account.mfa.enable')->middleware('throttle:5,1');
    Route::post('/account/mfa/disable', [MfaController::class, 'disable'])->name('account.mfa.disable')->middleware('throttle:5,1');

    // Showroom & Business Settings (admin only)
    Route::middleware('roleperm:settings.write')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});
