<template>
    <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" scrollable no-close-on-backdrop no-fade static>
        <div slot="modal-footer">
            <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading">{{ __('save') }}
                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
            </b-button>
            <b-button variant="secondary" @click="hideModal">{{ __('cancel') }}</b-button>
        </div>
        <form ref="my-form" @submit.prevent="saveRecord">
            <div class="row g-3">
                <div class="form-group col-12">
                    <label class="form-label">{{ __("parent_category") }}</label>
                    <select v-model.number="parent_id" class="form-control form-select">
                        <option :value="null">Main Category (No Parent)</option>
                        <optgroup label="Main Categories" v-if="mainCategories.length > 0">
                            <option v-for="cat in mainCategories" :key="cat.id" :value="cat.id" v-if="!id || cat.id != id">
                                {{ cat.name }}
                            </option>
                        </optgroup>
                        <optgroup label="All Categories" v-if="allCategories.length > 0">
                            <option v-for="cat in allCategories" :key="cat.id" :value="cat.id" v-if="(!id || cat.id != id) && (!mainCategories.find(mc => mc.id === cat.id))">
                                {{ cat.name }}
                            </option>
                        </optgroup>
                    </select>
                    <span class="text-danger small" v-if="id">{{ __('parent_category_note') }}</span>      
                </div>
                <div class="form-group col-12">
                    <label class="form-label">{{ __('category_name') }} <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" required v-model="name" :placeholder="__('enter_category_name')">
                </div>
                <div class="form-group col-12 col-md-6">
                    <label class="form-label">{{ __('icon') }} (Font Awesome class)</label>
                    <input type="text" class="form-control" v-model="icon" :placeholder="__('e.g., fa fa-headset')">
                    <small class="text-muted">Enter Font Awesome icon class (e.g., fa fa-headset, fa fa-question-circle)</small>
                </div>
                <div class="form-group col-12 col-md-6">
                    <label class="form-label">{{ __('order') }}</label>
                    <input type="number" class="form-control" v-model.number="order" min="0" :placeholder="__('order')">
                    <small class="text-muted">Lower numbers appear first</small>
                </div>
                <div class="form-group col-12 col-md-6">
                    <label class="form-label">{{ __('applicable_to') }} <span class="text-danger">*</span></label>
                    <select v-model="applicable_to" class="form-control form-select" required>
                        <option value="both">{{ __('both_seller_and_delivery_boy') }}</option>
                        <option value="seller">{{ __('seller_only') }}</option>
                        <option value="delivery_boy">{{ __('delivery_boy_only') }}</option>
                    </select>
                    <small class="text-muted">Select who can use this category</small>
                </div>
                <div class="form-group col-12" v-if="id">
                    <label class="form-label">Status</label>
                    <div class="mt-2">
                        <b-form-radio-group
                            v-model="status"
                            :options="[
                                    { text: ' Deactivated', 'value': 0 },
                                    { text: ' Activated', 'value': 1 },
                                ]"
                            buttons
                            button-variant="outline-primary"
                            class="w-100"
                            required
                        ></b-form-radio-group>
                    </div>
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
            name: this.record ? this.record.name : null,
            icon: this.record ? this.record.icon : null,
            parent_id: this.record ? (this.record.parent_id ? this.record.parent_id : null) : null,
            order: this.record ? this.record.order : 0,
            status: this.record ? (this.record.status ? 1 : 0) : 1,
            applicable_to: this.record ? (this.record.applicable_to || 'both') : 'both',
            mainCategories: [],
            allCategories: []
        };
    },
    computed: {
        modal_title: function () {
            let title = this.id ? __('edit_category') : __('add_category');
            return title;
        }
    },
    created: function() {
        this.getMainCategories();
        this.getAllCategories();
    },
    methods: {
        getMainCategories() {
            axios.get(this.$apiUrl + '/support-tickets/categories/main')
                .then((response) => {
                    if (response.data.status === 1) {
                        this.mainCategories = response.data.data || [];
                    }
                })
                .catch((error) => {
                    console.error('Error loading main categories:', error);
                });
        },
        getAllCategories() {
            axios.get(this.$apiUrl + '/support-tickets/categories/all', { params: { limit: 1000 } })
                .then((response) => {
                    if (response.data.status === 1) {
                        this.allCategories = response.data.data || [];
                    } else {
                        this.allCategories = response.data.data || [];
                    }
                })
                .catch((error) => {
                    console.error('Error loading all categories:', error);
                    this.allCategories = [];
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
                name: this.name,
                icon: this.icon || null,
                parent_id: this.parent_id || null,
                order: this.order || 0,
                status: this.status,
                applicable_to: this.applicable_to || 'both'
            };

            let url = this.$apiUrl + '/support-tickets/categories/save';

            if (this.id) {
                postData.id = this.id;
                url = this.$apiUrl + '/support-tickets/categories/' + this.id + '/update';
            }

            axios.post(url, postData)
                .then(res => {
                    let data = res.data;
                    if (data.status === 1) {
                        vm.$eventBus.$emit('supportCategorySaved', data.message);
                        vm.hideModal();
                        vm.$router.push({path: '/manage_support_categories'});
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


