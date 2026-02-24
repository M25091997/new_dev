@php
    $appName = \App\Models\Setting::get_value('app_name');
    if($appName == "" || $appName == null){
        $appName = "Bringmart";
    }

    $supportEmail = \App\Models\Setting::get_value('support_email');
    if($supportEmail == "" || $supportEmail == null){
        $supportEmail = "";
    }
    $supportNumber = \App\Models\Setting::get_value('support_number');
    if($supportNumber == "" || $supportNumber == null){
        $supportNumber = "";
    }
    $logo = \App\Models\Setting::get_value('logo') ?? "";
    if($logo!==""){
        $logo_full_path =  url('/').'/storage/'.$logo;
    }else{
        $logo_full_path =  asset('images/favicon.png');
    }
    $currency = '₹';
    
    // Calculate handling fee GST breakdown
    $handling_fee_base = 0;
    $handling_fee_gst = 0;
    $handling_fee_total = floatval($order->handling_fee ?? 0);
    if($handling_fee_total > 0) {
        // Handling fee has 18% GST, so base = total / 1.18
        $handling_fee_base = round($handling_fee_total / 1.18, 2);
        $handling_fee_gst = round($handling_fee_total - $handling_fee_base, 2);
    }
    
    // Calculate totals
    $total_tax_amount = 0;
    $total_quantity = 0;
    $total_sub_total = 0;
    $total_gross_amount = 0;
    $total_taxable_value = 0;
    $total_sgst = 0;
    $total_cgst = 0;
    
    foreach($order_items as $item) {
        $item_price = ($item->discounted_price != 0 && $item->discounted_price != "") ? $item->discounted_price : $item->price;
        $item_subtotal = $item->sub_total;
        $item_tax = $item->tax_amount ?? 0;
        $item_qty = $item->quantity;
        
        $total_tax_amount += $item_tax;
        $total_quantity += $item_qty;
        $total_sub_total += $item_subtotal;
        $total_gross_amount += $item_subtotal;
        $total_taxable_value += $item_subtotal;
        
        // Split tax into CGST and SGST (assuming 50-50 split for intra-state)
        $total_cgst += ($item_tax / 2);
        $total_sgst += ($item_tax / 2);
    }
    
    // Calculate discount
    $discounted_amount = 0;
    $discount_in_rupees = 0;
    if ($order->discount > 0) {
        $discounted_amount = $order->total * $order->discount / 100;
        $final_total = $order->total - $discounted_amount;
        $discount_in_rupees = $order->total - $final_total;
    }
    
    // Format date
    $order_date = \Carbon\Carbon::parse($order->orders_created_at ?? $order->created_at)->format('d-m-Y');
    $order_datetime = \Carbon\Carbon::parse($order->orders_created_at ?? $order->created_at)->format('d-m-Y h:i A');
    
    // Generate bill number (using order_item_id or order_id)
    $bill_number = 'BRINGMART' . str_pad($order->order_item_id ?? $order->order_id, 10, '0', STR_PAD_LEFT);
    
    // Get address components
    $customer_address = $order->address ?? $order->customer_address ?? '';
    $customer_city = $order->customer_city ?? '';
    $customer_state = $order->customer_state ?? '';
    $customer_pincode = $order->customer_pincode ?? '';
    $customer_country = $order->customer_country ?? 'India';
    
    // Get seller address
    $seller_address = $order->seller_formatted_address ?? $order->store_name ?? '';
    $seller_city = $order->seller_place_name ?? '';
    
    // State code mapping (simplified - you may need to expand this)
    $state_codes = [
        'Jharkhand' => 'IN-JH',
        'West Bengal' => 'IN-WB',
        'Bihar' => 'IN-BR',
        // Add more as needed
    ];
    $state_code = $state_codes[$customer_state] ?? 'IN-XX';
@endphp
<!DOCTYPE html>
<html>
<head>
    <title>Invoice Order - {{ $appName }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #ffffff;
            padding: 10px;
            color: #333;
            line-height: 1.3;
            font-size: 11px;
        }

        .invoice-container {
            margin: 0 auto;
            background: #ffffff;
            padding: 15px;
            max-width: 100%;
        }

        /* Header Section */
        .invoice-header {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }

        .invoice-header td {
            vertical-align: middle;
            padding: 5px 0;
        }

        .logo-section {
            text-align: left;
        }

        .logo-section img {
            height: 45px;
            vertical-align: middle;
            margin-right: 10px;
        }

        .logo-section h2 {
            display: inline-block;
            vertical-align: middle;
            margin: 0;
            font-size: 18px;
        }

        .invoice-number-section {
            text-align: right;
        }

        .invoice-number-section h2 {
            margin: 0 0 5px 0;
            font-size: 18px;
            font-weight: bold;
        }

        .invoice-number-section h5 {
            margin: 0;
            font-size: 12px;
            font-weight: normal;
        }

        /* Main Title */
        .main-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #000;
        }

        /* Bill of Supply Details Box */
        .bill-details-box {
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 10px;
            position: relative;
        }

        .bill-details-title {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .bill-details-content {
            width: 100%;
            border-collapse: collapse;
        }

        .bill-details-content td {
            padding: 0 10px 0 0;
        }

        .bill-details-left {
            width: 50%;
            vertical-align: top;
        }

        .bill-details-right {
            text-align: right;
            width: 50%;
            vertical-align: top;
        }

        .bill-detail-row {
            margin-bottom: 4px;
            font-size: 10px;
        }

        .bill-detail-label {
            font-weight: 600;
        }

        /* Two Column Sections */
        .two-column-section {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }

        .two-column-section td {
            width: 50%;
            vertical-align: top;
            padding: 0 4px;
        }

        .two-column-section td:first-child {
            padding-left: 0;
        }

        .two-column-section td:last-child {
            padding-right: 0;
        }

        .column-box-table {
            width: 100%;
            border: 1px solid #000;
            border-collapse: collapse;
            margin: 0;
        }

        .column-box-table td {
            padding: 8px;
            border: 1px solid #000;
        }

        .column-title {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 6px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 3px;
        }

        .column-content {
            font-size: 10px;
            line-height: 1.4;
        }

        .column-content div {
            margin-bottom: 3px;
        }

        /* Particulars Table */
        .particulars-section {
            margin-bottom: 10px;
        }

        .particulars-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            margin-bottom: 8px;
        }

        .particulars-table th {
            border: 1px solid #000;
            padding: 5px 4px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
            background-color: #f0f0f0;
        }

        .particulars-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 9px;
        }

        .particulars-table .text-right {
            text-align: right;
        }

        .particulars-table .text-center {
            text-align: center;
        }

        .tax-details {
            font-size: 8px;
            padding-left: 15px;
            color: #555;
        }

        /* Goods Details Section */
        .goods-section {
            margin-bottom: 10px;
        }

        .goods-title {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 6px;
        }

        .goods-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
        }

        .goods-table th {
            border: 1px solid #000;
            padding: 5px 4px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
            background-color: #f0f0f0;
        }

        .goods-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 9px;
        }

        /* Price Breakdown Table */
        .price-breakdown {
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .price-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
        }

        .price-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 10px;
        }

        .price-table td:first-child {
            text-align: left;
            font-weight: 500;
            width: 70%;
        }

        .price-table td:last-child {
            text-align: right;
            font-weight: 500;
        }

        .price-table .total-row {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        .price-table .subtotal-row {
            background-color: #f9f9f9;
            font-weight: 600;
        }

        /* Payment Info */
        .payment-info {
            margin-top: 10px;
            padding: 8px;
            border: 1px solid #000;
            width: 100%;
            font-size: 10px;
        }

        .payment-info td {
            width: 50%;
            padding: 0 5px;
            vertical-align: top;
        }

        .payment-method {
            font-weight: 500;
        }

        /* Footer */
        .footer {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px solid #ccc;
            text-align: center;
            font-size: 9px;
            color: #666;
        }

        .page-number {
            margin-top: 8px;
            text-align: center;
            font-size: 9px;
            color: #666;
        }

        /* Utility Classes */
        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        /* Print Styles */
        @media print {
            body {
                background: #fff;
                padding: 0;
                margin: 0;
            }

            .invoice-container {
                box-shadow: none;
                padding: 10px;
                page-break-inside: avoid;
            }

            .two-column-section {
                page-break-inside: avoid;
            }

            .particulars-section {
                page-break-inside: avoid;
            }

            .goods-section {
                page-break-inside: avoid;
            }

        .price-breakdown {
            page-break-inside: avoid;
        }

        /* Page Break - removed, using mPDF tag instead */
        .page-wrapper {
            /* min-height: 100vh; */
        }
        }

        /* Page size control for PDF - removed as mPDF handles this via config */

        /* Responsive */
        @media (max-width: 768px) {
            .invoice-container {
                padding: 15px;
            }

            .two-column-section td {
                width: 100%;
                display: block;
            }

            .bill-details-left,
            .bill-details-right {
                width: 100%;
                display: block;
            }

            .bill-details-right {
                text-align: left;
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Page 1: Products -->
        <!-- Invoice Header with Logo and Invoice Number -->
        <table class="invoice-header">
            <tr>
                <td class="logo-section" width="50%">
                    <img src="{{ $logo_full_path }}" alt="{{ $appName }} Logo" width="100px">
                    <h2>{{ $appName }}</h2>
                </td>
                <td class="invoice-number-section" width="50%">
                    <h2>Invoice</h2>
                    <h5><b>No : </b>#{{ $order->order_item_id ?? $order->order_id }}</h5>
                    @if($supportNumber)
                    <h5>Mo. {{ $supportNumber }}</h5>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Bill of Supply Details -->
        <div class="bill-details-box">
            <div class="bill-details-title">Bill of Supply Details</div>
            <table class="bill-details-content">
                <tr>
                    <td class="bill-details-left">
                        <div class="bill-detail-row">
                            <span class="bill-detail-label">Bill of Supply Number:</span> {{ $bill_number }}
                        </div>
                        <div class="bill-detail-row">
                            <span class="bill-detail-label">Bill of Supply Date:</span> {{ $order_date }}
                        </div>
                        <div class="bill-detail-row">
                            <span class="bill-detail-label">Order Number:</span> #{{ $order->order_item_id ?? $order->order_id }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Billed From / Billed To -->
        <table class="two-column-section">
            <tr>
                <td style="padding: 0 4px 0 0;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Billed From</div>
                                <div class="column-content">
                                    <div class="bold">{{ $appName }}</div>
                                    <div>Email: {{ $supportEmail }}</div>
                                    <div>Customer Care: {{ $supportNumber }}</div>
                                    <div style="margin-top: 5px;">
                                        <div class="bold">PAN No:</div>
                                        <div>AANCB1534A</div>
                                    </div>
                                    <div style="margin-top: 5px;">
                                        <div class="bold">GST Registration No:</div>
                                        <div>20AANCB1534A1ZH</div>
                                    </div>
                                    <div style="margin-top: 5px;">
                                        <div class="bold">Fssai Number:</div>
                                        <div>11125999000108</div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0 0 0 4px;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Billed To</div>
                                <div class="column-content">
                                    <div class="bold">{{ $order->user_name ?? 'Customer' }}</div>
                                    <div>{{ $customer_address }}</div>
                                    @if($customer_city || $customer_pincode)
                                    <div>
                                        @php
                                            $address_line = '';
                                            if($customer_city) {
                                                $address_line .= $customer_city;
                                            }
                                            if($customer_pincode) {
                                                if($customer_city) {
                                                    $address_line .= ' - ';
                                                }
                                                $address_line .= $customer_pincode;
                                            }
                                        @endphp
                                        {{ $address_line }}
                                    </div>
                                    @endif
                                    <div>{{ $customer_country }}</div>
                                    @if($customer_state)
                                    <div style="margin-top: 5px;">
                                        <div><span class="bold">State:</span> {{ $customer_state }}</div>
                                        <div><span class="bold">State Code:</span> {{ $state_code }}</div>
                                        <div><span class="bold">Place of Supply:</span> {{ strtoupper($customer_state) }}</div>
                                    </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Shipped From / Shipped To -->
        <table class="two-column-section">
            <tr>
                <td style="padding: 0 4px 0 0;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Shipped From</div>
                                <div class="column-content">
                                    <div class="bold">{{ $order->store_name ?? $appName . ' Warehouse' }}</div>
                                    <div>{{ $seller_address }}</div>
                                    @if($seller_city)
                                    <div>{{ $seller_city }}</div>
                                    @endif
                                    @if($order->seller_place_name)
                                    <div>{{ $order->seller_place_name }}</div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0 0 0 4px;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Shipped To</div>
                                <div class="column-content">
                                    <div class="bold">{{ $order->user_name ?? 'Customer' }}</div>
                                    <div>{{ $customer_address }}</div>
                                    @if($customer_city || $customer_state || $customer_pincode)
                                    <div>
                                        @php
                                            $shipped_address = '';
                                            if($customer_city) {
                                                $shipped_address .= $customer_city;
                                            }
                                            if($customer_state) {
                                                if($customer_city) {
                                                    $shipped_address .= ', ';
                                                }
                                                $shipped_address .= $customer_state;
                                            }
                                            if($customer_pincode) {
                                                if($customer_city || $customer_state) {
                                                    $shipped_address .= ', ';
                                                }
                                                $shipped_address .= $state_code . ', ' . $customer_country . '-' . $customer_pincode;
                                            }
                                        @endphp
                                        {{ $shipped_address }}
                                    </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Particulars Table -->
        <div class="particulars-section">
            <table class="particulars-table">
                <thead>
                    <tr>
                        <th>Particulars</th>
                        <th>SAC</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Gross Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order_items as $item)
                    @php
                        $item_price = ($item->discounted_price != 0 && $item->discounted_price != "") ? $item->discounted_price : $item->price;
                        $item_subtotal = $item->sub_total;
                        $item_tax = $item->tax_amount ?? 0;
                        $item_qty = $item->quantity;
                        $item_tax_percent = $item->tax_percentage ?? 0;
                        $cgst_amount = $item_tax / 2;
                        $sgst_amount = $item_tax / 2;
                        $product_name = $item->product_name ?? 'Product';
                        if($item->variant_name) {
                            $product_name .= ' - ' . $item->variant_name;
                        }
                    @endphp
                    <tr>
                        <td>{{ $product_name }}</td>
                        <td>998314</td>
                        <td class="text-center">{{ number_format($item_qty, 1) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($item_subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="tax-details">
                            GST {{ number_format($item_tax_percent, 1) }}% (Included)
                        </td>
                    </tr>
                    @endforeach
                    <tr class="total-row">
                        <td class="bold">Total</td>
                        <td>&nbsp;</td>
                        <td class="text-center bold">{{ number_format($total_quantity, 1) }}</td>
                        <td class="text-right bold">{{ $currency }}{{ number_format($total_gross_amount, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Details of Goods -->
        <div class="goods-section">
            <div class="goods-title">DETAILS OF GOODS</div>
            <table class="goods-table">
                <thead>
                    <tr>
                        <th>Description of Goods</th>
                        <th class="text-center">Qty</th>
                        <th class="text-center">Gross Weight of Consignment</th>
                        <th class="text-right">Value of goods</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order_items as $item)
                    @php
                        $item_price = ($item->discounted_price != 0 && $item->discounted_price != "") ? $item->discounted_price : $item->price;
                        $item_subtotal = $item->sub_total;
                        $item_qty = $item->quantity;
                        $product_name = $item->product_name ?? 'Product';
                        if($item->variant_name) {
                            $product_name .= ' - ' . $item->variant_name;
                        }
                    @endphp
                    <tr>
                        <td>{{ $product_name }}</td>
                        <td class="text-center">{{ number_format($item_qty, 1) }}</td>
                        <td class="text-center">-</td>
                        <td class="text-right">{{ number_format($item_subtotal, 1) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Consignor / Consignee Details for Page 1 -->
        <table class="two-column-section">
            <tr>
                <td style="padding: 0 4px 0 0;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Consignor / Consignee Details</div>
                                <div class="column-content">
                                    <div><span class="bold">Consignor details:</span> 
                                        @if($order->seller_name)
                                            {{ $order->seller_name }}@if($order->store_name) ({{ $order->store_name }})@endif
                                        @else
                                            {{ $appName }}
                                        @endif
                                        @if($order->user_name)
                                            (on behalf of {{ $order->user_name }})
                                        @endif
                                    </div>
                                    <div style="margin-top: 5px;"><span class="bold">Consignee details:</span> {{ $order->user_name ?? 'Customer' }}</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0 0 0 4px;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Transportation Details</div>
                                <div class="column-content">
                                    <div><span class="bold">Place of Origin:</span> {{ $order->store_name ?? $appName . ' Warehouse' }}</div>
                                    <div style="margin-top: 3px;"><span class="bold">Destination:</span> 
                                        @php
                                            $destination = $customer_address;
                                            if($customer_city) {
                                                $destination .= ', ' . $customer_city;
                                            }
                                            if($customer_state) {
                                                $destination .= ', ' . $customer_state;
                                            }
                                        @endphp
                                        {{ $destination }}
                                    </div>
                                    <div style="margin-top: 5px;"><span class="bold">Registration No. of Goods Carriage:</span> -</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

                <!-- Payment Information -->
                <table class="payment-info">
            <tr>
                <td class="payment-method">
                    <span class="bold">Payment Method:</span> 
                        @php
                            $payment_method = strtoupper($order->payment_method ?? 'COD');
                            if(strtolower($order->payment_method ?? '') == 'cod') {
                                $payment_method .= ' (Cash On Delivery)';
                            }
                            else{
                                $payment_method .= ' (Online Payment)';
                            }
                        @endphp
                        {{ $payment_method }}
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            Thank you for shopping with us.
        </div>

        <!-- Page Number for Page 1 -->
        <div class="page-number" style="margin-top: 10px; text-align: center; font-size: 9px; color: #666;">
            Page 1 of 2
        </div>
        <!-- End of Page 1 -->

        <!-- Page Break for Second Page -->
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>
        <table style="page-break-before: always; width: 100%;">
            <tr>
                <td>&nbsp;</td>
            </tr>
        </table>

        <!-- Page 2: Extra Charges -->
        <!-- Invoice Header for Second Page (Same Design) -->
        <table class="invoice-header">
            <tr>
                <td class="logo-section" width="50%">
                    <img src="{{ $logo_full_path }}" alt="{{ $appName }} Logo" width="100px">
                    <h2>{{ $appName }}</h2>
                </td>
                <td class="invoice-number-section" width="50%">
                    <h2>Invoice</h2>
                    <h5><b>No : </b>#{{ $order->order_item_id ?? $order->order_id }}</h5>
                    @if($supportNumber)
                    <h5>Mo. {{ $supportNumber }}</h5>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Bill of Supply Details for Page 2 -->
        <div class="bill-details-box">
            <div class="bill-details-title">Bill of Supply Details</div>
            <table class="bill-details-content">
                <tr>
                    <td class="bill-details-left">
                        <div class="bill-detail-row">
                            <span class="bill-detail-label">Bill of Supply Number:</span> {{ $bill_number }}
                        </div>
                        <div class="bill-detail-row">
                            <span class="bill-detail-label">Bill of Supply Date:</span> {{ $order_date }}
                        </div>
                        <div class="bill-detail-row">
                            <span class="bill-detail-label">Order Number:</span> #{{ $order->order_item_id ?? $order->order_id }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Billed From / Billed To for Page 2 -->
        <table class="two-column-section">
            <tr>
                <td style="padding: 0 4px 0 0;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Billed From</div>
                                <div class="column-content">
                                    <div class="bold">{{ $appName }}</div>
                                    <div>Email: {{ $supportEmail }}</div>
                                    <div>Customer Care: {{ $supportNumber }}</div>
                                    <div style="margin-top: 5px;">
                                        <div class="bold">PAN No:</div>
                                        <div>AANCB1534A</div>
                                    </div>
                                    <div style="margin-top: 5px;">
                                        <div class="bold">GST Registration No:</div>
                                        <div>20AANCB1534A1ZH</div>
                                    </div>
                                    <div style="margin-top: 5px;">
                                        <div class="bold">Fssai Number:</div>
                                        <div>11125999000108</div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0 0 0 4px;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Billed To</div>
                                <div class="column-content">
                                    <div class="bold">{{ $order->user_name ?? 'Customer' }}</div>
                                    <div>{{ $customer_address }}</div>
                                    @if($customer_city || $customer_pincode)
                                    <div>
                                        @php
                                            $address_line = '';
                                            if($customer_city) {
                                                $address_line .= $customer_city;
                                            }
                                            if($customer_pincode) {
                                                if($customer_city) {
                                                    $address_line .= ' - ';
                                                }
                                                $address_line .= $customer_pincode;
                                            }
                                        @endphp
                                        {{ $address_line }}
                                    </div>
                                    @endif
                                    <div>{{ $customer_country }}</div>
                                    @if($customer_state)
                                    <div style="margin-top: 5px;">
                                        <div><span class="bold">State:</span> {{ $customer_state }}</div>
                                        <div><span class="bold">State Code:</span> {{ $state_code }}</div>
                                        <div><span class="bold">Place of Supply:</span> {{ strtoupper($customer_state) }}</div>
                                    </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Shipped From / Shipped To for Page 2 -->
        <table class="two-column-section">
            <tr>
                <td style="padding: 0 4px 0 0;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Shipped From</div>
                                <div class="column-content">
                                    <div class="bold">{{ $order->store_name ?? $appName . ' Warehouse' }}</div>
                                    <div>{{ $seller_address }}</div>
                                    @if($seller_city)
                                    <div>{{ $seller_city }}</div>
                                    @endif
                                    @if($order->seller_place_name)
                                    <div>{{ $order->seller_place_name }}</div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0 0 0 4px;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Shipped To</div>
                                <div class="column-content">
                                    <div class="bold">{{ $order->user_name ?? 'Customer' }}</div>
                                    <div>{{ $customer_address }}</div>
                                    @if($customer_city || $customer_state || $customer_pincode)
                                    <div>
                                        @php
                                            $shipped_address = '';
                                            if($customer_city) {
                                                $shipped_address .= $customer_city;
                                            }
                                            if($customer_state) {
                                                if($customer_city) {
                                                    $shipped_address .= ', ';
                                                }
                                                $shipped_address .= $customer_state;
                                            }
                                            if($customer_pincode) {
                                                if($customer_city || $customer_state) {
                                                    $shipped_address .= ', ';
                                                }
                                                $shipped_address .= $state_code . ', ' . $customer_country . '-' . $customer_pincode;
                                            }
                                        @endphp
                                        {{ $shipped_address }}
                                    </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Extra Charges Table (Similar to Particulars) -->
        <div class="particulars-section">
            <table class="particulars-table">
                <thead>
                    <tr>
                        <th>Particulars</th>
                        <th>SAC</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Gross Amount</th>
                        <th class="text-right">Taxable Value</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $extra_charges_total = 0;
                        $extra_charges_taxable = 0;
                        $extra_charges_sgst = 0;
                        $extra_charges_cgst = 0;
                    @endphp
                    
                    @if(($order->delivery_charge ?? 0) > 0)
                    @php
                        $delivery_charge = floatval($order->delivery_charge);
                        $extra_charges_total += $delivery_charge;
                        $extra_charges_taxable += $delivery_charge;
                    @endphp
                    <tr>
                        <td>Delivery Charge</td>
                        <td>998314</td>
                        <td class="text-center">1.0</td>
                        <td class="text-right">{{ $currency }}{{ number_format($delivery_charge, 2) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($delivery_charge, 2) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($delivery_charge, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="6" class="tax-details">
                            GST 0.0% (Included)
                        </td>
                    </tr>
                    @endif

                    @if($handling_fee_total > 0)
                    @php
                        $extra_charges_total += $handling_fee_total;
                        $extra_charges_taxable += $handling_fee_base;
                        $extra_charges_sgst += ($handling_fee_gst / 2);
                        $extra_charges_cgst += ($handling_fee_gst / 2);
                    @endphp
                    <tr>
                        <td>Handling Charge</td>
                        <td>998549</td>
                        <td class="text-center">1.0</td>
                        <td class="text-right">{{ $currency }}{{ number_format($handling_fee_total, 2) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($handling_fee_base, 2) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($handling_fee_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="6" class="tax-details">
                            GST 18.0% (Included)
                        </td>
                    </tr>
                    @endif

                    @if(($order->small_cart_charge ?? 0) > 0)
                    @php
                        $small_cart = floatval($order->small_cart_charge);
                        $extra_charges_total += $small_cart;
                        $extra_charges_taxable += $small_cart;
                    @endphp
                    <tr>
                        <td>Small Cart Charge</td>
                        <td>998314</td>
                        <td class="text-center">1.0</td>
                        <td class="text-right">{{ $currency }}{{ number_format($small_cart, 2) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($small_cart, 2) }}</td>
                        <td class="text-right">{{ $currency }}{{ number_format($small_cart, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="6" class="tax-details">
                            GST 0.0% (Included)
                        </td>
                    </tr>
                    @endif

                    @if($extra_charges_total > 0)
                    <tr class="total-row">
                        <td class="bold">Total</td>
                        <td>&nbsp;</td>
                        <td class="text-center bold">1.0</td>
                        <td class="text-right bold">{{ $currency }}{{ number_format($extra_charges_total, 2) }}</td>
                        <td class="text-right bold">{{ $currency }}{{ number_format($extra_charges_taxable, 2) }}</td>
                        <td class="text-right bold">{{ $currency }}{{ number_format($extra_charges_total, 2) }}</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <!-- Consignor / Consignee Details -->
        <table class="two-column-section">
            <tr>
                <td style="padding: 0 4px 0 0;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Consignor / Consignee Details</div>
                                <div class="column-content">
                                    <div><span class="bold">Consignor details:</span> 
                                        @if($order->user_name)
                                            (on behalf of {{ $order->store_name }})
                                        @endif
                                    </div>
                                    <div style="margin-top: 5px;"><span class="bold">Consignee details:</span> {{ $order->user_name ?? 'Customer' }}</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0 0 0 4px;">
                    <table class="column-box-table" style="width: 100%;">
                        <tr>
                            <td>
                                <div class="column-title">Transportation Details</div>
                                <div class="column-content">
                                    <div><span class="bold">Place of Origin:</span> {{ $order->store_name ?? $appName . ' Warehouse' }}</div>
                                    <div style="margin-top: 3px;"><span class="bold">Destination:</span> 
                                        @php
                                            $destination = $customer_address;
                                            if($customer_city) {
                                                $destination .= ', ' . $customer_city;
                                            }
                                            if($customer_state) {
                                                $destination .= ', ' . $customer_state;
                                            }
                                        @endphp
                                        {{ $destination }}
                                    </div>
                                    <div style="margin-top: 5px;"><span class="bold">Registration No. of Goods Carriage:</span> -</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Payment Information -->
        <table class="payment-info">
            <tr>
                <td class="payment-method">
                    <span class="bold">Payment Method:</span> 
                        @php
                            $payment_method = strtoupper($order->payment_method ?? 'COD');
                            if(strtolower($order->payment_method ?? '') == 'cod') {
                                $payment_method .= ' (Cash On Delivery)';
                            }
                            else{
                                $payment_method .= ' (Online Payment)';
                            }
                        @endphp
                        {{ $payment_method }}
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            Thank you for shopping with us.
        </div>

        <!-- Page Number for Page 2 -->
        <div class="page-number" style="margin-top: 10px; text-align: center; font-size: 9px; color: #666;">
            Page 2 of 2
        </div>
        <!-- End of Page 2 -->
    </div>
</body>
</html>
