<?php

namespace App\Http\Transformers;

use App\Helpers\Helper;
use App\Models\Component;
use App\Models\ComponentSerial;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class ComponentSerialsTransformer
{
    public function transformComponentSerials(Collection $serials, int $total): array
    {
        $array = [];

        foreach ($serials as $serial) {
            $array[] = self::transformComponentSerial($serial);
        }

        return (new DatatablesTransformer)->transformDatatables($array, $total);
    }

    public static function transformComponentSerial(ComponentSerial $serial): array
    {
        $asset = $serial->assignedAsset();
        $isCheckedOut = $serial->isCheckedOut();

        $array = [
            'id' => (int) $serial->id,
            'component_id' => (int) $serial->component_id,
            'serial' => e($serial->serial),
            'purchase_date' => Helper::getFormattedDateObject($serial->purchase_date, 'date'),
            'purchase_cost' => $serial->purchase_cost !== null ? Helper::formatCurrencyOutput($serial->purchase_cost) : null,
            'invoice_number' => e($serial->invoice_number),
            'notes' => e($serial->notes),
            'status' => $isCheckedOut ? trans('general.checked_out') : trans('general.available'),
            'status_label' => $isCheckedOut ? 'checkedout' : 'available',
            'assigned_asset' => $asset ? [
                'id' => (int) $asset->id,
                'name' => e($asset->present()->fullName),
                'type' => 'asset',
            ] : null,
            'created_at' => Helper::getFormattedDateObject($serial->created_at, 'datetime'),
            'updated_at' => Helper::getFormattedDateObject($serial->updated_at, 'datetime'),
        ];

        $component = $serial->component;

        $array['available_actions'] = [
            'update' => Gate::allows('update', $component),
            'delete' => Gate::allows('update', $component) && ! $isCheckedOut,
        ];

        return $array;
    }
}
