<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Helpers\FirebaseHelper;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FirebaseApiController extends Controller
{
    public function index()
    {
        $firebase = CommonHelper::getFirebaseKeys();
        return CommonHelper::responseWithData($firebase);
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'apiKey' => 'required',
            'authDomain' => 'required',
            'projectId' => 'required',
            'storageBucket' => 'required',
            'messagingSenderId' => 'required',
            'appId' => 'required',
            'measurementId' => 'required',
            'jsonFile' => $request->hasFile('jsonFile')?'mimes:json':'',
        ]);
        if ($validator->fails()) {

            ///dd($validator->errors()->all());

            return CommonHelper::responseError($validator->errors()->first());
        }

        if($request->hasFile('jsonFile'))
        {
            $file = $request->file('jsonFile');
            if( $file == false ) {
                return CommonHelper::responseError("Error in opening file");
            }
            // $fileName = $file->getClientOriginalName();
            $fileName = $file->getRealPath();
            $data = file_get_contents($fileName);
            $value = json_decode($data, true);
            $jsonFileValue = json_encode($value);
            file_put_contents(base_path('config/firebase.json'), $jsonFileValue);
        }

        foreach ($request->all() as $key => $value){
            $value = $value ?? " ";
            $setting = Setting::where('variable', $key)->first();
            if ($setting) {
                $setting->variable = $key;
                $setting->value = ($key=='jsonFile' && isset($jsonFileValue)) ? $jsonFileValue : $value;
                $setting->save();
            } else {
                $setting = new Setting();
                $setting->variable = $key;
                $setting->value = ($key=='jsonFile' && isset($jsonFileValue)) ? $jsonFileValue : $value;
                $setting->save();
            }
        }
        return CommonHelper::responseSuccess("Firebase Settings Saved Successfully!");
    }

    public function firebaseMessagingJsCode(){

        $apiKey = \App\Models\Setting::get_value('apiKey') ?? "";
        $projectId = \App\Models\Setting::get_value('projectId') ?? "";
        $messagingSenderId = \App\Models\Setting::get_value('messagingSenderId') ?? "";
        $appId = \App\Models\Setting::get_value('appId') ?? "";

        $jsCode = 'importScripts("https://www.gstatic.com/firebasejs/8.3.2/firebase-app.js");
             importScripts("https://www.gstatic.com/firebasejs/8.3.2/firebase-messaging.js");
                firebase.initializeApp({
                    apiKey: '.$apiKey.',
                    projectId: '.$projectId.',
                    messagingSenderId: '.$messagingSenderId.',
                    appId: '.$appId.',
                });
            const messaging = firebase.messaging();
            messaging.setBackgroundMessageHandler(function (payload) {
                const notification = payload.data;
                const title = notification.title;
                const options = {
                    body: notification.body,
                    icon: notification.icon,
                };
                return self.registration.showNotification(title, options);
                //return self.registration.showNotification(title,{body,icon});
            });';
        echo $jsCode;
    }

    public function testNotification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fcm_token' => 'required|string',
            'platform' => 'required|in:android,ios,web',
            'title' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $fcmToken = $request->fcm_token;
            $platform = $request->platform;
            $title = $request->title ?? 'Test Notification';
            $message = $request->message ?? 'This is a test notification from Firebase!';

            // Create FCM message - All values must be strings for Firebase
            $fcmMsg = [
                'title' => (string)$title,
                'body' => (string)$message,
                'type' => 'test',
                'type_id' => '0',
                'image' => '',
                'sound' => 'default'
            ];

            $notification = [
                'title' => $title,
                'body' => $message,
                'icon' => Setting::get_value('logo') ? asset('storage/' . Setting::get_value('logo')) : '',
            ];

            // Send notification
            FirebaseHelper::send($platform, $fcmToken, $fcmMsg, $notification);

            return CommonHelper::responseSuccess("Test notification sent successfully to $platform device!");

        } catch (\Exception $e) {
            Log::error("Test notification error: " . $e->getMessage());
            return CommonHelper::responseError("Failed to send test notification: " . $e->getMessage());
        }
    }
}
