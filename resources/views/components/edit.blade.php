@extends('layouts/default')

{{-- Page title --}}
@section('title')
    @if ($item->id)
        {{ trans('admin/components/general.update') }}
    @else
        {{ trans('admin/components/general.create') }}
    @endif
    @parent
@stop

{{-- Page content --}}
@section('content')

<x-container class="col-lg-8 col-lg-offset-2 col-md-10 col-md-offset-1">

    <x-form :$item route="{{ isset($item->id) ? route('components.update', ['component' => $item->id]) : route('components.store') }}">

        <x-box>

            <x-form.row
                :label="trans('admin/components/table.title')"
                :$item
                name="name"
            />

            <x-input.category-select
                :label="trans('general.category')"
                name="category_id"
                :selected="old('category_id', $item->category_id)"
                required
                categoryType="component"
            />

            <x-input.quantity :item="$item" />

            <x-input.minimum-quantity :item="$item" />

            @php
                $serialRows = old('serials');

                if ($serialRows === null) {
                    if ($item->id && $item->serials->count() > 0) {
                        $serialRows = $item->serials->map(fn ($serial) => [
                            'id' => $serial->id,
                            'serial' => $serial->serial,
                            'purchase_date' => $serial->purchase_date ? $serial->purchase_date->format('Y-m-d') : '',
                            'invoice_number' => $serial->invoice_number,
                            'purchase_cost' => $serial->purchase_cost !== null ? \App\Helpers\Helper::formatCurrencyOutput($serial->purchase_cost) : '',
                        ])->values()->all();
                    } else {
                        $serialRows = [[
                            'id' => '',
                            'serial' => '',
                            'purchase_date' => '',
                            'invoice_number' => '',
                            'purchase_cost' => '',
                        ]];
                    }
                }

                $serialRowCount = count($serialRows);
            @endphp

            <div class="form-group {{ $errors->has('serials') || $errors->has('serials.*.serial') || $errors->has('serials.*.purchase_cost') ? 'has-error' : '' }}">
                <label class="col-md-3 control-label">{{ trans('admin/components/general.serial_numbers') }}</label>
                <div class="col-md-8">
                    <div class="serial-units-wrapper">
                        @foreach ($serialRows as $index => $serialRow)
                            <div class="serial-unit-row">
                                @if (! empty($serialRow['id']))
                                    <input type="hidden" name="serials[{{ $index }}][id]" value="{{ $serialRow['id'] }}">
                                @endif

                                <div class="form-group">
                                    <label class="col-md-3 control-label">{{ trans('admin/hardware/form.serial') }}</label>
                                    <div class="col-md-7">
                                        <input
                                            type="text"
                                            class="form-control"
                                            name="serials[{{ $index }}][serial]"
                                            value="{{ $serialRow['serial'] ?? '' }}"
                                        >
                                        {!! $errors->first('serials.'.$index.'.serial', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
                                    </div>
                                    @if ($index > 0)
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-sm btn-default remove-serial-row">
                                                <i class="fas fa-minus" aria-hidden="true"></i>
                                                <span class="sr-only">{{ trans('general.delete') }}</span>
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <div class="form-group">
                                    <label class="col-md-3 control-label">{{ trans('general.purchase_date') }}</label>
                                    <div class="col-md-4">
                                        <input
                                            type="date"
                                            class="form-control"
                                            name="serials[{{ $index }}][purchase_date]"
                                            value="{{ $serialRow['purchase_date'] ?? '' }}"
                                        >
                                        {!! $errors->first('serials.'.$index.'.purchase_date', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-md-3 control-label">{{ trans('general.unit_cost') }}</label>
                                    <div class="col-md-4">
                                        <div class="input-group">
                                            <input
                                                type="text"
                                                class="form-control"
                                                name="serials[{{ $index }}][purchase_cost]"
                                                value="{{ $serialRow['purchase_cost'] ?? '' }}"
                                                maxlength="25"
                                                inputmode="decimal"
                                            >
                                            <span class="input-group-addon">{{ $snipeSettings->default_currency }}</span>
                                        </div>
                                        {!! $errors->first('serials.'.$index.'.purchase_cost', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="col-md-3 control-label">{{ trans('admin/components/general.invoice_number') }}</label>
                                    <div class="col-md-7">
                                        <input
                                            type="text"
                                            class="form-control"
                                            name="serials[{{ $index }}][invoice_number]"
                                            value="{{ $serialRow['invoice_number'] ?? '' }}"
                                        >
                                        {!! $errors->first('serials.'.$index.'.invoice_number', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="btn btn-sm btn-default add-serial-row">
                        <i class="fas fa-plus" aria-hidden="true"></i>
                        {{ trans('admin/components/general.add_unit') }}
                    </button>

                    <p class="help-block">{{ trans('admin/components/general.serial_numbers_help') }}</p>
                    {!! $errors->first('serials', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
                </div>
            </div>

            <x-input.manufacturer-select
                :label="trans('general.manufacturer')"
                name="manufacturer_id"
                :selected="old('manufacturer_id', $item->manufacturer_id)"
            />

            <x-form.row
                :label="trans('general.model_no')"
                :$item
                name="model_number"
            />

            <x-input.company-select
                :label="trans('general.company')"
                name="company_id"
                :selected="old('company_id', $item->company_id)"
            />

            <x-input.location-select
                :label="trans('general.location')"
                name="location_id"
                :selected="old('location_id', $item->location_id)"
            />

            <x-input.supplier-select
                :label="trans('general.supplier')"
                name="supplier_id"
                :selected="old('supplier_id', $item->supplier_id)"
            />

            <x-form.row
                :label="trans('general.order_number')"
                :$item
                name="order_number"
            />

            <div class="form-group {{ $errors->has('purchase_date') ? 'has-error' : '' }}">
                <label for="purchase_date" class="col-md-3 control-label">{{ trans('general.purchase_date') }}</label>
                <div class="input-group col-md-4">
                    <x-input.datepicker
                        name="purchase_date"
                        id="purchase_date"
                        :value="old('purchase_date', $item->purchase_date ? date('Y-m-d', strtotime($item->purchase_date)) : '')"
                    />
                    {!! $errors->first('purchase_date', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
                </div>
            </div>

            <x-input.purchase-cost
                :label="trans('general.unit_cost')"
                :item="$item"
                :currencyType="$item->location->currency ?? null"
            />

            <x-form.row
                :label="trans('general.notes')"
                :$item
                name="notes"
                type="textarea"
            />

            @include ('partials.forms.edit.image-upload', ['image_path' => app('components_upload_path')])

            <x-slot:customfooter>
                <x-redirect_submit_options
                    index_route="components.index"
                    :button_label="trans('general.save')"
                    :options="[
                        'back' => trans('admin/hardware/form.redirect_to_type', ['type' => trans('general.previous_page')]),
                        'index' => trans('admin/hardware/form.redirect_to_all', ['type' => 'components']),
                        'item' => trans('admin/hardware/form.redirect_to_type', ['type' => trans('general.component')]),
                    ]"
                />
            </x-slot:customfooter>

        </x-box>

    </x-form>

</x-container>

@stop

@section('moar_scripts')
<script nonce="{{ csrf_token() }}">
    $(document).ready(function () {
        var serialRowIndex = {{ (int) $serialRowCount }};
        var maxSerialRows = 100;
        var wrapper = $('.serial-units-wrapper');

        var defaultCurrency = @json($snipeSettings->default_currency);

        function serialRowHtml(index) {
            return ''
                + '<div class="serial-unit-row">'
                + '<div class="form-group">'
                + '<label class="col-md-3 control-label">{{ trans('admin/hardware/form.serial') }}</label>'
                + '<div class="col-md-7">'
                + '<input type="text" class="form-control" name="serials[' + index + '][serial]" value="">'
                + '</div>'
                + '<div class="col-md-2">'
                + '<button type="button" class="btn btn-sm btn-default remove-serial-row">'
                + '<i class="fas fa-minus" aria-hidden="true"></i>'
                + '<span class="sr-only">{{ trans('general.delete') }}</span>'
                + '</button>'
                + '</div>'
                + '</div>'
                + '<div class="form-group">'
                + '<label class="col-md-3 control-label">{{ trans('general.purchase_date') }}</label>'
                + '<div class="col-md-4">'
                + '<input type="date" class="form-control" name="serials[' + index + '][purchase_date]" value="">'
                + '</div>'
                + '</div>'
                + '<div class="form-group">'
                + '<label class="col-md-3 control-label">{{ trans('general.unit_cost') }}</label>'
                + '<div class="col-md-4">'
                + '<div class="input-group">'
                + '<input type="text" class="form-control" name="serials[' + index + '][purchase_cost]" value="" maxlength="25" inputmode="decimal">'
                + '<span class="input-group-addon">' + defaultCurrency + '</span>'
                + '</div>'
                + '</div>'
                + '</div>'
                + '<div class="form-group" style="margin-bottom: 0;">'
                + '<label class="col-md-3 control-label">{{ trans('admin/components/general.invoice_number') }}</label>'
                + '<div class="col-md-7">'
                + '<input type="text" class="form-control" name="serials[' + index + '][invoice_number]" value="">'
                + '</div>'
                + '</div>'
                + '</div>';
        }

        $('.add-serial-row').on('click', function (e) {
            e.preventDefault();

            if (serialRowIndex >= maxSerialRows) {
                return;
            }

            wrapper.append(serialRowHtml(serialRowIndex));
            serialRowIndex++;
        });

        wrapper.on('click', '.remove-serial-row', function (e) {
            e.preventDefault();
            $(this).closest('.serial-unit-row').remove();
        });
    });
</script>
@stop
