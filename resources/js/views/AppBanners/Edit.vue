<template>
    <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" scrollable no-close-on-backdrop no-fade static>
        <div slot="modal-footer">
            <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading">{{ __('save') }}
                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
            </b-button>
            <b-button variant="secondary" @click="hideModal">{{ __('cancel') }}</b-button>
        </div>
        <form ref="my-form" @submit.prevent="saveRecord">
            <div class="row">
                <div class="form-group col-md-12">
                    <label>{{ __('app_banner_type') }} <span class="text-danger">*</span></label>
                    <select class="form-control form-select" v-model="type" required>
                        <option value="">{{ __('select') }}</option>
                        <option value="customer">{{ __('app_for_customer') }}</option>
                        <option value="delivery_boy">{{ __('app_for_delivery_boy') }}</option>
                        <option value="seller">{{ __('app_for_seller') }}</option>
                    </select>
                    <small class="text-muted">{{ __('app_banner_type_help') }}</small>
                </div>
                <div class="form-group col-md-12">
                    <label>{{ __('slug') }} <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" v-model="slug" placeholder="e.g. home-offer" required @input="formatSlugInput" @blur="checkSlug">
                    <small v-if="slugError" class="text-danger">{{ slugError }}</small>
                    <small v-else class="text-muted">{{ __('app_banner_slug_help') }}</small>
                </div>
                <div class="form-group col-md-12">
                    <label>{{ __('title') }} ({{ __('optional') }})</label>
                    <input type="text" class="form-control" v-model="title" placeholder="Banner title">
                </div>
                <div class="form-group col-md-12">
                    <label>{{ __('link') }} ({{ __('optional') }})</label>
                    <input type="url" class="form-control" v-model="link" placeholder="https://...">
                </div>
                <div class="form-group col-md-12">
                    <label>{{ __('image') }} <span class="text-danger">*</span></label>
                    <p class="text-muted">{{ __('please_choose_square_image_of_larger_than_smaller_than') }}</p>
                    <input type="file" name="banner_image" accept="image/*" v-on:change="handleFileUpload" ref="file_image" class="file-input" :required="!id">
                    <div class="file-input-div bg-gray-100" @click="$refs.file_image.click()" @drop="dropFile" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                        <template v-if="image && image.name !== ''">
                            <label>{{ __('selected_file_name') }} {{ image.name }}</label>
                        </template>
                        <template v-else>
                            <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                            <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                        </template>
                    </div>
                    <div class="row mt-2" v-if="image_url">
                        <div class="col-md-6">
                            <img class="img-thumbnail" :src="image_url" style="max-height: 120px;" alt="Banner"/>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-12">
                    <label for="app-banner-order">{{ __('display_order') }}</label>
                    <input id="app-banner-order" type="number" class="form-control" v-model="order" min="0" placeholder="0">
                </div>
                <div class="form-group col-md-12" v-if="id">
                    <label>{{ __('status') }}</label>
                    <b-form-radio-group v-model="status"
                        :options="[
                            { text: __('deactive'), value: 0 },
                            { text: __('active'), value: 1 }
                        ]"
                        buttons button-variant="outline-primary" required></b-form-radio-group>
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
    data() {
        return {
            isLoading: false,
            image: null,
            id: this.record ? this.record.id : null,
            slug: this.record ? this.record.slug : '',
            type: this.record ? this.record.type : 'customer',
            title: this.record ? (this.record.title || '') : '',
            link: this.record ? (this.record.link || '') : '',
            order: this.record ? (this.record.order || 0) : 0,
            status: this.record ? (this.record.status ?? 1) : 1,
            image_url: this.record ? this.record.image_url : null,
            slugError: '',
        };
    },
    computed: {
        modal_title() {
            return (this.id ? __('edit') : __('add')) + ' ' + __('app_banners');
        },
    },
    methods: {
        showModal() {
            this.$refs['my-modal'].show();
        },
        hideModal() {
            this.$refs['my-modal'].hide();
        },
        dropFile(event) {
            event.preventDefault();
            this.$refs.file_image.files = event.dataTransfer.files;
            this.handleFileUpload();
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        handleFileUpload() {
            const file = this.$refs.file_image.files[0];
            if (file) {
                this.image = file;
                this.image_url = URL.createObjectURL(file);
            }
        },
        formatSlugInput() {
            const raw = (this.slug || '').trim();
            this.slug = raw
                .toLowerCase()
                .replace(/\s+/g, '-')
                .replace(/[^a-z0-9-_]/g, '')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
        },
        checkSlug() {
            this.slugError = '';
            const s = (this.slug || '').trim();
            if (!s || !this.type) return;
            const url = this.$apiUrl + '/app_banners/check-slug?slug=' + encodeURIComponent(s) + '&type=' + encodeURIComponent(this.type);
            if (this.id) {
                axios.get(url + '&id=' + this.id).then(res => {
                    if (res.data.available === false) this.slugError = res.data.message || __('slug_already_used_for_this_type');
                }).catch(() => {});
            } else {
                axios.get(url).then(res => {
                    if (res.data.available === false) this.slugError = res.data.message || __('slug_already_used_for_this_type');
                }).catch(() => {});
            }
        },
        saveRecord() {
            if (this.slugError) {
                this.showError(this.slugError);
                return;
            }
            const slugClean = (this.slug || '').trim().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-_]/g, '');
            if (!slugClean) {
                this.showError(__('slug') + ' ' + __('is_required'));
                return;
            }
            if (!this.type) {
                this.showError(__('app_banner_type') + ' ' + __('is_required'));
                return;
            }
            if (!this.id && !this.image) {
                this.showError(__('image') + ' ' + __('is_required'));
                return;
            }
            const vm = this;
            this.isLoading = true;
            const formData = new FormData();
            if (this.id) formData.append('id', this.id);
            formData.append('slug', slugClean);
            formData.append('type', this.type);
            formData.append('title', this.title);
            formData.append('link', this.link);
            formData.append('order', this.order);
            formData.append('status', this.status);
            if (this.image) formData.append('image', this.image);
            const url = this.id ? this.$apiUrl + '/app_banners/update' : this.$apiUrl + '/app_banners/save';
            axios.post(url, formData, { headers: { 'Content-Type': 'multipart/form-data' } })
                .then(res => {
                    const data = res.data;
                    if (data.status === 1) {
                        this.$eventBus.$emit('AppBannerSaved', data.message);
                        this.$router.push({ path: '/app_banners' });
                        this.hideModal();
                    } else {
                        vm.showError(data.message || __('something_went_wrong'));
                    }
                    vm.isLoading = false;
                })
                .catch(error => {
                    vm.isLoading = false;
                    const msg = (error.response && error.response.data && error.response.data.message) ? error.response.data.message : (error.request && error.request.statusText) ? error.request.statusText : error.message || __('something_went_wrong');
                    vm.showError(msg);
                });
        },
    },
    mounted() {
        this.showModal();
    },
};
</script>
