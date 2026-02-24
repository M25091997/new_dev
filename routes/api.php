<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group(['prefix' => 'install'], function () {

    Route::get('check-composer-updates', [\App\Http\Controllers\InstallController::class, 'checkUpdates'])->name('checkComposerUpdates');
    Route::get('requirements', [\App\Http\Controllers\InstallController::class, 'getRequirements']);
    Route::post('database', [\App\Http\Controllers\InstallController::class, 'setDatabase']);
    Route::post('purchase_code', [\App\Http\Controllers\InstallController::class, 'checkPurchaseCode']);
});

Route::post('login', [\App\Http\Controllers\API\AdminAuthController::class, 'login'])->middleware('throttle:login');
Route::post('forget-password', [\App\Http\Controllers\API\AdminAuthController::class, 'forgetPassword'])->name('forget-password')->middleware('throttle:password-reset');
Route::post('reset-password', [\App\Http\Controllers\API\AdminAuthController::class, 'resetPassword'])->name('reset-password');
Route::get('system_languages', [\App\Http\Controllers\API\LanguageApiController::class, 'getSystemLanguages']);

Route::post('seller/register', [\App\Http\Controllers\API\AdminAuthController::class, 'sellerRegister']);
Route::get('seller/privacy_policy', [\App\Http\Controllers\SellerController::class, 'getPrivacyPolicy']);
Route::get('seller/cities', [\App\Http\Controllers\API\CityApiController::class, 'getCities']);

//GST Verification Api.

Route::post('gst-verification/create-task', [\App\Http\Controllers\API\GSTVerificationApiController::class, 'gstCreateTask']);
Route::post('gst-verification/get-task', [\App\Http\Controllers\API\GSTVerificationApiController::class, 'gstGetTask']);

//IDFY Verification Api (Specific routes for each verification type).

// Driving License Verification
Route::post('idfy-verification/driving-licenses/create-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'createTask']);
Route::post('idfy-verification/driving-licenses/get-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'getTask']);


// PAN Verification
Route::post('idfy-verification/pan/create-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'createTask']);
Route::post('idfy-verification/pan/get-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'getTask']);

// Bank Account Verification
Route::post('idfy-verification/bank-account/create-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'createTask']);
Route::post('idfy-verification/bank-account/get-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'getTask']);
Route::post('idfy-verification/bank-account/clear-cache', [\App\Http\Controllers\API\IDFYVerificationController::class, 'clearBankVerificationCache']);

// RC (Vehicle Registration Certificate) Verification
Route::post('idfy-verification/rc/create-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'createTask']);
Route::post('idfy-verification/rc/get-task', [\App\Http\Controllers\API\IDFYVerificationController::class, 'getTask']);

// aadhar verification api.
Route::post('aadhar-verification/send-otp', [\App\Http\Controllers\API\VerificationApiController::class, 'aadharSendOtp'])->middleware('throttle:otp');
Route::post('aadhar-verification/verify-otp', [\App\Http\Controllers\API\VerificationApiController::class, 'aadharVerifyOtp']);

// Sandbox API routes for Aadhar verification
Route::group(['prefix' => 'sandbox'], function () {
    Route::get('check-config', [\App\Http\Controllers\SandboxApiController::class, 'checkConfiguration']);
    Route::post('aadhar/send-otp', [\App\Http\Controllers\SandboxApiController::class, 'sendAadharOtp']);
    Route::post('aadhar/verify-otp', [\App\Http\Controllers\SandboxApiController::class, 'verifyAadharOtp']);
    Route::post('aadhar/verification-flow', [\App\Http\Controllers\SandboxApiController::class, 'aadharVerificationFlow']);
});


/*Route::get('delivery-boy-privacy-policy', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printPrivacyPolicy']);
Route::get('delivery-boy-terms-conditions', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printTermsConditions']);
Route::get('seller-privacy-policy', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printPrivacyPolicy']);
Route::get('seller-terms-conditions', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printTermsConditions']);*/
Route::post('delivery_boy/register', [\App\Http\Controllers\API\AdminAuthController::class, 'deliveryBoyRegister']);
Route::post('delivery_boy/mobile-login', [\App\Http\Controllers\API\AdminAuthController::class, 'deliveryBoyMobileLogin'])->middleware('throttle:login');

Route::post('delivery_boy/privacy_policy', [\App\Http\Controllers\DeliveryBoyController::class, 'getPrivacyPolicy']);
Route::get('delivery_boy/cities', [\App\Http\Controllers\API\CityApiController::class, 'getCities']);


Route::get('validate', [\App\Http\Controllers\API\AdminAuthController::class, 'validateLogin']);

Route::get('delivery-boy-privacy-policy', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printPrivacyPolicy']);
Route::get('delivery-boy-terms-conditions', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printTermsConditions']);

Route::get('seller-privacy-policy', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printPrivacyPolicy']);
Route::get('seller-terms-conditions', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'printTermsConditions']);

Route::get('seller/categories', [\App\Http\Controllers\API\CategoryApiController::class, 'getMainCategories']);
Route::get('seller/sellers_with_categories', [\App\Http\Controllers\API\ProductApiController::class, 'getSellersWithCategories']);
Route::get('seller/seller_commission', [\App\Http\Controllers\API\SellerApiController::class, 'getSellerCommission']);

Route::get('role', [\App\Http\Controllers\API\RoleApiController::class, 'index']);

// Public: mobile app banners by type (customer / delivery_boy / seller) — no auth, use /api/banners to avoid conflict with protected GET /api/app_banners
Route::get('banners', [\App\Http\Controllers\API\AppBannersApiController::class, 'getByType'])->name('banners.get');

Route::group(['middleware' => ['auth:api']], function () {  
    Route::get('dashboard', [\App\Http\Controllers\Controller::class, 'index']);
    Route::get('stats', [\App\Http\Controllers\API\StatsApiController::class, 'getStats'])->name('stats.get');
    Route::get('get_top_notifications', [\App\Http\Controllers\Controller::class, 'getTopNotifications']);
    Route::get('notification_read', [\App\Http\Controllers\Controller::class, 'markAsReadNotifications']);

    Route::get('create_slug/{text}', [\App\Http\Controllers\Controller::class, 'createSlug']);

  

    Route::group(['prefix' => 'categories'], function () {
        Route::get('all', [\App\Http\Controllers\API\CategoryApiController::class, 'getAllCategories']);
        Route::get('/', [\App\Http\Controllers\API\CategoryApiController::class, 'getCategories']); 
        Route::get('main', [\App\Http\Controllers\API\CategoryApiController::class, 'getMainCategories']);
        Route::get('subcategories', [\App\Http\Controllers\API\CategoryApiController::class, 'getSubCategories']);
        Route::get('active', [\App\Http\Controllers\API\CategoryApiController::class, 'getActiveCategories']);
        Route::get('all_for_clone', [\App\Http\Controllers\API\CategoryApiController::class, 'getAllCategoriesForClone']);
        Route::get('test', [\App\Http\Controllers\API\CategoryApiController::class, 'testCategories']);
        Route::get('simple-test', [\App\Http\Controllers\API\CategoryApiController::class, 'simpleTest']);
        Route::post('save', [\App\Http\Controllers\API\CategoryApiController::class, 'save'])->name('categories.save');
        Route::post('update', [\App\Http\Controllers\API\CategoryApiController::class, 'update'])->name('categories.update');
        Route::post('delete', [\App\Http\Controllers\API\CategoryApiController::class, 'delete'])->name('categories.delete');
        Route::get('options', [\App\Http\Controllers\API\CategoryApiController::class, 'getOptions']);
        Route::get('row_order', [\App\Http\Controllers\API\CategoryApiController::class, 'getCategoriesByRowOrder']);
        Route::post('update-order', [\App\Http\Controllers\API\CategoryApiController::class, 'updateOrder']);
        Route::get('product_count', [\App\Http\Controllers\API\CategoryApiController::class, 'countProductCategoryWise']);
        Route::get('seller_categories', [\App\Http\Controllers\API\CategoryApiController::class, 'getSellerCategories']);
        Route::get('/check-slug/{slug}', [\App\Http\Controllers\API\CategoryApiController::class,  'checkSlug']);
        Route::get('/show/{id}', [\App\Http\Controllers\API\CategoryApiController::class, 'show']);
        Route::get('/check-electronics-relation/{categoryId}', [\App\Http\Controllers\API\CategoryApiController::class, 'checkElectronicsRelation']);
    });

    Route::group(['prefix' => 'subcategories'], function () {
        Route::get('/{id?}', [\App\Http\Controllers\API\SubCategoryApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SubCategoryApiController::class, 'save'])->name('subcategories.save');
        Route::post('update', [\App\Http\Controllers\API\SubCategoryApiController::class, 'update'])->name('subcategories.update');
        Route::post('delete', [\App\Http\Controllers\API\SubCategoryApiController::class, 'delete'])->name('subcategories.delete');
    });

    Route::group(['prefix' => 'products'], function () {

        Route::get('/', [\App\Http\Controllers\API\ProductApiController::class, 'getProducts']);
        Route::get('active', [\App\Http\Controllers\API\ProductApiController::class, 'getActiveProducts']);

        Route::post('save', [\App\Http\Controllers\API\ProductApiController::class, 'save'])->name('products.save');
        Route::post('update', [\App\Http\Controllers\API\ProductApiController::class, 'update'])->name('products.update');
        Route::post('delete', [\App\Http\Controllers\API\ProductApiController::class, 'delete'])->name('products.delete');
        Route::post('multiple_delete', [\App\Http\Controllers\API\ProductApiController::class, 'multipleDelete'])->name('products.multiple_delete');

        Route::get('edit/{id}', [\App\Http\Controllers\API\ProductApiController::class, 'edit']);

        Route::post('change', [\App\Http\Controllers\API\ProductApiController::class, 'changeStatus'])->name('products.change');
        Route::post('approve', [\App\Http\Controllers\API\ProductApiController::class, 'approveProduct'])->name('products.approve');
        Route::post('reject', [\App\Http\Controllers\API\ProductApiController::class, 'rejectProduct'])->name('products.reject');

        Route::get('product_info', [\App\Http\Controllers\API\ProductApiController::class, 'getProducts']);
        Route::get('order_list', [\App\Http\Controllers\API\ProductApiController::class, 'getProductsOrderList']);
        Route::post('updateOrder', [\App\Http\Controllers\API\ProductApiController::class, 'updateProductsOrder'])->name('products.updateOrder');

        Route::post('bulk_upload', [\App\Http\Controllers\API\ProductApiController::class, 'bulkUpload'])->name('products.bulk_upload');
        Route::get('download_product_data_excel', [\App\Http\Controllers\API\ProductApiController::class, 'downloadProductDataExcel']);
        Route::post('bulk_update', [\App\Http\Controllers\API\ProductApiController::class, 'bulkUpdate'])->name('products.bulk_update');
        Route::post('clone', [\App\Http\Controllers\API\ProductApiController::class, 'cloneProduct'])->name('products.clone');
        Route::get('for_cloning', [\App\Http\Controllers\API\ProductApiController::class, 'getProductsForCloning'])->name('products.for_cloning');
        Route::get('sellers_with_categories', [\App\Http\Controllers\API\ProductApiController::class, 'getSellersWithCategories'])->name('products.sellers_with_categories');
        Route::get('ratings_list', [\App\Http\Controllers\API\Customer\ProductApiController::class, 'productRatingsList']);
        Route::post('calculate_seller_earnings', [\App\Http\Controllers\API\ProductApiController::class, 'calculateSellerEarnings'])->name('products.calculate_seller_earnings');
        Route::group(['prefix' => 'taxes'], function () {
            Route::get('/', [\App\Http\Controllers\API\TaxesApiController::class, 'index']);
            Route::post('save', [\App\Http\Controllers\API\TaxesApiController::class, 'save'])->name('taxes.save');
            Route::post('update', [\App\Http\Controllers\API\TaxesApiController::class, 'update'])->name('taxes.update');
            Route::post('delete', [\App\Http\Controllers\API\TaxesApiController::class, 'delete'])->name('taxes.delete');
        });
        Route::group(['prefix' => 'brands'], function () {
            Route::get('/', [\App\Http\Controllers\API\BrandsApiController::class, 'list']);
            Route::post('save', [\App\Http\Controllers\API\BrandsApiController::class, 'save'])->name('brands.save');
            Route::post('update', [\App\Http\Controllers\API\BrandsApiController::class, 'update'])->name('brands.update');
            Route::post('delete', [\App\Http\Controllers\API\BrandsApiController::class, 'delete'])->name('brands.delete');
            Route::get('/get', [\App\Http\Controllers\API\BrandsApiController::class, 'getBrands']);
        });
        Route::group(['prefix' => 'warranties'], function () {
            Route::get('/', [\App\Http\Controllers\API\WarrantyApiController::class, 'list']);
            Route::get('/get', [\App\Http\Controllers\API\WarrantyApiController::class, 'getWarranties']);
        });
        Route::group(['prefix' => 'tags'], function () {
            Route::get('/', [\App\Http\Controllers\API\TagsApiController::class, 'search']);
        });
        Route::get('get_product_variants', [\App\Http\Controllers\API\ProductApiController::class, 'getProductVariants']);
        Route::post('update_variant_stock', [\App\Http\Controllers\API\ProductApiController::class, 'updateVariantStock']);
        Route::group(['prefix' => 'colors'], function () {
            Route::get('/', [\App\Http\Controllers\API\ColorApiController::class, 'list']);
            Route::post('save', [\App\Http\Controllers\API\ColorApiController::class, 'save'])->name('colors.save');
            Route::post('save-multiple', [\App\Http\Controllers\API\ColorApiController::class, 'saveMultiple'])->name('colors.save-multiple');
            Route::post('update', [\App\Http\Controllers\API\ColorApiController::class, 'update'])->name('colors.update');
            Route::post('delete', [\App\Http\Controllers\API\ColorApiController::class, 'delete'])->name('colors.delete');
        });
        Route::prefix('sizes')->group(function () {
            Route::get('/', [\App\Http\Controllers\API\SizeApiController::class, 'list']);
            Route::post('save', [\App\Http\Controllers\API\SizeApiController::class, 'save']);
            Route::post('update', [\App\Http\Controllers\API\SizeApiController::class, 'update']);
            Route::post('delete', [\App\Http\Controllers\API\SizeApiController::class, 'delete']);
        });
        Route::prefix('materials')->group(function () {
            Route::get('/', [\App\Http\Controllers\API\MaterialController::class, 'list']);
            Route::post('save', [\App\Http\Controllers\API\MaterialController::class, 'save']);
            Route::post('update', [\App\Http\Controllers\API\MaterialController::class, 'update']);
            Route::post('delete', [\App\Http\Controllers\API\MaterialController::class, 'delete']);
        });
        Route::prefix('patterns')->group(function () {
            Route::get('/', [\App\Http\Controllers\API\PatternController::class, 'list']);
            Route::post('save', [\App\Http\Controllers\API\PatternController::class, 'save']);
            Route::post('update', [\App\Http\Controllers\API\PatternController::class, 'update']);
            Route::post('delete', [\App\Http\Controllers\API\PatternController::class, 'delete']);
        });

        Route::prefix('attributes')->group(function () {
            Route::get('/', [\App\Http\Controllers\API\ProductsAttributeController::class, 'list']);
            Route::post('/save', [\App\Http\Controllers\API\ProductsAttributeController::class, 'store']);
            Route::post('/update', [\App\Http\Controllers\API\ProductsAttributeController::class, 'update']);
            Route::get('/{id}', [\App\Http\Controllers\API\ProductsAttributeController::class, 'show']);
        });

        Route::group(['prefix' => 'meilisearch'], function () {
            Route::get('status', [\App\Http\Controllers\API\MeilisearchController::class, 'getStatus']);
            Route::post('index-products', [\App\Http\Controllers\API\MeilisearchController::class, 'indexProducts']);
            Route::post('index-product', [\App\Http\Controllers\API\MeilisearchController::class, 'indexProduct']);
            Route::post('delete-product', [\App\Http\Controllers\API\MeilisearchController::class, 'deleteProduct']);
            Route::post('toggle', [\App\Http\Controllers\API\MeilisearchController::class, 'toggleStatus']);
        });
    });

    Route::group(['prefix' => 'sellers'], function () {
        Route::get('/', [\App\Http\Controllers\API\SellerApiController::class, 'getSellers']);
        Route::post('save', [\App\Http\Controllers\API\SellerApiController::class, 'save'])->name('sellers.save');
        Route::post('update', [\App\Http\Controllers\API\SellerApiController::class, 'update'])->name('sellers.update');
        Route::post('delete', [\App\Http\Controllers\API\SellerApiController::class, 'delete'])->name('sellers.delete');
        Route::get('edit/{id}', [\App\Http\Controllers\API\SellerApiController::class, 'edit']);
        Route::post('update-status', [\App\Http\Controllers\API\SellerApiController::class, 'updateStatus'])->name('sellers.update-status');
        Route::post('toggle-store-status', [\App\Http\Controllers\API\SellerApiController::class, 'toggleStoreStatus'])->name('sellers.toggle-store-status');
        Route::get('updateCommission', [\App\Http\Controllers\API\SellerApiController::class, 'updateCommission'])->name('sellers.updateCommission');
        Route::post('update-location', [\App\Http\Controllers\API\SellerApiController::class, 'updateLocation'])->name('sellers.update-location');
        Route::post('update-bank-details', [\App\Http\Controllers\API\SellerApiController::class, 'updateBankDetails'])->name('sellers.update-bank-details');
        Route::post('update-storetimings', [\App\Http\Controllers\API\SellerApiController::class, 'updateStoreTimings'])->name('sellers.update-storetimings');
        
        // Seller Ratings (Admin Panel)
        Route::get('ratings', [\App\Http\Controllers\API\SellerRatingApiController::class, 'getRatingsForAdmin'])->name('sellers.ratings');
    });

    // Seller order action history (accept / reject / modified) and penalty – admin panel
    Route::group(['prefix' => 'seller_order_action_history'], function () {
        Route::get('/', [\App\Http\Controllers\API\SellerOrderActionHistoryApiController::class, 'getHistory'])->name('seller_order_action_history.index');
        Route::get('summary', [\App\Http\Controllers\API\SellerOrderActionHistoryApiController::class, 'summary'])->name('seller_order_action_history.summary');
        Route::get('sellers', [\App\Http\Controllers\API\SellerOrderActionHistoryApiController::class, 'sellersList'])->name('seller_order_action_history.sellers');
    });

    Route::group(['prefix' => 'home_slider_images'], function () {
        Route::get('/', [\App\Http\Controllers\API\HomeSliderImagesApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\HomeSliderImagesApiController::class, 'save'])->name('home_slider_images.save');
        Route::post('update', [\App\Http\Controllers\API\HomeSliderImagesApiController::class, 'update'])->name('home_slider_images.update');
        Route::post('delete', [\App\Http\Controllers\API\HomeSliderImagesApiController::class, 'delete'])->name('home_slider_images.delete');
    });

    Route::group(['prefix' => 'app_banners'], function () {
        Route::get('/', [\App\Http\Controllers\API\AppBannersApiController::class, 'index'])->name('app_banners.index');
        Route::get('check-slug', [\App\Http\Controllers\API\AppBannersApiController::class, 'checkSlug'])->name('app_banners.check_slug');
        Route::post('save', [\App\Http\Controllers\API\AppBannersApiController::class, 'save'])->name('app_banners.save');
        Route::post('update', [\App\Http\Controllers\API\AppBannersApiController::class, 'update'])->name('app_banners.update');
        Route::post('delete', [\App\Http\Controllers\API\AppBannersApiController::class, 'delete'])->name('app_banners.delete');
    });

    Route::group(['prefix' => 'promo_code'], function () {
        Route::get('/', [\App\Http\Controllers\API\PromoCodeApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PromoCodeApiController::class, 'save'])->name('promo_code.save');
        Route::post('update', [\App\Http\Controllers\API\PromoCodeApiController::class, 'update'])->name('promo_code.update');
        Route::post('delete', [\App\Http\Controllers\API\PromoCodeApiController::class, 'delete'])->name('promo_code.delete');
    });

    Route::group(['prefix' => 'price_hike_rules'], function () {
        Route::get('/', [\App\Http\Controllers\API\PriceHikeRuleApiController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\API\PriceHikeRuleApiController::class, 'show']);
        Route::post('save', [\App\Http\Controllers\API\PriceHikeRuleApiController::class, 'store'])->name('price_hike_rules.save');
        Route::post('update/{id}', [\App\Http\Controllers\API\PriceHikeRuleApiController::class, 'update'])->name('price_hike_rules.update');
        Route::post('delete/{id}', [\App\Http\Controllers\API\PriceHikeRuleApiController::class, 'destroy'])->name('price_hike_rules.delete');
        Route::post('toggle-status/{id}', [\App\Http\Controllers\API\PriceHikeRuleApiController::class, 'toggleStatus'])->name('price_hike_rules.toggle-status');
    });

    Route::group(['prefix' => 'delivery_settings'], function () {
        Route::get('/', [\App\Http\Controllers\API\TimeSlotsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\TimeSlotsApiController::class, 'save'])->name('time_slots.save');
        Route::post('update', [\App\Http\Controllers\API\TimeSlotsApiController::class, 'update'])->name('time_slots.update');
        Route::post('delete', [\App\Http\Controllers\API\TimeSlotsApiController::class, 'delete'])->name('time_slots.delete');
        Route::post('saveTimeSlotsSettings', [\App\Http\Controllers\API\TimeSlotsApiController::class, 'saveTimeSlotsSettings'])->name('time_slots.saveTimeSlotsSettings');
        Route::get('getTimeSlotsSettings', [\App\Http\Controllers\API\TimeSlotsApiController::class, 'getTimeSlotsSettings']);
    });

    Route::group(['prefix' => 'units'], function () {
        Route::get('/', [\App\Http\Controllers\API\UnitApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\UnitApiController::class, 'save'])->name('units.save');
        Route::post('update', [\App\Http\Controllers\API\UnitApiController::class, 'update'])->name('units.update');
        Route::post('delete', [\App\Http\Controllers\API\UnitApiController::class, 'delete'])->name('units.delete');
        Route::get('/get', [\App\Http\Controllers\API\UnitApiController::class, 'getUnits']);
    });


    Route::group(['prefix' => 'payment_methods'], function () {
        Route::get('/', [\App\Http\Controllers\API\PaymentMethodsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PaymentMethodsApiController::class, 'save'])->name('payment_methods.save');
    });

    Route::group(['prefix' => 'sms_settings'], function () {
        Route::get('/', [\App\Http\Controllers\API\SmsSettingsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SmsSettingsApiController::class, 'save'])->name('sms_settings.save');
    });

    Route::group(['prefix' => 'sms_templates'], function () {
        Route::get('/', [\App\Http\Controllers\API\SmsTemplatesApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SmsTemplatesApiController::class, 'save'])->name('sms_templates.save');
        Route::post('update', [\App\Http\Controllers\API\SmsTemplatesApiController::class, 'update'])->name('sms_templates.update');
    });

    Route::group(['prefix' => 'store_settings'], function () {
        Route::get('/', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'save'])->name('store_settings.save');
        Route::post('save_login_setting', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'save_login_setting'])->name('store_settings.save_login_setting');
        Route::get('/purchase_code', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'getPurchaseCode']);
        Route::get('/purchase_code/{code}', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'purchaseCode']);
        Route::get('/purchase_code_updater', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'getPurchaseCodeUpdater']);
        Route::post('/test_mail', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'testMail']);
        Route::get('/handling_fee_settings', [\App\Http\Controllers\API\StoreSettingsApiController::class, 'getHandlingFeeSettings']);
    });

    Route::group(['prefix' => 'mail_settings'], function () {
        Route::get('/', [\App\Http\Controllers\API\MailSettingsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\MailSettingsApiController::class, 'save'])->name('mail_settings.save');
    });

    Route::group(['prefix' => 'firebase'], function () {
        Route::get('/', [\App\Http\Controllers\API\FirebaseApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\FirebaseApiController::class, 'save'])->name('firebase.save');
        Route::post('test-notification', [\App\Http\Controllers\API\FirebaseApiController::class, 'testNotification'])->name('firebase.test-notification');
    });

    Route::group(['prefix' => 'popup'], function () {
        Route::get('/', [\App\Http\Controllers\API\PopupApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PopupApiController::class, 'save'])->name('popup.save');
    });


    Route::group(['prefix' => 'notification_settings'], function () {
        Route::get('/', [\App\Http\Controllers\API\NotificationSettingsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\NotificationSettingsApiController::class, 'save'])->name('notification_settings.save');
    });
    Route::group(['prefix' => 'contact_us'], function () {
        Route::get('/', [\App\Http\Controllers\API\ContactUsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\ContactUsApiController::class, 'save'])->name('contact_us.save');
    });
    Route::group(['prefix' => 'about_us'], function () {
        Route::get('/', [\App\Http\Controllers\API\AboutUsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\AboutUsApiController::class, 'save'])->name('about_us.save');
    });


    Route::group(['prefix' => 'privacy_policy'], function () {
        Route::get('/', [\App\Http\Controllers\API\PrivacyPolicyApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PrivacyPolicyApiController::class, 'save'])->name('privacy_policy.save');
    });

    Route::group(['prefix' => 'privacy_policy_delivery_boy'], function () {
        Route::get('/', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PrivacyPolicyDeliveryBoyApiController::class, 'save'])->name('privacy_policy_delivery_boy.save');
    });

    Route::group(['prefix' => 'privacy_policy_manager_app'], function () {
        Route::get('/', [\App\Http\Controllers\API\PrivacyPolicyManagerAppApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PrivacyPolicyManagerAppApiController::class, 'save'])->name('privacy_policy_manager_app.save');
    });

    Route::group(['prefix' => 'privacy_policy_seller'], function () {
        Route::get('/', [\App\Http\Controllers\API\PrivacyPolicySellerApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\PrivacyPolicySellerApiController::class, 'save'])->name('privacy_policy_seller.save');
    });
    Route::group(['prefix' => 'notifications'], function () {
        Route::get('/', [\App\Http\Controllers\API\NotificationsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\NotificationsApiController::class, 'save'])->name('notifications.save');
        Route::post('delete', [\App\Http\Controllers\API\NotificationsApiController::class, 'delete'])->name('notifications.delete');
    });

    // Admin: Seller Support Tickets Management
    Route::group(['prefix' => 'support-tickets'], function () {
        // Ticket Management
        Route::get('/', [\App\Http\Controllers\SellerSupportTicketController::class, 'getAllTickets']);
        Route::get('{id}', [\App\Http\Controllers\SellerSupportTicketController::class, 'getTicketDetails']);
        Route::post('{id}/update', [\App\Http\Controllers\SellerSupportTicketController::class, 'updateTicket']);
        
        // Category Management
        Route::get('categories/all', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getAllCategories']);
        Route::post('categories/create', [\App\Http\Controllers\SupportTicketCategoryController::class, 'createCategory']);
        Route::post('categories/{id}/update', [\App\Http\Controllers\SupportTicketCategoryController::class, 'updateCategory']);
        Route::delete('categories/{id}/delete', [\App\Http\Controllers\SupportTicketCategoryController::class, 'deleteCategory']);
        Route::post('categories/update-order', [\App\Http\Controllers\SupportTicketCategoryController::class, 'updateOrder']);
    });

    // Admin: Delivery Boy Support Tickets Management
    Route::group(['prefix' => 'delivery-boy-support-tickets'], function () {
        // Ticket Management
        Route::get('/', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'getAllTickets']);
        Route::get('{id}', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'getTicketDetails']);
        Route::post('{id}/update', [\App\Http\Controllers\DeliveryBoySupportTicketController::class, 'updateTicket']);
    });

    Route::group(['prefix' => 'delivery-charge-configs'], function () {
        Route::get('/', [\App\Http\Controllers\API\DeliveryChargeConfigApiController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\API\DeliveryChargeConfigApiController::class, 'show']);
        Route::post('/', [\App\Http\Controllers\API\DeliveryChargeConfigApiController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\API\DeliveryChargeConfigApiController::class, 'update']);
        Route::delete('/{id}', [\App\Http\Controllers\API\DeliveryChargeConfigApiController::class, 'destroy']);
    });





    Route::group(['prefix' => 'delivery-charge-test'], function () {
        Route::post('/calculate', [\App\Http\Controllers\API\DeliveryChargeTestController::class, 'calculate']);
    });
    Route::group(['prefix' => 'sections'], function () {
        Route::get('/', [\App\Http\Controllers\API\SectionsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SectionsApiController::class, 'save'])->name('sections.save');
        Route::post('update', [\App\Http\Controllers\API\SectionsApiController::class, 'update'])->name('sections.update');
        Route::post('delete', [\App\Http\Controllers\API\SectionsApiController::class, 'delete'])->name('sections.delete');
        Route::get('row_order', [\App\Http\Controllers\API\SectionsApiController::class, 'getSectionsByRowOrder']);
        Route::post('updateOrder', [\App\Http\Controllers\API\SectionsApiController::class, 'updateSectionsOrder'])->name('sections.updateOrder');
    });

    Route::group(['prefix' => 'offers'], function () {
        Route::get('/', [\App\Http\Controllers\API\OffersApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\OffersApiController::class, 'save'])->name('offers.save');
        Route::post('update', [\App\Http\Controllers\API\OffersApiController::class, 'update'])->name('offers.update');
        Route::post('delete', [\App\Http\Controllers\API\OffersApiController::class, 'delete'])->name('offers.delete');
    });

    Route::group(['prefix' => 'delivery_boys'], function () {
        Route::get('/', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'getDeliveryBoy']);
        Route::get('bonus_settings', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'getDeliveryBoyBonusSettings']);

        Route::post('save', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'save'])->name('delivery_boys.save');
        Route::get('edit/{id}', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'edit']);
        Route::post('update', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'update'])->name('delivery_boys.update');
        Route::post('delete', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'delete'])->name('delivery_boys.delete');
        Route::post('update-status', [\App\Http\Controllers\API\DeliveryBoysApiController::class, 'updateStatus'])->name('delivery_boys.update-status');
        
        // Analytics & Performance
        Route::post('analytics/working-hours', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyAnalyticsController::class, 'getWorkingHours']);
        Route::post('analytics/performance', [\App\Http\Controllers\API\Deliveryboy\DeliveryBoyAnalyticsController::class, 'getDeliveryBoysPerformance']);
        
        // Delivery Boy Ratings (Admin Panel)
        Route::get('ratings', [\App\Http\Controllers\API\Customer\DeliveryBoyRatingApiController::class, 'getRatingsForAdmin'])->name('delivery_boys.ratings');
    });

    Route::group(['prefix' => 'delivery_boy_gigs'], function () {
        Route::get('/', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'getGigs']);
        Route::get('available', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'getAvailableGigs']);
        Route::get('statistics', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'getGigStatistics']);
        Route::get('{id}', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'show']);
        Route::get('{id}/bookings', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'getGigBookings']);
        Route::post('/', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'store']);
        Route::post('bulk-create', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'bulkCreateGigs']);
        Route::post('{id}/book', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'bookGig']);
        Route::put('{id}', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'update']);
        Route::delete('{id}', [\App\Http\Controllers\API\DeliveryBoyGigsApiController::class, 'destroy']);
    });

    // Booking Management Routes
    Route::group(['prefix' => 'delivery_boy_gig_bookings'], function () {
        Route::post('{id}/complete', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'completeBooking']);
        Route::post('{id}/cancel', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'adminCancelBooking']);
    });

    Route::group(['prefix' => 'fund_transfers'], function () {
        Route::get('/', [\App\Http\Controllers\API\FundTransfersApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\FundTransfersApiController::class, 'save'])->name('fund_transfers.save');
    });

    Route::group(['prefix' => 'cash_collection'], function () {
        Route::get('/', [\App\Http\Controllers\API\CashCollectionApiController::class, 'getCashCollection']);
        Route::post('save', [\App\Http\Controllers\API\CashCollectionApiController::class, 'save'])->name('cash_collection.save');
    });

    Route::group(['prefix' => 'front_end_policies'], function () {
        Route::get('/', [\App\Http\Controllers\API\FrontEndPoliciesApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\FrontEndPoliciesApiController::class, 'save'])->name('front_end_policies.save');
    });

    Route::group(['prefix' => 'web_settings'], function () {
        Route::get('/', [\App\Http\Controllers\API\WebSettingsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\WebSettingsApiController::class, 'save'])->name('web_settings.save');
    });

    Route::group(['prefix' => 'front_end_about'], function () {
        Route::get('/', [\App\Http\Controllers\API\FrontEndAboutApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\FrontEndAboutApiController::class, 'save'])->name('front_end_about.save');
    });

    Route::group(['prefix' => 'social_media'], function () {
        Route::get('/', [\App\Http\Controllers\API\SocialMediaApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SocialMediaApiController::class, 'save'])->name('social_media.save');;
        Route::post('update', [\App\Http\Controllers\API\SocialMediaApiController::class, 'update'])->name('social_media.update');
        Route::post('delete', [\App\Http\Controllers\API\SocialMediaApiController::class, 'delete'])->name('social_media.delete');
    });

    Route::group(['prefix' => 'customers'], function () {
        Route::get('/', [\App\Http\Controllers\API\CustomersApiController::class, 'getCustomers']);
        Route::post('change', [\App\Http\Controllers\API\CustomersApiController::class, 'changeStatus'])->name('customers.change');
        
        // Customer Ratings (Admin Panel)
        Route::get('ratings', [\App\Http\Controllers\API\CustomerRatingApiController::class, 'getRatingsForAdmin'])->name('customers.ratings');
    });

    Route::group(['prefix' => 'wallet_transactions'], function () {
        Route::get('/', [\App\Http\Controllers\API\WalletTransactionsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\WalletTransactionsApiController::class, 'save'])->name('wallet_transactions.save');
    });

    Route::group(['prefix' => 'transactions'], function () {
        Route::get('/', [\App\Http\Controllers\API\TransactionsApiController::class, 'index']);
    });
    Route::group(['prefix' => 'wishlists'], function () {
        Route::get('/', [\App\Http\Controllers\API\WishlistsApiController::class, 'index']);
    });

    Route::group(['prefix' => 'system_users'], function () {
        Route::get('/', [\App\Http\Controllers\API\SystemUsersApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SystemUsersApiController::class, 'save'])->name('system_users.save');
        Route::post('update', [\App\Http\Controllers\API\SystemUsersApiController::class, 'update'])->name('system_users.update');
        Route::post('delete', [\App\Http\Controllers\API\SystemUsersApiController::class, 'delete'])->name('system_users.delete');
        Route::post('change_password', [\App\Http\Controllers\API\SystemUsersApiController::class, 'changePassword'])->name('system_users.change_password');
    });

    Route::group(['prefix' => 'withdrawal_requests'], function () {
        Route::get('/', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'index']);
        Route::post('update', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'update'])->name('withdrawal_requests.update');
        Route::post('delete', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'delete'])->name('withdrawal_requests.delete');

        Route::post('/add', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'addWithdrawalRequests']);
        Route::get('get', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'getWithdrawalRequests']);
        Route::get('get_balance', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'getBalance']);
    });

    Route::group(['prefix' => 'return_requests'], function () {
        Route::get('/', [\App\Http\Controllers\API\ReturnRequestsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\ReturnRequestsApiController::class, 'save'])->name('return_requests.save');
        Route::post('update', [\App\Http\Controllers\API\ReturnRequestsApiController::class, 'update'])->name('return_requests.update');
        Route::post('delete', [\App\Http\Controllers\API\ReturnRequestsApiController::class, 'delete'])->name('return_requests.delete');
        
        // Admin Return Request Management APIs
        Route::group(['prefix' => 'admin'], function () {
            Route::get('/', [\App\Http\Controllers\API\ReturnRequestApiController::class, 'getReturnRequests']);
            Route::post('details', [\App\Http\Controllers\API\ReturnRequestApiController::class, 'getReturnRequestDetails']);
            Route::post('schedule-pickup', [\App\Http\Controllers\API\ReturnRequestApiController::class, 'schedulePickup']);
        });
    });

    Route::group(['prefix' => 'sales_reports'], function () {
        Route::get('/', [\App\Http\Controllers\API\SalesReportsApiController::class, 'getSalesReport']);
        Route::get('/export_excel', [\App\Http\Controllers\API\SalesReportsApiController::class, 'excelSalesReport']);

    });

    Route::group(['prefix' => 'product_sales_reports'], function () {
        Route::get('/', [\App\Http\Controllers\API\ProductSalesReportsApiController::class, 'getProductSalesReport']);
    });

    Route::group(['prefix' => 'product_tracking'], function () {
        Route::get('/', [\App\Http\Controllers\API\ProductTrackingApiController::class, 'getProductTrackingReport']);
        Route::get('/user_details', [\App\Http\Controllers\API\ProductTrackingApiController::class, 'getUserProductDetails']);
    });

    Route::group(['prefix' => 'order_statuses'], function () {
        Route::get('/', [\App\Http\Controllers\API\OrderStatusApiController::class, 'getOrderStatus']);
    });

    Route::group(['prefix' => 'orders'], function () {
        Route::get('/', [\App\Http\Controllers\API\OrdersApiController::class, 'getOrders']);
        Route::get('/view/{id}', [\App\Http\Controllers\API\OrdersApiController::class, 'view']);

        Route::get('invoice', [\App\Http\Controllers\API\OrdersApiController::class, 'generateOrderInvoice']);
        Route::post('invoice_download', [\App\Http\Controllers\API\OrdersApiController::class, 'downloadOrderInvoice']);

        Route::post('/delete', [\App\Http\Controllers\API\OrdersApiController::class, 'delete'])->name('orders.delete');
        Route::post('/delete_item', [\App\Http\Controllers\API\OrdersApiController::class, 'deleteItem'])->name('orders.deleteItem');
        Route::get('/weekly_sales', [\App\Http\Controllers\API\OrdersApiController::class, 'getWeeklySales']);

        Route::post('/update_status', [\App\Http\Controllers\API\OrdersApiController::class, 'updateStatus'])->name('orders.update_status');
        Route::post('/assign_delivery_boy', [\App\Http\Controllers\API\OrdersApiController::class, 'assignDeliveryBoy'])->name('orders.assign_delivery_boy');
        Route::post('/seller-order-status', [\App\Http\Controllers\API\OrdersApiController::class, 'updateSellerOrderStatus'])->name('orders.seller-order-status');
        Route::post('/update_items_status', [\App\Http\Controllers\API\OrdersApiController::class, 'updateItemsStatus'])->name('orders.update_items_status');
        Route::post('/delivery-boy-live-location', [\App\Http\Controllers\API\OrdersApiController::class, 'getDeliveryBoyLiveLocation'])->name('orders.delivery-boy-live-location');
        Route::post('/delivery-steps', [\App\Http\Controllers\API\OrdersApiController::class, 'getDeliverySteps'])->name('orders.delivery-steps');
    });

    Route::group(['prefix' => 'role'], function () {
      //  Route::get('/', [\App\Http\Controllers\API\RoleApiController::class, 'index']);
        Route::get('permissions', [\App\Http\Controllers\API\RoleApiController::class, 'getPermissions']);
        Route::post('save', [\App\Http\Controllers\API\RoleApiController::class, 'save'])->name('role.save');
        Route::get('edit/{id}', [\App\Http\Controllers\API\RoleApiController::class, 'edit']);
        Route::post('update', [\App\Http\Controllers\API\RoleApiController::class, 'update'])->name('role.update');
        Route::post('delete', [\App\Http\Controllers\API\RoleApiController::class, 'delete'])->name('role.delete');
    });


    Route::group(['prefix' => 'media'], function () {
        Route::get('/', [\App\Http\Controllers\API\MediaApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\MediaApiController::class, 'save'])->name('media.save');
        Route::post('delete', [\App\Http\Controllers\API\MediaApiController::class, 'delete'])->name('media.delete');
        Route::post('multiple_delete', [\App\Http\Controllers\API\MediaApiController::class, 'multipleDelete'])->name('media.multiple_delete');
    });

    Route::group(['prefix' => 'seller_wallet_transactions'], function () {
        Route::get('/', [\App\Http\Controllers\API\SellerWalletTransactionsApiController::class, 'getSellerWalletTransactions']);
        Route::post('save', [\App\Http\Controllers\API\SellerWalletTransactionsApiController::class, 'save'])->name('seller_wallet_transactions.save');

    });

    Route::group(['prefix' => 'shipping_methods'], function () {
        Route::get('/', [\App\Http\Controllers\API\ShippingMethodsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\ShippingMethodsApiController::class, 'save'])->name('shipping_methods.save');
    });

    Route::group(['prefix' => 'shiprocket'], function () {
    Route::get('test-connection', [\App\Http\Controllers\API\ShiprocketApiController::class, 'testConnection']);
    Route::post('create-order', [\App\Http\Controllers\API\ShiprocketApiController::class, 'createOrder']);
    Route::get('get-order', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getOrder']);
    Route::post('cancel-order', [\App\Http\Controllers\API\ShiprocketApiController::class, 'cancelOrder']);
    Route::post('refresh-status', [\App\Http\Controllers\API\ShiprocketApiController::class, 'refreshStatus']);
    Route::post('check-serviceability', [\App\Http\Controllers\API\ShiprocketApiController::class, 'checkServiceability']);
    Route::get('courier-list', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getCourierList']);
    Route::post('assign-courier', [\App\Http\Controllers\API\ShiprocketApiController::class, 'assignCourier']);
    Route::post('generate-pickup', [\App\Http\Controllers\API\ShiprocketApiController::class, 'generatePickup']);
            Route::post('track-shipment', [\App\Http\Controllers\API\ShiprocketApiController::class, 'trackShipment']);
        Route::post('track-order', [\App\Http\Controllers\API\ShiprocketApiController::class, 'trackByOrderId']);
        Route::post('order-details', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getOrderDetails']);
    Route::get('shipping-rates', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getShippingRates']);
    Route::get('pickup-locations', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getPickupLocations']);
    Route::get('location-from-coordinates', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getLocationFromCoordinates']);
    Route::post('create-pickup-location', [\App\Http\Controllers\API\ShiprocketApiController::class, 'createPickupLocation']);
    Route::post('get-manifest', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getManifest']);
    Route::get('bulk-orders', [\App\Http\Controllers\API\ShiprocketApiController::class, 'getBulkOrders']);
            Route::post('download-label', [\App\Http\Controllers\API\ShiprocketApiController::class, 'downloadLabel']);
    Route::post('webhook', [\App\Http\Controllers\API\ShiprocketApiController::class, 'webhook']);
});

// Settings API routes
Route::group(['prefix' => 'settings'], function () {
    Route::get('shiprocket', [\App\Http\Controllers\API\SettingsApiController::class, 'getShiprocketSettings']);
    Route::post('shiprocket', [\App\Http\Controllers\API\SettingsApiController::class, 'saveShiprocketSettings']);
});







    // User Order API Routes - Removed unused ShiprocketOrderApiController

    Route::group(['prefix' => 'newsletter'], function () {
        Route::get('/', [\App\Http\Controllers\API\NewsletterApiController::class, 'index']);
    });

    Route::group(['prefix' => 'seller_commissions'], function () {
        Route::get('/', [\App\Http\Controllers\API\SellerCommissionsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\SellerCommissionsApiController::class, 'save'])->name('seller_commissions.save');
        Route::get('edit/{id}', [\App\Http\Controllers\API\SellerCommissionsApiController::class, 'edit']);
        Route::post('update', [\App\Http\Controllers\API\SellerCommissionsApiController::class, 'update'])->name('seller_commissions.update');
        Route::post('delete', [\App\Http\Controllers\API\SellerCommissionsApiController::class, 'delete'])->name('seller_commissions.delete');
        Route::get('formData/{id}', [\App\Http\Controllers\API\SellerCommissionsApiController::class, 'formData']);
    });

    Route::group(['prefix' => 'seller_earnings'], function () {
        Route::get('dashboard', [\App\Http\Controllers\API\SellerEarningsApiController::class, 'getEarningsDashboard'])->name('seller_earnings.dashboard');
        Route::get('export', [\App\Http\Controllers\API\SellerEarningsApiController::class, 'exportEarnings'])->name('seller_earnings.export');
    });
    // Route::get('countries', [\App\Http\Controllers\API\CountryApiController::class, 'index']);
    Route::group(['prefix' => 'cities'], function () {
        Route::get('/', [\App\Http\Controllers\API\CityApiController::class, 'getCities']);
        Route::post('save', [\App\Http\Controllers\API\CityApiController::class, 'save'])->name('cities.save');
        Route::post('save_boundary', [\App\Http\Controllers\API\CityApiController::class, 'save_boundary'])->name('cities.save_boundary');
        Route::get('edit/{id}', [\App\Http\Controllers\API\CityApiController::class, 'edit']);
        Route::post('update', [\App\Http\Controllers\API\CityApiController::class, 'update'])->name('cities.update');
        Route::post('delete', [\App\Http\Controllers\API\CityApiController::class, 'delete'])->name('cities.delete');
    });

    Route::group(['prefix' => 'faqs'], function () {
        Route::get('/', [\App\Http\Controllers\API\FaqsApiController::class, 'index']);
        Route::post('save', [\App\Http\Controllers\API\FaqsApiController::class, 'save'])->name('faqs.save');
        Route::post('update', [\App\Http\Controllers\API\FaqsApiController::class, 'update'])->name('faqs.update');
        Route::post('delete', [\App\Http\Controllers\API\FaqsApiController::class, 'delete'])->name('faqs.delete');
    });


    Route::group(['prefix' => 'languages'], function () {
        Route::get('/', [\App\Http\Controllers\API\LanguageApiController::class, 'index']);
        Route::get('supported_languages', [\App\Http\Controllers\API\LanguageApiController::class, 'getSupportedLanguages']);
        Route::post('save', [\App\Http\Controllers\API\LanguageApiController::class, 'save'])->name('languages.save');
        Route::post('update', [\App\Http\Controllers\API\LanguageApiController::class, 'update'])->name('languages.update');
        Route::post('delete', [\App\Http\Controllers\API\LanguageApiController::class, 'delete'])->name('languages.delete');
    });

    Route::group(['prefix' => 'countries'], function () {
        Route::get('/', [\App\Http\Controllers\API\CountryApiController::class, 'index']);
        Route::get('/active', [\App\Http\Controllers\API\CountryApiController::class, 'active']);
        Route::post('save', [\App\Http\Controllers\API\CountryApiController::class, 'save'])->name('countries.save');
        Route::post('update', [\App\Http\Controllers\API\CountryApiController::class, 'update'])->name('countries.update');
        Route::post('delete', [\App\Http\Controllers\API\CountryApiController::class, 'delete'])->name('countries.delete');
    });


    Route::group(['prefix' => 'panel_notification'], function () {
        Route::get('/', [\App\Http\Controllers\API\NotificationPanelApiController::class, 'getNotifications']);
    });

    /*Seller*/
    /***********************************************************************************************/

    Route::group(['prefix' => 'seller'], function () { 
        /*Dashboard*/
        Route::get('dashboard', [\App\Http\Controllers\SellerController::class, 'index']);
        Route::get('get_products', [\App\Http\Controllers\API\ProductApiController::class, 'getProducts_sellerapp']);
        Route::get('selected-categories', [\App\Http\Controllers\SellerController::class, 'getSelectedSellerCategories']);
        Route::get('products/product_info', [\App\Http\Controllers\SellerController::class, 'getProducts']);
        Route::get('products/unlimited-stock', [\App\Http\Controllers\SellerController::class, 'getUnlimitedStockProducts']);
        Route::get('orders/weekly_sales', [\App\Http\Controllers\SellerController::class, 'getWeeklySales']);
        Route::get('/seller_categories', [\App\Http\Controllers\API\CategoryApiController::class, 'getCategories']);
        Route::get('categories/product_count', [\App\Http\Controllers\SellerController::class, 'countProductCategoryWise']);
        Route::get('orders', [\App\Http\Controllers\SellerController::class, 'getOrders']);
        Route::get('orders-earnings-by-date', [\App\Http\Controllers\SellerController::class, 'getOrdersAndEarningsByDate']);

        Route::get('order_by_id', [\App\Http\Controllers\SellerController::class, 'getOrder']);

        Route::post('update_status', [\App\Http\Controllers\API\OrdersApiController::class, 'updateStatus'])->name('seller.update_status');
        Route::post('assign_delivery_boy', [\App\Http\Controllers\API\OrdersApiController::class, 'assignDeliveryBoy'])->name('seller.assign_delivery_boy');
        Route::post('orders/delivery-boy-live-location', [\App\Http\Controllers\API\OrdersApiController::class, 'getDeliveryBoyLiveLocation'])->name('seller.delivery-boy-live-location');
        Route::get('orders/{order_id}/track-delivery-boy', [\App\Http\Controllers\API\OrdersApiController::class, 'trackDeliveryBoyLocation'])->name('seller.track-delivery-boy');
        Route::post('products/update-stock', [\App\Http\Controllers\SellerController::class, 'updateStock'])->name('seller.update-stock');
        Route::get('store-status', [\App\Http\Controllers\SellerController::class, 'getStoreStatus'])->name('seller.store-status');
        Route::post('toggle-store-status', [\App\Http\Controllers\SellerController::class, 'toggleStoreStatus'])->name('seller.toggle-store-status');

        // Support Tickets Routes
        Route::group(['prefix' => 'support-tickets'], function () {
            Route::get('categories', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getCategories']);
            Route::get('categories/main', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getMainCategories']);
            Route::get('categories/{parentId}/subcategories', [\App\Http\Controllers\SupportTicketCategoryController::class, 'getSubcategories']);
            Route::get('/', [\App\Http\Controllers\SellerSupportTicketController::class, 'getSellerTickets']);
            Route::get('all', [\App\Http\Controllers\SellerSupportTicketController::class, 'getAllSellerTickets']);
            Route::get('status/{status}', [\App\Http\Controllers\SellerSupportTicketController::class, 'getSellerTicketsByStatus']);
            Route::post('create', [\App\Http\Controllers\SellerSupportTicketController::class, 'createTicket']);
            Route::get('{id}', [\App\Http\Controllers\SellerSupportTicketController::class, 'getTicketDetails'])->whereNumber('id');
        });

        Route::group(['prefix' => 'order-modifications'], function () {
            Route::get('/', [\App\Http\Controllers\OrderModificationController::class, 'getModifications']);
            Route::get('{id}', [\App\Http\Controllers\OrderModificationController::class, 'getModification'])->whereNumber('id');
            Route::post('create', [\App\Http\Controllers\OrderModificationController::class, 'store']);
        });

        Route::get('order_statuses', [\App\Http\Controllers\SellerController::class, 'getOrderStatus']);
        //Route::get('categories', [\App\Http\Controllers\SellerController::class, 'getCategories']);
        Route::get('return_requests', [\App\Http\Controllers\SellerController::class, 'getReturnRequests']);
        
        // Seller Ratings (Seller can view their own ratings)
        Route::get('ratings', [\App\Http\Controllers\API\SellerRatingApiController::class, 'getMyRatings'])->name('seller.ratings');
        
        // Return Request APIs
        Route::group(['prefix' => 'return-requests'], function () {
            Route::get('/', [\App\Http\Controllers\ReturnRequestApiController::class, 'getReturnRequests']);
            Route::post('details', [\App\Http\Controllers\ReturnRequestApiController::class, 'getReturnRequestDetails']);
            Route::post('accept', [\App\Http\Controllers\ReturnRequestApiController::class, 'acceptReturnRequest']);
            Route::post('reject', [\App\Http\Controllers\ReturnRequestApiController::class, 'rejectReturnRequest']);
        });

        //from seller_side cancel order  
        Route::get('cancel-order', [\App\Http\Controllers\SellerController::class, 'getCancelOrder']);     

        Route::get('product_sales_reports', [\App\Http\Controllers\SellerController::class, 'getProductSalesReport']);
        Route::get('sales_reports', [\App\Http\Controllers\SellerController::class, 'getSalesReport']);
        Route::get('settings', [\App\Http\Controllers\SellerController::class, 'getSettings']);
        Route::get('delivery_boys', [\App\Http\Controllers\SellerController::class, 'getDeliveryBoys']);

        Route::get('main_categories', [\App\Http\Controllers\SellerController::class, 'getMainCategories']);
        Route::get('seller_categories', [\App\Http\Controllers\API\CategoryApiController::class, 'getSellerCategories']);
        //Route::get('cities', [\App\Http\Controllers\SellerController::class, 'getCities']);
        Route::get('city', [\App\Http\Controllers\API\Customer\BasicApiController::class, 'getCity']);
        
        Route::get('countries', [\App\Http\Controllers\API\CountryApiController::class, 'getCountries']);


        Route::group(['prefix' => 'brands'], function () {
            Route::get('/', [\App\Http\Controllers\API\BrandsApiController::class, 'getBrands']);
            Route::post('save', [\App\Http\Controllers\API\BrandsApiController::class, 'save'])->name('brands.save');
            Route::post('update', [\App\Http\Controllers\API\BrandsApiController::class, 'update'])->name('brands.update');
            Route::post('delete', [\App\Http\Controllers\API\BrandsApiController::class, 'delete'])->name('brands.delete');
        });

        Route::group(['prefix' => 'units'], function () {
            Route::get('/', [\App\Http\Controllers\API\UnitApiController::class, 'getUnits']);
            Route::post('save', [\App\Http\Controllers\API\UnitApiController::class, 'save'])->name('units.save');
            Route::post('update', [\App\Http\Controllers\API\UnitApiController::class, 'update'])->name('units.update');
            Route::post('delete', [\App\Http\Controllers\API\UnitApiController::class, 'delete'])->name('units.delete');
        });
        
         Route::group(['prefix' => 'taxes'], function () {
            Route::get('/', [\App\Http\Controllers\API\TaxesApiController::class, 'getTaxes']);
            Route::post('save', [\App\Http\Controllers\API\TaxesApiController::class, 'save'])->name('taxes.save');
            Route::post('update', [\App\Http\Controllers\API\TaxesApiController::class, 'update'])->name('taxes.update');
            Route::post('delete', [\App\Http\Controllers\API\TaxesApiController::class, 'delete'])->name('taxes.delete');
        });

        Route::group(['prefix' => 'delivery-charges'], function () {
            Route::post('calculate', [\App\Http\Controllers\API\Customer\DeliveryChargeApiController::class, 'calculateDeliveryCharges']);
            Route::post('preview', [\App\Http\Controllers\API\Customer\DeliveryChargeApiController::class, 'getDeliveryChargePreview']);
            Route::get('zones', [\App\Http\Controllers\API\Customer\DeliveryChargeApiController::class, 'getDeliveryZones']);
            Route::get('config', [\App\Http\Controllers\API\Customer\DeliveryChargeApiController::class, 'getDeliveryChargeConfig']);
            Route::post('validate-address', [\App\Http\Controllers\API\Customer\DeliveryChargeApiController::class, 'validateDeliveryAddress']);
            Route::post('breakdown', [\App\Http\Controllers\API\Customer\DeliveryChargeApiController::class, 'getDeliveryChargeBreakdown']);
        });



        Route::group(['prefix' => 'mail_settings'], function () {
            Route::get('/', [\App\Http\Controllers\API\MailSettingsApiController::class, 'index']);
            Route::post('save', [\App\Http\Controllers\API\MailSettingsApiController::class, 'save'])->name('seller.mail_settings.save');
        });

        Route::group(['prefix' => 'products'], function () {
            Route::get('/', [\App\Http\Controllers\API\ProductApiController::class, 'getProducts']);
            Route::get('active', [\App\Http\Controllers\API\ProductApiController::class, 'getActiveProducts']);
            Route::get('/product_by_id', [\App\Http\Controllers\API\ProductApiController::class, 'getProduct']);
            Route::post('save', [\App\Http\Controllers\API\ProductApiController::class, 'save'])->name('products.save');
            Route::get('edit/{id}', [\App\Http\Controllers\API\ProductApiController::class, 'edit']);
            Route::post('update', [\App\Http\Controllers\API\ProductApiController::class, 'update'])->name('products.update');
            Route::post('delete', [\App\Http\Controllers\API\ProductApiController::class, 'delete'])->name('products.delete');
            Route::post('multiple_delete', [\App\Http\Controllers\API\ProductApiController::class, 'multipleDelete'])->name('products.multiple_delete');
            Route::get('/brands', [\App\Http\Controllers\API\BrandsApiController::class, 'index']);
            Route::get('/taxes', [\App\Http\Controllers\API\TaxesApiController::class, 'index']); 
            Route::get('ratings_list', [\App\Http\Controllers\API\Customer\ProductApiController::class, 'productRatingsList']);
            Route::get('/tags', [\App\Http\Controllers\API\TagsApiController::class, 'search']);
            Route::post('bulk_upload', [\App\Http\Controllers\API\ProductApiController::class, 'bulkUpload'])->name('products.bulk_upload');
            Route::get('download_product_data_excel', [\App\Http\Controllers\API\ProductApiController::class, 'downloadProductDataExcel']);
            Route::post('bulk_update', [\App\Http\Controllers\API\ProductApiController::class, 'bulkUpdate'])->name('products.bulk_update');
            Route::get('get_product_variants', [\App\Http\Controllers\API\ProductApiController::class, 'getProductVariants']);
            Route::post('update_variant_stock', [\App\Http\Controllers\API\ProductApiController::class, 'updateVariantStock']);
        });
        Route::get('/seller_wallet_transactions', [\App\Http\Controllers\API\SellerWalletTransactionsApiController::class, 'getSellerWalletTransactions']);
        Route::get('/delete_seller_account', [\App\Http\Controllers\API\Customer\BasicApiController::class, 'deleteSellerAccount'])->name('seller.delete_seller_account');
        Route::group(['prefix' => 'withdrawal_requests'], function () {
            Route::get('/', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'index']);
            Route::post('update', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'update'])->name('withdrawal_requests.update');
            Route::post('delete', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'delete'])->name('withdrawal_requests.delete');
    
            Route::post('/add', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'addWithdrawalRequests']);
            Route::get('get', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'getWithdrawalRequests']);
            Route::get('get_balance', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'getBalance']);
        });

    });


    /*delivery_boy*/
    /***********************************************************************************************/

    Route::group(['prefix' => 'delivery_boy'], function () {
        Route::get('dashboard', [\App\Http\Controllers\DeliveryBoyController::class, 'index']);
        Route::get('orders', [\App\Http\Controllers\DeliveryBoyController::class, 'getOrders']);
        Route::get('order_by_id', [\App\Http\Controllers\DeliveryBoyController::class, 'getOrder']);
        Route::post('update_status', [\App\Http\Controllers\API\OrdersApiController::class, 'updateStatus'])->name('delivery_boy.update_status');
        Route::get('order_statuses', [\App\Http\Controllers\DeliveryBoyController::class, 'getOrderStatus']);
        
        // Delivery Boy Gigs Booking API (for mobile app)
        Route::group(['prefix' => 'delivery_boy_gigs_booking'], function () {
            Route::get('available', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'getAvailableGigs']);
            Route::post('book', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'bookGig']);
            Route::get('my-bookings', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'getMyBookings']);
            Route::post('cancel', [\App\Http\Controllers\API\DeliveryBoyGigsBookingApiController::class, 'cancelBooking']);
        });

        Route::get('cash_collection', [\App\Http\Controllers\DeliveryBoyController::class, 'getCashCollection']);
        Route::get('fund_transfers', [\App\Http\Controllers\DeliveryBoyController::class, 'getFundTransfers']);

        Route::get('product_sales_reports', [\App\Http\Controllers\DeliveryBoyController::class, 'getProductSalesReport']);
        Route::get('sales_reports', [\App\Http\Controllers\DeliveryBoyController::class, 'getSalesReport']);
        Route::get('settings', [\App\Http\Controllers\DeliveryBoyController::class, 'getSettings']);
        Route::get('city', [\App\Http\Controllers\API\Customer\BasicApiController::class, 'getCity']);
        
        // Notifications
        Route::get('notifications', [\App\Http\Controllers\DeliveryBoyController::class, 'getNotifications']);
        Route::post('notifications/mark-as-read', [\App\Http\Controllers\DeliveryBoyController::class, 'markNotificationAsRead']);

        Route::group(['prefix' => 'mail_settings'], function () {
            Route::get('/', [\App\Http\Controllers\API\MailSettingsApiController::class, 'index']);
            Route::post('save', [\App\Http\Controllers\API\MailSettingsApiController::class, 'save'])->name('delivery_boy.mail_settings.save');
        });
        Route::get('/delete_delivery_boy_account', [\App\Http\Controllers\API\Customer\BasicApiController::class, 'deleteDeliveryBoyAccount'])->name('delivery_boy.delete_delivery_boy_account');;

        Route::group(['prefix' => 'withdrawal_requests'], function () {
            Route::get('/', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'index']);
            Route::post('/add', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'addWithdrawalRequests']);
            Route::get('get', [\App\Http\Controllers\API\WithdrawalRequestsApiController::class, 'getWithdrawalRequests']);
        });
        Route::post('manage_live_tracking', [\App\Http\Controllers\DeliveryBoyController::class, 'manageLiveTracking'])->name('delivery_boy.manage_live_tracking');
        
        // Seller Rating API (Delivery Boy can rate seller)
        Route::group(['prefix' => 'seller_ratings'], function () {
            Route::post('save', [\App\Http\Controllers\API\SellerRatingApiController::class, 'save'])->name('delivery_boy.seller_rating.save');
            Route::get('get', [\App\Http\Controllers\API\SellerRatingApiController::class, 'getRating'])->name('delivery_boy.seller_rating.get');
            Route::get('list', [\App\Http\Controllers\API\SellerRatingApiController::class, 'getRatings'])->name('delivery_boy.seller_rating.list');
        });
        
        // Customer Rating API (Delivery Boy can rate customer)
        Route::group(['prefix' => 'customer_ratings'], function () {
            Route::post('save', [\App\Http\Controllers\API\CustomerRatingApiController::class, 'save'])->name('delivery_boy.customer_rating.save');
            Route::get('get', [\App\Http\Controllers\API\CustomerRatingApiController::class, 'getRating'])->name('delivery_boy.customer_rating.get');
            Route::get('list', [\App\Http\Controllers\API\CustomerRatingApiController::class, 'getRatings'])->name('delivery_boy.customer_rating.list');
        });
    });

    Route::get('set_seller_wallet_transaction', [\App\Http\Controllers\Controller::class, 'setSellerWalletTransaction']);
    //Route::get('database_backup', [App\Http\Controllers\DatabaseBackupController::class, 'download'])->name('database_backup.download');
    Route::get('database_backup_download', [App\Http\Controllers\DatabaseBackupController::class, 'download_db_backup'])->name('database_backup_download.download_db_backup');
});