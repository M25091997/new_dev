<template>
    <div>
        <div class="page-heading">
            <div class="page-title">
                <div class="row">
                    <div class="col-12 col-md-6 order-md-1 order-last">
                        <h3>{{ __('customers_list') }}</h3>
                    </div>
                    <div class="col-12 col-md-6 order-md-2 order-first">
                        <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                                <li class="breadcrumb-item active" aria-current="page">{{ __('customers_list') }}</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
            <section class="section">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">{{ __('customers') }}</h4>
                    </div>
                    <div class="card-body">

                        <b-row class="mb-2">
                            <b-col md="3" offset-md="8">
                                <h6 class="box-title">{{ __('search') }}</h6>
                                <b-form-input
                                    id="filter-input"
                                    v-model="filter"
                                    type="search"
                                    placeholder="Search"
                                    @click="addFilter()"
                                ></b-form-input>
                            </b-col>
                            <b-col md="1" class="text-center">
                                <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')"
                                        @click="getCustomers()">
                                    <i class="fa fa-refresh" aria-hidden="true"></i>
                                </button>
                            </b-col>
                        </b-row>
                        <div class="table-responsive">
<!--                            {{ customers }}-->
                        <b-table
                            :items="customers"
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

                            <template #cell(email)="row">
                                {{ row.item.email | emailMask }}
                            </template>

                            <template #cell(mobile)="row">
                                {{ row.item.mobile | mobileMask }}
                            </template>

                            <template #cell(type)="row">
                                <img :src="$baseUrl + '/images/phone.svg'" height="40" alt="phone"  v-if="row.item.type == 'phone'"/>
                                <img :src="$baseUrl + '/images/google.svg'" height="40" alt="google" v-if="row.item.type == 'google'"/>
                                <img :src="$baseUrl + '/images/apple.svg'" height="40" alt="apple" v-if="row.item.type == 'apple'"/>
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

                            <template #cell(status)="row">
                                <span v-if="row.item.status == 1" class="badge bg-success">{{ __('active') }}</span>
                                <span v-else class="badge bg-danger">{{ __('deactive') }}</span>
                            </template>

                            <template #cell(created_at)="row">
                                {{ new Date(row.item.created_at).toLocaleString()  }}
                            </template>
                            <template #cell(actions)="row">
                                <a  class="btn btn-sm" @click="updateStatusCustomer(row.index,row.item.id)">
                                    <span class="primary-toggal" v-if="row.item.status == 1" ><i class="fa fa-toggle-on fa-2x"></i></span>
                                    <span class="text-danger" v-else><i class="fa fa-toggle-off fa-2x"></i></span>
                                </a>
<!--                                <button  class="btn btn-sm btn-danger" @click="updateStatusCustomer(row.index,row.item.id)">
                                    <i class="fa fa-toggle-off"></i>
                                </button>-->
<!--                                <div class="form-check form-switch">
                                    <input id="cod_payment_method" type="checkbox" class="form-check-input" v-on:change="updateStatusCustomer(row.index,row.item.id)" :checked="row.item.status == 1">
                                </div>-->
                            </template>

                        </b-table>
                        </div>
                        <b-row>
                            <b-col  md="2" class="my-1">
                                <label>
                                    <b-form-group
                                    :label="__('per_page')"
                                    label-for="per-page-select"
                                    label-align-sm="right"
                                    label-size="sm"
                                    class="mb-0">
                                    <b-form-select
                                        id="per-page-select"
                                        v-model="perPage"
                                        @change = "addFilter"
                                        :options="pageOptions"
                                        size="sm"
                                        class="form-control form-select"
                                    ></b-form-select>
                                </b-form-group>
                                </label>
                            </b-col>
                            <b-col  md="4" class="my-1" offset-md="6">
                                <label>{{__('total_records')}}:- {{ totalRows }}</label>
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
                                    <td>{{ rating.order ? rating.order.orders_id : '-' }}</td>
                                    <td>{{ new Date(rating.created_at).toLocaleString() }}</td>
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

export default {
    data: function() {
        return {
            isLoading: false,
            fields: [
                { key: 'id', label: __('id'), sortable: true, sortDirection: 'desc' },
                { key: 'name', label: __('name'), sortable: true, class: 'text-center' },
                { key: 'email', label: __('email'), sortable: true, class: 'text-center' },
                { key: 'mobile', label: __('mobile_no'), sortable: true, class: 'text-center' },

                { key: 'balance', label: __('balance'), sortable: true, class: 'text-center' },
                { key: 'average_rating', label: __('rating'), sortable: true, class: 'text-center' },
                /*{ key: 'friends_code', label: 'Friends code', sortable: true, class: 'text-center' },
                { key: 'city', label: 'City', sortable: true, class: 'text-center' },
                { key: 'pincode', label: 'Pincode', sortable: true, class: 'text-center' },*/

                { key: 'status', label: __('status'), sortable: true, class: 'text-center' },
                { key: 'type', label: __('type'), sortable: true, class: 'text-center' },
                { key: 'created_at', label: 'Date & Time', sortable: true, class: 'text-center' },
                { key: 'actions', label: __('actions') }
            ],
            totalRows: 1,
            currentPage: 1,
            perPage: this.$perPage,
            pageOptions: this.$pageOptions,

            sortBy: 'id',
            sortDesc: true,
            sortDirection: 'desc',
            filter: null,
            filterOn: [],


            /*sectionStyle : 'style_1',
            max_visible_units : 12,
            max_col_in_single_row : 3,*/

            //create_new : null,
            //edit_record : null,

            customers: [],
            showRatings: false,
            ratingsLoading: false,
            ratingsModalTitle: '',
            selectedCustomer: null,
            ratingsData: {
                average_rating: 0,
                total_ratings: 0,
                rating_list: []
            }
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
        this.totalRows = this.customers.length
    },
    created: function() {
        this.$eventBus.$on('customersSaved', (message) => {
            this.showMessage("success", message);
            this.getCustomers();
            this.create_new = null;
        });
        this.getCustomers();
    },
    methods: {
        addFilter(){
            this.customers = [];
            this.totalRows = 1;
            this.currentPage = 1;
            this.offset = 0;
            this.getCustomers();
        },
        getCustomers(){
            let vm = this;
            this.isLoading = true;
            axios.get(this.$apiUrl + '/customers')
                .then((response) => {
                    this.isLoading = false;
                    vm.isLoading = false;

                    this.customers = response.data.data;

                    //this.totalRows = this.customers.length
                    this.totalRows = response.data.total;

                }).catch(error => {

                    vm.isLoading = false;
                    if (error.request?.statusText) {
                        this.showError(error.request?.statusText);
                    }else if (error.message) {
                        this.showError(error.message);
                    } else {
                        this.showError(__('something_went_wrong'));
                    }
            });

            // alert("hello");

        },
        updateStatusCustomer(index, id){
            this.$swal.fire({
                title: "Are you Sure?",
                text: "You want to change status.",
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
                    axios.post(this.$apiUrl + '/customers/change',postData)
                        .then((response) => {
                            this.isLoading = false
                            //this.customers.splice(index, 1)
                            this.getCustomers();
                            //this.showSuccess(response.data.message);
                            this.showMessage("success", response.data.message);
                        });
                }
            });
        },
        showRatingsModal: function(customer) {
            this.selectedCustomer = customer;
            this.ratingsModalTitle = `${__('ratings_for')} ${customer.name || customer.email}`;
            this.showRatings = true;
            this.ratingsLoading = true;
            this.ratingsData = {
                average_rating: 0,
                total_ratings: 0,
                rating_list: []
            };

            axios.get(this.$apiUrl + '/customers/ratings', {
                params: {
                    user_id: customer.id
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
