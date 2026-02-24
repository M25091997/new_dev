<template>
    <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" size="lg" scrollable no-close-on-backdrop no-fade static>
        <div slot="modal-footer">
            <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading">Save
                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
            </b-button>
            <b-button variant="secondary" @click="hideModal">Cancel</b-button>
        </div>
        <form ref="my-form" @submit.prevent="saveRecord">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" name="name" id="name" v-model="deliveryBoys.name" class="form-control" placeholder="Enter name.">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="dob">Date Of Birth</label>
                        <input type="date" name="dob" id="dob" v-model="deliveryBoys.dob" required class="form-control" placeholder="Enter date of birth" @input="validateDateOfBirth">
                        <span v-if="validationError" class="error">{{ validationError }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="mobile">Mobile No.</label>
                        <input type="number" name="mobile" id="mobile" v-model="deliveryBoys.mobile" class="form-control" placeholder="Enter mobile no." @input="validateMobileNumber">
                        <span v-if="validationError" class="error">{{ validationError }}</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="email">Email.</label>
                        <input type="text" name="email" id="email" v-model="deliveryBoys.email" class="form-control" placeholder="Enter email id.">
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="father_name">Father Name</label>
                        <input type="text" name="father_name" id="father_name" v-model="deliveryBoys.father_name" class="form-control" placeholder="Enter father name.">
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select name="gender" id="gender" v-model="deliveryBoys.gender" class="form-control form-select">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="job_type">Job Type</label>
                        <select name="job_type" id="job_type" v-model="deliveryBoys.job_type" class="form-control form-select" @change="onJobTypeChange">
                            <option value="">Select Job Type</option>
                            <option value="Full time (8 hours)">Full time (8 hours)</option>
                            <option value="Part time (4 hours)">Part time (4 hours)</option>
                            <option value="Weekend only (8/4 hours)">Weekend only (8/4 hours)</option>
                        </select>
                    </div>
                </div>

                <div v-if="showShiftOptions" class="col-md-6">
                    <div class="form-group">
                        <label for="shift">Select Shift</label>
                        <select name="shift" id="shift" v-model="deliveryBoys.shift" class="form-control form-select">
                            <option value="">Select Shift</option>
                            <option value="Morning 7AM to Evening 11PM">Morning 7AM to Evening 11PM</option>
                            <option value="Evening 11AM to Afternoon 3PM">Evening 11AM to Afternoon 3PM</option>
                            <option value="Evening 4PM to Evening 8PM">Evening 4PM to Evening 8PM</option>
                            <option value="Evening 8PM to Evening 12AM">Evening 8PM to Evening 12AM</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="vehicle_type">Vehicle Type</label>
                        <select name="vehicle_type" id="vehicle_type" v-model="deliveryBoys.vehicle_type" class="form-control form-select">
                            <option value="">Select Vehicle Type</option>
                            <option value="Bike">Bike</option>
                            <option value="Electric bike">Electric bike</option>
                            <option value="Electric cycle">Electric cycle</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" v-model="deliveryBoys.password" class="form-control" placeholder="Enter password.">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" v-model="deliveryBoys.confirm_password" class="form-control" placeholder="Enter agin password.">
                    </div>
                </div>


                <div class="col-md-6">
                    <div class="form-group">
                        <label for="driving_license">Driving License</label>
                        <input type="file" name="driving_license" id="driving_license" v-on:change="handleFileUploadLicense" ref="file_license" :required="!deliveryBoys.id" class="file-input" />
<!--                        <input type="file" name="driving_license" id="driving_license" v-on:change="handleFileUploadLicense" ref="file_license" required v-if="!deliveryBoys.id" class="file-input" />
                        <input type="file" name="driving_license" id="driving_license" v-on:change="handleFileUploadLicense" ref="file_license" v-if="deliveryBoys.id" class="file-input" />-->

                        <div class="file-input-div bg-gray-100" @click="$refs.file_license.click()" @drop="dropFileUploadLicense" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                            <template v-if="deliveryBoys.driving_license && deliveryBoys.driving_license.name !== ''">
                                <label>Selected file name:- {{ deliveryBoys.driving_license.name }}</label>
                            </template>
                            <template v-else>
                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                            </template>

                        </div>

                        <div class="row" v-if="deliveryBoys.driving_license_url">
                            <div v-if="isImage(deliveryBoys.driving_license_url)" class="col-md-2">
                                <img class="custom-image" :src="deliveryBoys.driving_license_url" title='Driving License' alt='Driving License'/>
                            </div>
                            <div v-else class="col-md-2 mt-2">
                                <a target="_blank" :href="deliveryBoys.driving_license_url" class="badge bg-success"> <i class="fa fa-eye"></i> Identity Card</a>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="national_identity_card">National Identity Card</label>
                        <input type="file" name="national_identity_card" id="national_identity_card" v-on:change="handleFileUploadCard" ref="file_card" :required="!deliveryBoys.id" class="file-input" />
<!--                        <input type="file" name="national_identity_card" id="national_identity_card" v-on:change="handleFileUploadCard" ref="file_card" required v-if="!deliveryBoys.id" class="file-input" />
                        <input type="file" name="national_identity_card" id="national_identity_card" v-on:change="handleFileUploadCard" ref="file_card" v-if="deliveryBoys.id" class="file-input" />-->
<!--                        <div class="file-input-div" @click="$refs.file_card.click()">
                            <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                            <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                        </div>-->
                        <div class="file-input-div bg-gray-100" @click="$refs.file_card.click()" @drop="dropFileUploadCard" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                            <template v-if="deliveryBoys.national_identity_card && deliveryBoys.national_identity_card.name !== ''">
                                <label>Selected file name:- {{ deliveryBoys.national_identity_card.name }}</label>
                            </template>
                            <template v-else>
                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                            </template>
                        </div>

                        <div class="row" v-if="deliveryBoys.national_identity_card_url">
                            <div v-if="isImage(deliveryBoys.national_identity_card_url)" class="col-md-2">
                                <img class="custom-image" :src="deliveryBoys.national_identity_card_url" title='National Identity Card' alt='National Identity Card'/>
                            </div>
                            <div v-else class="col-md-2 mt-2">
                                <a target="_blank" :href="deliveryBoys.national_identity_card_url" class="badge bg-success"> <i class="fa fa-eye"></i> Identity Card</a>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="selfie">Selfie</label>
                        <input type="file" name="selfie" id="selfie" v-on:change="handleFileUploadSelfie" ref="file_selfie" class="file-input" />
                        <div class="file-input-div bg-gray-100" @click="$refs.file_selfie.click()" @drop="dropFileUploadSelfie" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                            <template v-if="deliveryBoys.selfie && deliveryBoys.selfie.name !== ''">
                                <label>Selected file name:- {{ deliveryBoys.selfie.name }}</label>
                            </template>
                            <template v-else>
                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                            </template>
                        </div>
                        <div class="row" v-if="deliveryBoys.selfie_url">
                            <div v-if="isImage(deliveryBoys.selfie_url)" class="col-md-2">
                                <img class="custom-image" :src="deliveryBoys.selfie_url" title='Selfie' alt='Selfie'/>
                            </div>
                            <div v-else class="col-md-2 mt-2">
                                <a target="_blank" :href="deliveryBoys.selfie_url" class="badge bg-success"> <i class="fa fa-eye"></i> Selfie</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="pan_card">Pan Card</label>
                        <input type="file" name="pan_card" id="pan_card" v-on:change="handleFileUploadPan" ref="file_pan" class="file-input" />
                        <div class="file-input-div bg-gray-100" @click="$refs.file_pan.click()" @drop="dropFileUploadPan" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                            <template v-if="deliveryBoys.pan_card && deliveryBoys.pan_card.name !== ''">
                                <label>Selected file name:- {{ deliveryBoys.pan_card.name }}</label>
                            </template>
                            <template v-else>
                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                            </template>
                        </div>
                        <div class="row" v-if="deliveryBoys.pan_card_url">
                            <div v-if="isImage(deliveryBoys.pan_card_url)" class="col-md-2">
                                <img class="custom-image" :src="deliveryBoys.pan_card_url" title='Pan Card' alt='Pan Card'/>
                            </div>
                            <div v-else class="col-md-2 mt-2">
                                <a target="_blank" :href="deliveryBoys.pan_card_url" class="badge bg-success"> <i class="fa fa-eye"></i> Pan Card</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="vehicle_rc">Vehicle RC</label>
                        <input type="file" name="vehicle_rc" id="vehicle_rc" v-on:change="handleFileUploadVehicleRC" ref="file_vehicle_rc" class="file-input" />
                        <div class="file-input-div bg-gray-100" @click="$refs.file_vehicle_rc.click()" @drop="dropFileUploadVehicleRC" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                            <template v-if="deliveryBoys.vehicle_rc && deliveryBoys.vehicle_rc.name !== ''">
                                <label>Selected file name:- {{ deliveryBoys.vehicle_rc.name }}</label>
                            </template>
                            <template v-else>
                                <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                            </template>
                        </div>
                        <div class="row" v-if="deliveryBoys.vehicle_rc_url">
                            <div v-if="isImage(deliveryBoys.vehicle_rc_url)" class="col-md-2">
                                <img class="custom-image" :src="deliveryBoys.vehicle_rc_url" title='Vehicle RC' alt='Vehicle RC'/>
                            </div>
                            <div v-else class="col-md-2 mt-2">
                                <a target="_blank" :href="deliveryBoys.vehicle_rc_url" class="badge bg-success"> <i class="fa fa-eye"></i> Vehicle RC</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="bonus_type">Bonus Type</label>
                        <select name="bonus_type" id="bonus_type" v-model="deliveryBoys.bonus_type" class="form-control form-select" @change="changeBonusType">
                            <option value="">Select</option>
                            <option value="1">Commission</option>
                            <option value="0">Fixed/Salaried</option>
                        </select>
                    </div>
                </div>

                <div v-if="deliveryBoys.bonus_type == 1" class="col-md-6">
                    <div class="form-group">
                        <label for="bonus_percentage">Bonus Percentage (%)</label>
                        <input type="number" min="0.1" max="100" step="0.1" name="bonus_percentage" id="bonus_percentage" v-model="deliveryBoys.bonus_percentage" class="form-control" placeholder="Enter Bonus (%)">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="ifsc_code">Bank's IFSC Code</label>
                        <input type="text" name="ifsc_code" id="ifsc_code" v-model="deliveryBoys.ifsc_code" required class="form-control" placeholder="Enter bank's IFSC code.">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="bank_name">Bank Name</label>
                        <input type="text" name="bank_name" id="bank_name" v-model="deliveryBoys.bank_name" required class="form-control" placeholder="Enter bank name">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="account_number">Account Number</label>
                        <input type="number" name="account_number" id="account_number" v-model="deliveryBoys.bank_account_number" required class="form-control" placeholder="Enter account number" @input="validateAccountNumber">
                        <span v-if="validationError" class="error">{{ validationError }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="account_name">Bank Account Name</label>
                        <input type="text" name="account_name" id="account_name" v-model="deliveryBoys.account_name" required class="form-control" placeholder="Enter bank account name">
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="city_name">Select or Search City</label>
                    <multiselect v-model="city"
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
                    </multiselect>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea name="address" id="address" v-model="deliveryBoys.address" rows='3' class="form-control" placeholder="Enter address"></textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="other_payment_info">Other Payment Information</label>
                        <textarea name="other_payment_info" id="other_payment_info" v-model="deliveryBoys.other_payment_information" rows='3' class="form-control" placeholder="Enter other payment information"></textarea>
                    </div>
                </div>

                <div class="col-md-12" v-if="deliveryBoys.id">
                    <div class="form-group">
                        <label>Status</label><br>
                        <b-form-radio-group
                            v-model="deliveryBoys.status"
                            :options="[
                                                { text: ' Registered', 'value': 0 },
                                                { text: ' Activated', 'value': 1 },
                                                { text: ' Not-Approved', 'value': 2 },
                                                { text: ' Deactivated', 'value': 3 },
                                            ]"
                            buttons
                            button-variant="outline-primary"
                            required
                        ></b-form-radio-group>

                    </div>
                </div>
                <div v-if="[2,3].includes(deliveryBoys.status)" class="form-group col-md-12">
                    <div class="form-group">
                        <label for="remark">Remark</label>
                        <textarea class="form-control" name="remark" id="remark" required v-model="deliveryBoys.remark" placeholder="Add a remark of this status..." ></textarea>
                    </div>
                </div>
            </div>
            <button ref="dummy_submit" style="display:none;"></button>
        </form>
    </b-modal>
</template>

<script>
import axios from 'axios';
import Multiselect from "vue-multiselect";

export default {
    props: ['record'],
    components: {
        Multiselect,
    },
    data : function(){
        return {
            isLoading: false,
            city: "",
            cities: [],
            deliveryBoys:{
                id: this.record ? this.record.id : null ,
                admin_id: this.record ? this.record.admin_id : "",
                name: this.record ? this.record.name : "" ,
                mobile: this.record ? this.record.mobile : "" ,
                email: this.record ? this.record.admin.email : "" ,
                password:"",
                confirm_password:"",
                dob: this.record ? this.record.dob : "" ,
                father_name: this.record ? this.record.father_name : "" ,
                gender: this.record ? this.record.gender : "" ,
                job_type: this.record ? this.record.job_type : "" ,
                vehicle_type: this.record ? this.record.vehicle_type : "" ,
                shift: this.record ? this.record.shift : "" ,
                bonus_type: this.record ? this.record.bonus_type : "" ,
                bonus_percentage: this.record ? this.record.bonus_percentage : "" ,

                driving_license: "" ,
                driving_license_url: this.record ? this.record.driving_license_url : "" ,
                national_identity_card: "" ,
                national_identity_card_url: this.record ? this.record.national_identity_card_url : "" ,
                selfie: "" ,
                selfie_url: this.record ? this.record.selfie_url : "" ,
                pan_card: "" ,
                pan_card_url: this.record ? this.record.pan_card_url : "" ,
                vehicle_rc: "" ,
                vehicle_rc_url: this.record ? this.record.vehicle_rc_url : "" ,

                ifsc_code: this.record ? this.record.ifsc_code : "" ,
                bank_name: this.record ? this.record.bank_name : "" ,
                bank_account_number: this.record ? this.record.bank_account_number : "" ,
                account_name: this.record ? this.record.account_name : "" ,
                address: this.record ? this.record.address : "" ,
                other_payment_information: this.record ? this.record.other_payment_information : "" ,
                city_id: this.record ? this.record.city_id : "" ,
                status: this.record ? this.record.status : 0 ,
                remark: this.record ? this.record.remark : "" 
            },
            validationError: null,
            showShiftOptions: false
        };
    },
    created: function () {
        this.getCities();
    },
    computed: {
        modal_title: function(){
            let title = this.deliveryBoys.id ? "Edit" : "Add" ;
            title += " Delivery Boys";
            return title;
        },
    },
    methods: {
        showModal() {
            this.$refs['my-modal'].show()
        },
        hideModal() {
            this.$refs['my-modal'].hide()
        },
        handleFileUploadLicense() {
            this.deliveryBoys.driving_license = this.$refs.file_license.files[0];
            this.deliveryBoys.driving_license_url = URL.createObjectURL(this.deliveryBoys.driving_license);;
        },
        dropFileUploadLicense(event){
            event.preventDefault();
            this.$refs.file_license.files = event.dataTransfer.files;
            this.handleFileUploadLicense(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        handleFileUploadCard() {
            this.deliveryBoys.national_identity_card = this.$refs.file_card.files[0];
            this.deliveryBoys.national_identity_card_url = URL.createObjectURL(this.deliveryBoys.national_identity_card);;
        },
        dropFileUploadCard(event){
            event.preventDefault();
            this.$refs.file_card.files = event.dataTransfer.files;
            this.handleFileUploadCard(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        handleFileUploadSelfie() {
            this.deliveryBoys.selfie = this.$refs.file_selfie.files[0];
            this.deliveryBoys.selfie_url = URL.createObjectURL(this.deliveryBoys.selfie);
        },
        dropFileUploadSelfie(event) {
            event.preventDefault();
            this.$refs.file_selfie.files = event.dataTransfer.files;
            this.handleFileUploadSelfie();
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        handleFileUploadPan() {
            this.deliveryBoys.pan_card = this.$refs.file_pan.files[0];
            this.deliveryBoys.pan_card_url = URL.createObjectURL(this.deliveryBoys.pan_card);
        },
        dropFileUploadPan(event) {
            event.preventDefault();
            this.$refs.file_pan.files = event.dataTransfer.files;
            this.handleFileUploadPan();
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        handleFileUploadVehicleRC() {
            this.deliveryBoys.vehicle_rc = this.$refs.file_vehicle_rc.files[0];
            this.deliveryBoys.vehicle_rc_url = URL.createObjectURL(this.deliveryBoys.vehicle_rc);
        },
        dropFileUploadVehicleRC(event) {
            event.preventDefault();
            this.$refs.file_vehicle_rc.files = event.dataTransfer.files;
            this.handleFileUploadVehicleRC();
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        isImage(url) {
            return url.match(/\.(jpeg|jpg|gif|png)$/) != null;
        },
        onJobTypeChange() {
            // Show shift options only for part-time job
            this.showShiftOptions = this.deliveryBoys.job_type === "Part time (4 hours)";
            // Clear shift selection if not part-time
            if (!this.showShiftOptions) {
                this.deliveryBoys.shift = "";
            }
        },
        changeBonusType() {
            if (this.deliveryBoys.bonus_type == 0) {
                this.deliveryBoys.bonus_percentage = 0;
            }
        },
        validateDateOfBirth() {
            const selectedDate = new Date(this.deliveryBoys.dob);
            const currentDate = new Date();
            if (selectedDate > currentDate) {
                this.validationError = "Date of Birth cannot be in the future.";
            } else {
                this.validationError = null;
            }
        },
        validateMobileNumber() {
            
          if (this.deliveryBoys.mobile < 0) {
                this.validationError = "Mobile Number must be numeric value.";
                this.deliveryBoys.mobile = null;
            } else {
                this.validationError = null;
            }
        },
        validateAccountNumber() {
          if (this.deliveryBoys.bank_account_number < 1) {
                this.validationError = "Account Number must be numeric value.";
                this.deliveryBoys.bank_account_number = null;
            } else {
                this.validationError = null;
            }
        },
        getCities() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/cities')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.cities = data.data

                    if(this.deliveryBoys.id){
                        this.city = this.cities.filter((item) => {
                            return item.id === this.record.city_id;
                        });
                    }
                });
        },
        setCityId() {
            this.deliveryBoys.city_id = this.city.id;
        },

        saveRecord: function(){
            let vm = this;
            this.isLoading = true;
            let formObject = this.deliveryBoys;
            let formData = new FormData();
            for(let key in formObject){
                formData.append(key, formObject[key]);
            }
            let url = this.$apiUrl + '/delivery_boys/save';
            if(this.deliveryBoys.id){
                url = this.$apiUrl + '/delivery_boys/update';
            }

            axios.post(url, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.$eventBus.$emit('deliveryBoysSaved', data.message);
                    this.hideModal();
                }else{
                    vm.showError(data.message);
                    vm.isLoading = false;
                }
            }).catch(error => {
                vm.isLoading = false;
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                }else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
            });
        }
    },
    mounted(){
        this.showModal();
        // Initialize shift options based on job type
        if (this.deliveryBoys.job_type === "Part time (4 hours)") {
            this.showShiftOptions = true;
        }
    }
}
</script>

<style scoped>
@import "../../../../node_modules/vue-multiselect/dist/vue-multiselect.min.css";
/*.image_preview{
    margin-top: 5px;
}*/
</style>
