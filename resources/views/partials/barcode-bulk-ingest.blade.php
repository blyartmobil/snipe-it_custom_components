@php
    use Illuminate\Support\Str;

    $formId = $formId ?? 'barcode-bulk-ingest-form';
    $tableId = $tableId ?? 'barcode-bulk-ingest-table';
    $scannerId = $scannerId ?? 'barcode-bulk-scanner-input';
    $instanceId = $instanceId ?? 'default';

    $normalizedColumns = collect($extraColumns ?? [])->map(function ($column) {
        if (is_string($column)) {
            return [
                'key' => Str::snake(str_replace(' ', '_', $column)),
                'label' => $column,
                'source' => null,
            ];
        }

        return [
            'key' => $column['key'] ?? Str::snake(str_replace(' ', '_', $column['label'] ?? 'field')),
            'label' => $column['label'] ?? ($column['key'] ?? 'Field'),
            'source' => $column['source'] ?? null,
            'submit' => $column['submit'] ?? true,
        ];
    })->values()->all();
@endphp

@if (! empty($redirectUrl))
    <input type="hidden" name="redirect_url" value="{{ $redirectUrl }}">
@endif

@isset($globalFields)
    @foreach ($globalFields as $fieldName => $fieldValue)
        <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}" class="barcode-bulk-global-field" data-field-name="{{ $fieldName }}">
    @endforeach
@endisset

@if (! empty($defaultsSlot))
    <x-form.legend>{{ trans('general.barcode_bulk_defaults_legend') }}</x-form.legend>

    <div class="barcode-bulk-ingest-defaults">
        {!! $defaultsSlot !!}
    </div>
@else
    <div class="barcode-bulk-ingest-defaults"></div>
@endif

<x-form.legend>{{ trans('general.barcode_bulk_scan_legend') }}</x-form.legend>

<div class="form-group {{ $errors->has('scanned_items') ? 'has-error' : '' }}">
    <label for="{{ $scannerId }}" class="col-md-3 control-label">{{ trans('general.barcode_bulk_scan_label') }}</label>
    <div class="col-md-7">
        <input
            type="text"
            class="form-control barcode-bulk-scanner-input"
            id="{{ $scannerId }}"
            autocomplete="off"
            placeholder="{{ trans('general.barcode_bulk_scan_placeholder') }}"
            aria-label="{{ trans('general.barcode_bulk_scan_label') }}"
        >
        {!! $errors->first('scanned_items', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
        {!! $errors->first('scanned_items.*.barcode', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
    </div>
</div>

<div class="form-group">
    <div class="col-md-7 col-md-offset-3">
        <p class="help-block barcode-bulk-queue-count" data-count-template="{{ trans('general.barcode_bulk_queue_count') }}">
            {{ trans('general.barcode_bulk_queue_count', ['count' => 0]) }}
        </p>

        <div class="table-responsive">
            <table class="table table-striped" id="{{ $tableId }}">
                <thead>
                    <tr>
                        <th>{{ trans('general.barcode_bulk_scanned_barcode') }}</th>
                        @foreach ($normalizedColumns as $column)
                            <th>{{ $column['label'] }}</th>
                        @endforeach
                        <th>{{ trans('table.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="barcode-bulk-ingest-rows"></tbody>
            </table>
        </div>
    </div>
</div>

@once
    @push('js')
        <script nonce="{{ csrf_token() }}">
            (function ($) {
                'use strict';

                function normalizeColumnConfig(columns) {
                    return (columns || []).map(function (column) {
                        if (typeof column === 'string') {
                            return {
                                key: column.toLowerCase().replace(/\s+/g, '_'),
                                label: column,
                                source: null,
                            };
                        }

                        return {
                            key: column.key,
                            label: column.label || column.key,
                            source: column.source || null,
                            submit: column.submit !== false,
                        };
                    });
                }

                function decodeHtml(value) {
                    if (value === null || value === undefined) {
                        return '';
                    }

                    var textarea = document.createElement('textarea');
                    textarea.innerHTML = value;
                    return textarea.value;
                }

                function readDefaultFieldValue($form, column) {
                    var $source;

                    if (column.source) {
                        $source = $form.find(column.source).first();
                    } else {
                        $source = $form.find('[data-barcode-field="' + column.key + '"]').first();
                    }

                    if (!$source.length) {
                        $source = $form.find('.barcode-bulk-ingest-defaults [name="' + column.key + '"]').first();
                    }

                    if (!$source.length) {
                        return '';
                    }

                    if ($source.is('select')) {
                        return $source.find('option:selected').text().trim();
                    }

                    return ($source.val() || '').toString().trim();
                }

                function readDefaultFieldSubmitValue($form, column) {
                    var $source;

                    if (column.source) {
                        $source = $form.find(column.source).first();
                    } else {
                        $source = $form.find('[data-barcode-field="' + column.key + '"]').first();
                    }

                    if (!$source.length) {
                        $source = $form.find('.barcode-bulk-ingest-defaults [name="' + column.key + '"]').first();
                    }

                    if (!$source.length) {
                        return '';
                    }

                    return ($source.val() || '').toString().trim();
                }

                function updateQueueCount($form) {
                    var count = $form.find('.barcode-bulk-ingest-rows tr').length;
                    var template = $form.find('.barcode-bulk-queue-count').data('count-template');

                    $form.find('.barcode-bulk-queue-count').text(template.replace(':count', count));
                }

                function reindexRows($form) {
                    $form.find('.barcode-bulk-ingest-rows tr').each(function (index) {
                        $(this).attr('data-row-index', index);
                        $(this).find('[data-barcode-input]').each(function () {
                            var field = $(this).data('barcode-input');
                            $(this).attr('name', 'scanned_items[' + index + '][' + field + ']');
                        });
                    });

                    updateQueueCount($form);
                }

                function barcodeExistsInQueue($form, barcode) {
                    var exists = false;

                    $form.find('.barcode-bulk-ingest-rows input[data-barcode-input="barcode"]').each(function () {
                        if ($(this).val() === barcode) {
                            exists = true;
                            return false;
                        }
                    });

                    return exists;
                }

                window.initBarcodeBulkIngest = function (formSelector, columns, options) {
                    options = options || {};
                    var normalizedColumns = normalizeColumnConfig(columns);
                    var $form = $(formSelector);

                    if (!$form.length || $form.data('barcode-bulk-bound')) {
                        return;
                    }

                    $form.data('barcode-bulk-bound', true);

                    var duplicateMessage = options.duplicateMessage || @json(trans('general.barcode_bulk_duplicate'));
                    var emptyQueueMessage = options.emptyQueueMessage || @json(trans('general.barcode_bulk_empty_queue'));

                    $form.on('keydown', '.barcode-bulk-scanner-input', function (event) {
                        if (event.key !== 'Enter') {
                            return;
                        }

                        event.preventDefault();

                        var barcode = $(this).val().trim();

                        if (barcode === '') {
                            return;
                        }

                        if (barcodeExistsInQueue($form, barcode)) {
                            window.alert(duplicateMessage);
                            $(this).val('').trigger('focus');
                            return;
                        }

                        if (typeof options.beforeRowAdded === 'function') {
                            var allow = options.beforeRowAdded({
                                form: $form,
                                barcode: barcode,
                                columns: normalizedColumns,
                            });

                            if (allow === false) {
                                return;
                            }
                        }

                        var rowIndex = $form.find('.barcode-bulk-ingest-rows tr').length;
                        var $row = $('<tr></tr>').attr('data-row-index', rowIndex);

                        $row.append($('<td></td>').addClass('barcode-bulk-display-barcode').text(barcode));
                        $row.append($('<input>', {
                            type: 'hidden',
                            'data-barcode-input': 'barcode',
                            name: 'scanned_items[' + rowIndex + '][barcode]',
                            value: barcode,
                        }));

                        normalizedColumns.forEach(function (column) {
                            var displayValue = decodeHtml(readDefaultFieldValue($form, column));
                            var submitValue = readDefaultFieldSubmitValue($form, column);

                            $row.append(
                                $('<td></td>')
                                    .addClass('barcode-bulk-display-' + column.key)
                                    .text(displayValue)
                            );

                            if (column.submit !== false) {
                                $row.append($('<input>', {
                                    type: 'hidden',
                                    'data-barcode-input': column.key,
                                    name: 'scanned_items[' + rowIndex + '][' + column.key + ']',
                                    value: submitValue,
                                }));
                            }
                        });

                        $row.append(
                            $('<td></td>').html(
                                '<button type="button" class="btn btn-sm btn-danger barcode-bulk-remove-row" title="' + @json(trans('general.barcode_bulk_remove')) + '">'
                                + '<i class="fas fa-trash" aria-hidden="true"></i><span class="sr-only">' + @json(trans('general.barcode_bulk_remove')) + '</span></button>'
                            )
                        );

                        $form.find('.barcode-bulk-ingest-rows').append($row);
                        reindexRows($form);

                        $(this).val('').trigger('focus');
                    });

                    $form.on('click', '.barcode-bulk-remove-row', function (event) {
                        event.preventDefault();
                        $(this).closest('tr').remove();
                        reindexRows($form);
                    });

                    $form.on('submit', function (event) {
                        if ($form.find('.barcode-bulk-ingest-rows tr').length === 0) {
                            event.preventDefault();
                            window.alert(emptyQueueMessage);
                            $form.find('.barcode-bulk-scanner-input').trigger('focus');
                        }
                    });
                };
            })(jQuery);
        </script>
    @endpush
@endonce

@push('js')
    <script nonce="{{ csrf_token() }}">
        $(function () {
            initBarcodeBulkIngest('#{{ $formId }}', @json($normalizedColumns));
        });
    </script>
@endpush
