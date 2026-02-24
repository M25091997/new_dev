<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>View Order</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else-if="isDeliveryBoyRoute">
                                <router-link to="/delivery_boy/">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/orders">View Order</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else-if="isDeliveryBoyRoute">
                                <router-link to="/delivery_boy/orders">View Order</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/orders">View Order</router-link>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">
                                Order Details
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div v-if="order" class="row">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h4>Order Details</h4>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <tbody>
                                    <tr>
                                        <th class="th-width">Order Id</th>
                                        <td>{{ order.order_id }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Email</th>
                                        <td>{{ order.user_email }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">O. Note</th>
                                        <td>{{ order.order_note }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Status</th>
                                        <td>
                                            {{ order.status_name }}
                                        </td>
                                    </tr>
                                    <tr v-if="order.delivery_status && order.delivery_boy_name">
                                        <th class="th-width">Delivery Status</th>
                                        <td>
                                            <span class="badge" :class="getDeliveryStatusBadgeClass(order.delivery_status)">
                                                {{ getDeliveryStatusText(order.delivery_status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Name</th>
                                        <td>{{ order.user_name }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Contact</th>
                                        <td>{{ order.user_mobile | mobileMask }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Area</th>
                                        <td>{{ order.address }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Pincode</th>
                                        <td>{{ order.pincode }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">OTP</th>
                                        <td>{{ order.otp }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Delivery Boy</th>
                                        <td>
                                            <template v-if="order.delivery_boy_name">
                                                {{ order.delivery_boy_name }}
                                            </template>
                                            <template v-else>
                                                Not Assign
                                            </template>
                                        </td>
                                    </tr>
                                    <tr v-if="order.seller_pickup_otp && order.delivery_boy_name">
                                        <th class="th-width">Seller Pickup OTP</th>
                                        <td>
                                            <strong style="font-size: 18px; color: #28a745;">{{ order.seller_pickup_otp }}</strong>
                                            <small class="text-muted d-block">Share this OTP with delivery boy for pickup verification</small>
                                        </td>
                                    </tr>
                                    <tr v-if="this.$roleDeliveryBoy !== this.login_user.role.name">
                                        <th class="th-width">Assign Delivery Boy</th>
                                        <td>
                                            <form class="row g-3 align-items-center" ref="my-form" @submit.prevent="assignDeliveryBoy">
<!--                                                <div class="col-9">
                                                    <label class="visually-hidden" for="delivery_boy_id">Delivery Boy</label>
                                                    <select id="delivery_boy_id" name="status" class="form-control form-select" v-model="delivery_boy_id">
                                                        <option value="">Select Delivery Boy</option>
                                                        <option v-for="boy in deliveryBoys" :value='boy.id'>{{ boy.name }}</option>
                                                    </select>
                                                </div>
                                                <div class="col-3">
                                                    <button type="submit" class="btn btn-primary" :disabled="delivery_boy_id ==='' " > Update </button>
                                                </div>-->
                                                <div class="input-group">
                                                    <label class="visually-hidden" for="delivery_boy_id">Delivery Boy</label>
                                                    <select id="delivery_boy_id" name="status" class="form-control form-select" v-model="delivery_boy_id">
                                                        <option value="">Select Delivery Boy</option>
                                                        <option v-for="boy in deliveryBoys" :value='boy.id'>{{ boy.name }}</option>
                                                    </select>
                                                    <div class="input-group-append">
                                                        <button type="submit" class="btn btn-primary" :disabled="delivery_boy_id ==='' || isLoadingDboy " >
                                                            <template v-if="isLoadingDboy"><b-spinner small label="Spinning"></b-spinner></template> Update </button>
                                                    </div>
                                                </div>

                                            </form>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Update Status</th>
                                        <td>
                                            <form class="row g-3 align-items-center" ref="my-form" @submit.prevent="updateStatus">
<!--                                                <div class="col-9">
                                                    <label class="visually-hidden" for="status">Status</label>
                                                    <select id="status" name="status" class="form-control form-select" v-model="order_status_id">
                                                        <option value="">Select Order Status</option>
                                                        <option v-for="status in statuses" :value='status.id'>{{ status.status }}</option>
                                                    </select>
                                                </div>
                                                <div class="col-3">
                                                    <button type="submit" class="btn btn-primary" :disabled="order_status_id === ''" > Update </button>
                                                </div>-->

                                                <div class="input-group">
                                                    <label class="visually-hidden" for="status">Status</label>
                                                    <select id="status" name="status" class="form-control form-select" v-model="order_status_id">
                                                        <option value="">Select Order Status</option>
                                                        <option v-for="status in statuses" :value='status.id'>{{ status.status }}</option>
                                                    </select>
                                                    <div class="input-group-append">
                                                        <button type="submit" class="btn btn-primary" :disabled="order_status_id === '' || isLoadingUstatus" > <template v-if="isLoadingUstatus"><b-spinner small label="Spinning"></b-spinner></template> Update </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>

                                    <!-- Cancel Order (show only when order is not already cancelled/returned) -->
                                    <tr v-if="order.active_status != 7 && order.active_status != 8">
                                        <th class="th-width">Cancel Order</th>
                                        <td>
                                            <button type="button" class="btn btn-danger" @click="cancelOrder" :disabled="isLoadingCancelOrder">
                                                <template v-if="isLoadingCancelOrder"><b-spinner small label="Spinning"></b-spinner> Cancelling...</template>
                                                <template v-else><i class="fa fa-times"></i> Cancel Order</template>
                                            </button>
                                            <small class="text-muted d-block mt-1">Cancel order. If seller was already credited, amount will be deducted from seller wallet.</small>
                                        </td>
                                    </tr>

                                    <!-- order accepted and rejected by seller (Admin panel + Seller panel) -->
                                    <tr>
                                        <th class="th-width">Order Accepted By Seller</th>
                                        <td v-if="order.seller_order_status==0">
                                            <!-- Show Accept/Reject for Seller, Admin and Super Admin -->
                                            <div v-if="canAcceptRejectOrder">
                                                <button class="btn btn-primary me-2" style="background-color: green; border-color: green;" @click="orderAccepted">Accept</button>
                                                <button class="btn btn-danger" style="background-color: red; border-color: red;" @click="orderRejected">Reject</button>
                                                <small v-if="isSellerRoute" class="text-muted d-block mt-1">As seller</small>
                                                <small v-else class="text-muted d-block mt-1">Admin action on behalf of seller</small>
                                            </div>
                                            <div v-else>
                                                <span class="badge bg-warning">Pending</span>
                                            </div>
                                        </td>
                                        <td v-else>
                                            <span class="badge bg-success" v-if="order.seller_order_status==1">Accepted</span>
                                            <span class="badge bg-danger" v-if="order.seller_order_status==2">Rejected</span>
                                            <span class="badge bg-warning" v-if="order.seller_order_status==0">Pending</span>
                                        </td>
                                    </tr>

                                    <!-- seller reject reason -->
                                    <tr v-if="order.seller_order_status==2">
                                        <th class="th-width">Seller Reject Reason</th>
                                        <td>
                                            <span class="badge bg-danger">{{ order.seller_order_reject_reason }}</span>
                                        </td>
                                    </tr>

            <!-- Shiprocket Order Management -->
            <tr>
                <th class="th-width">Shiprocket Order</th>
                <td>
                    <!-- Show Create Button if no Shiprocket order exists -->
                    <div v-if="!order.shiprocket_order || !order.shiprocket_order.shiprocket_order_id">
                        <button class="btn btn-primary" @click="showOrderPreview">
                            <i class="fa fa-rocket"></i> Create Shiprocket Order
                        </button>
                    </div>
                    
                    <!-- Show Shiprocket Order Details and Actions if order exists -->
                    <div v-else>
                        <div class="alert alert-success mb-3">
                            <strong>Shiprocket Order Created!</strong><br>
                            <strong>Order ID:</strong> {{ order.shiprocket_order.shiprocket_order_id }}<br>
                            <strong>Shipment ID:</strong> {{ order.shiprocket_order.shiprocket_shipment_id }}<br>
                            <strong>Status:</strong> <span class="badge" :class="getShiprocketStatusClass(order.shiprocket_order.status)">{{ order.shiprocket_order.status || 'N/A' }}</span>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-2">Order Actions:</h6>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-info btn-sm" @click="trackShiprocketOrder">
                                        <i class="fa fa-truck"></i> Track Shipment
                                    </button>
                                    <button class="btn btn-warning btn-sm" @click="downloadShiprocketLabel">
                                        <i class="fa fa-download"></i> Download Label
                                    </button>
                                    <button class="btn btn-secondary btn-sm" @click="viewShiprocketDetails">
                                        <i class="fa fa-eye"></i> View Details
                                    </button>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="mb-2">Order Management:</h6>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-success btn-sm" @click="refreshShiprocketStatus" :disabled="isRefreshingStatus">
                                        <template v-if="isRefreshingStatus">
                                            <b-spinner small label="Spinning"></b-spinner> Refreshing...
                                        </template>
                                        <template v-else>
                                            <i class="fa fa-refresh"></i> Refresh Status
                                        </template>
                                    </button>
                                    <button class="btn btn-danger btn-sm" @click="cancelShiprocketOrder" :disabled="isCancellingOrder">
                                        <template v-if="isCancellingOrder">
                                            <b-spinner small label="Spinning"></b-spinner> Cancelling...
                                        </template>
                                        <template v-else>
                                            <i class="fa fa-times"></i> Cancel Order
                                        </template>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
                                    
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h4>Billing Details</h4>
                            <span class="pull-right">

                                <button @click="downloadInvoice" v-b-tooltip.hover title="Download Invoice" class="btn btn-secondary btn-sm me-2" :disabled="isLoading" >
                                    <template v-if="isLoading" >
                                        <b-spinner small label="Spinning"></b-spinner> Downloading...
                                    </template>
                                    <template v-else>
                                        <i class="fa fa-download"></i> Download Invoice
                                    </template>
                                </button>

                                <!-- <router-link :to="{ name: 'InvoiceOrder',params: { id: order.order_id }}" v-b-tooltip.hover title="Generate Invoice" class="btn btn-primary btn-sm">
                                    <i class="fa fa-file" aria-hidden="true"></i> Generate Invoice
                                </router-link> -->
                                <router-link :to="invoiceRoute" v-b-tooltip.hover title="Generate Invoice" class="btn btn-primary btn-sm">
                                    <i class="fa fa-file" aria-hidden="true"></i> Generate Invoice
                                </router-link>
                            </span>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <tbody>
                                    <tr>
                                        <th class="th-width">Order Date</th>
                                        <td> {{ formatDate(order.orders_created_at) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Address</th>
                                        <td colspan="3">{{ order.order_address}}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Delivery Time</th>
                                        <td>{{ order.delivery_time }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Total ({{ $currency }})</th>
                                        <td>{{ order.total }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Disc. {{ $currency }}( % )</th>
                                        <td>{{ discount_in_rupees+' ( '+ order.discount+'% )' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Wallet Used ({{ $currency }})</th>
                                        <td>{{ order.wallet_balance }}</td>
                                        <!-- <td>
                                            <div class="input-group">
                                                <input type="number" class="form-control" name="input_discount" :value="order.discount" min=0 max=100 placeholder="Discount %" aria-label="Discount %" aria-describedby="save">
                                                <button class="btn btn-primary" type="button" id="save">Save</button>
                                            </div>
                                        </td> -->
                                    </tr>
                                    <tr>
                                        <th class="th-width">Promo Disc. ({{ $currency }})</th>
                                        <td>{{ order.promo_discount }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Promo Code</th>
                                        <td>{{ order.promo_code }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">D.Charge ({{ $currency }})</th>
                                        <td>{{ order.delivery_charge }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Handling Fee ({{ $currency }})</th>
                                        <td>{{ order.handling_fee || 0 }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Small Cart Charge ({{ $currency }})</th>
                                        <td>{{ order.small_cart_charge || 0 }}</td>
                                    </tr>
                                    <tr v-if="order.tip_amount && parseFloat(order.tip_amount) > 0">
                                        <th class="th-width">Tip Amount ({{ $currency }})</th>
                                        <td>{{ order.tip_amount }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Payable Total( {{ $currency }} )</th>
                                        <td>
                                            <input type="number" class="form-control" name="final_total" :value="order.final_total" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Payment Method</th>
                                        <td>{{ order.payment_method }}</td>
                                    </tr>
                                    <tr>
                                        <th class="th-width">Payment Status</th>
                                        <td>
                                            <span v-if="order.payment_method === 'COD' || order.payment_method === 'cod'" 
                                                  class="badge bg-info">COD</span>
                                            <span v-else-if="order.transaction && (order.transaction.status == 1 || order.transaction.status == 'success')" 
                                                  class="badge bg-success">Paid</span>
                                            <span v-else 
                                                  class="badge bg-danger">Unpaid</span>
                                        </td>
                                    </tr>
                                    <tr v-if="order.transaction && order.transaction.txn_id">
                                        <th class="th-width">Transaction ID</th>
                                        <td>{{ order.transaction.txn_id }}</td>
                                    </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-12 mt-4" v-if="order.pickup_video || order.defect_video">
                    <div class="card">
                        <div class="card-header">
                            <h4>Verification Videos</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6" v-if="order.pickup_video">
                                    <h5 class="mb-3">Pickup Video</h5>
                                    <div class="video-container shadow-sm rounded overflow-hidden bg-black text-center">
                                        <video width="100%" height="auto" controls class="d-inline-block">
                                            <source :src="order.pickup_video" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                </div>
                                <div class="col-md-6" v-if="order.defect_video">
                                    <h5 class="mb-3">Drop Video (Defect Verification)</h5>
                                    <div class="video-container shadow-sm rounded overflow-hidden bg-black text-center">
                                        <video width="100%" height="auto" controls class="d-inline-block">
                                            <source :src="order.defect_video" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                    <div v-if="order.defect_notes" class="mt-3 p-3 bg-light rounded border-start border-4 border-warning">
                                        <strong><i class="fa fa-sticky-note"></i> Notes: </strong> {{ order.defect_notes }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-12 mt-4">
                    <h4>List of Order Items</h4>
                    <div class="row">
                        <div class="col-md-4" v-for="item in order_items">
                            <div class="card">
                                <div class="card-body">
                                    <b>Name :- </b>{{ item.product_name+" ("+item.variant_name+")" }}
                                    <br>
                                    <b>Quantity :- </b>{{ item.quantity }}
                                    <br>
                                    <b>Variant :- </b>{{ item.variant_name }}
                                    <br>
                                    <b>Subtotal( {{ $currency }} ) :- </b>{{ item.sub_total }}
                                    <div class="row mt-3">
                                        <div class="col-6">
                                            <b-button v-b-tooltip.hover title="View Item Details" class="btn btn-block btn-primary"  @click="sendInfo(item)">
                                                View Item Details
                                            </b-button>
                                        </div>
                                        <div class="col-6" v-if="isSellerRoute">
                                            <router-link :to="{ name: 'SellerViewProduct',params: { id: item.product_id }}" v-b-tooltip.hover title="View Product" class="btn btn-block btn-light-primary">View Product</router-link>
                                        </div>
                                        <div class="col-6" v-else-if="isDeliveryBoyRoute">
                                            <router-link :to="{ name: 'DeliveryBoyViewProduct',params: { id: item.product_id }}" v-b-tooltip.hover title="View Product" class="btn btn-block btn-light-primary">View Product</router-link>
                                        </div>
                                        <div class="col-6" v-else>
                                            <router-link :to="{ name: 'ViewProduct',params: { id: item.product_id }}" v-b-tooltip.hover title="View Product" class="btn btn-block btn-light-primary">View Product</router-link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
<!--                <table class="table table-bordered">
                    <tbody>
                    <tr>
                        <th style="width: 150px">Items</th>
                        <td colspan="3">
                            <div class="row">
                                <div class="col-md-12">
                                    <h4>Standard Shipping Order items</h4>
                                </div>
                            </div>
                            <div class="divider">
                                <div class="divider-text"><h5>List of Order Items</h5></div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-4" v-for="item in order_items">
                                    <ul class="list-group">
                                        <li class="list-group-item"><b>Name :- </b>{{ item.product_name+" ("+item.variant_name+")" }}</li>
                                        <li class="list-group-item capitalize" v-if="item.active_status" >
                                            <b>Status :- </b>{{ item.active_status }}
                                        </li>
                                        <li class="list-group-item"><b>Product Id :- </b>{{ item.product_id }}
                                            <router-link :to="{ name: 'ViewProduct',params: { id: item.product_id }}" v-b-tooltip.hover title="View" class="btn btn-primary btn-sm pull-right"><i class="fa fa-eye"></i></router-link>
                                        </li>
                                        <li class="list-group-item" v-if="item.seller_name" ><b>Seller Name :- </b>{{ item.seller_name }}</li>
                                        <li class="list-group-item"><b>User Name :- </b>{{ item.user_name }}</li>
                                        <li class="list-group-item"><b>Variant Id :- </b>{{ item.product_variant_id }}</li>
                                        <li class="list-group-item"><b>Quantity :- </b>{{ item.quantity }}</li>
                                        <li class="list-group-item"><b>Price :- </b>{{ item.price }}</li>
                                        <li class="list-group-item"><b>Discounted Price( {{ $currency }} ) :- </b>{{ item.discounted_price }}</li>
                                        <li class="list-group-item"><b>Tax Amount( {{ $currency }} ) :- </b>{{ item.tax_amount }}</li>
                                        <li class="list-group-item"><b>Tax Percentage(%) :- </b>{{ item.tax_percentage }}</li>
                                        <li class="list-group-item"><b>Subtotal( {{ $currency }} ) :- </b>{{ item.sub_total }}</li>
                                        <li class="list-group-item">
                                            <a class=" col-sm-12 btn btn-success" :href="whatsappMessageLink(order.country_code,order.mobile,order.user_name,order.id, item.id)"
                                               target="_blank" title="Send Whatsapp Notification">
                                                <i class="fa fa-whatsapp"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </div>

                            </div>
                        </td>
                    </tr>

                    </tbody>
                </table>-->

<!--                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>Order Details</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <table class="table table-bordered ">
                                        <tbody>
                                        <tr>
                                            <th style="width: 150px">ID</th>
                                            <td>{{ order.order_id }}</td>
                                            <th style="width: 150px">Name</th>
                                            <td>{{ order.user_name }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width: 150px">Email</th>
                                            <td>{{ order.user_email }}</td>
                                            <th style="width: 150px">Contact</th>
                                            <td>{{ order.user_mobile }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width: 150px">O. Note</th>
                                            <td>{{ order.order_note }}</td>
                                            <th style="width: 150px">Area</th>
                                            <td>{{ order.address }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width: 150px">Pincode</th>
                                            <td>{{ order.pincode }}</td>
                                            <th style="width: 150px">OTP</th>
                                            <td>{{ order.otp }}</td>
                                        </tr>

                                        <tr>
                                            <th style="width: 150px">Status</th>
                                            <td>{{ order.active_status }}</td>
                                            <th style="width: 150px">Update Status</th>
                                            <td colspan="3">
                                                <form class="row g-3 align-items-center" ref="my-form" @submit.prevent="updateStatus">
                                                    <div class="col-4">
                                                        <label class="visually-hidden" for="status">Status</label>
                                                        <select id="status" name="status" class="form-control form-select" v-model="order_status_id">
                                                            <option value="">Select Order Status</option>
                                                            <option v-for="status in statuses" :value='status.id'>{{ status.status }}</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-3">
                                                        <button type="submit" class="btn btn-sm btn-primary" :disabled="order_status_id === ''" > Update </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>


&lt;!&ndash;                                        <tr>
                                            <th style="width: 150px">Status Update</th>
                                            <td colspan="3">
                                                <form class="row g-3 align-items-center" ref="my-form" @submit.prevent="updateItemsStatus">
                                                    <div class="col-2">
                                                        <div class="form-check">
                                                            <input id="all_select" type="checkbox" v-model="all_select" @click="allSelectCheckBox" class="form-check-input">
                                                            <label for="all_select"> {{ all_select == true ? 'Uncheck All' : "Select All" }} </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <label class="visually-hidden" for="status">Status</label>
                                                        <select id="status" name="status" class="form-control form-select" v-model="status_id" :disabled="selectedItems.length === 0">
                                                            <option value="">Select Order Status</option>
                                                            <option v-for="status in statuses" :value='status.id'>{{ status.status }}</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-3">
                                                        <button type="submit" class="btn btn-sm btn-primary" :disabled="selectedItems.length === 0" > Update </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>&ndash;&gt;
                                        <tr>
                                            <th style="width: 150px">Delivery Boy</th>
                                            <td>
                                                <template v-if="order.delivery_boy_name">
                                                    {{ order.delivery_boy_name }}
                                                </template>
                                                <template v-else>
                                                    Not Assign
                                                </template>
                                            </td>
                                            <th style="width: 150px">Assign Delivery Boy</th>
                                            <td colspan="3">
                                                <form class="row g-3 align-items-center" ref="my-form" @submit.prevent="assignDeliveryBoy">
                                                    <div class="col-4">
                                                        <label class="visually-hidden" for="status">Delivery Boy</label>
                                                        <select id="delivery_boy_id" name="status" class="form-control form-select" v-model="delivery_boy_id">
                                                            <option value="">Select Delivery Boy</option>
                                                            <option v-for="boy in deliveryBoys" :value='boy.id'>{{ boy.name }}</option>
                                                        </select>
                                                    </div>

                                                    <div class="col-3">
                                                        <button type="submit" class="btn btn-sm btn-primary" :disabled="delivery_boy_id ==='' " > Save </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>

                                        <tr>
                                            <th style="width: 150px">Items</th>
                                            <td colspan="3">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <h4>Standard Shipping Order items</h4>
&lt;!&ndash;                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <a href="javascript:void(0)"
                                                               @click="shipprocketModalShow=true">How to manage
                                                                shiprocket order ?</a>
                                                            <button type="button" class="btn btn-sm btn-primary">
                                                                Create Shipprocket Order
                                                            </button>
                                                        </div>&ndash;&gt;
                                                    </div>
                                                </div>
                                                <div class="divider">
                                                    <div class="divider-text"><h5>List of Order Items</h5></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-4 mb-4" v-for="item in order_items">
                                                        <ul class="list-group">


&lt;!&ndash;                                                            <li class="list-group-item  d-flex justify-content-between" v-if="item.id" >
                                                                <span><b>Order Item Id :- </b>{{ item.id }} </span>

                                                                <input type="checkbox" v-model="selectedItems" @change="selectCheckBox" :value="`${item.id}`" class="form-check-input">
                                                            </li>&ndash;&gt;

                                                            <li class="list-group-item capitalize" v-if="item.active_status" >
                                                                <b>Status :- </b>{{ item.active_status }}
                                                            </li>



&lt;!&ndash;                                                            <li class="list-group-item"><b>D.boy :- </b>{{ item.id }}</li>&ndash;&gt;

                                                            <li class="list-group-item"><b>Product Id :- </b>{{ item.product_id }}
                                                                <router-link :to="{ name: 'ViewProduct',params: { id: item.product_id }}" v-b-tooltip.hover title="View" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i></router-link>
                                                            </li>

                                                            <li class="list-group-item" v-if="item.seller_name" ><b>Seller Name :- </b>{{ item.seller_name }}</li>

                                                            <li class="list-group-item"><b>User Name :- </b>{{ item.user_name }}</li>

                                                            <li class="list-group-item"><b>Variant Id :- </b>{{ item.product_variant_id }}</li>
                                                            <li class="list-group-item"><b>Name :- </b>{{ item.product_name+" ("+item.variant_name+")" }}</li>
                                                            <li class="list-group-item"><b>Quantity :- </b>{{ item.quantity }}</li>

                                                            <li class="list-group-item"><b>Price :- </b>{{ item.price }}</li>
                                                            <li class="list-group-item"><b>Discounted Price( {{ $currency }} ) :- </b>{{ item.discounted_price }}</li>
                                                            <li class="list-group-item"><b>Tax Amount( {{ $currency }} ) :- </b>{{ item.tax_amount }}</li>
                                                            <li class="list-group-item"><b>Tax Percentage(%) :- </b>{{ item.tax_percentage }}</li>
                                                            <li class="list-group-item"><b>Subtotal( {{ $currency }} ) :- </b>{{ item.sub_total }}</li>
                                                            <li class="list-group-item">
&lt;!&ndash;                                                                <a class=" col-sm-12 btn btn-success"
                                                                   href="https://api.whatsapp.com/send?phone={{ '+' + order.country_code + ' ' + order.mobile }}&text=Hello {{ order.user_name }} ,Your order with ID :
                                                                   {{ order.id }} is  {{ item.id }} . Please take a note of it. If you have further queries feel free to contact us. Thank you." target='_blank' title="Send Whatsapp Notification"><i class="fa fa-whatsapp"></i></a>&ndash;&gt;
&lt;!&ndash;                                                                <a class=" col-sm-12 btn btn-success" href="https://api.whatsapp.com/send?phone={{ '+' + order.country_code + ' ' + order.mobile }}&text={{ whatsapp_message }}" target='_blank' title="Send Whatsapp Notification">
                                                                    <i class="fa fa-whatsapp"></i>
                                                                </a>&ndash;&gt;
&lt;!&ndash;                                                                <a class=" col-sm-12 btn btn-success"
                                                                   href="https://api.whatsapp.com/send?phone=+91 07600924450&amp;text=Hello Vijya Hirani123567, Your order with ID : 437 is Received. Please take a note of it. If you have further queries feel free to contact us. Thank you."
                                                                   target="_blank" title="Send Whatsapp Notification">
                                                                    <i class="fa fa-whatsapp"></i>
                                                                </a>&ndash;&gt;
                                                                <a class=" col-sm-12 btn btn-success" :href="whatsappMessageLink(order.country_code,order.mobile,order.user_name,order.id, item.id)"
                                                                   target="_blank" title="Send Whatsapp Notification">
                                                                    <i class="fa fa-whatsapp"></i>
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                    &lt;!&ndash;                                                    <div class="card col-md-4" v-for="item in order_items">
                                                                                                            <div class="card-body">

                                                                                                                <input type="checkbox" name="order_items[]" class="form-check-input"><br><br>
                                                                                                                <label class="label label-primary">Order Not Created</label><br><br>
                                                                                                                <b>Order Item Id : </b>815<br>
                                                                                                                <b>D.boy : </b>Not assigned<br>
                                                                                                                <b>Product Id : </b>562
                                                                                                                <a href="https://ecartvendor.wrteam.co.in//view-product-variants.php?id=562" class="btn btn-success btn-xs" title="View Product"><i class="fa fa-eye"></i></a><br>
                                                                                                                <b>Seller : </b>Cappuccino Store<br>
                                                                                                                <b>User Name : </b>WRTeam Customer<br>
                                                                                                                <b>Variant Id : </b>960<br>
                                                                                                                <b>Name : </b>Fresh Brew Co. French Press Singles | Mysore Nugget ( Medium Dark Roast ) | 10 servings(1pack)<br>
                                                                                                                <b>Quantity : </b>1<br>
                                                                                                                <b>Price($) : </b>350<br>
                                                                                                                <b>Discounted Price($) : </b>0<br>
                                                                                                                <b>Tax Amount($) : </b>0<br>
                                                                                                                <b>Tax Percentage(%) : </b>0<br> <b>Subtotal($) : </b>350                                              <div class="clearfix">
                                                                                                                <a class=" col-sm-12 btn btn-success" href="https://api.whatsapp.com/send?phone=+91 9876543210&amp;text=Hello WRTeam Customer, Your order with ID : 313 is Awaiting_payment. Please take a note of it. If you have further queries feel free to contact us. Thank you." target="_blank" title="Send Whatsapp Notification">
                                                                                                                    <i class="fa fa-whatsapp"></i>
                                                                                                                </a>
                                                                                              </div>
                                                                                                            </div>
                                                                                          </div>&ndash;&gt;
                                                </div>
                                            </td>
                                        </tr>


                                        <tr>
                                            <th style="width: 150px">Total ({{ $currency }})</th>
                                            <td>{{ order.total }}</td>
                                            <th style="width: 150px">D.Charge ({{ $currency }})</th>
                                            <td>{{ order.delivery_charge }}</td>
                                        </tr>


                                        <tr>
                                            <th style="width: 150px">Disc. {{ $currency }}( % )</th>
                                            <td>{{ discount_in_rupees+' ( '+ order.discount+'% )' }}</td>

                                            <th style="width: 150px">Promo Disc. ({{ $currency }})</th>
                                            <td>{{ order.promo_discount }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width: 150px">Discount %</th>
                                            <td>
                                                <div class="input-group mb-3">
                                                    <input type="number" class="form-control" name="input_discount" :value="order.discount" min=0 max=100 placeholder="Discount %" aria-label="Discount %" aria-describedby="save">
                                                    <button class="btn btn-primary" type="button" id="save">Save</button>
                                                </div>
                                            </td>
                                            <th style="width: 150px">Payable Total( {{ $currency }} )</th>
                                            <td>
                                                <input type="number" class="form-control" id="final_total" name="final_total" :value="order.final_total" disabled>
                                            </td>
                                        </tr>

                                        <tr>
                                            <th style="width: 150px">Payment Method</th>
&lt;!&ndash;                                            <td>{{ order.payment_method.toUpperCase() }}</td>&ndash;&gt;
                                            <td>{{ order.payment_method }}</td>
&lt;!&ndash;                                            <th style="width: 150px">Wallet Used</th>
                                            <td>{{ order.wallet_balance }}</td>&ndash;&gt;
                                            <th style="width: 150px">Promo Code</th>
                                            <td>{{ order.promo_code }}</td>
                                        </tr>

                                        <tr>
                                            <th style="width: 150px">Address</th>
                                            <td colspan="3">{{ order.address+', '+order.landmark+', '+order.area+', '+order.city+', '+order.state+'-'+order.pincode+', '+order.country }}</td>
                                        </tr>

                                        <tr>
                                            <th style="width: 150px">Order Date</th>
                                            <td>{{ order.created_at }}</td>
                                            <th style="width: 150px">Delivery Time</th>
                                            <td>{{ order.delivery_time }}</td>
                                        </tr>

                                        </tbody>
                                    </table>
                                </div>


                            </div>
                        </div>
                        <div class="card-footer">
                            <router-link :to="{ name: 'InvoiceOrder',params: { id: order.order_id }}" v-b-tooltip.hover title="Generate Invoice" class="btn btn-primary btn-sm pull-right"><i class="fa fa-download"></i>Generate Invoice</router-link>
                        </div>
                    </div>
                </div>-->
            </div>
            <b-modal v-model="itemModalShow" v-bind:hide-footer="true" title="Order Item Details">
                <b-container fluid>
                    <div class="row">
                        <ul class="list-group">
                            <li class="list-group-item"><b>Name :- </b>{{ item.product_name+" ("+item.variant_name+")" }}</li>
                            <li class="list-group-item capitalize" v-if="item.active_status" >
                                <b>Status :- </b>{{ item.active_status }}
                            </li>
                            <li class="list-group-item">
                                <span><b>Product Id :- </b>{{ item.product_id }}</span>
                                <router-link :to="viewProductRoute" v-b-tooltip.hover title="View" class="btn btn-primary btn-sm pull-right"><i class="fa fa-eye"></i></router-link>
                            </li>
                            <li class="list-group-item" v-if="item.seller_name" ><b>Seller Name :- </b>{{ item.seller_name }}</li>
                            <li class="list-group-item"><b>User Name :- </b>{{ item.user_name }}</li>
                            <li class="list-group-item"><b>Variant Id :- </b>{{ item.product_variant_id }}</li>
                            <li class="list-group-item"><b>Quantity :- </b>{{ item.quantity }}</li>
                            <li class="list-group-item"><b>Price :- </b>{{ item.price }}</li>
                            <li class="list-group-item"><b>Discounted Price( {{ $currency }} ) :- </b>{{ item.discounted_price }}</li>
                            <li class="list-group-item"><b>Tax Amount( {{ $currency }} ) :- </b>{{ item.tax_amount }}</li>
                            <li class="list-group-item"><b>Tax Percentage(%) :- </b>{{ item.tax_percentage }}</li>
                            <li class="list-group-item"><b>Handling Fee( {{ $currency }} ) :- </b>{{ item.handling_fee || 0 }}</li>
                            <li class="list-group-item"><b>Subtotal( {{ $currency }} ) :- </b>{{ item.sub_total }}</li>
                            <li class="list-group-item">
                                <a class=" col-sm-12 btn btn-success" :href="whatsappMessageLink(order.country_code,order.mobile,order.user_name,order.id, item.id)"
                                   target="_blank" title="Send Whatsapp Notification">
                                   <svg fill="#ffffff" width="64px" height="64px" viewBox="0 0 24 24" role="img" xmlns="http://www.w3.org/2000/svg" stroke="#ffffff"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><title>WhatsApp icon</title><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"></path></g></svg> WhatsApp
                                </a>
                            </li>
                        </ul>
                    </div>
                </b-container>
            </b-modal>
        </div>

        <!-- Shiprocket Order Preview Modal -->
        <b-modal 
            v-model="showPreviewModal" 
            title="Shiprocket Order Preview" 
            size="xl" 
            scrollable
            :hide-footer="true"
            @hidden="onPreviewModalHidden"
        >
            <ShiprocketOrderPreview 
                v-if="showPreviewModal"
                :orderId="id"
                @close="showPreviewModal = false"
                @order-created="onOrderCreated"
            />
        </b-modal>
    </div>
</template>
<script>
import axios from "axios";
import Auth from '../../Auth.js';
import ShiprocketOrderPreview from './ShiprocketOrderPreview.vue';

export default {
    components: {
        ShiprocketOrderPreview
    },
    data: function () {
        return {
            login_user: Auth.user,

            isLoading:false,
            isLoadingDboy: false,
            isLoadingUstatus: false,
            isCreatingOrder: false,
            isCancellingOrder: false,
            isRefreshingStatus: false,
            isLoadingCancelOrder: false,

            id: null,
            order: {},
            order_items: [],

            discount_in_rupees: 0,
            whatsapp_message:"",

            order_status_id: "",

            selectedItems: [],
            select: '',
            all_select: false,

            statuses:'',
            status_id:'',

            deliveryBoys:'',
            delivery_boy_id:'',
            itemModalShow: false,
            item:'',
            userRole: '', // Change this based on the user's role
            creatingShiprocketOrder: false,
            showPreviewModal: false,
        }
        
    },
    computed: {
    isSellerRoute() {
      // Use this.$route to access the current route
      return this.$route.path.startsWith('/seller/');
    },
    isDeliveryBoyRoute() {
      // Use this.$route to access the current route
      return this.$route.path.startsWith('/delivery_boy/');
    },
    canAcceptRejectOrder() {
      const role = this.login_user.role && this.login_user.role.name ? this.login_user.role.name : '';
      return role === 'Seller' || role === 'Admin' || role === 'Super Admin';
    },
    invoiceRoute() {
      // Define route configurations based on user roles
      let routeConfig = null;
      switch (this.login_user.role.name) {
        case 'Seller':
          routeConfig = {
            name: 'SellerInvoiceOrder',
            params: { id: this.order.order_id },
          };
          break;
        case 'Delivery Boy':
          routeConfig = {
            name: 'DeliveryBoyInvoiceOrder',
            params: { id: this.order.order_id },
          };
          break;
        case 'Admin':
         routeConfig = {
            name: 'InvoiceOrder',
            params: { id: this.order.order_id },
          };
          break;
        case 'Super Admin':
          routeConfig = {
            name: 'InvoiceOrder',
            params: { id: this.order.order_id },
          };
          break;
        default:
          // Handle any other roles or cases
          break;
      }

      return routeConfig;
    },
    viewProductRoute() {
      // Define route configurations based on user roles
      let routeConfig = null;
      switch (this.login_user.role.name) {
        case 'Seller':
          routeConfig = {
            name: 'SellerViewProduct',
            params: { id: this.item.product_id },
          };
          break;
        case 'Delivery Boy':
          routeConfig = {
            name: 'DeliveryBoyViewProduct',
            params: { id: this.item.product_id },
          };
          break;
        case 'Admin':
         routeConfig = {
            name: 'ViewProduct',
            params: { id: this.item.product_id},
          };
          break;
        case 'Super Admin':
          routeConfig = {
            name: 'ViewProduct',
            params: { id: this.item.product_id },
          };
          break;
        default:
          // Handle any other roles or cases
          break;
      }

      return routeConfig;
    },
  },
    created: function () {
        this.id = this.$route.params.id;
        //this.record = this.$route.params.record;
        if (this.id) {
            this.getOrderStatus();
            this.getOrder();
        }
        if (this.order.discount > 0) {
            let discounted_amount = this.order.total * this.order.discount / 100;
            let final_total = this.order.total - discounted_amount;
            this.discount_in_rupees = this.order.total - final_total;
        }
        //this.whatsapp_message = "Hello " . ucwords(this.order.user_name) . ", Your order with ID : " . this.order.id . " is " . ucwords($item[8]) . ". Please take a note of it. If you have further queries feel free to contact us. Thank you.";
    },
    methods: {
        getOrderStatus: function () {
            let vm = this;
            axios.get(this.$apiUrl + '/order_statuses').then((response) => {
                this.isLoading = false;
                let data = response.data;
                // Include all statuses (including Cancelled 7, Returned 8) so current status shows correctly after cancel
                this.statuses = data.data || [];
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
        },
        formatDate(dateTime) {
            const date = new Date(dateTime);
            const day = date.getDate().toString().padStart(2, '0');
            const month = (date.getMonth() + 1).toString().padStart(2, '0'); // Month is 0-based
            const year = date.getFullYear();

            return `${day}-${month}-${year}`;
        },
        getDeliveryStatusText(status) {
            const statusMap = {
                'assigned': 'Delivery Boy Assigned',
                'reached_seller': 'Reached Seller Location',
                'picked_up': 'Picked Up from Seller',
                'reached_customer': 'Reached Customer Location',
                'delivered': 'Delivered'
            };
            return statusMap[status] || status;
        },
        getDeliveryStatusBadgeClass(status) {
            const classMap = {
                'assigned': 'bg-info',
                'reached_seller': 'bg-primary',
                'picked_up': 'bg-warning',
                'reached_customer': 'bg-secondary',
                'delivered': 'bg-success'
            };
            return classMap[status] || 'bg-light';
        },
        getOrder() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/orders/view/' + this.id)
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    if (data.status === 1) {
                        this.order = response.data.data.order;
                        this.order_items = response.data.data.order_items;
                        this.deliveryBoys = response.data.data.deliveryBoys;

                        this.delivery_boy_id = (this.order.delivery_boy_id != 0 && this.order.delivery_boy_id != "") ? this.order.delivery_boy_id:"";
                        this.order_status_id = (this.order.active_status != 0 && this.order.active_status != "") ? this.order.active_status : "";

                    } else {
                        this.showError(data.message);
                        setTimeout(() => {
                            this.$router.back();
                        }, 1000);
                    }
                }).catch(error => {
                this.isLoading = false;
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                }else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
            });
        },

        sendInfo(item) {
            this.item = item;
            this.itemModalShow = true;
        },

        /*deleteRecord(variant_id) {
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
                    let postData = {
                        id: variant_id
                    }
                    axios.post(this.$apiUrl + '/products/delete', postData)
                        .then((response) => {
                            let data = response.data;
                            this.getProduct();
                            this.showMessage("success", data.message);
                            //this.showSuccess(data.message);
                        });
                }
            });
        },*/

        whatsappMessageLink(country_code,mobile,user_name,order_id, item_id){
            return "https://api.whatsapp.com/send?phone=+"+country_code+" "+mobile+"&text=Hello "+user_name+" ,Your order with ID :"+order_id+" is  "+item_id+". Please take a note of it. If you have further queries feel free to contact us. Thank you.";
        },
        updateStatus(){
            let vm = this;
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
                   this.isLoadingUstatus = true
                    let postData = {
                        order_id: this.id,
                        status_id:this.order_status_id,
                        delivery_boy_id:this.delivery_boy_id

                    }
                    axios.post(this.$apiUrl + '/orders/update_status', postData).then((response) => {
                        this.isLoadingUstatus = false
                        let data = response.data;
                        if (data.status === 1) {
                            //this.showSuccess(data.message);
                            this.order_status_id = '';
                            this.getOrder();
                            this.showMessage("success", data.message);
                            setTimeout(
                                function () {
                                    vm.$swal.close();
                                }, 2000);
                        } else {
                            vm.showError(data.message);
                            vm.isLoadingUstatus = false;
                        }
                    }).catch(error => {
                        vm.isLoadingUstatus = false;
                        this.showError("Something went wrong!");
                    });
                }
            });
        },

        assignDeliveryBoy(){
            this.isLoadingDboy = true
            let postData = {
                order_id: this.id,
                delivery_boy_id:this.delivery_boy_id
            }
            axios.post(this.$apiUrl + '/orders/assign_delivery_boy', postData).then((response) => {
                this.isLoadingDboy = false
                let data = response.data;
                if (data.status === 1) {
                    //this.showSuccess(data.message);
                    this.delivery_boy_id = '';
                    this.getOrder();
                    this.showMessage("success", data.message);
                    setTimeout(
                        function () {
                            vm.$swal.close();
                        }, 2000);
                } else {
                    this.showMessage("error",data.message);
                    this.isLoadingDboy = false;
                }
            }).catch(error => {
                this.isLoadingDboy = false;
                this.showError("Something went wrong!");
            });
        },

        downloadInvoice(){
            this.isLoading = true;
            let postData = {
                order_id: this.id,
            }
            axios({
                url: this.$apiUrl + '/orders/invoice_download',
                method: 'post',
                responseType: 'blob',
                /*responseType: 'application/pdf',*/
                data: postData
            }).then((response) => {
                var fileURL = window.URL.createObjectURL(new Blob([response.data]));
                var fileLink = document.createElement('a');
                fileLink.href = fileURL;
                fileLink.setAttribute('download', 'Invoice-No:#'+this.id+'.pdf');
                document.body.appendChild(fileLink);
                fileLink.click();
                this.isLoading = false;
            }).catch(error => {
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                }else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
                this.isLoading = false;
            });
        },


        allSelectCheckBox() {
            if (this.all_select == false) {
                this.all_select = true
                this.order_items.forEach(item => {
                    this.selectedItems.push(item.id)
                });
            } else {
                this.all_select = false
                this.selectedItems = []
            }
        },
        selectCheckBox() {
            let uniqueSelectedItems = [...new Set(this.selectedItems)];
            if (this.order_items.length === uniqueSelectedItems.length) {
                this.all_select = true
            } else {
                this.all_select = false
            }
        },
        updateItemsStatus(){
            let vm = this;
            let uniqueSelectedItems =  [...new Set(this.selectedItems)];
            if (uniqueSelectedItems.length !== 0) {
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
                        let ids = uniqueSelectedItems.toString();
                        this.isLoading = true
                        let postData = {
                            ids: ids,
                            status_id:this.status_id
                        }
                        axios.post(this.$apiUrl + '/orders/update_items_status', postData).then((response) => {
                            this.isLoading = false
                            let data = response.data;
                            if (data.status === 1) {
                                //this.showSuccess(data.message);
                                this.getOrder();
                                this.status_id = '';
                                this.selectedItems = [];
                                this.all_select = false;
                                this.showMessage("success", data.message);
                                setTimeout(
                                    function () {
                                        vm.$swal.close();
                                    }, 2000);
                            } else {
                                vm.showError(data.message);
                                vm.isLoading = false;
                            }
                        }).catch(error => {
                            vm.isLoading = false;
                            this.showError("Something went wrong!");
                        });
                    }
                });
            } else {
                this.showWarning("Select at least one record!");
            }
        },
        orderAccepted() {
            let vm = this;
            this.$swal.fire({
                title: "Accept Order?",
                text: "Are you sure you want to accept this order?",
                confirmButtonText: "Yes, Accept",
                cancelButtonText: "Cancel",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#37a279',
                cancelButtonColor: '#d33',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true;
                    let postData = {
                        order_id: this.id,
                        status: 1, // 1 for accepted
                        reason: null
                    };
                    axios.post(this.$apiUrl + '/orders/seller-order-status', postData)
                        .then((response) => {
                            this.isLoading = false;
                            let data = response.data;
                            if (data.status === 1) {
                                this.getOrder();
                                this.showMessage("success", data.message);
                            } else {
                                this.showError(data.message);
                            }
                        }).catch(error => {
                            this.isLoading = false;
                            if (error.request && error.request.statusText) {
                                this.showError(error.request.statusText);
                            } else if (error.message) {
                                this.showError(error.message);
                            } else {
                                this.showError("Something went wrong!");
                            }
                        });
                }
            });
        },
        cancelOrder() {
            let vm = this;
            this.$swal.fire({
                title: "Cancel Order?",
                text: "Are you sure you want to cancel this order? If the seller was already credited for this order, the amount will be deducted from the seller's wallet.",
                confirmButtonText: "Yes, Cancel Order",
                cancelButtonText: "No, Keep Order",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) {
                    vm.isLoadingCancelOrder = true;
                    let postData = {
                        order_id: this.id,
                        status_id: 7,
                        delivery_boy_id: this.delivery_boy_id || ''
                    };
                    axios.post(this.$apiUrl + '/orders/update_status', postData).then((response) => {
                        vm.isLoadingCancelOrder = false;
                        let data = response.data;
                        if (data.status === 1) {
                            vm.getOrder();
                            vm.showMessage("success", data.message || "Order cancelled successfully.");
                        } else {
                            vm.showError(data.message || "Failed to cancel order.");
                        }
                    }).catch(error => {
                        vm.isLoadingCancelOrder = false;
                        if (error.response && error.response.data && error.response.data.message) {
                            vm.showError(error.response.data.message);
                        } else {
                            vm.showError("Something went wrong!");
                        }
                    });
                }
            });
        },
        orderRejected() {
            let vm = this;
            this.$swal.fire({
                title: "Reject Order?",
                text: "Please provide a reason for rejecting this order:",
                input: 'text',
                inputPlaceholder: 'Enter rejection reason...',
                inputValidator: (value) => {
                    if (!value || value.trim() === '') {
                        return 'You need to provide a reason for rejection!';
                    }
                },
                confirmButtonText: "Reject Order",
                cancelButtonText: "Cancel",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.value) {
                    this.isLoading = true;
                    let postData = {
                        order_id: this.id,
                        status: 2, // 2 for rejected
                        reason: result.value
                    };
                    axios.post(this.$apiUrl + '/orders/seller-order-status', postData)
                        .then((response) => {
                            this.isLoading = false;
                            let data = response.data;
                            if (data.status === 1) {
                                this.getOrder();
                                this.showMessage("success", data.message);
                            } else {
                                this.showError(data.message);
                            }
                        }).catch(error => {
                            this.isLoading = false;
                            if (error.request && error.request.statusText) {
                                this.showError(error.request.statusText);
                            } else if (error.message) {
                                this.showError(error.message);
                            } else {
                                this.showError("Something went wrong!");
                            }
                        });
                }
            });
                 },
         createShiprocketOrder() {
             this.creatingShiprocketOrder = true;
             
             axios.post(this.$apiUrl + '/shiprocket/create-order', {
                 order_id: this.id
             }).then((response) => {
                 this.creatingShiprocketOrder = false;
                 let data = response.data;
                 if (data.status === 1) {
                     this.showMessage("success", 'Order created successfully in Shiprocket!');
                     // Refresh order data
                     this.getOrder();
                 } else {
                     this.showError(data.message);
                 }
             }).catch(error => {
                 this.creatingShiprocketOrder = false;
                 if (error.response && error.response.data) {
                     this.showError(error.response.data.message || 'Failed to create Shiprocket order');
                 } else {
                     this.showError('Failed to create Shiprocket order');
                 }
             });
         },
                   trackShiprocketOrder() {
              if (this.order.shiprocket_order && this.order.shiprocket_order.awb_code) {
                  // Use Shiprocket API to get tracking details by AWB code
                  axios.post(this.$apiUrl + '/shiprocket/track-shipment', {
                      awb_code: this.order.shiprocket_order.awb_code
                  }).then((response) => {
                      if (response.data.status === 1) {
                          this.showTrackingDetails(response.data.data);
                      } else {
                          this.showError(response.data.message || 'Failed to get tracking details');
                      }
                  }).catch(error => {
                      this.showError('Failed to get tracking details');
                  });
              } else if (this.order.shiprocket_order && this.order.shiprocket_order.shiprocket_order_id) {
                  // Use Shiprocket API to get tracking details by order ID
                  axios.post(this.$apiUrl + '/shiprocket/track-order', {
                      order_id: this.order.shiprocket_order.shiprocket_order_id
                  }).then((response) => {
                      if (response.data.status === 1) {
                          this.showTrackingDetails(response.data.data);
                      } else {
                          this.showError(response.data.message || 'Failed to get tracking details');
                      }
                  }).catch(error => {
                      this.showError('Failed to get tracking details');
                  });
              } else if (this.order.shiprocket_order && this.order.shiprocket_order.shiprocket_shipment_id) {
                  // Fallback to Shiprocket website if no API data available
                  window.open(`https://shiprocket.co/tracking/${this.order.shiprocket_order.shiprocket_shipment_id}`, '_blank');
              } else {
                  this.showError('Tracking information not available');
              }
          },
          downloadShiprocketLabel() {
              if (this.order.shiprocket_order && this.order.shiprocket_order.shiprocket_order_id) {
                  // Show loading state
                  this.$swal.fire({
                      title: 'Downloading Label...',
                      text: 'Please wait while we generate the shipping label',
                      allowOutsideClick: false,
                      didOpen: () => {
                          this.$swal.showLoading();
                      }
                  });
                  
                  // Use POST request with proper headers for label download
                  axios.post(this.$apiUrl + '/shiprocket/download-label', {
                      order_id: this.order.shiprocket_order.shiprocket_order_id
                  }, {
                      responseType: 'blob',
                      headers: {
                          'Authorization': 'Bearer ' + localStorage.getItem('token'),
                          'Content-Type': 'application/json'
                      }
                  }).then((response) => {
                      // Close loading dialog
                      this.$swal.close();
                      
                      // Check if response is actually a PDF
                      const contentType = response.headers['content-type'];
                      if (contentType && contentType.includes('application/pdf')) {
                          // Create blob and download
                          const blob = new Blob([response.data], { type: 'application/pdf' });
                          const url = window.URL.createObjectURL(blob);
                          const link = document.createElement('a');
                          link.href = url;
                          link.download = `shiprocket-label-${this.order.shiprocket_order.shiprocket_order_id}.pdf`;
                          document.body.appendChild(link);
                          link.click();
                          document.body.removeChild(link);
                          window.URL.revokeObjectURL(url);
                          
                          // Show success message
                          this.$swal.fire({
                              title: 'Success!',
                              text: 'Shipping label downloaded successfully',
                              icon: 'success',
                              confirmButtonText: 'OK'
                          });
                      } else {
                          // Handle error response
                          const reader = new FileReader();
                          reader.onload = () => {
                              try {
                                  const errorData = JSON.parse(reader.result);
                                  this.showError(errorData.message || 'Failed to download label');
                              } catch (e) {
                                  this.showError('Failed to download label - Invalid response format');
                              }
                          };
                          reader.readAsText(response.data);
                      }
                  }).catch(error => {
                      // Close loading dialog
                      this.$swal.close();
                      
                      if (error.response && error.response.data) {
                          // Handle blob error response
                          const reader = new FileReader();
                          reader.onload = () => {
                              try {
                                  const errorData = JSON.parse(reader.result);
                                  this.showError(errorData.message || 'Failed to download label');
                              } catch (e) {
                                  this.showError('Failed to download label');
                              }
                          };
                          reader.readAsText(error.response.data);
                      } else {
                          this.showError('Failed to download label - Network error');
                      }
                  });
              } else {
                  this.showError('Order ID not available');
              }
          },
          viewShiprocketDetails() {
              if (this.order.shiprocket_order && this.order.shiprocket_order.shiprocket_order_id) {
                  // Get Shiprocket order details via API
                  axios.post(this.$apiUrl + '/shiprocket/order-details', {
                      shiprocket_order_id: this.order.shiprocket_order.shiprocket_order_id
                  }).then((response) => {
                      if (response.data.status === 1) {
                          // Pass the entire response data to handle nested structure
                          this.showOrderDetails(response.data.data);
                      } else {
                          this.showError(response.data.message || 'Failed to get order details');
                      }
                  }).catch(error => {
                      console.error('API Error:', error);
                      this.showError('Failed to get order details');
                  });
              } else {
                  this.showError('Order ID not available');
              }
          },
          
          showOrderPreview() {
              this.showPreviewModal = true;
          },
          
          onPreviewModalHidden() {
              this.showPreviewModal = false;
          },
          
          onOrderCreated(orderData) {
              this.$swal.fire({
                  title: "Success!",
                  text: "Shiprocket order created successfully!",
                  icon: 'success',
                  confirmButtonText: "OK"
              });
              // Refresh order data to show Shiprocket details
              this.getOrder();
          },
          
          getShiprocketStatusClass(status) {
              if (!status) return 'bg-secondary';
              
              const statusLower = status.toLowerCase();
              if (statusLower.includes('delivered') || statusLower.includes('completed')) {
                  return 'bg-success';
              } else if (statusLower.includes('in_transit') || statusLower.includes('shipped')) {
                  return 'bg-info';
              } else if (statusLower.includes('pending') || statusLower.includes('processing')) {
                  return 'bg-warning';
              } else if (statusLower.includes('cancelled') || statusLower.includes('failed')) {
                  return 'bg-danger';
              } else {
                  return 'bg-secondary';
              }
          },
          
          cancelShiprocketOrder() {
              this.$swal.fire({
                  title: "Cancel Shiprocket Order?",
                  text: "Are you sure you want to cancel this Shiprocket order? This action cannot be undone.",
                  confirmButtonText: "Yes, Cancel Order",
                  cancelButtonText: "No, Keep Order",
                  icon: 'warning',
                  showCancelButton: true,
                  confirmButtonColor: '#dc3545',
                  cancelButtonColor: '#6c757d',
              }).then(result => {
                  if (result.isConfirmed) {
                      this.isCancellingOrder = true;
                      
                      axios.post(this.$apiUrl + '/shiprocket/cancel-order', {
                          order_id: this.id,
                          shiprocket_order_id: this.order.shiprocket_order.shiprocket_order_id
                      }).then((response) => {
                          this.isCancellingOrder = false;
                          let data = response.data;
                          if (data.status === 1) {
                              this.$swal.fire({
                                  title: "Success!",
                                  text: "Shiprocket order cancelled successfully!",
                                  icon: 'success',
                                  confirmButtonText: "OK"
                              });
                              // Refresh order data
                              this.getOrder();
                          } else {
                              this.showError(data.message || 'Failed to cancel Shiprocket order');
                          }
                      }).catch(error => {
                          this.isCancellingOrder = false;
                          if (error.response && error.response.data) {
                              this.showError(error.response.data.message || 'Failed to cancel Shiprocket order');
                          } else {
                              this.showError('Failed to cancel Shiprocket order');
                          }
                      });
                  }
              });
          },
          
          refreshShiprocketStatus() {
              this.isRefreshingStatus = true;
              
              axios.post(this.$apiUrl + '/shiprocket/refresh-status', {
                  order_id: this.id,
                  shiprocket_order_id: this.order.shiprocket_order.shiprocket_order_id
              }).then((response) => {
                  this.isRefreshingStatus = false;
                  let data = response.data;
                  if (data.status === 1) {
                      this.$swal.fire({
                          title: "Status Updated!",
                          text: "Shiprocket order status has been refreshed successfully!",
                          icon: 'success',
                          confirmButtonText: "OK"
                      });
                      // Refresh order data to show updated status
                      this.getOrder();
                  } else {
                      this.showError(data.message || 'Failed to refresh Shiprocket order status');
                  }
              }).catch(error => {
                  this.isRefreshingStatus = false;
                  if (error.response && error.response.data) {
                      this.showError(error.response.data.message || 'Failed to refresh Shiprocket order status');
                  } else {
                      this.showError('Failed to refresh Shiprocket order status');
                  }
              });
          },
          
          createNewOrder() {
              this.isCreatingOrder = true;
              
              // Show confirmation dialog
              this.$swal.fire({
                  title: "Create Shiprocket Order",
                  text: "Do you want to create a Shiprocket order for this order?",
                  confirmButtonText: "Yes, Create Shiprocket Order",
                  cancelButtonText: "Cancel",
                  icon: 'question',
                  showCancelButton: true,
                  confirmButtonColor: '#28a745',
                  cancelButtonColor: '#6c757d'
              }).then((result) => {
                  if (result.isConfirmed) {
                      // Create Shiprocket order using the dedicated controller
                      axios.post(this.$apiUrl + '/shiprocket/create-order', {
                          order_id: this.id
                      })
                          .then((response) => {
                              this.isCreatingOrder = false;
                              let data = response.data;
                              if (data.status === 1) {
                                  this.$swal.fire({
                                      title: "Success!",
                                      text: `Shiprocket order created successfully!`,
                                      icon: 'success',
                                      confirmButtonText: "OK"
                                  });
                                  // Refresh order data to show Shiprocket details
                                  this.getOrder();
                              } else {
                                  this.showError(data.message || 'Failed to create Shiprocket order');
                              }
                          })
                          .catch(error => {
                              this.isCreatingOrder = false;
                              if (error.response && error.response.data) {
                                  this.showError(error.response.data.message || 'Failed to create Shiprocket order');
                              } else {
                                  this.showError('Failed to create Shiprocket order');
                              }
                          });
                  } else {
                      this.isCreatingOrder = false;
                  }
              });
          },
          
          showTrackingDetails(trackingData) {
              if (!trackingData) {
                  this.showError('No tracking data available');
                  return;
              }
              
              let html = '<div class="text-left">';
              
              // Handle the new response structure
              let trackData = null;
              
              if (Array.isArray(trackingData)) {
                  // New structure: [{ "939464699": { "tracking_data": {...} } }]
                  if (trackingData.length > 0) {
                      const firstItem = trackingData[0];
                      const orderId = Object.keys(firstItem)[0];
                      trackData = firstItem[orderId].tracking_data;
                  }
              } else if (trackingData.tracking_data) {
                  // Old structure: { tracking_data: {...} }
                  trackData = trackingData.tracking_data;
              }
              
              if (!trackData) {
                  this.showError('Invalid tracking data format');
                  return;
              }
              
              // Check for error message
              if (trackData.error) {
                  html += `
                      <div class="alert alert-warning">
                          <i class="fa fa-exclamation-triangle"></i>
                          <strong>Note:</strong> ${trackData.error}
                      </div>
                  `;
              }
                  
              // Shipment Track Information
              if (trackData.shipment_track && trackData.shipment_track.length > 0) {
                  const track = trackData.shipment_track[0];
                  
                  // Only show if we have meaningful data
                  if (track.awb_code || track.current_status || track.courier_name) {
                      html += `
                          <div class="mb-4 p-3 bg-light rounded">
                              <h6 class="mb-3"><i class="fa fa-info-circle"></i> Shipment Information</h6>
                              <div class="row">
                                  <div class="col-md-6">
                                      <strong>AWB Code:</strong> ${track.awb_code || 'Not assigned yet'}<br>
                                      <strong>Current Status:</strong> <span class="badge bg-primary">${track.current_status || 'Pending'}</span><br>
                                      <strong>Courier:</strong> ${track.courier_name || 'Not assigned yet'}<br>
                                      <strong>Weight:</strong> ${track.weight || 'N/A'} kg
                                  </div>
                                  <div class="col-md-6">
                                      <strong>Origin:</strong> ${track.origin || 'N/A'}<br>
                                      <strong>Destination:</strong> ${track.destination || 'N/A'}<br>
                                      <strong>Consignee:</strong> ${track.consignee_name || 'N/A'}<br>
                                      <strong>Expected Delivery:</strong> ${track.edd ? new Date(track.edd).toLocaleDateString() : 'Not available'}
                                  </div>
                              </div>
                          </div>
                      `;
                  }
              }
                  
              // Tracking Activities
              if (trackData.shipment_track_activities && trackData.shipment_track_activities.length > 0) {
                  html += `
                      <div class="mb-3">
                          <h6 class="mb-3"><i class="fa fa-history"></i> Tracking Activities</h6>
                          <div class="timeline">
                  `;
                  
                  trackData.shipment_track_activities.forEach((activity, index) => {
                      const isLatest = index === 0;
                      html += `
                          <div class="timeline-item ${isLatest ? 'latest' : ''} mb-3 p-3 ${isLatest ? 'bg-primary text-white' : 'bg-light'} rounded">
                              <div class="d-flex justify-content-between align-items-start">
                                  <div>
                                      <strong>${activity.activity || 'N/A'}</strong>
                                      <br><small>${activity.location || 'N/A'}</small>
                                  </div>
                                  <small>${activity.date ? new Date(activity.date).toLocaleString() : 'N/A'}</small>
                              </div>
                          </div>
                      `;
                  });
                  
                  html += '</div></div>';
              } else {
                  // No activities available
                  html += `
                      <div class="alert alert-info">
                          <i class="fa fa-info-circle"></i>
                          <strong>No tracking activities available yet.</strong><br>
                          Tracking information will be updated once the shipment is picked up by the courier.
                      </div>
                  `;
              }
                  
              // Track URL
              if (trackData.track_url) {
                  html += `
                      <div class="mt-3">
                          <a href="${trackData.track_url}" target="_blank" class="btn btn-info btn-sm">
                              <i class="fa fa-external-link"></i> View on Shiprocket
                          </a>
                      </div>
                  `;
              }
              
              html += '</div>';
              
              this.$swal.fire({
                  title: 'Tracking Details',
                  html: html,
                  width: '800px',
                  icon: 'info',
                  confirmButtonText: 'Close',
                  customClass: {
                      container: 'tracking-modal'
                  }
              });
          },
          
          showOrderDetails(orderData) {
              if (!orderData) {
                  this.showError('No order data available');
                  return;
              }
              
              // Extract the actual order data from the nested structure
              const actualOrderData = orderData.data || orderData;
              
              // Debug log to see the structure
              
              let html = '<div class="text-left">';
              
              // Order Basic Information
              html += `
                  <div class="mb-4 p-3 bg-light rounded">
                      <h6 class="mb-3"><i class="fa fa-info-circle"></i> Order Information</h6>
                      <div class="row">
                          <div class="col-md-6">
                              <strong>Order ID:</strong> ${actualOrderData.id || 'N/A'}<br>
                              <strong>Channel Order ID:</strong> ${actualOrderData.channel_order_id || 'N/A'}<br>
                              <strong>Status:</strong> <span class="badge bg-primary">${actualOrderData.status || 'N/A'}</span><br>
                              <strong>Status Code:</strong> ${actualOrderData.status_code || 'N/A'}<br>
                              <strong>Payment Method:</strong> ${actualOrderData.payment_method || 'N/A'}
                          </div>
                          <div class="col-md-6">
                              <strong>Order Date:</strong> ${actualOrderData.order_date || 'N/A'}<br>
                              <strong>Created At:</strong> ${actualOrderData.created_at || 'N/A'}<br>
                              <strong>Updated At:</strong> ${actualOrderData.updated_at || 'N/A'}<br>
                              <strong>Currency:</strong> ${actualOrderData.currency || 'N/A'}<br>
                              <strong>Total Amount:</strong> ₹${actualOrderData.total || '0'}
                          </div>
                      </div>
                  </div>
              `;
              
              // Customer Information
              html += `
                  <div class="mb-4 p-3 bg-light rounded">
                      <h6 class="mb-3"><i class="fa fa-user"></i> Customer Information</h6>
                      <div class="row">
                          <div class="col-md-6">
                              <strong>Name:</strong> ${actualOrderData.customer_name || 'N/A'}<br>
                              <strong>Email:</strong> ${actualOrderData.customer_email || 'N/A'}<br>
                              <strong>Phone:</strong> ${actualOrderData.customer_phone || 'N/A'}
                          </div>
                          <div class="col-md-6">
                              <strong>Address:</strong> ${actualOrderData.customer_address || 'N/A'}<br>
                              <strong>City:</strong> ${actualOrderData.customer_city || 'N/A'}<br>
                              <strong>State:</strong> ${actualOrderData.customer_state || 'N/A'}<br>
                              <strong>Pincode:</strong> ${actualOrderData.customer_pincode || 'N/A'}<br>
                              <strong>Country:</strong> ${actualOrderData.customer_country || 'N/A'}
                          </div>
                      </div>
                  </div>
              `;
              
              // Products Information
              if (actualOrderData.products && Array.isArray(actualOrderData.products) && actualOrderData.products.length > 0) {
                  html += `
                      <div class="mb-4 p-3 bg-light rounded">
                          <h6 class="mb-3"><i class="fa fa-box"></i> Products</h6>
                          <div class="table-responsive">
                              <table class="table table-sm table-bordered">
                                  <thead>
                                      <tr>
                                          <th>Name</th>
                                          <th>SKU</th>
                                          <th>Quantity</th>
                                          <th>Price</th>
                                          <th>Total</th>
                                      </tr>
                                  </thead>
                                  <tbody>
                  `;
                  
                  actualOrderData.products.forEach(product => {
                      html += `
                          <tr>
                              <td>${product.name || 'N/A'}</td>
                              <td>${product.sku || 'N/A'}</td>
                              <td>${product.quantity || '0'}</td>
                              <td>₹${product.price || '0'}</td>
                              <td>₹${product.net_total || '0'}</td>
                          </tr>
                      `;
                  });
                  
                  html += `
                                  </tbody>
                              </table>
                          </div>
                      </div>
                  `;
              } else {
                  html += `
                      <div class="mb-4 p-3 bg-light rounded">
                          <h6 class="mb-3"><i class="fa fa-box"></i> Products</h6>
                          <div class="alert alert-info">
                              <i class="fa fa-info-circle"></i>
                              <strong>No products information available.</strong>
                          </div>
                      </div>
                  `;
              }
              
              // Shipment Information
              if (actualOrderData.shipments) {
                  const shipment = actualOrderData.shipments;
                  html += `
                      <div class="mb-4 p-3 bg-light rounded">
                          <h6 class="mb-3"><i class="fa fa-truck"></i> Shipment Information</h6>
                          <div class="row">
                              <div class="col-md-6">
                                  <strong>Shipment ID:</strong> ${shipment.id || 'N/A'}<br>
                                  <strong>Status:</strong> <span class="badge bg-info">${shipment.status || 'N/A'}</span><br>
                                  <strong>Courier:</strong> ${shipment.courier || 'Not assigned'}<br>
                                  <strong>AWB:</strong> ${shipment.awb || 'Not assigned'}<br>
                                  <strong>Weight:</strong> ${shipment.weight || '0'} kg
                              </div>
                              <div class="col-md-6">
                                  <strong>Dimensions:</strong> ${shipment.dimensions || 'N/A'}<br>
                                  <strong>Quantity:</strong> ${shipment.quantity || '0'}<br>
                                  <strong>Created:</strong> ${shipment.created_at || 'N/A'}<br>
                                  <strong>Updated:</strong> ${shipment.updated_at || 'N/A'}<br>
                                  <strong>ETD:</strong> ${shipment.etd || 'Not available'}
                              </div>
                          </div>
                      </div>
                  `;
              }
              
              // Additional Information
              html += `
                  <div class="mb-4 p-3 bg-light rounded">
                      <h6 class="mb-3"><i class="fa fa-cog"></i> Additional Information</h6>
                      <div class="row">
                          <div class="col-md-6">
                              <strong>Channel:</strong> ${actualOrderData.channel_name || 'N/A'}<br>
                              <strong>Pickup Location:</strong> ${actualOrderData.pickup_location || 'Not assigned'}<br>
                              <strong>SLA:</strong> ${actualOrderData.sla || 'N/A'}<br>
                              <strong>COD:</strong> ${actualOrderData.cod ? 'Yes' : 'No'}
                          </div>
                          <div class="col-md-6">
                              <strong>Company:</strong> ${actualOrderData.company_name || 'N/A'}<br>
                              <strong>Shipping Method:</strong> ${actualOrderData.shipping_method || 'N/A'}<br>
                              <strong>Allow Return:</strong> ${actualOrderData.allow_return ? 'Yes' : 'No'}<br>
                              <strong>Is Return:</strong> ${actualOrderData.is_return ? 'Yes' : 'No'}
                          </div>
                      </div>
                  </div>
              `;
              
              // Direct link to Shiprocket
              html += `
                  <div class="mt-3">
                      <a href="https://app.shiprocket.in/orders/${actualOrderData.id}" target="_blank" class="btn btn-info btn-sm">
                          <i class="fa fa-external-link"></i> View on Shiprocket Dashboard
                      </a>
                  </div>
              `;
              
              html += '</div>';
              
              this.$swal.fire({
                  title: 'Shiprocket Order Details',
                  html: html,
                  width: '900px',
                  icon: 'info',
                  confirmButtonText: 'Close',
                  customClass: {
                      container: 'order-details-modal'
                  }
              });
          }
     }
};
</script>
<style scoped>
    .th-width {
        width: auto;
        background: #f7f7f7;
    }
    .video-container {
        background: #000;
        min-height: 200px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .video-container video {
        max-height: 400px;
        width: 100%;
    }
    .modal-dialog {
        border-radius: 20px;
    }
    
    .badge {
        font-size: 0.75em;
        padding: 0.375em 0.75em;
    }
    
    .btn-sm {
        margin-bottom: 0.25rem;
    }
    
    @media (max-width: 768px) {
        .btn-sm {
            display: block;
            width: 100%;
            margin-bottom: 0.5rem;
        }
    }
</style>
