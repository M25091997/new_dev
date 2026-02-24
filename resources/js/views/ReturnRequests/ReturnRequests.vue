<template>
    <div>
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>Return Requests</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                                <li class="breadcrumb-item active" aria-current="page">Return Requests</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
            <section class="section">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Return Requests</h4>
                    </div>
                    <div class="card-body">

                        <b-row class="mb-2">
                            <b-col md="3" offset-md="8">
                                <h6 class="box-title">{{ __('search') }}</h6>
                                <b-form-input id="filter-input" v-model="filter" type="search"
                                              :placeholder="__('search')"></b-form-input>
                            </b-col>
                            <b-col md="1" class="text-center">
                                <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')" @click="getReturnRequests()">
                                    <i class="fa fa-refresh" aria-hidden="true"></i>
                                </button>
                            </b-col>
                        </b-row>

                        <b-table
                            :items="returnRequests"
                            :fields="fields"
                            :current-page="currentPage"
                            :per-page="perPage"
                            :filter="filter"
                            :filter-included-fields="filterOn"
                            :sort-by.sync="sortBy"
                            :sort-desc.sync="sortDesc"
                            :sort-direction="sortDirection"
                            :bordered="true"
                            :busy="isLoading"
                            stacked="md"
                            show-empty
                            small>

                            <template #table-busy>
                                <div class="text-center text-black my-2">
                                    <b-spinner class="align-middle"></b-spinner>
                                    <strong>{{ __('loading') }}...</strong>
                                </div>
                            </template>

                            <template #cell(customer)="row">
                                <div v-if="row.item.customer">
                                    <strong>{{ row.item.customer.name }}</strong><br>
                                    <small class="text-muted">{{ row.item.customer.mobile }}</small>
                                </div>
                            </template>

                            <template #cell(product)="row">
                                <div v-if="row.item.product">
                                    <strong>{{ row.item.product.name }}</strong><br>
                                    <small class="text-muted">Variant: {{ row.item.product.variant_name }}</small>
                                </div>
                            </template>

                            <template #cell(reason)="row">
                                <div style="max-width: 300px;">
                                    {{ row.item.reason || 'N/A' }}
                                </div>
                            </template>

                            <template #cell(video)="row">
                                <div v-if="row.item.video_url">
                                    <b-button variant="info" size="sm" @click="showVideoModal(row.item.video_url)" v-b-tooltip.hover title="View Video">
                                        <i class="fa fa-video"></i> View Video
                                    </b-button>
                                </div>
                                <span v-else class="text-muted">No Video</span>
                            </template>

                            <template #cell(refund_method)="row">
                                <div v-if="row.item.refund_method">
                                    <span v-if="row.item.refund_method === 'same_as_payment'" class="badge bg-primary">Same as Payment</span>
                                    <span v-else-if="row.item.refund_method === 'bank_transfer'" class="badge bg-info">Bank Transfer</span>
                                    <span v-else-if="row.item.refund_method === 'upi'" class="badge bg-success">UPI</span>
                                    <span v-else class="badge bg-secondary">{{ row.item.refund_method }}</span>
                                    <div v-if="row.item.refund_method === 'upi' && row.item.upi_id" class="mt-1">
                                        <small class="text-muted">{{ row.item.upi_id }}</small>
                                    </div>
                                </div>
                                <span v-else class="text-muted">N/A</span>
                            </template>

                            <template #cell(delivery_boy)="row">
                                <div v-if="row.item.delivery_boy">
                                    <strong>{{ row.item.delivery_boy.name }}</strong><br>
                                    <small class="text-muted">{{ row.item.delivery_boy.mobile }}</small>
                                    <div v-if="row.item.actual_pickup_date" class="mt-1">
                                        <small class="badge bg-success">Picked Up</small><br>
                                        <small class="text-muted">{{ new Date(row.item.actual_pickup_date).toLocaleString() }}</small>
                                    </div>
                                </div>
                                <span v-else class="text-muted">Not Assigned</span>
                            </template>

                            <template #cell(request_status)="row">
                                <span v-if="row.item.request_status === 'processing'" class="badge bg-secondary">{{ row.item.status_message || 'Processing' }}</span>
                                <span v-else-if="row.item.request_status === 'seller_verification'" class="badge bg-info">{{ row.item.status_message || 'Seller Verification' }}</span>
                                <span v-else-if="row.item.request_status === 'accepted'" class="badge bg-primary">{{ row.item.status_message || 'Accepted' }}</span>
                                <span v-else-if="row.item.request_status === 'rejected'" class="badge bg-danger">{{ row.item.status_message || 'Rejected' }}</span>
                                <span v-else-if="row.item.request_status === 'scheduled'" class="badge bg-warning">{{ row.item.status_message || 'Scheduled' }}</span>
                                <span v-else-if="row.item.request_status === 'pickup_scheduled'" class="badge bg-warning">{{ row.item.status_message || 'Pickup Scheduled' }}</span>
                                <span v-else-if="row.item.request_status === 'picked_up'" class="badge bg-success">{{ row.item.status_message || 'Picked Up' }}</span>
                                <span v-else-if="row.item.request_status === 'completed'" class="badge bg-success">{{ row.item.status_message || 'Completed' }}</span>
                                <span v-else-if="row.item.request_status === 'cancelled'" class="badge bg-dark">{{ row.item.status_message || 'Cancelled' }}</span>
                                <span v-else class="badge bg-secondary">{{ row.item.status_message || row.item.request_status }}</span>
                            </template>

                            <template #cell(submitted_at)="row">
                                {{ row.item.submitted_at ? new Date(row.item.submitted_at).toLocaleString() : 'N/A' }}
                            </template>

                            <template #cell(actions)="row">
                                <button class="btn btn-sm btn-info mr-1" @click="viewDetails(row.item)" v-b-tooltip.hover :title="__('view')">
                                    <i class="fa fa-eye"></i>
                                </button>
                                <button 
                                    class="btn btn-sm btn-success mr-1" 
                                    @click="schedulePickup(row.item)" 
                                    v-if="row.item.request_status === 'accepted' && $can('return_request_update')" 
                                    v-b-tooltip.hover 
                                    title="Schedule Pickup">
                                    <i class="fa fa-calendar-alt"></i> Schedule
                                </button>
                                <button class="btn btn-sm btn-secondary" @click="edit_record = row.item" v-if="$can('return_request_update')" v-b-tooltip.hover :title="__('edit')"><i class="fa fa-pencil-alt"></i></button>
                                <button class="btn btn-sm btn-danger" @click="deleteReturnRequests(row.index,row.item.id)" v-if="$can('return_request_delete')" v-b-tooltip.hover :title="__('delete')"><i class="fa fa-trash"></i></button>
                            </template>

                        </b-table>

                        <!-- Video Modal -->
                        <b-modal ref="video-modal" title="Return Request Video" size="lg" hide-footer>
                            <div class="text-center">
                                <video v-if="selectedVideoUrl" :src="selectedVideoUrl" controls style="max-width: 100%; height: auto;">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        </b-modal>

                        <!-- Details Modal -->
                        <b-modal ref="details-modal" title="Return Request Details" size="lg" hide-footer>
                            <div v-if="selectedDetails">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <h6>Customer Information</h6>
                                        <p><strong>Name:</strong> {{ selectedDetails.customer ? selectedDetails.customer.name : 'N/A' }}</p>
                                        <p><strong>Mobile:</strong> {{ selectedDetails.customer ? selectedDetails.customer.mobile : 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Product Information</h6>
                                        <p><strong>Product:</strong> {{ selectedDetails.product ? selectedDetails.product.name : 'N/A' }}</p>
                                        <p><strong>Variant:</strong> {{ selectedDetails.product ? selectedDetails.product.variant_name : 'N/A' }}</p>
                                        <p><strong>Quantity:</strong> {{ selectedDetails.product ? selectedDetails.product.quantity : 'N/A' }}</p>
                                        <p><strong>Price:</strong> {{ selectedDetails.product ? $currency + ' ' + selectedDetails.product.price : 'N/A' }}</p>
                                    </div>
                                </div>
                                <div class="row mb-3" v-if="selectedDetails.delivery_boy">
                                    <div class="col-md-12">
                                        <h6>Delivery Boy Information</h6>
                                        <p><strong>Name:</strong> {{ selectedDetails.delivery_boy.name }}</p>
                                        <p><strong>Mobile:</strong> {{ selectedDetails.delivery_boy.mobile }}</p>
                                        <p v-if="selectedDetails.actual_pickup_date">
                                            <strong>Picked Up At:</strong> {{ new Date(selectedDetails.actual_pickup_date).toLocaleString() }}
                                        </p>
                                    </div>
                                </div>
                                <div class="row mb-3" v-else>
                                    <div class="col-md-12">
                                        <h6>Delivery Boy Information</h6>
                                        <p class="text-muted">Not Assigned</p>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <h6>Return Reason</h6>
                                        <p>{{ selectedDetails.reason || 'N/A' }}</p>
                                    </div>
                                </div>
                                <div class="row mb-3" v-if="selectedDetails.video_url">
                                    <div class="col-md-12">
                                        <h6>Video</h6>
                                        <video :src="selectedDetails.video_url" controls style="max-width: 100%; height: auto;">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <h6>Status</h6>
                                        <span v-if="selectedDetails.request_status === 'processing'" class="badge bg-secondary">{{ selectedDetails.status_message || 'Processing' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'seller_verification'" class="badge bg-info">{{ selectedDetails.status_message || 'Seller Verification' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'accepted'" class="badge bg-primary">{{ selectedDetails.status_message || 'Accepted' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'rejected'" class="badge bg-danger">{{ selectedDetails.status_message || 'Rejected' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'scheduled'" class="badge bg-warning">{{ selectedDetails.status_message || 'Scheduled' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'pickup_scheduled'" class="badge bg-warning">{{ selectedDetails.status_message || 'Pickup Scheduled' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'picked_up'" class="badge bg-success">{{ selectedDetails.status_message || 'Picked Up' }}</span>
                                        <span v-else-if="selectedDetails.request_status === 'completed'" class="badge bg-success">{{ selectedDetails.status_message || 'Completed' }}</span>
                                        <span v-else class="badge bg-secondary">{{ selectedDetails.status_message || selectedDetails.request_status }}</span>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Submitted At</h6>
                                        <p>{{ selectedDetails.submitted_at ? new Date(selectedDetails.submitted_at).toLocaleString() : 'N/A' }}</p>
                                    </div>
                                </div>
                                <div class="row mb-3" v-if="selectedDetails.refund_method">
                                    <div class="col-md-12">
                                        <h6>Refund Information</h6>
                                        <p><strong>Refund Method:</strong> 
                                            <span v-if="selectedDetails.refund_method === 'same_as_payment'" class="badge bg-primary">Same as Payment Method</span>
                                            <span v-else-if="selectedDetails.refund_method === 'bank_transfer'" class="badge bg-info">Bank Transfer</span>
                                            <span v-else-if="selectedDetails.refund_method === 'upi'" class="badge bg-success">UPI</span>
                                            <span v-else class="badge bg-secondary">{{ selectedDetails.refund_method }}</span>
                                        </p>
                                        
                                        <div v-if="selectedDetails.refund_method === 'bank_transfer' && selectedDetails.bank_details" class="mt-2 p-3 bg-light rounded">
                                            <h6 class="mb-2">Bank Details:</h6>
                                            <p><strong>Account Holder Name:</strong> {{ selectedDetails.bank_details.account_holder_name || 'N/A' }}</p>
                                            <p><strong>Account Number:</strong> {{ selectedDetails.bank_details.account_number || 'N/A' }}</p>
                                            <p><strong>IFSC Code:</strong> {{ selectedDetails.bank_details.ifsc_code || 'N/A' }}</p>
                                            <p><strong>Bank Name:</strong> {{ selectedDetails.bank_details.bank_name || 'N/A' }}</p>
                                        </div>
                                        
                                        <div v-if="selectedDetails.refund_method === 'upi' && selectedDetails.upi_id" class="mt-2 p-3 bg-light rounded">
                                            <h6 class="mb-2">UPI Details:</h6>
                                            <p><strong>UPI ID:</strong> {{ selectedDetails.upi_id }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-modal>

                        <b-row>
                            <b-col  md="2" class="my-1">
                                <b-form-group
                                    :label="__('per_page')"
                                    label-for="per-page-select"
                                    label-align-sm="right"
                                    label-size="sm"
                                    class="mb-0">
                                    <b-form-select
                                        id="per-page-select"
                                        v-model="perPage"
                                        :options="pageOptions"
                                        size="sm"
                                        class="form-control form-select"
                                    ></b-form-select>
                                </b-form-group>
                            </b-col>
                            <b-col  md="4" class="my-1" offset-md="6">
                                <b-pagination
                                    v-model="currentPage"
                                    :total-rows="totalRows"
                                    :per-page="perPage"
                                    align="fill"
                                    size="sm"
                                    class="my-0"
                                ></b-pagination>
                            </b-col>
                        </b-row>

                    </div>
                </div>
            </section>
        </div>
        <!-- Add / Edit -->
        <app-edit-record
            v-if="create_new || edit_record"
            :record="edit_record"
            @modalClose="hideModal()"
        ></app-edit-record>
    </div>
</template>
<script>
import EditRecord from './Edit';
export default {
    components: {
        'app-edit-record' : EditRecord,
    },
    data: function() {
        return {
            fields: [
                { key: 'id', label: 'ID', sortable: true, sortDirection: 'desc' },
                { key: 'customer', label: 'Customer', sortable: false, class: 'text-left' },
                { key: 'product', label: 'Product', sortable: false, class: 'text-left' },
                { key: 'reason', label: 'Reason', sortable: false, class: 'text-left' },
                { key: 'video', label: 'Video', sortable: false, class: 'text-center' },
                { key: 'delivery_boy', label: 'Delivery Boy', sortable: false, class: 'text-left' },
                { key: 'request_status', label: 'Status', sortable: true, class: 'text-center' },
                { key: 'submitted_at', label: 'Submitted At', sortable: true, class: 'text-center' },
                { key: 'actions', label: 'Actions', class: 'text-center' }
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
            sectionStyle : 'style_1',
            max_visible_units : 12,
            max_col_in_single_row : 3,
            create_new : null,
            edit_record : null,
            returnRequests: [],
            selectedVideoUrl: null,
            selectedDetails: null,
            scheduleForm: {
                return_request_id: null,
                scheduled_pickup_date: ''
            },
            isScheduling: false,
        }
    },
    computed: {
        sortOptions() {
            // Create an options list from our fields
            return this.fields
                .filter(f => f.sortable)
                .map(f => {
                    return { text: f.label, value: f.key }
                })
        },
        minPickupDate() {
            // Set minimum date to now (in local datetime format)
            const now = new Date()
            now.setMinutes(now.getMinutes() + 1) // Add 1 minute to avoid "past date" error
            return now.toISOString().slice(0, 16)
        }
    },
    mounted() {
        // Set the initial number of items
        this.totalRows = this.returnRequests.length
    },
    created: function() {
        this.$eventBus.$on('returnRequestSaved', (message) => {
            //this.showSuccess(message);
            this.showMessage("success", message);
            this.getReturnRequests();
            this.create_new = null;
        });
        this.getReturnRequests();
    },
    methods: {
        getReturnRequests(){
            this.isLoading = true
            axios.get(this.$apiUrl + '/return_requests')
                .then((response) => {
                    this.returnRequests = response.data.data;
                    this.totalRows = this.returnRequests.length;
                    this.isLoading = false;
                });
        },
        deleteReturnRequests(index, id){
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
                        id : id
                    }
                    axios.post(this.$apiUrl + '/return_requests/delete',postData)
                        .then((response) => {
                            this.isLoading = false
                            this.returnRequests.splice(index, 1)
                            this.showSuccess(response.data.message)
                        });
                }
            });
        },
        hideModal() {
            this.create_new = false
            this.edit_record = false
        },
        showVideoModal(videoUrl) {
            this.selectedVideoUrl = videoUrl
            this.$refs['video-modal'].show()
        },
        viewDetails(item) {
            this.selectedDetails = item
            this.$refs['details-modal'].show()
        },
        schedulePickup(item) {
            this.scheduleForm.return_request_id = item.id
            this.scheduleForm.scheduled_pickup_date = ''
            this.$refs['schedule-pickup-modal'].show()
        },
        resetScheduleForm() {
            this.scheduleForm = {
                return_request_id: null,
                scheduled_pickup_date: ''
            }
            this.isScheduling = false
        },
        saveSchedulePickup() {
            if (!this.scheduleForm.scheduled_pickup_date) {
                this.showError('Please select pickup date and time')
                return
            }

            // Convert local datetime to ISO format for API
            const scheduledDate = new Date(this.scheduleForm.scheduled_pickup_date)
            if (scheduledDate <= new Date()) {
                this.showError('Pickup date must be in the future')
                return
            }

            this.isScheduling = true
            const formData = {
                return_request_id: this.scheduleForm.return_request_id,
                scheduled_pickup_date: scheduledDate.toISOString().slice(0, 19).replace('T', ' ')
            }

            axios.post(this.$apiUrl + '/return_requests/admin/schedule-pickup', formData)
                .then((response) => {
                    this.isScheduling = false
                    if (response.data.status === 1 || !response.data.error) {
                        this.showSuccess(response.data.message || 'Pickup scheduled successfully')
                        this.$refs['schedule-pickup-modal'].hide()
                        this.getReturnRequests()
                    } else {
                        this.showError(response.data.message || 'Failed to schedule pickup')
                    }
                })
                .catch(error => {
                    this.isScheduling = false
                    const errorMessage = error.response?.data?.message || error.message || 'Failed to schedule pickup'
                    this.showError(errorMessage)
                })
        },
    }
};
</script>
