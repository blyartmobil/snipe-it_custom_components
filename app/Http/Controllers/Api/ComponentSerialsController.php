<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Http\Transformers\ComponentSerialsTransformer;
use App\Models\Component;
use App\Models\ComponentSerial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComponentSerialsController extends Controller
{
    public function index(Request $request, Component $component): JsonResponse|array
    {
        $this->authorize('view', $component);

        $serials = $component->serials()->with('component');

        if ($request->input('status') === 'available') {
            $checkedOutIds = \Illuminate\Support\Facades\DB::table('components_assets')
                ->where('component_id', $component->id)
                ->whereNotNull('component_serial_id')
                ->pluck('component_serial_id');
            $serials->whereNotIn('id', $checkedOutIds);
        } elseif ($request->input('status') === 'checked_out') {
            $checkedOutIds = \Illuminate\Support\Facades\DB::table('components_assets')
                ->where('component_id', $component->id)
                ->whereNotNull('component_serial_id')
                ->pluck('component_serial_id');
            $serials->whereIn('id', $checkedOutIds);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $serials->where(function ($query) use ($search) {
                $query->where('serial', 'LIKE', '%'.$search.'%')
                    ->orWhere('notes', 'LIKE', '%'.$search.'%');
            });
        }

        $total = $serials->count();
        $offset = ($request->input('offset') > $total) ? $total : app('api_offset_value');
        $limit = app('api_limit_value');
        $order = $request->input('order') === 'asc' ? 'asc' : 'desc';
        $sort = in_array($request->input('sort'), ['serial', 'created_at', 'updated_at']) ? $request->input('sort') : 'serial';

        $serials = $serials->orderBy($sort, $order)->skip($offset)->take($limit)->get();

        return (new ComponentSerialsTransformer)->transformComponentSerials($serials, $total);
    }

    public function update(Request $request, Component $component, ComponentSerial $component_serial): JsonResponse
    {
        $this->authorize('update', $component);

        if ($component_serial->component_id !== $component->id) {
            return response()->json(Helper::formatStandardApiResponse('error', null, trans('admin/components/message.serial.not_found')));
        }

        $validator = Validator::make($request->all(), [
            'serial' => 'required|string|max:255|unique:component_serials,serial,'.$component_serial->id.',id,component_id,'.$component->id,
            'purchase_date' => 'nullable|date_format:Y-m-d',
            'invoice_number' => 'nullable|string|max:191',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(Helper::formatStandardApiResponse('error', $validator->errors()));
        }

        $component_serial->serial = $request->input('serial');
        $component_serial->purchase_date = $request->input('purchase_date');
        $component_serial->invoice_number = $request->input('invoice_number');
        $component_serial->notes = $request->input('notes');

        if ($component_serial->save()) {
            return response()->json(Helper::formatStandardApiResponse('success', (new ComponentSerialsTransformer)->transformComponentSerial($component_serial), trans('admin/components/message.serial.update.success')));
        }

        return response()->json(Helper::formatStandardApiResponse('error', null, trans('admin/components/message.serial.update.error')));
    }

    public function destroy(Component $component, ComponentSerial $component_serial): JsonResponse
    {
        $this->authorize('update', $component);

        if ($component_serial->component_id !== $component->id) {
            return response()->json(Helper::formatStandardApiResponse('error', null, trans('admin/components/message.serial.not_found')));
        }

        if ($component_serial->isCheckedOut()) {
            return response()->json(Helper::formatStandardApiResponse('error', null, trans('admin/components/message.serial.delete.checked_out')));
        }

        if ($component_serial->delete()) {
            return response()->json(Helper::formatStandardApiResponse('success', null, trans('admin/components/message.serial.delete.success')));
        }

        return response()->json(Helper::formatStandardApiResponse('error', null, trans('admin/components/message.serial.delete.error')));
    }
}
