<div class="form-group">
    <label for="barcode-default-purchase-date" class="col-md-3 control-label">{{ trans('general.purchase_date') }}</label>
    <div class="col-md-7">
        <input
            type="date"
            id="barcode-default-purchase-date"
            class="form-control"
            data-barcode-field="purchase_date"
            value="{{ old('default_purchase_date') }}"
        >
    </div>
</div>

<div class="form-group">
    <label for="barcode-default-purchase-cost" class="col-md-3 control-label">{{ trans('general.unit_cost') }}</label>
    <div class="col-md-7">
        <div class="input-group">
            <input
                type="text"
                id="barcode-default-purchase-cost"
                class="form-control"
                data-barcode-field="purchase_cost"
                maxlength="25"
                inputmode="decimal"
                value="{{ old('default_purchase_cost') }}"
            >
            <span class="input-group-addon">{{ $snipeSettings->default_currency }}</span>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="barcode-default-invoice-number" class="col-md-3 control-label">{{ trans('admin/components/general.invoice_number') }}</label>
    <div class="col-md-7">
        <input
            type="text"
            id="barcode-default-invoice-number"
            class="form-control"
            data-barcode-field="invoice_number"
            maxlength="191"
            value="{{ old('default_invoice_number') }}"
        >
    </div>
</div>

<div class="form-group">
    <div class="col-md-7 col-md-offset-3">
        <p class="help-block">{{ trans('admin/components/general.bulk_barcode_import_help') }}</p>
    </div>
</div>
