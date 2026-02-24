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
                                            <div class="input-group">
                                                <input type="text" class="form-control" v-model="name"
                                                    placeholder="Enter name.">
                                                <!-- Aadhar Verification Badge - Temporarily Disabled -->
                                                <!-- <div v-if="isAadharVerified && aadharVerificationDetails && aadharVerificationDetails.name" class="input-group-append">
                                                    <span class="input-group-text text-success">
                                                        <i class="fa fa-check-circle"></i> Aadhar
                                                    </span>
                                                </div> -->
                                            </div>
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
                                            <div class="input-group password-field-group">
                                                <input :type="showPassword ? 'text' : 'password'" class="form-control"
                                                    v-model="password" placeholder="Enter password.">
                                                <div class="input-group-append">
                                                    <button type="button" v-on:click="showPassword = !showPassword"
                                                        class="btn btn-primary font-bold password-toggle-btn">
                                                        <i v-if="showPassword" class="fa fa-eye-slash"
                                                            aria-hidden="true"></i>
                                                        <i v-else class="fa fa-eye" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Confirm Password <i v-if="!id" class="text-danger">*</i></label>
                                            <div class="input-group password-field-group">
                                                <input :type="showConfirmPassword ? 'text' : 'password'"
                                                    class="form-control" v-model="confirm_password"
                                                    placeholder="Enter confirm password.">
                                                <div class="input-group-append">
                                                    <button type="button"
                                                        v-on:click="showConfirmPassword = !showConfirmPassword"
                                                        class="btn btn-primary font-bold password-toggle-btn">
                                                        <i v-if="showConfirmPassword" class="fa fa-eye-slash"
                                                            aria-hidden="true"></i>
                                                        <i v-else class="fa fa-eye" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Categories <i class="text-danger">*</i></label>
                                            <Select2 v-model="categories_ids" placeholder="Select Categories"
                                                :options="categories_options" :settings="{ multiple: 'multiple' }" />
                                            <small v-if="isGroceryCategorySelected" class="text-info">
                                                <i class="fa fa-info-circle"></i> Grocery category selected - FSSAI fields are now available below
                                            </small>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Seller Type <i class="text-danger">*</i></label>
                                            <select class="form-control" v-model="seller_type" required>
                                                <option value="">Select Seller Type</option>
                                                <option value="retailer">Retailer</option>
                                                <option value="distributor">Distributor</option>
                                                <option value="manufacturer">Manufacturer</option>
                                            </select>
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
                                            <label>Store URL</label>
                                            <input type="text" class="form-control" v-model="store_url"
                                                placeholder="Enter store URL.">
                                        </div>
                                    </div>
                                    
                                    <div class="form-group col-12">
                                        <label class="d-block">Store Opening Days & Time</label>
                                        <div class="row align-items-end">
                                            <div class="col-md-6">
                                                <small class="text-muted d-block mb-1">Opening days</small>
                                                <div class="d-flex flex-wrap gap-3">
                                                    <label class="mb-0" v-for="day in storeOpeningDaysOptions" :key="day.value">
                                                        <input type="checkbox" :value="day.value" v-model="store_opening_days"> {{ day.label }}
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="small text-muted">Opening time</label>
                                                <input type="time" class="form-control" v-model="store_opening_time">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="small text-muted">Closing time</label>
                                                <input type="time" class="form-control" v-model="store_closing_time">
                                            </div>
                                        </div>
                                    </div>
                                    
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
                                            <input type="text" class="form-control" v-model="aadharNumber" 
                                                placeholder="Enter Aadhar Number" required @input="validateAadharNumber" 
                                                maxlength="12">
                                            <span v-if="aadharValidationError" class="error">{{ aadharValidationError }}</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Aadhar OTP Verification Temporarily Disabled -->
                                    <!-- <div class="form-group col-md-8">
                                        <div class="form-group">
                                            <label>Aadhar Number <i class="text-danger">*</i></label>
                                            <div class="input-group">
                                                <input type="text" required v-model="aadharNumber" placeholder="Enter Aadhar Number"
                                                    class="form-control" @input="validateAadharNumber" style="flex: 1;">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-primary px-3" @click="sendAadharOtp"
                                                        :disabled="isAadharOtpSending || isAadharVerified || aadharValidationError"
                                                        style="min-width: 120px; font-weight: 600;">
                                                        <span v-if="isAadharOtpSending">
                                                            <i class="fa fa-spinner fa-spin"></i> Sending...
                                                        </span>
                                                        <span v-else-if="isAadharVerified">
                                                            <i class="fa fa-check-circle"></i> Verified
                                                        </span>
                                                        <span v-else>
                                                            <i class="fa fa-paper-plane"></i> Send OTP
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                            <span v-if="aadharValidationError" class="error">{{ aadharValidationError }}</span>
                                        </div>
                                    </div> -->

                                    <!-- Aadhar OTP Verification Section - Temporarily Disabled -->
                                    <!-- <div class="form-group col-md-12" v-if="aadharOtpSent && !isAadharVerified">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6>Aadhar OTP Verification</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <label>Enter OTP <i class="text-danger">*</i></label>
                                                        <input type="text" class="form-control" v-model="aadharOtp" 
                                                            placeholder="Enter 6-digit OTP" maxlength="6" @input="validateAadharOtp">
                                                        <span v-if="aadharOtpError" class="error">{{ aadharOtpError }}</span>
                                                    </div>
                                                    <div class="col-md-4 align-self-end">
                                                        <button type="button" class="btn btn-success" @click="verifyAadharOtp"
                                                            :disabled="isAadharVerifying || !aadharOtp || aadharOtp.length !== 6">
                                                            <span v-if="isAadharVerifying">Verifying...</span>
                                                            <span v-else>Verify OTP</span>
                                                        </button>
                                                    </div>
                                                    <div class="col-md-4 align-self-end">
                                                        <button type="button" class="btn btn-secondary" @click="resendAadharOtp"
                                                            :disabled="isAadharOtpSending">
                                                            <span v-if="isAadharOtpSending">Sending...</span>
                                                            <span v-else>Resend OTP</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div> -->

                                    <!-- Aadhar Verification Success Section - Temporarily Disabled -->
                                    <!-- <div class="form-group col-md-12" v-if="isAadharVerified">
                                        <div class="row mt-2" v-if="aadharVerificationDetails">
                                                    <div class="col-12">
                                                        <div class="alert alert-success">
                                                            <strong>Aadhar Verification Successful!</strong><br>
                                                            <span v-if="aadharVerificationDetails.name"><strong>Name:</strong> {{ aadharVerificationDetails.name }}</span><br>
                                                            <span v-if="aadharVerificationDetails.care_of"><strong>Care Of:</strong> {{ aadharVerificationDetails.care_of }}</span><br>
                                                            <span v-if="aadharVerificationDetails.gender"><strong>Gender:</strong> {{ aadharVerificationDetails.gender === 'M' ? 'Male' : aadharVerificationDetails.gender === 'F' ? 'Female' : aadharVerificationDetails.gender }}</span><br>
                                                            <span v-if="aadharVerificationDetails.dob"><strong>Date of Birth:</strong> {{ aadharVerificationDetails.dob }}</span><br>
                                                            <span v-if="aadharVerificationDetails.year_of_birth"><strong>Year of Birth:</strong> {{ aadharVerificationDetails.year_of_birth }}</span><br>
                                                            <span v-if="aadharVerificationDetails.address"><strong>Address:</strong> {{ aadharVerificationDetails.address }}</span><br>
                                                        </div>
                                                        <div class="alert alert-info">
                                                            <i class="fa fa-info-circle"></i> 
                                                            <strong>Auto-Filled:</strong> Your name has been filled from Aadhar data. 
                                                            <span v-if="aadharVerificationDetails.photo_link">Profile photo has been set from Aadhar.</span>
                                                        </div>
                                                    </div>
                                                </div>
                                    </div> -->

                                    <div class="form-group col-md-3">
                                        <label>Commission <i class="text-danger">*</i></label>
                                        <input type="number" class="form-control" v-model="commission"
                                            placeholder="Enter commission (%)" @input="validateCommission" readonly>
                                        <p v-if="commissionvalidationError" class="error">{{ commissionvalidationError }}</p>
                                        <small class="text-info">Commission is fixed at 5% for all locations</small>
                                        <div v-if="latitude && longitude && !isNaN(latitude) && !isNaN(longitude)" class="mt-2">
                                            <small class="text-success">
                                                <i class="fa fa-map-marker"></i> 
                                                Location: {{ parseFloat(latitude).toFixed(6) }}, {{ parseFloat(longitude).toFixed(6) }}
                                            </small>
                                            <div v-if="commission" class="mt-1">
                                                <small class="text-primary">
                                                    <i class="fa fa-percentage"></i> 
                                                    Commission: {{ commission }}%
                                                </small>
                                            </div>
                                        </div>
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
                                                    <!-- Aadhar Profile Badge - Temporarily Disabled -->
                                                    <!-- <div v-if="isAadharVerified && aadharVerificationDetails" class="mt-1">
                                                        <small class="text-success">
                                                            <i class="fa fa-check-circle"></i> Set from Aadhar
                                                        </small>
                                                    </div> -->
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

                                        <label for="logo"><small>Store Image</small></label>
                                        <input type="file" id="logo" accept="image/*" class="file-input"
                                            ref="file_store_logo" v-on:change="handleFileStoreLogo">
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
                                    </div>

                                    <div class="form-group col-md-3" v-if="isGroceryCategorySelected">
                                        <label for="fssai"><small>FSSAI Certificate (Optional)</small></label>
                                        <input type="file" id="fssai" accept="image/*,application/pdf" class="file-input"
                                            ref="file_fssai_certificate" v-on:change="handleFileFssaiCertificate">
                                        <div class="file-input-div bg-gray-100" @click="$refs.file_fssai_certificate.click()"
                                            @drop="dropFileFssaiCertificate" @dragover="$dragoverFile"
                                            @dragleave="$dragleaveFile">
                                            <template v-if="fssai_certificate && fssai_certificate.name !== ''">
                                                <label>Selected file name:- {{ fssai_certificate.name }}</label>
                                            </template>
                                            <template v-else>
                                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                            </template>
                                        </div>
                                        <div class="row" v-if="fssai_certificate_url">
                                            <div v-if="isImage(fssai_certificate_url)" class="col-md-2">
                                                <img class="custom-image" :src="fssai_certificate_url" title='FSSAI Certificate'
                                                    alt='FSSAI Certificate' />
                                            </div>
                                            <div v-else class="col-md-2 mt-2">
                                                <a target="_blank" :href="fssai_certificate_url"
                                                    class="badge bg-success"> <i class="fa fa-eye"></i> FSSAI Certificate</a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4" v-if="isGroceryCategorySelected">
                                        <label for="fssaiNumber">FSSAI Number (Optional)</label>
                                        <input type="text" class="form-control" id="fssaiNumber" v-model="fssai_lic_no"
                                            placeholder="Enter FSSAI Number">
                                    </div>

                                    <!-- Trademark Upload Section (Only for Manufacturer) -->
                                    <div class="form-group col-md-12" v-if="seller_type === 'manufacturer'">
                                        <h4>Trademark Information</h4>
                                    </div>

                                    <div class="form-group col-md-6" v-if="seller_type === 'manufacturer'">
                                        <div class="form-group">
                                            <label><small>Trademark File (PDF or Image) <i class="text-danger">*</i></small></label>
                                            <input type="file" class="file-input" ref="file_trademark_file"
                                                v-on:change="handleFileTrademarkFile" accept="application/pdf,image/*" required>
                                            <div class="file-input-div bg-gray-100"
                                                @click="$refs.file_trademark_file.click()" @drop="dropFileTrademarkFile"
                                                @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                                <template v-if="trademark_file && trademark_file.name !== ''">
                                                    <label>Selected file name:- {{ trademark_file.name }}</label>
                                                </template>
                                                <template v-else>
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                            </div>
                                            <small class="text-info">Accept PDF or Image files (jpg, jpeg, png, pdf)</small>
                                            <div class="row" v-if="trademark_file_url">
                                                <div v-if="isImage(trademark_file_url)" class="col-md-2">
                                                    <img class="custom-image" :src="trademark_file_url"
                                                        title='Trademark File' alt='Trademark File' />
                                                </div>
                                                <div v-else class="col-md-2 mt-2">
                                                    <a target="_blank" :href="trademark_file_url"
                                                        class="badge bg-success"> <i class="fa fa-eye"></i> Trademark File</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bank Information Section -->
                                    <div class="form-group col-md-12">
                                        <h4>Seller Bank Information</h4>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>Bank Name <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="bank_name"
                                                placeholder="Enter bank name." required>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>Account Number <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="bank_account_no"
                                                placeholder="Enter account number." required @input="validateBankAccountNumber">
                                            <span v-if="bankAccountValidationError" class="error">{{ bankAccountValidationError }}</span>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>Bank's IFSC Code <i class="text-danger">*</i></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" v-model="bank_ifsc_code"
                                                    placeholder="Enter IFSC code." required @input="validateIFSCCode">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-primary" @click="verifyBankAccount"
                                                        :disabled="isBankVerifying || isBankVerified || bankAccountValidationError || ifscValidationError">
                                                        <span v-if="isBankVerifying">Verifying...</span>
                                                        <span v-else-if="isBankVerified">Verified</span>
                                                        <span v-else>Verify</span>
                                                    </button>
                                                </div>
                                            </div>
                                            <span v-if="ifscValidationError" class="error">{{ ifscValidationError }}</span>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>Bank Account Name <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="bank_account_name"
                                                placeholder="Enter bank account name." required>
                                        </div>
                                    </div>

                                    <!-- Bank Verification Status -->
                                    <div class="form-group col-md-12" v-if="isBankVerified && bankVerificationDetails">
                                        <div class="alert alert-success">
                                            <strong>Bank Account Verification Successful!</strong>
                                            <span v-if="bankVerificationFromCache" class="badge badge-info ml-2">
                                                <i class="fa fa-database"></i> From Cache
                                            </span>
                                            <br>
                                            <span v-if="bankVerificationDetails.name_at_bank"><strong>Account Holder Name:</strong> {{ bankVerificationDetails.name_at_bank }}</span><br>
                                            <span v-if="bankVerificationDetails.account_exists"><strong>Account Status:</strong> {{ bankVerificationDetails.account_exists }}</span><br>
                                            <span v-if="bankVerificationDetails.status"><strong>Verification Status:</strong> {{ bankVerificationDetails.status }}</span><br>
                                            <span v-if="bankVerificationDetails.bank_account_number"><strong>Account Number:</strong> {{ bankVerificationDetails.bank_account_number }}</span><br>
                                            <span v-if="bankVerificationDetails.ifsc_code"><strong>IFSC Code:</strong> {{ bankVerificationDetails.ifsc_code }}</span>
                                        </div>
                                        <div class="alert alert-info">
                                            <i class="fa fa-info-circle"></i> 
                                            <strong>Auto-Filled:</strong> Bank account name has been filled from verification data.
                                            <span v-if="bankVerificationFromCache" class="ml-2">
                                                <i class="fa fa-clock"></i> Result cached for 30 minutes to save API costs.
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Bank Verification Error -->
                                    <div class="form-group col-md-12" v-if="bankVerificationError">
                                        <div class="alert alert-danger">
                                            <i class="fa fa-exclamation-triangle"></i>
                                            <strong>Bank Verification Error:</strong> {{ bankVerificationError }}
                                        </div>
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

                                    <!-- add google map for take full address lang and lat of store locatoion -->
                                    <div class="form-group col-md-12">
                                        <h4>Store Location Information</h4>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>State</label>
                                            <input type="text" class="form-control" v-model="state" readonly placeholder="Enter state">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Street</label>
                                            <input type="text" class="form-control" v-model="street" readonly placeholder="Enter street.">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <label for="location">Search Location</label>
                                        <div class="input-group">
                                            <GmapAutocomplete type="search" class="form-control" placeholder="Search your location on map." 
                                                @place_changed="setPlace" 
                                                :options="{ fields: ['formatted_address', 'geometry', 'name'], strictBounds: false }" 
                                                id="location">
                                            </GmapAutocomplete>
                                            <b-button type="button" variant="primary" v-b-tooltip.hover title="Add current location" @click="getCurrentLocation">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="48px" viewBox="0 0 24 24" width="48px" fill="#FFFFFF">
                                                    <title>current-location</title>
                                                    <path d="M0 0h24v24H0V0z" fill="none" />
                                                    <path d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3c-.46-4.17-3.77-7.48-7.94-7.94V1h-2v2.06C6.83 3.52 3.52 6.83 3.06 11H1v2h2.06c.46 4.17 3.77 7.48 7.94 7.94V23h2v-2.06c4.17-.46 7.48-3.77 7.94-7.94H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z" />
                                                </svg>
                                            </b-button>
                                        </div>
                                        <span class="text-danger d-block font-size-13">Only search location when update is necessary</span>
                                        <span class="text text-primary font-size-13">Search your seller name and you will get the location points latitude longitude below</span>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Latitude<i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="latitude" readonly placeholder="Enter latitude.">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>Longitude<i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="longitude" readonly placeholder="Enter longitude.">
                                        </div>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <div v-if="formatted_address" class="text-danger">Drag and click marker to your shop proper location</div>
                                        <div id="map" style="position: relative; overflow: hidden;">
                                            <GmapMap :center="center" :zoom="13" :mapTypeControl=true 
                                                style="width: 100%; height: 400px; margin-top: 20px" ref="mapRef" 
                                                @click="handleMapClick">
                                                <GmapMarker :key="index" v-for="(m, index) in markers" 
                                                    :position="m.position" :clickable="true" :draggable="true" 
                                                    @drag="updateCoordinates" @click="updateCoordinates" />
                                                <gmap-info-window :options="{
                                                    maxWidth: 300,
                                                    pixelOffset: { width: 0, height: -35 }
                                                }" :position="infoWindow.position" :opened="infoWindow.open" 
                                                    @closeclick="infoWindow.open = false">
                                                    <div v-html="infoWindow.template"></div>
                                                </gmap-info-window>
                                            </GmapMap>
                                        </div>
                                        <div v-if="formatted_address">
                                            <span class="title font-weight-bolder"><b>{{ place_name }}</b> - {{ formatted_address }}</span>
                                        </div>
                                    </div>

                                </div>

                            </div>
                        </div>
                        
                        
                        <!-- All Verifications Complete Message -->
                        <div class="form-group col-md-12" v-if="isFormReadyToSubmit">
                            <div class="alert alert-success">
                                <i class="fa fa-check-circle"></i>
                                <strong>All verifications completed successfully!</strong> You can now submit your seller registration form.
                            </div>
                        </div>
                        
                        <button class="btn btn-primary btn-block btn-lg shadow-lg mt-1" 
                                :disabled="!isFormReadyToSubmit || isLoading"
                                :class="{ 'btn-secondary': !isFormReadyToSubmit }">
                            <span v-if="!isFormReadyToSubmit">Complete Verification First</span>
                            <span v-else>Complete</span>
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

        <b-modal v-model="showSuccessModal" centered hide-header>
            <div class="text-center p-4">
                <div class="success-icon mb-3">
                    <i class="fa fa-check"></i>
                </div>
                <h4>Documents submitted</h4>
                <p class="text-muted">Your KYC is under review.</p>
                <p class="p-2">Usually takes less than 3-5 Hours</p>
            </div>
            <template #modal-footer>
                <div class="w-100 text-center">
                    <b-button variant="primary" @click="handleOkClick">OK</b-button>
                </div>
            </template>
        </b-modal>

    </div>
</template>
<script>
import axios from 'axios';
import { VuejsDatatableFactory } from "vuejs-datatable";
import Select2 from "v-select2-component";
import Multiselect from "vue-multiselect";
import Editor from "@tinymce/tinymce-vue";
import { gmapApi } from 'vue2-google-maps';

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

            store_opening_days: [],
            store_opening_time: "",
            store_closing_time: "",
            storeOpeningDaysOptions: [
                { value: 'mon', label: 'Mon' },
                { value: 'tue', label: 'Tue' },
                { value: 'wed', label: 'Wed' },
                { value: 'thu', label: 'Thu' },
                { value: 'fri', label: 'Fri' },
                { value: 'sat', label: 'Sat' },
                { value: 'sun', label: 'Sun' }
            ],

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
            fssai_certificate: "",
            fssai_certificate_url: "",
            fssai_certificate_name: "",
            categories: [],


            id: null,
            record: null,
            id_card: "",
            proof: "",

            mobilevalidationError: null,
            panValidationError: null,
            aadharValidationError: null,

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
            state: "",
            street: "",
            latitude: "",
            longitude: "",
            formatted_address: "",
            place_name: "",
            center: { lat: 20.5937, lng: 78.9629 },
            markers: [],
            currentPlace: null,
            infoWindow: {
                position: { lat: 20.5937, lng: 78.9629 },
                open: false,
                template: ''
            },
            showSuccessModal: false,
            redirectTimer: null,
            // Aadhar OTP - Temporarily Disabled
            // isAadharOtpSending: false,
            // aadharOtpError: null,
            // aadharVerificationDetails: null,
            // aadharOtpSent: false,
            // aadharRefId: null,
            // isAadharVerified: false,
            // aadharOtp: '',
            // isAadharVerifying: false,
            fssai_lic_no: '',
            
            // Seller Type
            seller_type: '',
            
            // Trademark File (for Manufacturer) - can be PDF or Image
            trademark_file: '',
            trademark_file_url: '',
            trademark_file_name: '',
            
            // Bank Information
            bank_name: '',
            bank_account_no: '',
            bank_ifsc_code: '',
            bank_account_name: '',
            bankAccountValidationError: null,
            ifscValidationError: null,
            isBankVerifying: false,
            isBankVerified: false,
            bankVerificationDetails: null,
            bankVerificationFromCache: false,
            bankVerificationError: null
        };
    },
    created: function () {
        this.getCategories();
        this.getSellerCommission();
    },
    mounted() {
        // Map initialization is now handled by the 'google' watcher
    },
    computed: {
        google: gmapApi,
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
        isGroceryCategorySelected: function() {
            // Check if any selected category is "Grocery" (case-insensitive)
            if (!this.categories_ids || this.categories_ids.length === 0) {
                return false;
            }
            
            // Find if any selected category ID corresponds to "Grocery"
            return this.categories.some(category => {
                return this.categories_ids.includes(category.id.toString()) && 
                       category.name.toLowerCase().includes('grocery');
            });
        },
        isFormReadyToSubmit: function() {
            // Check if all required verifications are complete
            let gstVerified = true;
            if (this.type === 'gst') {
                gstVerified = this.is_gst_verified;
            }
            
            // Bank verification is always required
            let bankVerified = this.isBankVerified;
            
            // Check if all required fields are filled
            let requiredFieldsFilled = this.name && 
                                     this.email && 
                                     this.mobile && 
                                     this.password && 
                                     this.confirm_password && 
                                     this.store_name && 
                                     this.pan_number && 
                                     this.aadharNumber && 
                                     this.bank_name && 
                                     this.bank_account_no && 
                                     this.bank_ifsc_code && 
                                     this.bank_account_name &&
                                     this.categories_ids && 
                                     this.categories_ids.length > 0 &&
                                     this.latitude && 
                                     this.longitude &&
                                     this.store_description &&
                                     this.seller_type;
            
            // If manufacturer, check trademark file
            if (this.seller_type === 'manufacturer') {
                requiredFieldsFilled = requiredFieldsFilled && this.trademark_file;
            }
            
            // Check if no validation errors
            let noValidationErrors = !this.mobilevalidationError && 
                                   !this.panValidationError && 
                                   !this.aadharValidationError && 
                                   !this.bankAccountValidationError && 
                                   !this.ifscValidationError;
            
            return gstVerified && bankVerified && requiredFieldsFilled && noValidationErrors;
        }
    },
    watch: {
        google(newVal) {
            if (newVal) {
                this.initializeMap();
            }
        },
        latitude: {
            handler(newVal, oldVal) {
                if (newVal && newVal !== oldVal && this.longitude) {
                    this.commission = 5; // Fixed commission for all locations
                }
            }
        },
        longitude: {
            handler(newVal, oldVal) {
                if (newVal && newVal !== oldVal && this.latitude) {
                    this.commission = 5; // Fixed commission for all locations
                }
            }
        },
        isGroceryCategorySelected(newVal) {
            // Clear FSSAI fields when Grocery is deselected
            if (!newVal) {
                this.fssai_lic_no = '';
                this.fssai_certificate = '';
                this.fssai_certificate_url = '';
                this.fssai_certificate_name = '';
            }
        },
        seller_type(newVal) {
            // Clear trademark file when seller type changes from manufacturer
            if (newVal !== 'manufacturer') {
                this.trademark_file = '';
                this.trademark_file_url = '';
                this.trademark_file_name = '';
                // Clear file input
                if (this.$refs.file_trademark_file) {
                    this.$refs.file_trademark_file.value = '';
                }
            }
        }
    },
    methods: {
        getCategories() {
            //this.isLoading = true
            axios.get(this.$sellerApiUrl + '/categories')
                .then((response) => {
                    //this.isLoading = false
                    let data = response.data;
                    this.categories = data.data
                    // console.log(this.categories);
                });
        },
      
        getSellerCommission() {
            // Fixed commission of 5% for all locations
            this.commission = 5;
        },

        initializeMap() {
            if (!navigator.geolocation) {
                //this.showMessage("error", "Geolocation is not supported by this browser. Defaulting to Jamshedpur.");
                this.setMapToJamshedpur();
                return;
            }

            if (navigator.permissions && navigator.permissions.query) {
                navigator.permissions.query({ name: 'geolocation' }).then(permissionStatus => {
                    //this.showMessage("info", `Current location permission state: ${permissionStatus.state}`);
                    
                    if (permissionStatus.state === 'granted' || permissionStatus.state === 'prompt') {
                        this.getLocation();
                    } else { // 'denied'
                        //this.showMessage("error", "Location permission is denied. Please enable it in browser settings. Defaulting to Jamshedpur.");
                        this.setMapToJamshedpur();
                    }

                    permissionStatus.onchange = () => {
                       // this.showMessage("info", `Location permission state changed to: ${permissionStatus.state}`);
                        if (permissionStatus.state === 'granted') {
                            this.getLocation();
                        }
                    };
                });
            } else {
                // Fallback for older browsers without the Permissions API
                this.getLocation();
            }
        },

        getLocation() {
           // this.showMessage("info", "Requesting your location...");
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const latlng = new google.maps.LatLng(position.coords.latitude, position.coords.longitude);
                    this.mapConfig(latlng);
                    // this.showMessage("success", "User location detected.");
                },
                () => {
                   // this.showMessage("error", "Could not get your location. Defaulting to Jamshedpur.");
                    this.setMapToJamshedpur();
                }
            );
        },

        setMapToJamshedpur() {
            const geocoder = new google.maps.Geocoder();
            geocoder.geocode({ 'address': 'Jamshedpur' }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    this.processAddress(results[0]);
                } else {
                    console.error('Geocoding for Jamshedpur failed. Status: ' + status);
                    // this.showMessage("error", "Could not set default location.");
                }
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

        // Aadhar OTP Methods - Temporarily Disabled
        /*
        async sendAadharOtp() {
            ...
        },
        */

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
        getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    this.latitude = position.coords.latitude;
                    this.longitude = position.coords.longitude;
                    let latlng = new google.maps.LatLng(this.latitude, this.longitude);
                    this.mapConfig(latlng);
                    // Set fixed commission
                    this.commission = 5;
                });
            } else {
                this.showError("Geolocation is not supported by this browser.");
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
                                            // console.log(res2,res2.result.source_output);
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

        handleFileFssaiCertificate() {
            this.fssai_certificate = this.$refs.file_fssai_certificate.files[0];
            this.fssai_certificate_url = URL.createObjectURL(this.fssai_certificate);
            this.fssai_certificate_name = this.fssai_certificate.name;
        },
        dropFileFssaiCertificate(event) {
            event.preventDefault();
            this.$refs.file_fssai_certificate.files = event.dataTransfer.files;
            this.handleFileFssaiCertificate(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        
        // Trademark File (PDF or Image)
        handleFileTrademarkFile() {
            this.trademark_file = this.$refs.file_trademark_file.files[0];
            this.trademark_file_url = URL.createObjectURL(this.trademark_file);
            this.trademark_file_name = this.trademark_file.name;
        },
        dropFileTrademarkFile(event) {
            event.preventDefault();
            this.$refs.file_trademark_file.files = event.dataTransfer.files;
            this.handleFileTrademarkFile(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },

        /*
        async sendAadharOtp() {
            this.isAadharOtpSending = true;
            this.aadharOtpError = null;
            this.aadharVerificationDetails = null;
            // if aadhar number is not 12 digits, then show error
            if (this.aadharNumber.length < 12) {
                this.aadharOtpError = "Aadhar Number must be 12 digits.";
                this.aadharNumber = this.aadharNumber.slice(0, 12);
                this.isAadharOtpSending = false;
                return;
            }
            
            try {
                // NEW SANDBOX API - Active Implementation
                const res = await axios.post('/api/sandbox/aadhar/send-otp', {
                    aadhaar_number: this.aadharNumber
                });
                if (res.data.success) {
                    this.aadharOtpSent = true;
                    this.aadharRefId = res.data.data.data.reference_id;
                    this.$toast.success('OTP sent successfully!');
                } else {
                    this.aadharOtpError = res.data.message || 'Failed to send OTP';
                }
            } catch (e) {
                this.aadharOtpError = e.response?.data?.message || 'Failed to send OTP';
                console.error('Aadhar OTP Error:', e);
            }
            
            // OLD CASHFREE API - Commented for future use
            // try {
            //     const res = await axios.post('/api/aadhar-verification/send-otp', {
            //         aadhaar_number: this.aadharNumber
            //     });
            //     if (res.data.status === 'success') {
            //         this.aadharOtpSent = true;
            //         this.aadharRefId = res.data.ref_id;
            //     } else {
            //         this.aadharOtpError = res.data.message || 'Failed to send OTP';
            //     }
            // } catch (e) {
            //     this.aadharOtpError = e.response?.data?.message || 'Failed to send OTP';
            // }
            
            this.isAadharOtpSending = false;
        },
        */

        /*
        async verifyAadharOtp() {
            this.isAadharVerifying = true;
            this.aadharOtpError = null;
            try {
                // NEW SANDBOX API - Active Implementation
                const res = await axios.post('/api/sandbox/aadhar/verify-otp', {
                    reference_id: this.aadharRefId,
                    otp: this.aadharOtp
                });
                if (res.data.success) {
                    this.isAadharVerified = true;
                    // Extract details from the sandbox API response
                    const apiData = res.data.data.data; // Sandbox API response structure
                    
                    this.aadharVerificationDetails = {
                        name: apiData.name || '',
                        gender: apiData.gender || '',
                        dob: apiData.date_of_birth || '',
                        address: apiData.full_address || '',
                        care_of: apiData.care_of || '',
                        year_of_birth: apiData.year_of_birth || '',
                        status: apiData.status || '',
                    };

                    this.name = apiData.name;

                    // Handle profile photo if available
                    if (apiData.photo && apiData.photo.trim() !== '') {
                        try {
                            // Convert base64 to blob and set as profile image
                            await this.setProfileImageFromAadhar(apiData.photo);
                        } catch (error) {
                            console.error('Failed to set profile image from Aadhar:', error);
                        }
                    }

                    this.$toast.success('Aadhar verification successful!');
                } else {
                    this.aadharOtpError = res.data.message || 'OTP verification failed';
                }
            } catch (e) {
                this.aadharOtpError = e.response?.data?.message || 'OTP verification failed';
                console.error('Aadhar Verification Error:', e);
            }
            
            // OLD CASHFREE API - Commented for future use
            // try {
            //     const res = await axios.post('/api/aadhar-verification/verify-otp', {
            //         aadhaar_number: this.aadharNumber,
            //         otp: this.aadharOtp,
            //         ref_id: this.aadharRefId
            //     });
            //     if (res.data.status === 'success') {
            //         this.isAadharVerified = true;
            //         // Extract details from the actual API response
            //         const apiData = res.data.data; // Remove JSON.parse() as data is already an object
            //
            //         this.aadharVerificationDetails = {
            //             name: apiData.name || '',
            //             gender: apiData.gender || '',
            //             dob: apiData.dob || '',
            //             address: apiData.address || '',
            //             care_of: apiData.care_of || '',
            //             year_of_birth: apiData.year_of_birth || '',
            //             status: apiData.status || '',
            //         };
            //
            //         this.name = apiData.name;
            //
            //         // Handle profile photo if available
            //         if (apiData.photo_link && apiData.photo_link.trim() !== '') {
            //             try {
            //                 // Convert base64 or URL to blob and set as profile image
            //                 await this.setProfileImageFromAadhar(apiData.photo_link);
            //             } catch (error) {
            //                 // console.error('Failed to set profile image from Aadhar:', error);
            //             }
            //         }
            //     } else {
            //         this.aadharOtpError = res.data.message || 'OTP verification failed';
            //     }
            // } catch (e) {
            //     this.aadharOtpError = e.response?.data?.message || 'OTP verification failed';
            // }
            
            this.isAadharVerifying = false;
        },
        */

        /*
        async setProfileImageFromAadhar(photoLink) {
            try {
                let imageBlob;
                
                // Check if it's a base64 string
                if (photoLink.startsWith('data:image')) {
                    // Convert base64 to blob
                    const response = await fetch(photoLink);
                    imageBlob = await response.blob();
                } else if (photoLink.startsWith('http')) {
                    // Fetch image from URL
                    const response = await fetch(photoLink);
                    imageBlob = await response.blob();
                } else {
                    // Handle raw base64 string (most common case)
                    // console.log('Processing raw base64 string');
                    // Convert base64 to blob
                    const byteCharacters = atob(photoLink);
                    const byteNumbers = new Array(byteCharacters.length);
                    for (let i = 0; i < byteCharacters.length; i++) {
                        byteNumbers[i] = byteCharacters.charCodeAt(i);
                    }
                    const byteArray = new Uint8Array(byteNumbers);
                    imageBlob = new Blob([byteArray], { type: 'image/jpeg' });
                }

                // console.log('Image blob created:', imageBlob);

                // Create a file from the blob
                const fileName = `aadhar_profile_${this.aadharNumber}.jpg`;
                const file = new File([imageBlob], fileName, { type: 'image/jpeg' });

                // console.log('File created:', file);

                // Set the file to the profile image input
                this.profile_image = file;
                this.profile_image_url = URL.createObjectURL(imageBlob);
                this.proflie_image_name = fileName;

                // console.log('Profile image URL:', this.profile_image_url);

                // Update the file input element
                if (this.$refs.file_profile_image) {
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    this.$refs.file_profile_image.files = dataTransfer.files;
                    // console.log('File input updated');
                }

            } catch (error) {
                console.error('Error setting profile image from Aadhar:', error);
                throw error;
            }
        },

        async resendAadharOtp() {
            await this.sendAadharOtp();
        },
        */

        /*
        validateAadharOtp() {
            const otp = this.aadharOtp;
            if (!/^\d{0,6}$/.test(otp)) {
                this.aadharOtpError = "OTP must be 6 digits.";
                this.aadharOtp = otp.slice(0, 6); // Prevent entering more than 6 digits
            } else if (otp.length < 6) {
                this.aadharOtpError = "OTP must be exactly 6 digits.";
            } else {
                this.aadharOtpError = null;
            }
        },
        */

        validateBankAccountNumber() {
            const accountNumber = this.bank_account_no;
            if (!/^\d{0,18}$/.test(accountNumber)) {
                this.bankAccountValidationError = "Account number must be 9-18 digits.";
                this.bank_account_no = accountNumber.slice(0, 18); // Prevent entering more than 18 digits
            } else if (accountNumber.length < 9) {
                this.bankAccountValidationError = "Account number must be at least 9 digits.";
            } else {
                this.bankAccountValidationError = null;
            }
        },

        validateIFSCCode() {
            const ifscCode = this.bank_ifsc_code.toUpperCase(); // Convert to uppercase
            this.bank_ifsc_code = ifscCode; // Update the model with uppercase
            const ifscRegex = /^[A-Z]{4}0[A-Z0-9]{6}$/; // IFSC format: 4 letters, 0, 6 alphanumeric

            if (!ifscRegex.test(ifscCode)) {
                this.ifscValidationError = "Invalid IFSC Code. Format: 4 letters, 0, 6 alphanumeric (e.g., PUNB0038800).";
            } else {
                this.ifscValidationError = null;
            }
        },

        verifyBankAccount() {
            if (!this.bank_account_no || !this.bank_ifsc_code) {
                alert("Please enter both account number and IFSC code.");
                return;
            }

            if (this.bankAccountValidationError || this.ifscValidationError) {
                alert("Please fix validation errors before verifying.");
                return;
            }

            this.isBankVerifying = true;
            this.isLoading = true;
            this.bankVerificationFromCache = false; // Reset cache flag
            this.bankVerificationError = null; // Clear any previous errors

            // Create bank verification task
            axios.post('/api/idfy-verification/bank-account/create-task', {
                bank_account_no: this.bank_account_no,
                bank_ifsc_code: this.bank_ifsc_code,
                nf_verification: true
            })
                .then((res) => {
                    res = res.data;
                    if (res.status === 'success') {
                        // Check if result is from cache
                        if (res.cached) {
                            console.log('Bank verification result retrieved from cache');
                            this.bankVerificationFromCache = true;
                            // Handle cached result directly
                            this.handleBankVerificationResult(res.data);
                            return;
                        }
                        
                        let request_id = res.data.request_id;

                        const pollBankStatus = () => {
                            axios.post('/api/idfy-verification/bank-account/get-task', {
                                request_id: request_id
                            })
                                .then((res2) => {
                                    res2 = res2.data;

                                    if (res2.status === 'success') {
                                        res2 = res2.data[0];

                                        // If verification is completed
                                        if (res2.status === 'completed') {
                                            this.handleBankVerificationResult(res2.result);
                                        } else if (res2.status === 'failed') {
                                            // Handle failed verification
                                            this.handleBankVerificationError(res2);
                                        } else {
                                            console.log("Bank verification still in progress...");
                                            setTimeout(pollBankStatus, 5000); // Poll every 5 seconds
                                            this.isLoading = true;
                                            this.isBankVerifying = true;
                                        }
                                    } else {
                                        this.handleBankVerificationError({
                                            error: 'POLLING_ERROR',
                                            message: res2.message || "Something went wrong while fetching bank verification details."
                                        });
                                    }
                                })
                                .catch((err) => {
                                    this.handleBankVerificationError({
                                        error: 'NETWORK_ERROR',
                                        message: "Network error occurred while checking verification status. Please try again."
                                    });
                                    console.error('Bank verification polling error:', err);
                                });
                        };

                        // Start polling immediately
                        pollBankStatus();

                    } else {
                        this.handleBankVerificationError({
                            error: 'API_ERROR',
                            message: res.message || "Something went wrong while creating the bank verification task."
                        });
                    }
                })
                .catch((err) => {
                    this.handleBankVerificationError({
                        error: 'NETWORK_ERROR',
                        message: "Network error occurred. Please check your internet connection and try again."
                    });
                    console.error('Bank verification network error:', err);
                });
        },

        handleBankVerificationResult(result) {
            this.bankVerificationDetails = result;
            this.bankVerificationError = null; // Clear any previous errors
            
            if (result && result.account_exists === 'YES') {
                this.isBankVerified = true;
                // Auto-fill bank account name if available
                if (result.name_at_bank) {
                    this.bank_account_name = result.name_at_bank;
                }
            } else {
                alert("Bank account verification failed. Please check your account details.");
                this.isBankVerified = false;
            }
            
            this.isBankVerifying = false;
            this.isLoading = false;
        },

        handleBankVerificationError(errorResponse) {
            this.isBankVerifying = false;
            this.isLoading = false;
            this.isBankVerified = false;
            
            let errorMessage = "Bank verification failed. ";
            
            // Handle different types of errors
            if (errorResponse.error) {
                switch (errorResponse.error) {
                    case 'INSUFFICIENT_CREDITS':
                        errorMessage += "Insufficient API credits. Please contact support.";
                        break;
                    case 'INVALID_ACCOUNT':
                        errorMessage += "Invalid bank account details provided.";
                        break;
                    case 'ACCOUNT_NOT_FOUND':
                        errorMessage += "Bank account not found. Please verify your account number and IFSC code.";
                        break;
                    case 'IFSC_INVALID':
                        errorMessage += "Invalid IFSC code provided.";
                        break;
                    case 'SERVICE_UNAVAILABLE':
                        errorMessage += "Bank verification service is temporarily unavailable. Please try again later.";
                        break;
                    case 'API_ERROR':
                        errorMessage += "API error occurred. Please try again.";
                        break;
                    case 'NETWORK_ERROR':
                        errorMessage += "Network error occurred. Please check your internet connection.";
                        break;
                    case 'POLLING_ERROR':
                        errorMessage += "Error occurred while checking verification status.";
                        break;
                    default:
                        errorMessage += errorResponse.message || "Unknown error occurred.";
                }
            } else if (errorResponse.message) {
                errorMessage += errorResponse.message;
            } else {
                errorMessage += "Please check your bank details and try again.";
            }
            
            // Set error state for UI display
            this.bankVerificationError = errorMessage;
            
            // Show error alert
            alert(errorMessage);
            
            // Log error for debugging
            console.error('Bank verification error:', errorResponse);
        },

        validateCommission() {
            if (this.commission < 1 || this.commission > 100) {
                this.commissionvalidationError = "Percentage must be between 1 and 100.";
                this.commission = null;
            } else {
                this.commissionvalidationError = null;
            }
        },
        
        setCommissionBasedOnLocation() {
            // Fixed commission of 5% for all locations
            this.commission = 5;
        },
        
        checkLocationFromCoordinates() {
            // Fixed commission of 5% for all locations
            this.commission = 5;
        },
        
        calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // Radius of the Earth in kilometers
            const dLat = this.deg2rad(lat2 - lat1);
            const dLon = this.deg2rad(lon2 - lon1);
            const a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(this.deg2rad(lat1)) * Math.cos(this.deg2rad(lat2)) * 
                Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            const distance = R * c; // Distance in kilometers
            return distance;
        },
        
        deg2rad(deg) {
            return deg * (Math.PI/180);
        },

        sellerRegister: function () {
            let vm = this;

            // Form validation is now handled by the disabled button
            // All verifications must be complete before this method is called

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
            formData.append('fssai_certificate', this.fssai_certificate);
            formData.append('fssai_lic_no', this.fssai_lic_no);
            formData.append('seller_type', this.seller_type);
            formData.append('trademark_file', this.trademark_file);
            formData.append('commission', this.commission);
            formData.append('gsttype', this.type);
            formData.append('isgstverified', this.is_gst_verified);
            formData.append('gstin', this.gstin);
            formData.append('enrollmentNumber', this.enrollmentNumber);
            formData.append('aadharNumber', this.aadharNumber);
            formData.append('profile_image', this.profile_image);
            formData.append('verified_gst_details',JSON.stringify(this.dom_gst_details))
            formData.append('latitude', this.latitude);
            formData.append('longitude', this.longitude);
            formData.append('street', this.street);
            formData.append('state', this.state);
            formData.append('place_name', this.place_name);
            formData.append('formatted_address', this.formatted_address);
            // formData.append('aadharVerificationDetails', JSON.stringify(this.aadharVerificationDetails));
            // formData.append('isAadharVerified', this.isAadharVerified);
            
            // Bank Information
            formData.append('bank_name', this.bank_name);
            formData.append('bank_account_no', this.bank_account_no);
            formData.append('bank_ifsc_code', this.bank_ifsc_code);
            formData.append('bank_account_name', this.bank_account_name);
            formData.append('isBankVerified', this.isBankVerified ? '1' : '0');
            formData.append('bankVerificationDetails', JSON.stringify(this.bankVerificationDetails));
            formData.append('store_opening_days', JSON.stringify(this.store_opening_days || []));
            formData.append('store_opening_time', this.store_opening_time || '');
            formData.append('store_closing_time', this.store_closing_time || '');

            let url = this.$apiUrl + '/seller/register';
            axios.post(url, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.isLoading = false;
                    this.showSuccessModal = true;
                    this.redirectTimer = setTimeout(() => {
                        this.goToLogin();
                    }, 5000);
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
        },
        processAddress(place) {
            this.latitude = place.geometry.location.lat();
            this.longitude = place.geometry.location.lng();
            this.formatted_address = place.formatted_address;

            let addressArr = place.formatted_address.split(",");
            this.street = (addressArr[0] ?? "") + " " + (addressArr[1] ?? "");
            this.place_name = place.name ?? addressArr[1] ?? "";

            let cityName = '';
            let stateName = '';
            if (place.address_components) {
                for (let component of place.address_components) {
                    if (component.types.includes('locality') || component.types.includes('administrative_area_level_2')) {
                        cityName = component.long_name;
                    }
                    if (component.types.includes('administrative_area_level_1')) {
                        stateName = component.long_name;
                    }
                }
            }
            this.state = stateName;

            const marker = {
                lat: this.latitude,
                lng: this.longitude,
                draggable: true,
            };
            this.markers = [{ position: marker }];
            this.center = marker;

            this.infoWindow.position = { lat: this.latitude, lng: this.longitude }
            this.infoWindow.template = `<b>${this.place_name}</b><br>${this.formatted_address}`
            this.infoWindow.open = true;
            
            // Set fixed commission
            this.commission = 5;
        },
        setPlace(place) {
            this.currentPlace = place;
            this.processAddress(place);
        },
        addMarker() {
            if (this.currentPlace) {
                this.processAddress(this.currentPlace);
                this.currentPlace = null;
            }
        },
        handleMapClick(place) {
            let latlng = place.latLng;
            let geocoder = new google.maps.Geocoder;
            geocoder.geocode({ 'location': latlng }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    this.processAddress(results[0]);
                } else {
                    this.showError("Could not determine address from this location.");
                }
            });
        },
        mapConfig(latlng) {
            let vm = this;
            let geocoder = new google.maps.Geocoder;
            geocoder.geocode({ 'location': latlng }, function (results, status) {
                if (status === 'OK') {
                    if (results[0]) {
                        vm.processAddress(results[0]);
                    } else {
                        console.warn('No results found');
                    }
                }
            });
        },
        updateCoordinates(location) {
            this.handleMapClick(location);
        },
        goToLogin() {
            this.showSuccessModal = false;
            this.$router.push({ path: '/seller/login' });
        },
        handleOkClick() {
            this.showSuccessModal = false;
            clearTimeout(this.redirectTimer);
            this.$router.push({ path: '/seller/login' });
        },
        isImage(url) {
            if (!url) return false;
            const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.bmp', '.svg'];
            const urlLower = url.toLowerCase();
            return imageExtensions.some(ext => urlLower.includes(ext));
        },
    }
}
</script>

<style scoped>
@import "../../../../node_modules/vue-multiselect/dist/vue-multiselect.min.css";

/* Input group width fix */
.input-group>.form-control, .input-group>.form-select {
    width: 100% !important;
}

/* Custom component styles */
#auth {
    overflow: auto !important;
}

.auth {
    overflow-x: hidden !important;
    /* padding: 10px; */
    min-height: 100vh;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-wrapper {
    width: 100%; 
    margin: 0 auto;
}

.detail-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 30px;
}

.content {
    width: 100%;
    overflow-x: hidden;
    max-width: 100%;
}

.auth-logo {
    padding-bottom: 10px;
}

.success-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background-color: #28a745;
    color: white;
    font-size: 30px;
}

/* Password fields - custom behavior to keep eye icon inside */
.input-group.password-field-group {
    display: flex;
    flex-direction: row;
    align-items: stretch;
}

.input-group.password-field-group .form-control {
    flex: 1 1 auto;
    border-radius: 4px 0 0 4px;
    border-right: none;
}

.input-group.password-field-group .input-group-append {
    display: flex;
}

.input-group.password-field-group .password-toggle-btn {
    border-radius: 0 4px 4px 0;
    border-left: none;
    min-width: 45px;
    white-space: nowrap;
}

/* ============================================
   MOBILE DEVICES (up to 575px)
   ============================================ */
@media (max-width: 575px) {
    .auth {
        /*padding: 5px;*/
        background-size: cover;
        background-position: center;
    }
    
    .login-wrapper {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 5px !important;
    }
    
    .detail-card {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 15px !important;
        border-radius: 0;
    }
    
    .auth-logo {
        padding-bottom: 15px;
        text-align: center;
    }
    
    .auth-logo a {
        flex-direction: column;
        align-items: center !important;
        justify-content: center !important;
    }
    
    .auth-logo h2 {
        font-size: 1rem !important;
        margin: 8px 0 !important;
        text-align: center;
    }
    
    .auth-logo img {
        height: 50px !important;
        width: 50px !important;
    }
    
    .detail-card h4 {
        font-size: 1.2rem !important;
        text-align: center;
        margin-bottom: 10px;
    }
    
    .auth-subtitle {
        font-size: 0.85rem !important;
        text-align: center;
        margin-bottom: 15px;
    }
    
    /* Bootstrap columns - force full width on mobile */
    .col-md-4,
    .col-md-3,
    .col-md-12,
    .col-md-10,
    .col-md-8,
    .col-md-6,
    .col-md-2 {
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
    }
    
    /* Form inputs - iOS zoom prevention */
    .form-control {
        font-size: 16px !important;
    }
    
    /* Input groups - stack vertically on mobile except password fields */
    .input-group:not(.password-field-group) {
        flex-direction: column !important;
    }
    
    .input-group:not(.password-field-group) .form-control {
        margin-bottom: 8px !important;
        border-radius: 4px !important;
    }
    
    .input-group:not(.password-field-group) .input-group-append {
        width: 100% !important;
        margin-left: 0 !important;
    }
    
    .input-group:not(.password-field-group) .input-group-append .btn {
        width: 100% !important;
        border-radius: 4px !important;
    }
    
    /* Password fields - keep eye icon inside */
    .input-group.password-field-group {
        flex-direction: row !important;
    }
    
    .input-group.password-field-group .form-control {
        border-radius: 4px 0 0 4px !important;
        border-right: none !important;
        padding-right: 5px !important;
    }
    
    .input-group.password-field-group .input-group-append {
        width: auto !important;
        flex-shrink: 0 !important;
    }
    
    .input-group.password-field-group .password-toggle-btn {
        padding: 10px 12px !important;
        border-radius: 0 4px 4px 0 !important;
        border-left: none !important;
    }
    
    .input-group.password-field-group .password-toggle-btn i {
        font-size: 16px !important;
    }
    
    /* Buttons - full width on mobile */
    .btn {
        width: 100% !important;
        margin-bottom: 10px !important;
    }
    
    /* File upload areas */
    .file-input-div {
        min-height: 100px !important;
        padding: 15px 10px !important;
        font-size: 0.85rem !important;
    }
    
    /* Map container */
    #map {
        height: 300px !important;
    }
    
    /* Images */
    .custom-image {
        max-width: 100% !important;
        margin: 10px 0;
    }
    
    /* Select2 - ensure full width */
    .select2-container {
        width: 100% !important;
    }
    
    .select2-selection {
        min-height: 38px !important;
    }
    
    /* TinyMCE Editor */
    .tox-tinymce {
        width: 100% !important;
    }
    
    /* Google Maps Autocomplete */
    .pac-container {
        width: 100% !important;
        left: 0 !important;
    }
    
    /* Success icon */
    .success-icon {
        width: 50px !important;
        height: 50px !important;
        font-size: 24px !important;
    }
    
    /* Copyright */
    .auth-copyright {
        text-align: center;
        font-size: 0.75rem !important;
    }
    
    /* Modal adjustments */
    .modal-content {
        margin: 10px !important;
    }
    
    /* Form validation messages */
    .error {
        font-size: 0.8rem !important;
        display: block;
    }
    
    /* Radio button labels inline */
    .form-group label:not(:first-child) {
        margin-left: 15px !important;
        margin-right: 20px !important;
        display: inline-block !important;
    }
    
    /* Content overflow prevention */
    .content,
    .card-body,
    form {
        overflow-x: hidden !important;
    }
}

/* ============================================
   SMALL TABLETS (576px to 767px)
   ============================================ */
@media (min-width: 576px) and (max-width: 767px) {
    /* .auth {
        padding: 10px;
    } */
    
    .login-wrapper {
        width: 95% !important;
        max-width: 95% !important;
        padding: 15px !important;
    }
    
    .detail-card {
        padding: 20px !important;
    }
    
    .auth-logo h2 {
        font-size: 1.3rem !important;
    }
    
    .auth-logo img {
        height: 60px !important;
        width: 60px !important;
    }
    
    /* File upload areas */
    .file-input-div {
        min-height: 90px !important;
        padding: 12px !important;
    }
    
    /* Map container */
    #map {
        height: 350px !important;
    }
    
    /* Password fields - ensure eye icon inside */
    .input-group.password-field-group .form-control {
        border-radius: 4px 0 0 4px !important;
        border-right: none !important;
    }
    
    .input-group.password-field-group .password-toggle-btn {
        border-radius: 0 4px 4px 0 !important;
        border-left: none !important;
    }
}

/* ============================================
   TABLETS (768px to 1023px)
   ============================================ */
@media (min-width: 768px) and (max-width: 1023px) {
    /* .auth {
        padding: 15px;
    } */
    
    .login-wrapper {
        width: 90% !important;
        max-width: 90% !important;
        padding: 20px !important;
    }
    
    .detail-card {
        padding: 25px !important;
    }
    
    /* File upload areas */
    .file-input-div {
        min-height: 100px !important;
        padding: 15px !important;
    }
    
    /* Map container */
    #map {
        height: 400px !important;
    }
    
    /* Password fields - ensure eye icon inside */
    .input-group.password-field-group .form-control {
        border-radius: 4px 0 0 4px !important;
        border-right: none !important;
    }
    
    .input-group.password-field-group .password-toggle-btn {
        border-radius: 0 4px 4px 0 !important;
        border-left: none !important;
        padding: 8px 12px !important;
    }
    
    /* Images */
    .custom-image {
        max-width: 150px !important;
    }
}

/* ============================================
   SMALL DESKTOPS (1024px to 1199px)
   ============================================ */
@media (min-width: 1024px) and (max-width: 1199px) {
    .login-wrapper {
        width: 95% !important;
        max-width: 95% !important;
    }
    
    .detail-card {
        padding: 30px !important;
    }
    
    /* Map container */
    #map {
        height: 450px !important;
    }
    
    /* Password fields - ensure eye icon inside */
    .input-group.password-field-group .form-control {
        border-radius: 4px 0 0 4px !important;
        border-right: none !important;
    }
    
    .input-group.password-field-group .password-toggle-btn {
        border-radius: 0 4px 4px 0 !important;
        border-left: none !important;
        padding: 6px 12px !important;
    }
}

/* ============================================
   LARGE DESKTOPS (1200px and above)
   ============================================ */
@media (min-width: 1200px) {
    .login-wrapper {
        width: 100%;       
    }
    
    .detail-card {
        padding: 40px !important;
    }
    
    /* Password fields - ensure eye icon inside */
    .input-group.password-field-group .form-control {
        border-radius: 4px 0 0 4px !important;
        border-right: none !important;
    }
    
    .input-group.password-field-group .password-toggle-btn {
        border-radius: 0 4px 4px 0 !important;
        border-left: none !important;
        padding: 6px 12px !important;
    }
    
    /* File upload areas */
    .file-input-div {
        min-height: 120px !important;
        padding: 20px !important;
    }
    
    /* Map container */
    #map {
        height: 500px !important;
    }
    
    /* Images */
    .custom-image {
        max-width: 200px !important;
    }
}

/* ============================================
   LANDSCAPE ORIENTATION ADJUSTMENTS
   ============================================ */
@media (max-width: 1023px) and (orientation: landscape) {
    /* .auth {
        padding: 10px;
    } */
    
    .detail-card {
        padding: 20px !important;
    }
    
    #map {
        height: 300px !important;
    }
    
    .file-input-div {
        min-height: 80px !important;
    }
}

/* ============================================
   PRINT STYLES
   ============================================ */
@media print {
    .auth {
        background: white !important;
        padding: 0;
    }
    
    .btn,
    .file-input-div,
    #map {
        display: none !important;
    }
    
    .detail-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
}

/* ============================================
   ACCESSIBILITY IMPROVEMENTS
   ============================================ */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* Focus styles for better accessibility */
.form-control:focus,
.btn:focus,
.file-input-div:focus {
    outline: 2px solid #007bff;
    outline-offset: 2px;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .detail-card {
        border: 2px solid #000;
    }
    
    .btn {
        border: 2px solid currentColor;
    }
}

/* ============================================
   GOOGLE MAPS RESPONSIVE STYLES
   ============================================ */
#map {
    position: relative;
    overflow: hidden;
    width: 100% !important;
}

/* Override inline styles for GmapMap */
#map /deep/ .vue-map-container,
#map /deep/ .vue-map,
#map ::v-deep .vue-map-container,
#map ::v-deep .vue-map {
    width: 100% !important;
    height: 100% !important;
}

/* Google Maps Autocomplete responsive */
.pac-container {
    z-index: 9999 !important;
}

/* ============================================
   ADDITIONAL RESPONSIVE UTILITIES
   ============================================ */

/* Custom utility classes */
.title {
    font-size: 0.9rem;
    word-wrap: break-word;
}

@media (max-width: 575px) {
    .title {
        font-size: 0.8rem;
        line-height: 1.4;
    }
}

.font-size-13 {
    font-size: 0.813rem;
}

@media (max-width: 575px) {
    .font-size-13 {
        font-size: 0.75rem;
    }
}

/* Select2 responsive dropdown */
.select2-dropdown {
    z-index: 9999 !important;
}

/* Multiselect responsive */
.multiselect {
    min-height: 38px;
}

@media (max-width: 575px) {
    .multiselect {
        min-height: 44px; /* Larger touch target */
    }
}

/* SVG icons in buttons */
.btn svg {
    width: 24px;
    height: 24px;
}

@media (max-width: 575px) {
    .btn svg {
        width: 20px;
        height: 20px;
    }
}
</style>