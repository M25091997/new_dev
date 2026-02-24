<template>
    <div>
        <div class="page-heading">
            <div class="row">
                <div class="col-12 col-md-6 order-md-1 order-last">
                    <h3> 
                         <template v-if="clone">
                          {{ __('clone') }}
                            </template>
                            <template v-else-if="id">
                                    {{ __('edit') }}
                                </template>
                                <template v-else>
                                    {{ __('create') }}
                                </template>
                                {{ __('product') }}</h3>
                </div>
                <div class="col-12 col-md-6 order-md-2 order-first">
                    <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                        <ol class="breadcrumb">
                             <!-- Conditionally render breadcrumb item based on the current route -->
                            <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/dashboard">{{ __('dashboard') }}</router-link>
                            </li>
                                                    <!-- Conditionally render breadcrumb item based on the current route -->
                            <li class="breadcrumb-item" v-if="isSellerRoute">
                                <router-link to="/seller/manage_products">{{ __('manage_products') }}</router-link>
                            </li>
                            <li class="breadcrumb-item" v-else>
                                <router-link to="/manage_products">{{__('manage_products') }}</router-link>
                            </li>
                           
                            <li class="breadcrumb-item active" aria-current="page">
                                 <template v-if="clone">
                                    {{ __('clone') }}
                                </template>
                                <template v-else-if="id">
                                    {{ __('edit') }}
                                </template>
                                <template v-else>
                                    {{ __('create') }}
                                </template>
                                {{ __('product') }}
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-12 order-md-1 order-last" id="mymodal">
                    <form ref="my-form" @submit.prevent="saveRecord" @keydown.enter="$event.preventDefault()">
                        <div class="card">
                            <div class="card-header">
                                <h4><template v-if="clone">{{ __('clone') }}</template><template v-else-if="id">{{ __('edit') }}</template><template v-else>{{ __('create') }}</template> {{ __('product') }}</h4>
                                <span class="pull-right">
                                    <template v-if="$roleSeller == login_user.role.name">
                                         <router-link to="/seller/manage_products" class="btn btn-primary" v-b-tooltip.hover title="Manage Product">{{ __('manage_products') }}</router-link>
                                    </template>
                                    <template v-else>
                                        <router-link to="/manage_products" class="btn btn-primary" v-b-tooltip.hover title="Manage Product">{{ __('manage_products') }}</router-link>
                                    </template>
                                </span>
                            </div>
                            <div class="card-body">

                                <label><span class="text-danger text-xs">*</span> {{__('required_fields')}}</label>
                                <div class="divider"><div class="divider-text">{{__('add_product_form')}}</div></div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <label>{{ __('product_name') }}</label>
                                        <i class="text-danger">*</i>
                                        <input type="text" class="form-control" :placeholder="__('enter_product_name')" v-model="name" v-on:keyup="createSlug" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label>{{ __('slug') }}</label> 
                                        <i class="text-danger">*</i>
                                        <input type="text" class="form-control" :placeholder="__('enter_product_slug')" v-model="slug">
                                    </div>
                                    <template v-if="this.$roleSeller == login_user.role.name">
                                        <input type="hidden" v-model="seller_id">
                                    </template>
                                    <template v-else>
                                        <div class="col-md-6">
                                            <label class="control-label" for="seller_id">{{ __('seller') }}</label>
                                            <i class="text-danger">*</i>
                                            <select id="seller_id" name="seller_id" class="form-control form-select"
                                                    v-model="seller_id" required @change="getSellerCategories(); getSeller()">
                                                <option value="">{{ __('select_seller') }}</option>
                                                <option v-for="seller in sellers" :value="seller.id">{{ seller.store_name }}
                                                <span class="text-muted">({{ seller.name }})</span>
                                                </option>
                                            </select>
                                        </div>
                                    </template>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('category') }} <i class="text-danger">*</i></label>
                                            <select class="form-control form-select" v-model="category_id"
                                                    v-html="categoryOptions">
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tax_id" class="control-label">{{ __('tax') }}</label>
                                        <select id="tax_id" name="tax_id" class="form-control form-select"
                                                v-model="tax_id">
                                            <option value="0">Select Tax</option>
                                            <option v-for="tax in taxes" :value="tax.id">{{ tax.title }} ({{ tax.percentage }}%)</option>
                                        </select>
                                    </div>
                                  <div class="col-md-6">
                                    <div class="form-group">
                                    <label for="tags" class="control-label">{{ __('tags') }} ( {{ __('these_tags_help_you_in_search_result') }} )</label>
                                    <!-- <b-form-tags
                                                input-id="tags"
                                                v-model="tags"
                                                tag-variant="primary"
                                                separator=" ,;"
                                                :placeholder="__('enter_product_tag')"
                                                no-add-on-enter
                                            ></b-form-tags> -->
                                            <Select2 v-model="tag_ids"
                             placeholder="Select Tags"
                             no-add-on-enter
                             :options="tagsOptions"
                             separator=" ,;"
                             :settings="{ tags: true, 
                                multiple: true, 
                                width: '100%', 
                                dropdownParent: '#mymodal',
                                tokenSeparators: [',', ';'],
                                placeholder: __('enter_product_tag'), }" />
                                    </div>
                                </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('brands') }}</label>
                                            <multiselect v-model="brand"
                                                         :options="brands"
                                                         :placeholder="__('select_and_search_brands')"
                                                         label="name"
                                                         track-by="name" required>
                                                <template slot="singleLabel" slot-scope="props">
                                                    <span class="option__desc">
                                                        <span class="option__title">{{ props.option.name }}</span>
                                                    </span>
                                                </template>
                                                <template slot="option" slot-scope="props">
                                                    <div class="option__desc">
                                                        <span class="option__small">
                                                            <img style="height: 25px; " class="option__image" :src="props.option.image_url" alt="Brand Logo">
                                                        </span>
                                                        <span class="option__title">{{ props.option.name }}</span>
                                                    </div>
                                                </template>
                                            </multiselect>
                                        </div>
                                    </div>
                                    <!-- add warranty drop dropdown -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Warranty</label>
                                            <select class="form-control form-select" v-model="warranty_id">
                                                <option value="">Select Warranty</option>
                                                <option v-for="warranty in warranties" :key="warranty.id" :value="warranty.value">
                                                    {{ warranty.label }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <!-- add accesssories warranty drop down -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Accessories Warranty</label>
                                        </div>
                                        <select class="form-control form-select" v-model="accessories_warranty_id">
                                            <option value="">Select Accessories Warranty</option>
                                            <option v-for="warranty in warranties" :key="'acc_' + warranty.id" :value="warranty.value">
                                                {{ warranty.label }}
                                            </option>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>Warranty Description</label>
                                            <editor
                                                :placeholder="'Enter warranty description'"
                                                v-model="warranty_description"
                                                :init="{
                                                    height:350,
                                                    plugins: this.$editorPlugins,
                                                    toolbar: this.$editorToolbar,
                                                    font_size_formats: this.$editorFont_size_formats
                                                }"
                                            />
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>{{ __('description') }} <i class="text-danger">*</i></label>
                                            <editor
                                                :placeholder="__('enter_product_description')"
                                                v-model="description"
                                                
                                                :init="{
                                                    height:400,
                                                    plugins: this.$editorPlugins ,
                                                    toolbar: this.$editorToolbar,
                                                    font_size_formats: this.$editorFont_size_formats,
                                                   }"
                                            />
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('main_image')}} <i class="text-danger">*</i></label>
                                            <input type="file" name="image" accept="image/*" ref="file_image" v-on:change="fileImage" class="file-input">

                                            <div class="file-input-div bg-gray-100" @click="$refs.file_image.click()" @drop="dropFile" @dragover="$dragoverFile" @dragleave="$dragleaveFile" >
                                                <template v-if="main_image_name == ''">
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                                <template v-else>
                                                    <label>Selected file name:- {{ main_image_name }}</label>
                                                </template>
                                            </div>
                                            <span class="text text-primary"> *Please choose square image of larger than 350px*350px &amp; smaller than 550px*550px.</span>
                                            <p v-if="mainImageerror" class="error">{{ mainImageerror }}</p>

                                            <div class="row" v-if="main_image_path">
                                                <div class="col-md-4">
                                                    <img class="custom-image" :src="main_image_path" title='Main Image' alt='Main Image'/>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="other_images">{{ __('other_images_of_the_product') }}</label>

                                            <input type="file" name="other_images[]" accept="image/*" id="other_images" v-on:change="otherImage" multiple="" ref="file_other_images" class="file-input">

                                            <div class="file-input-div bg-gray-100" @click="$refs.file_other_images.click()" @drop="dropFileOtherImage" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                                <template v-if="images.length === 0 ">
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </template>
                                                <template v-else>
                                                    <template v-if="images.length === 1 ">
                                                        <label>Selected file name:- {{ images[0].name }}</label>
                                                    </template>
                                                    <template v-else>
                                                        <label>{{ images.length }} files Selected</label>
                                                        <span><small v-for="image in images">{{ image.name }}, </small></span>
                                                    </template>
                                                </template>
                                            </div>
                                            <span class="text text-primary"> *Please choose square image of larger than 350px*350px &amp; smaller than 550px*550px.</span>
                                            <p v-if="otherImageerror" class="error">{{ otherImageerror }}</p>

                                            <div class="row" v-if="images && images.length !== 0">
                                                <h6 class="mt-3">Seleted Other Image List.</h6>
                                                <div class="col-md-4 image-container" v-if="images.length !== 0" v-for="(image, index) in images">
                                                    <img class="img-thumbnail custom-image" :src="image.url" title='Selected Other Image' alt='Selected Other Image'/>
                                                    <button type="button" @click="removeOtherImage(images.indexOf(image))" class="btn btn-sm btn-danger btn-remove"> <i class="fa fa-times-circle"></i> </button>
                                                </div>
                                            </div>

                                            <div class="row" v-if="other_images && other_images.length !== 0">
                                                <h6 class="mt-3">Uploaded Other Image List.</h6>
                                                <div class="col-md-4 image-container" v-if="other_images.length !== 0" v-for="(image, index) in other_images">
                                                    <img class="img-thumbnail custom-image" :src="$storageUrl + image.image" title='Other Image' alt='Other Image'/>
                                                    <button type="button" @click="deleteImage(index, image.id, true)" class="btn btn-sm btn-danger btn-remove"> <i class="fa fa-times-circle"></i> </button>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h4>Product Variant</h4>
                            </div>
                            <div class="card-body">
                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="form-group col-md-6">
                                            <label>{{ __('type') }} <i class="text-danger">*</i></label><br>
                                            <b-form-radio-group
                                                v-model="type"
                                                :options="[
                                                        { text: ' Packet', 'value': 'packet' },
                                                        { text: ' Loose', 'value': 'loose' },
                                                        ]"
                                                buttons button-variant="outline-primary"
                                            ></b-form-radio-group>
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label class="control-label">{{ __('stock_limit') }} <i class="text-danger">*</i></label><br>
                                            <b-form-radio-group
                                                v-model="is_unlimited_stock"
                                                :options="[
                                                            { text: ' Limited', 'value': 0 },
                                                            { text: ' Unlimited', 'value': 1 },
                                                        ]"
                                                buttons
                                                button-variant="outline-primary"
                                            ></b-form-radio-group>
                                        </div>
                                    </div>
                                </div>

                                <div id="packate_div" class="list-group-item" v-if="type === 'packet'" v-for="(input,k) in inputs" :key="k">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('measurement') }}</label>
                                                <i class="text-danger">*</i>
                                                <input type="text" inputmode="numeric" step="any" min="0" class="form-control" placeholder="0"
                                                       v-model="input.packet_measurement" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true)">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('product_title') }} ({{ __('optional') }})</label>
                                                <input type="text" class="form-control" :placeholder="__('enter_product_title')"
                                                       v-model="input.packet_title">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('pack') }}</label>
                                                <input type="text" class="form-control" placeholder="e.g. Pack Of 3"
                                                       v-model="input.pack">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('type') }}</label>
                                                <input type="text" class="form-control" placeholder="e.g. V shape neck"
                                                       v-model="input.pd_type">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('color') }}</label>
                                                <multiselect v-model="input.color_id"
                                                         :options="colors"
                                                         :placeholder="__('select_and_search_color')"
                                                         label="name"
                                                         track-by="id"
                                                         :custom-label="colorLabel">
                                                   <template slot="singleLabel" slot-scope="props">
                                                        <span class="option__desc" style="display: flex; align-items: center; gap: 8px;">
                                                            <span class="color-swatches" style="display: flex; gap: 3px;">
                                                                <span v-for="(color, index) in getColorArray(props.option)" 
                                                                      :key="index" 
                                                                      class="color-swatch" 
                                                                      :style="{ backgroundColor: color }"></span>
                                                            </span>
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </span>
                                                    </template>
                                                    <template slot="option" slot-scope="props">
                                                        <div class="option__desc" style="display: flex; align-items: center; gap: 8px;">
                                                            <span class="color-swatches" style="display: flex; gap: 3px;">
                                                                <span v-for="(color, index) in getColorArray(props.option)" 
                                                                      :key="index" 
                                                                      class="color-swatch" 
                                                                      :style="{ backgroundColor: color }"></span>
                                                            </span>
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </div>
                                                    </template>
                                                </multiselect>
                                            </div>
                                        </div>
                                                                                    <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('size') }} <i class="text-danger">*</i></label>
                                                <multiselect v-model="input.size_id"
                                                         :options="sizes"
                                                         :placeholder="__('select_and_search_size')"
                                                         label="name"
                                                         track-by="id"
                                                         :custom-label="sizeLabel"
                                                         :class="{ 'is-invalid': input.sizeValidationError }"
                                                         @input="clearSizeValidation(input)">
                                                    <template slot="singleLabel" slot-scope="props">
                                                        <span class="option__desc">
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </span>
                                                    </template>
                                                    <template slot="option" slot-scope="props">
                                                        <div class="option__desc">
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </div>
                                                    </template>
                                                </multiselect>
                                                <div v-if="input.sizeValidationError" class="invalid-feedback d-block">
                                                    {{ input.sizeValidationError }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('material') }}</label>
                                                <multiselect v-model="input.material_id"
                                                         :options="materials"
                                                         :placeholder="__('select_and_search_material')"
                                                         label="name"
                                                         track-by="id"
                                                         :custom-label="materialLabel">
                                                    <template slot="singleLabel" slot-scope="props">
                                                        <span class="option__desc">
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </span>
                                                    </template>
                                                    <template slot="option" slot-scope="props">
                                                        <div class="option__desc">
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </div>
                                                    </template>
                                                </multiselect>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('pattern') }}</label>
                                                <multiselect v-model="input.pattern_id"
                                                         :options="patterns"
                                                         :placeholder="__('select_pattern')"
                                                         label="name"
                                                         track-by="id"
                                                         :custom-label="patternLabel">
                                                    <template slot="singleLabel" slot-scope="props">
                                                        <span class="option__desc">
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </span>
                                                    </template>
                                                    <template slot="option" slot-scope="props">
                                                        <div class="option__desc">
                                                            <span class="option__title">{{ props.option.name }}</span>
                                                        </div>
                                                    </template>
                                                </multiselect>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('no_of_pics') }}</label>
                                                <input type="text" inputmode="numeric" min="0" class="form-control" :placeholder="__('no_of_pics')" v-model="input.packet_no_of_pics" @keypress="filterNumericInput($event, false)" @input="filterNumericOnInput($event, false)">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('weight_in_grams') }}</label>
                                                <input type="text" inputmode="numeric" min="0" class="form-control" :placeholder="__('weight_in_grams')" v-model="input.packet_weight_in_grams" @keypress="filterNumericInput($event, false)" @input="filterNumericOnInput($event, false)">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('capacity') }}</label>
                                                <input type="text" class="form-control" :placeholder="__('capacity')" v-model="input.packet_capacity">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('dimensions') }}</label>
                                                <input type="text" class="form-control" :placeholder="__('dimensions')" v-model="input.packet_dimensions">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('height') }}</label>
                                                <input type="text" class="form-control" :placeholder="__('height')" v-model="input.packet_height">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Mattress Size (Optional)</label>
                                                <input type="text" class="form-control" v-model="input.mattress_size" placeholder="e.g. 78x76x6">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('flavour') }}</label>
                                                <input type="text" class="form-control" :placeholder="__('enter_flavour')" v-model="input.packet_flavour">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('price') }} ( {{ $currency }} )</label> <i class="text-danger">*</i>
                                                <input type="text" inputmode="numeric"  min="0" step="any" class="form-control" placeholder="0.00"
                                                       v-model="input.packet_price" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true); validateDiscountedPrice(input); calculateSellerEarnings(input)" required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{__('discounted_price')}} ( {{ $currency }} )</label>
                                                <input type="text" inputmode="numeric" min="0" step="any" class="form-control" :class="{ 'is-invalid': input.validationErrorDiscountedPrice }" placeholder="0.00"
                                                       v-model="input.packet_discounted_price" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true); validateDiscountedPrice(input); calculateSellerEarnings(input)">
                                                       <span v-if="input.validationErrorDiscountedPrice" class="error">{{ input.validationErrorDiscountedPrice }}</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('you_get_after_selling') }} ( {{ $currency }} )</label>
                                                <input type="text" class="form-control bg-light" :value="input.seller_earning || '0.00'" readonly>
                                                <small class="text-muted">After commission, GST & TDS</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4" v-if="is_unlimited_stock!=1">
                                            <div class="form-group">
                                                <label>{{ __('stock') }}</label> <i class="text-danger">*</i>
                                                <input type="text" inputmode="numeric" step="any" min="0" class="form-control" placeholder="0"
                                                       name="packate_stock[]" v-model="input.packet_stock" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true)">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('unit') }}</label>
                                                <i class="text-danger">*</i>
                                                <multiselect v-model="input.packet_stock_unit_id"
                                                         :options="units"
                                                         :placeholder="__('select_and_search_unit')"
                                                         label="short_code"
                                                         track-by="id"
                                                         :custom-label="unitLabel"
                                                         @input="changeUnits">
                                                    <template slot="singleLabel" slot-scope="props">
                                                        <span class="option__desc">
                                                            <span class="option__title">{{ props.option.short_code }}</span>
                                                        </span>
                                                    </template>
                                                    <template slot="option" slot-scope="props">
                                                        <div class="option__desc">
                                                            <span class="option__title">{{ props.option.short_code }}</span>
                                                        </div>
                                                    </template>
                                                </multiselect>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('status') }}</label>
                                                 <i class="text-danger">*</i>
                                                <select class="form-control form-select" v-model="input.packet_status" required>
                                                    <option value="">{{ __('select_status') }}</option>
                                                    <option value="1">{{ __('available') }}</option>
                                                    <option value="0">{{ __('sold_out') }}</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>{{ __('variant_images') }}</label>
                                                <input type="file" accept="image/*" :ref="'packet_variant_images_'+k " multiple class="file-input"
                                                       v-on:change="variantImagesChanges(k)" >
<!--                                                @drop="dropFileStoreLogo"               -->
                                                <div class="file-input-div bg-gray-100" @click="$refs['packet_variant_images_' + k][0].click()" @dragover="$dragoverFile" @dragleave="$dragleaveFile" >
                                                    <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                    <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                </div>

                                                <span class="text text-primary">Please choose square image of larger than 350px*350px &amp; smaller than 550px*550px.</span>
                                                <p v-if="variantImageerror" class="error">{{ variantImageerror }}</p>
                                                <div class="row">
                                                   <!-- <div class="col-md-4 image-container" v-if="variantImages[k].length !== 0" v-for="(image, index) in variantImages[k]"> -->
                                                    <div class="col-md-2 image-container" v-for="(image, index) in variantImages[k]">
                                                        <img class="img-thumbnail custom-image" :src="image.url" title='Selected Variant Image' alt='Selected Variant Image'/>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-2 image-container" v-if="input.images.length !== 0" v-for="(image, index) in input.images">
                                                        <img class="img-thumbnail custom-image" :src="$storageUrl + image.image" title='Variant Image' alt='Variant Image'/>
                                                        <button type="button" @click="deleteImage(index, image.id, false, k)" class="btn btn-sm btn-danger btn-remove"> <i class="fa fa-times-circle"></i> </button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>



                                        <div class="col-md-2 offset-md-10 text-end" v-if="k === 0">
                                            <div class="d-flex justify-content-end gap-2">
                                                <a style="cursor: pointer;" class="btn btn-primary" v-b-tooltip.hover title="Copy values from previous variant" @click="copyFromPrevious(k)">
                                                    <i class="fa fa-copy"></i> {{ __('copy_previous') }}
                                                </a>
                                                <a style="cursor: pointer;" class="btn btn-primary" v-b-tooltip.hover title="Add variant of product" @click="addRow">
                                                    <i class="fa fa-plus-square"></i> {{ __('add_variant') }}
                                                </a>
                                            </div>
                                        </div>
                                        <div class="col-md-2 offset-md-10 text-end" v-if="k !== 0">
                                            <div class="d-flex justify-content-end gap-2">
                                                <a style="cursor: pointer;" class="btn btn-primary" v-b-tooltip.hover title="Copy values from previous variant" @click="copyFromPrevious(k)">
                                                    <i class="fa fa-copy"></i> {{ __('copy_previous') }}
                                                </a>
                                                <a style="cursor: pointer;" class="btn btn-danger" v-b-tooltip.hover title="Remove variant of product" @click="remove(k)">
                                                    <i class="fa fa-times"></i> {{ __('remove_variant') }}
                                                </a>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                                <div id="loose_div" v-if="type === 'loose'">
                                    <div class="list-group-item" v-for="(input,k) in inputs" :key="k">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('measurement') }}</label> <i class="text-danger">*</i>
                                                    <b-input-group class="mb-2">
                                                        <input type="text" inputmode="numeric" step="any" min="0" class="form-control" placeholder="0" v-model="input.loose_measurement" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true)">
                                                    </b-input-group>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('product_title') }} ({{ __('optional') }})</label>
                                                    <input type="text" class="form-control" :placeholder="__('enter_product_title')"
                                                           v-model="input.loose_title">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('color') }}</label>
                                                    <multiselect v-model="input.color_id"
                                                             :options="colors"
                                                             :placeholder="__('select_and_search_color')"
                                                             label="name"
                                                             track-by="id"
                                                             :custom-label="colorLabel">
                                                         <template slot="singleLabel" slot-scope="props">
                                                            <span class="option__desc" style="display: flex; align-items: center; gap: 8px;">
                                                                <span class="color-swatches" style="display: flex; gap: 3px;">
                                                                    <span v-for="(color, index) in getColorArray(props.option)" 
                                                                          :key="index" 
                                                                          class="color-swatch" 
                                                                          :style="{ backgroundColor: color }"></span>
                                                                </span>
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </span>
                                                        </template>
                                                        <template slot="option" slot-scope="props">
                                                            <div class="option__desc" style="display: flex; align-items: center; gap: 8px;">
                                                                <span class="color-swatches" style="display: flex; gap: 3px;">
                                                                    <span v-for="(color, index) in getColorArray(props.option)" 
                                                                          :key="index" 
                                                                          class="color-swatch" 
                                                                          :style="{ backgroundColor: color }"></span>
                                                                </span>
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </div>
                                                        </template>
                                                    </multiselect>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('size') }} <i class="text-danger">*</i></label>
                                                    <multiselect v-model="input.size_id"
                                                             :options="sizes"
                                                             :placeholder="__('select_and_search_size')"
                                                             label="name"
                                                             track-by="id"
                                                             :custom-label="sizeLabel"
                                                             :class="{ 'is-invalid': input.sizeValidationError }"
                                                             @input="clearSizeValidation(input)">
                                                        <template slot="singleLabel" slot-scope="props">
                                                            <span class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </span>
                                                        </template>
                                                        <template slot="option" slot-scope="props">
                                                            <div class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </div>
                                                        </template>
                                                    </multiselect>
                                                    <div v-if="input.sizeValidationError" class="invalid-feedback d-block">
                                                        {{ input.sizeValidationError }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('material') }}</label>
                                                    <multiselect v-model="input.material_id"
                                                             :options="materials"
                                                             :placeholder="__('select_and_search_material')"
                                                             label="name"
                                                             track-by="id"
                                                             :custom-label="materialLabel">
                                                        <template slot="singleLabel" slot-scope="props">
                                                            <span class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </span>
                                                        </template>
                                                        <template slot="option" slot-scope="props">
                                                            <div class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </div>
                                                        </template>
                                                    </multiselect>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('pattern') }}</label>
                                                    <multiselect v-model="input.pattern_id"
                                                             :options="patterns"
                                                             :placeholder="__('select_pattern')"
                                                             label="name"
                                                             track-by="id"
                                                             :custom-label="patternLabel">
                                                        <template slot="singleLabel" slot-scope="props">
                                                            <span class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </span>
                                                        </template>
                                                        <template slot="option" slot-scope="props">
                                                            <div class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </div>
                                                        </template>
                                                    </multiselect>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('no_of_pics') }}</label>
                                                    <input type="text" inputmode="numeric" min="0" class="form-control" :placeholder="__('no_of_pics')" v-model="input.loose_no_of_pics" @keypress="filterNumericInput($event, false)" @input="filterNumericOnInput($event, false)">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('weight_in_grams') }}</label>
                                                    <input type="text" inputmode="numeric" min="0" class="form-control" :placeholder="__('weight_in_grams')" v-model="input.loose_weight_in_grams" @keypress="filterNumericInput($event, false)" @input="filterNumericOnInput($event, false)">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('capacity') }}</label>
                                                    <input type="text" class="form-control" :placeholder="__('capacity')" v-model="input.loose_capacity">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('dimensions') }}</label>
                                                    <input type="text" class="form-control" :placeholder="__('dimensions')" v-model="input.loose_dimensions">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('price') }} ( {{ $currency }} ):</label> <i class="text-danger">*</i>
                                                    <input type="text" inputmode="numeric" step="any" min="0" class="form-control" placeholder="0.00"
                                                           v-model="input.loose_price" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true); validateDiscountedPriceLoose(input); calculateSellerEarnings(input)" required>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>{{__('discounted_price')}} ( {{ $currency }} )</label>
                                                    <input type="text" inputmode="numeric" min="0" step="any" class="form-control" :class="{ 'is-invalid': input.validationErrorDiscountedPrice }" placeholder="0.00"
                                                           v-model="input.loose_discounted_price" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true); validateDiscountedPriceLoose(input); calculateSellerEarnings(input)">
                                                           <span v-if="input.validationErrorDiscountedPrice" class="error">{{ input.validationErrorDiscountedPrice }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('you_get_after_selling') }} ( {{ $currency }} )</label>
                                                    <input type="text" class="form-control bg-light" :value="input.seller_earning || '0.00'" readonly>
                                                    <small class="text-muted">After commission, GST & TDS</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>Mattress Size (Optional)</label>
                                                    <input type="text" class="form-control" v-model="input.mattress_size" placeholder="e.g. 78x76x6">
                                                </div>
                                            </div>
                                            <div class="col-md-4" v-if="is_unlimited_stock!=1">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('stock') }}</label> <i class="text-danger">*</i>
                                                    <input type="text" inputmode="numeric" step="any" min="0" class="form-control" placeholder="0"
                                                           name="loose_stock[]" v-model="input.loose_stock" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true)">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('unit') }}</label>
                                                    <i class="text-danger">*</i>
                                                    <multiselect v-model="input.loose_stock_unit_id"
                                                             :options="units"
                                                             :placeholder="__('select_and_search_unit')"
                                                             label="short_code"
                                                             track-by="id"
                                                             :custom-label="unitLabel"
                                                             @input="changeUnits">
                                                        <template slot="singleLabel" slot-scope="props">
                                                            <span class="option__desc">
                                                                <span class="option__title">{{ props.option.short_code }}</span>
                                                            </span>
                                                        </template>
                                                        <template slot="option" slot-scope="props">
                                                            <div class="option__desc">
                                                                <span class="option__title">{{ props.option.short_code }}</span>
                                                            </div>
                                                        </template>
                                                    </multiselect>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('status') }}</label>
                                                    <i class="text-danger">*</i>
                                                    <select class="form-control form-select" v-model="input.loose_status" required>
                                                        <option value="">{{ __('select_status') }}</option>
                                                        <option value="1">{{ __('available') }}</option>
                                                        <option value="0">{{ __('sold_out') }}</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="form-group loose_div">
                                                    <label>{{ __('variant_images') }}</label>
<!--                                                @drop="dropFileStoreLogo"               -->
                                                    <input type="file" accept="image/*" :ref="'loose_variant_images_'+k " multiple  class="file-input" v-on:change="variantImagesChanges(k)" @dragover="$dragoverFile" @dragleave="$dragleaveFile">
                                                    <div class="file-input-div bg-gray-100" @click="$refs['loose_variant_images_' + k][0].click()">
                                                        <label><i class="fa fa-cloud-upload-alt fa-2x"></i></label>
                                                        <label>{{ __('drop_files_here_or_click_to_upload') }}</label>
                                                    </div>


                                                    <span class="text text-primary">Please choose square image
                                                        of larger than 350px*350px &amp; smaller than
                                                        550px*550px.</span>
                                                    <!--                                                    <div>
                                                                                                            <img v-if="input.loose_images.length !== 0"
                                                                                                                 v-for="loose_image in input.loose_images "
                                                                                                                 :src="$storageUrl + loose_image" title='Main Image' alt='Main Image' style="max-width:100%" class="mt-2 ml-1" />
                                                                                                        </div>-->

                                                    <div class="row">
                                                        <div class="col-md-2 image-container" v-if="input.loose_images.length !== 0" v-for="(image, index) in input.loose_images">
                                                            <img class="img-thumbnail custom-image" :src="$storageUrl + image.image" title='Variant Image' alt='Variant Image'/>
                                                            <button type="button" @click="deleteImage(index, image.id, false, k)" class="btn btn-sm btn-danger btn-remove"> <i class="fa fa-times-circle"></i> </button>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-md-4 image-container" v-if="variantImages[k].length !== 0" v-for="(image, index) in variantImages[k]">
                                                            <img class="img-thumbnail custom-image" :src="image.url" title='Selected Variant Image' alt='Selected Variant Image'/>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>


                                            <div class="col-md-2 offset-md-10 text-end" v-if="k === 0">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <a style="cursor: pointer;" class="btn btn-primary" v-b-tooltip.hover title="Copy values from previous variant" @click="copyFromPrevious(k)">
                                                        <i class="fa fa-copy"></i> {{ __('copy_previous') }}
                                                    </a>
                                                    <a style="cursor: pointer;" class="btn btn-primary" v-b-tooltip.hover title="Add variant of product" @click="addRow">
                                                        <i class="fa fa-plus-square"></i> {{ __('add_variant') }}
                                                    </a>
                                                </div>
                                            </div>
                                            <div class="col-md-2 offset-md-10 text-end" v-if="k !== 0">
                                                <a style="cursor: pointer;" class="btn btn-primary me-2" v-b-tooltip.hover title="Copy values from previous variant" @click="copyFromPrevious(k)">
                                                    <i class="fa fa-copy"></i> {{ __('copy_previous') }}
                                                </a>
                                                <a style="cursor: pointer;" class="btn btn-danger" v-b-tooltip.hover title="Remove variant of product" @click="remove(k)">
                                                    <i class="fa fa-times"></i> {{ __('remove_variant') }}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card" v-if="showProductSpecifications">
                            <div class="card-header">
                                <h4>{{ __('product_specifications') }}</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6" v-for="attr in attributes" :key="attr.id">
                                        <div class="form-group">
                                            <label>{{ attr.label }}</label>
                                            <template v-if="attr.type === 'string'">
                                                <input type="text" class="form-control" v-model="product_attributes[attr.id]" :placeholder="attr.label" />
                                            </template>
                                            <template v-else-if="attr.type === 'number'">
                                                <input type="text" inputmode="numeric" class="form-control" v-model="product_attributes[attr.id]" :placeholder="attr.label" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true)" />
                                            </template>
                                            <template v-else-if="attr.type === 'boolean'">
                                                <select class="form-control" v-model="product_attributes[attr.id]">
                                                    <option :value="true">Yes</option>
                                                    <option :value="false">No</option>
                                                </select>
                                            </template>
                                            <template v-else-if="attr.type === 'select'">
                                                <select class="form-control" v-model="product_attributes[attr.id]">
                                                    <option v-for="opt in attr.options" :key="opt" :value="opt">{{ opt }}</option>
                                                </select>
                                            </template>
                                            <template v-else-if="attr.type === 'multiselect'">
                                                <select class="form-control" v-model="product_attributes[attr.id]" multiple>
                                                    <option v-for="opt in attr.options" :key="opt" :value="opt">{{ opt }}</option>
                                                </select>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h4>{{__('product_settings')}}</h4>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <!--                                        <div class="col-md-6">
                                                                                 <div class="form-group">
                                                                              <label for="subcategory_id">Sub Category :</label>
                                                                                <select name="subcategory_id" id="subcategory_id" class="form-control">
                                                                                    <option value="">&#45;&#45;Select Sub Category&#45;&#45;</option>
                                                                                </select>
                                                                             </div>
                                                                            </div>-->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('product_type') }} </label>
                                            <select class="form-control form-select" v-model="product_type">
                                                <option value="">{{ __('select_type') }}</option>
                                                <option value="0">None</option>
                                                <option value="1">Veg</option>
                                                <option value="2">Non Veg</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('manufacturer') }} </label>
                                            <input type="text" class="form-control" v-model="manufacturer" :placeholder="__('enter_manufacturer')">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('made_in') }}</label>
                                            <multiselect v-model="made_in"
                                                         :options="countries"
                                                         :placeholder="__('select_and_search_country_name')"
                                                         label="name"
                                                         track-by="name" required>
                                                <template slot="singleLabel" slot-scope="props">
                                                            <span class="option__desc">
                                                                <span class="option__title">{{ props.option.name }}</span>
                                                            </span>
                                                </template>
                                                <template slot="option" slot-scope="props">
                                                    <div class="option__desc">
                                                        <!--                                                            <span class="option__small">
                                                                                                                        <img style="height: 25px; " class="option__image" :src="props.option.code" alt="Brand Logo">
                                                                                                                    </span>-->
                                                        <span class="option__title">{{ props.option.name }}</span>
                                                        <span class="option__small">[{{ props.option.code }}]</span>
                                                    </div>
                                                </template>
                                            </multiselect>

                                        </div>
                                    </div>
                                <!--                                    <hr>
                                                                    <div class="row offset-col-2">
                                                                        <div class="col-md-4">
                                                                            <label>Select Shipping Type :</label>
                                                                            <i class="text-danger">*</i>
                                                                        </div>
                                                                        <div class="col-md-4">
                                                                            <div class="col-md-06">
                                                                                <div class="form-group">
                                                                                    <select class="form-control form-select" v-model="shipping_type" required>
                                                                                        <option value="">Select Option</option>
                                                                                        <option value="0">Local Shipping</option>
                                                                                        <option value="1">Standard Shipping</option>
                                                                                    </select>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="row local">
                                                                        <div class="">
                                                                            <div class="col-md-4">
                                                                                <small>
                                                                                    <a href="javascript:void(0)" class="local_shipping_info" data-toggle="modal"
                                                                                       data-target="#exampleModal">
                                                                                        What is delivery places?
                                                                                    </a>
                                                                                </small>
                                                                                <div class="form-group">
                                                                                    <label>Delivery Places :</label><i
                                                                                    class="text-danger">*</i>
                                                                                    <select class="form-control form-select"
                                                                                            v-model="product_pincodes" required>
                                                                                        <option value="">Select Option</option>
                                                                                        <option value="included">Pincode Included</option>
                                                                                        <option value="excluded">Pincode Excluded</option>
                                                                                        <option value="all">Includes All</option>
                                                                                    </select>
                                                                                    <br>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-md-4 pincodes">
                                                                                <div class="form-group " style="margin-top: 18px;">
                                                                                    <label>Select Pincodes <small>( Ex : 100,205, 360)</small></label>
                                                                                    <select style="width: 520px;" v-model="pincode_ids_exc"
                                                                                            class="form-control form-select"
                                                                                            placeholder="Enter the pincode you want to allow delivery this product"
                                                                                            multiple="">

                                                                                    </select>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="row standard" v-if="shipping_type === 'standard'">
                                                                        <div class="">
                                                                            <div class="col-md-4 ">
                                                                                <small>
                                                                                    <a href="javascript:Void(0)" class="standard_shipping_info"
                                                                                       data-toggle="modal" data-target="#exampleModal">What is pickup places?</a>
                                                                                </small>
                                                                                <div class="form-group">
                                                                                    <label>Select Pickup Places :</label>
                                                                                    <i class="text-danger">*</i>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-md-4">
                                                                                <label id="shipping_error" class="text-danger"></label>
                                                                                <select name="pickup_location" v-model="sellers_pickup_locations"
                                                                                        class="form-control form-select">
                                                                                    <option class="defualt_select" value="">&#45;&#45; Select &#45;&#45;</option>
                                                                                </select>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <hr>-->

                                    <div class="col-md-6">
                                        <div class="row">
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label for="sku">{{ __('sku') }}</label>
                                                    <input type="text" class="form-control" :placeholder="__('enter_sku')" v-model="sku">
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label for="hsn_code">{{ __('hsn_code') }}</label>
                                                    <input type="text" class="form-control" :placeholder="__('enter_hsn_code')" v-model="hsn_code">
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label for="return_day">{{ __('fssai_lic_no') }}</label>
                                                    <input type="text" class="form-control" :placeholder="__('fssai_lic_no')" v-model="fssai_lic_no" @input="validateFSSAINumber">
                                                    <p style="color:red" v-if="validationMessage">{{ validationMessage }}</p>
                                                    <p style="color:green" v-else-if="isValid">FSSAI License Number is valid!</p>
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label for="self_life">{{ __('self_life') }}</label>
                                                    <input type="text" class="form-control" :placeholder="__('enter_self_life')" v-model="self_life">
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-3" id="return_day" v-if="return_status == 1">
                                                <div class="form-group">
                                                    <label for="return_day">{{ __('max_return_days') }} </label>
                                                    <input type="text" inputmode="numeric" step="any" min="0" class="form-control" :placeholder="__('number_of_days_to_return')" v-model="return_days" @keypress="filterNumericInput($event, false)" @input="filterNumericOnInput($event, false)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="row">
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label>{{ __('is_returnable') }}</label><br>
                                                    <b-form-radio-group
                                                        v-model="return_status"
                                                        :options="[
                                                                { text: ' No', 'value': 0 },
                                                                { text: ' Yes', 'value': 1 },
                                                            ]"
                                                        buttons
                                                        button-variant="outline-primary"
                                                        required
                                                    ></b-form-radio-group>
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label>{{ __('is_cancelable') }}</label><br>
                                                    <b-form-radio-group
                                                        v-model="cancelable_status"
                                                        :options="[
                                                                        { text: ' No', 'value': 0 },
                                                                        { text: ' Yes', 'value': 1 },
                                                                    ]"
                                                        buttons
                                                        button-variant="outline-primary"
                                                    ></b-form-radio-group>
                                                </div>
                                            </div>
                                            <div class="col-md-7" id="till-status" v-if="cancelable_status===1">
                                        <div class="form-group">
                                            <label for="till_status">{{ __('till_which_status') }} </label> <i class="text-danger">*</i>
                                            <br>
                                            <select id="till_status" class="form-control form-select" v-model="till_status">
                                                <option value="">{{ __('select_order_statue') }}</option>
                                                <option v-for="status in order_status" :value="status.id">{{ status.status }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>{{__('is_cod_allowed')}}</label><br>
                                                    <b-form-radio-group
                                                        v-model="cod_allowed_status"
                                                        :options="[
                                                                { text: ' No', 'value': 0 },
                                                                { text: ' Yes', 'value': 1 },
                                                            ]"
                                                        buttons
                                                        button-variant="outline-primary"
                                                    ></b-form-radio-group>
                                                </div>
                                            </div>
                                            <!--<div class="col-md-4">
                                                <div class="form-group">
                                                    <label>{{ __('tax_included_in_prices') }} </label><br>
                                                    <b-form-radio-group
                                                        v-model="tax_included_in_price"
                                                        :options="[
                                                                { text: ' No', 'value': 0 },
                                                                { text: ' Yes', 'value': 1 },
                                                            ]"
                                                        buttons
                                                        button-variant="outline-primary"
                                                    ></b-form-radio-group>
                                                </div>
                                            </div>-->
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>{{ __('total_allowed_quantity') }}  </label>
                                                    <input type="text" inputmode="numeric" min="0" class="form-control" v-model="max_allowed_quantity" @keypress="filterNumericInput($event, false)" @input="filterNumericOnInput($event, false)">
                                                    <span class="text text-primary">{{ __('keep_blank_if_no_such_limit') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>{{ __('delivery_charges') }}  </label>
                                                    <select class="form-control" v-model="delivery_option">
                                                        <option value="pay_by_yourself">Pay By Yourself (Recommended)</option>
                                                        <option value="add_delivery_charge">Add Delivery Charge</option>
                                                    </select>
                                                    <div v-if="delivery_option === 'add_delivery_charge'" class="mt-2">
                                                        <input type="text" inputmode="numeric" min="0" step="0.01" class="form-control" v-model="delivery_charges" placeholder="Enter delivery charge amount" @keypress="filterNumericInput($event, true)" @input="filterNumericOnInput($event, true)">
                                                        <span class="text text-primary">{{ __('keep_blank_if_no_delivery_charges') }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <template v-if="this.$roleSeller == login_user.role.name">
                                            <input type="hidden" v-model="is_approved">
                                           
                                        </template>
                                        <template v-else>
                                            <div class="form-group">
                                                <label class="control-label">{{ __('product_status') }}</label><br>
                                                <div id="status" class="btn-group">
                                                    <label class="btn btn-primary" data-toggle-class="btn-primary"
                                                           data-toggle-passive-class="btn-default">
                                                        <input type="radio" v-model="is_approved" value="1"> Approved
                                                    </label>
                                                    <label class="btn btn-danger" data-toggle-class="btn-danger"
                                                           data-toggle-passive-class="btn-default">
                                                        <input type="radio" v-model="is_approved" value="0">
                                                        Not-Approved
                                                    </label>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <b-button type="submit" @keydown.enter="saveRecord" variant="primary" :disabled="isLoading"> {{ __('save') }}
                                    <b-spinner v-if="isLoading" small label="Spinning"></b-spinner>
                                </b-button>
                                <button type="reset" class="btn btn-danger">{{ __('clear') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import Vue from 'vue';
// import InputTag from 'vue-input-tag';
import axios from "axios";
import Multiselect from 'vue-multiselect'
import Select2 from "v-select2-component";
import Editor from '@tinymce/tinymce-vue';
import Auth from '../../Auth.js';
export default {
    // register the component
     props: ['id', 'clone', 'record'],
    components: {  Multiselect,Select2, 'editor': Editor },
    data: function () {
        return {
            login_user: Auth.user,
            isLoading:false,
            sizes: [],
            materials: [],
            name: '',
            slug: '',
            seller_id: 0,
            tags: [],
            tag_ids: '',
            tagSuggestions: [],
            brand:null,
            warranty_id: '',
            accessories_warranty_id: '',
            warranty_description: '',
            warranties: [],
            tax_id: 0,
            type: 'packet',
            category_id: '',
            product_type: '',
            manufacturer: '',
            made_in: '',
            tag: '',
            fssai_lic_no: '',
            delivery_charges: 0,
            delivery_option: 'pay_by_yourself',
            self_life: '',

            return_status: 0,
            return_days: 0,
            cancelable_status: 0,
            till_status: "",
            cod_allowed_status: 0,
            max_allowed_quantity: 0,
            description: '',
            require_products_approval: 0,
            is_approved: 1,
            loose_stock: 0,
            loose_stock_unit_id: "",
            status: 1,
            is_unlimited_stock:0,
            tax_included_in_price:0,
            pincode_ids_exc: null,

            sellers: null,
            taxes: null,
            units: [],
            brands: [],
            countries: [],

            categories: null,
            order_status: null,

            inputs: [{'name': '','packet_status':'','packet_stock_unit_id':'','color_id':'' , 'size_id':'', 'material_id':'', 'pattern_id': '', 'packet_no_of_pics': '', 'packet_weight_in_grams': '', 'loose_no_of_pics': '', 'loose_weight_in_grams': '', 'packet_title': '', 'loose_title': '', 'packet_height': '', 'mattress_size': '', 'packet_flavour': '', 'loose_stock': 0, 'loose_stock_unit_id': '', 'loose_status': 1, 'seller_earning': '0.00'}],

            image: null,
            main_image_path:"",
            main_image_name:"",

            other_images: null,
            images:[],
            variantImages : {},
            categoryOptions: "<option value=\"\">--Select Category--</option>",
            deleteImageIds:[],
            loggedUser: Auth.user,
            validationMessage: '',
            isValid: '',
            input:[],
            mainImageerror: null,
            otherImageerror: null,
            variantImageerror: null,
            colors: [],
            sku: '',
            hsn_code: '',
            patterns: [],
            attributes: [],
            product_attributes: {}, // { attribute_id: value }
        }
    },
    computed: {
        isSellerRoute() {
        // Use this.$route to access the current route
        return this.$route.path.startsWith('/seller/');
        },
        tagsOptions() {
      return this.tags.length ? this.tags.map(tag => ({ id: tag.id, text: tag.name })) : [];
    },
    selectedTags() {
    return this.tags.filter(tag => this.tag_ids.includes(tag.id));
  },
    showProductSpecifications() {
      // Show specifications if category is selected AND there are attributes for this category
      return this.category_id && this.attributes && this.attributes.length > 0;
    },
   
        
    },
    
    watch: {
        category_id: {
            handler(newVal) {
                if (newVal) {
                    this.fetchAttributes(); // Fetch attributes for the selected category
                } else {
                    this.attributes = []; // Clear attributes when no category is selected
                }
            },
            immediate: true
        }
    },

    
    created: function () {
        this.id = this.$route.params.id;
        this.clone = this.$route.params.clone;
        this.getSizes();
        this.getMaterials();
        this.getSellers();
        this.getTaxes();
        this.getUnits();
        this.getBrands();
        this.getWarranties();
        this.getCountries();
        this.getTags();
        this.getOrderStatus();
        this.getColors();
        this.getPatterns();
        this.fetchAttributes();
        if(this.$roleSeller == this.login_user.role.name){
            this.seller_id = this.login_user.seller.id;
            this.getSeller();            
            this.getSellerCategories();    
        }
        if (this.id) {
            this.getProduct();
        }
    },
    methods: {
        createSlug(){
            if (this.name !== ""){
                this.slug = this.name.toLowerCase()
                    .replace(/[^\w ]+/g, '')
                    .replace(/ +/g, '-');
                
                // Also fill product title in variants
                this.inputs.forEach((input, index) => {
                    if (this.type === 'packet') {
                        this.$set(this.inputs[index], 'packet_title', this.name);
                    } else if (this.type === 'loose') {
                        this.$set(this.inputs[index], 'loose_title', this.name);
                    }
                });
            }
        },

        fetchTags(query) {
            if (query.length > 1) {
                axios.get(this.$apiUrl + '/products/tags', {
                params: { search: query }
                })
                .then(response => {
                this.tagSuggestions = response.data;
                })
                .catch(error => {
                console.error(error);
                });
            }
        },
        addRow() {
            if(this.type === 'packet') {
                this.inputs.push({'name': '','packet_status':'','packet_stock_unit_id':'','color_id':'', 'packet_no_of_pics': '', 'packet_weight_in_grams': '', 'packet_capacity': '', 'packet_dimensions': '', 'packet_title': '', 'packet_height': '', 'mattress_size': '', 'packet_flavour': '', 'seller_earning': '0.00'})
            }else{
                this.inputs.push({'name': '','color_id':'', 'loose_no_of_pics': '', 'loose_weight_in_grams': '', 'loose_capacity': '', 'loose_dimensions': '', 'loose_title': '', 'mattress_size': '', 'loose_stock': 0, 'loose_stock_unit_id': '', 'loose_status': 1, 'seller_earning': '0.00'})
            }
        },
        copyFromPrevious(index) {
            // Get the current variant to copy from
            const currentVariant = this.inputs[index];
            
            // Copy all relevant fields from current variant
            if (this.type === 'packet') {
                const newVariant = {
                    'id': '',
                    'name': '',
                    'packet_measurement': currentVariant.packet_measurement || '',
                    'packet_price': currentVariant.packet_price || 0,
                    'pd_type': currentVariant.pd_type || '',
                    'pack': currentVariant.pack || '',
                    'packet_discounted_price': currentVariant.packet_discounted_price || 0,
                    'packet_stock': currentVariant.packet_stock || 0,
                    'packet_stock_unit_id': currentVariant.packet_stock_unit_id || '',
                    'packet_status': currentVariant.packet_status || 1,
                    'color_id': currentVariant.color_id || '',
                    'size_id': currentVariant.size_id || '',
                    'material_id': currentVariant.material_id || '',
                    'pattern_id': currentVariant.pattern_id || '',
                    'mattress_size': currentVariant.mattress_size || '',
                    'packet_no_of_pics': currentVariant.packet_no_of_pics || '',
                    'packet_weight_in_grams': currentVariant.packet_weight_in_grams || '',
                    'packet_capacity': currentVariant.packet_capacity || '',
                    'packet_dimensions': currentVariant.packet_dimensions || '',
                    'packet_height': currentVariant.packet_height || '',
                    'packet_title': currentVariant.packet_title || '',
                    'packet_flavour': currentVariant.packet_flavour || '',
                    'images': currentVariant.images ? [...currentVariant.images] : [],
                    'seller_earning': '0.00'
                };
                
                // Add the new variant after the current one
                this.inputs.splice(index + 1, 0, newVariant);
            } else {
                const newVariant = {
                    'id': '',
                    'name': '',
                    'loose_measurement': currentVariant.loose_measurement || '',
                    'loose_price': currentVariant.loose_price || 0,
                    'loose_discounted_price': currentVariant.loose_discounted_price || 0,
                    'loose_stock': currentVariant.loose_stock || 0,
                    'loose_stock_unit_id': currentVariant.loose_stock_unit_id || '',
                    'loose_status': currentVariant.loose_status || 1,
                    'color_id': currentVariant.color_id || '',
                    'material_id': currentVariant.material_id || '',
                    'size_id': currentVariant.size_id || '',
                    'pattern_id': currentVariant.pattern_id || '',
                    'mattress_size': currentVariant.mattress_size || '',
                    'loose_no_of_pics': currentVariant.loose_no_of_pics || '',
                    'loose_weight_in_grams': currentVariant.loose_weight_in_grams || '',
                    'loose_capacity': currentVariant.loose_capacity || '',
                    'loose_dimensions': currentVariant.loose_dimensions || '',
                    'loose_title': currentVariant.loose_title || '',
                    'loose_images': currentVariant.loose_images ? [...currentVariant.loose_images] : [],
                    'images': currentVariant.images ? [...currentVariant.images] : [],
                    'seller_earning': '0.00'
                };
                
                // Add the new variant after the current one
                this.inputs.splice(index + 1, 0, newVariant);
            }
            
            // Calculate seller earnings for the new variant
            this.$nextTick(() => {
                const newVariantIndex = index + 1;
                if (this.inputs[newVariantIndex]) {
                    this.calculateSellerEarnings(this.inputs[newVariantIndex]);
                }
            });
        },
        remove(index) {
            let variant_id = (this.inputs[index].id)?this.inputs[index].id:"";
            if (this.id && variant_id !== ""){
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
                                this.inputs.splice(index, 1)
                                this.showSuccess(data.message)
                            });
                    }
                });
            } else{
                this.inputs.splice(index, 1)
            }
        },
      
        dropFile(event) {
            event.preventDefault();
            this.$refs.file_image.files = event.dataTransfer.files;
            this.fileImage(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },

        fileImage() {
            const file = this.$refs.file_image.files[0];
      
            // Reset previous error message
            this.mainImageerror = null;

            // Check if a file was selected
            if (!file) return;

            // Perform image validation
            const validTypes = ["image/jpeg", "image/png", "image/jpg", "image/gif", "image/webp"];
            if (!validTypes.includes(file.type)) {
                this.mainImageerror = "Invalid file type. Please upload a JPEG, PNG, JPG,  GIF or WEBP image.";
                this.main_image_path ="";
                this.main_image_name = "";
                return;
            }

            const maxSize = 2 * 1024 * 1024; // 2MB
            if (file.size > maxSize) {
                this.mainImageerror = "File size exceeds the maximum allowed limit (2MB).";
                this.main_image_path = "";
                this.main_image_name = "";
                return;
            }

            // Create a URL for the uploaded image and display it
            this.imageUrl = URL.createObjectURL(file);
            this.image = this.$refs.file_image.files[0];
            this.main_image_path = URL.createObjectURL(this.image);
            this.main_image_name = this.image.name;
        },
        dropFileOtherImage(event){
            event.preventDefault();
            this.$refs.file_other_images.files = event.dataTransfer.files;
            this.otherImage(); // Trigger the onChange event manually
            // Clean up
            event.currentTarget.classList.add('bg-gray-100');
            event.currentTarget.classList.remove('bg-green-300');
        },
        removeOtherImage(index){
            this.images.splice(index, 1);
        },

        otherImage() {
            this.images = [];
            const files = this.$refs.file_other_images.files;

            for (let i = 0; i < files.length; i++) {
                const file = files[i];

                // Check if the file is an image (you can extend the list of allowed file types)
                if (!file.type.startsWith('image/')) {
                    this.otherImageerror = "Invalid file type. Please upload a JPEG, PNG, JPG,  GIF or WEBP image.";
                    file = "";
                }else{
                    let image = {};
                    image.url = URL.createObjectURL(file);
                    image.name = file.name;
                    this.images.push(image);
                }

                
                
            }
        },

        variantImagesChanges(index) {
            let tempImages = [];
            Vue.set(this.variantImages, index, []);

            if (this.type === 'packet') {
                const validExtensions = ['jpg', 'jpeg', 'png', 'gif']; // Add more valid extensions as needed
                const maxSizeInBytes = 5 * 1024 * 1024; // 5 MB (adjust the size limit as needed)

                for (var i = 0; i < this.$refs['packet_variant_images_' + index][0].files.length; i++) {
                let image = {};
                let file = this.$refs['packet_variant_images_' + index][0].files[i];
                let extension = file.name.split('.').pop().toLowerCase();

                // Check if the file extension is valid
                if (!validExtensions.includes(extension)) {
                    this.variantImageerror = "Invalid file type. Please upload a JPEG, PNG, JPG,  GIF or WEBP image.";
                    return; // Skip this file and proceed to the next one
                }

                // Check if the file size is within the allowed limit
                if (file.size > maxSizeInBytes) {
                    this.variantImageerror = "File size exceeds the limit of 5 MB.";
                    return; // Skip this file and proceed to the next one
                }

                image.url = URL.createObjectURL(file);
                image.name = file.name;
                tempImages.push(image);
                Vue.set(this.variantImages, index, tempImages);
                }
            } else {
                for (var i = 0; i < this.$refs['loose_variant_images_' + index][0].files.length; i++) {
                let image = {};
                let file = this.$refs['loose_variant_images_' + index][0].files[i];
                image.url = URL.createObjectURL(file);
                image.name = file.name;
                tempImages.push(image);
                Vue.set(this.variantImages, index, tempImages);
                }
            }
        },

        getSellerCategories(){
            if (this.seller_id !== 0 && this.seller_id !== ""){
                this.isLoading = true;
                let param = {
                    "seller_id": this.seller_id
                }
                axios.get(this.$apiUrl + '/categories/seller_categories',{
                    params: param
                }).then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    //this.categories = data.data
                    this.categoryOptions = `<option value="">--Select Category--</option>` + data
                });
            }
        },
        


        getSeller(){
            if (this.seller_id !== 0 && this.seller_id !== "" && !this.id ){
                this.isLoading = true;
                let param = {
                    "seller_id": this.seller_id
                }
                axios.get(this.$apiUrl + '/sellers/edit/'+this.seller_id,{
                    params: param
                }).then((response) => {
                    this.isLoading = false,
                    this.require_products_approval = response.data.data.require_products_approval;
                    this.is_approved= this.require_products_approval == 0 ? 1 : 0;
                });
            }
        },
        getCategories() {
            this.isLoading = true
            //axios.get(this.$apiUrl + '/categories')
            axios.get(this.$apiUrl + '/categories/options')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    //this.categories = data.data
                    this.categoryOptions = `<option value="">--Select Category--</option>` + data
                    
                });
        },
        getSellers() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/sellers?filterStatus=1&perPage=1000&page=1') 
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.sellers = data.data
                });
        },
        getTaxes() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/products/taxes')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.taxes = data.data
                });
        },
        getUnits() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/units/get')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.units = data.data
                });
        },
        getBrands() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/products/brands/get')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.brands = data.data
                });
        },
        getWarranties() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/products/warranties/get', {
                params: {
                    limit: 1000
                }
            })
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    if (data.status === 1) {
                        this.warranties = data.data;
                    }
                })
                .catch((error) => {
                    this.isLoading = false
                    console.error('Error loading warranties:', error);
                });
        },
        getCountries() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/countries/active')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.countries = data.data
                });
        },
        getTags() {
            this.isLoading = true
            axios.get(this.$apiUrl + '/products/tags')
                .then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    this.tags = data.data
                });
        },

        getOrderStatus() {
            this.isLoading = true
                axios.get(this.$apiUrl + '/order_statuses').then((response) => {
                    this.isLoading = false
                    let data = response.data;
                    const statusesToRemoveIds = [6, 7, 8];
                    this.order_status = data.data.filter(status => !statusesToRemoveIds.includes(status.id));
                });
        },
        validateFSSAINumber() {
            const fssaiRegex = /^[0-9]{14}$/;

            if (fssaiRegex.test(this.fssai_lic_no)) {
                this.validationMessage = '';
                 this.isValid = true;
            } else {
                this.validationMessage = 'Invalid FSSAI Number.';
                 this.isValid = false;
            }
        },
        validateDiscountedPrice(input) {
            const discountedPrice = parseFloat(input.packet_discounted_price) || 0;
            const actualPrice = parseFloat(input.packet_price) || 0;
            
            // Clear previous error
            input.validationErrorDiscountedPrice = null;
            
            // Validate if discounted price is provided but actual price is not
            if (discountedPrice > 0 && actualPrice <= 0) {
                input.validationErrorDiscountedPrice = "Please enter Actual Price before setting Discounted Price";
                return;
            }
            
            // Only validate if both prices are provided
            if (discountedPrice > 0 && actualPrice > 0) {
                if (discountedPrice > actualPrice) {
                    input.validationErrorDiscountedPrice = "Discounted Price must be less than or equal to Actual Price";
                }
            }
        },
        validateDiscountedPriceLoose(input) {
            const discountedPrice = parseFloat(input.loose_discounted_price) || 0;
            const actualPrice = parseFloat(input.loose_price) || 0;
            
            // Clear previous error
            input.validationErrorDiscountedPrice = null;
            
            // Validate if discounted price is provided but actual price is not
            if (discountedPrice > 0 && actualPrice <= 0) {
                input.validationErrorDiscountedPrice = "Please enter Actual Price before setting Discounted Price";
                return;
            }
            
            // Only validate if both prices are provided
            if (discountedPrice > 0 && actualPrice > 0) {
                if (discountedPrice > actualPrice) {
                    input.validationErrorDiscountedPrice = "Discounted Price must be less than or equal to Actual Price";
                }
            }
        },
        validateSize(input) {
            if (!input.size_id || !input.size_id.id) {
                input.sizeValidationError = "Size is required";
                return false;
            } else {
                input.sizeValidationError = "";
                return true;
            }
        },
        clearSizeValidation(input) {
            if (input.size_id && input.size_id.id) {
                input.sizeValidationError = "";
            }
        },
        clearPriceValidation(input) {
            if (input.validationErrorDiscountedPrice) {
                input.validationErrorDiscountedPrice = null;
            }
        },
        getProduct() {
            this.isLoading = true;

            // First load the brands and materials
            Promise.all([
                axios.get(this.$apiUrl + '/products/brands'),
                axios.get(this.$apiUrl + '/products/materials')
            ]).then(([brandsResponse, materialsResponse]) => {
                if (brandsResponse.data.status === 1) {
                    this.brands = brandsResponse.data.data;
                }
                if (materialsResponse.data.status === 1) {
                    this.materials = materialsResponse.data.data;
                }

                // Then load the product data
                return axios.get(this.$apiUrl + '/products/edit/' + this.id);
            }).then((response) => {
                let data = response.data;
                if (data.status === 1) {
                    this.record = data.data;

                    //Fill Data
                    this.name = this.record.name;
                    this.slug = this.record.slug;
                    this.seller_id = this.record.seller_id;
                    this.getSellerCategories();
                    this.getSeller();

                    this.tag_ids = this.record.tags.map(item => item.id);

                    this.tax_id = this.record.tax_id;

                    // Now set the brand after brands are loaded
                    this.brand = this.brands.find((item) => {
                        return item.id === this.record.brand_id;
                    });

                    this.type = this.record.type;
                    this.category_id = this.record.category_id;
                    this.product_type = this.record.indicator ?? "";
                    this.manufacturer = this.record.manufacturer;

                    this.made_in = this.countries.find((item) => {
                        return item.id == this.record.made_in;
                    });

                    this.tax_included_in_price = this.record.tax_included_in_price;
                    this.return_status = this.record.return_status;
                    this.return_days = this.record.return_days;
                    this.cancelable_status = this.record.cancelable_status;
                    this.warranty_id = this.record?.warranty_id;
                    this.accessories_warranty_id = this.record?.accessories_warranty_id;
                    this.warranty_description = this.record?.warranty_description || '';
                    this.till_status = this.record.till_status;
                    this.cod_allowed_status = this.record.cod_allowed;
                    this.max_allowed_quantity = this.record.total_allowed_quantity;
                    this.description = this.record.description;
                    this.is_approved = this.record.is_approved;
                    this.status = this.record.status;
                    this.is_unlimited_stock = this.record.is_unlimited_stock;
                    this.main_image_path = this.$storageUrl + this.record.image;
                    this.other_images = this.record.images;
                    this.fssai_lic_no = this.record.fssai_lic_no;
                    this.image = this.record.image;
                    this.sku = this.record.sku;
                    this.hsn_code = this.record.hsn_code;
                    this.self_life = this.record.self_life || '';
                    this.delivery_charges = this.record.delivery_charges || 0;
                    this.delivery_option = this.record.delivery_charges > 0 ? 'add_delivery_charge' : 'pay_by_yourself';
                    this.no_of_pics = this.record.no_of_pics || 0;
                    this.weight_in_grams = this.record.weight_in_grams || 0;

                    // Load existing product specifications
                    if (this.record.specifications && this.record.specifications.length > 0) {
                        this.product_attributes = {};
                        this.record.specifications.forEach(spec => {
                            if (spec.attribute && spec.value) {
                                // Parse JSON values for multiselect
                                if (spec.attribute.type === 'multiselect' || spec.attribute.type === 'select') {
                                    try {
                                        const parsedValue = JSON.parse(spec.value);
                                        this.product_attributes[spec.attribute_id] = parsedValue;
                                    } catch (e) {
                                        this.product_attributes[spec.attribute_id] = spec.value;
                                    }
                                } else {
                                    this.product_attributes[spec.attribute_id] = spec.value;
                                }
                            }
                        });
                    }

                    let vm = this;
                    if (this.type == 'packet') {
                        this.inputs = [];
                        this.record.variants.forEach(function (item) {
                            var variantData = {
                                'id': (item.id) ? item.id : "",
                                'packet_measurement': item.measurement || '',
                                'packet_custom_title': item.custom_title || '',
                                'packet_price': item.price || 0,
                                'packet_discounted_price': item.discounted_price || 0,
                                'packet_stock': item.stock || 0,
                                // 'packet_stock_unit_id': item.stock_unit_id ? { id: item.stock_unit_id } : '',
                                'packet_stock_unit_id': vm.units.find(u => u.id === item.stock_unit_id) || '',
                                'packet_status': item.status || 1,
                                'packet_images': item.images || [],
                                'color_id': vm.colors.find(c => c.id === item.color_id) || '',
                                'size_id': vm.sizes.find(s => s.id === item.size_id) || '',
                                'material_id': vm.materials.find(m => m.id === item.material) || '',
                                'mattress_size': item.mattress_size || '',
                                'pack': item.pack || '',
                                'pd_type': item.pd_type || '',
                                'images': item.images || [],
                                'pattern_id': vm.patterns.find(p => p.id === item.pattern_id) || '',
                                'packet_no_of_pics': item.no_of_pics || '',
                                'packet_weight_in_grams': item.weight_in_grams || '',
                                'packet_capacity': item.capacity || '',
                                'packet_dimensions': item.dimensions || '',
                                'packet_height': item.height || '',
                                'packet_title': item.title || '',
                                'packet_flavour': item.flavour || '',
                                'seller_earning': '0.00'
                            };
                            vm.inputs.push(variantData);
                        });
                        
                        // Calculate seller earnings for all loaded variants
                        this.$nextTick(() => {
                            this.inputs.forEach(input => {
                                this.calculateSellerEarnings(input);
                            });
                        });
                    }

                    if (this.type == 'loose') {
                        let loose_stock = 0;
                        let loose_stock_unit_id = 0;
                        let status = 0;

                        this.inputs = [];
                        this.record.variants.forEach(function (item) {
                            var variantData = {
                                'id': (item.id) ? item.id : "",
                                'loose_measurement': item.measurement || '',
                                'loose_custom_title': item.custom_title || '',
                                'loose_price': item.price || 0,
                                'loose_discounted_price': item.discounted_price || 0,
                                'loose_stock': item.stock || 0,
                                // 'loose_stock_unit_id': item.stock_unit_id ? { id: item.stock_unit_id } : '',
                                'loose_stock_unit_id': vm.units.find(u => u.id === item.stock_unit_id) || '',
                                'loose_status': item.status || 1,
                                'loose_images': item.images || [],
                                'color_id': vm.colors.find(c => c.id === item.color_id) || '',
                                'size_id': vm.sizes.find(s => s.id === item.size_id) || '',
                                'material_id': vm.materials.find(m => m.id === item.material) || '',
                                'mattress_size': item.mattress_size || '',
                                'pack': item.pack || '',
                                'pd_type': item.pd_type || '',
                                'images': item.images || [],
                                'pattern_id': vm.patterns.find(p => p.id === item.pattern_id) || '',
                                'loose_no_of_pics': item.no_of_pics || '',
                                'loose_weight_in_grams': item.weight_in_grams || '',
                                'loose_capacity': item.capacity || '',
                                'loose_dimensions': item.dimensions || '',
                                'loose_title': item.title || '',
                                'seller_earning': '0.00'
                            };
                            vm.inputs.push(variantData);
                            loose_stock = item.stock;
                            loose_stock_unit_id = item.stock_unit_id;
                            status = item.status;
                        });
                        this.loose_stock = loose_stock;
                        this.loose_stock_unit_id = loose_stock_unit_id;
                        this.status = status;
                        
                        // Calculate seller earnings for all loaded variants
                        this.$nextTick(() => {
                            this.inputs.forEach(input => {
                                this.calculateSellerEarnings(input);
                            });
                        });
                    }
                } else {
                    this.showError(data.message);
                    setTimeout(() => {
                        this.$router.back();
                    }, 100000);
                }
                this.isLoading = false;
            }).catch(error => {
                this.isLoading = false;
                if (error.request.statusText) {
                    this.showError(error.request.statusText);
                } else if (error.message) {
                    this.showError(error.message);
                } else {
                    this.showError("Something went wrong!");
                }
            });
        },

        saveRecord: function () {
            // Validate size for all inputs
            let isValid = true;
            for (let i = 0; i < this.inputs.length; i++) {
                if (!this.validateSize(this.inputs[i])) {
                    isValid = false;
                }
            }
            
            // Validate prices for all inputs
            for (let i = 0; i < this.inputs.length; i++) {
                if (this.type === 'packet') {
                    this.validateDiscountedPrice(this.inputs[i]);
                } else {
                    this.validateDiscountedPriceLoose(this.inputs[i]);
                }
                
                if (this.inputs[i].validationErrorDiscountedPrice) {
                    isValid = false;
                }
            }
            
            if (!isValid) {
                this.isLoading = false;
                this.showError("Please fix validation errors before saving");
                return;
            }
            
            this.isLoading = true;
            let vm = this;
            let formData = new FormData();
            if (this.id) {
                formData.append('id', this.id);
                formData.append('deleteImageIds', JSON.stringify(this.deleteImageIds));
            }
            formData.append('name', this.name);
            formData.append('slug', this.slug);
            formData.append('seller_id', this.seller_id);
            formData.append('tag_ids', this.tag_ids);
            formData.append('tax_id', this.tax_id);
            formData.append('brand_id', this.brand ? this.brand.id : 0);
            formData.append('description', this.description);
            formData.append('type', this.type);
            formData.append('is_unlimited_stock', this.is_unlimited_stock);
            formData.append('fssai_lic_no', this.fssai_lic_no);
            formData.append('warranty_id', this.warranty_id);
            formData.append('accessories_warranty_id', this.accessories_warranty_id);
            formData.append('warranty_description', this.warranty_description ? this.warranty_description : '');
            /*packet*/
            if (this.type === 'packet') {
                for (let i = 0; i < this.inputs.length; i++) {
                    formData.append('variant_id[]', (this.inputs[i].id)?this.inputs[i].id:"");
                    formData.append('packet_measurement[]', this.inputs[i].packet_measurement);
                    formData.append('packet_title[]', this.inputs[i].packet_title || '');
                    formData.append('packet_price[]', (this.inputs[i].packet_price != undefined) ? this.inputs[i].packet_price : 0);
                    formData.append('packet_discounted_price[]', (this.inputs[i].packet_discounted_price != undefined) ? this.inputs[i].packet_discounted_price : 0);
                    formData.append('packet_stock[]', (this.inputs[i].packet_stock != undefined) ? this.inputs[i].packet_stock : 0);
                    formData.append('packet_stock_unit_id[]', (this.inputs[i].packet_stock_unit_id && this.inputs[i].packet_stock_unit_id.id) ? this.inputs[i].packet_stock_unit_id.id : 0);
                    formData.append('packet_status[]', this.inputs[i].packet_status);
                    formData.append('color_id[]', (this.inputs[i].color_id && this.inputs[i].color_id.id) ? this.inputs[i].color_id.id : '');
                    formData.append('size_id[]', (this.inputs[i].size_id && this.inputs[i].size_id.id) ? this.inputs[i].size_id.id : '');
                    formData.append('material_id[]', (this.inputs[i].material_id && this.inputs[i].material_id.id) ? this.inputs[i].material_id.id : '');
                    formData.append('mattress_size[]', this.inputs[i].mattress_size || '');
                    formData.append('pack[]', this.inputs[i].pack || '');
                    formData.append('pd_type[]', this.inputs[i].pd_type || '');
                    formData.append('pattern_id[]', (this.inputs[i].pattern_id && this.inputs[i].pattern_id.id) ? this.inputs[i].pattern_id.id : '');
                    formData.append('packet_no_of_pics[]', this.inputs[i].packet_no_of_pics || '');
                    formData.append('packet_weight_in_grams[]', this.inputs[i].packet_weight_in_grams || '');
                    formData.append('packet_capacity[]', this.inputs[i].packet_capacity || '');
                    formData.append('packet_dimensions[]', this.inputs[i].packet_dimensions || '');
                    formData.append('packet_height[]', this.inputs[i].packet_height || '');
                    formData.append('packet_flavour[]', this.inputs[i].packet_flavour || '');

                    for (var j = 0; j < this.$refs['packet_variant_images_' + i][0].files.length; j++) {
                        let file = this.$refs['packet_variant_images_' + i][0].files[j];
                        formData.append('packet_variant_images_' + i + '[]', file);
                    }
                }
            }

            /*loose*/
            if (this.type === 'loose') {
                for (let i = 0; i < this.inputs.length; i++) {
                    formData.append('variant_id[]', (this.inputs[i].id)?this.inputs[i].id:"");
                    formData.append('loose_measurement[]', this.inputs[i].loose_measurement);
                    formData.append('loose_title[]', this.inputs[i].loose_title || '');
                    formData.append('loose_price[]', (this.inputs[i].loose_price != undefined) ? this.inputs[i].loose_price : 0);
                    formData.append('loose_discounted_price[]', (this.inputs[i].loose_discounted_price != undefined) ? this.inputs[i].loose_discounted_price : 0);
                    formData.append('loose_stock[]', (this.inputs[i].loose_stock != undefined) ? this.inputs[i].loose_stock : 0);
                    formData.append('loose_stock_unit_id[]', (this.inputs[i].loose_stock_unit_id && this.inputs[i].loose_stock_unit_id.id) ? this.inputs[i].loose_stock_unit_id.id : (this.inputs[i].loose_stock_unit_id || 0));
                    formData.append('loose_status[]', (this.inputs[i].loose_status != undefined) ? this.inputs[i].loose_status : 1);
                    formData.append('color_id[]', (this.inputs[i].color_id && this.inputs[i].color_id.id) ? this.inputs[i].color_id.id : '');
                    formData.append('size_id[]', (this.inputs[i].size_id && this.inputs[i].size_id.id) ? this.inputs[i].size_id.id : '');
                    formData.append('material_id[]', (this.inputs[i].material_id && this.inputs[i].material_id.id) ? this.inputs[i].material_id.id : '');
                    formData.append('pattern_id[]', (this.inputs[i].pattern_id && this.inputs[i].pattern_id.id) ? this.inputs[i].pattern_id.id : '');
                    formData.append('loose_no_of_pics[]', this.inputs[i].loose_no_of_pics || '');
                    formData.append('loose_weight_in_grams[]', this.inputs[i].loose_weight_in_grams || '');
                    formData.append('loose_capacity[]', this.inputs[i].loose_capacity || '');
                    formData.append('loose_dimensions[]', this.inputs[i].loose_dimensions || '');
                    formData.append('mattress_size[]', this.inputs[i].mattress_size || '');
                }
            }

            formData.append('category_id', this.category_id);
            formData.append('product_type', this.product_type);
            formData.append('manufacturer', this.manufacturer);

            formData.append('made_in', this.made_in ? this.made_in.id : 0);

            formData.append('shipping_type', this.shipping_type);

            formData.append('pincode_ids_exc', this.pincode_ids_exc);

            formData.append('return_status', this.return_status);
            formData.append('return_days', this.return_days);
            formData.append('cancelable_status', this.cancelable_status);
            formData.append('till_status', this.till_status);
            formData.append('cod_allowed_status', this.cod_allowed_status);
            formData.append('max_allowed_quantity', this.max_allowed_quantity);
            // Handle delivery option and charges
            formData.append('delivery_option', this.delivery_option);
            const finalDeliveryCharges = this.delivery_option === 'pay_by_yourself' ? 0 : (this.delivery_charges || 0);
            formData.append('delivery_charges', finalDeliveryCharges);

            formData.append('is_approved', this.is_approved);
            formData.append('tax_included_in_price', this.tax_included_in_price);
            formData.append('image', this.image);
            formData.append('sku', this.sku);
            formData.append('hsn_code', this.hsn_code);
            formData.append('self_life', this.self_life);
            formData.append('no_of_pics', this.no_of_pics);
            formData.append('weight_in_grams', this.weight_in_grams);
            
            // Add product specifications
            if (this.product_attributes && Object.keys(this.product_attributes).length > 0) {
                formData.append('product_attributes', JSON.stringify(this.product_attributes));
            }
            
            // Other Images 
            for (var i = 0; i < this.$refs.file_other_images.files.length; i++) {
                let file = this.$refs.file_other_images.files[i];
                formData.append('other_images[]', file);
            }

            let url = this.$apiUrl + '/products/save';
            if (this.clone) {
           
                url = this.$apiUrl + '/products/save';
            }else if (this.id) {
                url = this.$apiUrl + '/products/update'; 
            }

            axios.post(url, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(res => {
                let data = res.data;

                if (data.status === 1) {
                    //this.showSuccess(data.message);
                    this.showMessage("success", data.message);
                    setTimeout(
                        function () {
                            vm.$swal.close();
                            vm.isLoading = false;
                            if(vm.loggedUser?.role?.name==="Seller"){
                                vm.$router.push({path: '/seller/manage_products'});
                            }else{
                                vm.$router.push({path: '/manage_products'});
                            }

                            //vm.$router.push({path: '/manage_products'});

                        }, 2000);
                } else {
                    vm.showError(data.message);
                    vm.isLoading = false;
                }
            }).catch(error => {
                vm.isLoading = false;
                this.showError("Something went wrong!");
            });
        },
        deleteImage(index, id, productImage, key = ""){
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
                    this.deleteImageIds.push(id);
                    if(productImage){
                        this.other_images.splice(index, 1);
                    }else{
                        if(this.type === 'packet' ){
                            this.inputs[key].images.splice(index, 1);
                        }else{
                            this.inputs[key].loose_images.splice(index, 1);
                        }
                    }
                }
            });
        },
        changeUnits: function () {
        },
        getColors() {
            this.isLoading = true;
            axios.get(this.$apiUrl + '/products/colors', {
                params: {
                    per_page: 100000 // Request a large number of records
                }
            })
            .then((response) => {
                this.isLoading = false;
                let data = response.data;
                if (data.status === 1) {
                    this.colors = data.data || [];
                    console.log('Colors loaded:', this.colors.length);
                    // Debug: Log first color to see its structure
                    if (this.colors.length > 0) {
                        console.log('Sample color object:', this.colors[0]);
                        console.log('Color code field:', this.colors[0].color_code);
                    }
                } else {
                    console.error('Failed to load colors:', data.message);
                    this.colors = [];
                }
            })
            .catch(error => {
                this.isLoading = false;
                console.error('Error loading colors:', error);
                this.colors = [];
            });
        },
        getSizes() {
            axios.get(this.$apiUrl + '/products/sizes', {
                params: {
                    per_page: 100000 // Request a large number of records
                }
            })
            .then((response) => {
                let data = response.data;
                if (data.status === 1) {
                    this.sizes = data.data;
                }
            })
            .catch(error => {
                console.error(error);
            });
        },
        getMaterials() {
            axios.get(this.$apiUrl + '/products/materials', {
                params: {
                    per_page: 100000 // Request a large number of records
                }
            })
            .then((response) => {
                let data = response.data;
                if (data.status === 1) {
                    this.materials = data.data;
                }
            })
            .catch(error => {
                console.error(error);
            });
        },
        getPatterns() {
            axios.get(this.$apiUrl + '/products/patterns', {
                params: {
                    per_page: 100000 // Request a large number of records
                }
            })
            .then((response) => {
                let data = response.data;
                if (data.status === 1) {
                    this.patterns = data.data;
                }
            })
            .catch(error => {
                console.error(error);
            });
        },
        colorLabel(color) {
            return `${color.name}`;
        },
        parseColorCode(colorCode) {
            if (!colorCode || colorCode.trim() === '') {
                return [];
            }
            
            // If it's a JSON string array, parse it
            if (typeof colorCode === 'string' && colorCode.startsWith('[')) {
                try {
                    const parsed = JSON.parse(colorCode);
                    if (Array.isArray(parsed)) {
                        return parsed;
                    }
                } catch (e) {
                    console.warn('Failed to parse color_code JSON:', colorCode);
                }
            }
            
            // If it's already an array, return it
            if (Array.isArray(colorCode)) {
                return colorCode;
            }
            
            // If it's a single hex color string, return as array
            if (colorCode.startsWith('#')) {
                return [colorCode];
            }
            
            // If it's a hex code without #, add it
            if (/^[0-9A-Fa-f]{6}$/.test(colorCode)) {
                return ['#' + colorCode];
            }
            
            // If it's a 3-digit hex, expand it
            if (/^[0-9A-Fa-f]{3}$/.test(colorCode)) {
                return ['#' + colorCode.split('').map(c => c + c).join('')];
            }
            
            return [];
        },
        getColorArray(color) {
            if (!color) {
                return ['#000000']; // Default black if color is null/undefined
            }
            
            // Try different possible field names
            let colorCode = color.color_code || color.color || color.hex_code || color.code || '';
            
            // Parse the color code (handles JSON string arrays)
            const colorArray = this.parseColorCode(colorCode);
            
            if (colorArray.length === 0) {
                return ['#cccccc']; // Default light gray if no color code
            }
            
            // Return all colors
            return colorArray;
        },
        getColorCode(color) {
            const colorArray = this.getColorArray(color);
            // Return the first color
            return colorArray[0];
        },
        getColorTextStyle(color) {
            if (!color) {
                return { color: '#000000' };
            }
            
            // Get color code and parse it
            let colorCode = color.color_code || color.color || color.hex_code || color.code || '';
            const colorArray = this.parseColorCode(colorCode);
            
            // If multiple colors in array, create gradient
            if (colorArray.length > 1) {
                // Create gradient from the actual colors in the array
                const gradientColors = colorArray.map((c, index) => {
                    const percentage = (index / (colorArray.length - 1)) * 100;
                    return c + ' ' + percentage + '%';
                }).join(', ');
                
                return {
                    background: 'linear-gradient(90deg, ' + gradientColors + ')',
                    WebkitBackgroundClip: 'text',
                    WebkitTextFillColor: 'transparent',
                    backgroundClip: 'text',
                    fontWeight: 'bold',
                    display: 'inline-block'
                };
            }
            
            // For single color, use the color code as text color
            const singleColor = colorArray.length > 0 ? colorArray[0] : this.getColorCode(color);
            return {
                color: singleColor,
                fontWeight: '500'
            };
        },
        sizeLabel(size) {
            return `${size.name}`;
        },
        materialLabel(material) {
            return `${material.name}`;
        },
        patternLabel(pattern) {
            return `${pattern.name}`;
        },
        unitLabel(unit) {
            return `${unit.short_code}`;
        },
        addInput() {
            const newInput = {
                'id': "",
                'packet_measurement': "",
                'packet_price': "",
                'discounted_price': "",
                'packet_stock': "",
                'packet_stock_unit_id': "",
                'packet_status': 1,
                'color_id': "",
                'size_id': "",
                'material_id': "",
                'pattern_id': "",
                'mattress_size': "",
                'images': [],
                'validationErrorDiscountedPrice': "",
                'sizeValidationError': "",
                'packet_no_of_pics': "",
                'packet_weight_in_grams': "",
                'loose_no_of_pics': "",
                'loose_weight_in_grams': "",
                'packet_title': "",
                'loose_title': "",
                'packet_height': "",
                'mattress_size': "",
                'seller_earning': '0.00'
            };
            this.inputs.push(newInput);
        },
        fetchAttributes() {
            // Only fetch attributes if a category is selected
            if (!this.category_id) {
                this.attributes = [];
                return;
            }
            
            axios.get(this.$apiUrl + '/products/attributes')
              .then(res => {
                if (res.data && res.data.data) {
                  // Filter attributes by selected category
                  const categoryId = parseInt(this.category_id);
                  const filteredAttributes = res.data.data.filter(attr => {
                    if (!attr.category_ids) return false;
                    
                    // Parse comma-separated category IDs
                    const categoryIds = attr.category_ids.split(',').map(id => parseInt(id.trim())).filter(id => !isNaN(id));
                    
                    // Check if the selected category is in the attribute's category list
                    return categoryIds.includes(categoryId);
                  });
                  
                  // Parse options for each filtered attribute
                  this.attributes = filteredAttributes.map(attr => {
                    if (typeof attr.options === 'string' && attr.options) {
                      try {
                        attr.options = JSON.parse(attr.options);
                      } catch (e) {
                        attr.options = [];
                      }
                    }
                    return attr;
                  });
                }
              });
        },
        calculateSellerEarnings(input) {
            // Don't calculate if seller_id is not set or amount is not valid
            if (!this.seller_id || this.seller_id == 0) {
                Vue.set(input, 'seller_earning', '0.00');
                return;
            }

            // Determine the price to use based on variant type
            let amount = 0;
            if (this.type === 'packet') {
                // Use discounted price if available, otherwise use regular price
                amount = parseFloat(input.packet_discounted_price) || parseFloat(input.packet_price) || 0;
            } else {
                // Use discounted price if available, otherwise use regular price
                amount = parseFloat(input.loose_discounted_price) || parseFloat(input.loose_price) || 0;
            }

            // Don't make API call if amount is 0
            if (amount <= 0) {
                Vue.set(input, 'seller_earning', '0.00');
                return;
            }

            // Make API call to calculate seller earnings
            axios.post(this.$apiUrl + '/products/calculate_seller_earnings', {
                amount: amount,
                seller_id: this.seller_id
            })
            .then(response => {
                if (response.data.status === 1) {
                    // Check both data and message objects for the response
                    const responseData = response.data.data || response.data.message;
                    if (responseData && responseData.final_amount_seller_gets) {
                        Vue.set(input, 'seller_earning', parseFloat(responseData.final_amount_seller_gets).toFixed(2));
                    }
                }
            })
            .catch(error => {
                console.error('Error calculating seller earnings:', error);
                Vue.set(input, 'seller_earning', '0.00');
            });
        },
        filterNumericInput(event, allowDecimal = true) {
            // Filter input to only allow numbers (and decimal if allowed)
            const char = String.fromCharCode(event.which);
            if (allowDecimal) {
                if (!/[0-9.]/.test(char)) {
                    event.preventDefault();
                } else if (char === '.' && event.target.value.indexOf('.') !== -1) {
                    // Prevent multiple decimal points
                    event.preventDefault();
                }
            } else {
                if (!/[0-9]/.test(char)) {
                    event.preventDefault();
                }
            }
        },
        filterNumericOnInput(event, allowDecimal = true) {
            // Handle paste and other input methods
            let value = event.target.value;
            const originalValue = value;
            if (allowDecimal) {
                value = value.replace(/[^0-9.]/g, '');
                // Ensure only one decimal point
                const parts = value.split('.');
                if (parts.length > 2) {
                    value = parts[0] + '.' + parts.slice(1).join('');
                }
            } else {
                value = value.replace(/[^0-9]/g, '');
            }
            // Only update if value changed (to avoid infinite loops)
            if (value !== originalValue) {
                event.target.value = value;
            }
        },
    },

};
</script>
<style scoped>
@import "../../../../node_modules/vue-multiselect/dist/vue-multiselect.min.css";

.multiselect.is-invalid {
    border-color: #dc3545;
}

.multiselect.is-invalid .multiselect__tags {
    border-color: #dc3545;
}

.invalid-feedback {
    display: block;
    width: 100%;
    margin-top: 0.25rem;
    font-size: 0.875em;
    color: #dc3545;
}

.error {
    color: #dc3545;
    font-size: 0.875em;
    margin-top: 0.25rem;
    display: block;
}

.form-control.is-invalid {
    border-color: #dc3545;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

.color-swatches {
    display: flex;
    gap: 3px;
    align-items: center;
}

.color-swatch {
    display: inline-block;
    width: 20px;
    height: 20px;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
    flex-shrink: 0;
}

.option__title {
    display: inline-block;
}
</style>
