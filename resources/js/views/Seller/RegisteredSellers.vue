<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3> {{ __('new_registered_sellers') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('new_registered_sellers') }}
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ __('new_sellers_list') }}</h4>
                        </div>
                        <div class="card-body">
                            <b-row class="mb-2">
                                <!--                                <b-col md="3">

                                    <div class="form-group">
                                        <h6 for="filterStatus">Filter Seller by Status </h6>
                                        <select id="filterStatus" name="filterStatus" v-model="filterStatus" @change="getRecords()" class="form-control form-select">
                                            <option value="">All</option>
                                            <option value="0">Registered</option>
                                            <option value="1">Approved</option>
                                            <option value="2">Not-Approved</option>
                                            <option value="3">Deactivate</option>
                                            <option value="7">Removed</option>
                                        </select>
                                    </div>
                                </b-col>-->
                                <b-col md="3" offset-md="8">
                                    <h6 class="box-title">{{ __('search') }}</h6>
                                    <b-form-input id="filter-input" v-model="filter" type="search"
                                        :placeholder="__('search')"></b-form-input>
                                </b-col>
                                <b-col md="1" class="text-center">
                                    <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')"
                                        @click="getRecords()">
                                        <i class="fa fa-refresh" aria-hidden="true"></i>
                                    </button>
                                </b-col>
                            </b-row>
                            <b-row class="table-responsive">
                                <b-table :items="records" :fields="fields" :current-page="currentPage"
                                    :per-page="perPage" :filter="filter" :filter-included-fields="filterOn"
                                    :sort-by.sync="sortBy" :sort-desc.sync="sortDesc" :sort-direction="sortDirection"
                                    :bordered="true" :busy="isLoading" stacked="md" show-empty small>
                                    <template #table-busy>
                                        <div class="text-center text-black my-2">
                                            <b-spinner class="align-middle"></b-spinner>
                                            <strong>{{ __('loading') }}...</strong>
                                        </div>
                                    </template>

                                    <template #cell(email)="row">
                                        {{ row.item.email | emailMask }}
                                    </template>
                                    <template #cell(mobile)="row">
                                        {{ row.item.mobile | mobileMask }}
                                    </template>
                                    <template #cell(seller_info)="row">
                                        <small :id="'seller' + row.item.id"
                                            class="d-inline-flex mb-3 px-2 py-1 text-muted bg-secondary bg-opacity-10 border border-secondary border-opacity-10 rounded-2">
                                            <i class="fa fa-info-circle"></i>
                                        </small>
                                        <b-popover :target="'seller' + row.item.id" triggers="hover" placement="bottom">
                                            <template #title>
                                                {{ __('sellr_details') }}
                                            </template>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <th> {{ __('name') }}</th>
                                                    <td> : {{ row.item.name }}</td>
                                                </tr>
                                                <tr>
                                                    <th> {{ __('email') }}</th>
                                                    <td> : {{ row.item.email }}</td>
                                                </tr>
                                                <tr>
                                                    <th> {{ __('mobile') }}</th>
                                                    <td> : {{ row.item.mobile }}</td>
                                                </tr>
                                                <tr>
                                                    <th>Seller Type</th>
                                                    <td>: 
                                                        <span v-if="row.item.seller_type === 'retailer'" class="badge bg-info">Retailer</span>
                                                        <span v-else-if="row.item.seller_type === 'distributor'" class="badge bg-primary">Distributor</span>
                                                        <span v-else-if="row.item.seller_type === 'manufacturer'" class="badge bg-success">Manufacturer</span>
                                                        <span v-else class="badge bg-secondary">N/A</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>GST Type</th>
                                                    <td>: {{ row.item.gst_type }}</td>
                                                </tr>

                                                <tr v-if="row.item.gst_type === 'gst'">
                                                    <th>GSTIN</th>
                                                    <td>: {{ row.item.gstin }}</td>
                                                </tr>

                                                <tr v-else>
                                                    <th>Enrollment Number</th>
                                                    <td>: {{ row.item.enrollment_number }}</td>
                                                </tr>

                                                <tr>
                                                    <th>Aadhar Number</th>
                                                    <td>: {{ row.item.aadhar_number }}</td>
                                                    <td>
                                                        <button class="btn btn-sm" @click="showAadharDetails(row.item.aadhar_verification_details)">
                                                            <i class="fa fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Bank Verification</th>
                                                    <td>
                                                        <span v-if="row.item.is_bank_verified" class="badge badge-success" style="background-color: #28a745; border-color: #28a745;">
                                                            <i class="fa fa-check-circle"></i> Verified
                                                        </span>
                                                        <span v-else class="badge badge-danger" style="background-color: #dc3545; border-color: #dc3545;">
                                                            <i class="fa fa-times-circle"></i> Not Verified
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm" @click="showBankDetails(row.item)" v-if="row.item.is_bank_verified">
                                                            <i class="fa fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Verified Gst Details</th>
                                                    <td>
                                                        <div v-if="row.item.verified_gst_details">
                                                            <div v-if="row.item.verified_gst_details.activeStatus">
                                                                <strong>Status:</strong> {{
                                                                row.item.verified_gst_details.activeStatus }} <br>
                                                            </div>

                                                            <div v-if="row.item.verified_gst_details.leagleName">
                                                                <strong>Legal Name:</strong> {{
                                                                row.item.verified_gst_details.leagleName }} <br>
                                                            </div>

                                                            <div v-if="row.item.verified_gst_details.trade_name">
                                                                <strong>Trade Name:</strong> {{
                                                                row.item.verified_gst_details.trade_name }} <br>
                                                            </div>

                                                            <div v-if="row.item.verified_gst_details.bussiness_address">
                                                                <strong>Address:</strong>
                                                                <div>
                                                                    <div
                                                                        v-if="row.item.verified_gst_details.bussiness_address.district">
                                                                        <strong>District:</strong> {{
                                                                        row.item.verified_gst_details.bussiness_address.district
                                                                        }}
                                                                        <br>
                                                                    </div>
                                                                    <div
                                                                        v-if="row.item.verified_gst_details.bussiness_address.pincode">
                                                                        <strong>Pincode:</strong> {{
                                                                        row.item.verified_gst_details.bussiness_address.pincode
                                                                        }} <br>
                                                                    </div>
                                                                    <div
                                                                        v-if="row.item.verified_gst_details.bussiness_address.location">
                                                                        <strong>Location:</strong> {{
                                                                        row.item.verified_gst_details.bussiness_address.location
                                                                        }}
                                                                        <br>
                                                                    </div>
                                                                    <div
                                                                        v-if="row.item.verified_gst_details.bussiness_address.street">
                                                                        <strong>Street:</strong> {{
                                                                        row.item.verified_gst_details.bussiness_address.street
                                                                        }} <br>
                                                                    </div>
                                                                    <div
                                                                        v-if="row.item.verified_gst_details.bussiness_address.state">
                                                                        <strong>State:</strong> {{
                                                                        row.item.verified_gst_details.bussiness_address.state
                                                                        }} <br>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>



                                                <tr>
                                                    <th>Profil Image</th>
                                                    <td>:
                                                        <span v-if="!row.item.profile_image">{{ __('no_image') }}</span>
                                                        <img v-else :src="$storageUrl + row.item.profile_image"
                                                            height="50" />
                                                    </td>
                                                </tr>

                                            </table>
                                        </b-popover>
                                        {{ row.item.name }}
                                    </template>
                                    <template #cell(store_info)="row">
                                        <small :id="'store' + row.item.id"
                                            class="d-inline-flex mb-3 px-2 py-1 text-muted bg-secondary bg-opacity-10 border border-secondary border-opacity-10 rounded-2">
                                            <i class="fa fa-info-circle"></i>
                                        </small>
                                        <b-popover :target="'store' + row.item.id" triggers="hover" placement="left">
                                            <template #title>
                                                {{ __('store_details') }}
                                            </template>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <th> {{ __('name') }}</th>
                                                    <td> : {{ row.item.store_name }}</td>
                                                </tr>
                                                <tr>
                                                    <th> {{ __('url') }}</th>
                                                    <td> : {{ row.item.store_url }}</td>
                                                </tr>
                                                <tr>
                                                    <th> {{ __('description') }}</th>
                                                    <td> : {{ parseHtml(row.item.store_description) }}</td>
                                                </tr>

                                                <tr></tr>
                                            </table>
                                        </b-popover>
                                        {{ row.item.store_name }}
                                    </template>
                                    <template #cell(other_info)="row">
                                        <small :id="'other' + row.item.id"
                                            class="d-inline-flex mb-3 px-2 py-1 text-muted bg-secondary bg-opacity-10 border border-secondary border-opacity-10 rounded-2">
                                            <i class="fa fa-info-circle"></i>
                                        </small>
                                        <b-popover :target="'other' + row.item.id" triggers="hover" placement="left">
                                            <template #title>
                                                {{ __('store_details') }}
                                            </template>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <th>{{ __('tax_name') }}</th>
                                                    <td> : {{ row.item.tax_name }}</td>
                                                </tr>
                                                <tr>
                                                    <th> {{ __('tax_no') }}</th>
                                                    <td> : {{ row.item.tax_number }}</td>
                                                </tr>
                                                <tr>
                                                    <th> {{ __('pan_no') }}</th>
                                                    <td> : {{ row.item.pan_number }}</td>
                                                </tr>

                                            </table>
                                            <p> <a target="_blank" :href="row.item.national_identity_card_url"
                                                    class="badge bg-success"> <i class="fa fa-eye"></i>
                                                    {{ __('national_identity_card') }}</a></p>
                                            <p><a target="_blank" :href="row.item.address_proof_url"
                                                    class="badge bg-success"> <i class="fa fa-eye"></i>
                                                    {{ __('address_proof') }} </a></p>
                                            <p><a target="_blank" :href="row.item.pan_card_url"
                                                    class="badge bg-success"> <i class="fa fa-eye"></i>
                                                    Pan card </a></p>
                                            <p><a target="_blank" :href="row.item.fssai_certificate_url"
                                                    class="badge bg-success"> <i class="fa fa-eye"></i>
                                                    FSSAI Certificate </a></p>
                                            <p v-if="row.item.seller_type === 'manufacturer' && row.item.trademark_file_url">
                                                <a target="_blank" :href="row.item.trademark_file_url"
                                                    class="badge bg-warning"> <i class="fa fa-eye"></i>
                                                    Trademark File </a>
                                            </p>
                                        </b-popover>
                                        {{ row.item.store_name }}
                                    </template>
                                    <template #cell(logo)="row">
                                        <span v-if="!row.item.logo">{{ __('no_image') }}</span>
                                        <img v-else :src="$storageUrl + row.item.logo" height="50" />
                                    </template>
                                    <template #cell(created_at)="row">
                                        {{ new Date(row.item.created_at).toLocaleDateString('en-GB') }}
                                    </template>
                                    <template #cell(catWiseEditCommission)="row">
                                        <button class="btn btn-sm btn-primary" @click="edit_record = row.item"
                                            v-if="$can('seller_update')"><i class="fa fa-edit"></i></button>
                                    </template>

                                    <template #cell(status)="row">
                                        <label v-if="row.item.status == 0" class='badge bg-primary'>Registered</label>
                                        <label v-else-if="row.item.status == 1"
                                            class='badge bg-success'>Approved</label>
                                        <label v-else-if="row.item.status == 2" class='badge bg-warning'>Reject</label>
                                        <label v-else-if="row.item.status == 3" class='badge bg-danger'>Deactive</label>
                                        <label v-else-if="row.item.status == 7" class='badge bg-danger'>Removed</label>
                                    </template>

                                    <template #cell(require_products_approval)="row">
                                        <label v-if="row.item.require_products_approval == 1"
                                            class='badge bg-success'>Yes</label>
                                        <label v-else-if="row.item.require_products_approval == 0"
                                            class='badge bg-danger'>No</label>
                                    </template>
                                    <template #cell(actions)="row">

                                        <button class="btn btn-sm btn-success" type="button"
                                            @click="updateStatus(row.index, row.item.id, 1)"
                                            v-if="$can('seller_delete')" v-b-tooltip.hover title="Change Status">
                                            {{ __('approved') }}
                                        </button>
                                        <button class="btn btn-sm btn-danger" type="button"
                                            @click="updateStatus(row.index, row.item.id, 2)"
                                            v-if="$can('seller_delete')" v-b-tooltip.hover title="Change Status">
                                            {{ __('reject') }}
                                        </button>

                                        <!--                                    <router-link :to="{ name: 'EditSeller',params: { id: row.item.id, record : row.item }}" v-b-tooltip.hover title="Edit" class="btn btn-primary btn-sm" v-if="$can('seller_update')" v-b-tooltip.hover :title="__('edit')">
                                        <i class="fa fa-pencil-alt"></i>
                                    </router-link>
                                    <button class="btn btn-sm btn-danger" @click="deleteSeller(row.index,row.item.id)" v-if="$can('seller_delete')" v-b-tooltip.hover :title="__('delete')">
                                        <i class="fa fa-trash"></i>
                                    </button>-->
                                    </template>

                                </b-table>
                            </b-row>

                            <b-row>
                                <b-col md="2" class="my-1">
                                    <b-form-group :label="__('per_page')" label-for="per-page-select"
                                        label-align-sm="right" label-size="sm" class="mb-0">
                                        <b-form-select id="per-page-select" v-model="perPage" :options="pageOptions"
                                            size="sm" class="form-control form-select"></b-form-select>
                                    </b-form-group>
                                </b-col>
                                <b-col md="4" class="my-1" offset-md="6">
                                    <label>{{ __('total_records') }} :- {{ totalRows }} </label>
                                    <b-pagination v-model="currentPage" :total-rows="totalRows" :per-page="perPage"
                                        align="fill" size="sm" class="my-0"></b-pagination>
                                </b-col>
                            </b-row>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Add / Edit -->
        <app-edit-record v-if="edit_record" :record="edit_record" @modalClose="hideModal()"></app-edit-record>

        <!-- Aadhar Details Modal -->
        <b-modal v-model="showAadharModal" :title="'Aadhar Verification Details - ' + (aadharDetails ? aadharDetails.name : '')" size="lg" centered>
            <div v-if="aadharDetails" class="aadhar-details">
                <div class="text-center mb-3">
                    <i class="fa fa-id-card fa-3x text-primary"></i>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-item">
                            <strong>Name:</strong> {{ aadharDetails.name }}
                        </div>
                        <div class="detail-item">
                            <strong>Care Of:</strong> {{ aadharDetails.care_of }}
                        </div>
                        <div class="detail-item">
                            <strong>Gender:</strong> {{ aadharDetails.gender === 'M' ? 'Male' : aadharDetails.gender === 'F' ? 'Female' : aadharDetails.gender }}
                        </div>
                        <div class="detail-item">
                            <strong>Date of Birth:</strong> {{ aadharDetails.dob }}
                        </div>
                        <div class="detail-item">
                            <strong>Year of Birth:</strong> {{ aadharDetails.year_of_birth }}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-item">
                            <strong>Status:</strong> 
                            <span :class="aadharDetails.status === 'VALID' ? 'text-success' : 'text-danger'">
                                {{ aadharDetails.status }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="detail-item">
                            <strong>Address:</strong>
                            <div class="address-box">
                                {{ aadharDetails.address }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <template #modal-footer>
                <div class="w-100 text-center">
                    <b-button variant="secondary" @click="showAadharModal = false">Close</b-button>
                </div>
            </template>
        </b-modal>

        <!-- Bank Details Modal -->
        <b-modal v-model="showBankModal" :title="'Bank Verification Details - ' + (bankDetails ? bankDetails.name : '')" size="lg" centered>
            <div v-if="bankDetails" class="bank-details">
                <div class="text-center mb-3">
                    <i class="fa fa-university fa-3x text-primary"></i>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-item">
                            <strong>Bank Name:</strong> {{ bankDetails.bank_name || 'N/A' }}
                        </div>
                        <div class="detail-item">
                            <strong>Account Number:</strong> {{ bankDetails.account_number ? '****' + bankDetails.account_number.slice(-4) : 'N/A' }}
                        </div>
                        <div class="detail-item">
                            <strong>IFSC Code:</strong> {{ bankDetails.bank_ifsc_code || 'N/A' }}
                        </div>
                        <div class="detail-item">
                            <strong>Account Name:</strong> {{ bankDetails.account_name || 'N/A' }}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-item">
                            <strong>Verification Status:</strong> 
                            <span class="text-success">
                                <i class="fa fa-check-circle"></i> Verified
                            </span>
                        </div>
                        <div v-if="bankDetails.bank_verification_details_array" class="detail-item">
                            <strong>Name at Bank:</strong> {{ bankDetails.bank_verification_details_array.name_at_bank || 'N/A' }}
                        </div>
                        <div v-if="bankDetails.bank_verification_details_array" class="detail-item">
                            <strong>Verification Message:</strong> {{ bankDetails.bank_verification_details_array.message || 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>
            <template #modal-footer>
                <div class="w-100">
                    <b-button variant="secondary" @click="showBankModal = false">Close</b-button>
                </div>
            </template>
        </b-modal>
    </div>
</template>
<script>
import EditRecord from './Commissions/Edit.vue';
export default {
    components: {
        'app-edit-record': EditRecord,
    },
    data: function () {
        return {
            fields: [
                { key: 'id', label: __('id'), sortable: true, sortDirection: 'desc' },
                { key: 'seller_info', label: __('seller_info'), class: 'text-legt', sortable: true, sortDirection: 'desc' },
                { key: 'store_info', label: __('seller_info'), class: 'text-left', sortable: true, sortDirection: 'desc' },
                { key: 'categories_array', label: __('category'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'city.formatted_address', label: __('city'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'logo', label: __('logo'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'other_info', label: __('other_info'), class: 'text-left', sortable: true, sortDirection: 'desc' },
                { key: 'commission', label: __('commission'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'created_at', label: __('date'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'status', label: __('status'), class: 'text-center', sortable: true, sortDirection: 'desc' },
                { key: 'actions', label: __('action') }
            ],
            totalRows: 1,
            currentPage: 1,
            perPage: this.$perPage,
            pageOptions: this.$pageOptions,
            sortBy: '',
            sortDesc: false,
            sortDirection: 'asc',
            filter: null,
            filterOn: [],
            page: 1,

            isLoading: false,
            sectionStyle: 'style_1',
            max_visible_units: 12,
            max_col_in_single_row: 3,
            records: [],
            edit_record: null,

            filterStatus: 0,
            showAadharModal: false,
            aadharDetails: null,
            showBankModal: false,
            bankDetails: null,
        }
    },
    created: function () {
        this.category_id = this.$route.params.id;
        this.$eventBus.$on('recordSaved', (message) => {
            this.showMessage('success', message);
            this.getRecords();
        });
        this.$eventBus.$on('commissionsSaved', (message) => {
            this.showMessage('success', message);
            this.getRecords();
        });
        this.getRecords();
    },
    methods: {
        getRecords() {
            this.isLoading = true;
            axios.get(this.$apiUrl + '/sellers', {
                params: {
                    filterStatus: this.filterStatus
                }
            }).then((response) => {
                this.isLoading = false
                let data = response.data;
                this.records = data.data;
                this.totalRows = this.records.length
            });
        },


        updateStatus(index, id, selectedStatus) {
            this.$swal.fire({
                title: "Are you Sure?",
                text: "You want be able to revert this",
                confirmButtonText: "Yes, Sure",
                cancelButtonText: "Cancel",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(async result => {
                if (result.value) {
                    let remarks = "";
                    if (selectedStatus === 2) {
                        const { value: text } = await this.$swal.fire({
                            title: 'Remarks',
                            input: 'textarea',
                            /*inputLabel: 'Remarks',*/
                            inputPlaceholder: 'Type your remarks here...',
                            inputAttributes: {
                                'aria-label': 'Type your remarks here'
                            },
                            confirmButtonText: "Submit",
                            cancelButtonText: "Cancel",
                            showCancelButton: true,

                            inputValidator: (value) => {
                                return new Promise((resolve) => {
                                    if (value !== '') {
                                        resolve()
                                    } else {
                                        resolve('The Remarks field is required')
                                    }
                                })
                            }
                        })
                        if (text) {
                            remarks = text;
                        }
                    }
                    if (selectedStatus === 1 || (selectedStatus === 2 && remarks !== "")) {
                        this.isLoading = true
                        let postData = {
                            id: id,
                            status: selectedStatus,
                            remark: remarks
                        }
                        axios.post(this.$apiUrl + '/sellers/update-status', postData)
                            .then((response) => {
                                this.isLoading = false
                                let data = response.data;
                                //this.records.splice(index, 1)
                                this.getRecords();
                                //this.showSuccess(data.message)
                                this.showMessage('success', data.message);
                            });
                    }
                }
            });
        },

        deleteSeller(index, id) {
            this.$swal.fire({
                title: "Are you Sure?",
                text: "You want be able to revert this",
                confirmButtonText: "Yes, Sure",
                cancelButtonText: "Cancel",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true
                    let postData = {
                        id: id
                    }
                    axios.post(this.$apiUrl + '/sellers/delete', postData)
                        .then((response) => {
                            this.isLoading = false
                            let data = response.data;
                            this.records.splice(index, 1)
                            this.showSuccess(data.message)
                        });
                }
            });
        },
        updateSellerCommission() {
            this.$swal.fire({
                title: "Are you sure you want to credit seller commission?",
                text: "You want be able to revert this",
                confirmButtonText: "Yes, Sure",
                cancelButtonText: "Cancel",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true
                    axios.get(this.$apiUrl + '/sellers/updateCommission')
                        .then((response) => {
                            let data = response.data;
                            if (data.status === 1) {
                                this.showSuccess(data.message)
                            } else {
                                this.showError(data.message);
                            }
                            this.isLoading = false
                        });
                }
            });
        },
        hideModal() {
            this.edit_record = false
        },
        showAadharDetails(aadharDetails) {
            console.log('showAadharDetails called with:', aadharDetails);
            console.log('Type of aadharDetails:', typeof aadharDetails);
            
            try {
                // Handle both string and object formats
                if (typeof aadharDetails === 'string') {
                    console.log('Processing as string');
                    if (aadharDetails.trim() === '') {
                        this.showMessage('error', 'No Aadhar verification details available');
                        return;
                    }
                    this.aadharDetails = JSON.parse(aadharDetails);
                    console.log('Parsed aadharDetails:', this.aadharDetails);
                } else if (aadharDetails && typeof aadharDetails === 'object') {
                    console.log('Processing as object');
                    this.aadharDetails = aadharDetails;
                    console.log('Set aadharDetails:', this.aadharDetails);
                } else {
                    console.log('Invalid data type');
                    this.showMessage('error', 'Invalid Aadhar verification details');
                    return;
                }
                
                // Validate required fields
                if (!this.aadharDetails.name) {
                    this.showMessage('warning', 'Aadhar verification details may be incomplete');
                }
                
                console.log('Setting showAadharModal to true');
                this.showAadharModal = true;
                console.log('showAadharModal is now:', this.showAadharModal);
            } catch (error) {
                console.error('Error parsing Aadhar details:', error);
                this.showMessage('error', 'Failed to load Aadhar verification details');
            }
        },
        
        showBankDetails(seller) {
            console.log('showBankDetails called with:', seller);
            
            if (!seller.is_bank_verified) {
                this.showMessage('warning', 'Bank account is not verified');
                return;
            }
            
            this.bankDetails = seller;
            this.showBankModal = true;
        },
        parseHtml(html) {
            return html.replace(/<[^>]*>?/g, '');
        }
    }
};
</script>

<style scoped>
.aadhar-details {
    padding: 15px;
}

.detail-item {
    margin-bottom: 15px;
    padding: 10px;
    border-bottom: 1px solid #eee;
}

.detail-item:last-child {
    border-bottom: none;
}

.detail-item strong {
    color: #495057;
    font-weight: 600;
    min-width: 120px;
    display: inline-block;
}

.address-box {
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
    border-left: 4px solid #007bff;
    margin-top: 5px;
    font-size: 14px;
    line-height: 1.5;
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
}
</style>
