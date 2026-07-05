@extends('layouts/default')

@section('title')
    {{ trans('admin/hardware/general.bulk_barcode_import') }}
    @parent
@stop

@section('content')

<x-container class="col-md-10">

    <x-form
        route="{{ route('hardware.bulk-barcode-save') }}"
        id="barcode-bulk-ingest-form"
        class="form-horizontal barcode-bulk-ingest-form"
    >

        <x-box header="{{ trans('admin/hardware/general.bulk_barcode_import') }}">

            @include('partials.barcode-bulk-ingest', [
                'redirectUrl' => route('hardware.index'),
                'extraColumns' => [
                    [
                        'key' => 'model_name',
                        'label' => trans('admin/hardware/form.model'),
                        'source' => '#model_select_id',
                        'submit' => false,
                    ],
                    [
                        'key' => 'status_name',
                        'label' => trans('admin/hardware/form.status'),
                        'source' => '#status_id',
                        'submit' => false,
                    ],
                ],
                'defaultsSlot' => view('hardware.partials.barcode-defaults', [
                    'statuslabel_list' => $statuslabel_list,
                ])->render(),
            ])

            <x-slot:customfooter>
                <div class="box-footer">
                    <div class="row">
                        <div class="col-md-3">
                            <a class="btn btn-link" href="{{ route('hardware.index') }}">{{ trans('button.cancel') }}</a>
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
