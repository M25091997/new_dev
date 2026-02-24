<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Deliveryboy\DeliveryBoyMobileApiController;
use App\Http\Controllers\API\Deliveryboy\OrderRequestController;
use App\Http\Controllers\API\Deliveryboy\DeliveryBoyDashboardController;
use App\Http\Controllers\API\Deliveryboy\DeliveryBoyTripController;
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, Content-Type, Authorization, x-access-key, X-Auth-Token');
/*
|--------------------------------------------------------------------------
| Delivery Boy Mobile API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register delivery boy mobile API routes for your 
| mobile application. These routes are loaded by the RouteServiceProvider 
| and all of them will be assigned to the "deliveryboy" middleware group.
|
*/
// Authentication Routes (No Auth Required)
Route::post('login', [\App\Http\Controllers\API\AdminAuthController::class, 'deliveryBoyMobileLogin']);
Route::post('logout', [\App\Http\Controllers\API\AdminAuthController::class, 'logout'])->middleware('auth:api');

// Privacy Policy Route (No Auth Required)
Route::post('privacy_policy', [\App\Http\Controllers\DeliveryBoyController::class, 'getPrivacyPolicy']);

// App Update Route (No Auth Required)
Route::post('checkfor-update', [DeliveryBoyMobileApiController::class, 'getAppUpdate']);

// test post route
Route::post('test', function() {
    return response()->json([
        'message' => 'Test route accessed successfully'
    ]);
});

// Test Route for debugging
Route::post('test-auth', function() {
    $user = auth()->user();
    if (!$user) {
        return response()->json(['error' => 'Not authenticated']);
    }
    
    return response()->json([
        'user_id' => $user->id,
        'email' => $user->email,
        'role_id' => $user->role_id,
        'has_delivery_boy' => $user->deliveryBoy ? true : false,
        'delivery_boy_id' => $user->deliveryBoy ? $user->deliveryBoy->id : null
    ]);
});

// Protected Delivery Boy Mobile API Routes (Auth Required)
Route::group(['middleware' => ['auth:api']], function () {  
    
    // test get route
  



    // Online/Offline Status Management
    Route::group(['prefix' => 'status'], function () {
        Route::post('toggle-online', [DeliveryBoyMobileApiController::class, 'toggleOnlineStatus']);
        Route::post('online-status', [DeliveryBoyMobileApiController::class, 'getOnlineStatus']);
        Route::post('today-schedule', [DeliveryBoyMobileApiController::class, 'getTodaySchedule']);
    });
    
    // Gigs Management
    Route::group(['prefix' => 'gigs'], function () {
        Route::post('available', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'getAvailableGigs']);
        Route::post('book', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'bookGig']);
        Route::post('my-bookings', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'getMyBookings']);
        Route::post('cancel-booking', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'cancelBooking']);
    });
    
    // Order Requests Management
    Route::group(['prefix' => 'order-requests'], function () {
        Route::post('/', [OrderRequestController::class, 'getPendingRequests']);
        Route::post('{id}/accept', [OrderRequestController::class, 'acceptRequest']);
        Route::post('{id}/reject', [OrderRequestController::class, 'rejectRequest']);
    });
    
    // Order Summary
    Route::group(['prefix' => 'orders'], function () {
        Route::post('summary', [OrderRequestController::class, 'getOrderSummary']);
        Route::post('delivery-steps', [\App\Http\Controllers\API\OrdersApiController::class, 'getDeliverySteps']);
    });
    
    // Active Orders Management
    Route::group(['prefix' => 'active-orders'], function () {
        Route::post('/', [OrderRequestController::class, 'getActiveOrders']);
        Route::post('{id}/details', [OrderRequestController::class, 'getActiveOrderDetails']);
        Route::post('{id}/reached-seller', [OrderRequestController::class, 'reachedSeller']);
        Route::post('{id}/pickup', [OrderRequestController::class, 'pickupOrder']);
        Route::post('{id}/reached-customer', [OrderRequestController::class, 'reachedCustomer']);
        Route::post('{id}/upload-defects', [OrderRequestController::class, 'uploadDefectVideos']);
        Route::post('{id}/generate-qr', [OrderRequestController::class, 'generateQRCodeForOrder']);
        Route::post('{id}/check-qr-payment', [OrderRequestController::class, 'checkPaymentStatusByPaymentId']);
        Route::post('{id}/complete', [OrderRequestController::class, 'completeOrder']);
    });
    
    // Location Management
    Route::post('update-location', [OrderRequestController::class, 'updateLocation']);
    
    // Account Management
    Route::group(['prefix' => 'account'], function () {
        Route::post('delete', [DeliveryBoyMobileApiController::class, 'deleteAccount']);
    });
    
    // Profile Management
    Route::group(['prefix' => 'profile'], function () {
        Route::post('update', [DeliveryBoyMobileApiController::class, 'updateProfile']);
    });
    
    // Dashboard & Earnings Management
    Route::group(['prefix' => 'dashboard'], function () {
        Route::post('earnings', [DeliveryBoyDashboardController::class, 'getEarnings']);
        Route::post('today-earnings', [DeliveryBoyDashboardController::class, 'getTodayEarnings']);
        Route::post('earnings-chart', [DeliveryBoyDashboardController::class, 'getEarningsChart']);
        Route::post('earnings-history', [DeliveryBoyDashboardController::class, 'getEarningsHistory']);
        Route::post('transactions', [DeliveryBoyDashboardController::class, 'getTransactions']);
        Route::get('transactions/{id}', [DeliveryBoyDashboardController::class, 'getTransactionDetail']);
        Route::post('recent-transactions', [DeliveryBoyDashboardController::class, 'getRecentTransactions']);
        Route::post('total-earnings', [DeliveryBoyDashboardController::class, 'getTotalEarnings']);
        Route::post('summary', [DeliveryBoyDashboardController::class, 'getDashboardSummary']);
        Route::post('today-summary', [DeliveryBoyDashboardController::class, 'getTodaySummary']);
        Route::post('daily-performance', [DeliveryBoyDashboardController::class, 'getDailyPerformance']);
    });
    
    // Cash Payment Management
    Route::group(['prefix' => 'payment'], function () {
        Route::post('cash-info', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyCashPaymentController::class, 'getCashInfo']);
        Route::post('create-order', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyCashPaymentController::class, 'createPaymentOrder']);
        Route::post('verify', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyCashPaymentController::class, 'verifyPayment']);
        Route::post('history', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyCashPaymentController::class, 'getPaymentHistory']);
    });
    
    // Analytics & Working Hours Management
    Route::group(['prefix' => 'analytics'], function () {
        Route::post('working-hours', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyAnalyticsController::class, 'getWorkingHours']);
        Route::post('update-distance', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyAnalyticsController::class, 'updateOrderDistance']);
    });

    // Trip history & details
    Route::group(['prefix' => 'trips'], function () {
        Route::post('daily', [DeliveryBoyTripController::class, 'dailyTrips']);
        Route::post('weekly', [DeliveryBoyTripController::class, 'weeklyTrips']);
        Route::post('monthly', [DeliveryBoyTripController::class, 'monthlyTrips']);
        Route::post('summary', [DeliveryBoyTripController::class, 'summary']);
        Route::post('history', [DeliveryBoyTripController::class, 'history']);
        Route::post('detail', [DeliveryBoyTripController::class, 'detail']);
        Route::post('{order_id}/update-status', [OrderRequestController::class, 'updateTripStatus']);
    });

    // Notifications
    Route::group(['prefix' => 'notifications'], function () {
        Route::post('/', [DeliveryBoyMobileApiController::class, 'getNotifications']);
        Route::post('mark-as-read', [DeliveryBoyMobileApiController::class, 'markNotificationRead']);
    });
    
    // Return Requests Management
    Route::group(['prefix' => 'return-requests'], function () {
        Route::post('/', [\App\Http\Controllers\API\Deliveryboy\ReturnRequestController::class, 'getMyReturnRequests']);
        Route::post('{id}/details', [\App\Http\Controllers\API\Deliveryboy\ReturnRequestController::class, 'getReturnRequestDetails']);
        Route::post('process', [\App\Http\Controllers\API\Deliveryboy\ReturnRequestController::class, 'processReturnRequest']);
    });
    
    // Support Tickets Management
    Route::group(['prefix' => 'support-tickets'], function () {
        Route::post('categories', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getCategories']);
        Route::post('categories/main', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getMainCategories']);
        Route::post('categories/{parentId}/subcategories', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getSubcategories']);
        Route::post('/', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'getDeliveryBoyTickets']);
        Route::post('all', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'getAllDeliveryBoyTickets']);
        Route::post('status/{status}', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'getDeliveryBoyTicketsByStatus']);
        Route::post('create', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'createTicket']);
        Route::post('{id}', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'getTicketDetails'])->whereNumber('id');
    });
    
});