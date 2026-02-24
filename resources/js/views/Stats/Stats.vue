<template>
    <div>
        <div class="page-heading">
            <h3>{{ __('stats') }}</h3>
        </div>
        <div class="page-content">
            <!-- Filter Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('filter_by') }}</label>
                                    <select v-model="filter" @change="onFilterChange" class="form-control form-select">
                                        <option value="today">{{ __('today') }}</option>
                                        <option value="yesterday">{{ __('yesterday') }}</option>
                                        <option value="date_range">{{ __('date_range') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-3" v-if="filter === 'date_range'">
                                    <label class="form-label">{{ __('start_date') }}</label>
                                    <input type="date" v-model="startDate" class="form-control" />
                                </div>
                                <div class="col-md-3" v-if="filter === 'date_range'">
                                    <label class="form-label">{{ __('end_date') }}</label>
                                    <input type="date" v-model="endDate" class="form-control" />
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-primary" @click="loadStats" :disabled="isLoading">
                                        <i class="fa fa-refresh" :class="{'fa-spin': isLoading}"></i> 
                                        <span v-if="!isLoading">{{ __('submit') }}</span>
                                        <span v-else>{{ __('loading') }}...</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Stats Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-3">{{ __('order_statistics') }}</h4>
                </div>
                <div class="col-md-3 col-sm-6 mb-3" v-for="(stat, key) in orderStats" :key="key">
                    <div class="card h-100 stats-card">
                        <div class="card-body px-3 py-4-5">
                            <div class="row d-flex flex-column justify-content-center">
                                <div class="col-md-12 d-flex justify-content-center align-items-center">
                                    <div :class="getOrderIconClass(key)">
                                        <i :class="getOrderIcon(key)"></i>
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                                    <h3 class="font-extrabold mb-0">{{ stat }}</h3>
                                    <h6 class="text-muted font-semibold mb-2">{{ getOrderStatLabel(key) }}</h6>
                                    <router-link :to="getOrderViewLink(key)" class="btn btn-sm btn-primary">
                                        {{ __('view_all') }}
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Seller Stats Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-3">{{ __('seller_statistics') }}</h4>
                </div>
                <div class="col-md-3 col-sm-6 mb-3" v-for="(stat, key) in sellerStats" :key="key">
                    <div class="card h-100 stats-card">
                        <div class="card-body px-3 py-4-5">
                            <div class="row d-flex flex-column justify-content-center">
                                <div class="col-md-12 d-flex justify-content-center align-items-center">
                                    <div :class="getSellerIconClass(key)">
                                        <i :class="getSellerIcon(key)"></i>
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                                    <h3 class="font-extrabold mb-0">{{ stat }}</h3>
                                    <h6 class="text-muted font-semibold mb-2">{{ getSellerStatLabel(key) }}</h6>
                                    <router-link to="/sellers" class="btn btn-sm btn-primary">
                                        {{ __('view_all') }}
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery Boy Stats Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-3">{{ __('delivery_boy_statistics') }}</h4>
                </div>
                <div class="col-md-3 col-sm-6 mb-3" v-for="(stat, key) in deliveryBoyStats" :key="key">
                    <div class="card h-100 stats-card">
                        <div class="card-body px-3 py-4-5">
                            <div class="row d-flex flex-column justify-content-center">
                                <div class="col-md-12 d-flex justify-content-center align-items-center">
                                    <div :class="getDeliveryBoyIconClass(key)">
                                        <i :class="getDeliveryBoyIcon(key)"></i>
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                                    <h3 class="font-extrabold mb-0">{{ stat }}</h3>
                                    <h6 class="text-muted font-semibold mb-2">{{ getDeliveryBoyStatLabel(key) }}</h6>
                                    <router-link to="/delivery_boys" class="btn btn-sm btn-primary">
                                        {{ __('view_all') }}
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Support Ticket Stats Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-3">{{ __('support_ticket_statistics') }}</h4>
                </div>
                <div class="col-md-3 col-sm-6 mb-3" v-for="(stat, key) in supportTicketStats" :key="key">
                    <div class="card h-100 stats-card">
                        <div class="card-body px-3 py-4-5">
                            <div class="row d-flex flex-column justify-content-center">
                                <div class="col-md-12 d-flex justify-content-center align-items-center">
                                    <div :class="getSupportTicketIconClass(key)">
                                        <i :class="getSupportTicketIcon(key)"></i>
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3 d-flex flex-column justify-content-center align-items-center">
                                    <h3 class="font-extrabold mb-0">{{ stat }}</h3>
                                    <h6 class="text-muted font-semibold mb-2">{{ getSupportTicketStatLabel(key) }}</h6>
                                    <router-link :to="getSupportTicketViewLink(key)" class="btn btn-sm btn-primary">
                                        {{ __('view_all') }}
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Withdrawal Stats Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-3">{{ __('withdrawal_statistics') }}</h4>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">{{ __('seller_withdrawals') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4 text-center">
                                    <h6 class="text-muted">{{ __('pending') }}</h6>
                                    <h4>{{ (withdrawalStats.seller_withdrawal && withdrawalStats.seller_withdrawal.pending) || 0 }}</h4>
                                </div>
                                <div class="col-4 text-center">
                                    <h6 class="text-muted">{{ __('approved') }}</h6>
                                    <h4>{{ (withdrawalStats.seller_withdrawal && withdrawalStats.seller_withdrawal.approved) || 0 }}</h4>
                                </div>
                                <div class="col-4 text-center">
                                    <h6 class="text-muted">{{ __('rejected') }}</h6>
                                    <h4>{{ (withdrawalStats.seller_withdrawal && withdrawalStats.seller_withdrawal.rejected) || 0 }}</h4>
                                </div>
                            </div>
                            <div class="mt-3 text-center">
                                <router-link to="/withdrawal_requests" class="btn btn-sm btn-primary">
                                    {{ __('view_all') }}
                                </router-link>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">{{ __('delivery_boy_withdrawals') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4 text-center">
                                    <h6 class="text-muted">{{ __('pending') }}</h6>
                                    <h4>{{ (withdrawalStats.delivery_boy_withdrawal && withdrawalStats.delivery_boy_withdrawal.pending) || 0 }}</h4>
                                </div>
                                <div class="col-4 text-center">
                                    <h6 class="text-muted">{{ __('approved') }}</h6>
                                    <h4>{{ (withdrawalStats.delivery_boy_withdrawal && withdrawalStats.delivery_boy_withdrawal.approved) || 0 }}</h4>
                                </div>
                                <div class="col-4 text-center">
                                    <h6 class="text-muted">{{ __('rejected') }}</h6>
                                    <h4>{{ (withdrawalStats.delivery_boy_withdrawal && withdrawalStats.delivery_boy_withdrawal.rejected) || 0 }}</h4>
                                </div>
                            </div>
                            <div class="mt-3 text-center">
                                <router-link to="/withdrawal_requests" class="btn btn-sm btn-primary">
                                    {{ __('view_all') }}
                                </router-link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from "axios";
import moment from "moment";

export default {
    name: 'Stats',
    data() {
        return {
            filter: 'today',
            startDate: '',
            endDate: '',
            isLoading: false,
            orderStats: {},
            sellerStats: {},
            deliveryBoyStats: {},
            supportTicketStats: {},
            withdrawalStats: {},
        };
    },
    created() {
        this.loadStats();
    },
    methods: {
        onFilterChange() {
            if (this.filter === 'date_range') {
                // Set default dates if not set
                if (!this.startDate) {
                    this.startDate = moment().subtract(7, 'days').format('YYYY-MM-DD');
                }
                if (!this.endDate) {
                    this.endDate = moment().format('YYYY-MM-DD');
                }
            }
        },
        loadStats() {
            this.isLoading = true;
            let params = {
                filter: this.filter
            };
            
            if (this.filter === 'date_range') {
                if (!this.startDate || !this.endDate) {
                    this.showError('Please select start date and end date');
                    this.isLoading = false;
                    return;
                }
                params.start_date = this.startDate;
                params.end_date = this.endDate;
            }

            axios.get(this.$apiUrl + '/stats', { params })
                .then((response) => {
                    this.isLoading = false;
                    let data = response.data;
                    if (data.status === 1) {
                        this.orderStats = data.data.order_stats;
                        this.sellerStats = data.data.seller_stats;
                        this.deliveryBoyStats = data.data.delivery_boy_stats;
                        this.supportTicketStats = data.data.support_ticket_stats;
                        this.withdrawalStats = data.data.withdrawal_stats;
                    } else {
                        this.showError(data.message || __('something_went_wrong'));
                    }
                })
                .catch(error => {
                    this.isLoading = false;
                    if (error.response && error.response.data && error.response.data.message) {
                        this.showError(error.response.data.message);
                    } else {
                        this.showError(__('something_went_wrong'));
                    }
                });
        },
        getOrderStatLabel(key) {
            const labels = {
                'total_orders': __('today_orders'),
                'seller_accepted_orders': __('seller_accepted_orders'),
                'seller_rejected_orders': __('seller_rejected_orders'),
                'delivery_boy_accepted_orders': __('delivery_boy_accepted_orders'),
                'delivery_boy_rejected_orders': __('delivery_boy_rejected_orders'),
                'active_orders': __('active_orders'),
                'completed_orders': __('completed_orders'),
                'return_orders': __('return_orders'),
            };
            return labels[key] || key;
        },
        getSellerStatLabel(key) {
            const labels = {
                'total_active_sellers': __('total_active_sellers'),
                'total_deactive_sellers': __('total_deactive_sellers'),
                'total_offline_sellers': __('total_offline_sellers'),
                'total_online_sellers': __('total_online_sellers'),
                'total_approved_sellers': __('total_approved_sellers'),
                'total_pending_sellers': __('total_pending_sellers'),
            };
            return labels[key] || key;
        },
        getDeliveryBoyStatLabel(key) {
            const labels = {
                'total_delivery_boys': __('total_delivery_boys'),
                'total_pending_requests': __('total_pending_requests'),
                'total_online_delivery_boys': __('total_online_delivery_boys'),
            };
            return labels[key] || key;
        },
        getSupportTicketStatLabel(key) {
            const labels = {
                'seller_raised_tickets': __('seller_raised_tickets'),
                'delivery_boy_raised_tickets': __('delivery_boy_raised_tickets'),
            };
            return labels[key] || key;
        },
        getOrderViewLink(key) {
            // Return appropriate order view link based on stat type
            // You can customize these links based on your routing structure
            return {
                name: 'Orders',
                query: {
                    filter: key === 'total_orders' ? 'all' : key,
                    date_filter: this.filter,
                    start_date: this.startDate,
                    end_date: this.endDate
                }
            };
        },
        getSupportTicketViewLink(key) {
            if (key === 'seller_raised_tickets') {
                return '/seller_support_tickets';
            } else if (key === 'delivery_boy_raised_tickets') {
                return '/delivery_boy_support_tickets';
            }
            return '#';
        },
        getOrderIcon(key) {
            const icons = {
                'total_orders': 'fa fa-shopping-cart',
                'seller_accepted_orders': 'fa fa-check-circle',
                'seller_rejected_orders': 'fa fa-times-circle',
                'delivery_boy_accepted_orders': 'fa fa-check',
                'delivery_boy_rejected_orders': 'fa fa-ban',
                'active_orders': 'fa fa-clock',
                'completed_orders': 'fa fa-check-double',
                'return_orders': 'fa fa-undo',
            };
            return icons[key] || 'fa fa-shopping-cart';
        },
        getOrderIconClass(key) {
            const classes = {
                'total_orders': 'stats-icon-big blue',
                'seller_accepted_orders': 'stats-icon-big lightgreen',
                'seller_rejected_orders': 'stats-icon-big red',
                'delivery_boy_accepted_orders': 'stats-icon-big lightgreen',
                'delivery_boy_rejected_orders': 'stats-icon-big red',
                'active_orders': 'stats-icon-big sky',
                'completed_orders': 'stats-icon-big lightgreen',
                'return_orders': 'stats-icon-big orange',
            };
            return classes[key] || 'stats-icon-big blue';
        },
        getSellerIcon(key) {
            const icons = {
                'total_active_sellers': 'fa fa-store',
                'total_deactive_sellers': 'fa fa-store-slash',
                'total_offline_sellers': 'fa fa-power-off',
                'total_online_sellers': 'fa fa-wifi',
                'total_approved_sellers': 'fa fa-check-circle',
                'total_pending_sellers': 'fa fa-hourglass-half',
            };
            return icons[key] || 'fa fa-store';
        },
        getSellerIconClass(key) {
            const classes = {
                'total_active_sellers': 'stats-icon-big lightgreen',
                'total_deactive_sellers': 'stats-icon-big red',
                'total_offline_sellers': 'stats-icon-big orange',
                'total_online_sellers': 'stats-icon-big lightgreen',
                'total_approved_sellers': 'stats-icon-big lightgreen',
                'total_pending_sellers': 'stats-icon-big sky',
            };
            return classes[key] || 'stats-icon-big lightgreen';
        },
        getDeliveryBoyIcon(key) {
            const icons = {
                'total_delivery_boys': 'fa fa-motorcycle',
                'total_pending_requests': 'fa fa-hourglass-half',
                'total_online_delivery_boys': 'fa fa-wifi',
            };
            return icons[key] || 'fa fa-motorcycle';
        },
        getDeliveryBoyIconClass(key) {
            const classes = {
                'total_delivery_boys': 'stats-icon-big orange',
                'total_pending_requests': 'stats-icon-big sky',
                'total_online_delivery_boys': 'stats-icon-big lightgreen',
            };
            return classes[key] || 'stats-icon-big orange';
        },
        getSupportTicketIcon(key) {
            const icons = {
                'seller_raised_tickets': 'fa fa-ticket-alt',
                'delivery_boy_raised_tickets': 'fa fa-ticket-alt',
            };
            return icons[key] || 'fa fa-ticket-alt';
        },
        getSupportTicketIconClass(key) {
            const classes = {
                'seller_raised_tickets': 'stats-icon-big sky',
                'delivery_boy_raised_tickets': 'stats-icon-big sky',
            };
            return classes[key] || 'stats-icon-big sky';
        },
        showError(message) {
            this.$swal.fire({
                icon: 'error',
                title: __('error'),
                text: message
            });
        },
    }
};
</script>

<style scoped>
.stats-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border: none;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.15) !important;
}

.stats-icon-big.red {
    background-color: #e74c3c;
}

.stats-icon-big.red i {
    color: #fff;
}

h4 {
    font-weight: 600;
    color: #2c3e50;
}

h6.text-muted {
    font-size: 0.875rem;
    font-weight: 500;
}
</style>
