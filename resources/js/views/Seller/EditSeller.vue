<template>
    <div>
        <div class="page-heading">

            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3 v-if="this.$roleSeller === this.login_user.role.name">
                        {{ __('my_profile') }}
                    </h3>
                    <h3 v-else>
                        <template v-if="id">{{ __('edit') }}</template>
                        <template v-else>{{ __('create') }}</template>
                        {{ __('seller') }}
                    </h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <router-link to="/seller" v-if="this.$roleSeller === this.login_user.role.name">{{
                                    __('dashboard')
                                }}</router-link>
                                <router-link to="/dashboard" v-else>{{ __('dashboard') }}</router-link>
                            </li>
                            <template v-if="this.$roleSeller === this.login_user.role.name">
                                <li class="breadcrumb-item" aria-current="page">{{ __('my_profile') }}</li>
                            </template>
                            <template v-else>

                                <li class="breadcrumb-item" aria-current="page">
                                    <router-link to="/sellers">{{ __('manage_sellers') }}</router-link>
                                </li>

                                <li class="breadcrumb-item active" aria-current="page">
                                    <template v-if="id">{{ __('edit') }}</template>
                                    <template v-else>{{ __('create') }}</template>
                                    {{ __('seller') }}
                                </li>
                            </template>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <form ref="my-form" @submit.prevent="saveRecord">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('seller_information') }} </h4>
                                <span class="pull-right" v-if="this.$roleSeller !== this.login_user.role.name">
                                    <router-link to="/sellers" class="btn btn-primary" v-b-tooltip.hover
                                        title="Manage Seller">{{
                                            __('manage_seller') }}</router-link>
                                </span>
                            </div>
                            <div class="card-body">
                                <label><span class="text-danger text-xs">*</span> {{ __('required_fields') }}.</label>
                                <div class="divider" v-if="this.$roleSeller !== this.login_user.role.name">
                                    <div class="divider-text">{{ __('new_seller_register_form') }}</div>
                                </div>
                                <div class="row">
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('name') }} <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="name"
                                                placeholder="Enter name." :disabled="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('email') }} <i class="text-danger">*</i></label>
                                            <input type="email" class="form-control" v-model="email"
                                                placeholder="Enter email." :disabled="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('mobile') }}<i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="mobile"
                                                placeholder="Enter mobile number" inputmode="numeric"
                                                @input="validateMobileNumber" :disabled="[3].includes(login_user.role.id)">
                                            <span v-if="mobilevalidationError" class="error">{{ mobilevalidationError
                                                }}</span>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4"
                                        v-if="this.$roleSeller !== this.login_user.role.name">
                                        <div class="form-group">
                                            <label>{{ __('password') }} <i v-if="!id" class="text-danger">*</i></label>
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

                                    <div class="form-group col-md-4"
                                        v-if="this.$roleSeller !== this.login_user.role.name">
                                        <div class="form-group">
                                            <label>{{ __('confirm_password') }}<i v-if="!id"
                                                    class="text-danger">*</i></label>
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

                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h4> {{ __('store_information') }}</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('store_name') }} <i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="store_name"
                                                placeholder="Enter store name.">
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('store_url') }}</label>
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
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('category_ids') }}<i class="text-danger">*</i> <small>( Ex :
                                                    100,205, 360 )
                                                    <!--                                                <comma separated="">)</comma>-->
                                                </small></label>
                                            <Select2 v-model="categories_ids" placeholder="select categories"
                                                :options="categories_options" :settings="{ multiple: 'multiple' }" />
                                            <!--                                                                                        settingOption: value, settingOption: value-->
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4" v-if="this.$roleSeller !== this.login_user.role.name">
                                        <div class="form-group">
                                            <label>Seller Type <i class="text-danger">*</i></label>
                                            <select class="form-control" v-model="seller_type" required :disabled="[3].includes(login_user.role.id)">
                                                <option value="">Select Seller Type</option>
                                                <option value="retailer">Retailer</option>
                                                <option value="distributor">Distributor</option>
                                                <option value="manufacturer">Manufacturer</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('tax_name') }}</label>
                                            <input type="text" class="form-control" v-model="tax_name"
                                                placeholder="Enter tax name." :disabled="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('tax_number') }}</label>
                                            <input type="text" class="form-control" v-model="tax_number"
                                                placeholder="Enter tax number." :disabled="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('pan_number') }}<i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="pan_number"
                                                placeholder="Enter PAN number." :disabled="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <label>{{ __('commission') }}<i class="text-danger">*</i></label>
                                        <input type="number" class="form-control" v-model="commission"
                                            placeholder="Enter commission (%)" @input="validateCommission" readonly>
                                        <p v-if="commissionvalidationError" class="error">{{ commissionvalidationError
                                            }}</p>
                                        <span class="text text-success font-size-13">
                                            <a href="javascript:void(0)" @click="commissionRule = true"
                                                title="How it works">How
                                                seller commission works?</a>
                                        </span>
                                        <small class="text-info">Commission is automatically set based on location</small>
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

                                    <br>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('national_identity_card') }}<i v-if="!id"
                                                    class="text-danger">*</i></label>
                                            <!--                                            <input type="file" class="file-input" ref="file_national_id_card"
                                                                                               v-on:change="handleFileNationalIdCard" required v-if="!id">
                                                                                        <input type="file" class="file-input" ref="file_national_id_card"
                                                                                               v-on:change="handleFileNationalIdCard" v-if="id">-->
                                            <input type="file" class="file-input"
                                                accept="image/*,application/pdf,.doc,.docx" ref="file_national_id_card"
                                                v-if="this.$roleSeller !== this.login_user.role.name"
                                                v-on:change="handleFileNationalIdCard" :disabled="[3].includes(login_user.role.id)">
                                            <div class="file-input-div bg-gray-100"
                                                v-if="this.$roleSeller !== this.login_user.role.name"
                                                @click="$refs.file_national_id_card.click()"
                                                @drop="dropFileNationalIdCard" @dragover="$dragoverFile"
                                                @dragleave="$dragleaveFile" :disabled="[3].includes(login_user.role.id)">
                                                <template v-if="national_id_card && national_id_card.name !== ''">
                                                    <label>Selected file name:- {{ __('selected_file_name') }}{{
                                                        national_id_card.name }}</label>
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
                                                        class="badge bg-success"> <i class="fa fa-eye"></i> Identity
                                                        Card</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('address_proof') }}<i v-if="!id"
                                                    class="text-danger">*</i></label>
                                            <!--                                            <input type="file" class="file-input" ref="file_address_proof"
                                                                                               v-on:change="handleFileAddressProof" required v-if="!id">
                                                                                        <input type="file" class="file-input" ref="file_address_proof"
                                                                                               v-on:change="handleFileAddressProof" v-if="id">-->
                                            <!--                                            <input type="file" class="file-input" ref="file_address_proof" v-if="this.$roleSeller !== this.login_user.role.name" v-on:change="handleFileAddressProof" :required="!id">-->
                                            <input type="file" class="file-input"
                                                accept="image/*,application/pdf,.doc,.docx" ref="file_address_proof"
                                                v-if="this.$roleSeller !== this.login_user.role.name"
                                                v-on:change="handleFileAddressProof" :disabled="[3].includes(login_user.role.id)">
                                            <div class="file-input-div bg-gray-100"
                                                v-if="this.$roleSeller !== this.login_user.role.name"
                                                @click="$refs.file_address_proof.click()" @drop="dropFileAddressProof"
                                                @dragover="$dragoverFile" @dragleave="$dragleaveFile" :disabled="[3].includes(login_user.role.id)">
                                                <template v-if="address_proof_name == ''">
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                                <template v-else>
                                                    <label>{{ __('selected_file_name') }} {{ address_proof_name
                                                    }}</label>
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

                                    <div class="form-group col-md-4">

                                        <label for="logo"> Store Image <i v-if="!id"
                                                class="text-danger">*</i></label>
                                        <input type="file" accept="image/*" id="logo" class="file-input"
                                            ref="file_store_logo" v-on:change="handleFileStoreLogo">
                                        <div class="file-input-div bg-gray-100" @click="$refs.file_store_logo.click()"
                                            @drop="dropFileStoreLogo" @dragover="$dragoverFile"
                                            @dragleave="$dragleaveFile">
                                            <template v-if="store_logo && store_logo.name !== ''">
                                                <label>{{ __('selected_file_name') }}{{ store_logo.name }}</label>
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

                                    <div class="form-group col-md-4"> <!--Indal-->

                                        <label for="profileImage"> Profile Image <i v-if="!id"
                                                class="text-danger">*</i></label>
                                        <input type="file" accept="image/*" id="profileImage" class="file-input"
                                            ref="file_profile_image" v-on:change="handleFileProfileImage">
                                        <div class="file-input-div bg-gray-100"
                                            @click="$refs.file_profile_image.click()" @drop="dropFileProfileImage"
                                            @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                            <template v-if="profile_image && profile_image.name !== ''">
                                                <label>{{ __('selected_file_name') }}{{ profile_image.name }}</label>
                                            </template>
                                            <template v-else>
                                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                            </template>
                                        </div>

                                        <div class="row" v-if="profile_image_url">
                                            <div class="col-md-2">
                                                <img class="custom-image" :src="profile_image_url" title='Profle Logo'
                                                    alt='Profle Logo' />
                                            </div>
                                        </div>


                                    </div>
                                    <div class="form-group col-md-4"> <!--Indal-->

                                        <label for="panCard"> Pan Card <i v-if="!id" class="text-danger">*</i></label>
                                        <input type="file" accept="image/*" id="panCard" class="file-input"
                                            ref="file_pan_card" v-on:change="handleFilePanCard" :disabled="[3].includes(login_user.role.id)">
                                        <div class="file-input-div bg-gray-100" @click="$refs.file_pan_card.click()"
                                            @drop="dropFilePanCard" @dragover="$dragoverFile"
                                            @dragleave="$dragleaveFile" :disabled="[3].includes(login_user.role.id)">
                                            <template v-if="pan_card && pan_card.name !== ''">
                                                <label>{{ __('selected_file_name') }}{{ pan_card.name }}</label>
                                            </template>
                                            <template v-else>
                                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                            </template>
                                        </div>

                                        <div class="row" v-if="pan_card_url">
                                            <div class="col-md-2">
                                                <img class="custom-image" :src="pan_card_url" title='Pan Card'
                                                    alt='Pan Card' />
                                            </div>
                                        </div>


                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="fssaiCertificate"> FSSAI Certificate <i v-if="!id" class="text-danger">*</i></label>
                                        <input type="file" accept="image/*,application/pdf" id="fssaiCertificate" class="file-input"
                                            ref="file_fssai_certificate" v-on:change="handleFileFssaiCertificate" :disabled="[3].includes(login_user.role.id)">
                                        <div class="file-input-div bg-gray-100" @click="$refs.file_fssai_certificate.click()"
                                            @drop="dropFileFssaiCertificate" @dragover="$dragoverFile"
                                            @dragleave="$dragleaveFile" :disabled="[3].includes(login_user.role.id)">
                                            <template v-if="fssai_certificate && fssai_certificate.name !== ''">
                                                <label>{{ __('selected_file_name') }}{{ fssai_certificate.name }}</label>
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
                                    <div class="form-group col-md-4">
                                        <label for="fssaiNumber">FSSAI Number (Optional)</label>
                                        <input type="text" class="form-control" id="fssaiNumber" v-model="fssai_lic_no"
                                            placeholder="Enter FSSAI Number" :disabled="[3].includes(login_user.role.id)">
                                    </div>

                                    <!-- Trademark Upload Section (Only for Manufacturer) -->
                                    <div class="form-group col-md-12" v-if="seller_type === 'manufacturer' && this.$roleSeller !== this.login_user.role.name">
                                        <h4>Trademark Information</h4>
                                    </div>

                                    <div class="form-group col-md-6" v-if="seller_type === 'manufacturer' && this.$roleSeller !== this.login_user.role.name">
                                        <div class="form-group">
                                            <label><small>Trademark File (PDF or Image) <i v-if="!id" class="text-danger">*</i></small></label>
                                            <input type="file" class="file-input" ref="file_trademark_file"
                                                v-on:change="handleFileTrademarkFile" accept="application/pdf,image/*" :disabled="[3].includes(login_user.role.id)">
                                            <div class="file-input-div bg-gray-100"
                                                @click="$refs.file_trademark_file.click()" @drop="dropFileTrademarkFile"
                                                @dragover="$dragoverFile" @dragleave="$dragleaveFile" :disabled="[3].includes(login_user.role.id)">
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

                                    <div class="col-md-12">
                                        <small class="text-danger">This Information Can not be edit</small>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div v-if="gst_type === 'non-gst'">
                                                    <label style="font-size: larger;color: #e3970c;font-weight: 800;">No GST</label>
                                                    <div class="form-group col-md-4">
                                                        <label for="enrollmentNumber">Enrollment Number</label>
                                                        <input type="text" class="form-control"
                                                            v-model="enrollmentNumber"
                                                            placeholder="Enter Enrollment Number" :disabled="[3].includes(login_user.role.id)">
                                                    </div>
                                                </div>
                                                <div v-else>
                                                     <label style="font-size: larger;color: #e3970c;font-weight: 800;">Yes Have GST</label>
                                                    <div class="form-group col-md-4">
                                                        <label for="gstin">GST</label>
                                                        <input type="text" class="form-control" v-model="gstin"
                                                            placeholder="Enter GSTIN" disabled>
                                                             <label><b>GST Verification Details</b></label>
                                                            <ul class="list-group">
                                                                <li class="list-group-item" v-if="verified_gst_details">
                                                                    <b>Status:</b>
                                                                    {{ verified_gst_details.activeStatus }}
                                                                </li>
                                                                <li class="list-group-item" v-if="verified_gst_details">
                                                                    <b>Legal Name:</b>
                                                                    {{ verified_gst_details.leagleName }}
                                                                </li>
                                                                <li class="list-group-item" v-if="verified_gst_details">
                                                                    <b>Trade Name:</b>
                                                                    {{ verified_gst_details.trade_name }}
                                                                </li>
                                                                <li class="list-group-item" v-if="verified_gst_details && verified_gst_details.bussiness_address">
                                                                    <b>Business Address:</b>
                                                                    <div>
                                                                        <span v-if="verified_gst_details.bussiness_address.street">
                                                                            {{ verified_gst_details.bussiness_address.street }},
                                                                        </span>
                                                                        <span v-if="verified_gst_details.bussiness_address.location">
                                                                            {{ verified_gst_details.bussiness_address.location }},
                                                                        </span>
                                                                        <span v-if="verified_gst_details.bussiness_address.district">
                                                                            {{ verified_gst_details.bussiness_address.district }},
                                                                        </span>
                                                                        <span v-if="verified_gst_details.bussiness_address.state">
                                                                            {{ verified_gst_details.bussiness_address.state }},
                                                                        </span>
                                                                        <span v-if="verified_gst_details.bussiness_address.pincode">
                                                                            {{ verified_gst_details.bussiness_address.pincode }}
                                                                        </span>
                                                                    </div>
                                                                </li>
                                                            </ul>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="form-group col-md-4">
                                                    <label for="aadharNumber">Aadhar Number</label>
                                                    <input type="text" class="form-control" v-model="aadharNumber"
                                                        placeholder="Enter Aadhar Number" :disabled="[3].includes(login_user.role.id)">
                                                </div>
                                                
                                                <!-- Aadhar Verification Details Section -->
                                                <div v-if="aadharVerificationDetails" class="mt-3">
                                                    <label style="font-size: larger;color: #e3970c;font-weight: 800;">
                                                        <i class="fa fa-id-card"></i> Aadhar Verification Details
                                                    </label>
                                                    <div class="card">
                                                        <div class="card-body">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <div class="detail-item">
                                                                        <strong>Name:</strong> {{ aadharVerificationDetails.name }}
                                                                    </div>
                                                                    <div class="detail-item">
                                                                        <strong>Care Of:</strong> {{ aadharVerificationDetails.care_of }}
                                                                    </div>
                                                                    <div class="detail-item">
                                                                        <strong>Gender:</strong> {{ aadharVerificationDetails.gender === 'M' ? 'Male' : aadharVerificationDetails.gender === 'F' ? 'Female' : aadharVerificationDetails.gender }}
                                                                    </div>
                                                                    <div class="detail-item">
                                                                        <strong>Date of Birth:</strong> {{ aadharVerificationDetails.dob }}
                                                                    </div>
                                                                    <div class="detail-item">
                                                                        <strong>Year of Birth:</strong> {{ aadharVerificationDetails.year_of_birth }}
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="detail-item">
                                                                        <strong>Status:</strong> 
                                                                        <span :class="aadharVerificationDetails.status === 'VALID' ? 'text-success' : 'text-danger'">
                                                                            {{ aadharVerificationDetails.status }}
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="row mt-2">
                                                                <div class="col-12">
                                                                    <div class="detail-item">
                                                                        <strong>Address:</strong>
                                                                        <div class="address-box">
                                                                            {{ aadharVerificationDetails.address }}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div v-else-if="aadharNumber" class="mt-3">
                                                    <div class="alert alert-info">
                                                        <i class="fa fa-info-circle"></i>
                                                        <strong>Aadhar Number:</strong> {{ aadharNumber }} - No verification details available
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-12" v-if="id && this.$roleSeller !== this.login_user.role.name">
                                        <div class="row">
                                            <div class="form-group col-md-5">
                                                <label class="control-label"> {{ __('status') }} <i
                                                        class="text-danger">*</i></label><br>
                                                <b-form-radio-group v-model="status" :options="[
                                                    { text: ' Registered', 'value': 0 },
                                                    { text: ' Approved', 'value': 1 },
                                                    { text: ' Not-Approved', 'value': 2 },
                                                    { text: ' Deactive', 'value': 3 },
                                                ]" buttons button-variant="outline-primary"
                                                    required></b-form-radio-group>
                                            </div>
                                            <div v-if="[2, 3].includes(status)" class="form-group col-md-4">

                                                <label for="remark">Remark <i class="text-danger">*</i></label>
                                                <div class="form-floating">
                                                    <textarea class="form-control" name="remark" id="remark" required
                                                        v-model="remark" placeholder="Add a remark of this status..."
                                                        spellcheck="true"></textarea>
                                                    <label for="remark">Add a remark of this status...</label>
                                                </div>

                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-12">

                                        <label> {{ __('store_description') }}</label>
                                        <editor placeholder="Enter store description" v-model="store_description" :init="{
                                            height: 400,
                                            plugins: this.$editorPlugins,
                                            toolbar: this.$editorToolbar,
                                            font_size_formats: this.$editorFont_size_formats,
                                        }" />

                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h4> {{ __('store_location_information') }}</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="form-group col-md-4">
                                        <label for="city_name">{{ __('select_or_search_city') }}<i
                                                class="text-danger">*</i></label>
                                        <!-- <multiselect v-model="city"
                                                     :options="cities"
                                                     @close="setCityId"
                                                     placeholder="Select & Search City"
                                                     label="name"
                                                     track-by="name" id="city_name" required>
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
                                        </multiselect> -->
                                        <Select2 v-model="city_id" placeholder="select cities" :options="cities_options"
                                            :settings="{ multiple: 'multiple' }" />
                                    </div>
                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('state') }}</label>
                                            <input type="text" class="form-control" v-model="state" readonly
                                                placeholder="Enter state">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('street') }}</label>
                                            <input type="text" class="form-control" v-model="street" readonly
                                                placeholder="Enter street.">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <label for="location">{{ __('search_location') }}</label>



                                        <div class="input-group">
                                            <GmapAutocomplete type="search" class="form-control"
                                                placeholder="Search you location on map." @place_changed="setPlace"
                                                :options="{ fields: ['formatted_address', 'geometry', 'name'], strictBounds: false }"
                                                id="location">
                                            </GmapAutocomplete>

                                            <b-button type="button" variant="primary" v-b-tooltip.hover
                                                title="Add current location" @click="getCurrentLocation">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="48px"
                                                    viewBox="0 0 24 24" width="48px" fill="#FFFFFF">
                                                    <title>current-location</title>
                                                    <path d="M0 0h24v24H0V0z" fill="none" />
                                                    <path
                                                        d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3c-.46-4.17-3.77-7.48-7.94-7.94V1h-2v2.06C6.83 3.52 3.52 6.83 3.06 11H1v2h2.06c.46 4.17 3.77 7.48 7.94 7.94V23h2v-2.06c4.17-.46 7.48-3.77 7.94-7.94H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z" />
                                                </svg>



                                            </b-button>
                                        </div>

                                        <span class="text-danger d-block font-size-13">
                                            {{ __('only_search_location_when_update_is_necessary') }}</span>
                                        <span class="text text-primary font-size-13">
                                            {{
                                                __('search_your_seller_name_and_you_will_get_the_location_points_latitude_longitude_below')
                                            }}</span>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('latitude') }}<i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="latitude" readonly
                                                placeholder="Enter latitude.">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-4">
                                        <div class="form-group">
                                            <label> {{ __('longitude') }}<i class="text-danger">*</i></label>
                                            <input type="text" class="form-control" v-model="longitude" readonly
                                                placeholder="Enter longitude.">
                                        </div>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <div v-if="formatted_address" class="text-danger">
                                            {{ __('draf_and_click_marker_to_your_shop_proper_location') }}</div>
                                        <div id="map" style="position: relative; overflow: hidden;">
                                            <GmapMap :center="center" :zoom="13" :mapTypeControl=true
                                                style="width: 100%; height: 400px; margin-top: 20px" ref="mapRef"
                                                @click="handleMapClick">
                                                <GmapMarker :key="index" v-for="(m, index) in markers"
                                                    :position="m.position" :clickable="true" :draggable="true"
                                                    @drag="updateCoordinates" @click="updateCoordinates" />
                                                <!--                                                    @click="center = m.position"-->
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
                                            <span class="title font-weight-bolder"><b>{{
                                                place_name
                                                    }}</b> - {{ formatted_address }}</span>
                                        </div>
                                    </div>



                                </div>
                            </div>
                        </div>
                        <!-- v-if="this.$roleSeller !== this.login_user.role.name" -->
                        <div class="card">
                            <div class="card-header">
                                <h4> {{ __('seller_bank_information') }}</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('bank_name') }} <i class="text-danger" v-if="[3].includes(login_user.role.id)">*</i></label>
                                            <input type="text" class="form-control" v-model="bank_name"
                                                placeholder="Enter bank name." :required="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label> {{ __('account_number') }} <i class="text-danger" v-if="[3].includes(login_user.role.id)">*</i></label>
                                            <input type="number" class="form-control" v-model="account_number"
                                                placeholder="Enter account number." @input="validateAccountNumber"
                                                :required="[3].includes(login_user.role.id)">
                                            <span v-if="account_numbervalidationError" class="error">{{
                                                account_numbervalidationError }}</span>
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('bank_ifsc_code') }} <i class="text-danger" v-if="[3].includes(login_user.role.id)">*</i></label>
                                            <input type="text" class="form-control" v-model="ifsc_code"
                                                placeholder="Enter bank's IFSC code." :required="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label> {{ __('bank_account_name') }}<i class="text-danger" v-if="[3].includes(login_user.role.id)">*</i></label>
                                            <input type="text" class="form-control valid" v-model="account_name"
                                                placeholder="Enter bank account name." :required="[3].includes(login_user.role.id)">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Bank Verification Status Section -->
                                <div class="row" v-if="id && is_bank_verified">
                                    <div class="form-group col-md-12">
                                        <div class="alert alert-success">
                                            <h6><i class="fa fa-check-circle"></i> Bank Account Verification Status</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <strong>Verification Status:</strong> 
                                                    <span class="badge badge-success">Verified</span>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Bank:</strong> {{ bank_name }}
                                                </div>
                                            </div>
                                            <div class="row mt-2" v-if="bank_verification_details">
                                                <div class="col-md-6">
                                                    <strong>Account Holder:</strong> {{ bank_verification_details.name_at_bank }}
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Account Status:</strong> {{ bank_verification_details.account_exists }}
                                                </div>
                                            </div>
                                            <div class="row mt-2" v-if="bank_verification_details">
                                                <div class="col-md-6">
                                                    <strong>Account Number:</strong> {{ bank_verification_details.bank_account_number }}
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>IFSC Code:</strong> {{ bank_verification_details.ifsc_code }}
                                                </div>
                                            </div>
                                            <div class="row mt-2" v-if="bank_verification_details && bank_verification_details.message">
                                                <div class="col-md-12">
                                                    <strong>Message:</strong> {{ bank_verification_details.message }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Bank Not Verified Status -->
                                <div class="row" v-if="id && !is_bank_verified">
                                    <div class="form-group col-md-12">
                                        <div class="alert alert-warning">
                                            <h6><i class="fa fa-exclamation-triangle"></i> Bank Account Verification Status</h6>
                                            <p><strong>Status:</strong> <span class="badge badge-warning">Not Verified</span></p>
                                            <p class="mb-0">This seller's bank account has not been verified yet.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer" v-if="id && this.$roleSeller === this.login_user.role.name">
                                <b-button type="submit" variant="primary" :disabled="isLoading"> {{ __('save') }}
                                    <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                                </b-button>
                                <button type="button" class="btn btn-danger" @click="$router.go(-1)">Back</button>
                            </div>
                        </div>

                        <div class="card" v-if="this.$roleSeller !== this.login_user.role.name">
                            <div class="card-header">
                                <h4>{{ __('other_setting') }}</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label class="control-label"> {{ __('require_product_approval')
                                            }}</label><br>
                                            <b-form-radio-group v-model="require_products_approval" :options="[
                                                { text: ' Yes', 'value': 1 },
                                                { text: ' No', 'value': 0 },
                                            ]" buttons button-variant="outline-primary" required></b-form-radio-group>
                                        </div>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <div class="form-group">
                                            <label class="control-label"> {{ __('view_customer_details') }}</label><br>
                                            <b-form-radio-group v-model="customer_privacy" :options="[
                                                { text: ' Yes', 'value': 1 },
                                                { text: ' No', 'value': 0 },
                                            ]" buttons button-variant="outline-primary" required></b-form-radio-group>
                                        </div>
                                    </div>




                                </div>
                            </div>
                            <div class="card-footer">
                                <template v-if="id">
                                    <b-button type="submit" variant="primary" :disabled="isLoading"> {{ __('update') }}
                                        <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                                    </b-button>
                                </template>
                                <template v-else>
                                    <b-button type="submit" variant="primary" :disabled="isLoading"> {{ __('save') }}
                                        <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                                    </b-button>
                                    <button type="reset" class="btn btn-danger"> {{ __('clear') }}</button>
                                </template>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
        <!-- Commission Rule Modal-->
        <b-modal v-model="commissionRule" size="lg" title="How commission (Admin commission) will get credited?">
            <b-container fluid>
                <ol>

                    <li>
                        Formula for commision (Admin commission) is <b>Sub total (Excluding delivery charge) / 100 *
                            commission percentage</b>
                    </li>
                    <li>
                        For example sub total is 1378 and commission is 20% then 1378 / 100 X 20 = 275.6 so 1378
                        - 275.6 = 1102.4 will get credited into seller's wallet.
                    </li>
                    <li>
                        275.6 is commission for Admin and 1102.4 is earning of seller .
                    </li>
                    <li>
                        If Order status is delivered then only seller will get earning.
                    </li>
                    <li>
                        Ex - 1. Order placed on 11-Aug-21 and product return days are set to 0 so 11-Aug + 0 days =
                        11-Aug seller earning will get credited when admin is logged in admin panel.
                    </li>
                    <li>
                        Ex - 2. Order placed on 11-Aug-21 and product return days are set to 7 so 11-Aug + 7 days =
                        18-Aug seller earning will get credited when admin is logged in admin panel.
                    </li>

                </ol>
            </b-container>
            <template #modal-footer>
                <b-button variant="secondary" size="sm" class="float-right" @click="commissionRule = false">Close
                </b-button>
            </template>
        </b-modal>
    </div>
</template>
<script>
import { VuejsDatatableFactory } from 'vuejs-datatable';
import axios from "axios";
import Select2 from 'v-select2-component';

import Multiselect from 'vue-multiselect';
import { gmapApi } from 'vue2-google-maps';
import Editor from '@tinymce/tinymce-vue';

import Auth from '../../Auth.js';

export default {
    components: {
        VuejsDatatableFactory,
        Select2,
        Multiselect,
        'editor': Editor
    },
    data: function () {
        return {
            login_user: Auth.user,

            isLoading: false,
            center: { lat: 0, lng: 0 },
            map: "",
            drawingManager: "",

            currentPlace: null,
            markers: [],
            place_name: "",
            formatted_address: "",
            infoWindow: {
                position: { lat: 0, lng: 0 },
                open: false,
                template: ''
            },
            city: "",
            cities: [],

            name: "",
            email: "",
            mobile: "",
            store_url: "",

            password: "",
            showPassword: false,
            confirm_password: "",
            showConfirmPassword: false,

            store_name: "",
            street: "",
            pincode_id: "",
            city_id: [],
            categories_ids: [],
            state: "",
            remark: "",
            account_number: "",
            ifsc_code: "",
            bank_name: "",
            account_name: "",
            is_bank_verified: false,
            bank_verification_details: null,
            commission: "",
            tax_name: "",
            tax_number: "",
            pan_number: "",
            latitude: null,
            longitude: null,
            store_description: "",
            require_products_approval: 0,
            customer_privacy: 0,
            view_order_otp: 0,
            assign_delivery_boy: 0,
            change_order_status_delivered: 0,
            status: 0,
            store_logo: "",
            store_logo_url: "",
            profile_image: "",
            profile_image_url: "",
            pan_card: "",
            pan_card_url: "",
            national_id_card: "",
            national_id_card_url: "",
            national_id_card_name: "",

            address_proof: "",
            address_proof_url: "",
            address_proof_name: "",

            fssai_certificate: "",
            fssai_certificate_url: "",
            fssai_certificate_name: "",
            fssai_lic_no: "",

            seller_type: "",
            trademark_file: "",
            trademark_file_url: "",
            trademark_file_name: "",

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

            categories: [],
            id: null,
            admin_id: null,
            record: null,
            id_card: "",
            proof: "",

            commissionRule: false,
            mobilevalidationError: null,
            commissionvalidationError: null,
            account_numbervalidationError: null,
            gst_type: null,  // Default to GST
            gstin: null,
            enrollmentNumber: null,
            verified_gst_details: null,
            aadharNumber: null,
            aadharVerificationDetails: null
        }
    },
    created: function () {
        this.getCategories();
        this.getCities();
        this.getSellerCommission();

        this.id = this.$route.params.id;
        if (this.$roleSeller === this.login_user.role.name) {
            this.id = this.login_user.seller.id;
        }

        if (this.id) {
            this.getSeller();
        }
    },
    computed: {
        categories_options: function () {
            var temp = [];
            if (this.categories.length !== 0) {
                this.categories.forEach(category => {
                    //Only Main Categories
                    if (category.parent_id == 0) {
                        temp.push({ id: category.id, text: category.name })
                    }
                });
            }
            return temp;
        },
        cities_options: function () {
            var temp = [];
            if (this.cities.length !== 0) {
                this.cities.forEach(city => {
                    temp.push({ id: city.id, text: city.name + '-' + city.zone })
                });
            }
            return temp;
        },
        google: gmapApi
    },
    methods: {
        getCities() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/cities')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.cities = data.data
                }).catch(error => {
                    this.isLoading = false;
                    if (error?.request?.statusText) {
                        this.showError(error.request.statusText);
                    } else if (error.message) {
                        this.showError(error.message);
                    } else {
                        this.showError(__('something_went_wrong'));
                    }
                });
        },
        getCategories() {

            this.isLoading = true
            axios.get(this.$apiUrl + '/categories/main')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.categories = data.data;
                }).catch(error => {
                    this.isLoading = false;
                    if (error?.request?.statusText) {
                        this.showError(error.request.statusText);
                    } else if (error.message) {
                        this.showError(error.message);
                    } else {
                        this.showError(__('something_went_wrong'));
                    }
                });
        },
        getSellerCommission() {
            //this.isLoading = true
            axios.get(this.$sellerApiUrl + '/seller_commission')
                .then((response) => {
                    let data = response.data;
                    // Only set commission if no city is selected (for new sellers)
                    if (!this.city_id || this.city_id.length === 0) {
                        this.commission = data.data.value;
                    }
                });
        },

        setPlace(place) {
            this.currentPlace = place;
            this.addMarker()
        },
        addMarker() {
            if (this.currentPlace) {
                const marker = {
                    lat: this.currentPlace.geometry.location.lat(),
                    lng: this.currentPlace.geometry.location.lng(),
                    draggable: true,
                };
                this.markers.push({ position: marker });
                this.center = marker;

                this.latitude = parseFloat(this.currentPlace.geometry.location.lat());
                this.longitude = parseFloat(this.currentPlace.geometry.location.lng());

                let addressArr = this.currentPlace.formatted_address.split(",");
                this.street = addressArr[0] + " " + addressArr[1];

                this.place_name = this.currentPlace.name;
                this.formatted_address = this.currentPlace.formatted_address;

                this.infoWindow.position = { lat: this.latitude, lng: this.longitude }
                this.infoWindow.template = `<b>${this.place_name}</b><br>${this.formatted_address}`
                this.infoWindow.open = true;
                this.currentPlace = null;
                
                // Set fixed commission
                this.commission = 5;
            }
        },

        getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    this.latitude = parseFloat(position.coords.latitude);
                    this.longitude = parseFloat(position.coords.longitude);
                    let latlng = new google.maps.LatLng(this.latitude, this.longitude);
                    this.mapConfig(latlng);
                    // Set fixed commission
                    this.commission = 5;
                });
            } else {
                this.showError("Geolocation is not supported by this browser.");
            }
        },
        handleMapClick(place) {
            this.latitude = parseFloat(place.latLng.lat());
            this.longitude = parseFloat(place.latLng.lng());
            let latlng = place.latLng;
            this.mapConfig(latlng);
            // Set fixed commission
            this.commission = 5;
        },
        mapConfig(latlng) {
            let vm = this;
            let geocoder = new google.maps.Geocoder;
            geocoder.geocode({ 'location': latlng }, function (results, status) {
                if (status === 'OK') {
                    if (results[1]) {
                        let clikedPlace = results[1];

                        let addressArr = clikedPlace.formatted_address.split(",");
                        vm.street = addressArr[0] + " " + addressArr[1];
                        vm.place_name = addressArr[1];
                        vm.formatted_address = clikedPlace.formatted_address;
                        vm.infoWindow.position = { lat: vm.latitude, lng: vm.longitude }
                        vm.infoWindow.template = `<b>${vm.place_name}</b><br>${vm.formatted_address}`
                        vm.infoWindow.open = true;
                        vm.currentPlace = null;

                        vm.markers = [];
                        const marker = {
                            lat: parseFloat(vm.latitude),
                            lng: parseFloat(vm.longitude),
                            draggable: true,
                        }
                        vm.markers.push({ position: marker });
                        vm.center = marker;
                        
                        // Set fixed commission
                        vm.commission = 5;

                    } else {
                        console.warn('No results found');
                    }
                }
            });
        },

        updateCoordinates(location) {
            this.latitude = parseFloat(location.latLng.lat());
            this.longitude = parseFloat(location.latLng.lng());
            let latlng = location.latLng;
            this.mapConfig(latlng);
            // Set fixed commission
            this.commission = 5;
        },
        setCityId() {
            this.state = this.city.state;
            this.city_id = this.city.id;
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
        // profile image
        handleFileProfileImage() {
            this.profile_image = this.$refs.file_profile_image.files[0];
            this.profile_image_url = URL.createObjectURL(this.profile_image);
        },
        dropFileProfileImage(event) {
            event.preventDefault();
            this.$refs.file_profile_image.files = event.dataTransfer.files;
            this.handleFileProfileImage(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },

        // pan card
        handleFilePanCard() {
            this.pan_card = this.$refs.file_pan_card.files[0];
            this.pan_card_url = URL.createObjectURL(this.pan_card);
        },
        dropFilePanCard(event) {
            event.preventDefault();
            this.$refs.file_pan_card.files = event.dataTransfer.files;
            this.handleFilePanCard(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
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
        validateMobileNumber() {
            const mobileNumber = this.mobile;
            if (!/^\d{1,16}$/.test(mobileNumber)) {
                this.mobilevalidationError = "Mobile Number must be maximum 16 digits numbers.";
                this.mobile = null;
            } else {
                this.mobilevalidationError = null;
            }
        },
        validateCommission() {
            if (this.commission < 1 || this.commission > 100) {
                this.commissionvalidationError = "Percentage must be between 1 and 100.";
                this.commission = null;
            } else {
                this.commissionvalidationError = null;
            }
        },
        validateAccountNumber() {
            if (this.account_number < 1) {
                this.account_numbervalidationError = "Account Number must be numeric value.";
                this.account_number = null;
            } else {
                this.account_numbervalidationError = null;
            }
        },
        getSeller() {
            axios.get(this.$apiUrl + '/sellers/edit/' + this.id)
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    if (data.status === 1) {

                        this.record = data.data
                        this.admin_id = this.record.admin.id ?? this.record.admin_id;
                        this.name = this.record.admin.username ?? this.record.name;
                        this.email = this.record.admin.email ?? this.record.email;

                        this.mobile = this.record.mobile;
                        this.store_url = this.record.store_url;

                        this.password = "";
                        this.confirm_password = "";

                        this.store_name = this.record.store_name;
                        this.street = this.record.street;
                        //this.pincode_id = (this.record.pincode_id == '' || this.record.pincode_id == 'NULL' )?"":this.record.pincode_id;
                        this.pincode_id = "";

                        // this.city = this.cities.filter((item) => {
                        //     return item.id === this.record.city_id;
                        // });
                        this.city_id = this.record.city_id?.split(",");
                        this.categories_ids = this.record.categories?.split(",");
                        this.state = this.record.state;
                        this.remark = this.record.remark;
                        this.account_number = this.record.account_number;
                        this.ifsc_code = this.record.bank_ifsc_code;
                        this.bank_name = this.record.bank_name;
                        this.account_name = this.record.account_name;
                        this.is_bank_verified = this.record.is_bank_verified;
                        this.bank_verification_details = this.record.bank_verification_details_array;
                        // Set fixed commission
                        this.$nextTick(() => {
                            this.commission = 5;
                        });
                        this.tax_name = this.record.tax_name;
                        this.tax_number = this.record.tax_number;
                        this.pan_number = this.record.pan_number;
                        this.latitude = this.record.latitude ? parseFloat(this.record.latitude) : null;
                        this.longitude = this.record.longitude ? parseFloat(this.record.longitude) : null;

                        this.place_name = this.record.place_name;
                        this.formatted_address = this.record.formatted_address;

                        this.store_description = this.record.store_description;
                        this.require_products_approval = this.record.require_products_approval;
                        this.customer_privacy = this.record.customer_privacy;
                        this.view_order_otp = this.record.view_order_otp;
                        this.assign_delivery_boy = this.record.assign_delivery_boy;
                        this.change_order_status_delivered = this.record.change_order_status_delivered;
                        this.status = this.record.status;
                        this.store_logo = this.record.store_logo;
                        this.profile_image = this.record.profile_image;
                        this.pan_card = this.record.pan_card;
                        /*this.national_id_card = this.record.national_id_card;
                        this.address_proof = this.record.address_proof;*/

                        this.store_logo_url = this.$storageUrl + this.record.logo;
                        this.profile_image_url = this.$storageUrl + this.record.profile_image;
                        this.pan_card_url = this.$storageUrl + this.record.pan_card;
                        this.national_id_card_url = this.$storageUrl + this.record.national_identity_card;
                        this.address_proof_url = this.$storageUrl + this.record.address_proof;
                        this.fssai_certificate_url = this.record.fssai_certificate_url;
                        this.fssai_lic_no = this.record.fssai_lic_no;

                        this.seller_type = this.record.seller_type || "";
                        var sod = this.record.store_opening_days;
                        if (Array.isArray(sod)) this.store_opening_days = sod;
                        else if (typeof sod === 'string' && sod) { try { this.store_opening_days = JSON.parse(sod); } catch (e) { this.store_opening_days = []; } }
                        else this.store_opening_days = [];
                        this.store_opening_time = this.record.store_opening_time ? String(this.record.store_opening_time).substring(0, 5) : "";
                        this.store_closing_time = this.record.store_closing_time ? String(this.record.store_closing_time).substring(0, 5) : "";
                        if (this.record.trademark_file_url) {
                            this.trademark_file_url = this.record.trademark_file_url;
                            this.trademark_file_name = this.record.trademark_file ? this.record.trademark_file.split('/').pop() : "";
                        } else {
                            this.trademark_file_url = "";
                            this.trademark_file_name = "";
                        }

                        this.gst_type = this.record.gst_type;  // Default to GST
                        this.gstin = this.record.gstin;
                        this.enrollmentNumber = this.record.enrollment_number;
                        this.verified_gst_details = JSON.parse(this.record.verified_gst_details);
                        this.aadharNumber = this.record.aadhar_number;
                        
                        // Load Aadhar verification details
                        if (this.record.aadhar_verification_details && this.record.aadhar_verification_details.trim() !== '') {
                            try {
                                this.aadharVerificationDetails = JSON.parse(this.record.aadhar_verification_details);
                            } catch (error) {
                                console.error('Error parsing Aadhar verification details:', error);
                                this.aadharVerificationDetails = null;
                            }
                        } else {
                            this.aadharVerificationDetails = null;
                        }
                        const marker = {
                            lat: parseFloat(this.latitude),
                            lng: parseFloat(this.longitude),
                            draggable: true,
                        }
                        this.markers.push({ position: marker });
                        this.center = marker;

                        this.infoWindow.position = { lat: parseFloat(this.latitude), lng: parseFloat(this.longitude) }
                        this.infoWindow.template = `<b>${this.place_name}</b><br>${this.formatted_address}`
                        this.infoWindow.open = true;
                    } else {
                        this.showError(data.message);
                        setTimeout(() => {
                            this.$router.back();
                        }, 1000);
                    }
                }).catch(error => {
                    this.isLoading = false;
                    if (error?.request?.statusText) {
                        this.showError(error.request.statusText);
                    } else if (error.message) {
                        this.showError(error.message);
                    } else {
                        this.showError(__('something_went_wrong'));
                    }
                });
        },
        saveRecord: function () {
            this.isLoading = true;
            let vm = this;
            let formData = new FormData();
            if (this.id) {
                formData.append('id', this.id);
                formData.append('admin_id', this.admin_id);
            }
            formData.append('name', this.name);
            formData.append('email', this.email);
            formData.append('mobile', this.mobile);
            formData.append('store_url', this.store_url);
            formData.append('password', this.password);
            formData.append('confirm_password', this.confirm_password);
            formData.append('store_name', this.store_name);
            formData.append('street', this.street);
            formData.append('pincode_id', this.pincode_id);
            formData.append('city_id', this.city_id);
            formData.append('categories_ids', this.categories_ids);
            formData.append('state', this.state);
            formData.append('remark', this.remark);
            formData.append('account_number', this.account_number);
            formData.append('ifsc_code', this.ifsc_code);
            formData.append('bank_name', this.bank_name);
            formData.append('account_name', this.account_name);
            formData.append('commission', this.commission);
            formData.append('tax_name', this.tax_name);
            formData.append('tax_number', this.tax_number);
            formData.append('pan_number', this.pan_number);
            formData.append('latitude', this.latitude);
            formData.append('longitude', this.longitude);

            formData.append('place_name', this.place_name);
            formData.append('formatted_address', this.formatted_address);


            formData.append('store_description', this.store_description);
            formData.append('require_products_approval', this.require_products_approval);
            formData.append('customer_privacy', this.customer_privacy);
            formData.append('view_order_otp', this.view_order_otp);
            formData.append('assign_delivery_boy', this.assign_delivery_boy);
            formData.append('change_order_status_delivered', this.change_order_status_delivered);
            formData.append('status', this.status);
            formData.append('store_logo', this.store_logo);
            formData.append('national_id_card', this.national_id_card);
            formData.append('address_proof', this.address_proof);
            formData.append('profile_image', this.profile_image);
            formData.append('pan_card', this.pan_card);
            formData.append('fssai_certificate', this.fssai_certificate);
            formData.append('fssai_lic_no', this.fssai_lic_no);
            formData.append('seller_type', this.seller_type);
            formData.append('trademark_file', this.trademark_file);
            formData.append('store_opening_days', JSON.stringify(this.store_opening_days || []));
            formData.append('store_opening_time', this.store_opening_time || '');
            formData.append('store_closing_time', this.store_closing_time || '');

            let url = this.$apiUrl + '/sellers/save';
            if (this.id) {
                url = this.$apiUrl + '/sellers/update';
            }
            axios.post(url, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    setTimeout(
                        function () {
                            vm.$swal.close();
                            if (vm.$roleSeller === vm.login_user.role.name) {
                                vm.$router.push({ path: '/seller/profile' })
                            } else {
                                vm.$router.push({ path: '/sellers' })
                            }
                            vm.isLoading = false;
                            //vm.showSuccess(data.message);
                            vm.showMessage("success", data.message);
                        }, 2000);
                } else {
                    vm.showError(data.message);
                    vm.isLoading = false;
                }
            }).catch(error => {
                if (error?.request?.statusText) {
                    this.showError(error.request.statusText);
                } else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError(__('something_went_wrong'));
                }
                vm.isLoading = false;
            });
        }
    },
    watch: {
        city_id: {
            handler(newVal, oldVal) {
                if (newVal && newVal !== oldVal) {
                    this.commission = 5; // Fixed commission for all locations
                }
            },
            deep: true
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
        seller_type: {
            handler(newVal, oldVal) {
                // Clear trademark file when seller type changes from manufacturer
                if (oldVal === 'manufacturer' && newVal !== 'manufacturer') {
                    this.trademark_file = '';
                    this.trademark_file_url = '';
                    this.trademark_file_name = '';
                    if (this.$refs.file_trademark_file) {
                        this.$refs.file_trademark_file.value = '';
                    }
                }
            }
        }
    },
    mounted() {
    }
};
</script>
<style scoped>
@import "../../../../node_modules/vue-multiselect/dist/vue-multiselect.min.css";

.detail-item {
    margin-bottom: 10px;
    padding: 8px;
    border-bottom: 1px solid #eee;
}

.detail-item:last-child {
    border-bottom: none;
}

.detail-item strong {
    color: #495057;
    font-weight: 600;
    min-width: 100px;
    display: inline-block;
}

.address-box {
    background-color: #f8f9fa;
    padding: 8px;
    border-radius: 4px;
    border-left: 3px solid #007bff;
    margin-top: 4px;
    font-size: 13px;
    line-height: 1.4;
}

.text-success {
    color: #28a745 !important;
    font-weight: bold;
}

.text-danger {
    color: #dc3545 !important;
    font-weight: bold;
}

.text-muted {
    color: #6c757d !important;
    font-family: monospace;
    word-break: break-all;
    font-size: 11px;
}
</style>
