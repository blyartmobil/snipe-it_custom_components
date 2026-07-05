<?php

namespace App\Http\Requests;

use App\Models\Component;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkComponentBarcodeImportRequest extends FormRequest
{
    use ValidatesComponentSerialInput;

    public function authorize(): bool
    {
        /** @var Component $component */
        $component = $this->route('component');

        return Gate::allows('update', $component);
    }

    public function prepareForValidation(): void
    {
        $this->prepareComponentSerialPurchaseCostsForValidation();
    }

    public function rules(): array
    {
        /** @var Component $component */
        $component = $this->route('component');

        return $this->scannedComponentSerialRules($component);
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
                    trans('admin/components/message.serial.bulk_import.duplicate_in_batch')
                );
            }
        });
    }
}
