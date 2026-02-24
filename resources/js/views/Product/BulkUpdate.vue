<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('bulk_update') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                           <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">
                                {{ __('bulk_update') }}
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ __('product_bulk_update_form') }}</h4>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <p v-if="isSellerRoute" class="mb-1"><strong>{{ __('seller_bulk_update_note') || 'Seller: Download gives only your products. Edit name, price, stock, variants and upload to update.' }}</strong></p>
                                <p>{{ __('always_download_and_use_new_sample_file_if_you_did_updated_admin_panel_version') }}</p>
                                <p>{{ __('read_and_follow_instructions_carefully_before_proceed') }}</p>
                                <p><b>{{ __('instruction') }}:</b></p>
                                -- {{ __('download_product_data_file_as_csv') }} <br/>
                                -- {{ __('change_product_name_price_stock_and_update') }}
                            </div>
                            <!-- Admin: select seller for download / bulk update -->
                            <div class="row mb-3" v-if="!isSellerRoute && sellers.length">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('seller') }}</label>
                                    <select class="form-control" v-model="selectedSellerId">
                                        <option value="">{{ __('all_sellers') || 'All Sellers' }}</option>
                                        <option v-for="seller in sellers" :key="seller.id" :value="seller.id">
                                            {{ seller.store_name || seller.name }} ({{ seller.name }})
                                        </option>
                                    </select>
                                    <small class="text-muted">{{ __('select_seller_to_download_their_products_csv') || 'Select a seller to download their products CSV or to restrict bulk update to their products.' }}</small>
                                </div>
                            </div>
                            <div class="row">
                                <!-- form start -->
                                <form method="post" ref="my-form" @submit.prevent="saveRecord" enctype="multipart/form-data">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="upload_file">{{ __('csv_file') }}</label>
                                            <input type="file" name="upload_file" id="upload_file" v-on:change="handleFileUpload" ref="file_csv" class="form-control" required accept=".csv"/>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <button type="submit" class="btn btn-primary" id="submit_btn" name="btnAdd" :disabled="isLoading">
                                            <i class="fa fa-upload" v-if="!isLoading"></i> {{ __('update') }}
                                            <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                                        </button>
                                        <button type="reset" class="btn btn btn-secondary">
                                            <i class="fa fa-undo" aria-hidden="true"></i> {{ __('clear') }}
                                        </button>
                                        <a @click="downloadProductDataExcel" v-b-tooltip.hover title="Download Excel" class="btn btn-info" :disabled="isLoadingDownload" >
                                            <template v-if="isLoadingDownload" >
                                                <b-spinner small label="Spinning"></b-spinner> Downloading...
                                            </template>
                                            <template v-else>
                                                <i class="fa fa-download"></i> {{ __('download_product_data_file') }}
                                            </template>
                                        </a>
                                    </div>
                                </form>
                                <!-- form end -->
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
import Auth from "../../Auth.js";

export default {
    data: function () {
        return {
            isLoading: false,
            isLoadingDownload: false,
            sampleFileurl : this.$baseUrl + '/sample-file/products.csv',
            instructionsFileurl : this.$baseUrl + '/sample-file/products.txt',
            file: null,
            sellers: [],
            selectedSellerId: '',
        }
    },
    computed: {
        isSellerRoute() {
            return this.$route.path.startsWith('/seller/');
        },
        /** Seller ID to send with API: from logged-in seller or admin's selected seller. */
        sellerIdForApi() {
            if (this.isSellerRoute && Auth.user && Auth.user.seller) {
                return Auth.user.seller.id || null;
            }
            if (!this.isSellerRoute && this.selectedSellerId !== '' && this.selectedSellerId != null) {
                return this.selectedSellerId;
            }
            return null;
        },
    },
    created: function () {},
    mounted() {
        if (!this.isSellerRoute) {
            this.getSellers();
        }
    },
    methods: {
        handleFileUpload() {
            this.file = this.$refs.file_csv.files[0];
        },
        getSellers() {
            axios.get(this.$apiUrl + '/sellers', { params: { filterStatus: 1, perPage: 1000, page: 1 } })
                .then((response) => {
                    const data = response.data;
                    if (data.status === 1 && data.data) {
                        this.sellers = Array.isArray(data.data) ? data.data : [];
                    }
                })
                .catch(() => {
                    this.sellers = [];
                });
        },
        downloadProductDataExcel(){
            this.isLoadingDownload = true;
            const base = this.isSellerRoute ? this.$sellerApiUrl : this.$apiUrl;
            let url = base + '/products/download_product_data_excel';
            if (this.sellerIdForApi != null) {
                url += (url.indexOf('?') >= 0 ? '&' : '?') + 'seller_id=' + encodeURIComponent(this.sellerIdForApi);
            }
            axios({
                url,
                method: 'get',
                responseType: 'blob',
            }).then((response) => {
                this.isLoadingDownload = false;
                const url = window.URL.createObjectURL(new Blob([response.data]));
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', 'products_data.csv'); // Set the download file name
                document.body.appendChild(link);
                link.click();
                link.parentNode.removeChild(link);
            }).catch(error => {
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                }else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
                this.isLoadingDownload = false;
            });
        },
        saveRecord: function(){
            let vm = this;
            this.isLoading = true;
            let formData = new FormData();
            formData.append('file', this.file);
            if (this.sellerIdForApi != null) {
                formData.append('seller_id', this.sellerIdForApi);
            }
            const base = this.isSellerRoute ? this.$sellerApiUrl : this.$apiUrl;
            let url = base + '/products/bulk_update';
            axios.post(url, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    //this.showSuccess(data.message);
                    this.showMessage("success", data.message);
                    this.$refs.file_csv.value=null;
                    this.file = null;
                    vm.isLoading = false;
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
    }
};
</script>

