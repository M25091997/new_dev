<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('seller_earnings_dashboard') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('seller_earnings_dashboard') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mt-3">
                <div class="col-12 col-md-6 col-lg-3 mb-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-white-50">{{ __('total_orders') }}</h6>
                                    <h3 class="mb-0">{{ summary.total_orders || 0 }}</h3>
                                </div>
                                <div class="fs-1">
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 mb-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-white-50">{{ __('total_seller_earnings') }}</h6>
                                    <h3 class="mb-0">₹{{ formatCurrency(summary.total_seller_earnings || 0) }}</h3>
                                </div>
                                <div class="fs-1">
                                    <i class="fa fa-rupee-sign"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 mb-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-white-50">{{ __('total_platform_earnings') }}</h6>
                                    <h3 class="mb-0">₹{{ formatCurrency(summary.total_platform_earnings || 0) }}</h3>
                                </div>
                                <div class="fs-1">
                                    <i class="fa fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 mb-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-white-50">{{ __('total_order_value') }}</h6>
                                    <h3 class="mb-0">₹{{ formatCurrency(summary.total_order_value || 0) }}</h3>
                                </div>
                                <div class="fs-1">
                                    <i class="fa fa-money-bill-wave"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Stats -->
            <div class="row mt-2">
                <div class="col-12 col-md-4 mb-2">
                    <div class="card">
                        <div class="card-body text-center">
                            <h6 class="text-muted">{{ __('average_order_value') }}</h6>
                            <h4 class="text-primary">₹{{ formatCurrency(summary.average_order_value || 0) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2">
                    <div class="card">
                        <div class="card-body text-center">
                            <h6 class="text-muted">{{ __('average_seller_earnings_per_order') }}</h6>
                            <h4 class="text-success">₹{{ formatCurrency(summary.average_seller_earnings_per_order || 0) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2">
                    <div class="card">
                        <div class="card-body text-center">
                            <h6 class="text-muted">{{ __('total_tds_deducted') }}</h6>
                            <h4 class="text-danger">₹{{ formatCurrency(summary.total_tds_deducted || 0) }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0">{{ __('filters') }}</h4>
                        </div>
                        <div class="card-body">
                            <b-row class="g-3">
                                <b-col cols="12" md="3">
                                    <label class="form-label">{{ __('seller') }} <span class="text-danger">*</span></label>
                                    <select v-model="selectedSellerId" @change="getEarningsData()" class="form-control form-select" required>
                                        <option value="">{{ __('select_seller') }}</option>
                                        <option v-for="seller in sellers" :key="seller.id" :value="seller.id">
                                            {{ seller.name }} ({{ seller.store_name }})
                                        </option>
                                    </select>
                                </b-col>
                                <b-col cols="12" md="2">
                                    <label class="form-label">{{ __('start_date') }}</label>
                                    <input type="date" v-model="filters.start_date" @change="getEarningsData()" class="form-control">
                                </b-col>
                                <b-col cols="12" md="2">
                                    <label class="form-label">{{ __('end_date') }}</label>
                                    <input type="date" v-model="filters.end_date" @change="getEarningsData()" class="form-control">
                                </b-col>
                                <b-col cols="12" md="2">
                                    <label class="form-label">{{ __('order_status') }}</label>
                                    <select v-model="filters.order_status" @change="getEarningsData()" class="form-control form-select">
                                        <option value="">{{ __('all_statuses') }}</option>
                                        <option value="2">{{ __('received') }}</option>
                                        <option value="9">{{ __('packing') }}</option>
                                        <option value="3">{{ __('processed') }}</option>
                                        <option value="4">{{ __('shipped') }}</option>
                                        <option value="5">{{ __('outForDelivery') }}</option>
                                        <option value="10">{{ __('reached') }}</option>
                                        <option value="6">{{ __('delivered') }}</option>
                                    </select>
                                </b-col>
                                <b-col cols="12" md="3" class="d-flex align-items-end">
                                    <button class="btn btn-primary me-2" @click="getEarningsData()" :disabled="!selectedSellerId || isLoading">
                                        <i class="fa fa-search"></i> {{ __('search') }}
                                    </button>
                                    <button class="btn btn-success" @click="exportData()" :disabled="!selectedSellerId || isLoading">
                                        <i class="fa fa-download"></i> {{ __('export') }}
                                    </button>
                                </b-col>
                            </b-row>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Breakdown Table -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-8">
                                    <h4 class="mb-0">{{ __('order_breakdown') }}</h4>
                                </div>
                                <div class="col-12 col-md-4 text-md-end mt-2 mt-md-0">
                                    <small class="text-muted">{{ __('total_records') }}: <strong>{{ totalBreakdownRecords }}</strong></small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <b-table
                                :items="orderBreakdown"
                                :fields="fields"
                                :busy="isLoading"
                                :bordered="true"
                                stacked="md"
                                show-empty
                                small>
                                <template #table-busy>
                                    <div class="text-center text-black my-2">
                                        <b-spinner class="align-middle"></b-spinner>
                                        <strong>{{ __('loading') }}...</strong>
                                    </div>
                                </template>

                                <template #cell(order_value)="row">
                                    ₹{{ formatCurrency(row.item.order_value) }}
                                </template>

                                <template #cell(commission_amount)="row">
                                    <span class="text-info">₹{{ formatCurrency(row.item.commission_amount) }}</span>
                                    <small class="text-muted d-block">({{ row.item.commission_percentage }}%)</small>
                                </template>

                                <template #cell(seller_earnings)="row">
                                    <span class="text-success">₹{{ formatCurrency(row.item.seller_earnings) }}</span>
                                </template>

                                <template #cell(platform_earnings)="row">
                                    <span class="text-primary">₹{{ formatCurrency(row.item.platform_earnings) }}</span>
                                </template>

                                <template #cell(is_credited)="row">
                                    <span v-if="row.item.is_credited" class="badge bg-success">{{ __('yes') }}</span>
                                    <span v-else class="badge bg-warning">{{ __('no') }}</span>
                                </template>

                                <template #cell(order_status)="row">
                                    <span class="badge bg-info">{{ row.item.order_status }}</span>
                                </template>
                            </b-table>

                            <b-row class="align-items-center mt-3">
                                <b-col cols="12" sm="6" md="3" lg="2" class="mb-2 mb-md-0">
                                    <b-form-group
                                        :label="__('per_page')"
                                        label-for="per-page-select"
                                        label-size="sm"
                                        class="mb-0">
                                        <b-form-select
                                            id="per-page-select"
                                            v-model="perPage"
                                            :options="pageOptions"
                                            size="sm"
                                            class="form-control form-select"
                                            @change="getEarningsData()"
                                        ></b-form-select>
                                    </b-form-group>
                                </b-col>
                                <b-col cols="12" sm="6" md="9" lg="10" class="text-center text-md-end">
                                    <b-pagination
                                        v-model="currentPage"
                                        :total-rows="totalBreakdownRecords"
                                        :per-page="perPage"
                                        align="fill"
                                        size="sm"
                                        class="my-0"
                                        @change="getEarningsData()"
                                    ></b-pagination>
                                </b-col>
                            </b-row>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    data: function() {
        return {
            sellers: [],
            selectedSellerId: '',
            summary: {},
            orderBreakdown: [],
            totalBreakdownRecords: 0,
            stats: [],
            isLoading: false,
            filters: {
                start_date: '',
                end_date: '',
                order_status: ''
            },
            fields: [
                { key: 'order_id', label: __('order_id'), sortable: true, class: 'text-center' },
                { key: 'order_date', label: __('order_date'), sortable: true, class: 'text-center' },
                { key: 'order_status', label: __('status'), class: 'text-center' },
                { key: 'product_name', label: __('product'), class: 'text-center' },
                { key: 'variant_name', label: __('variant'), class: 'text-center' },
                { key: 'quantity', label: __('quantity'), class: 'text-center' },
                { key: 'order_value', label: __('order_value'), class: 'text-center' },
                { key: 'commission_amount', label: __('commission'), class: 'text-center' },
                { key: 'seller_earnings', label: __('seller_earnings'), class: 'text-center' },
                { key: 'platform_earnings', label: __('platform_earnings'), class: 'text-center' },
                { key: 'is_credited', label: __('credited'), class: 'text-center' },
            ],
            currentPage: 1,
            perPage: 20,
            pageOptions: [10, 20, 50, 100],
        }
    },
    created: function() {
        this.getSellers();
    },
    methods: {
        getSellers() {
            axios.get(this.$apiUrl + '/sellers', { params: { limit: 1000 } })
                .then((response) => {
                    if (response.data.status === 1) {
                        this.sellers = response.data.data || [];
                    }
                })
                .catch((error) => {
                    console.error('Error loading sellers:', error);
                    this.sellers = [];
                });
        },
        getEarningsData() {
            if (!this.selectedSellerId) {
                this.showMessage('error', __('please_select_seller'));
                return;
            }

            this.isLoading = true;
            const params = {
                seller_id: this.selectedSellerId,
                limit: this.perPage,
                offset: (this.currentPage - 1) * this.perPage,
            };

            if (this.filters.start_date) {
                params.start_date = this.filters.start_date;
            }
            if (this.filters.end_date) {
                params.end_date = this.filters.end_date;
            }
            if (this.filters.order_status) {
                params.order_status = this.filters.order_status;
            }

            axios.get(this.$apiUrl + '/seller_earnings/dashboard', { params })
                .then((response) => {
                    this.isLoading = false;
                    if (response.data.status === 1) {
                        const data = response.data.data;
                        this.summary = data.summary || {};
                        this.orderBreakdown = data.order_breakdown || [];
                        this.totalBreakdownRecords = data.total_breakdown_records || 0;
                        this.stats = data.stats || [];
                    } else {
                        this.showMessage('error', response.data.message || __('failed_to_load_data'));
                    }
                })
                .catch((error) => {
                    this.isLoading = false;
                    this.showMessage('error', __('failed_to_load_data'));
                    console.error('Error loading earnings:', error);
                });
        },
        exportData() {
            if (!this.selectedSellerId) {
                this.showMessage('error', __('please_select_seller'));
                return;
            }

            const params = {
                seller_id: this.selectedSellerId,
            };

            if (this.filters.start_date) {
                params.start_date = this.filters.start_date;
            }
            if (this.filters.end_date) {
                params.end_date = this.filters.end_date;
            }

            const queryString = new URLSearchParams(params).toString();
            window.open(this.$apiUrl + '/seller_earnings/export?' + queryString, '_blank');
        },
        formatCurrency(amount) {
            return parseFloat(amount).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
    }
}
</script>

<style scoped>
.card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    border: none;
    margin-bottom: 1rem;
}

.card-body h3 {
    font-weight: bold;
}

.badge {
    font-size: 0.85rem;
    padding: 0.35em 0.65em;
}
</style>

