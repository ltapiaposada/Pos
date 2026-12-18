@extends('layouts.admin')

@section('title', 'Configurar referidos')

@section('content')
    @php
        $selectedServices = collect(old('qualifying_product_ids', $settings->qualifyingProductIds()))->map(fn ($id) => (int) $id)->all();
        $productSelect = function (string $name, $current) use ($rewardProducts) {
            $current = (int) old($name, $current);
            $html = '<select name="'.$name.'" class="select select-bordered w-full"><option value="">Ninguno (el cajero aplica el beneficio)</option>';
            foreach ($rewardProducts as $product) {
                $html .= '<option value="'.$product->id.'"'.($current === $product->id ? ' selected' : '').'>'.e($product->name).' · $'.number_format((float) $product->sale_price, 0).'</option>';
            }

            return $html.'</select>';
        };
        $error = fn (string $field) => $errors->has($field) ? '<p class="mt-1 text-xs text-error">'.e($errors->first($field)).'</p>' : '';
    @endphp

    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Configurar referidos</h1>
                <p class="page-subtitle">Define qué gana quien recomienda, el descuento de bienvenida del amigo y cuánto tiempo duran.</p>
            </div>
            <div class="page-actions"><a class="btn btn-outline btn-sm" href="{{ route('loyalty.index') }}"><i class="fa-solid fa-arrow-left"></i> Volver</a></div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-4 alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><span>Revisa los campos marcados.</span></div>
    @endif

    <form method="POST" action="{{ route('loyalty.settings.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('PUT')

        @if ($supportsStars)
            <section class="panel">
                <div class="border-b border-base-200/80 px-5 py-4 sm:px-6">
                    <p class="font-semibold"><i class="fa-solid fa-star text-warning"></i> Estrellas por servicio</p>
                    <p class="mt-1 text-sm text-base-content/60">El cliente gana una estrella por cada servicio pagado (por ejemplo, cada motilada). Al completar las estrellas recibe el premio.</p>
                </div>
                <div class="panel-body form-grid">
                    <div class="sm:col-span-2">
                        <input type="hidden" name="stars_enabled" value="0">
                        <label class="label cursor-pointer justify-start gap-3">
                            <input type="checkbox" name="stars_enabled" value="1" class="toggle toggle-primary" @checked(old('stars_enabled', $settings->stars_enabled))>
                            <span class="label-text font-medium">Activar estrellas</span>
                        </label>
                    </div>
                    <div>
                        <label class="field-label">Estrellas para ganar el premio</label>
                        <input type="number" min="1" max="100" name="stars_required" value="{{ old('stars_required', $settings->stars_required) }}" class="input input-bordered w-full" required>
                        {!! $error('stars_required') !!}
                    </div>
                    <div>
                        <label class="field-label">Premio</label>
                        <input name="star_reward_title" value="{{ old('star_reward_title', $settings->star_reward_title) }}" maxlength="120" placeholder="Ej: Corte gratis, Barba gratis" class="input input-bordered w-full" required>
                        {!! $error('star_reward_title') !!}
                    </div>
                    <div>
                        <label class="field-label">Servicio o producto que se regala</label>
                        {!! $productSelect('star_reward_product_id', $settings->star_reward_product_id) !!}
                        <p class="mt-1 text-xs text-base-content/60">Si lo eliges, el POS lo deja en $0 automáticamente al canjear.</p>
                    </div>
                    <div>
                        <label class="field-label">Las estrellas vencen a los (días)</label>
                        <input type="number" min="1" max="3650" name="stars_validity_days" value="{{ old('stars_validity_days', $settings->stars_validity_days) }}" placeholder="Sin vencimiento" class="input input-bordered w-full">
                        {!! $error('stars_validity_days') !!}
                    </div>
                    <div>
                        <label class="field-label">El premio vence a los (días)</label>
                        <input type="number" min="1" max="3650" name="star_reward_validity_days" value="{{ old('star_reward_validity_days', $settings->star_reward_validity_days) }}" placeholder="Sin vencimiento" class="input input-bordered w-full">
                        {!! $error('star_reward_validity_days') !!}
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label">Servicios que dan estrella</label>
                        @if ($services->isEmpty())
                            <p class="text-sm text-base-content/60">No hay servicios activos. Crea servicios en Catálogo para que sumen estrellas.</p>
                        @else
                            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($services as $service)
                                    <label class="label cursor-pointer justify-start gap-2 rounded-lg border border-base-200 px-3 py-2">
                                        <input type="checkbox" name="qualifying_product_ids[]" value="{{ $service->id }}" class="checkbox checkbox-sm" @checked(in_array($service->id, $selectedServices, true))>
                                        <span class="label-text">{{ $service->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-base-content/60">Si no marcas ninguno, todos los servicios dan estrella.</p>
                        @endif
                    </div>
                </div>
            </section>
        @else
            <input type="hidden" name="stars_enabled" value="0">
            <input type="hidden" name="stars_required" value="{{ $settings->stars_required }}">
            <input type="hidden" name="star_reward_title" value="{{ $settings->star_reward_title }}">
        @endif

        <section class="panel">
            <div class="border-b border-base-200/80 px-5 py-4 sm:px-6">
                <p class="font-semibold"><i class="fa-solid fa-user-plus text-primary"></i> Referidos</p>
                <p class="mt-1 text-sm text-base-content/60">El cliente comparte su enlace desde la tienda. Cuando sus amigos se registran y pagan su primera compra, suma amigos hasta ganar el premio.</p>
            </div>
            <div class="panel-body form-grid">
                <div class="sm:col-span-2">
                    <input type="hidden" name="referrals_enabled" value="0">
                    <label class="label cursor-pointer justify-start gap-3">
                        <input type="checkbox" name="referrals_enabled" value="1" class="toggle toggle-primary" @checked(old('referrals_enabled', $settings->referrals_enabled))>
                        <span class="label-text font-medium">Activar referidos</span>
                    </label>
                </div>
                <div>
                    <label class="field-label">Amigos que debe traer para ganar el premio</label>
                    <input type="number" min="1" max="50" name="referrals_required" value="{{ old('referrals_required', $settings->referrals_required ?: 1) }}" class="input input-bordered w-full" required>
                    <p class="mt-1 text-xs text-base-content/60">Ej: 3 = cuando 3 amigos paguen su primera compra, el cliente gana el premio.</p>
                    {!! $error('referrals_required') !!}
                </div>
                <div>
                    <label class="field-label">Premio para quien recomienda</label>
                    <input name="referrer_reward_title" value="{{ old('referrer_reward_title', $settings->referrer_reward_title) }}" maxlength="120" placeholder="Ej: Bono de $20.000, producto gratis" class="input input-bordered w-full" required>
                    {!! $error('referrer_reward_title') !!}
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">Producto que se regala</label>
                    {!! $productSelect('referrer_reward_product_id', $settings->referrer_reward_product_id) !!}
                    <p class="mt-1 text-xs text-base-content/60">Al aplicar el premio en el POS, este producto sale como regalo a $0.</p>
                </div>
                <div>
                    <label class="field-label">Descuento de bienvenida para el amigo</label>
                    <select name="referred_discount_type" class="select select-bordered w-full">
                        <option value="" @selected(! old('referred_discount_type', $settings->referred_discount_type))>Sin descuento</option>
                        <option value="percent" @selected(old('referred_discount_type', $settings->referred_discount_type) === 'percent')>Porcentaje (%)</option>
                        <option value="fixed" @selected(old('referred_discount_type', $settings->referred_discount_type) === 'fixed')>Valor fijo ($)</option>
                    </select>
                </div>
                <div>
                    <label class="field-label">Valor del descuento</label>
                    <input type="number" min="0" step="0.01" name="referred_discount_value" value="{{ old('referred_discount_value', (float) $settings->referred_discount_value ?: '') }}" placeholder="Ej: 10" class="input input-bordered w-full">
                    <p class="mt-1 text-xs text-base-content/60">Se aplica solo en la primera factura del amigo.</p>
                    {!! $error('referred_discount_value') !!}
                </div>
                <div>
                    <label class="field-label">Días que tiene el amigo para su primera compra</label>
                    <input type="number" min="1" max="3650" name="referral_validity_days" value="{{ old('referral_validity_days', $settings->referral_validity_days) }}" placeholder="Sin límite" class="input input-bordered w-full">
                    {!! $error('referral_validity_days') !!}
                </div>
                <div>
                    <label class="field-label">Los premios y descuentos vencen a los (días)</label>
                    <input type="number" min="1" max="3650" name="referral_reward_validity_days" value="{{ old('referral_reward_validity_days', $settings->referral_reward_validity_days) }}" placeholder="Sin vencimiento" class="input input-bordered w-full">
                    {!! $error('referral_reward_validity_days') !!}
                </div>
            </div>
        </section>

        <div class="flex gap-2">
            <button class="btn btn-primary">Guardar configuración</button>
            <a href="{{ route('loyalty.index') }}" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
@endsection
