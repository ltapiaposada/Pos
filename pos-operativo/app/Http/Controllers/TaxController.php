<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaxRequest;
use App\Models\Setting;
use App\Models\Tax;

class TaxController extends Controller
{
    public function index()
    {
        $taxes = Tax::query()->withCount('products')->orderBy('name')->paginate(15);

        return view('taxes.index', compact('taxes'));
    }

    public function create()
    {
        return view('taxes.create');
    }

    public function store(TaxRequest $request)
    {
        Tax::query()->create($request->validated());

        return redirect()->route('taxes.index')->with('status', 'Impuesto creado.');
    }

    public function edit(Tax $tax)
    {
        return view('taxes.edit', compact('tax'));
    }

    public function update(TaxRequest $request, Tax $tax)
    {
        $tax->update($request->validated());
        $this->clearDefaultTaxIfUnavailable($tax);

        return redirect()->route('taxes.index')->with('status', 'Impuesto actualizado.');
    }

    public function destroy(Tax $tax)
    {
        if ($tax->products()->exists()) {
            return back()->withErrors(['tax' => 'No puedes eliminar un impuesto asignado a productos. Puedes desactivarlo.']);
        }

        $this->clearDefaultTaxIfUnavailable($tax, false);
        $tax->delete();

        return redirect()->route('taxes.index')->with('status', 'Impuesto eliminado.');
    }

    private function clearDefaultTaxIfUnavailable(Tax $tax, bool $onlyWhenInactive = true): void
    {
        if ($onlyWhenInactive && $tax->is_active) {
            return;
        }

        $setting = Setting::query()->where('key', 'business')->first();
        $business = is_array($setting?->value) ? $setting->value : [];

        if ((int) ($business['default_tax_id'] ?? 0) !== $tax->id) {
            return;
        }

        unset($business['default_tax_id']);
        $setting?->update(['value' => $business]);
        Setting::forgetValue('business', $tax->company_id);
    }
}
