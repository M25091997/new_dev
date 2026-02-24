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
                <div class="form-group">
                    <label>{{ __('name') }}</label>
                    <input type="text" class="form-control" required v-model="name" :placeholder="__('enter_name')">
                </div>

                <div class="form-group mt-3">
                    <label>{{ __('color_code') }}</label>
                    <div class="input-group">
                        <input type="color" class="form-control form-control-color" v-model="color_code" required>
                        <input type="text" class="form-control" v-model="color_code" :placeholder="__('enter_color_code')" required>
                    </div>
                </div>

                <div class="form-group mt-3" v-if="id">
                    <label>{{ __('status') }}</label>
                    <div class="col-md-9 text-left mt-1">
                        <b-form-radio-group
                            v-model="status"
                            :options="[
                                { text: ' Deactivated', 'value': 0 },
                                { text: ' Activated', 'value': 1 },
                            ]"
                            buttons
                            button-variant="outline-primary"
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
            color_code: this.record ? this.record.color_code : '#000000',
            status: this.record ? this.record.status : 1,
            error: null,
        };
    },
    computed: {
        modal_title: function () {
            let title = this.id ? __('edit_color') : __('add_color');
            return title;
        },
    },
    methods: {
        showModal() {
            this.$refs['my-modal'].show()
        },
        hideModal() {
            this.$refs['my-modal'].hide()
        },
        saveRecord: function () {
            let vm = this;
            this.isLoading = true;

            let formData = new FormData();
            if (this.id) {
                formData.append('id', this.id);
            }
            formData.append('name', this.name);
            formData.append('color_code', this.color_code);
            formData.append('status', this.status);

            let url = this.$apiUrl + '/products/colors/save';
            if (this.id) {
                url = this.$apiUrl + '/products/colors/update';
            }

            axios.post(url, formData).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.$eventBus.$emit('recordSaved', data.message);
                    this.hideModal();
                } else {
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
    },
    mounted() {
        this.showModal();
    }
}
</script>

<style scoped>
.form-control-color {
    width: 100px;
    height: 38px;
    padding: 0.375rem;
}
</style> 