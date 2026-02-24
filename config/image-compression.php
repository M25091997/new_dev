<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Image Compression Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for the image compression system.
    | You can modify these settings according to your needs.
    |
    */

    // Default compression quality for WebP (1-100)
    'webp_quality' => env('IMAGE_WEBP_QUALITY', 85),

    // Default maximum dimensions
    'max_width' => env('IMAGE_MAX_WIDTH', 1920),
    'max_height' => env('IMAGE_MAX_HEIGHT', 1080),

    // Cache settings
    'cache_duration' => env('IMAGE_CACHE_DURATION', 86400), // 24 hours in seconds
    'cache_directory' => env('IMAGE_CACHE_DIRECTORY', 'storage/app/public/converted-images'),

    // Supported image formats
    'supported_formats' => [
        'jpg',
        'jpeg',
        'png',
        'gif'
    ],

    // Enable/disable image compression
    'enabled' => env('IMAGE_COMPRESSION_ENABLED', true),

    // Enable/disable WebP conversion
    'webp_enabled' => env('IMAGE_WEBP_ENABLED', true),

    // Enable/disable automatic resizing
    'auto_resize' => env('IMAGE_AUTO_RESIZE', true),

    // Preserve original aspect ratio
    'preserve_aspect_ratio' => env('IMAGE_PRESERVE_ASPECT_RATIO', true),

    // Enable/disable upscaling (if false, images smaller than max dimensions won't be upscaled)
    'allow_upscaling' => env('IMAGE_ALLOW_UPSCALING', false),

    // PNG transparency settings
    'png_transparency' => env('IMAGE_PNG_TRANSPARENCY', true),

    // GIF animation preservation (if false, only first frame will be processed)
    'preserve_gif_animation' => env('IMAGE_PRESERVE_GIF_ANIMATION', false),

    // Log compression activities
    'log_activities' => env('IMAGE_LOG_ACTIVITIES', true),

    // Compression profiles for different use cases
    'profiles' => [
        'thumbnail' => [
            'quality' => 80,
            'max_width' => 300,
            'max_height' => 300,
        ],
        'medium' => [
            'quality' => 85,
            'max_width' => 800,
            'max_height' => 600,
        ],
        'large' => [
            'quality' => 90,
            'max_width' => 1920,
            'max_height' => 1080,
        ],
        'original' => [
            'quality' => 95,
            'max_width' => 4096,
            'max_height' => 4096,
        ],
    ],

    // Default profile to use when no specific profile is specified
    'default_profile' => env('IMAGE_DEFAULT_PROFILE', 'medium'),

    // Watermark settings (if needed)
    'watermark' => [
        'enabled' => env('IMAGE_WATERMARK_ENABLED', false),
        'image_path' => env('IMAGE_WATERMARK_PATH', null),
        'position' => env('IMAGE_WATERMARK_POSITION', 'bottom-right'), // top-left, top-right, bottom-left, bottom-right, center
        'opacity' => env('IMAGE_WATERMARK_OPACITY', 50), // 0-100
    ],

    // Performance settings
    'performance' => [
        'memory_limit' => env('IMAGE_MEMORY_LIMIT', '256M'),
        'max_execution_time' => env('IMAGE_MAX_EXECUTION_TIME', 30),
        'batch_size' => env('IMAGE_BATCH_SIZE', 10), // For bulk operations
    ],

    // Security settings
    'security' => [
        'allowed_paths' => [
            storage_path('app/public'),
            public_path('images'),
        ],
        'blocked_extensions' => [
            'php',
            'php3',
            'php4',
            'php5',
            'phtml',
            'exe',
            'bat',
            'cmd',
        ],
    ],
];
