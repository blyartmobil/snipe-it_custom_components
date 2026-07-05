<?php

namespace App\Http\Requests;

use App\Helpers\Helper;
use App\Models\Component;
use Illuminate\Validation\Rule;

trait ValidatesComponentSerialInput
{
    /**
     * @return array<string, string>
     */
    protected function componentSerialRules(): array
    {
        return [
            'serials' => 'nullable|array',
            'serials.*.id' => 'nullable|integer|exists:component_serials,id',
            'serials.*.serial' => 'nullable|string|max:255',
            'serials.*.purchase_date' => 'nullable|date_format:Y-m-d',
            'serials.*.invoice_number' => 'nullable|string|max:191',
            'serials.*.purchase_cost' => 'nullable|numeric|gte:0|max:99999999999999999.99',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function scannedComponentSerialRules(Component $component): array
    {
        return [
            'scanned_items' => 'required|array|min:1',
            'scanned_items.*.barcode' => [
                'required',
                'string',
                'max:255',
                Rule::unique('component_serials', 'serial')->where(fn ($query) => $query->where('component_id', $component->id)),
            ],
            'scanned_items.*.purchase_date' => 'nullable|date_format:Y-m-d',
            'scanned_items.*.invoice_number' => 'nullable|string|max:191',
            'scanned_items.*.purchase_cost' => 'nullable|numeric|gte:0|max:99999999999999999.99',
            'redirect_url' => 'nullable|string',
        ];
    }

    protected function prepareComponentSerialPurchaseCostsForValidation(): void
    {
        if ($this->has('serials') && is_array($this->input('serials'))) {
            $serials = $this->input('serials');

            foreach ($serials as $index => $serial) {
                if (! is_array($serial) || ! array_key_exists('purchase_cost', $serial)) {
                    continue;
                }

                $serials[$index]['purchase_cost'] = self::parsePurchaseCostInput($serial['purchase_cost']);
            }

            $this->merge(['serials' => $serials]);
        }

        if ($this->has('scanned_items') && is_array($this->input('scanned_items'))) {
            $scannedItems = $this->input('scanned_items');

            foreach ($scannedItems as $index => $item) {
                if (! is_array($item) || ! array_key_exists('purchase_cost', $item)) {
                    continue;
                }

                $scannedItems[$index]['purchase_cost'] = self::parsePurchaseCostInput($item['purchase_cost']);
            }

            $this->merge(['scanned_items' => $scannedItems]);
        }
    }

    protected static function parsePurchaseCostInput(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_float($value) || is_int($value)) {
            return $value;
        }

        if (! preg_match('/^[\d.,\$\s]+$/', (string) $value)) {
            return $value;
        }

        return Helper::ParseCurrency($value);
    }
}
