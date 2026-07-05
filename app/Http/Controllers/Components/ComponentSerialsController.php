<?php

namespace App\Http\Controllers\Components;

use App\Http\Controllers\Controller;
use App\Models\Component;
use App\Models\ComponentSerial;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComponentSerialsController extends Controller
{
    /**
     * @throws AuthorizationException
     */
    public function update(Request $request, Component $component, ComponentSerial $component_serial): RedirectResponse
    {
        $this->authorize('update', $component);

        $redirectUrl = route('components.show', $component).'#serials';

        if ($component_serial->component_id !== $component->id) {
            return redirect()
                ->to($redirectUrl)
                ->with('error', trans('admin/components/message.serial.not_found'));
        }

        $validator = Validator::make($request->all(), [
            'serial' => 'required|string|max:255|unique:component_serials,serial,'.$component_serial->id.',id,component_id,'.$component->id,
            'purchase_date' => 'nullable|date_format:Y-m-d',
            'invoice_number' => 'nullable|string|max:191',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to($redirectUrl)
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $component_serial->serial = $validated['serial'];
        $component_serial->purchase_date = $validated['purchase_date'] ?? null;
        $component_serial->invoice_number = $validated['invoice_number'] ?? null;
        $component_serial->notes = $validated['notes'] ?? null;

        if ($component_serial->save()) {
            return redirect()
                ->to($redirectUrl)
                ->with('success', trans('admin/components/message.serial.update.success'));
        }

        return redirect()
            ->to($redirectUrl)
            ->with('error', trans('admin/components/message.serial.update.error'));
    }

    /**
     * @throws AuthorizationException
     */
    public function destroy(Component $component, ComponentSerial $component_serial): RedirectResponse
    {
        $this->authorize('update', $component);

        if ($component_serial->component_id !== $component->id) {
            return redirect()
                ->to(route('components.show', $component).'#serials')
                ->with('error', trans('admin/components/message.serial.not_found'));
        }

        if ($component_serial->isCheckedOut()) {
            return redirect()
                ->to(route('components.show', $component).'#serials')
                ->with('error', trans('admin/components/message.serial.delete.checked_out'));
        }

        if ($component_serial->delete()) {
            return redirect()
                ->to(route('components.show', $component).'#serials')
                ->with('success', trans('admin/components/message.serial.delete.success'));
        }

        return redirect()
            ->to(route('components.show', $component).'#serials')
            ->with('error', trans('admin/components/message.serial.delete.error'));
    }
}
