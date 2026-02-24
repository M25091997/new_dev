<template>
    <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" scrollable no-close-on-backdrop no-fade static size="lg">
        <div slot="modal-footer">
            <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading">{{ __('save') }}
                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
            </b-button>
            <b-button variant="secondary" @click="hideModal">{{ __('cancel') }}</b-button>
        </div>
        <form ref="my-form" @submit.prevent="saveRecord">
            <div class="row g-3">
                <div class="form-group col-12 col-md-6" v-if="!id">
                    <label class="form-label">{{ __('delivery_boy') }} <span class="text-danger">*</span></label>
                    <select v-model="delivery_boy_id" class="form-control form-select" required>
                        <option value="">{{ __('select_delivery_boy') }}</option>
                        <option v-for="db in deliveryBoys" :key="db.id" :value="db.id">
                            {{ db.name }} ({{ db.mobile }})
                        </option>
                    </select>
                </div>
                <div class="form-group col-12 col-md-6" v-else>
                    <label class="form-label">{{ __('delivery_boy') }}</label>
                    <input type="text" class="form-control" :value="delivery_boy_name" disabled>
                </div>

                <div class="form-group col-12 col-md-6">
                    <label class="form-label">{{ __('category') }} <span class="text-danger">*</span></label>
                    <select v-model="category_id" class="form-control form-select" required>
                        <option value="">{{ __('select_category') }}</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.name }}
                        </option>
                    </select>
                </div>

                <div class="form-group col-12">
                    <label class="form-label">{{ __('subject') }} <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" required v-model="subject" :placeholder="__('enter_subject')">
                </div>

                <div class="form-group col-12">
                    <label class="form-label">{{ __('description') }} <span class="text-danger">*</span></label>
                    <textarea class="form-control" required v-model="description" rows="5" :placeholder="__('enter_description')"></textarea>
                </div>

                <div class="form-group col-12 col-md-6">
                    <label class="form-label">{{ __('phone_number') }}</label>
                    <input type="text" class="form-control" v-model="phone_number" :placeholder="__('enter_phone_number')">
                </div>

                <div class="form-group col-12 col-md-6">
                    <label class="form-label">{{ __('priority') }}</label>
                    <select v-model="priority" class="form-control form-select">
                        <option value="low">{{ __('low') }}</option>
                        <option value="medium">{{ __('medium') }}</option>
                        <option value="high">{{ __('high') }}</option>
                    </select>
                </div>

                <div class="form-group col-12 col-md-6" v-if="id">
                    <label class="form-label">{{ __('status') }}</label>
                    <select v-model="status" class="form-control form-select">
                        <option value="open">{{ __('open') }}</option>
                        <option value="in_progress">{{ __('in_progress') }}</option>
                        <option value="resolved">{{ __('resolved') }}</option>
                        <option value="closed">{{ __('closed') }}</option>
                    </select>
                </div>

                <div class="form-group col-12" v-if="id">
                    <label class="form-label">{{ __('admin_response') }}</label>
                    <textarea class="form-control" v-model="admin_response" rows="4" :placeholder="__('enter_admin_response')"></textarea>
                </div>
            </div>
            <button ref="dummy_submit" style="display:none;"></button>
        </form>
    </b-modal>
</template>

<script>
import axios from 'axios';

export default {
    props: ['record'],
    data: function () {
        return {
            isLoading: false,
            id: this.record ? this.record.id : null,
            delivery_boy_id: this.record ? (this.record.delivery_boy_id || null) : null,
            delivery_boy_name: this.record && this.record.delivery_boy ? this.record.delivery_boy.name : '',
            category_id: this.record ? (this.record.category_id || null) : null,
            subject: this.record ? this.record.subject : null,
            description: this.record ? this.record.description : null,
            phone_number: this.record ? this.record.phone_number : null,
            status: this.record ? this.record.status : 'open',
            priority: this.record ? this.record.priority : 'medium',
            admin_response: this.record ? (this.record.admin_response || null) : null,
            deliveryBoys: [],
            categories: []
        };
    },
    computed: {
        modal_title: function () {
            let title = this.id ? __('edit_ticket') : __('add_ticket');
            return title;
        }
    },
    created: function() {
        this.getDeliveryBoys();
        this.getCategories();
    },
    methods: {
        getDeliveryBoys() {
            axios.get(this.$apiUrl + '/delivery_boys', { params: { limit: 1000 } })
                .then((response) => {
                    if (response.data.status === 1) {
                        this.deliveryBoys = response.data.data || [];
                    } else {
                        this.deliveryBoys = response.data.data || [];
                    }
                })
                .catch((error) => {
                    console.error('Error loading delivery boys:', error);
                    this.deliveryBoys = [];
                });
        },
        getCategories() {
            axios.get(this.$apiUrl + '/support-tickets/categories/all')
                .then((response) => {
                    if (response.data.status === 1) {
                        this.categories = response.data.data || [];
                    }
                })
                .catch((error) => {
                    console.error('Error loading categories:', error);
                });
        },
        showModal() {
            this.$refs['my-modal'].show()
        },
        hideModal() {
            this.$refs['my-modal'].hide()
        },
        saveRecord: function () {
            let vm = this;
            this.isLoading = true;

            let postData = {
                delivery_boy_id: this.delivery_boy_id,
                category_id: this.category_id,
                subject: this.subject,
                description: this.description,
                phone_number: this.phone_number || null,
                priority: this.priority,
                status: this.status,
                admin_response: this.admin_response || null
            };

            let url = this.$apiUrl + '/delivery-boy-support-tickets/create';

            if (this.id) {
                url = this.$apiUrl + '/delivery-boy-support-tickets/' + this.id + '/update';
            }

            axios.post(url, postData)
                .then(res => {
                    let data = res.data;
                    if (data.status === 1) {
                        vm.$eventBus.$emit('deliveryBoySupportTicketSaved', data.message);
                        vm.hideModal();
                    } else {
                        vm.showMessage('error', data.message);
                        vm.isLoading = false;
                    }
                })
                .catch(error => {
                    vm.isLoading = false;
                    if (error.response && error.response.data && error.response.data.message) {
                        vm.showMessage('error', error.response.data.message);
                    } else if (error.message) {
                        vm.showMessage('error', error.message);
                    } else {
                        vm.showMessage('error', __('something_went_wrong'));
                    }
                });
        }
    },
    mounted() {
        this.showModal();
    }
}
</script>

<style scoped>
.form-group {
    margin-bottom: 1rem;
}
</style>

