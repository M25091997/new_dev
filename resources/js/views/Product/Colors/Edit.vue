<template>
    <b-modal ref="my-modal" :title="modal_title" @hidden="$emit('modalClose')" scrollable no-close-on-backdrop no-fade static size="lg">
        <div slot="modal-footer">
            <b-button variant="primary" @click="$refs['dummy_submit'].click()" :disabled="isLoading">{{ __('save') }}
                <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
            </b-button>
            <b-button variant="secondary" @click="hideModal">{{ __('cancel') }}</b-button>
        </div>
        <form ref="my-form" @submit.prevent="saveRecord">
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label>{{ __('name') }}</label>
                        <input type="text" class="form-control" required v-model="name" :placeholder="__('enter_name')">
                    </div>

                    <div class="form-group mt-3">
                        <label>{{ __('color_codes') }}</label>
                        <div class="alert alert-info" v-if="!id">
                            <i class="fa fa-info-circle"></i> {{ __('multiple_color_codes_info') }}
                        </div>
                    </div>

                    <div class="colors-container">
                        <div v-for="(colorCode, index) in colorCodes" :key="index" class="color-item mb-3 p-3 border rounded">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <label>{{ __('color_code') }} {{ index + 1 }}</label>
                                    <div class="input-group">
                                        <input 
                                            type="color" 
                                            class="form-control form-control-color" 
                                            v-model="colorCodes[index]" 
                                            required
                                        >
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            v-model="colorCodes[index]" 
                                            :placeholder="__('enter_color_code')" 
                                            required
                                        >
                                    </div>
                                </div>
                                <div class="col-md-4 text-center">
                                    <button 
                                        type="button" 
                                        class="btn btn-danger btn-sm mt-4" 
                                        @click="removeColorCode(index)"
                                        :disabled="colorCodes.length === 1"
                                        v-b-tooltip.hover 
                                        :title="__('remove_color_code')"
                                    >
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <button type="button" class="btn btn-success" @click="addColorCode">
                            <i class="fa fa-plus"></i> {{ __('add_another_color_code') }}
                        </button>
                    </div>

                    <!-- Status field (only for editing) -->
                    <div v-if="id" class="form-group mt-3">
                        <label>{{ __('status') }}</label>
                        <div class="text-left mt-1">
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
            status: this.record ? this.record.status : 1,
            error: null,
            colorCodes: this.record ? this.parseColorCodes(this.record.color_code) : ['#000000'],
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
        parseColorCodes(colorCodeString) {
            try {
                // Try to parse as JSON array first
                const parsed = JSON.parse(colorCodeString);
                if (Array.isArray(parsed)) {
                    return parsed;
                }
            } catch (e) {
                // If not JSON, treat as single color code
                return [colorCodeString];
            }
            return [colorCodeString];
        },
        addColorCode() {
            this.colorCodes.push('#000000');
        },
        removeColorCode(index) {
            if (this.colorCodes.length > 1) {
                this.colorCodes.splice(index, 1);
            }
        },
        saveRecord: function () {
            let vm = this;
            this.isLoading = true;

            // Validate color name
            if (!this.name || this.name.trim() === '') {
                this.showError('Please enter color name');
                this.isLoading = false;
                return;
            }
            
            // Validate color codes
            let validColorCodes = [];
            let hasErrors = false;
            
            for (let i = 0; i < this.colorCodes.length; i++) {
                let colorCode = this.colorCodes[i];
                if (!colorCode || colorCode.trim() === '') {
                    this.showError(`Please fill color code ${i + 1}`);
                    hasErrors = true;
                    break;
                }
                validColorCodes.push(colorCode.trim());
            }
            
            if (hasErrors) {
                this.isLoading = false;
                return;
            }

            // Prepare form data
            let formData = new FormData();
            formData.append('name', this.name.trim());
            
            // Handle multiple color codes
            if (validColorCodes.length > 1) {
                formData.append('color_code', JSON.stringify(validColorCodes));
            } else {
                formData.append('color_code', validColorCodes[0]);
            }

            // Determine URL and add additional fields for update
            let url;
            if (this.id) {
                // Update existing color
                formData.append('id', this.id);
                formData.append('status', this.status);
                url = this.$apiUrl + '/products/colors/update';
            } else {
                // Create new color
                url = this.$apiUrl + '/products/colors/save';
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

.color-item {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6 !important;
    transition: all 0.3s ease;
}

.color-item:hover {
    background-color: #e9ecef;
    border-color: #adb5bd !important;
}

.colors-container {
    max-height: 400px;
    overflow-y: auto;
}

.alert-info {
    background-color: #d1ecf1;
    border-color: #bee5eb;
    color: #0c5460;
}

.btn-success {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-success:hover {
    background-color: #218838;
    border-color: #1e7e34;
}
</style> 