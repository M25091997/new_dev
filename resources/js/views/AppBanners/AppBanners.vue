<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('manage_app_banners') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('manage_app_banners') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ __('app_banners') }}</h4>
                            <span class="pull-right">
                                <button class="btn btn-primary" @click="create_new = true" v-if="$can('app_banner_create')">{{ __('add_new') }}</button>
                            </span>
                        </div>
                        <div class="card-body">
                            <b-row class="mb-2">
                                <b-col md="3" offset-md="8">
                                    <h6 class="box-title">{{ __('search') }}</h6>
                                    <b-form-input id="filter-input" v-model="filter" type="search" placeholder="Search"></b-form-input>
                                </b-col>
                                <b-col md="1" class="text-center">
                                    <button class="btn btn-primary btn_refresh" v-b-tooltip.hover :title="__('refresh')" @click="getBanners">
                                        <i class="fa fa-refresh" aria-hidden="true"></i>
                                    </button>
                                </b-col>
                            </b-row>
                            <div class="table-responsive">
                                <b-table
                                    :items="banners"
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
                                    <template #cell(image)="row">
                                        <img :src="row.item.image_url" height="50" class="img-thumbnail" alt="Banner"/>
                                    </template>
                                    <template #cell(type)="row">
                                        <span v-if="row.item.type === 'customer'" class="badge bg-primary">{{ __('app_for_customer') }}</span>
                                        <span v-else-if="row.item.type === 'delivery_boy'" class="badge bg-info">{{ __('app_for_delivery_boy') }}</span>
                                        <span v-else class="badge bg-secondary">{{ __('app_for_seller') }}</span>
                                    </template>
                                    <template #cell(status)="row">
                                        <span v-if="row.item.status === 1" class="badge bg-success">{{ __('active') }}</span>
                                        <span v-else class="badge bg-danger">{{ __('deactive') }}</span>
                                    </template>
                                    <template #cell(actions)="row">
                                        <button class="btn btn-sm btn-primary" @click="edit_record = row.item" v-if="$can('app_banner_update')" v-b-tooltip.hover :title="__('edit')"><i class="fa fa-pencil-alt"></i></button>
                                        <button class="btn btn-sm btn-danger" @click="deleteBanner(row.index, row.item.id)" v-if="$can('app_banner_delete')" v-b-tooltip.hover :title="__('delete')"><i class="fa fa-trash"></i></button>
                                    </template>
                                </b-table>
                            </div>
                            <b-row>
                                <b-col md="2" class="my-1">
                                    <b-form-group :label="__('per_page')" label-for="per-page-select" label-align-sm="right" label-size="sm" class="mb-0">
                                        <b-form-select id="per-page-select" v-model="perPage" :options="pageOptions" size="sm" class="form-control form-select"></b-form-select>
                                    </b-form-group>
                                </b-col>
                                <b-col md="4" class="my-1" offset-md="6">
                                    <label>{{ __('total_records') }} :- {{ totalRows }}</label>
                                    <b-pagination v-model="currentPage" :total-rows="totalRows" :per-page="perPage" align="fill" size="sm" class="my-0"></b-pagination>
                                </b-col>
                            </b-row>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <app-edit-record v-if="create_new || edit_record" :record="edit_record" @modalClose="hideModal"></app-edit-record>
    </div>
</template>

<script>
import EditRecord from './Edit.vue';
import axios from 'axios';

export default {
    components: {
        'app-edit-record': EditRecord,
    },
    data() {
        return {
            create_new: false,
            edit_record: null,
            fields: [
                { key: 'id', label: __('id'), sortable: true, sortDirection: 'desc' },
                { key: 'slug', label: __('slug'), sortable: true },
                { key: 'type', label: __('app_banner_type'), sortable: true, class: 'text-center' },
                { key: 'title', label: __('title') },
                { key: 'image', label: __('image'), class: 'text-center' },
                { key: 'order', label: __('order'), sortable: true, class: 'text-center' },
                { key: 'status', label: __('status'), class: 'text-center' },
                { key: 'actions', label: __('actions') },
            ],
            totalRows: 1,
            currentPage: 1,
            perPage: this.$perPage || 10,
            pageOptions: this.$pageOptions || [5, 10, 15, 25, 50],
            sortBy: 'id',
            sortDesc: true,
            sortDirection: 'desc',
            filter: null,
            filterOn: ['slug', 'title', 'type'],
            banners: [],
            isLoading: false,
        };
    },
    mounted() {
        this.totalRows = this.banners.length;
    },
    created() {
        this.$eventBus.$on('AppBannerSaved', (message) => {
            this.showMessage('success', message);
            this.getBanners();
        });
        this.getBanners();
    },
    watch: {
        $route(to) {
            if (to.params.create) this.create_new = true;
        },
    },
    methods: {
        getBanners() {
            this.isLoading = true;
            axios.get(this.$apiUrl + '/app_banners').then((response) => {
                this.isLoading = false;
                const data = response.data;
                this.banners = data.data || [];
                this.totalRows = this.banners.length;
            }).catch(() => {
                this.isLoading = false;
            });
        },
        deleteBanner(index, id) {
            this.$swal.fire({
                title: __('are_you_sure'),
                text: __('you_wont_be_able_to_revert'),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
                confirmButtonText: __('yes_delete'),
            }).then((result) => {
                if (result.value) {
                    this.isLoading = true;
                    axios.post(this.$apiUrl + '/app_banners/delete', { id }).then((response) => {
                        this.isLoading = false;
                        const data = response.data;
                        this.banners.splice(index, 1);
                        this.totalRows = this.banners.length;
                        this.showMessage('success', data.message);
                    }).catch(() => {
                        this.isLoading = false;
                    });
                }
            });
        },
        hideModal() {
            this.create_new = false;
            this.edit_record = null;
            this.$router.push({ path: '/app_banners' });
        },
    },
};
</script>
