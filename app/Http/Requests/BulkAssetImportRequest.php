<?php

namespace App\Http\Requests;

use App\Rules\AssetCannotBeCheckedOutToNondeployableStatus;
use App\Rules\UniqueUndeleted;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class BulkAssetImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Asset::class);
    }

    protected function getRedirectUrl(): string
    {
        return route('hardware.bulk-barcode.show');
    }

    public function rules(): array
    {
        $serialRules = ['required', 'string', 'max:255', new UniqueUndeleted('assets', 'serial')];

        return [
            'model_id' => 'required|integer|exists:models,id',
            'status_id' => ['required', 'integer', 'exists:status_labels,id', new AssetCannotBeCheckedOutToNondeployableStatus],
            'company_id' => 'nullable|integer|exists:companies,id',
            'rtd_location_id' => 'nullable|integer|exists:locations,id',
            'scanned_items' => 'required|array|min:1',
            'scanned_items.*.barcode' => $serialRules,
            'redirect_url' => 'nullable|string',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $barcodes = collect($this->input('scanned_items', []))
                ->pluck('barcode')
                ->map(fn ($barcode) => trim((string) $barcode))
                ->filter(fn ($barcode) => $barcode !== '');

            if ($barcodes->count() !== $barcodes->unique()->count()) {
                $validator->errors()->add(
                    'scanned_items',
                    trans('admin/hardware/message.bulk_barcode.duplicate_in_batch')
                );
            }

            foreach ($this->input('scanned_items', []) as $index => $item) {
                $barcode = trim((string) ($item['barcode'] ?? ''));

                if ($barcode === '') {
                    continue;
                }

                $exists = DB::table('assets')
                    ->whereNull('deleted_at')
                    ->where('serial', $barcode)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'scanned_items.'.$index.'.barcode',
                        trans('validation.unique_undeleted')
                    );
                }
            }
        });
    }
}
