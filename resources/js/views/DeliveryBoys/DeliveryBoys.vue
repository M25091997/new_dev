<template>
    <div>
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>{{ __('delivery_boys') }}</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                                <li class="breadcrumb-item active" aria-current="page"> {{ __('delivery_boys') }}</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
            <section class="section">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title"> {{ __('delivery_boys') }}</h4>
                        <span class="pull-right">
                            <router-link to="/delivery_boys/create" class="btn btn-primary" v-b-tooltip.hover  title="Add New Seller" v-if="$can('delivery_boy_create')">Add Delivery boys{{ __('add_delivery_boys') }}</router-link>
<!--                            <button class="btn btn-primary"  @click="create_new=true" v-if="$can('delivery_boy_create')">Add</button>-->
                        </span>
                    </div>
                    <div class="card-body">

                        <b-row class="mb-2">
                            <b-col md="3">

                                <div class="form-group">
                                    <h6 for="filterStatus"> {{ __('filter_delivery_boy_by_status') }}</h6>
                                    <select id="filterStatus" name="filterStatus" v-model="filterStatus" @change="getDeliveryBoys()" class="form-control form-select">
                                        <option value="">{{ __('all') }}</option>
                                        <option value="0">{{ __('registered') }}</option>
                                        <option value="1">{{ __('approved') }}</option>
                                        <option value="2">{{ __('not_approved') }}</option>
                                        <option value="3">{{ __('deactivate') }}</option>
                                        <option value="7">{{ __('removed') }}</option>
                                    </select>
                                </div>
                            </b-col>

                            <b-col md="3" offset-md="5">
                                <h6 class="box-title">{{ __('search') }}</h6>
                                <b-form-input
                                    id="filter-input"
                                    v-model="filter"
                                    type="search"
                                    placeholder="Search"
                                ></b-form-input>
                            </b-col>
                            <b-col md="1" class="text-center">
                                <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')" @click="getDeliveryBoys()">
                                    <i class="fa fa-refresh" aria-hidden="true"></i>
                                </button>
                            </b-col>
                        </b-row>
                        <div class="table-responsive">
                        <b-table
                            :items="deliveryBoys"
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
                            <template #head(balance)="row">
                                {{ __('balance') }}{{' ('+$currency+')' }}
                            </template>
                            <template #head(cash_received)="row">
                               {{ __('cash_received') }} {{'('+$currency+')' }}
                            </template>

                            <template #cell(mobile)="row">
                                {{ row.item.mobile | mobileMask }}
                            </template>

                            <template #cell(bonus_percentage)="row">
                                <small :id="'bonus'+row.item.id" class="d-inline-flex mb-3 px-2 py-1 text-muted bg-secondary bg-opacity-10 border border-secondary border-opacity-10 rounded-2">
                                    <i class="fa fa-info-circle"></i>
                                </small>
                                <b-popover :target="'bonus'+row.item.id" triggers="hover" placement="left">
                                    <template #title>
                                        {{ __('bonus_details') }}
                                    </template>
                                    <table class="table table-borderless">
                                        <tr>
                                            <th>{{ __('bonus_type') }}</th>
                                            <td class="text-center">{{ row.item.bonus_type === 1?"Commission":"Fixed/Salaried" }}</td>
                                        </tr>
                                        <tr>
                                            <th>{{ __('min_amount') }} ({{ $currency }})</th>
                                            <td class="text-end">{{ row.item.bonus_min_amount }}</td>
                                        </tr>
                                        <tr>
                                            <th>{{ __('max_amount') }} ({{ $currency }})</th>
                                            <td class="text-end">{{ row.item.bonus_max_amount }}</td>
                                        </tr>
                                    </table>
                                </b-popover>
                                {{ row.item.bonus_percentage }}
                            </template>

                            <template #cell(status)="row">
                                <label v-if="row.item.status == 0" class='badge bg-primary'>{{ __('registered') }}</label>
                                <label v-else-if="row.item.status == 1" class='badge bg-success'>{{ __('active') }}</label>
                                <label v-else-if="row.item.status == 2" class='badge bg-warning'>{{ __('not_approved') }}</label>
                                <label v-else-if="row.item.status == 3" class='badge bg-danger'>{{ __('deactive') }}</label>
                                <label v-else-if="row.item.status == 7" class='badge bg-danger'>{{ __('removed') }}</label>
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

                            <template #cell(is_available)="row">
                                <span v-if="row.item.status == 1" class="badge bg-success">{{ __('yes') }}</span>
                                <span v-else class="badge bg-danger">{{ __('no') }}</span>
                            </template>

                            <template #cell(active_inactive)="row">
                                <div class="d-flex align-items-center justify-content-center" v-if="$can('delivery_boy_update')">
                                    <div class="form-check form-switch mb-0">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            role="switch"
                                            :checked="row.item.status == 1"
                                            :disabled="activeStatusLoading === row.item.id"
                                            @change="toggleActiveStatus(row.item)"
                                            :id="'toggle-' + row.item.id"
                                        >
                                        <label class="form-check-label ms-2 text-nowrap" :for="'toggle-' + row.item.id">
                                            {{ row.item.status == 1 ? __('active') : __('deactive') }}
                                        </label>
                                    </div>
                                </div>
                                <span v-else class="text-muted">-</span>
                            </template>

                            <template #cell(actions)="row">
                                <router-link :to="{ name: 'EditDeliveryBoy',params: { id: row.item.id, record : row.item }}" v-b-tooltip.hover title="Edit" class="btn btn-primary btn-sm" v-if="$can('seller_update')" v-b-tooltip.hover :title="__('edit')">
                                    <i class="fa fa-pencil-alt"></i>
                                </router-link>

<!--                                <button class="btn btn-sm btn-primary" @click="edit_record = row.item" v-if="$can('delivery_boy_update')" v-b-tooltip.hover :title="__('edit')"><i class="fa fa-pencil-alt"></i></button>-->
                                <button class="btn btn-sm btn-danger" @click="deleteDeliveryBoys(row.index,row.item.id)" v-if="$can('delivery_boy_delete')" v-b-tooltip.hover :title="__('delete')"><i class="fa fa-trash"></i></button>
                            </template>

                        </b-table>
                        </div>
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
                                    <th>{{ __('customer') }}</th>
                                    <th>{{ __('rating') }}</th>
                                    <th>{{ __('review') }}</th>
                                    <th>{{ __('order') }}</th>
                                    <th>{{ __('date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="rating in ratingsData.rating_list" :key="rating.id">
                                    <td>
                                        <strong>{{ rating.user ? rating.user.name : '-' }}</strong><br>
                                        <small class="text-muted">{{ rating.user ? rating.user.mobile : '-' }}</small>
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
import EditRecord from './Edit';
export default {
    components: {
        'app-edit-record' : EditRecord,
    },
    data: function() {
        return {
            fields: [
                { key: 'id', label:  __('id') , sortable: true, sortDirection: 'desc' },
                { key: 'name', label:  __('name') , sortable: true, class: 'text-center' },
                { key: 'mobile', label: __('mobile'), sortable: true, class: 'text-center' },
                { key: 'address', label: __('address'), sortable: true,  class: 'text-center' },
                { key: 'bonus_percentage', label: __('bonus'), sortable: true, class: 'text-center' },
                { key: 'balance', label: __('balance'), sortable: true,  class: 'text-center' },
                { key: 'cash_received', label: __('cash_received'), sortable: true,  class: 'text-center' },
                { key: 'other_payment_information', sortable: true, label: __('other_payment_information'),  class: 'text-center' },
                { key: 'average_rating', label: __('rating'), sortable: true, class: 'text-center' },
                { key: 'status', label: __('status'), sortable: true, class: 'text-center' },
                { key: 'is_available', label: __('available'),  class: 'text-center' },
                { key: 'active_inactive', label: __('active') + ' / ' + __('deactive'), class: 'text-center' },
                { key: 'actions', label: __('actions') }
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

            categories: null,
            products: null,

            deliveryBoys: [],

            filterStatus : "",
            showRatings: false,
            ratingsModalTitle: '',
            ratingsData: {
                average_rating: 0,
                total_ratings: 0,
                rating_list: []
            },
            ratingsLoading: false,
            selectedDeliveryBoy: null,
            activeStatusLoading: null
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
        }
    },
    mounted() {
        // Set the initial number of items
        this.totalRows = this.deliveryBoys.length
    },
    /*watch: {
        $route(to, from) {
            this.showCreateModal();
        }
    },*/
    created: function() {
        //this.showCreateModal();
        this.$eventBus.$on('deliveryBoysSaved', (message) => {
            //this.showSuccess(message);
            this.showMessage("success", message);
            this.getDeliveryBoys();
            this.create_new = null;
        });
        this.getDeliveryBoys();
    },
    methods: {
        getDeliveryBoys(){
            this.isLoading = true

            axios.get(this.$apiUrl + '/delivery_boys',{
                params: {
                    filterStatus: this.filterStatus
                }
            })
                .then((response) => {
                    this.isLoading = false
                    this.deliveryBoys = response.data.data;
                    this.totalRows = this.deliveryBoys.length
                });
        },
        deleteDeliveryBoys(index, id){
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
                    axios.post(this.$apiUrl + '/delivery_boys/delete',postData)
                        .then((response) => {
                            this.isLoading = false
                            this.deliveryBoys.splice(index, 1)
                            this.showMessage('success', response.data.message);
                        });
                }
            });
        },
        /*showCreateModal(){
            let create = this.$route.params.create;
            if(create){
                this.create_new = true;
            }
        },*/
        hideModal() {
            this.create_new = false
            this.edit_record = false
            this.$router.push({path: '/delivery_boys'});
        },
        toggleActiveStatus: function(item) {
            if (this.activeStatusLoading) return;
            const newStatus = item.status == 1 ? 3 : 1;
            const msg = newStatus === 1 ? 'Set this delivery boy as Active?' : 'Set this delivery boy as Inactive?';
            this.$swal.fire({
                title: 'Confirm',
                text: msg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.value) {
                    this.activeStatusLoading = item.id;
                    axios.post(this.$apiUrl + '/delivery_boys/update-status', {
                        id: item.id,
                        status: newStatus
                    })
                    .then((response) => {
                        this.activeStatusLoading = null;
                        if (response.data.status === 1) {
                            this.showMessage('success', response.data.message);
                            this.getDeliveryBoys();
                        } else {
                            this.showMessage('error', response.data.message || 'Failed to update status');
                        }
                    })
                    .catch((error) => {
                        this.activeStatusLoading = null;
                        this.showMessage('error', error.response?.data?.message || 'Error updating status');
                    });
                } else {
                    this.getDeliveryBoys();
                }
            });
        },
        showRatingsModal: function(deliveryBoy) {
            this.selectedDeliveryBoy = deliveryBoy;
            this.ratingsModalTitle = `${__('ratings_for')} ${deliveryBoy.name}`;
            this.showRatings = true;
            this.ratingsLoading = true;
            this.ratingsData = {
                average_rating: 0,
                total_ratings: 0,
                rating_list: []
            };

            axios.get(this.$apiUrl + '/delivery_boys/ratings', {
                params: {
                    delivery_boy_id: deliveryBoy.id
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
