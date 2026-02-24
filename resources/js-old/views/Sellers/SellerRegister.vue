<template>
    <div class="auth" :style="{ backgroundImage: 'url(' + $panelLoginBackgroundImg + ')' }">
        <div class="login-wrapper">
            <div class="detail-card">
                <div class="auth-logo">
                    <a href="/"
                        style="display: flex; align-items: center; justify-content: flex-start;">
                        <img v-if="$appLogo != ''" :src="$storageUrl + $appLogo" style="height: 70px; width: 70px;"
                            alt='Logo' />
                        <img v-else :src="$baseUrl + '/images/logo.png'" style="height: 70px; width: 70px;"
                            alt='Logo' />
                        <h2 style="margin: 10px;">{{ $appName }}</h2>
                    </a>
                </div>
                <h4>Seller Complete Profile</h4>
                <p class="auth-subtitle text-primary">Please Complete the form to complete your registration</p>
                <form ref="my-form" @submit.prevent="sellerRegister" novalidate>
                    <div class="row">
                        <div class="content">
                            <div class="card-body">
                                <label><span class="text-danger text-xs">*</span> Required fields.</label>

                                <div class="row">
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>User Name <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="name"
                                                placeholder="Enter name.">
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Email <i class="text-danger">*</i></label>
                                            <input type="email" class="form-control" v-model="email"
                                                placeholder="Enter email.">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Mobile <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="mobile"
                                                placeholder="Enter mobile number" inputmode="numeric"
                                                @input="validateMobileNumber">
                                            <span v-if="mobilevalidationError" class="error">{{ mobilevalidationError
                                            }}</span>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Password <i v-if="!id" class="text-danger">*</i></label>
                                            <div class="input-group">
                                                <input :type="showPassword ? 'text' : 'password'" class="form-control"
                                                    v-model="password" placeholder="Enter password.">
                                                <button type="button" v-on:click="showPassword = !showPassword"
                                                    class="btn btn-primary font-bold">
                                                    <i v-if="showPassword" class="fa fa-eye-slash"
                                                        aria-hidden="true"></i>
                                                    <i v-else class="fa fa-eye" aria-hidden="true"></i>
                                                </button>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Confirm Password <i v-if="!id" class="text-danger">*</i></label>
                                            <div class="input-group">
                                                <input :type="showConfirmPassword ? 'text' : 'password'"
                                                    class="form-control" v-model="confirm_password"
                                                    placeholder="Enter confirm password.">
                                                <button type="button"
                                                    v-on:click="showConfirmPassword = !showConfirmPassword"
                                                    class="btn btn-primary font-bold">
                                                    <i v-if="showConfirmPassword" class="fa fa-eye-slash"
                                                        aria-hidden="true"></i>
                                                    <i v-else class="fa fa-eye" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Categories <i class="text-danger">*</i></label>
                                            <Select2 v-model="categories_ids" placeholder="Select Categories"
                                                :options="categories_options" :settings="{ multiple: 'multiple' }" />
                                            <!--                                            :settings="{ multiple: 'multiple',settingOption: value, settingOption: value }"-->

                                        </div>
                                    </div>


                                </div>

                                <div class="row">

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Store Name <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="store_name" required
                                                placeholder="Enter store name.">
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Store URL </label>
                                            <input type="text" class="form-control" v-model="store_url"
                                                placeholder="Enter store URL.">
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="city_name">Your Current City <i class="text-danger">*</i></label>
                                        <input
                                            type="text"
                                            class="form-control"
                                            v-model="city"
                                            id="city_name"
                                            placeholder="Detecting your city..."
                                        >
                                        <button type="button" class="btn btn-primary mt-2" @click="getCurrentLocation">
                                            Detect Location
                                        </button>
                                    </div>



                                    <!-- <div class="col-md-4">
                                        <label for="city_name">Select or Search City <i
                                                class="text-danger">*</i></label>
                                        <multiselect v-model="city" :options="cities" @close="setCityId"
                                            placeholder="Select & Search City" label="name" track-by="name"
                                            id="city_name" required>
                                            <template slot="singleLabel" slot-scope="props">
                                                <span class="option__desc">
                                                    <span class="option__title">{{ props.option.name }}</span>
                                                </span>
                                            </template>
                                            <template slot="option" slot-scope="props">
                                                <div class="option__desc">
                                                    <span class="option__title">{{
                                                        props.option.formatted_address
                                                        }}</span>
                                                </div>
                                            </template>
                                        </multiselect>
                                    </div> -->
                                    
                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>PAN Number <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="pan_number"
                                                placeholder="Enter PAN number." required @input="validatePanNumber">
                                            <span v-if="panValidationError" class="error">{{ panValidationError }}</span>
                                        </div>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>Aadhar Number <i class="text-danger">*</i></label>
                                            <input type="text" required v-model="aadharNumber" placeholder="Enter Aadhar Number"
                                                class="form-control" @input="validateAadharNumber">
                                            <span v-if="aadharValidationError" class="error">{{ aadharValidationError }}</span>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <label>Commission <i class="text-danger">*</i></label>
                                        <select class="form-control" v-model="commission">
                                            <option value="0">0%</option>
                                            <option value="1">1%</option>
                                            <option value="2">2%</option>
                                            <option value="3">3%</option>
                                            <option value="4">4%</option>
                                            <option value="5">5%</option>
                                        </select>
                                        <p v-if="commissionvalidationError" class="error">{{ commissionvalidationError }}</p>
                                    </div>

                                    <div class="form-group col-md-12">
                                        <label>Type</label>
                                        <div class="form-group">
                                            <input type="radio" class="form-check-input" name="type" v-model="type"
                                                value="gst">
                                            <label>GST</label>
                                            <input type="radio" class="form-check-input" name="type" v-model="type"
                                                value="non-gst">
                                            <label>Non-GST</label>
                                        </div>
                                        <!-- GSTIN Input (shown when GST is selected) -->
                                        <div v-if="type === 'gst'" class="form-group">
                                            <div class="row">
                                                <div class="col-md-10">
                                                    <label>GSTIN</label>
                                                    <input type="text" v-model="gstin" placeholder="Enter GSTIN"
                                                        class="form-control">
                                                </div>
                                                <div class="col-md-2 align-self-center">
                                                    <button class="btn btn-primary" type="button" @click="verifyGST"
                                                        :disabled="is_gst_verified || isVerifying">
                                                        <span v-if="isVerifying">Verifying...</span>
                                                        <span v-else-if="is_gst_verified">Verified</span>
                                                        <span v-else>Verify</span>
                                                    </button>

                                                </div>
                                            </div>
                                            <div class="row" v-if="is_gst_verified && dom_gst_details">
                                                <div class="col-12">
                                                    <p class="text-danger font-bold">
                                                        <span v-if="dom_gst_details.activeStatus != ''"> 
                                                            {{ dom_gst_details.trade_name + ',' }} {{
                                                                dom_gst_details.bussiness_address.location }}
                                                        </span>
                                                        <span v-else>
                                                            Your GST Number Is Not Active
                                                        </span> 
                                                    </p>
                                                </div>
                                            </div>
                                        </div>


                                        <!-- Non-GST Inputs (shown when Non-GST is selected) -->
                                        <div v-if="type === 'non-gst'">

                                            <div class="row">
                                                <label class="flex gap-3 ">Enrollment Number / UIN
                                                    <a target="_blank" href="/seller/seller_uin">
                                                        <i class="text-red">
                                                            <svg class="bi text-dark" height="16px" width="16px"
                                                                fill="#b71543" viewBox="0 0 16 16">
                                                                <path
                                                                    d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z">
                                                                </path>
                                                                <path
                                                                    d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533L8.93 6.588zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0z">
                                                                </path>
                                                            </svg>
                                                        </i>
                                                    </a>
                                                </label>
                                                <div class="col-md-10">
                                                    <input type="text" v-model="enrollmentNumber"
                                                        placeholder="Enter Enrollment Number" class="form-control">
                                                </div>

                                            </div>
                                            <br>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label><small>Profile Image <i class="text-danger">*</i></small></label>
                                            <input type="file" class="file-input" ref="file_profile_image"
                                                v-on:change="handleFileProfileImage" required>


                                            <div class="file-input-div bg-gray-100"
                                                @click="$refs.file_profile_image.click()" @drop="dropFileProfileImage"
                                                @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                                <template v-if="proflie_image_name == ''">
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                                <template v-else>
                                                    <label>Selected file name:- {{ proflie_image_name }}</label>
                                                </template>
                                            </div>

                                            <div class="row" v-if="profile_image_url">
                                                <div v-if="isImage(profile_image_url)" class="col-md-2">
                                                    <img class="custom-image" :src="profile_image_url"
                                                        title='Profile Image' alt='Profile Image' />
                                                </div>
                                                <div v-else class="col-md-2 mt-2">
                                                    <a target="_blank" :href="profile_image_url"
                                                        class="badge bg-success"> <i class="fa fa-eye"></i> Profile
                                                        Image</a>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label><small>Aadhar Card Front <i
                                                        class="text-danger">*</i></small></label>


                                            <input type="file" class="file-input" ref="file_national_id_card"
                                                v-on:change="handleFileNationalIdCard" required>

                                            <div class="file-input-div bg-gray-100"
                                                @click="$refs.file_national_id_card.click()"
                                                @drop="dropFileNationalIdCard" @dragover="$dragoverFile"
                                                @dragleave="$dragleaveFile">
                                                <template v-if="national_id_card && national_id_card.name !== ''">
                                                    <label>Selected file name:- {{ national_id_card.name }}</label>
                                                </template>
                                                <template v-else>
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                            </div>

                                            <div class="row" v-if="national_id_card_url">
                                                <div v-if="isImage(national_id_card_url)" class="col-md-2">
                                                    <img class="custom-image" :src="national_id_card_url"
                                                        title='Identity Card' alt='Identity Card' />
                                                </div>
                                                <div v-else class="col-md-2 mt-2">
                                                    <a target="_blank" :href="national_id_card_url"
                                                        class="badge bg-success"> <i class="fa fa-eye"></i>
                                                        Identity Card</a>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label><small>
                                                    Aadhar Card Back <i class="text-danger">*</i>
                                                </small></label>
                                            <input type="file" class="file-input" ref="file_address_proof"
                                                v-on:change="handleFileAddressProof" required>


                                            <div class="file-input-div bg-gray-100"
                                                @click="$refs.file_address_proof.click()" @drop="dropFileAddressProof"
                                                @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                                <template v-if="address_proof_name == ''">
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                                <template v-else>
                                                    <label>Selected file name:- {{ address_proof_name }}</label>
                                                </template>
                                            </div>

                                            <div class="row" v-if="address_proof_url">
                                                <div v-if="isImage(address_proof_url)" class="col-md-2">
                                                    <img class="custom-image" :src="address_proof_url"
                                                        title='Address Proof' alt='Address Proof' />
                                                </div>
                                                <div v-else class="col-md-2 mt-2">
                                                    <a target="_blank" :href="address_proof_url"
                                                        class="badge bg-success"> <i class="fa fa-eye"></i> Address
                                                        Proof</a>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label><small>
                                                    Pan Card <i class="text-danger">*</i>
                                                </small></label>
                                            <input type="file" class="file-input" ref="file_pan_card"
                                                v-on:change="handleFilePanCard" required>


                                            <div class="file-input-div bg-gray-100"
                                                @click="$refs.file_pan_card.click()" @drop="dropFilePanCard"
                                                @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                                <template v-if="pan_card_name == ''">
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                                <template v-else>
                                                    <label>Selected file name:- {{ pan_card_name }}</label>
                                                </template>
                                            </div>

                                            <div class="row" v-if="pan_card_url">
                                                <div v-if="isImage(pan_card_url)" class="col-md-2">
                                                    <img class="custom-image" :src="pan_card_url"
                                                        title='Address Proof' alt='Address Proof' />
                                                </div>
                                                <div v-else class="col-md-2 mt-2">
                                                    <a target="_blank" :href="pan_card_url"
                                                        class="badge bg-success"> <i class="fa fa-eye"></i> Pan Card</a>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">

                                        <label for="logo"><small>Logo</small></label>
                                        <input type="file" id="logo" accept="image/*" class="file-input"
                                            ref="file_store_logo" v-on:change="handleFileStoreLogo">
                                        <!--                                        <input type="file" id="logo" class="file-input" ref="file_store_logo" v-on:change="handleFileStoreLogo" required v-if="!id">
                                            <input type="file" id="logo" class="file-input" ref="file_store_logo" v-on:change="handleFileStoreLogo" v-if="id">-->
                                        <div class="file-input-div bg-gray-100" @click="$refs.file_store_logo.click()"
                                            @drop="dropFileStoreLogo" @dragover="$dragoverFile"
                                            @dragleave="$dragleaveFile">
                                            <template v-if="store_logo && store_logo.name !== ''">
                                                <label>Selected file name:- {{ store_logo.name }}</label>
                                            </template>
                                            <template v-else>
                                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                            </template>
                                        </div>
                                        <div class="row" v-if="store_logo_url">
                                            <div class="col-md-2">
                                                <img class="custom-image" :src="store_logo_url" title='Store Logo'
                                                    alt='Store Logo' />
                                            </div>
                                        </div>
                                        <!--                                        <div class="file-input-div">
                                                                                        <label for="logo" ><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                                                        <label for="logo">{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                                                        <input type="file" id="logo" class="file-input" ref="file_store_logo" v-on:change="handleFileStoreLogo" required v-if="!id">
                                                                                        <input type="file" id="logo" class="file-input" ref="file_store_logo" v-on:change="handleFileStoreLogo" v-if="id">
                                                                                    </div>
                                                                                    <img v-if="store_logo_url" :src="store_logo_url" title='Store Logo' alt='Store Logo' style="max-width:100%"/>-->
                                    </div>
                                    <div class="form-group col-md-12">

                                        <label>Store Description : <i class="text-danger">*</i></label>
                                        <!--                                                <textarea class="form-control" v-model="store_description" placeholder="Enter store description"></textarea>-->
                                        <editor placeholder="Enter store description" v-model="store_description" :init="{
                                            height: 200,
                                            plugins: this.$editorPlugins,
                                            toolbar: this.$editorToolbar,
                                            font_size_formats: this.$editorFont_size_formats,
                                        }" />

                                    </div>
                                </div>
                            </div>



                        </div>
                        <button class="btn btn-primary btn-block btn-lg shadow-lg mt-1">
                            Complete
                            <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                        </button>
                    </div>
                </form>
                <div class="auth-copyright">
                    <!--                    <a href="javascript:void(0)" class="text-primary font-weight-normal"> @ 2022 {{ $appName }}. All Right Reserved</a>-->
                    <a href="javascript:void(0)" class="text-primary font-weight-normal"> {{ $copyrightDetails }}</a>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import axios from 'axios';
import { VuejsDatatableFactory } from "vuejs-datatable";
import Select2 from "v-select2-component";
import Multiselect from "vue-multiselect";
import Editor from "@tinymce/tinymce-vue";

export default {
    components: {
        VuejsDatatableFactory,
        Select2,
        Multiselect,
        'editor': Editor
    },
    delimiters: ['${', '}'], // Avoid Twig conflicts
    data: function () {
        return {
            isLoading: false,
            name: "",
            username: "",
            email: "",
            mobile: "",
            store_url: "",
            password: "",
            showPassword: false,
            confirm_password: "",
            showConfirmPassword: false,
            store_name: "",

            categories_ids: [],

            pan_number: "",

            store_description: "",

            status: 0,
            store_logo: "",
            store_logo_url: "",
            national_id_card: "",
            national_id_card_url: "",
            profile_image: "",
            profile_image_url: "",
            proflie_image_name: "",
            address_proof: "",
            address_proof_url: "",
            address_proof_name: "",
            pan_card: "",
            pan_card_url: "",
            pan_card_name: "",
            categories: [],


            id: null,
            record: null,
            id_card: "",
            proof: "",

            mobilevalidationError: null,
            city: "",
            cities: [],
            city_id: "",

            commission: 0,
            commissionvalidationError: null,

            type: 'gst',  // Default to GST
            is_gst_verified: false,
            isVerifying: false,
            gstin: '',
            gst_details: '',
            enrollmentNumber: '',
            aadharNumber: '',
            dom_gst_details: {
                activeStatus: '',
                leagleName: '',
                trade_name: '',
                address: {}
            },
        };
    },
    created: function () {
        this.getCategories();
        this.getCities();
        this.getSellerCommission();
    },
    mounted() {
        // if(!this.loggedUser){
        //     this.$router.push('/login');
        // }
    },
    computed: {
        categories_options: function () {
            var temp = [];
            this.categories.forEach(category => {
                //Only Main Categories
                if (category.parent_id == 0) {
                    temp.push({ id: category.id, text: category.name })
                }
            });
            return temp;
        },

    },
    methods: {
        getCategories() {
            //this.isLoading = true
            axios.get(this.$sellerApiUrl + '/categories')
                .then((response) => {
                    //this.isLoading = false
                    let data = response.data;
                    this.categories = data.data
                    console.log(this.categories);
                });
        },
        getSellerCommission() {
            //this.isLoading = true
            axios.get(this.$sellerApiUrl + '/seller_commission')
                .then((response) => {
                    let data = response.data;
                    this.commission = data.data.value;
                });
        },

        validateMobileNumber() {
            const mobileNumber = this.mobile;
            if (!/^\d{1,10}$/.test(mobileNumber)) {
                this.mobilevalidationError = "Mobile Number must be maximum 10 digits numbers.";
                this.mobile = null;
            } else {
                this.mobilevalidationError = null;
            }
        },


        validatePanNumber() {
            const panNumber = this.pan_number.toUpperCase(); // Convert to uppercase for consistency
            const panRegex = /^[A-Z]{5}[0-9]{4}[A-Z]{1}$/; // PAN format: 5 letters, 4 digits, 1 letter

            if (!panRegex.test(panNumber)) {
            this.panValidationError = "Invalid PAN Number. Format: 5 letters, 4 digits, 1 letter.";
            } else {
            this.panValidationError = null;
            }
        },


        validateAadharNumber() {
            const aadharNumber = this.aadharNumber;
            if (!/^\d{0,12}$/.test(aadharNumber)) {
            this.aadharValidationError = "Aadhar Number must be 12 digits.";
            this.aadharNumber = aadharNumber.slice(0, 12); // Prevent entering more than 12 digits
            } else if (aadharNumber.length < 12) {
            this.aadharValidationError = "Aadhar Number must be exactly 12 digits.";
            } else {
            this.aadharValidationError = null;
            }
        },

        handleFileStoreLogo() {
            this.store_logo = this.$refs.file_store_logo.files[0];
            this.store_logo_url = URL.createObjectURL(this.store_logo);
        },
        dropFileStoreLogo(event) {
            event.preventDefault();
            this.$refs.file_store_logo.files = event.dataTransfer.files;
            this.handleFileStoreLogo(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },

        handleFileNationalIdCard() {
            this.national_id_card = this.$refs.file_national_id_card.files[0];
            this.national_id_card_url = URL.createObjectURL(this.national_id_card);
        },
        dropFileNationalIdCard(event) {
            event.preventDefault();
            this.$refs.file_national_id_card.files = event.dataTransfer.files;
            this.handleFileNationalIdCard(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },

        handleFileAddressProof() {
            this.address_proof = this.$refs.file_address_proof.files[0];
            this.address_proof_url = URL.createObjectURL(this.address_proof);
            this.address_proof_name = this.address_proof.name;
        },
        dropFileAddressProof(event) {
            event.preventDefault();
            this.$refs.file_address_proof.files = event.dataTransfer.files;
            this.handleFileAddressProof(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        // pan card
        handleFilePanCard() {
            this.pan_card = this.$refs.file_pan_card.files[0];
            this.pan_card_url = URL.createObjectURL(this.pan_card);
            this.pan_card_name = this.pan_card.name;
        },
        dropFilePanCard(event) {
            event.preventDefault();
            this.$refs.file_pan_card.files = event.dataTransfer.files;
            this.handleFilePanCard(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        handleFileProfileImage() {
            this.profile_image = this.$refs.file_profile_image.files[0];
            this.profile_image_url = URL.createObjectURL(this.profile_image);
            this.proflie_image_name = this.profile_image.name;
        },
        dropFileProfileImage(event) {
            event.preventDefault();
            this.$refs.file_profile_image.files = event.dataTransfer.files;
            this.handleFileProfileImage(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        getCities() {
            axios.get(this.$sellerApiUrl + '/cities')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.cities = data.data;
                });
        },
        setCityId() {
            this.city_id = this.city && this.city.id !== undefined ? this.city.id : 0;
        },

        getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;

                        axios
                            .get(`https://nominatim.openstreetmap.org/reverse`, {
                                params: {
                                    lat: latitude,
                                    lon: longitude,
                                    format: "json",
                                },
                            })
                            .then((response) => {
                                const data = response.data;
                                this.city = data.address.city || data.address.town || data.address.village || "Unknown City";
                                this.city_id = this.city; // Assuming city_id is the city name for now
                            })
                            .catch((error) => {
                                console.error("Error fetching location details:", error);
                                alert("Unable to fetch city details. Please try again.");
                            });
                    },
                    (error) => {
                        console.error("Error getting location:", error);
                        alert("Unable to detect location. Please enable location services and try again.");
                    }
                );
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        },

        verifyGST() {
            if (!this.gstin) {
                alert("Please Enter The Gst Number.");
                return;
            }

            this.isVerifying = true;  // Set verifying flag to true when verification starts
            this.isLoading = true;  // Show loading spinner on "Complete" button

            // Simulate GST verification process with Axios
            axios.post('/api/gst-verification/create-task', {
                "gst_number": this.gstin
            })
                .then((res) => {
                    res = res.data;
                    if (res.status === 'success') {
                        let request_id = res.data.request_id;

                        const pollGSTStatus = () => {
                            axios.post('/api/gst-verification/get-task', {
                                "request_id": request_id
                            })
                                .then((res2) => {
                                    res2 = res2.data;

                                    if (res2.status === 'success') {
                                        res2 = res2.data[0];

                                        // If verification is completed
                                        if (res2.status === 'completed') {
                                            this.gstDetails = res2;
                                            console.log(res2,res2.result.source_output);
                                            if (res2.result.source_output) {
                                                let result = res2.result.source_output;
                                                this.dom_gst_details.activeStatus = result.gstin_status;
                                                this.dom_gst_details.leagleName = result.legal_name;
                                                this.dom_gst_details.trade_name = result.trade_name;
                                                this.dom_gst_details.bussiness_address = {
                                                    "district": result.principal_place_of_business_fields.principal_place_of_business_address.dst,
                                                    "pincode": result.principal_place_of_business_fields.principal_place_of_business_address.pincode,
                                                    "location": result.principal_place_of_business_fields.principal_place_of_business_address.location,
                                                    "street": result.principal_place_of_business_fields.principal_place_of_business_address.street,
                                                    "state": result.principal_place_of_business_fields.principal_place_of_business_address.state_name,
                                                };
                                                this.is_gst_verified = true; // Update verification status
                                                this.isVerifying = false; // Stop verifying status
                                                this.isLoading = false; // Stop loading spinner
                                            } else {
                                                alert("Something went wrong while fetching GST details.");
                                                this.is_gst_verified = false; // Update verification status
                                                this.isVerifying = false; // Stop verifying status
                                                this.isLoading = false; // Stop loading spinner
                                                this.gstDetails = null; // Reset GST details
                                            }
                                        } else {
                                            console.log("GST verification still in progress...");
                                            setTimeout(pollGSTStatus, 5000); // Poll every 5 seconds
                                            this.isLoading = true; // Show loading spinner
                                            this.isVerifying = true; // Set verifying flag to true

                                        }
                                    } else {
                                        alert("Something went wrong while fetching GST details. Error 1.");
                                        this.is_gst_verified = false; // Update verification status
                                        this.isVerifying = false; // Stop verifying status
                                        this.isLoading = false; // Stop loading spinner

                                    }
                                })
                                .catch((err) => {
                                    alert("Something went wrong while fetching GST details.");
                                    console.error(err);
                                    this.is_gst_verified = false; // Update verification status
                                    this.isVerifying = false; // Stop verifying status
                                    this.isLoading = false; // Stop loading spinner
                                });
                        };

                        // Start polling immediately
                        pollGSTStatus();

                    } else {
                        alert("Something went wrong while creating the task.");
                        this.isVerifying = false; // Stop verifying flag on error
                        this.isLoading = false; // Stop loading spinner on error
                    }
                })
                .catch((err) => {
                    alert("Something went wrong while creating the task.");
                    console.error(err);
                    this.isVerifying = false; // Stop verifying flag on error
                    this.isLoading = false; // Stop loading spinner on error
                });
        },


        sellerRegister: function () {
            let vm = this;

            if(this.type=='gst' && !this.is_gst_verified)
            {
                alert("Please Verified Gst First");
                return;
            }

            this.isLoading = true;

            let formData = new FormData();

            formData.append('username', this.username);
            formData.append('name', this.name);
            formData.append('email', this.email);
            formData.append('mobile', this.mobile);
            formData.append('store_url', this.store_url);
            formData.append('password', this.password);
            formData.append('confirm_password', this.confirm_password);
            formData.append('store_name', this.store_name);
            formData.append('categories_ids', this.categories_ids);
            formData.append('pan_number', this.pan_number);
            formData.append('store_description', this.store_description);
            formData.append('profile_image', this.profile_image);
            formData.append('store_logo', this.store_logo);
            formData.append('national_id_card', this.national_id_card);
            formData.append('address_proof', this.address_proof);
            formData.append('pan_card', this.pan_card);
            formData.append('city_id', this.city_id);
            formData.append('commission', this.commission);
            formData.append('gsttype', this.type);
            formData.append('isgstverified', this.is_gst_verified);
            formData.append('gstin', this.gstin);
            formData.append('enrollmentNumber', this.enrollmentNumber);
            formData.append('aadharNumber', this.aadharNumber);
            formData.append('profile_image', this.profile_image);
            formData.append('verified_gst_details',JSON.stringify(this.dom_gst_details))

            let url = this.$apiUrl + '/seller/register';
            axios.post(url, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    //this.showSuccess(data.message);
                    this.showMessage("success", data.message);
                    setTimeout(
                        function () {
                            vm.$swal.close();
                            //Auth.logout();
                            vm.$router.push({ path: '/seller/login' })
                        }, 2000);
                } else {
                    vm.showError(data.message);
                    vm.isLoading = false;
                }
            }).catch(error => {
                vm.isLoading = false;
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                } else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
            });
        }
    }
}
</script>

<style scoped>
@import "../../../../node_modules/vue-multiselect/dist/vue-multiselect.min.css";

#auth {
    overflow: auto !important;
}

.auth {
    overflow-x: hidden !important;
}

.auth-logo {
    padding-bottom: 10px;
}
</style>