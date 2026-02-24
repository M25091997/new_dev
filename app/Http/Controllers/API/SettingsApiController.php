<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use App\Helpers\CommonHelper;
use Illuminate\Support\Facades\Log;

class SettingsApiController extends Controller
{
    /**
     * Get Shiprocket settings
     */
    public function getShiprocketSettings()
    {
        try {
            $setting = Setting::where('variable', 'shiprocket')->first();
            
            if (!$setting) {
                return CommonHelper::responseSuccessWithData('Shiprocket settings not found', [
                    'shiprocket_email' => '',
                    'shiprocket_password' => '',
                    'shiprocket' => false
                ]);
            }

            $data = json_decode($setting->value, true) ?: [];
            
            return CommonHelper::responseSuccessWithData('Shiprocket settings retrieved successfully', $data);
        } catch (\Exception $e) {
            Log::error('Error getting Shiprocket settings: ' . $e->getMessage());
            return CommonHelper::responseError('Failed to get Shiprocket settings');
        }
    }

    /**
     * Save Shiprocket settings
     */
    public function saveShiprocketSettings(Request $request)
    {
        try {
            $request->validate([
                'shiprocket_email' => 'required|email',
                'shiprocket_password' => 'required|string|min:1',
                'shiprocket' => 'boolean'
            ]);

            $data = [
                'shiprocket_email' => $request->shiprocket_email,
                'shiprocket_password' => $request->shiprocket_password,
                'shiprocket' => $request->shiprocket ? 1 : 0
            ];

            Setting::updateOrCreate(
                ['variable' => 'shiprocket'],
                ['value' => json_encode($data)]
            );

            return CommonHelper::responseSuccess('Shiprocket settings saved successfully');
        } catch (\Exception $e) {
            Log::error('Error saving Shiprocket settings: ' . $e->getMessage());
            return CommonHelper::responseError('Failed to save Shiprocket settings: ' . $e->getMessage());
        }
    }
}
