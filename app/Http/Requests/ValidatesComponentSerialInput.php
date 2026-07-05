<?php

namespace App\Http\Requests;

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
        ];
    }
}
