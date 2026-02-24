<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3>{{ __('support_categories_order') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><router-link to="/dashboard">{{ __('dashboard') }}</router-link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('support_categories_order') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last">
                    <div class="card">
                        <div class="card-header">
                            <h4>{{ __('support_categories_order_list') }}</h4>
                        </div>
                        <div class="card-body">
                            <b-row class="mb-3">
                                <b-col cols="12" md="6">
                                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                                        <div class="form-check form-switch">
                                            <label class="form-check-label"> 
                                                <input type="checkbox" v-model="editable" class="form-check-input">
                                                {{ __('enable_drag_and_drop') }}
                                            </label>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-primary w-100 w-md-auto" @click="orderList">
                                            <i class="fa fa-sort"></i> {{ __('sort_by_original_order') }}
                                        </button>
                                    </div>
                                </b-col>
                            </b-row>
                            <b-row>
                                <b-col cols="12" md="6" lg="8" xl="6">
                                    <div class="drag-container" style="overflow-y:auto;max-height:600px;">
                                        <ul id="sortable-row" class="list-group">
                                        <draggable class="list-group" tag="ul" v-model="list" v-bind="dragOptions" :move="onMove" animation="200"
                                                   @start="isDragging=true" @end="isDragging=false" @change="updateCategoriesOrder()">
                                            <li v-for="category in list" :key="category.order" class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>
                                                    <span class="text-left mr-2">{{ category.order }}</span>
                                                    <span class="text-left mr-2">-</span>
                                                    <span class="text-left mr-2">{{ category.id }}</span>
                                                    <span class="text-left mr-2" v-if="category.icon">
                                                        <i :class="category.icon"></i>
                                                    </span>
                                                    <span class="text-left mr-2">{{ category.name }}</span>
                                                    <span v-if="category.parent" class="ml-4">
                                                        <span class="fas fa-angle-left mr-2"></span>
                                                        <span class="text-left">{{ category.parent.name }}</span>
                                                    </span>
                                                    <span v-else class="ml-4 text-muted">
                                                        <small>(Main Category)</small>
                                                    </span>
                                                </span>
                                                <span><i class="fas fa-arrows-alt"></i></span>
                                            </li>
                                        </draggable>
                                        </ul>
                                    </div>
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
import draggable from 'vuedraggable';
import axios from "axios";
export default {
    components: {
        draggable,
    },
    data: function() {
        return {
            categories: [],
            list: [],
            editable: true,
            isDragging: false,
            onDragEnd: false,
            delayedDragging: false,
            isLoading: false,
        }
    },
    computed: {
        dragOptions() {
            return {
                animation: 0,
                group: "description",
                disabled: !this.editable,
                ghostClass: "ghost"
            };
        },
    },
    watch: {
        isDragging(newValue) {
            if (newValue) {
                this.delayedDragging = true;
                return;
            }
            this.$nextTick(() => {
                this.delayedDragging = false;
            });
        },
    },
    mounted() {

    },
    created: function() {
        this.$eventBus.$on('supportCategorySaved', (message) => {
            this.showMessage("success", message);
            this.getCategories();
        });
        this.getCategories();
    },
    methods: {
        onDragEnd(newValue) {
            if (newValue) {
                this.delayedDragging = true;
                return;
            }
            this.$nextTick(() => {
                this.delayedDragging = false;
            });
        },
        orderList() {
            this.getCategories();
        },
        onMove({ relatedContext, draggedContext }) {
            const relatedElement = relatedContext.element;
            const draggedElement = draggedContext.element;
            return (
                (!relatedElement || !relatedElement.fixed) && !draggedElement.fixed
            );
        },
        updateList(){
            this.list.map((category, index) => {
                category.order = index + 1;
            });
        },
        getCategories(){
            axios.get(this.$apiUrl + '/support-tickets/categories/row_order')
                .then((response) => {
                    let data = response.data;
                    if (data.status === 1) {
                        this.list = data.data.map((category, index) => {
                            return {
                                id: category.id,
                                name: category.name,
                                order: category.order || index + 1,
                                icon: category.icon,
                                parent: category.parent,
                                parent_id: category.parent_id,
                                fixed: false
                            };
                        });
                    }
                })
                .catch((error) => {
                    console.error('Error loading categories:', error);
                    this.showMessage('error', 'Failed to load categories');
                });
        },
        updateCategoriesOrder(){
            this.updateList();
          
            this.isLoading = true;
            let categoriesData = this.list.map((cat, index) => ({
                id: cat.id,
                order: cat.order
            }));
            
            let formData = { categories: categoriesData };
            let url = this.$apiUrl + '/support-tickets/categories/updateOrder';
            axios.post(url, formData).then(res => {
                let data = res.data;
                if (data.status === 1) {
                    this.showMessage("success", data.message);
                    this.isLoading = false;
                    this.getCategories();
                } else {
                    this.showMessage('error', data.message || 'Failed to update order');
                    this.isLoading = false;
                }
            }).catch(error => {
                this.isLoading = false;
                if (error.response && error.response.data && error.response.data.message) {
                    this.showMessage('error', error.response.data.message);
                } else if (error.message) {
                    this.showMessage('error', error.message);
                } else {
                    this.showMessage('error', __('something_went_wrong'));
                }
            });
        },
    }
};
</script>
<style scoped>
.flip-list-move {
    transition: transform 0.5s;
}

.no-move {
    transition: transform 0s;
}

.ghost {
    opacity: 0.5;
    background: #c8ebfb;
}

.list-group {
    min-height: 20px;
}

.list-group-item {
    cursor: move;
}

.list-group-item i {
    cursor: pointer;
}

.drag-container {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 0.5rem;
}

@media (max-width: 768px) {
    .card-header h4 {
        font-size: 1.1rem;
    }
    .list-group-item {
        font-size: 0.9rem;
        padding: 0.5rem;
    }
    .list-group-item span {
        word-break: break-word;
    }
    .drag-container {
        max-height: 400px !important;
    }
}
</style>

