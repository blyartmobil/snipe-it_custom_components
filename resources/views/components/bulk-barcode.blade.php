@extends('layouts/default')

@section('title')
    {{ trans('admin/components/general.bulk_barcode_import') }}
    @parent
@stop

@section('content')

<x-container class="col-md-10">

    <x-form
        route="{{ route('components.bulk-barcode-save', $snipe_component) }}"
        id="barcode-bulk-ingest-form"
        class="form-horizontal barcode-bulk-ingest-form"
    >

        <x-box header="{{ trans('admin/components/general.bulk_barcode_import') }}: {{ $snipe_component->name }}">

            @if ($snipe_component->company)
                <x-form.static :label="trans('general.company')">{!! $snipe_component->company->present()->formattedNameLink !!}</x-form.static>
            @endif

            @if ($snipe_component->category)
                <x-form.static :label="trans('general.category')">{!! $snipe_component->category->present()->formattedNameLink !!}</x-form.static>
            @endif

            @include('partials.barcode-bulk-ingest', [
                'redirectUrl' => route('components.show', $snipe_component).'#serials',
                'extraColumns' => [
                    ['key' => 'purchase_date', 'label' => trans('general.purchase_date')],
                    ['key' => 'purchase_cost', 'label' => trans('general.unit_cost')],
                    ['key' => 'invoice_number', 'label' => trans('admin/components/general.invoice_number')],
                ],
                'defaultsSlot' => view('components.partials.barcode-defaults')->render(),
            ])

            <x-slot:customfooter>
                <div class="box-footer">
                    <div class="row">
                        <div class="col-md-3">
                            <a class="btn btn-link" href="{{ route('components.show', $snipe_component) }}#serials">{{ trans('button.cancel') }}</a>
                        </div>
                        <div class="col-md-9 text-right">
                            <button type="submit" class="btn btn-success pull-right barcode-bulk-commit-button">
                                <x-icon type="checkmark" />
                                {{ trans('general.barcode_bulk_commit') }}
                            </button>
                        </div>
                    </div>
                </div>
            </x-slot:customfooter>

        </x-box>

    </x-form>

</x-container>

@stop

@section('moar_scripts')
    @include('partials.bootstrap-table')
@stop
