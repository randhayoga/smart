<?php

/**
 * Application Web Routes
 *
 * Registers all HTTP routes for the SMART application, including role-based dashboard redirection,
 * private media serving, real-time notification endpoints, inventory management CRUD, requisition/borrow carts,
 * manager approval workflows, barcode scanner routes, and local environment error page previews.
 */

use App\Http\Controllers\Smart\Admin\DashboardController;
use App\Http\Controllers\Smart\Admin\StockManagementController;
use App\Http\Controllers\Smart\Admin\MasterController;
use App\Http\Controllers\Smart\Admin\AdminApprovedRequestController;
use App\Http\Controllers\Smart\Admin\AdminRequestConfirmationController;
use App\Http\Controllers\Smart\Admin\AdminActiveRequestController;
use App\Http\Controllers\Smart\Admin\AdminConfirmedRequestController;
use App\Http\Controllers\Smart\Admin\AdminPartialRequestController;
use App\Http\Controllers\Smart\Admin\AdminRequestFulfillmentController;
use App\Http\Controllers\Smart\Admin\RequestItemAssetAssignmentController;
use App\Http\Controllers\Smart\Admin\RequestItemLotAssignmentController;
use App\Http\Controllers\Smart\Admin\RequestFulfillmentConfirmationController;
use App\Http\Controllers\Smart\Admin\HandoverController;
use App\Http\Controllers\Smart\Admin\BorrowedController;
use App\Http\Controllers\Smart\Admin\Requests\RequestDetailController;
use App\Http\Controllers\Smart\Admin\ReturnController;
use App\Http\Controllers\Smart\User\UserDashboardController;
use App\Http\Controllers\Smart\User\BrowseController;
use App\Http\Controllers\Smart\User\RequestCartController;
use App\Http\Controllers\Smart\User\BorrowCartController;
use App\Http\Controllers\Smart\User\RequestCartConfirmationController;
use App\Http\Controllers\Smart\User\BorrowCartConfirmationController;
use App\Http\Controllers\Smart\User\RequestHistoryController;
use App\Http\Controllers\Smart\User\RequestCancellationController;
use App\Http\Controllers\Smart\Manager\ManagerRequestController;
use App\Http\Controllers\Smart\Manager\ManagerApprovedRequestController;
use App\Http\Controllers\Smart\Manager\ManagerRequestApprovalController;
use App\Http\Controllers\Smart\Manager\ExternalApprovalController;
use App\Http\Controllers\Smart\Admin\AssetLifecycleController;
use App\Http\Controllers\Smart\Admin\ArchiveController;
use App\Http\Controllers\Smart\Admin\DataExport\DataExportController;
use App\Http\Controllers\Smart\Admin\DataExport\NonConsumableByLocationExportController;
use App\Http\Controllers\Smart\Admin\DataExport\PreventiveMaintenanceExportController;
use App\Http\Controllers\Smart\Admin\InventoryLogController;
use App\Http\Controllers\Smart\Admin\Master\CategoryController;
use App\Http\Controllers\Smart\Admin\Master\TypeController;
use App\Http\Controllers\Smart\Admin\Master\UomController;
use App\Http\Controllers\Smart\Admin\Master\BrandController;
use App\Http\Controllers\Smart\Admin\Master\OrganizerController;
use App\Http\Controllers\Smart\Admin\Master\VendorController;
use App\Http\Controllers\Smart\Admin\Master\LocationController;
use App\Http\Controllers\Smart\Admin\StockManagement\AssetController;
use App\Http\Controllers\Smart\Admin\StockManagement\AssetCorrectiveMaintenanceController;
use App\Http\Controllers\Smart\Admin\StockManagement\AssetOpnameController;
use App\Http\Controllers\Smart\Admin\StockManagement\BulkAssetController;
use App\Http\Controllers\Smart\Admin\StockManagement\AssetScanController;
use App\Http\Controllers\Smart\Admin\StockManagement\AssetQrCodeController;
use App\Http\Controllers\Smart\Admin\StockManagement\ModelController;
use App\Http\Controllers\Smart\Admin\StockManagement\BulkModelController;
use App\Http\Controllers\Smart\Admin\StockManagement\ConsumableController;
use App\Http\Controllers\Smart\Admin\StockManagement\NonConsumableController;
use App\Http\Controllers\Smart\Admin\StockManagement\LotController;
use App\Http\Controllers\Smart\Admin\StockManagement\BulkLotController;
use App\Http\Controllers\Smart\Admin\StockManagement\PendingDeletionController;
use App\Http\Controllers\Smart\Admin\StockManagement\PendingActivationController;
use App\Http\Controllers\Smart\Admin\StockManagement\NewStockController;
use App\Http\Controllers\Smart\Admin\ManualRequest\ManualRequestController;
use App\Http\Controllers\Smart\Admin\ManualRequest\ManualRequestCatalogController;
use App\Http\Controllers\Smart\Admin\ManualRequest\ManualRequestOptionController;
use App\Http\Controllers\Smart\Admin\Employees\EmployeeController;
use App\Http\Controllers\Smart\Admin\Employees\EmployeeFacilityController;
use App\Http\Controllers\Smart\Admin\Employees\EmployeeLoanController;
use App\Http\Controllers\Smart\MultiRoles\AssetDeletionApproval\AdminAssetDeletionApprovalController;
use App\Http\Controllers\Smart\MultiRoles\AssetDeletionApproval\ManagerAssetDeletionApprovalController;
use App\Http\Controllers\Smart\MultiRoles\AssetDeletionApproval\ManagerBulkAssetDeletionApprovalController;
use App\Http\Controllers\Smart\MultiRoles\AssetActivationApproval\ManagerAssetActivationApprovalController;
use App\Http\Controllers\Smart\MultiRoles\AssetActivationApproval\ManagerBulkAssetActivationApprovalController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

// Locale preference switching
Route::match(['put', 'post'], '/locale', [LocaleController::class, 'update'])->name('locale.update');

// Root redirect - go to dashboard based on role
Route::get('/', function (\Illuminate\Http\Request $request) {
    $user = $request->user();
    if (!$user) {
        return redirect()->route('login');
    }
    if ($user->is_admin) {
        return redirect()->route('smart.dashboard');
    }
    return redirect()->route('smart.user.dashboard');
});

// Secure media route for private storage
Route::middleware(['auth'])->group(function () {
    Route::get('/media/{path}', [\App\Http\Controllers\MediaController::class, 'show'])
        ->where('path', '.*')
        ->name('media.show');
});

// External Signed Manager Approval Routes (Zero-login, HMAC-protected)
Route::prefix('smart')->name('smart.external-approval.')->middleware(['signed'])->group(function () {
    Route::get('/external-approval/{request}', [ExternalApprovalController::class, 'show'])->name('show');
    Route::post('/external-approval/{request}', [ExternalApprovalController::class, 'store'])->name('action');
});

// Smart routes - protected
Route::middleware(['auth'])->prefix('smart')->name('smart.')->group(function () {
    // Notification routes (for all authenticated users with notifications.manage permission)
    Route::prefix('notifications')->name('notifications.')->middleware(['permission:notifications.manage'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Smart\NotificationController::class, 'index'])->name('index');
        Route::get('/mercure-token', [\App\Http\Controllers\Smart\NotificationController::class, 'token'])->name('mercure-token');
        Route::post('/{id}/read', [\App\Http\Controllers\Smart\NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/{id}/unread', [\App\Http\Controllers\Smart\NotificationController::class, 'markAsUnread'])->name('unread');
        Route::post('/read-all', [\App\Http\Controllers\Smart\NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::delete('/clear', [\App\Http\Controllers\Smart\NotificationController::class, 'clearRead'])->name('clear');
        Route::delete('/{id}', [\App\Http\Controllers\Smart\NotificationController::class, 'destroy'])->name('destroy');
    });

    // Superadmin only routes (Access Management)
    Route::middleware(['permission:access.manage'])->prefix('access')->name('access.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Smart\Admin\AccessManagement\AccessManagementController::class, 'index'])->name('index');
        Route::put('/users/{user}/role', [\App\Http\Controllers\Smart\Admin\AccessManagement\UserRoleController::class, 'update'])->name('users.role.update');
        Route::post('/sync-managers', [\App\Http\Controllers\Smart\Admin\AccessManagement\SyncUserHrisManagersController::class, 'store'])->name('sync-managers');
        Route::post('/roles', [\App\Http\Controllers\Smart\Admin\AccessManagement\RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [\App\Http\Controllers\Smart\Admin\AccessManagement\RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [\App\Http\Controllers\Smart\Admin\AccessManagement\RoleController::class, 'destroy'])->name('roles.destroy');
        Route::put('/roles/{role}/permissions', [\App\Http\Controllers\Smart\Admin\AccessManagement\RolePermissionController::class, 'update'])->name('roles.permissions.update');
    });

    // Admin and Management Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['permission:dashboard.admin.view'])
        ->name('dashboard');

    // Master Data Management
    Route::get('/master', [MasterController::class, 'index'])
        ->middleware(['permission:master.view'])
        ->name('master');

    Route::prefix('master')->name('master.')->middleware(['permission:master.manage'])->group(function () {
        Route::resource('categories',    CategoryController::class)->only(['store', 'update', 'destroy']);
        Route::resource('types',         TypeController::class)->only(['store', 'update', 'destroy']);
        Route::resource('uoms',          UomController::class)->only(['store', 'update', 'destroy']);
        Route::resource('brands',        BrandController::class)->only(['store', 'update', 'destroy']);
        Route::resource('organizers',    OrganizerController::class)->only(['store', 'update', 'destroy']);
        Route::resource('vendors',       VendorController::class)->only(['store', 'update', 'destroy']);
        Route::patch('locations/{location}/toggle-active', [LocationController::class, 'toggleActive'])->name('locations.toggle-active');
        Route::resource('locations',     LocationController::class)->only(['store', 'update', 'destroy']);
    });

    // Type-level Preventive Maintenance Schedules
    Route::prefix('master')->name('master.')->middleware(['permission:inventory.preventive_maintenance.manage'])->group(function () {
        Route::post('types/{type}/preventive-maintenance-schedules', [\App\Http\Controllers\Smart\Admin\Master\TypePreventiveMaintenanceScheduleController::class, 'store'])
            ->name('types.preventive-maintenance-schedules.store');
        Route::patch('preventive-maintenance-schedules/{schedule}', [\App\Http\Controllers\Smart\Admin\Master\TypePreventiveMaintenanceScheduleController::class, 'update'])
            ->name('preventive-maintenance-schedules.update');
        Route::delete('preventive-maintenance-schedules/{schedule}', [\App\Http\Controllers\Smart\Admin\Master\TypePreventiveMaintenanceScheduleController::class, 'destroy'])
            ->name('preventive-maintenance-schedules.destroy');
    });

    // Barcode Scanning
    Route::get('/scan', [\App\Http\Controllers\Smart\MultiRoles\ScanBarcodeController::class, 'show'])
        ->middleware(['permission:inventory.manage,inventory.borrow,inventory.preventive_maintenance.manage'])
        ->name('scan-barcode');
    Route::get('scan/lookup/{code}', [AssetScanController::class, 'lookup'])
        ->middleware(['permission:inventory.view,inventory.manage,inventory.borrow,inventory.preventive_maintenance.manage'])
        ->name('scan.lookup');
    Route::get('scan/{asset}', [AssetScanController::class, 'show'])
        ->middleware(['permission:inventory.view,inventory.preventive_maintenance.manage'])
        ->name('scan');

    // Inventory Catalogs and Management
    Route::get('/stock-management', [StockManagementController::class, 'index'])
        ->middleware(['permission:inventory.manage'])
        ->name('inventory');

    Route::prefix('stock-management')->name('inventory.')->group(function () {
        // Read-only Inventory Views (Assets, Consumable Lots, Asset QR)
        Route::middleware(['permission:inventory.view'])->group(function () {
            Route::get('non-consumables', [NonConsumableController::class, 'index'])->name('non-consumables');
            Route::get('consumables/{model?}', [ConsumableController::class, 'index'])->name('consumables');
            Route::get('lots/{lot}', [LotController::class, 'show'])->name('lots.show');
            Route::get('assets/{asset}/qr-code', [AssetQrCodeController::class, 'show'])->name('assets.qr-code');
        });

        // Models, Lots, Assets Management (CRUD & Bulk)
        Route::middleware(['permission:inventory.manage'])->group(function () {
            // Models
            Route::put('models/bulk', [BulkModelController::class, 'update'])->name('models.bulk-update');
            Route::delete('models/bulk', [BulkModelController::class, 'destroy'])->name('models.bulk-destroy');
            Route::resource('models', ModelController::class)->only(['store', 'update', 'destroy']);

            // Lots
            Route::put('lots/bulk', [BulkLotController::class, 'update'])->name('lots.bulk-update');
            Route::delete('lots/bulk', [BulkLotController::class, 'destroy'])->name('lots.bulk-destroy');
            Route::resource('lots', LotController::class)->only(['store', 'update', 'destroy']);

            // Assets
            Route::post('assets/bulk-update', [BulkAssetController::class, 'update'])->name('assets.bulk-update');
            Route::post('assets/bulk', [BulkAssetController::class, 'store'])->name('assets.bulk-store');
            Route::get('assets/edit-options', [AssetController::class, 'editOptions'])->name('assets.edit-options');
            Route::get('assets/by-code/{code}', [AssetController::class, 'showByCode'])->name('assets.by-code');
            Route::resource('assets', AssetController::class)->only(['store', 'update', 'show']);

            // New Stock Unified Input
            Route::post('new-stock', [NewStockController::class, 'store'])->name('new-stock.store');
        });

        // Asset Preventive Maintenance Schedules & Records
        Route::middleware(['permission:inventory.preventive_maintenance.manage'])->group(function () {
            Route::get('assets/{asset}/preventive-maintenance-schedules/suggestions', [\App\Http\Controllers\Smart\Admin\StockManagement\AssetPreventiveMaintenanceScheduleController::class, 'suggestions'])
                ->name('assets.preventive-maintenance-schedules.suggestions');
            Route::post('assets/{asset}/preventive-maintenance-schedules', [\App\Http\Controllers\Smart\Admin\StockManagement\AssetPreventiveMaintenanceScheduleController::class, 'store'])
                ->name('assets.preventive-maintenance-schedules.store');
            Route::patch('asset-preventive-maintenance-schedules/{schedule}', [\App\Http\Controllers\Smart\Admin\StockManagement\AssetPreventiveMaintenanceScheduleController::class, 'update'])
                ->name('asset-preventive-maintenance-schedules.update');
            Route::delete('asset-preventive-maintenance-schedules/{schedule}', [\App\Http\Controllers\Smart\Admin\StockManagement\AssetPreventiveMaintenanceScheduleController::class, 'destroy'])
                ->name('asset-preventive-maintenance-schedules.destroy');
            Route::get('assets/{asset}/preventive-maintenances', [\App\Http\Controllers\Smart\Admin\PreventiveMaintenanceController::class, 'history'])
                ->name('assets.preventive-maintenances.index');
            Route::post('assets/{asset}/preventive-maintenances', [\App\Http\Controllers\Smart\Admin\PreventiveMaintenanceController::class, 'store'])
                ->name('assets.preventive-maintenances.store');
        });

        // Asset Corrective Maintenance History & Form
        Route::middleware(['permission:inventory.view,inventory.maintenance'])->group(function () {
            Route::get('assets/{asset}/corrective-maintenances', [AssetCorrectiveMaintenanceController::class, 'index'])
                ->name('assets.corrective-maintenances.index');
        });
        Route::middleware(['permission:inventory.maintenance'])->group(function () {
            Route::post('assets/{asset}/corrective-maintenances', [AssetCorrectiveMaintenanceController::class, 'store'])
                ->name('assets.corrective-maintenances.store');
        });

        // Asset Deletion Submissions
        Route::middleware(['permission:inventory.status_approval.request'])->group(function () {
            Route::resource('asset-deletion-approvals', AdminAssetDeletionApprovalController::class)->only(['store']);
            Route::get('pending-deletion', [PendingDeletionController::class, 'index'])->name('pending-deletion');
            Route::get('pending-activation', [PendingActivationController::class, 'index'])->name('pending-activation');
        });

        Route::get('{model}', [StockManagementController::class, 'show'])
            ->middleware(['permission:inventory.view'])
            ->name('show');
    });

    // Exclusive Preventive Maintenance Workspace
    Route::get('/preventive-maintenance', [\App\Http\Controllers\Smart\Admin\PreventiveMaintenanceController::class, 'index'])
        ->middleware(['permission:inventory.preventive_maintenance.manage'])
        ->name('preventive-maintenance.index');

    // Standalone Data Export Hub (Superadmin & Admin only)
    Route::prefix('data-export')->name('data-export.')->middleware(['permission:inventory.export'])->group(function () {
        Route::get('/', [DataExportController::class, 'index'])->name('index');
        Route::get('/non-consumables-by-location/preview', [NonConsumableByLocationExportController::class, 'index'])
            ->name('non-consumables-by-location.preview');
        Route::get('/non-consumables-by-location/download', [NonConsumableByLocationExportController::class, 'show'])
            ->name('non-consumables-by-location.download');
        Route::get('/preventive-maintenance/download', [PreventiveMaintenanceExportController::class, 'show'])
            ->name('preventive-maintenance.download');
    });

    // Asset Deletion Decisions
    Route::middleware(['permission:inventory.status_approval.decide'])->group(function () {
        Route::get('/approve-deletion', [ManagerAssetDeletionApprovalController::class, 'index'])->name('approve-deletion');
        Route::post('/approve-deletion/bulk', [ManagerBulkAssetDeletionApprovalController::class, 'store'])->name('approve-deletion.bulk-store');
        Route::get('/approve-activation', [ManagerAssetActivationApprovalController::class, 'index'])->name('approve-activation');
        Route::post('/approve-activation/bulk', [ManagerBulkAssetActivationApprovalController::class, 'store'])->name('approve-activation.bulk-store');
    });

    // Asset Opname Verification & Follow-Up
    Route::middleware(['permission:inventory.opname.perform'])->group(function () {
        Route::post('/opname', [AssetOpnameController::class, 'store'])->name('opname.store');
        Route::patch('/opname/{opname}', [AssetOpnameController::class, 'update'])->name('opname.update');
    });

    // Employee Directory & Loan History
    Route::middleware(['permission:karyawan.view'])->group(function () {
        Route::get('/employee-list', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employee-list/{employee}/loans', [EmployeeLoanController::class, 'index'])->name('employees.loans');
        Route::get('/employee-list/{employee}/facilities', [EmployeeFacilityController::class, 'index'])->name('employees.facilities.index');
    });

    // Employee Facilities Management
    Route::middleware(['permission:inventory.manage'])->group(function () {
        Route::post('/employee-list/{employee}/facilities', [EmployeeFacilityController::class, 'store'])->name('employees.facilities.store');
        Route::delete('/employee-list/{employee}/facilities/{facility}', [EmployeeFacilityController::class, 'destroy'])->name('employees.facilities.destroy');
    });

    // Asset & Inventory Logs
    Route::middleware(['permission:log.view'])->group(function () {
        Route::get('/asset-lifecycle', [AssetLifecycleController::class, 'index'])->name('asset-lifecycle');
        Route::get('/inventory-log', [InventoryLogController::class, 'index'])->name('inventory-log');
    });

    // Requests List Management
    Route::middleware(['permission:requests.inbox.view,requests.archive.view,requests.returns'])->group(function () {
        Route::get('/requests', [AdminActiveRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/manual-options', [ManualRequestOptionController::class, 'index'])->name('requests.manual-options');
        Route::get('/requests/manual-catalog', [ManualRequestCatalogController::class, 'index'])->name('requests.manual-catalog');
        Route::post('/requests/manual', [ManualRequestController::class, 'store'])->name('requests.manual.store');
        Route::get('/requests/{requestNumber}', [RequestDetailController::class, 'show'])->name('requests.show');
        Route::post('/requests/{requestNumber}/finish-all', [RequestDetailController::class, 'finishAll'])->name('requests.finishAll');
        Route::post('/requests/{requestNumber}/finish-asset/{fulfillmentId}', [RequestDetailController::class, 'finishAsset'])->name('requests.finishAsset');
        Route::get('/inbox', function (\Illuminate\Http\Request $request, \App\Services\InventoryStockService $stockService) {
            if ($request->wantsJson()) {
                return app(AdminApprovedRequestController::class)->index($request, $stockService);
            }
            $request->merge(['tab' => 'Inbox']);
            return app(AdminActiveRequestController::class)->index($request, $stockService);
        })->name('inbox');
        Route::get('/inbox/{id}', [AdminApprovedRequestController::class, 'show'])->name('inbox.show');
    });

    Route::post('/inbox/confirmation', [AdminRequestConfirmationController::class, 'store'])
        ->middleware(['permission:requests.confirm'])
        ->name('inbox.confirmation');

    // Request Fulfillment (Asset Assignment & Lot Allocation)
    Route::prefix('fulfillment')->name('fulfillment.')->middleware(['permission:requests.confirm,requests.fulfill'])->group(function () {
        Route::get('/', function (\Illuminate\Http\Request $request, \App\Services\InventoryStockService $stockService) {
            if ($request->wantsJson()) {
                return app(AdminConfirmedRequestController::class)->index($request);
            }
            $request->merge(['tab' => 'Perlu Alokasi']);
            return app(AdminActiveRequestController::class)->index($request, $stockService);
        })->name('index');
        Route::get('/{id}', [AdminRequestFulfillmentController::class, 'show'])->name('show');
        Route::post('/items/{item}/assign', [RequestItemAssetAssignmentController::class, 'store'])->name('items.assign');
        Route::post('/items/{item}/assign-lots', [RequestItemLotAssignmentController::class, 'store'])->name('items.assign-lots');
        Route::post('/{id}/confirm', [RequestFulfillmentConfirmationController::class, 'store'])->name('confirm');
    });

    // Partially Fulfilled Requests Page
    Route::get('/partial', function (\Illuminate\Http\Request $request, \App\Services\InventoryStockService $stockService) {
        if ($request->wantsJson()) {
            return app(AdminPartialRequestController::class)->index($request);
        }
        $request->merge(['tab' => 'Parsial']);
        return app(AdminActiveRequestController::class)->index($request, $stockService);
    })->middleware(['permission:requests.confirm,requests.fulfill'])->name('partial.index');

    // Handover Management
    Route::middleware(['permission:requests.handover'])->group(function () {
        Route::get('/handover', function (\Illuminate\Http\Request $request, \App\Services\InventoryStockService $stockService) {
            if ($request->wantsJson()) {
                return app(HandoverController::class)->index();
            }
            $request->merge(['tab' => 'Serah Terima']);
            return app(AdminActiveRequestController::class)->index($request, $stockService);
        })->name('handover');
        Route::get('/handover/{id}', [HandoverController::class, 'show'])->name('handover.show');
        Route::post('/handover/{id}/allocate', [HandoverController::class, 'allocate'])->name('handover.allocate');
    });

    // Loan Tracking & Returns
    Route::middleware(['permission:requests.returns,requests.inbox.view'])->group(function () {
        Route::get('/borrowed', function (\Illuminate\Http\Request $request, \App\Services\InventoryStockService $stockService) {
            if ($request->wantsJson()) {
                return app(BorrowedController::class)->index();
            }
            $request->merge(['tab' => 'Lacak Peminjaman']);
            return app(AdminActiveRequestController::class)->index($request, $stockService);
        })->name('borrowed');
    });

    Route::middleware(['permission:requests.returns'])->group(function () {
        Route::get('/returns', function (\Illuminate\Http\Request $request, \App\Services\InventoryStockService $stockService) {
            if ($request->wantsJson()) {
                return app(ReturnController::class)->index();
            }
            $request->merge(['tab' => 'Pengembalian']);
            return app(AdminActiveRequestController::class)->index($request, $stockService);
        })->name('returns');
        Route::get('/returns/{id}', [ReturnController::class, 'show'])->name('returns.show');
        Route::post('/returns/{id}/confirm', [ReturnController::class, 'confirm'])->name('returns.confirm');
    });

    // Requisition Archive
    Route::middleware(['permission:requests.archive.view'])->group(function () {
        Route::get('/archive', [ArchiveController::class, 'index'])->name('archive');
    });

    // Manager Approvals
    Route::middleware(['permission:requests.approve'])->group(function () {
        Route::get('/request-approve', [ManagerRequestController::class, 'index'])->name('approve');
        Route::post('/request-approve/action', [ManagerRequestApprovalController::class, 'store'])->name('approve.bulk-action');
        Route::get('/request-approved', [ManagerApprovedRequestController::class, 'index'])->name('approved');
    });

    // User Requisition & History
    Route::get('/user/dashboard', [UserDashboardController::class, 'index'])
        ->middleware(['permission:dashboard.user.view'])
        ->name('user.dashboard');

    Route::middleware(['permission:requests.create'])->group(function () {
        Route::get('/browse', [BrowseController::class, 'index'])->name('browse');
        Route::get('/asset-cart', [RequestCartController::class, 'index'])->name('asset-cart');
        Route::post('/asset-cart', [RequestCartController::class, 'store'])->name('asset-cart.store');
        Route::put('/asset-cart/{id}', [RequestCartController::class, 'update'])->name('asset-cart.update');
        Route::delete('/asset-cart/{id}', [RequestCartController::class, 'destroy'])->name('asset-cart.destroy');
        Route::get('/asset-cart/confirmation', [RequestCartConfirmationController::class, 'create'])->name('asset-cart.confirmation');
        Route::post('/asset-cart/confirmation', [RequestCartConfirmationController::class, 'store'])->name('asset-cart.confirmation.store');

        Route::get('/borrow-cart', [BorrowCartController::class, 'index'])->name('borrow-cart');
        Route::post('/borrow-cart', [BorrowCartController::class, 'store'])->name('borrow-cart.store');
        Route::put('/borrow-cart/{id}', [BorrowCartController::class, 'update'])->name('borrow-cart.update');
        Route::delete('/borrow-cart/{id}', [BorrowCartController::class, 'destroy'])->name('borrow-cart.destroy');
        Route::get('/borrow-cart/confirmation', [BorrowCartConfirmationController::class, 'create'])->name('borrow-cart.confirmation');
        Route::post('/borrow-cart/confirmation', [BorrowCartConfirmationController::class, 'store'])->name('borrow-cart.confirmation.store');
    });

    Route::middleware(['permission:requests.view_own'])->group(function () {
        Route::get('/history', [RequestHistoryController::class, 'index'])->name('history');
        Route::get('/history/{request:uuid}', [RequestHistoryController::class, 'show'])->name('history.show');
        Route::post('/history/{request:uuid}/cancel', [RequestCancellationController::class, 'store'])->name('history.cancel');
    });
});

// Error Page Preview Routes (for testing and design inspection in local/debug environments)
if (app()->environment('local', 'testing') || config('app.debug', false)) {
    Route::get('/errors/{code}', function ($code) {
        $validCodes = ['401', '403', '404', '419', '429', '500', '503'];
        if (in_array((string) $code, $validCodes, true)) {
            return response()->view("errors.{$code}", ['exception' => null], (int) $code);
        }
        abort(404);
    })->name('errors.preview');
}

require __DIR__.'/auth.php';

// Fallback - redirect unknown routes to root (which handles role-based redirection)
Route::fallback(function () {
    return redirect('/');
});
