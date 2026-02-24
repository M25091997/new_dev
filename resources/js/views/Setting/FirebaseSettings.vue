<template>
    <div>
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>{{ __('firebase_settings') }}</h3> 
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                                <li class="breadcrumb-item active" aria-current="page">{{ __('firebase_settings') }}</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
            <section class="section">
                <form id="api_key_form" method="post" enctype="multipart/form-data" @submit.prevent="saveRecord">
                    <div class="card">
                        <!-- <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="firebase_authentication">{{ __('firebase_authentication') }}<small>[ {{ __('enable') }} / {{ __('disable') }} ] </small></label><br>
                                        <div class='form-check form-switch'>
                                            <input class='form-check-input' id="firebase_authentication" type='checkbox' true-value="1" false-value="0" v-model="firebase.firebase_authentication">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="custom_sms_gateway_otp_based">{{ __('custom_sms_gateway_otp_based') }}<small>[ {{ __('enable') }} / {{ __('disable') }} ] </small></label><br>
                                        <div class='form-check form-switch'>
                                            <input class='form-check-input' id="custom_sms_gateway_otp_based" type='checkbox' true-value="1" false-value="0" v-model="firebase.custom_sms_gateway_otp_based" >
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div> -->

                       
                        <div class="card-body">
                            <div class="row">
                                <h4 class="card-title">{{ __('firebase_setup_keys') }}</h4>
                                <label><span class="text-danger text-xs">*</span> {{ __('required_fields') }}.</label>
                                <div class="divider"><div class="divider-text">{{ __('firebase_setup_keys_form') }}</div></div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="apiKey">{{ __('apikey') }}<span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="apiKey" id="apiKey" v-model="firebase.apiKey" placeholder="Enter api key.">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="authDomain">{{ __('authdomain') }}<span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="authDomain" id="authDomain" v-model="firebase.authDomain" placeholder="Enter aith domain.">
                                    </div>
                                </div>

<!--                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="databaseURL">databaseURL</label>
                                        <input type="text" class="form-control" name="databaseURL" id="databaseURL" v-model="firebase.databaseURL" placeholder="Enter database URL.">
                                    </div>
                                </div>-->

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="projectId">{{ __('projectid') }} <span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="projectId" id="projectId" v-model="firebase.projectId" placeholder="Enter project id.">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="storageBucket">{{ __('storagebucket') }}<span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="storageBucket" id="storageBucket" v-model="firebase.storageBucket" placeholder="Enter storage bucket.">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="messagingSenderId"> {{ __('messagingsenderid') }}<span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="messagingSenderId" id="messagingSenderId" v-model="firebase.messagingSenderId" placeholder="Enter messaging sender id.">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="appId"> {{ __('appid') }}<span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="appId" id="appId" v-model="firebase.appId" placeholder="Enter app id.">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="measurementId">{{ __('measurementid') }}<span class="text-danger text-xs">*</span></label>
                                        <input type="text" class="form-control" name="measurementId" id="measurementId" v-model="firebase.measurementId" placeholder="Enter measurement id.">
                                    </div>
                                </div>



                                <div class="divider">
                                    <div class="divider-text">{{ __('firebase_json_file_upload') }}</div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="jsonFile">{{ __('firebase_json_file') }}</label>
                                        <input type="file" name="jsonFile" id="jsonFile" ref="jsonFile" v-on:change="handleFileUpload" class="form-control" accept=".json"/>
                                    </div>
                                </div>

                            </div>
                            

                        </div>
                        <div class="card-footer">
                            <b-button type="submit" variant="primary" :disabled="isLoading">{{ __('update') }}
                                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                            </b-button>
                        </div>
                    </div>
                </form>

                <!-- Test Notification Section -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h4>Test Firebase Notification</h4>
                        <p class="text-muted mb-0">Send a test notification to verify Firebase setup</p>
                    </div>
                    <div class="card-body">
                        <form @submit.prevent="sendTestNotification">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="test_fcm_token">FCM Token <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="test_fcm_token" 
                                            v-model="testNotification.fcm_token" 
                                            placeholder="Enter FCM token to test" required>
                                        <small class="text-muted">Get FCM token from user_tokens table or mobile app</small>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="test_platform">Platform <span class="text-danger">*</span></label>
                                        <select class="form-control" id="test_platform" 
                                            v-model="testNotification.platform" required>
                                            <option value="">Select Platform</option>
                                            <option value="android">Android</option>
                                            <option value="ios">iOS</option>
                                            <option value="web">Web</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="test_title">Notification Title</label>
                                        <input type="text" class="form-control" id="test_title" 
                                            v-model="testNotification.title" 
                                            placeholder="Test Notification">
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="test_message">Notification Message</label>
                                        <textarea class="form-control" id="test_message" rows="3"
                                            v-model="testNotification.message" 
                                            placeholder="This is a test notification from Firebase!"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <button type="submit" class="btn btn-primary" :disabled="isTestingNotification">
                                    <i class="fa fa-paper-plane"></i> Send Test Notification
                                    <b-spinner v-if="isTestingNotification" small label="Spinning" class="ml-2"></b-spinner>
                                </button>
                                <button type="button" class="btn btn-secondary ml-2" @click="clearTestForm">
                                    <i class="fa fa-times"></i> Clear
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
<script>
import axios from "axios";

export default {
    data: function () {
        return {
            isLoading: false,

            editorConfig: {},
            firebase: {
                apiKey:"",
                authDomain:"",
                databaseURL:"",
                projectId:"",
                storageBucket:"",
                messagingSenderId:"",
                appId:"",
                measurementId:"",
                jsonFile:"",

            },
            record: null,
            isTestingNotification: false,
            testNotification: {
                fcm_token: "",
                platform: "",
                title: "Test Notification",
                message: "This is a test notification from Firebase!"
            }
        }
    },
    created: function () {
        if(this.$isDemo != 1) {
            this.getFirebaseData();
        }
    },
    methods: {
        getFirebaseData() {
            axios.get(this.$apiUrl + '/firebase').then((response) => {
                if(response.data.data) {
                    this.record = response.data.data;
                    this.record.map((item, index) => {
                        if (item.value === '0' || item.value === '1') {
                            this.firebase[item.variable] = (item.value === '0') ? 0 : 1;
                        } else {
                            this.firebase[item.variable] = item.value;
                        }
                    });
                }
            }).catch(error => {
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                }else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError(__('something_went_wrong'));
                }
            });
        },

        handleFileUpload() {
            this.firebase.jsonFile = this.$refs.jsonFile.files[0];
            this.image_url = URL.createObjectURL(this.image);
        },

        saveRecord: function(){
            this.isLoading = true;

            let object = this.firebase;
            let formData = new FormData();
            for (let key in object) {
                formData.append(key, object[key]);
            }

            let url = this.$apiUrl + '/firebase/save';
            let vm = this;

            axios.post(url, formData).then(res => {

                let data = res.data;
                if (data.status === 1) {
                    //this.showSuccess(data.message);
                    this.showMessage("success", data.message);
                    setTimeout(
                        function() {
                            vm.$swal.close();
                            // vm.$router.push({path:'/firebase'}).catch(err => {});
                            vm.$router.push({path:'/firebase-settings'});
                            vm.isLoading = false;
                        }, 100);
                }else{
                    vm.showError(data.message);
                    vm.isLoading = false;
                }


            }).catch(error => {
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                }else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError(__('something_went_wrong'));
                }
                vm.isLoading = true;
            });

        },
        sendTestNotification() {
            if (!this.testNotification.fcm_token || !this.testNotification.platform) {
                this.showError("Please fill in FCM token and platform");
                return;
            }

            this.isTestingNotification = true;
            let vm = this;

            axios.post(this.$apiUrl + '/firebase/test-notification', {
                fcm_token: this.testNotification.fcm_token,
                platform: this.testNotification.platform,
                title: this.testNotification.title || "Test Notification",
                message: this.testNotification.message || "This is a test notification from Firebase!"
            })
            .then(response => {
                vm.isTestingNotification = false;
                if (response.data.status === 1) {
                    vm.showMessage("success", response.data.message);
                } else {
                    vm.showError(response.data.message || "Failed to send test notification");
                }
            })
            .catch(error => {
                vm.isTestingNotification = false;
                let errorMessage = "Failed to send test notification";
                if (error.response && error.response.data && error.response.data.message) {
                    errorMessage = error.response.data.message;
                } else if (error.message) {
                    errorMessage = error.message;
                }
                vm.showError(errorMessage);
            });
        },
        clearTestForm() {
            this.testNotification = {
                fcm_token: "",
                platform: "",
                title: "Test Notification",
                message: "This is a test notification from Firebase!"
            };
        }
    }
}
</script>
