@include('partials.forms.edit.company-select', [
    'translated_name' => trans('general.company'),
    'fieldname' => 'company_id',
])

@include('partials.forms.edit.model-select', [
    'translated_name' => trans('admin/hardware/form.model'),
    'fieldname' => 'model_id',
    'field_req' => true,
])

<div class="form-group {{ $errors->has('status_id') ? ' has-error' : '' }}">
    <label for="status_id" class="col-md-3 control-label">{{ trans('admin/hardware/form.status') }}</label>
    <div class="col-md-7">
        <x-input.select
            name="status_id"
            id="status_id"
            :options="$statuslabel_list"
            :selected="old('status_id')"
            style="width: 100%;"
            aria-label="status_id"
            required
        />
        {!! $errors->first('status_id', '<span class="alert-msg" aria-hidden="true"><i class="fas fa-times" aria-hidden="true"></i> :message</span>') !!}
    </div>
</div>

@include('partials.forms.edit.location-select', [
    'translated_name' => trans('admin/hardware/form.default_location'),
    'fieldname' => 'rtd_location_id',
])

<div class="form-group">
    <div class="col-md-7 col-md-offset-3">
        <p class="help-block">{{ trans('admin/hardware/general.bulk_barcode_import_help') }}</p>
    </div>
</div>
