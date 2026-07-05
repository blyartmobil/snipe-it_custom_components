<?php

namespace App\Http\Controllers\Components;

use App\Events\CheckoutableCheckedOut;
use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Component;
use App\Models\ComponentSerial;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComponentCheckoutController extends Controller
{
    /**
     * Returns a view that allows the checkout of a component to an asset.
     *
     * @throws AuthorizationException
     */
    public function create($id): View|RedirectResponse
    {
        if ($component = Component::find($id)) {

            $this->authorize('checkout', $component);

            if ($component->category) {

                if ($component->numRemaining() <= 0) {
                    return redirect()->route('components.index')
                        ->with('error', trans('admin/components/message.checkout.unavailable'));
                }

                $availableSerials = $component->availableSerials()->orderBy('serial')->get();

                return view('components/checkout', compact('component', 'availableSerials'))
                    ->with('snipe_component', $component);
            }

            return redirect()->route('components.edit', ['component' => $component->id])
                ->with('error', trans('general.invalid_item_category_single', ['type' => trans('general.component')]));
        }

        return redirect()->route('components.index')->with('error', trans('admin/components/message.not_found'));
    }

    /**
     * Validate and store checkout data.
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, $componentId): RedirectResponse
    {
        if (! $component = Component::find($componentId)) {
            return redirect()->route('components.index')->with('error', trans('admin/components/message.not_found'));
        }

        $this->authorize('checkout', $component);

        $isSerializedCheckout = $request->filled('component_serial_id');
        $assignedQty = $isSerializedCheckout ? 1 : (int) $request->input('assigned_qty');
        $max_to_checkout = $component->numRemaining();

        if ($isSerializedCheckout) {
            $serial = ComponentSerial::where('id', $request->input('component_serial_id'))
                ->where('component_id', $component->id)
                ->first();

            if (! $serial || $serial->isCheckedOut()) {
                return redirect()->back()->withInput()->with('error', trans('admin/components/message.checkout.serial_unavailable'));
            }
        }

        if ($max_to_checkout < $assignedQty) {
            return redirect()->back()->withInput()->with('error', trans('admin/components/message.checkout.unavailable', ['remaining' => $max_to_checkout, 'requested' => $assignedQty]));
        }

        $validatorRules = [
            'asset_id' => 'required|exists:assets,id',
        ];

        if ($isSerializedCheckout) {
            $validatorRules['component_serial_id'] = 'required|integer|exists:component_serials,id';
            $validatorRules['assigned_qty'] = 'nullable|numeric|min:1|max:1';
        } else {
            $validatorRules['assigned_qty'] = "required|numeric|min:1|digits_between:1,$max_to_checkout";
        }

        $validator = Validator::make($request->all(), $validatorRules);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $asset = Asset::find($request->input('asset_id'));

        if (! $component->canCheckoutTo($asset)) {
            return redirect()->route('components.checkout.show', $componentId)->with('error', trans('general.error_checkout_company_mismatch', [
                'item' => trans('general.component').' "'.$component->name.'"',
                'item_company' => $component->company?->name ?? trans('general.unassigned'),
                'target' => trans('general.asset').' "'.$asset->display_name.'"',
            ]));
        }

        $component->checkout_qty = $assignedQty;
        $component->asset_id = $request->input('asset_id');

        $pivotData = [
            'component_id' => $component->id,
            'created_by' => auth()->user()->id,
            'created_at' => date('Y-m-d H:i:s'),
            'assigned_qty' => $component->checkout_qty,
            'asset_id' => $request->input('asset_id'),
            'note' => $request->input('note'),
        ];

        if ($isSerializedCheckout) {
            $pivotData['component_serial_id'] = $request->input('component_serial_id');
        }

        $component->assets()->attach($component->id, $pivotData);

        event(new CheckoutableCheckedOut(
            $component,
            $asset,
            auth()->user(),
            $request->input('note'),
            [],
            $component->checkout_qty,
        ));

        $request->request->add(['checkout_to_type' => 'asset']);
        $request->request->add(['assigned_asset' => $asset->id]);

        session()->put(['redirect_option' => $request->input('redirect_option'), 'checkout_to_type' => $request->input('checkout_to_type')]);

        return Helper::getRedirectOption($request, $component->id, 'Components')
            ->with('success', trans('admin/components/message.checkout.success'));
    }
}
