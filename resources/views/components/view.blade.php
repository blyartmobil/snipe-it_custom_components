@extends('layouts/default')

{{-- Page title --}}
@section('title')
 {{ $component->name }}
 {{ trans('general.component') }}
@parent
@stop

@section('header_right')
    <x-button.info-panel-toggle/>
@endsection

@section('content')
<x-container columns="2">
        <x-page-column class="col-md-9 main-panel">
            <x-tabs>
                <x-slot:tabnav>

                    <x-tabs.nav-item
                            name="assigned"
                            icon_type="checkedout"
                            label="{{ trans('general.assigned') }}"
                            count="{{ $snipe_component->numCheckedOut() }}"
                    />

                    <x-tabs.nav-item
                            name="serials"
                            icon_type="info"
                            label="{{ trans('admin/components/general.serials') }}"
                            count="{{ $snipe_component->serials()->count() }}"
                    />

                    <x-tabs.files-tab :item="$snipe_component" count="{{ $snipe_component->uploads()->count() }}"/>
                    <x-tabs.history-tab count="{{ $snipe_component->history()->count() }}" :model="$snipe_component"/>
                    <x-tabs.upload-tab :item="$snipe_component"/>

                </x-slot:tabnav>

                <x-slot:tabpanes>

                    <x-tabs.pane name="assigned">

                        <x-slot:table_header>
                            {{ trans('general.assigned') }}
                        </x-slot:table_header>

                        <x-table
                            :presenter="\App\Presenters\ComponentPresenter::checkedOut()"
                            :api_url="route('api.components.assets', $snipe_component)"
                        />

                    </x-tabs.pane>

                    <x-tabs.pane name="serials">
                        <x-slot:table_header>
                            <span class="pull-left">{{ trans('admin/components/general.serials') }}</span>
                            @can('update', $snipe_component)
                                <a href="{{ route('components.bulk-barcode.show', $snipe_component) }}" class="btn btn-sm btn-default pull-right">
                                    <i class="fas fa-barcode" aria-hidden="true"></i>
                                    {{ trans('admin/components/general.bulk_barcode_import') }}
                                </a>
                            @endcan
                        </x-slot:table_header>

                        <x-table
                            api_url="{{ route('api.components.serials.index', $snipe_component) }}"
                            :presenter="\App\Presenters\ComponentPresenter::serialsTableLayout()"
                            export_filename="export-{{ str_slug($snipe_component->name) }}-serials-{{ date('Y-m-d') }}"
                        />

                    </x-tabs.pane>

                    <!-- start files tab pane -->
                    <x-tabs.pane name="files">
                        <x-table.files object_type="components" :object="$snipe_component"/>
                    </x-tabs.pane>

                    <!-- start history tab pane -->
                    <x-tabs.pane name="history">
                        <x-table.history :model="$snipe_component" :route="route('api.components.history', $snipe_component)"/>
                    </x-tabs.pane>

                </x-slot:tabpanes>
            </x-tabs>
        </x-page-column>
        <x-page-column class="col-md-3">

            <x-box class="side-box expanded">
                <x-info-panel :infoPanelObj="$snipe_component" img_path="{{ app('components_upload_url') }}" :qr_code_url="route('qr_code/common', ['object_type' => 'components', 'id' => $snipe_component->id])">

                    <x-slot:buttons>
                        <x-button.edit :item="$snipe_component" :route="route('components.edit', $snipe_component->id)"/>
                        <x-button.clone :item="$snipe_component" :route="route('components.clone.create', $snipe_component->id)"/>
                        <x-button.checkout :item="$snipe_component" :route="route('components.checkout.show', $snipe_component->id)" />
                        <x-button.delete :item="$snipe_component" />
                    </x-slot:buttons>

                </x-info-panel>
            </x-box>
        </x-page-column>
    </x-container>

    <div class="modal fade" id="editComponentSerialModal" tabindex="-1" role="dialog" aria-labelledby="editComponentSerialModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('general.close') }}"><span aria-hidden="true">&times;</span></button>
                    <h2 class="modal-title" id="editComponentSerialModalLabel">{{ trans('admin/components/general.edit_serial') }}</h2>
                </div>
                <form
                    id="editComponentSerialForm"
                    method="POST"
                    action="{{ route('components.serials.update', [$snipe_component, '__SERIAL__']) }}"
                >
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_component_serial">{{ trans('admin/hardware/form.serial') }}</label>
                            <input type="text" class="form-control" id="edit_component_serial" name="serial" required maxlength="255">
                        </div>

                        <div class="form-group">
                            <label for="edit_component_serial_purchase_date">{{ trans('general.purchase_date') }}</label>
                            <input type="date" class="form-control" id="edit_component_serial_purchase_date" name="purchase_date">
                        </div>

                        <div class="form-group">
                            <label for="edit_component_serial_invoice_number">{{ trans('admin/components/general.invoice_number') }}</label>
                            <input type="text" class="form-control" id="edit_component_serial_invoice_number" name="invoice_number" maxlength="191">
                        </div>

                        <div class="form-group">
                            <label for="edit_component_serial_purchase_cost">{{ trans('general.unit_cost') }}</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="edit_component_serial_purchase_cost" name="purchase_cost" maxlength="25" inputmode="decimal">
                                <span class="input-group-addon">{{ $snipeSettings->default_currency }}</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_component_serial_notes">{{ trans('general.notes') }}</label>
                            <textarea class="form-control" id="edit_component_serial_notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">{{ trans('button.cancel') }}</button>
                        <button type="submit" class="btn btn-primary pull-right">{{ trans('general.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection



@section('moar_scripts')
    @can('files', $snipe_component)
        @include ('modals.upload-file', ['item_type' => 'components', 'item_id' => $snipe_component->id])
    @endcan

    <script nonce="{{ csrf_token() }}">
        function decodeHtmlEntities(value) {
            if (value === null || value === undefined || value === '') {
                return '';
            }

            var textarea = document.createElement('textarea');
            textarea.innerHTML = value;
            return textarea.value;
        }

        function componentSerialStatusFormatter(value, row) {
            if (row.status_label === 'checkedout') {
                return '<span class="label label-warning">' + value + '</span>';
            }
            return '<span class="label label-success">' + value + '</span>';
        }

        function componentSerialActionsFormatter(value, row) {
            var actions = '';

            if (row.available_actions && row.available_actions.update) {
                actions += '<button type="button" class="btn btn-sm btn-default edit-serial" data-id="' + row.id + '" data-tooltip="true" title="{{ trans('general.edit') }}"><i class="fas fa-pencil-alt" aria-hidden="true"></i></button> ';
            }

            if (row.available_actions && row.available_actions.delete) {
                actions += '<button type="button" class="btn btn-sm btn-danger delete-serial" data-id="' + row.id + '" data-tooltip="true" title="{{ trans('general.delete') }}"><i class="fas fa-trash" aria-hidden="true"></i></button>';
            }

            return actions;
        }

        function getComponentSerialRowFromButton($button) {
            var $table = $button.closest('table.snipe-table');

            if (!$table.length) {
                return null;
            }

            var rowIndex = $button.closest('tr').data('index');

            if (rowIndex === undefined) {
                return null;
            }

            return $table.bootstrapTable('getData')[rowIndex] || null;
        }

        var componentSerialUpdateUrlTemplate = @json(route('components.serials.update', [$snipe_component, '__SERIAL__']));
        var componentSerialDestroyUrlTemplate = @json(route('components.serials.destroy', [$snipe_component, '__SERIAL__']));

        $(document).on('click', '.edit-serial', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var row = getComponentSerialRowFromButton($(this));

            if (!row) {
                return;
            }

            var purchaseDate = '';

            if (row.purchase_date && row.purchase_date.date) {
                purchaseDate = row.purchase_date.date;
            }

            $('#editComponentSerialForm').attr('action', componentSerialUpdateUrlTemplate.replace('__SERIAL__', row.id));
            $('#edit_component_serial').val(decodeHtmlEntities(row.serial));
            $('#edit_component_serial_purchase_date').val(purchaseDate);
            $('#edit_component_serial_invoice_number').val(decodeHtmlEntities(row.invoice_number));
            $('#edit_component_serial_purchase_cost').val(decodeHtmlEntities(row.purchase_cost || ''));
            $('#edit_component_serial_notes').val(decodeHtmlEntities(row.notes));
            $('#editComponentSerialModal').modal('show');
        });

        $(document).on('click', '.delete-serial', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (! confirm('{{ trans('general.are_you_sure') }}')) {
                return;
            }

            var id = $(this).data('id');
            var form = $('<form>', {
                method: 'POST',
                action: componentSerialDestroyUrlTemplate.replace('__SERIAL__', id)
            });
            form.append($('<input>', { type: 'hidden', name: '_token', value: '{{ csrf_token() }}' }));
            form.append($('<input>', { type: 'hidden', name: '_method', value: 'DELETE' }));
            $('body').append(form);
            form.submit();
        });
    </script>

    @include ('partials.bootstrap-table', ['exportFile' => 'component' . $snipe_component->name . '-export', 'search' => false])
@endsection
