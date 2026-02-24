<?php

namespace App\Traits;

use App\Helpers\ImageCompressorHelper;

trait HasCompressedImage
{
    /**
     * Get compressed image URL for a given field
     * 
     * @param string $field The image field name (e.g., 'image', 'photo', 'banner')
     * @param int $quality WebP quality (1-100)
     * @param int $maxWidth Maximum width
     * @param int $maxHeight Maximum height
     * @return string|null
     */
    public function getCompressedImageUrl($field = 'image', $quality = 85, $maxWidth = 1920, $maxHeight = 1080)
    {
        if (!$this->$field) {
            return null;
        }

        $imagePath = storage_path('app/public/' . $this->$field);
        
        // Try to get compressed WebP version first
        if (file_exists($imagePath)) {
            $compressedUrl = ImageCompressorHelper::compressAndCache($imagePath, $quality, $maxWidth, $maxHeight);
            if ($compressedUrl) {
                return $compressedUrl;
            }
        }
        
        // Fallback to original image
        return asset('storage/' . $this->$field);
    }

    /**
     * Get compressed image URL with custom dimensions
     * 
     * @param string $field The image field name
     * @param int $width Desired width
     * @param int $height Desired height
     * @param int $quality WebP quality
     * @return string|null
     */
    public function getCompressedImageUrlCustom($field = 'image', $width = 800, $height = 600, $quality = 85)
    {
        return $this->getCompressedImageUrl($field, $quality, $width, $height);
    }

    /**
     * Get thumbnail version of image
     * 
     * @param string $field The image field name
     * @return string|null
     */
    public function getThumbnailUrl($field = 'image')
    {
        return $this->getCompressedImageUrl($field, 80, 300, 300);
    }

    /**
     * Get medium size version of image
     * 
     * @param string $field The image field name
     * @return string|null
     */
    public function getMediumImageUrl($field = 'image')
    {
        return $this->getCompressedImageUrl($field, 85, 800, 600);
    }

    /**
     * Get large size version of image
     * 
     * @param string $field The image field name
     * @return string|null
     */
    public function getLargeImageUrl($field = 'image')
    {
        return $this->getCompressedImageUrl($field, 90, 1920, 1080);
    }

    /**
     * Get original image URL (without compression)
     * 
     * @param string $field The image field name
     * @return string|null
     */
    public function getOriginalImageUrl($field = 'image')
    {
        if (!$this->$field) {
            return null;
        }
        
        return asset('storage/' . $this->$field);
    }

    /**
     * Check if image exists
     * 
     * @param string $field The image field name
     * @return bool
     */
    public function hasImage($field = 'image')
    {
        if (!$this->$field) {
            return false;
        }

        $imagePath = storage_path('app/public/' . $this->$field);
        return file_exists($imagePath);
    }

    /**
     * Convert image to WebP without resizing (keep original dimensions)
     * 
     * @param string $field The image field name
     * @param int $quality WebP quality (1-100)
     * @return string|null
     */
    public function convertToWebP($field = 'image', $quality = 85)
    {
        if (!$this->$field) {
            return null;
        }

        $imagePath = storage_path('app/public/' . $this->$field);
        
        if (file_exists($imagePath)) {
            $compressedUrl = ImageCompressorHelper::convertToWebP($imagePath, $quality);
            if ($compressedUrl) {
                return $compressedUrl;
            }
        }
        
        return asset('storage/' . $this->$field);
    }

    /**
     * Get image info
     * 
     * @param string $field The image field name
     * @return array|false
     */
    public function getImageInfo($field = 'image')
    {
        if (!$this->$field) {
            return false;
        }

        $imagePath = storage_path('app/public/' . $this->$field);
        return ImageCompressorHelper::getImageInfo($imagePath);
    }
}
