<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API Cache Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for API caching settings.
    | All cache durations are in seconds.
    |
    */

    'durations' => [
        'products' => env('API_CACHE_PRODUCTS_DURATION', 300), // 5 minutes
        'categories' => env('API_CACHE_CATEGORIES_DURATION', 600), // 10 minutes
        'cart' => env('API_CACHE_CART_DURATION', 120), // 2 minutes
        'wishlist' => env('API_CACHE_WISHLIST_DURATION', 300), // 5 minutes
        'settings' => env('API_CACHE_SETTINGS_DURATION', 3600), // 1 hour
        'sliders' => env('API_CACHE_SLIDERS_DURATION', 3600), // 1 hour
        'offers' => env('API_CACHE_OFFERS_DURATION', 3600), // 1 hour
        'shop_data' => env('API_CACHE_SHOP_DATA_DURATION', 300), // 5 minutes
        'tags' => env('API_CACHE_TAGS_DURATION', 1800), // 30 minutes
        'sellers' => env('API_CACHE_SELLERS_DURATION', 900), // 15 minutes
    ],

    'enabled' => env('API_CACHE_ENABLED', true),

    'prefix' => env('API_CACHE_PREFIX', 'api_'),

    /*
    |--------------------------------------------------------------------------
    | Cache Clearing Settings
    |--------------------------------------------------------------------------
    |
    | Settings for automatic cache clearing
    |
    */

    'auto_clear' => [
        'on_product_update' => env('API_CACHE_CLEAR_ON_PRODUCT_UPDATE', true),
        'on_category_update' => env('API_CACHE_CLEAR_ON_CATEGORY_UPDATE', true),
        'on_cart_modification' => env('API_CACHE_CLEAR_ON_CART_MODIFICATION', true),
        'on_wishlist_modification' => env('API_CACHE_CLEAR_ON_WISHLIST_MODIFICATION', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Browser Cache Headers
    |--------------------------------------------------------------------------
    |
    | Cache headers for browser caching
    |
    */

    'browser_cache' => [
        'products' => env('API_BROWSER_CACHE_PRODUCTS', 300),
        'categories' => env('API_BROWSER_CACHE_CATEGORIES', 600),
        'cart' => env('API_BROWSER_CACHE_CART', 120),
        'wishlist' => env('API_BROWSER_CACHE_WISHLIST', 300),
        'settings' => env('API_BROWSER_CACHE_SETTINGS', 3600),
        'sliders' => env('API_BROWSER_CACHE_SLIDERS', 3600),
        'offers' => env('API_BROWSER_CACHE_OFFERS', 3600),
        'tags' => env('API_BROWSER_CACHE_TAGS', 1800),
        'sellers' => env('API_BROWSER_CACHE_SELLERS', 900),
    ],
];
