<template>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-md-6">
                                <h4 class="card-title">{{ __('delivery_charge_management') }}</h4>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" @click="addNewConfig">
                                    <i class="fas fa-plus"></i> {{ __('add_new_configuration') }}
                                </button>
                                <button class="btn btn-info ms-2" @click="showZonesModal">
                                    <i class="fas fa-map-marker-alt"></i> {{ __('manage_zones') }}
                                </button>
                                <button class="btn btn-success ms-2" @click="openTestCalculator">
                                    <i class="fas fa-calculator"></i> {{ __('test_calculator') }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Active Configuration -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary">{{ __('active_configuration') }}</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>{{ __('name') }}</th>
                                                <th>{{ __('calculation_method') }}</th>
                                                <th>{{ __('base_charge') }}</th>
                                                <th>{{ __('min_order_for_free') }}</th>
                                                <th>{{ __('express_charge') }}</th>
                                                <th>{{ __('actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-if="activeConfig">
                                                <td>{{ activeConfig.name }}</td>
                                                <td>
                                                    <span class="badge bg-info">{{ getMethodLabel(activeConfig.calculation_method) }}</span>
                                                </td>
                                                <td>₹{{ activeConfig.base_charge }}</td>
                                                <td>₹{{ activeConfig.min_order_for_free_delivery }}</td>
                                                <td>₹{{ activeConfig.express_delivery_charge }}</td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" @click="editConfig(activeConfig)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-info" @click="viewDetails(activeConfig)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr v-else>
                                                <td colspan="6" class="text-center text-muted">
                                                    {{ __('no_active_configuration') }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- All Configurations -->
                        <div class="row">
                            <div class="col-12">
                                <h5 class="text-secondary">{{ __('all_configurations') }}</h5>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>{{ __('name') }}</th>
                                                <th>{{ __('description') }}</th>
                                                <th>{{ __('calculation_method') }}</th>
                                                <th>{{ __('base_charge') }}</th>
                                                <th>{{ __('min_order_for_free') }}</th>
                                                <th>{{ __('status') }}</th>
                                                <th>{{ __('actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="config in configurations" :key="config.id">
                                                <td>{{ config.name }}</td>
                                                <td>{{ config.description || '-' }}</td>
                                                <td>
                                                    <span class="badge bg-info">{{ getMethodLabel(config.calculation_method) }}</span>
                                                </td>
                                                <td>₹{{ config.base_charge }}</td>
                                                <td>₹{{ config.min_order_for_free_delivery }}</td>
                                                <td>
                                                    <span v-if="config.is_active" class="badge bg-success">{{ __('active') }}</span>
                                                    <span v-else class="badge bg-secondary">{{ __('inactive') }}</span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" @click="editConfig(config)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-info" @click="viewDetails(config)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button 
                                                        v-if="!config.is_active" 
                                                        class="btn btn-sm btn-danger" 
                                                        @click="deleteConfig(config.id)"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr v-if="configurations.length === 0">
                                                <td colspan="7" class="text-center text-muted">
                                                    {{ __('no_configurations_found') }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Configuration Modal -->
        <div class="modal fade" id="configModal" tabindex="-1" ref="configModal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ isEditing ? __('edit_configuration') : __('add_new_configuration') }}</h5>
                        <button type="button" class="btn-close" @click="closeConfigModal"></button>
                    </div>
                    <div class="modal-body">
                        <form @submit.prevent="saveConfig">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('name') }} <span class="text-danger">*</span></label>
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            v-model="form.name" 
                                            required
                                        >
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('calculation_method') }} <span class="text-danger">*</span></label>
                                        <select class="form-control" v-model="form.calculation_method" required>
                                            <option value="">{{ __('select_method') }}</option>
                                            <option value="fixed">{{ __('fixed_charge') }}</option>
                                            <option value="per_km">{{ __('per_km_charge') }}</option>
                                            <option value="range_wise">{{ __('range_wise_charge') }}</option>
                                            <option value="time_based">{{ __('time_based_charge') }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('base_charge') }} <span class="text-danger">*</span></label>
                                        <input 
                                            type="number" 
                                            class="form-control" 
                                            v-model="form.base_charge" 
                                            step="0.01" 
                                            min="0" 
                                            required
                                        >
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('per_km_charge') }}</label>
                                        <input 
                                            type="number" 
                                            class="form-control" 
                                            v-model="form.per_km_charge" 
                                            step="0.01" 
                                            min="0"
                                        >
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('min_order_for_free_delivery') }} <span class="text-danger">*</span></label>
                                        <input 
                                            type="number" 
                                            class="form-control" 
                                            v-model="form.min_order_for_free_delivery" 
                                            step="0.01" 
                                            min="0" 
                                            required
                                        >
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('express_delivery_charge') }} <span class="text-danger">*</span></label>
                                        <input 
                                            type="number" 
                                            class="form-control" 
                                            v-model="form.express_delivery_charge" 
                                            step="0.01" 
                                            min="0" 
                                            required
                                        >
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <label>{{ __('description') }}</label>
                                <textarea 
                                    class="form-control" 
                                    v-model="form.description" 
                                    rows="3"
                                ></textarea>
                            </div>

                            <!-- Range-wise Charges Configuration -->
                            <div v-if="form.calculation_method === 'range_wise'" class="mt-3">
                                <h6>{{ __('range_wise_charges') }}</h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>{{ __('from_km') }}</th>
                                                <th>{{ __('to_km') }}</th>
                                                <th>{{ __('charge') }}</th>
                                                <th>{{ __('actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(range, index) in form.range_wise_charges" :key="index">
                                                <td>
                                                    <input 
                                                        type="number" 
                                                        class="form-control" 
                                                        v-model="range.from_km" 
                                                        step="0.1" 
                                                        min="0"
                                                    >
                                                </td>
                                                <td>
                                                    <input 
                                                        type="number" 
                                                        class="form-control" 
                                                        v-model="range.to_km" 
                                                        step="0.1" 
                                                        min="0"
                                                    >
                                                </td>
                                                <td>
                                                    <input 
                                                        type="number" 
                                                        class="form-control" 
                                                        v-model="range.charge" 
                                                        step="0.01" 
                                                        min="0"
                                                    >
                                                </td>
                                                <td>
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-sm btn-danger" 
                                                        @click="removeRange(index)"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <button 
                                        type="button" 
                                        class="btn btn-sm btn-success" 
                                        @click="addRange"
                                    >
                                        <i class="fas fa-plus"></i> {{ __('add_range') }}
                                    </button>
                                </div>
                            </div>

                            <!-- Peak Hour Charges Configuration -->
                            <div class="mt-3">
                                <h6>{{ __('peak_hour_charges') }}</h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>{{ __('start_time') }}</th>
                                                <th>{{ __('end_time') }}</th>
                                                <th>{{ __('charge') }}</th>
                                                <th>{{ __('actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(peak, index) in form.peak_hour_charges" :key="index">
                                                <td>
                                                    <input 
                                                        type="time" 
                                                        class="form-control" 
                                                        v-model="peak.start_time"
                                                    >
                                                </td>
                                                <td>
                                                    <input 
                                                        type="time" 
                                                        class="form-control" 
                                                        v-model="peak.end_time"
                                                    >
                                                </td>
                                                <td>
                                                    <input 
                                                        type="number" 
                                                        class="form-control" 
                                                        v-model="peak.charge" 
                                                        step="0.01" 
                                                        min="0"
                                                    >
                                                </td>
                                                <td>
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-sm btn-danger" 
                                                        @click="removePeakHour(index)"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <button 
                                        type="button" 
                                        class="btn btn-sm btn-success" 
                                        @click="addPeakHour"
                                    >
                                        <i class="fas fa-plus"></i> {{ __('add_peak_hour') }}
                                    </button>
                                </div>
                            </div>

                            <!-- Weather Surge Charges Configuration -->
                            <div class="mt-3">
                                <h6>{{ __('weather_surge_charges') }}</h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>{{ __('condition') }}</th>
                                                <th>{{ __('charge') }}</th>
                                                <th>{{ __('actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(surge, index) in form.weather_surge_charges" :key="index">
                                                <td>
                                                    <input 
                                                        type="text" 
                                                        class="form-control" 
                                                        v-model="surge.condition"
                                                    >
                                                </td>
                                                <td>
                                                    <input 
                                                        type="number" 
                                                        class="form-control" 
                                                        v-model="surge.charge" 
                                                        step="0.01" 
                                                        min="0"
                                                    >
                                                </td>
                                                <td>
                                                    <button 
                                                        type="button" 
                                                        class="btn btn-sm btn-danger" 
                                                        @click="removeWeatherSurge(index)"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <button 
                                        type="button" 
                                        class="btn btn-sm btn-success" 
                                        @click="addWeatherSurge"
                                    >
                                        <i class="fas fa-plus"></i> {{ __('add_weather_surge') }}
                                    </button>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <div class="form-check">
                                    <input 
                                        type="checkbox" 
                                        class="form-check-input" 
                                        v-model="form.is_active" 
                                        id="isActive"
                                    >
                                    <label class="form-check-label" for="isActive">
                                        {{ __('set_as_active_configuration') }}
                                    </label>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" @click="closeConfigModal">
                            {{ __('cancel') }}
                        </button>
                        <button type="button" class="btn btn-primary" @click="saveConfig">
                            {{ isEditing ? __('update') : __('save') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Configuration Details Modal -->
        <div class="modal fade" id="detailsModal" tabindex="-1" ref="detailsModal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('configuration_details') }}</h5>
                        <button type="button" class="btn-close" @click="closeDetailsModal"></button>
                    </div>
                    <div class="modal-body" v-if="selectedConfig">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>{{ __('basic_info') }}</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>{{ __('name') }}:</strong></td>
                                        <td>{{ selectedConfig.name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('description') }}:</strong></td>
                                        <td>{{ selectedConfig.description || '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('calculation_method') }}:</strong></td>
                                        <td>{{ getMethodLabel(selectedConfig.calculation_method) }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('base_charge') }}:</strong></td>
                                        <td>₹{{ selectedConfig.base_charge }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('per_km_charge') }}:</strong></td>
                                        <td>₹{{ selectedConfig.per_km_charge }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('min_order_for_free') }}:</strong></td>
                                        <td>₹{{ selectedConfig.min_order_for_free_delivery }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ __('express_charge') }}:</strong></td>
                                        <td>₹{{ selectedConfig.express_delivery_charge }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>{{ __('range_wise_charges') }}</h6>
                                <div v-if="selectedConfig.range_wise_charges && selectedConfig.range_wise_charges.length">
                                    <div 
                                        v-for="range in selectedConfig.range_wise_charges" 
                                        :key="range.from_km"
                                        class="border-bottom pb-2 mb-2"
                                    >
                                        <strong>{{ range.from_km }}km - {{ range.to_km }}km:</strong> ₹{{ range.charge }}
                                    </div>
                                </div>
                                <div v-else class="text-muted">{{ __('no_range_charges_configured') }}</div>

                                <h6 class="mt-3">{{ __('peak_hour_charges') }}</h6>
                                <div v-if="selectedConfig.peak_hour_charges && selectedConfig.peak_hour_charges.length">
                                    <div 
                                        v-for="peak in selectedConfig.peak_hour_charges" 
                                        :key="peak.start_time"
                                        class="border-bottom pb-2 mb-2"
                                    >
                                        <strong>{{ peak.start_time }} - {{ peak.end_time }}:</strong> ₹{{ peak.charge }}
                                    </div>
                                </div>
                                <div v-else class="text-muted">{{ __('no_peak_hour_charges_configured') }}</div>

                                <h6 class="mt-3">{{ __('weather_surge_charges') }}</h6>
                                <div v-if="selectedConfig.weather_surge_charges && selectedConfig.weather_surge_charges.length">
                                    <div 
                                        v-for="surge in selectedConfig.weather_surge_charges" 
                                        :key="surge.condition"
                                        class="border-bottom pb-2 mb-2"
                                    >
                                        <strong>{{ surge.condition }}:</strong> ₹{{ surge.charge }}
                                    </div>
                                </div>
                                <div v-else class="text-muted">{{ __('no_weather_surge_charges_configured') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delivery Zones Modal -->
        <div class="modal fade" id="zonesModal" tabindex="-1" ref="zonesModal">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('city_delivery_areas_management') }}</h5>
                        <button type="button" class="btn-close" @click="closeZonesModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-12 text-end">
                                <button class="btn btn-primary" @click="addNewZone">
                                    <i class="fas fa-plus"></i> {{ __('manage_city_delivery_areas') }}
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ __('city_name') }}</th>
                                        <th>{{ __('state') }}</th>
                                        <th>{{ __('base_charge') }}</th>
                                        <th>{{ __('per_km_charge') }}</th>
                                        <th>{{ __('min_order_for_free') }}</th>
                                        <th>{{ __('delivery_area') }}</th>
                                        <th>{{ __('actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="city in cities" :key="city.id">
                                        <td>{{ city.name }}</td>
                                        <td>{{ city.state }}</td>
                                        <td>₹{{ city.fixed_charge }}</td>
                                        <td>₹{{ city.per_km_charge }}</td>
                                        <td>₹{{ city.min_amount_for_free_delivery }}</td>
                                        <td>
                                            <span v-if="city.boundary_points" class="badge bg-success">{{ __('configured') }}</span>
                                            <span v-else class="badge bg-warning">{{ __('not_configured') }}</span>
                                        </td>
                                        <td>
                                            <router-link
                                                :to="{ name: 'EditCity', params: { id: city.id, record: city }}"
                                                class="btn btn-sm btn-primary"
                                                v-b-tooltip.hover :title="__('edit')">
                                                <i class="fas fa-edit"></i>
                                            </router-link>
                                            <router-link 
                                                :to="`/deliverable_area`" 
                                                class="btn btn-sm btn-info"
                                                v-b-tooltip.hover :title="__('manage_delivery_area')">
                                                <i class="fas fa-map"></i>
                                            </router-link>
                                            <router-link 
                                                :to="`/cities`" 
                                                class="btn btn-sm btn-secondary"
                                                v-b-tooltip.hover :title="__('view_all_cities')">
                                                <i class="fas fa-list"></i>
                                            </router-link>
                                        </td>
                                    </tr>
                                    <tr v-if="cities.length === 0">
                                        <td colspan="7" class="text-center text-muted">
                                            {{ __('no_cities_found') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { Modal } from 'bootstrap'
import axios from 'axios'

export default {
    name: 'DeliveryChargeIndex',
    data() {
        return {
            configurations: [],
            activeConfig: null,
            cities: [],
            showCreateModal: false,
            showZoneModal: false,
            showCreateZoneModal: false,
            isEditing: false,
            selectedConfig: null,
            form: {
                name: '',
                description: '',
                calculation_method: 'range_wise',
                base_charge: 0,
                per_km_charge: 0,
                range_wise_charges: [],
                min_order_for_free_delivery: 0,
                peak_hour_charges: [],
                weather_surge_charges: [],
                express_delivery_charge: 0,
                is_active: false
            },
            configModal: null,
            detailsModal: null,
            zonesModal: null
        }
    },
    mounted() {
        this.loadConfigurations()
        this.loadCities()
        this.initModals()
    },
    methods: {
        initModals() {
            this.configModal = new Modal(this.$refs.configModal)
            this.detailsModal = new Modal(this.$refs.detailsModal)
            this.zonesModal = new Modal(this.$refs.zonesModal)
        },
        async loadConfigurations() {
            try {
                const response = await axios.get(this.$apiUrl + '/delivery-charge-configs')
                this.configurations = response.data.data
                this.activeConfig = this.configurations.find(config => config.is_active)
            } catch (error) {
                console.error('Error loading configurations:', error)
                this.showError(this.__('error_loading_configurations'))
            }
        },
        async loadCities() {
            try {
                const response = await axios.get(this.$apiUrl + '/cities')
                this.cities = response.data.data
            } catch (error) {
                console.error('Error loading cities:', error)
                this.showError(this.__('error_loading_cities'))
            }
        },
        getMethodLabel(method) {
            const labels = {
                'fixed': this.__('fixed_charge'),
                'per_km': this.__('per_km_charge'),
                'range_wise': this.__('range_wise_charge'),
                'time_based': this.__('time_based_charge')
            }
            return labels[method] || method
        },
        addNewConfig() {
            this.isEditing = false
            this.resetForm()
            this.configModal.show()
        },
        editConfig(config) {
            this.isEditing = true
            this.form = { ...config }
            this.configModal.show()
        },
        viewDetails(config) {
            this.selectedConfig = config
            this.detailsModal.show()
        },
        showZonesModal() {
            this.zonesModal.show()
        },
        closeConfigModal() {
            this.configModal.hide()
            this.resetForm()
        },
        closeDetailsModal() {
            this.detailsModal.hide()
        },
        closeZonesModal() {
            this.zonesModal.hide()
        },
        addNewZone() {
            // Close the current modal and redirect to the Cities page for delivery area management
            this.zonesModal.hide()
            this.$router.push('/cities')
        },
        openTestCalculator() {
            // Navigate to the test calculator page
            this.$router.push('/delivery_charges/test-calculator')
        },
        async deleteConfig(id) {
            if (!confirm(this.__('confirm_delete_configuration'))) return

            try {
                await axios.delete(this.$apiUrl + `/delivery-charge-configs/${id}`)
                this.showSuccess(this.__('configuration_deleted_successfully'))
                this.loadConfigurations()
            } catch (error) {
                console.error('Error deleting configuration:', error)
                this.showError(this.__('error_deleting_configuration'))
            }
        },
        async saveConfig() {
            try {
                if (this.isEditing) {
                    await axios.put(this.$apiUrl + `/delivery-charge-configs/${this.form.id}`, this.form)
                    this.showSuccess(this.__('configuration_updated_successfully'))
                } else {
                    await axios.post(this.$apiUrl + '/delivery-charge-configs', this.form)
                    this.showSuccess(this.__('configuration_created_successfully'))
                }
                this.configModal.hide()
                this.resetForm()
                this.loadConfigurations()
            } catch (error) {
                console.error('Error saving configuration:', error)
                this.showError(this.__('error_saving_configuration'))
            }
        },
        resetForm() {
            this.form = {
                name: '',
                description: '',
                calculation_method: 'range_wise',
                base_charge: 0,
                per_km_charge: 0,
                range_wise_charges: [],
                min_order_for_free_delivery: 0,
                peak_hour_charges: [],
                weather_surge_charges: [],
                express_delivery_charge: 0,
                is_active: false
            }
            this.isEditing = false
        },
        addRange() {
            this.form.range_wise_charges.push({
                from_km: 0,
                to_km: 0,
                charge: 0
            })
        },
        removeRange(index) {
            this.form.range_wise_charges.splice(index, 1)
        },
        addPeakHour() {
            this.form.peak_hour_charges.push({
                start_time: '',
                end_time: '',
                charge: 0
            })
        },
        removePeakHour(index) {
            this.form.peak_hour_charges.splice(index, 1)
        },
        addWeatherSurge() {
            this.form.weather_surge_charges.push({
                condition: '',
                charge: 0
            })
        },
        removeWeatherSurge(index) {
            this.form.weather_surge_charges.splice(index, 1)
        },


    }
}
</script>

<style scoped>
.modal-xl {
    max-width: 90%;
}
</style>
