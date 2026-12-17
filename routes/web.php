<?php

use App\Http\Controllers\AcademicDetailsController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\BankStatementController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\CheckInOutController;
use App\Http\Controllers\CheckoutGateController;
use App\Http\Controllers\CheckoutRequestController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DisciplinaryActionController;
use App\Http\Controllers\EmergencyAlertController;
use App\Http\Controllers\FloorController;
use App\Http\Controllers\GatePassController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\KycController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\MessMenuController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentLeaveApprovalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentAmenityOverrideController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\RoomChangeRequestController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SecurityDepositRefundController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WardenCheckoutRequestController;
use App\Http\Controllers\WhatsappController;
use App\Http\Controllers\MetaWhatsAppWebhookController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'user.active'])->group(function () {
    // Dashboard has no module gate — every logged-in user can see the overview.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index')->middleware('permission:analytics,view');
    Route::get('/analytics/occupancy/heatmap', [AnalyticsController::class, 'occupancyHeatmap'])->name('analytics.occupancy.heatmap')->middleware('permission:analytics,view');
    Route::get('/analytics/occupancy-forecast', [AnalyticsController::class, 'occupancyForecast'])->name('analytics.occupancy-forecast')->middleware('permission:analytics,view');

    // Infrastructure
    Route::get('/infrastructure/buildings', [BuildingController::class, 'index'])->name('buildings.index')->middleware('permission:buildings,view');
    Route::post('/infrastructure/buildings', [BuildingController::class, 'store'])->name('buildings.store')->middleware('permission:buildings,create');
    Route::put('/infrastructure/buildings/{building}', [BuildingController::class, 'update'])->name('buildings.update')->middleware('permission:buildings,edit');
    Route::delete('/infrastructure/buildings/{building}', [BuildingController::class, 'destroy'])->name('buildings.destroy')->middleware('permission:buildings,delete');

    Route::get('/infrastructure/floors', [FloorController::class, 'index'])->name('floors.index')->middleware('permission:floors,view');
    Route::post('/infrastructure/floors', [FloorController::class, 'store'])->name('floors.store')->middleware('permission:floors,create');
    Route::put('/infrastructure/floors/{floor}', [FloorController::class, 'update'])->name('floors.update')->middleware('permission:floors,edit');
    Route::delete('/infrastructure/floors/{floor}', [FloorController::class, 'destroy'])->name('floors.destroy')->middleware('permission:floors,delete');

    Route::get('/infrastructure/rooms', [RoomController::class, 'index'])->name('rooms.index')->middleware('permission:rooms,view');
    Route::post('/infrastructure/rooms', [RoomController::class, 'store'])->name('rooms.store')->middleware('permission:rooms,create');
    Route::put('/infrastructure/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update')->middleware('permission:rooms,edit');
    Route::delete('/infrastructure/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy')->middleware('permission:rooms,delete');

    Route::get('/infrastructure/inventory', [InventoryController::class, 'index'])->name('inventory.index')->middleware('permission:inventory,view');
    Route::post('/infrastructure/inventory', [InventoryController::class, 'store'])->name('inventory.store')->middleware('permission:inventory,create');
    Route::put('/infrastructure/inventory/{inventory}', [InventoryController::class, 'update'])->name('inventory.update')->middleware('permission:inventory,edit');
    Route::delete('/infrastructure/inventory/{inventory}', [InventoryController::class, 'destroy'])->name('inventory.destroy')->middleware('permission:inventory,delete');

    // Residents
    Route::get('/residents', [ResidentController::class, 'index'])->name('residents.index')->middleware('permission:residents,view');
    Route::get('/residents/past', [ResidentController::class, 'past'])->name('residents.past')->middleware('permission:residents,view');
    Route::post('/residents/bulk-upload', [ResidentController::class, 'bulkUpload'])->name('residents.bulk-upload')->middleware('permission:residents,create');
    Route::post('/residents', [ResidentController::class, 'store'])->name('residents.store')->middleware('permission:residents,create');
    Route::get('/residents/export', [ResidentController::class, 'export'])->name('residents.export')->middleware('permission:residents,view');

    Route::put('/residents/{resident}', [ResidentController::class, 'update'])->name('residents.update')->middleware('permission:residents,edit');
    Route::delete('/residents/{resident}', [ResidentController::class, 'destroy'])->name('residents.destroy')->middleware('permission:residents,delete');
    Route::post('/residents/{resident}/rejoin', [ResidentController::class, 'rejoin'])->name('residents.rejoin')->middleware('permission:residents,edit');

    Route::get('/residents/birthdays', [ResidentController::class, 'birthdays'])->name('residents.birthdays')->middleware('permission:residents,view');
    
    // Residents > KYC
    Route::get('/residents/kyc', [KycController::class, 'index'])->name('kyc.index')->middleware('permission:kyc,view');
    Route::get('/residents/kyc/settings', [KycController::class, 'settings'])->name('kyc.settings')->middleware('permission:kyc_settings,view');
    Route::put('/residents/kyc/settings', [KycController::class, 'updateSettings'])->name('kyc.settings.update')->middleware('permission:kyc_settings,edit');
    Route::post('/requirements', [KycController::class, 'storeRequirement'])->name('residents.kyc.requirements.store')->middleware('permission:kyc,create');;
    Route::delete('/requirements/{requirement}', [KycController::class, 'destroyRequirement'])->name('residents.kyc.requirements.destroy')->middleware('permission:kyc,edit');;

    Route::post('/residents/{resident}/documents', [DocumentController::class, 'store'])->name('documents.store')->middleware('permission:kyc,create');
    Route::put('/documents/{document}', [DocumentController::class, 'updateStatus'])->name('documents.update')->middleware('permission:kyc,edit');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy')->middleware('permission:kyc,edit');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download')->middleware('permission:kyc,view');

    Route::get('/residents/{resident}/profile-print', [ResidentController::class, 'profilePrint'])->name('residents.profile.print')->middleware('permission:residents,view');

    // Residents > Academic Details
    Route::get('/residents/academic-details', [AcademicDetailsController::class, 'index'])->name('academics.index')->middleware('permission:academics,view');
    Route::put('/residents/academic-details/{resident}', [AcademicDetailsController::class, 'update'])->name('academics.update')->middleware('permission:academics,edit');

    // Residents > Student Vehicles
    Route::get('/residents/vehicles', [VehicleController::class, 'index'])->name('vehicles.index')->middleware('permission:student_vehicles,view');
    Route::post('/residents/vehicles', [VehicleController::class, 'store'])->name('vehicles.store')->middleware('permission:student_vehicles,create');
    Route::put('/residents/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update')->middleware('permission:student_vehicles,edit');
    Route::delete('/residents/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy')->middleware('permission:student_vehicles,delete');

    // Residents > Room Change Requests
    Route::get('/residents/room-change-requests', [RoomChangeRequestController::class, 'index'])->name('room-change-requests.index')->middleware('permission:room_change_requests,view');
    Route::post('/residents/room-change-requests', [RoomChangeRequestController::class, 'store'])->name('room-change-requests.store')->middleware('permission:room_change_requests,create');
    Route::put('/residents/room-change-requests/{roomChangeRequest}/approve', [RoomChangeRequestController::class, 'approve'])->name('room-change-requests.approve')->middleware('permission:room_change_requests,edit');
    Route::put('/residents/room-change-requests/{roomChangeRequest}/reject', [RoomChangeRequestController::class, 'reject'])->name('room-change-requests.reject')->middleware('permission:room_change_requests,edit');

    // Check-In / Check-Out (room allotment)
    Route::get('/checkinout', [CheckInOutController::class, 'index'])->name('checkinout.index')->middleware('permission:checkinout,view');
    Route::post('/checkinout/allot-room', [CheckInOutController::class, 'allotRoom'])->name('checkinout.allot')->middleware('permission:checkinout,allot_room');
    Route::post('/checkinout/{stay}/confirm-checkin', [CheckInOutController::class, 'confirmCheckin'])->name('checkinout.confirm-checkin')->middleware('permission:checkinout,confirm_checkin');

    Route::prefix('checkout-requests')
        ->name('checkout-requests.')
        ->group(function () {
            Route::get('/', [CheckoutRequestController::class, 'index'])->name('index')->middleware('permission:checkout_requests,view');;
            Route::post('/', [CheckoutRequestController::class, 'store'])->name('store')->middleware('permission:checkout_requests,create');
            Route::get('/{checkoutRequest}', [CheckoutRequestController::class, 'show'])->name('show')->middleware('permission:checkout_requests,view');
            Route::put('/{checkoutRequest}/start-review', [CheckoutRequestController::class, 'startReview'])->name('start-review')->middleware('permission:checkout_requests,start_review');
            Route::put('/{checkoutRequest}/assign-warden', [CheckoutRequestController::class, 'assignWarden'])->name('assign-warden')->middleware('permission:checkout_requests,assign_inspector');
            Route::put('/{checkoutRequest}/hold', [CheckoutRequestController::class, 'hold'])->name('hold')->middleware('permission:checkout_requests,hold');
            Route::put('/{checkoutRequest}/reject', [CheckoutRequestController::class, 'reject'])->name('reject')->middleware('permission:checkout_requests,reject');
            Route::put('/{checkoutRequest}/final-approve', [CheckoutRequestController::class, 'finalApprove'])->name('final-approve')->middleware('permission:checkout_requests,final_approve');
            Route::put('/{checkoutRequest}/final-hold', [CheckoutRequestController::class, 'finalHold'])->name('final-hold')->middleware('permission:checkout_requests,hold');
            Route::put('/{checkoutRequest}/final-reject', [CheckoutRequestController::class, 'finalReject'])->name('final-reject')->middleware('permission:checkout_requests,reject');
            Route::put('/{checkoutRequest}/regenerate-exit-token', [CheckoutRequestController::class, 'regenerateExitToken'])->name('regenerate-exit-token')->middleware('permission:checkout_requests,regenerate_exit_token');
            Route::put('/{checkoutRequest}/direct-checkout', [CheckoutRequestController::class, 'directCheckout'])->name('direct-checkout')->middleware('permission:checkout_requests,edit');

            Route::get('/{checkoutRequest}/security-deposit/refund-details', [SecurityDepositRefundController::class, 'show'])->name('security-deposit.refund-details')->middleware('permission:billing,refund_security_deposit');
            Route::post('/{checkoutRequest}/security-deposit/refund', [SecurityDepositRefundController::class, 'store'])->name('security-deposit.refund')->middleware('permission:billing,refund_security_deposit');
        });

    Route::prefix('warden-checkout-inspections')
        ->name('warden-checkout-inspections.')
        ->group(function () {
            Route::get('/', [WardenCheckoutRequestController::class, 'index'])->name('index')->middleware('permission:checkout_inspections,view');
            Route::get('/{checkoutRequest}', [WardenCheckoutRequestController::class, 'show'])->name('show')->middleware('permission:checkout_inspections,view');
            Route::put('/{checkoutRequest}/start', [WardenCheckoutRequestController::class, 'start'])->name('start')->middleware('permission:checkout_inspections,start');
            Route::put('/{checkoutRequest}/save', [WardenCheckoutRequestController::class, 'save'])->name('save')->middleware('permission:checkout_inspections,save');
            Route::put('/{checkoutRequest}/approve', [WardenCheckoutRequestController::class, 'approve'])->name('approve')->middleware('permission:checkout_inspections,approve');
            Route::put('/{checkoutRequest}/hold', [WardenCheckoutRequestController::class, 'hold'])->name('hold')->middleware('permission:checkout_inspections,hold');
            Route::put('/{checkoutRequest}/reject', [WardenCheckoutRequestController::class, 'reject'])->name('reject')->middleware('permission:checkout_inspections,reject');
        });

    Route::prefix('checkout-gate')
        ->name('checkout-gate.')
        ->group(function () {
            Route::get('/', [CheckoutGateController::class, 'index'])->name('index')->middleware('permission:checkout_gate,view');
            Route::post('/verify', [CheckoutGateController::class, 'verify'])->name('verify')->middleware('permission:checkout_gate,verify_exit');
            Route::post('/{checkoutRequest}/complete', [CheckoutGateController::class, 'complete'])->name('complete')->middleware('permission:checkout_gate,complete_checkout');
        });
        
    Route::put('/residents/{resident}/stay-dates', [ResidentController::class, 'updateStayDates'])->name('residents.stay-dates.update')->middleware('permission:residents,edit');
    Route::get('/residents/bulk-upload/template/csv', [ResidentController::class, 'downloadBulkCsvTemplate'])->name('residents.bulk.template.csv')->middleware('permission:residents,edit');
    Route::get('/residents/bulk-upload/template/excel', [ResidentController::class, 'downloadBulkExcelTemplate'])->name('residents.bulk.template.xlsx')->middleware('permission:residents,edit');

    Route::prefix('notices')
        ->name('notices.')
        ->group(function () {
            Route::get(
                '/',
                [NoticeController::class, 'index']
            )->name('index')->middleware('permission:notices,view');

            Route::post(
                '/',
                [NoticeController::class, 'store']
            )->name('store')->middleware('permission:notices,create');

            Route::post(
                '/{notice}',
                [NoticeController::class, 'update']
            )->name('update')->middleware('permission:notices,edit');

            Route::delete(
                '/{notice}',
                [NoticeController::class, 'destroy']
            )->name('destroy')->middleware('permission:notices,delete');

            Route::delete(
                '/{notice}/attachments/{attachment}',
                [
                    NoticeController::class,
                    'deleteAttachment',
                ]
            )->name('attachments.destroy')->middleware('permission:notices,edit');
        });
        
    // Billing
    Route::prefix('billing')->group(function () {
        // Main billing
        Route::get('/', [BillingController::class, 'index'])->name('billing.index')->middleware('permission:billing,view');
        Route::post('/', [BillingController::class, 'store'])->name('billing.store')->middleware('permission:billing,create');
        Route::get('/{invoice}/edit', [BillingController::class, 'edit'])->name('billing.edit')->middleware('permission:billing,edit');
        Route::put('/{invoice}', [BillingController::class, 'update'])->name('billing.update')->middleware('permission:billing,edit');
        Route::post('/check-transaction-id', [BillingController::class, 'checkTransactionId'])->name('billing.check-transaction')->middleware('permission:billing,view');
        Route::post('/{invoice}/payments', [BillingController::class, 'recordPayment'])->name('billing.payments.store')->middleware('permission:billing,edit');
        Route::post('/{invoice}/waive-late-fee', [BillingController::class, 'waiveLateFee'])->name('billing.waive-late-fee')->middleware('permission:billing,edit');
        Route::delete('/{invoice}', [BillingController::class, 'destroy'])->name('billing.destroy')->middleware('permission:billing,delete');
        Route::patch('/{invoice}/restore', [BillingController::class, 'restore'])->name('billing.restore')->middleware('permission:billing,delete');
        Route::get('/{invoice}/pdf/en', [BillingController::class, 'exportPdfEnglish'])->name('billing.pdf.en')->middleware('permission:billing,view');
        Route::get('/{invoice}/print/en', [BillingController::class, 'previewEnglish'])->name('billing.print.en')->middleware('permission:billing,view');
        Route::get('/{invoice}/pdf/hi', [BillingController::class, 'exportPdfHindi'])->name('billing.pdf.hi')->middleware('permission:billing,view');
        Route::get('/{invoice}/print/hi', [BillingController::class, 'previewHindi'])->name('billing.print.hi')->middleware('permission:billing,view');
        Route::get('/{invoice}/donation-print/hi', [BillingController::class, 'previewDonationHindi'])->name('billing.donation-print.hi')->middleware('permission:billing,view');
        Route::get('/payments/{payment}/receipt', [BillingController::class, 'paymentReceipt'])->name('billing.payments.receipt')->middleware('permission:billing,view');
        Route::put('/payments/{payment}/mode', [BillingController::class, 'updatePaymentMode'])->name('billing.payments.update-mode')->middleware('permission:billing,edit');

        // Resident payment history
        Route::get('/resident/{resident}/history', [BillingController::class, 'residentHistory'])->name('billing.resident.history')->middleware('permission:billing,view');

        // Monthly config
        Route::get('/config', [BillingController::class, 'configIndex'])->name('billing.config.index')->middleware('permission:billing,view');
        Route::get('/config/create', [BillingController::class, 'configCreate'])->name('billing.config.create')->middleware('permission:billing,create');
        Route::post('/config', [BillingController::class, 'configStore'])->name('billing.config.store')->middleware('permission:billing,create');
        Route::delete('/config/{config}', [BillingController::class, 'destroyConfig'])->name('billing.config.destroy')->middleware('permission:billing,delete');

        // Auto generate
        Route::get('/config/{config}/preview', [BillingController::class, 'autoGenerate'])->name('billing.config.preview')->middleware('permission:billing,create');
        Route::post('/config/{config}/generate', [BillingController::class, 'confirmGenerate'])->name('billing.config.confirm-generate')->middleware('permission:billing,create');
    });

    // Bank Statements & Vouchers
    Route::prefix('bank-statements')->name('bank-statements.')->group(function () {
        Route::get('/', [BankStatementController::class, 'index'])->name('index')->middleware('permission:bank_statements,view');
        Route::post('/', [BankStatementController::class, 'store'])->name('store')->middleware('permission:bank_statements,create');
        Route::get('/{bankStatement}', [BankStatementController::class, 'show'])->name('show')->middleware('permission:bank_statements,view');
        Route::delete('/{bankStatement}', [BankStatementController::class, 'destroy'])->name('destroy')->middleware('permission:bank_statements,delete');
    });

    Route::prefix('vouchers')->name('vouchers.')->group(function () {
        Route::get('/', [VoucherController::class, 'index'])->name('index')->middleware('permission:vouchers,view');
        Route::get('/create', [VoucherController::class, 'index'])->name('create')->middleware('permission:vouchers,create');
        Route::get('/{voucher}/edit', [VoucherController::class, 'edit'])->name('edit')->middleware('permission:vouchers,edit');
        Route::get('/{voucher}/slip', [VoucherController::class, 'slip'])->name('slip')->middleware('permission:vouchers,view');
        Route::post('/', [VoucherController::class, 'store'])->name('store')->middleware('permission:vouchers,create');
        Route::post('/from-withdrawal/{withdrawalEntry}', [VoucherController::class, 'createFromWithdrawal'])->name('from-withdrawal')->middleware('permission:vouchers,create');
        Route::put('/{voucher}', [VoucherController::class, 'update'])->name('update')->middleware('permission:vouchers,edit');
        Route::delete('/{voucher}', [VoucherController::class, 'destroy'])->name('destroy')->middleware('permission:vouchers,delete');
    });

    Route::prefix('residents')->group(function () {
        Route::get('/{resident}/amenities', [ResidentAmenityOverrideController::class, 'edit'])->name('residents.amenity-override.edit')->middleware('permission:residents,edit');
        Route::put('/{resident}/amenities', [ResidentAmenityOverrideController::class, 'update'])->name('residents.amenity-override.update')->middleware('permission:residents,edit');
    });

    // Hostel Mess
    Route::get('/mess', [MessMenuController::class, 'index'])->name('mess.index')->middleware('permission:mess,view');
    Route::post('/mess', [MessMenuController::class, 'store'])->name('mess.store')->middleware('permission:mess,create');
    Route::delete('/mess/{messMenu}', [MessMenuController::class, 'destroy'])->name('mess.destroy')->middleware('permission:mess,delete');

    // WhatsApp
    Route::get('/whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index')->middleware('permission:whatsapp,view');
    Route::post('/whatsapp', [WhatsappController::class, 'store'])->name('whatsapp.store')->middleware('permission:whatsapp,create');

    // Student Support
    Route::get('/support/complaints', [ComplaintController::class, 'index'])->name('complaints.index')->middleware('permission:complaints,view');
    Route::post('/support/complaints', [ComplaintController::class, 'store'])->name('complaints.store')->middleware('permission:complaints,create');
    Route::put('/support/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update')->middleware('permission:complaints,edit');
    Route::delete('/support/complaints/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy')->middleware('permission:complaints,delete');

    Route::get('/support/leaves', [LeaveRequestController::class, 'index'])->name('leaves.index')->middleware('permission:leaves,view');
    Route::post('/support/leaves', [LeaveRequestController::class, 'store'])->name('leaves.store')->middleware('permission:leaves,create');
    Route::put('/support/leaves/{leave}', [LeaveRequestController::class, 'update'])->name('leaves.update')->middleware('permission:leaves,edit');
    Route::delete('/support/leaves/{leave}', [LeaveRequestController::class, 'destroy'])->name('leaves.destroy')->middleware('permission:leaves,delete');

    Route::get('/support/emergency', [EmergencyAlertController::class, 'index'])->name('emergency.index')->middleware('permission:emergency,view');
    Route::post('/support/emergency', [EmergencyAlertController::class, 'store'])->name('emergency.store')->middleware('permission:emergency,create');
    Route::put('/support/emergency/{alert}', [EmergencyAlertController::class, 'update'])->name('emergency.update')->middleware('permission:emergency,edit');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports,view');

    // Gate Management
    Route::get('/gate', [GatePassController::class, 'index'])->name('gate.index')->middleware('permission:gate,view');
    Route::post('/gate', [GatePassController::class, 'store'])->name('gate.store')->middleware('permission:gate,create');
    Route::put('/gate/{gatePass}', [GatePassController::class, 'update'])->name('gate.update')->middleware('permission:gate,edit');

    // Student Tracking
    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index')->middleware('permission:tracking,view');
    Route::post('/tracking', [TrackingController::class, 'store'])->name('tracking.store')->middleware('permission:tracking,create');

    // Disciplinary Action
    Route::get('/disciplinary', [DisciplinaryActionController::class, 'index'])->name('disciplinary.index')->middleware('permission:disciplinary,view');
    Route::post('/disciplinary', [DisciplinaryActionController::class, 'store'])->name('disciplinary.store')->middleware('permission:disciplinary,create');
    Route::put('/disciplinary/{disciplinaryAction}', [DisciplinaryActionController::class, 'update'])->name('disciplinary.update')->middleware('permission:disciplinary,edit');
    Route::get('/disciplinary/{disciplinaryAction}/proof/download', [DisciplinaryActionController::class, 'downloadProof'])->name('disciplinary.proof.download')->middleware('permission:disciplinary,view');

    // Admin / Users & Permissions — super admin only, everywhere, gated via admin_users module.
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index')->middleware('permission:admin_users,view');
    Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store')->middleware('permission:admin_users,create');
    Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update')->middleware('permission:admin_users,edit');
    Route::put('/admin/users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('admin.users.permissions')->middleware('permission:admin_users,edit');
    Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy')->middleware('permission:admin_users,delete');
    Route::redirect('/admin', '/admin/users');

    Route::get('/registrations', [RegistrationController::class, 'index'])->name('admin.registrations.index')->middleware('permission:registrations,view');
    Route::get('/registrations/{application}', [RegistrationController::class, 'show'])->name('admin.registrations.show')->middleware('permission:registrations,view');
    Route::post('/registrations/{application}/approve', [RegistrationController::class, 'approve'])->name('admin.registrations.approve')->middleware('permission:registrations,edit');
    Route::post('/registrations/{application}/reject', [RegistrationController::class, 'reject'])->name('admin.registrations.reject')->middleware('permission:registrations,edit');
    Route::post('/registrations/{application}/mark-cash-paid', [RegistrationController::class, 'markCashPaid'])->name('admin.registrations.cash-paid')->middleware('permission:registrations,edit');

    // Profile — every authenticated user manages their own, regardless of module permissions.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notificationRecipient}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Mobile / WebView push-notification device token registration.
    Route::post('/device-tokens', [\App\Http\Controllers\DeviceTokenController::class, 'store'])->name('device-tokens.store');
    Route::delete('/device-tokens', [\App\Http\Controllers\DeviceTokenController::class, 'destroy'])->name('device-tokens.destroy');
});

Route::prefix('register')->name('register.')->group(function () {
    Route::get('/', [RegistrationController::class, 'showQR'])->name('qr');
    Route::get('/form', [RegistrationController::class, 'showForm'])->name('form');
    Route::post('/form', [RegistrationController::class, 'store'])->name('store');
    Route::get('/success/{application}', [RegistrationController::class, 'success'])->name('success');
});

// Razorpay Payment Routes
Route::post('/razorpay/create-order', [RazorpayController::class, 'createOrder'])->name('razorpay.order');
Route::post('/razorpay/verify', [RazorpayController::class, 'verifyPayment'])->name('razorpay.verify');

Route::middleware(['web', 'throttle:30,1'])->group(function () {
    Route::get('/leave-approval/{token}', [
        ParentLeaveApprovalController::class,
        'show',
    ])
        ->name('leave.parent.review')
        ->middleware('signed');

    Route::post('/leave-approval/{token}', [
        ParentLeaveApprovalController::class,
        'respond',
    ])
        ->name('leave.parent.respond')
        ->middleware('signed');

    Route::get('/leave-approval/{token}/approve', [
        ParentLeaveApprovalController::class,
        'directApprove',
    ])
        ->name('leave.parent.direct-approve')
        ->middleware('signed');

    Route::get('/leave-approval/{token}/reject', [
        ParentLeaveApprovalController::class,
        'directReject',
    ])
        ->name('leave.parent.direct-reject')
        ->middleware('signed');
});

Route::get(
    '/webhooks/meta/whatsapp',
    [MetaWhatsAppWebhookController::class, 'verify']
);

Route::post(
    '/webhooks/meta/whatsapp',
    [MetaWhatsAppWebhookController::class, 'handle']
);

require __DIR__ . '/auth.php';
require __DIR__ . '/resident.php';
