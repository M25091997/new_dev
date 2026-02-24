<template>
    <div>
        <div class="page-heading">
            <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>{{ __('manage_sellers') }}</h3>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ __('manage_sellers') }}</li>
                    </ol>
                </nav>
            </div>
        </div>
            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ __('sellers') }}</h4>
                            <span class="pull-right">
                                <!-- <a href="javascript:void(0)" @click="updateSellerCommission()" class="btn btn-primary" v-b-tooltip.hover  title="If you found seller commission not crediting using cron job you can update seller commission from here!">Update seller commission</a> -->
                                <router-link to="/sellers/create" class="btn btn-primary" v-b-tooltip.hover  title="Add New Seller" v-if="$can('seller_create')">{{ __('add_seller') }}</router-link>
                            </span>
                        </div>
                        <div class="card-body">

                            <b-row>
                                <b-col md="3">
                                    <div class="form-group">
                                        <h6 for="filterStatus">{{ __('filter_seller_by_status') }}</h6>
                                        <select id="filterStatus" name="filterStatus" v-model="filterStatus" @change="getRecords()" class="form-control form-select">
                                            <option value=""> {{ __('all') }}</option>
                                            <option value="0"> {{ __('registered') }}</option>
                                            <option value="1"> {{ __('approve') }}</option>
                                            <option value="2"> {{ __('not_approved') }}</option>
                                            <option value="3"> {{ __('deactivate') }}</option>
                                            <option value="7"> {{ __('removed') }}</option>
                                            <option value="10"> {{ __('offline') }}</option>
                                        </select>
                                    </div>
                                </b-col>
                                <b-col md="3">
                                    <div class="form-group">
                                        <h6 class="box-title">{{ __('search') }}</h6>
                                        <div class="input-group">
                                            <b-form-input
                                                id="filter-input"
                                                v-model="search"
                                                type="search"
                                                placeholder="Search by name, email, store name..."
                                            ></b-form-input>
                                            <button 
                                                v-if="search" 
                                                class="btn btn-outline-secondary" 
                                                type="button" 
                                                @click="clearSearch"
                                                v-b-tooltip.hover 
                                                :title="__('clear_search')"
                                            >
                                                <i class="fa fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </b-col>
                                <b-col md="2">
                                    <div class="form-group">
                                        <h6 class="box-title">{{ __('sort_by') }}</h6>
                                        <select v-model="sortBy" @change="getRecords()" class="form-control form-select">
                                            <option value="id">{{ __('id') }}</option>
                                            <option value="name">{{ __('name') }}</option>
                                            <option value="store_name">{{ __('store_name') }}</option>
                                            <option value="email">{{ __('email') }}</option>
                                            <option value="status">{{ __('status') }}</option>
                                            <option value="created_at">{{ __('created_at') }}</option>
                                        </select>
                                    </div>
                                </b-col>
                                <b-col md="2">
                                    <div class="form-group">
                                        <h6 class="box-title">{{ __('sort_order') }}</h6>
                                        <select v-model="sortOrder" @change="getRecords()" class="form-control form-select">
                                            <option value="asc">{{ __('ascending') }}</option>
                                            <option value="desc">{{ __('descending') }}</option>
                                        </select>
                                    </div>
                                </b-col>
                                <b-col md="1" class="text-center">
                                    <div class="form-group">
                                        <h6 class="box-title">&nbsp;</h6>
                                        <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')" @click="getRecords()" :disabled="isLoading">
                                            <i v-if="!isLoading" class="fa fa-refresh" aria-hidden="true"></i>
                                            <i v-else class="fa fa-spinner fa-spin" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </b-col>
                                <b-col md="1" class="text-center">
                                    <div class="form-group">
                                        <h6 class="box-title">&nbsp;</h6>
                                        <button class="btn btn-success" v-b-tooltip.hover :title="__('search')" @click="getRecords()" :disabled="isLoading">
                                            <i v-if="!isLoading" class="fa fa-search" aria-hidden="true"></i>
                                            <i v-else class="fa fa-spinner fa-spin" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </b-col>
                            </b-row>
                            <b-row class="table-responsive">
                            <b-table
                                :items="records"
                                :fields="fields"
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
                                
                                <template #empty>
                                    <div class="text-center text-muted my-4">
                                        <i class="fa fa-search fa-3x mb-3"></i>
                                        <h5>{{ __('no_records_found') }}</h5>
                                        <p>{{ __('try_adjusting_your_search_criteria') }}</p>
                                    </div>
                                </template>

                                <template #cell(email)="row">
                                    {{ row.item.email | emailMask }}
                                </template>
                                <template #cell(mobile)="row">
                                    {{ row.item.mobile | mobileMask }}
                                </template>

                                <template #cell(logo)="row">
                                    <span v-if="!row.item.logo"> {{ __('no_image') }}</span>
                                    <img v-else :src="$storageUrl + row.item.logo" height="50" />
                                </template>
                                <template #cell(catWiseEditCommission)="row">
                                    <button class="btn btn-sm btn-primary" @click="edit_record = row.item" v-if="$can('seller_update')"><i class="fa fa-edit"></i></button>
                                </template>

                                <template #cell(status)="row">
                                    <label v-if="row.item.status == 0" class='badge bg-primary'>{{ __('registered') }}</label>
                                    <label v-else-if="row.item.status == 1" class='badge bg-success'>{{ __('approved') }}</label>
                                    <label v-else-if="row.item.status == 2" class='badge bg-warning'>{{ __('not_approved') }}</label>
                                    <label v-else-if="row.item.status == 3" class='badge bg-danger'> {{ __('deactive') }}</label>
                                    <label v-else-if="row.item.status == 7" class='badge bg-danger'> {{ __('removed') }}</label>
                                    <label v-else-if="row.item.status == 10" class='badge bg-danger'> {{ __('offline') }}</label>
                                </template>
                                <template #cell(require_products_approval)="row">
                                    <label v-if="row.item.require_products_approval == 1" class='badge bg-success'> {{ __('yes') }}</label>
                                    <label v-else-if="row.item.require_products_approval == 0" class='badge bg-danger'> {{ __('no') }}</label>
                                </template>
                                <template #cell(average_rating)="row">
                                    <div class="d-flex align-items-center justify-content-center">
                                        <span v-if="row.item.average_rating > 0" class="badge bg-warning text-dark me-2">
                                            <i class="fa fa-star"></i> {{ row.item.average_rating || 0 }} ({{ row.item.total_ratings || 0 }})
                                        </span>
                                        <span v-else class="text-muted">-</span>
                                        <button 
                                            class="btn btn-sm btn-info ms-2" 
                                            @click="showRatingsModal(row.item)" 
                                            v-b-tooltip.hover 
                                            :title="__('view_ratings')"
                                        >
                                            <i class="fa fa-eye"></i>
                                        </button>
                                    </div>
                                </template>
                                <template #cell(store_status)="row">
                                    <label v-if="Number(row.item.status) === 1" class='badge bg-success'>
                                        <i class="fa fa-check-circle"></i> {{ __('online') }}
                                    </label>
                                    <label v-else class='badge bg-secondary'>
                                        <i class="fa fa-times-circle"></i> {{ __('offline') }}
                                    </label>
                                    <button 
                                        class="btn btn-sm btn-info ml-2" 
                                        @click="toggleStoreStatus(row.item)" 
                                        v-b-tooltip.hover 
                                        :title="Number(row.item.status) === 1 ? __('set_offline') : __('set_online')"
                                        v-if="$can('seller_update')"
                                    >
                                        <i :class="Number(row.item.status) === 1 ? 'fa fa-toggle-on' : 'fa fa-toggle-off'"></i>
                                    </button>
                                </template>
                                <template #cell(actions)="row">
                                    <router-link :to="{ name: 'EditSeller',params: { id: row.item.id, record : row.item }}" v-b-tooltip.hover :title="__('edit')" class="btn btn-primary btn-sm" v-if="$can('seller_update')">
                                        <i class="fa fa-pencil-alt"></i>
                                    </router-link>
                                    <button class="btn btn-sm btn-danger" @click="deleteSeller(row.index,row.item.id)" v-if="$can('seller_delete')" v-b-tooltip.hover :title="__('delete')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </template>

                            </b-table>
                            </b-row>

                            <b-row>
                                <b-col md="2" class="my-1">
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
                                <b-col md="4" class="my-1" offset-md="6">
                                    <label>{{__('total_records')}} :- {{ totalRows }} 
                                        <span v-if="search" class="text-muted">({{ __('filtered_results') }})</span>
                                    </label>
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
                </div>
            </div>
        </div>
        <!-- Add / Edit -->
        <app-edit-record
            v-if="edit_record"
            :record="edit_record"
            @modalClose="hideModal()"
        ></app-edit-record>

        <!-- Ratings Modal -->
        <b-modal 
            v-model="showRatings" 
            :title="ratingsModalTitle" 
            size="lg" 
            centered
            scrollable
        >
            <div v-if="ratingsLoading" class="text-center p-4">
                <b-spinner></b-spinner>
                <p class="mt-2">{{ __('loading') }}...</p>
            </div>
            <div v-else>
                <div class="mb-3 p-3 bg-light rounded">
                    <h5>{{ __('rating_summary') }}</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>{{ __('average_rating') }}:</strong> 
                            <span class="badge bg-warning text-dark ms-2">
                                <i class="fa fa-star"></i> {{ ratingsData.average_rating || 0 }}
                            </span>
                        </div>
                        <div class="col-md-6">
                            <strong>{{ __('total_ratings') }}:</strong> 
                            <span class="badge bg-info ms-2">{{ ratingsData.total_ratings || 0 }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="ratingsData.rating_list && ratingsData.rating_list.length > 0">
                    <h6 class="mb-3">{{ __('all_ratings') }}</h6>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('delivery_boy') }}</th>
                                    <th>{{ __('rating') }}</th>
                                    <th>{{ __('review') }}</th>
                                    <th>{{ __('order') }}</th>
                                    <th>{{ __('date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="rating in ratingsData.rating_list" :key="rating.id">
                                    <td>
                                        <strong>{{ rating.delivery_boy ? rating.delivery_boy.name : '-' }}</strong><br>
                                        <small class="text-muted">{{ rating.delivery_boy ? rating.delivery_boy.mobile : '-' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fa fa-star"></i> {{ rating.rate }}
                                        </span>
                                    </td>
                                    <td>{{ rating.review || '-' }}</td>
                                    <td>{{ rating.order ? rating.order.order_number : '-' }}</td>
                                    <td>{{ rating.created_at | formatDate }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-else class="text-center p-4 text-muted">
                    <i class="fa fa-star-o fa-3x mb-2"></i>
                    <p>{{ __('no_ratings_found') }}</p>
                </div>
            </div>
            <template #modal-footer>
                <b-button variant="secondary" @click="showRatings = false">{{ __('close') }}</b-button>
            </template>
        </b-modal>
    </div>
</template>
<script>
import EditRecord from './Commissions/Edit.vue';
export default {
    components: {
        'app-edit-record' : EditRecord,
    },
    data: function() {
        return {
            fields: [
                { key: 'id', label:  __('id') , sortable: false },
                { key: 'name', label:  __('name'), class: 'text-center', sortable: false },
                { key: 'store_name', label:  __('store_name'), class: 'text-center', sortable: false },
                { key: 'email', label:  __('email'), class: 'text-center', sortable: false },
                { key: 'mobile', label:  __('mobile'), class: 'text-center', sortable: false },
                { key: 'balance', label:  __('balance'), class: 'text-center', sortable: false },
                { key: 'logo', label:  __('logo'), class: 'text-center', sortable: false },
                { key: 'commission', label:  __('commission'), class: 'text-center', sortable: false },
                { key: 'categories_array', label:  __('categories'), class: 'text-center', sortable: false },
                { key: 'average_rating', label:  __('rating'), class: 'text-center', sortable: false },
                { key: 'status', label:  __('status'), class: 'text-center', sortable: false },
                { key: 'store_status', label:  __('store_status'), class: 'text-center', sortable: false },
                { key: 'require_products_approval', label:  __('require_products_approval'), class: 'text-center', sortable: false },
                { key: 'actions', label:  __('action') }
            ],
            totalRows: 0,
            currentPage: 1,
            perPage: 10,
            pageOptions: this.$pageOptions || [10, 20, 50, 100],
            sortBy: 'id',
            sortOrder: 'desc',
            search: '',
            isLoading: false,
            records: [],
            edit_record : null,
            filterStatus : "",
            searchTimeout: null,
            showRatings: false,
            ratingsModalTitle: '',
            ratingsData: {
                average_rating: 0,
                total_ratings: 0,
                rating_list: []
            },
            ratingsLoading: false,
            selectedSeller: null
        }
    },
    created: function() {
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
    watch: {
        search: function() {
            this.debouncedSearch();
        },
        filterStatus: function() {
            this.currentPage = 1;
            this.getRecords();
        },
        sortBy: function() {
            this.currentPage = 1;
            this.getRecords();
        },
        sortOrder: function() {
            this.currentPage = 1;
            this.getRecords();
        },
        currentPage: function(newPage, oldPage) {
            // Only fetch if page actually changed (avoid initial load duplicate call)
            if (newPage !== oldPage && oldPage !== null) {
                this.getRecords();
            }
        },
        perPage: function() {
            // Reset to page 1 when per page changes
            this.currentPage = 1;
            this.getRecords();
        }
    },
    methods: {
        getRecords(){
            this.isLoading = true;
            axios.get(this.$apiUrl + '/sellers', {
                params: {
                    filterStatus: this.filterStatus,
                    search: this.search,
                    sortBy: this.sortBy,
                    sortOrder: this.sortOrder,
                    page: this.currentPage,
                    perPage: this.perPage
                }
            }).then((response) => {
                this.isLoading = false;
                let data = response.data;
                this.records = data.data;
                this.totalRows = data.total || data.data.length;
            }).catch((error) => {
                this.isLoading = false;
                console.error('Error fetching sellers:', error);
                this.showMessage('error', 'Error fetching sellers data');
            });
        },
        deleteSeller(index, id){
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
                    axios.post(this.$apiUrl + '/sellers/delete',postData)
                        .then((response) => {
                            this.isLoading = false
                            let data = response.data;
                            this.records.splice(index, 1)
                            //this.showSuccess(data.message)
                            this.showMessage('success', data.message);
                        });
                }
            });
        },
        updateSellerCommission(){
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
                                //this.showSuccess(data.message)
                                this.showMessage('success', data.message);
                            }else{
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
        debouncedSearch: function() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                this.currentPage = 1; // Reset to first page when searching
                this.getRecords();
            }, 500);
        },
        clearSearch: function() {
            this.search = '';
            this.currentPage = 1;
            this.getRecords();
        },
        toggleStoreStatus: function(seller) {
            // Toggle between 1 (online) and 10 (offline)
            // Check current status: if 1 then set to 10 (offline), otherwise set to 1 (online)
            // Use Number() to ensure we're comparing numbers (handles both string and number)
            const currentStatus = Number(seller.status);
            const newStatus = (currentStatus === 1) ? 10 : 1;
            const statusText = newStatus === 1 ? 'online' : 'offline';
            
            this.$swal.fire({
                title: "Are you sure?",
                text: `Do you want to set store ${statusText}?`,
                confirmButtonText: "Yes, Sure",
                cancelButtonText: "Cancel",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true;
                    axios.post(this.$apiUrl + '/sellers/toggle-store-status', {
                        seller_id: seller.id,
                        status: newStatus
                    })
                    .then((response) => {
                        this.isLoading = false;
                        let data = response.data;
                        if (data.status === 1) {
                            // Update the local record - use Vue.set for reactivity
                            this.$set(seller, 'status', parseInt(newStatus));
                            this.showMessage('success', data.message || `Store set to ${statusText} successfully`);
                        } else {
                            this.showMessage('error', data.message || 'Failed to update store status');
                        }
                    })
                    .catch((error) => {
                        this.isLoading = false;
                        console.error('Error toggling store status:', error);
                        this.showMessage('error', error.response?.data?.message || 'Error updating store status');
                    });
                }
            });
        },
        showRatingsModal: function(seller) {
            this.selectedSeller = seller;
            this.ratingsModalTitle = `${__('ratings_for')} ${seller.store_name || seller.name}`;
            this.showRatings = true;
            this.ratingsLoading = true;
            this.ratingsData = {
                average_rating: 0,
                total_ratings: 0,
                rating_list: []
            };

            axios.get(this.$apiUrl + '/sellers/ratings', {
                params: {
                    seller_id: seller.id
                }
            })
            .then((response) => {
                this.ratingsLoading = false;
                let data = response.data;
                if (data.status === 1) {
                    this.ratingsData = data.data;
                } else {
                    this.showMessage('error', data.message || 'Failed to load ratings');
                }
            })
            .catch((error) => {
                this.ratingsLoading = false;
                console.error('Error fetching ratings:', error);
                this.showMessage('error', 'Error loading ratings');
            });
        },
    }
};
</script>

<style scoped>
.input-group .btn-outline-secondary {
    border-left: 0;
}

.input-group .form-control:focus {
    border-right: 0;
}

.input-group .form-control:focus + .btn-outline-secondary {
    border-color: #80bdff;
}
</style>
