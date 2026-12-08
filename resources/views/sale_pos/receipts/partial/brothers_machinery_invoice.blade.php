@php
    $invoice_number = trim($receipt_details->invoice_no ?? '');
    $invoice_number = preg_replace('/^invoice\s*no\.?\s*/i', '', $invoice_number);
    $bill_no = ltrim($invoice_number, '# ');

    $bill_date = ! empty($receipt_details->transaction_date)
        ? \Carbon\Carbon::parse($receipt_details->transaction_date)->format('d-M-y')
        : ($receipt_details->invoice_date ?? '');

    $customer_company = $receipt_details->customer_name ?? $receipt_details->contact_name ?? '';
    $office_address = trim($receipt_details->customer_address_line ?? $receipt_details->customer_city ?? '');
    $delivery_address = trim(strip_tags($receipt_details->shipping_address ?? ''));
    $contact_name = trim($receipt_details->customer_contact_person_name ?? '');
    $contact_phone = trim($receipt_details->packing_contact_mobile ?? '');

    $po_ref = trim($receipt_details->purchase_order_no ?? $receipt_details->brothers_po_ref ?? ($receipt_details->sell_custom_field_1_value ?? ''));
    $challan_no = trim($receipt_details->delivery_challan_no ?? $receipt_details->brothers_challan_no ?? ($receipt_details->sell_custom_field_2_value ?? ''));
    $second_date = trim($receipt_details->brothers_second_date ?? ($receipt_details->sell_custom_field_3_value ?? ''));
    if ($second_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $second_date)) {
        try {
            $second_date = \Carbon\Carbon::parse($second_date)->format('d-M-y');
        } catch (\Exception $e) {
            // keep as entered
        }
    }

    $currency_symbols = array_filter(['৳', $receipt_details->currency_symbol ?? '']);
    $gross_total = trim(str_replace($currency_symbols, '', (string) ($receipt_details->subtotal ?? '0.00')));
    $discount_total = trim(str_replace($currency_symbols, '', (string) ($receipt_details->discount ?? '0.00')));
    $has_discount = (float) preg_replace('/[^\d.]/', '', $discount_total) > 0;
    $vat_total = trim(str_replace($currency_symbols, '', (string) ($receipt_details->vat ?? '0.00')));
    $net_total = trim(str_replace($currency_symbols, '', (string) ($receipt_details->total ?? '0.00')));
    $net_unformatted = $receipt_details->total_unformatted ?? 0;

    $util = app(\App\Utils\Util::class);

    // Totals block: TOTAL -> DISCOUNT -> NET TOTAL (after discount) -> VAT -> GRAND TOTAL (final payable).
    // VAT is charged on the after-discount amount and is already included in the final total.
    $has_vat = ! empty($receipt_details->vat);
    $after_discount_unformatted = max(0, (float) ($receipt_details->subtotal_unformatted ?? 0) - (float) ($receipt_details->discount_amount_unformatted ?? 0));
    $currency_format = (array) ($receipt_details->currency ?? []);
    $after_discount_total = number_format(
        $after_discount_unformatted,
        (int) session('business.currency_precision', 2),
        $currency_format['decimal_separator'] ?? '.',
        $currency_format['thousand_separator'] ?? ','
    );
    // Grand total whenever something (VAT, shipping, tax...) is added on top of the after-discount amount.
    $show_grand_total = $has_vat || abs((float) $net_unformatted - $after_discount_unformatted) > 0.005;
    if (! empty($receipt_details->total_in_words)) {
        $amount_in_words = format_amount_in_words(str_ireplace(['lakh', 'lakhs'], 'LAC', $receipt_details->total_in_words));
    } else {
        $words_raw = strtoupper(trim($util->numToWord($net_unformatted, null, 'indian')));
        $words_raw = preg_replace('/\s+/', ' ', $words_raw);
        $words_raw = str_ireplace(['lakh', 'lakhs'], 'LAC', $words_raw);
        $amount_in_words = format_amount_in_words($words_raw);
    }

    $signature_name = trim($receipt_details->sales_person ?? $receipt_details->signature_user_name ?? $receipt_details->added_by ?? '');
    $signature_designation = trim($receipt_details->signature_user_designation ?? '');
    $signature_contact = trim($receipt_details->signature_user_contact ?? '');

    // "Best Regards" block: the company signatory chosen on the sale, otherwise the user who created it.
    // (The Sales Rep. rows above keep using the creator.)
    $has_bill_signatory = trim($receipt_details->bill_signatory_name ?? '') !== '';
    $regards_name = $has_bill_signatory ? trim($receipt_details->bill_signatory_name) : $signature_name;
    $regards_designation = $has_bill_signatory ? trim($receipt_details->bill_signatory_designation ?? '') : $signature_designation;
    $regards_contact = $has_bill_signatory ? trim($receipt_details->bill_signatory_contact ?? '') : $signature_contact;

    $default_signature = 'Best regards<br><span class="brothers-signature-from">From <strong>Brothers Machinery</strong></span>';
    if ($regards_name !== '') {
        $default_signature .= '<br><strong>' . e($regards_name) . '</strong>';
    }
    if ($regards_designation !== '') {
        $default_signature .= '<br>' . e($regards_designation);
    }
    if ($regards_contact !== '') {
        $default_signature .= '<br>Cell # ' . e($regards_contact);
    }
@endphp

<style>
    @page {
        size: A4 portrait;
        margin: 0;
    }

    .brothers-invoice {
        color: #000;
        font-family: 'Times New Roman', Times, serif;
        font-size: 12pt;
        line-height: 1.35;
        max-width: 210mm;
        margin: 0 auto;
        padding: 42mm 15mm 32mm 15mm;
        box-sizing: border-box;
        background: transparent;
    }

    .brothers-invoice * {
        color: #000 !important;
    }

    .brothers-meta {
        width: 100%;
        margin-bottom: 12px;
        border-collapse: collapse;
        font-size: 11pt;
    }

    .brothers-meta td {
        vertical-align: top;
        padding: 1px 0;
        border: none;
    }

    .brothers-meta .meta-label {
        width: 20%;
        white-space: nowrap;
    }

    .brothers-meta .meta-colon {
        width: 3%;
        text-align: center;
    }

    .brothers-meta .meta-value {
        width: 37%;
        padding-right: 12px;
    }

    .brothers-meta .meta-label-right {
        width: 22%;
        text-align: right;
        white-space: nowrap;
    }

    .brothers-meta .meta-value-right {
        width: 15%;
        white-space: nowrap;
    }

    .brothers-bill-title {
        font-weight: bold;
        font-size: 13pt;
        text-align: center;
        text-decoration: underline;
    }

    .brothers-bill-spacer td {
        height: 1.35em;
        padding: 0;
    }

    .brothers-lines-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
        font-size: 11pt;
    }

    .brothers-lines-table th,
    .brothers-lines-table td {
        border: 0.5pt solid #555;
        padding: 6px 8px;
        vertical-align: top;
    }

    .brothers-lines-table th {
        font-weight: bold;
        text-align: center;
    }

    .brothers-lines-table .col-sl {
        width: 6%;
        text-align: center;
    }

    .brothers-lines-table .col-desc {
        width: 50%;
    }

    .brothers-lines-table .col-qty {
        width: 12%;
        text-align: center;
    }

    .brothers-lines-table .col-rate,
    .brothers-lines-table .col-value {
        width: 16%;
        text-align: right;
        white-space: nowrap;
    }

    .brothers-item-name {
        font-weight: bold;
        text-transform: uppercase;
    }

    .brothers-item-model {
        font-style: italic;
        font-weight: normal;
        margin-top: 2px;
    }

    .brothers-totals-row td {
        border-top: 0.5pt solid #555;
    }

    .brothers-totals-label {
        text-align: right;
        font-weight: bold;
        padding-right: 12px !important;
        border-left: none !important;
    }

    .brothers-totals-spacer {
        border-right: none !important;
    }

    .brothers-totals-value {
        text-align: right;
        font-weight: bold;
        white-space: nowrap;
    }

    .brothers-in-words td {
        border: 0.5pt solid #555;
        padding: 8px;
        font-weight: normal;
    }

    .brothers-sell-note {
        border: 0 !important;
        margin-top: 8px;
        white-space: pre-line;
    }

    .brothers-signature {
        margin-top: 28px;
        font-size: 12pt;
        line-height: 1.5;
    }

    .brothers-signature-from {
        display: inline-block;
        margin-bottom: 2.5em;
    }

    @media print {
        .brothers-invoice {
            padding: 42mm 15mm 32mm 15mm;
        }
    }
</style>

<div class="brothers-invoice">
    <table class="brothers-meta">
        <tr class="brothers-bill-spacer">
            <td colspan="6">&nbsp;</td>
        </tr>
        <tr>
            <td colspan="6" class="brothers-bill-title">BILL</td>
        </tr>
        <tr class="brothers-bill-spacer">
            <td colspan="6">&nbsp;</td>
        </tr>
        <tr class="brothers-bill-spacer">
            <td colspan="6">&nbsp;</td>
        </tr>
        <tr>
            <td class="meta-label">Customer Name</td>
            <td class="meta-colon">:</td>
            <td class="meta-value"><strong>{{ $customer_company }}</strong></td>
            <td class="meta-label-right">Date</td>
            <td class="meta-colon">:</td>
            <td class="meta-value-right">{{ $second_date !== '' ? $second_date : $bill_date }}</td>
        </tr>
        <tr>
            <td class="meta-label">Office Address</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $office_address }}</td>
            <td class="meta-label-right">Bill No</td>
            <td class="meta-colon">:</td>
            <td class="meta-value-right">{{ $bill_no }}</td>
        </tr>
        <tr>
            <td class="meta-label">P.O No</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $po_ref }}</td>
            <td class="meta-label-right">Chalan No</td>
            <td class="meta-colon">:</td>
            <td class="meta-value-right">{{ $challan_no }}</td>
        </tr>
        <tr>
            <td class="meta-label">P.O Date</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $receipt_details->purchase_order_date_print ?? '' }}</td>
            <td colspan="3"></td>
        </tr>
        <tr>
            <td class="meta-label">Delivery Address</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $delivery_address }}</td>
            <td class="meta-label-right">Sales Rep. Name</td>
            <td class="meta-colon">:</td>
            <td class="meta-value-right">{{ $signature_name }}</td>
        </tr>
        <tr>
            <td class="meta-label">Contact Name</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $contact_name }}</td>
            <td class="meta-label-right">Sales Rep. Contact</td>
            <td class="meta-colon">:</td>
            <td class="meta-value-right">{{ $signature_contact }}</td>
        </tr>
        <tr>
            <td class="meta-label">Contact Phone No</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $contact_phone }}</td>
            <td colspan="3"></td>
        </tr>
    </table>

    <table class="brothers-lines-table">
        <thead>
            <tr>
                <th class="col-sl">S/L</th>
                <th class="col-desc">Description</th>
                <th class="col-qty">Qty.</th>
                <th class="col-rate">Rate</th>
                <th class="col-value">Value</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($receipt_details->lines as $line)
                @php
                    $sl = str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT);
                    $qty_display = format_quantity_with_unit(
                        $line['quantity_uf'] ?? 0,
                        $line['unit_short_name'] ?? '',
                        $line['quantity'] ?? null
                    );
                    $product_name = html_entity_decode(strip_tags($line['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $product_name = trim(preg_replace('/\s{2,}/u', ' ', $product_name));
                    $product_variation = trim((string) ($line['product_variation'] ?? ''));
                    $variation_name = trim((string) ($line['variation'] ?? ''));
                    $brand_name = trim(strip_tags($line['brand'] ?? ''));
                    $product_description = html_entity_decode(strip_tags($line['product_description'] ?? ''), ENT_QUOTES, 'UTF-8');
                    // Product descriptions may repeat the country-prefixed item number (for example, "BD - 090").
                    $product_description = preg_replace('/\bBD\s*-\s*\d+\b/i', ' ', $product_description);
                    $product_description = preg_replace('/\s{2,}/u', ' ', $product_description);
                    $product_description = trim($product_description, " \t\n\r\0\x0B,;:-");
                    $rate = $line['unit_price_before_discount'] ?? ($line['unit_price_exc_tax'] ?? '');
                @endphp
                <tr>
                    <td class="col-sl">{{ $sl }}</td>
                    <td class="col-desc">
                        <div class="brothers-item-name">
                            {{ $product_name }}
                            @if ($product_variation !== '') - {{ $product_variation }} @endif
                            @if ($variation_name !== '') - {{ $variation_name }} @endif
                        </div>
                        @foreach(($line['product_models'] ?? []) as $product_model)
                            <div class="brothers-item-model">{{ $product_model['label'] }}: {{ $product_model['value'] }}</div>
                        @endforeach
                        @if ($brand_name !== '')
                            <div class="brothers-item-model">Brand: {{ $brand_name }}</div>
                        @endif
                        @if ($product_description !== '')
                            <div class="brothers-item-model">{{ $product_description }}</div>
                        @endif
                    </td>
                    <td class="col-qty">{{ $qty_display }}</td>
                    <td class="col-rate">{{ $rate }}</td>
                    <td class="col-value">{{ $line['line_total'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">&nbsp;</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="brothers-totals-row">
                <td colspan="2" class="brothers-totals-spacer"></td>
                <td colspan="2" class="brothers-totals-label">TOTAL AMOUNT</td>
                <td class="brothers-totals-value">{{ $gross_total }}</td>
            </tr>
            @if($has_discount)
                <tr class="brothers-totals-row">
                    <td colspan="2" class="brothers-totals-spacer"></td>
                    <td colspan="2" class="brothers-totals-label">DISCOUNT</td>
                    <td class="brothers-totals-value">{{ $discount_total }}</td>
                </tr>
                <tr class="brothers-totals-row">
                    <td colspan="2" class="brothers-totals-spacer"></td>
                    <td colspan="2" class="brothers-totals-label">NET TOTAL</td>
                    <td class="brothers-totals-value">{{ $after_discount_total }}</td>
                </tr>
            @endif
            @if($has_vat)
                <tr class="brothers-totals-row">
                    <td colspan="2" class="brothers-totals-spacer"></td>
                    <td colspan="2" class="brothers-totals-label">{{ $receipt_details->vat_label }}</td>
                    <td class="brothers-totals-value">{{ $vat_total }}</td>
                </tr>
            @endif
            @if($show_grand_total)
                <tr class="brothers-totals-row">
                    <td colspan="2" class="brothers-totals-spacer"></td>
                    <td colspan="2" class="brothers-totals-label">GRAND TOTAL</td>
                    <td class="brothers-totals-value">{{ $net_total }}</td>
                </tr>
            @endif
            <tr class="brothers-in-words">
                <td colspan="5"><strong>IN WORDS:</strong> {{ format_amount_in_words($amount_in_words) }}</td>
            </tr>
        </tfoot>
    </table>

    @if(!empty($receipt_details->additional_notes))
        <div class="brothers-sell-note"><strong>Sell Note:</strong><br>{{ $receipt_details->additional_notes }}</div>
    @endif

    <div class="brothers-signature">
        @if (! empty($receipt_details->footer_text))
            {!! $receipt_details->footer_text !!}
        @else
            {!! $default_signature !!}
        @endif
    </div>
</div>
