@extends('layouts.admin')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Configuracion del negocio</h1>
                <p class="page-subtitle">Datos fiscales, logo y preferencias</p>
            </div>
        </div>
    </div>

    <form action="{{ route('settings.update') }}" method="POST" class="mt-6 panel" enctype="multipart/form-data">
        <div class="panel-body">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="field-label">Logo</label>
                    <div class="mt-2 grid gap-4 lg:grid-cols-[220px,1fr] lg:items-start">
                        <div class="rounded-xl border border-base-200 bg-base-100 p-3">
                            <div class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Vista previa</div>
                            <div class="mt-2 flex h-28 items-center gap-3 rounded-xl border border-dashed border-base-200 bg-base-200/40 px-3">
                                <img
                                    src="{{ $business['logo_url'] ?? asset('images/product-placeholder.svg') }}"
                                    alt="{{ empty($business['logo_url']) ? 'Sin logo' : 'Logo' }}"
                                    class="h-16 w-16 rounded-lg border border-base-300 object-cover bg-base-100"
                                    id="logo-preview"
                                >
                                <div class="min-w-0">
                                    <div class="text-xs text-base-content/60">Nombre de empresa</div>
                                    <div class="truncate text-sm font-semibold" id="company-name-preview">{{ old('name', $business['name'] ?? config('app.name', 'Punto de venta')) }}</div>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center justify-center gap-2">
                                <span class="text-xs text-base-content/60" id="upload-status"></span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <label class="flex cursor-pointer items-center justify-between rounded-xl border-2 border-dashed border-base-300 bg-base-200/40 px-4 py-4 text-sm text-base-content/70 hover:border-primary/60">
                                <div>
                                    <div class="font-semibold text-base-content">Arrastra el logo aqui</div>
                                    <div class="text-xs text-base-content/60">o haz clic para seleccionar (PNG/JPG, max 2MB)</div>
                                </div>
                                <span class="badge badge-outline">Elegir archivo</span>
                                <input type="file" name="logo" accept="image/*" class="hidden" id="logo-input">
                            </label>
                            <p class="text-xs text-base-content/60">Al guardar, el POS registra el archivo y su ruta para esta compañía.</p>
                        </div>
                    </div>
                    @error('logo')
                        <p class="mt-2 text-xs text-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">QR de pago</label>
                    <div class="mt-2 grid gap-4 lg:grid-cols-[220px,1fr] lg:items-start">
                        <div class="rounded-xl border border-base-200 bg-base-100 p-3">
                            <div class="text-xs font-semibold uppercase tracking-wide text-base-content/60">Vista previa</div>
                            <div class="mt-2 flex h-28 items-center justify-center rounded-xl border border-dashed border-base-200 bg-base-200/40 px-3">
                                <img
                                    src="{{ $business['payment_qr_url'] ?? asset('images/payment-qr-sample.svg') }}"
                                    alt="{{ empty($business['payment_qr_url']) ? 'Sin QR' : 'QR de pago' }}"
                                    class="h-20 w-20 rounded-lg border border-base-300 object-cover bg-base-100"
                                    id="qr-preview"
                                >
                            </div>
                            <div class="mt-3 flex items-center justify-center gap-2">
                                <span class="text-xs text-base-content/60" id="qr-upload-status"></span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <label class="flex cursor-pointer items-center justify-between rounded-xl border-2 border-dashed border-base-300 bg-base-200/40 px-4 py-4 text-sm text-base-content/70 hover:border-primary/60">
                                <div>
                                    <div class="font-semibold text-base-content">Arrastra el QR aqui</div>
                                    <div class="text-xs text-base-content/60">o haz clic para seleccionar (PNG/JPG, max 2MB)</div>
                                </div>
                                <span class="badge badge-outline">Elegir archivo</span>
                                <input type="file" name="payment_qr" accept="image/*" class="hidden" id="qr-input">
                            </label>
                            <p class="text-xs text-base-content/60">Al guardar, el POS registra el archivo y su ruta para esta compañía.</p>
                        </div>
                    </div>
                    @error('payment_qr')
                        <p class="mt-2 text-xs text-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">Nombre del negocio <span class="text-base-content/50">(Administración)</span></label>
                    <input value="{{ $business['name'] ?? '' }}" class="input input-bordered w-full" readonly>
                </div>
                <div>
                    <label class="field-label">NIT <span class="text-base-content/50">(Administración)</span></label>
                    <input value="{{ $business['nit'] ?? '' }}" class="input input-bordered w-full" readonly>
                </div>
                <div>
                    <label class="field-label">Teléfono <span class="text-base-content/50">(Administración)</span></label>
                    <input value="{{ $business['phone'] ?? '' }}" class="input input-bordered w-full" readonly>
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">Correo <span class="text-base-content/50">(Administración)</span></label>
                    <input value="{{ $business['email'] ?? '' }}" class="input input-bordered w-full" readonly>
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">Dirección <span class="text-base-content/50">(Administración)</span></label>
                    <input value="{{ $business['address'] ?? '' }}" class="input input-bordered w-full" readonly>
                </div>
                <div class="sm:col-span-2">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div><label class="field-label">Paleta de colores</label><p class="text-xs text-base-content/60">Se aplica al POS y a la tienda e-commerce de esta empresa.</p></div>
                        <span class="badge badge-outline">Diseño de marca</span>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($palettes as $key => $palette)
                            <label
                                data-palette-card
                                data-primary="{{ $palette['primary'] }}"
                                data-primary-hover="{{ $palette['primary_hover'] }}"
                                data-primary-dark="{{ $palette['primary_dark'] }}"
                                data-secondary="{{ $palette['secondary'] }}"
                                data-accent="{{ $palette['accent'] }}"
                                class="relative cursor-pointer overflow-hidden rounded-2xl border p-4 transition hover:-translate-y-0.5 hover:border-primary/60 hover:shadow-md {{ old('color_palette', $selectedPalette) === $key ? 'border-primary bg-primary/5 ring-1 ring-primary/20' : 'border-base-300 bg-base-100' }}"
                            >
                                <input class="peer sr-only" type="radio" name="color_palette" value="{{ $key }}" @checked(old('color_palette', $selectedPalette) === $key)>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold">{{ $palette['name'] }}</p>
                                        <p class="mt-1 text-xs leading-5 text-base-content/60">{{ $palette['description'] }}</p>
                                    </div>
                                    <span class="h-5 w-5 shrink-0 rounded-full border-4 border-base-100 shadow-sm ring-1 ring-base-300 peer-checked:ring-primary" style="background-color: {{ $palette['primary'] }}"></span>
                                </div>
                                <div class="mt-4 grid grid-cols-3 gap-2">
                                    @foreach(['primary' => 'Principal', 'secondary' => 'Secundario 1', 'accent' => 'Secundario 2'] as $color => $label)
                                        <div class="overflow-hidden rounded-xl border border-black/10 bg-base-100 shadow-sm">
                                            <span class="block h-11" style="background-color: {{ $palette[$color] }}"></span>
                                            <span class="block px-2 py-1.5 text-[10px] font-semibold leading-4 text-base-content/70">
                                                {{ $label }}<br><code class="font-normal text-base-content/55">{{ $palette[$color] }}</code>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-base-content/60">Al seleccionar una paleta verás el cambio de los controles principales antes de guardarla.</p>
                    @error('color_palette')<p class="mt-2 text-xs text-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="field-label">Moneda</label>
                    <input name="currency" value="{{ old('currency', $business['currency'] ?? config('pos.default_currency')) }}" class="input input-bordered w-full" required>
                </div>
                <div>
                    <label class="field-label">Envio fijo e-commerce</label>
                    <input
                        name="ecommerce_flat_shipping"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('ecommerce_flat_shipping', $business['ecommerce_flat_shipping'] ?? config('pos.ecommerce_flat_shipping', 0)) }}"
                        class="input input-bordered w-full"
                    >
                    @error('ecommerce_flat_shipping')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="field-label">Impuesto por defecto</label>
                    <select name="default_tax_id" class="select select-bordered w-full">
                        <option value="">Sin impuesto</option>
                        @foreach ($taxes as $tax)
                            <option value="{{ $tax->id }}" @selected(old('default_tax_id', $business['default_tax_id'] ?? null) == $tax->id)>{{ $tax->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="field-label">Cupones e-commerce</label>
                    <textarea
                        name="ecommerce_coupons_text"
                        rows="4"
                        class="textarea textarea-bordered w-full"
                        placeholder="BIENVENIDO10=10&#10;PROMO15=15"
                    >{{ old('ecommerce_coupons_text', $ecommerceCouponsText) }}</textarea>
                    <p class="mt-1 text-xs text-base-content/60">Un cupon por linea con formato <code>CODIGO=PORCENTAJE</code>.</p>
                    @error('ecommerce_coupons')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                    @enderror
                    @error('ecommerce_coupons.*')
                        <p class="text-xs text-error mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" class="checkbox checkbox-primary" name="allow_negative_stock" value="1" @checked(old('allow_negative_stock', $business['allow_negative_stock'] ?? false))>
                        Permitir stock negativo
                    </label>
                </div>
            </div>

            <div class="mt-6 flex gap-2">
                <button class="btn btn-primary">Guardar</button>
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Cancelar</a>
            </div>
        </div>
    </form>

    <script>
        (function () {
            const logoInput = document.getElementById('logo-input');
            const logoPreview = document.getElementById('logo-preview');
            const statusEl = document.getElementById('upload-status');
            const qrInput = document.getElementById('qr-input');
            const qrPreview = document.getElementById('qr-preview');
            const qrStatusEl = document.getElementById('qr-upload-status');
            const companyNameInput = document.querySelector('input[name=\"name\"]');
            const companyNamePreview = document.getElementById('company-name-preview');
            const paletteInputs = document.querySelectorAll('input[name="color_palette"]');

            function colorToRgb(hex) {
                const value = String(hex || '').replace('#', '');
                if (!/^[0-9a-f]{6}$/i.test(value)) return '';
                return [0, 2, 4].map(function (offset) {
                    return parseInt(value.slice(offset, offset + 2), 16);
                }).join(' ');
            }

            paletteInputs.forEach(function (input) {
                input.addEventListener('change', function () {
                    paletteInputs.forEach(function (option) {
                        const card = option.closest('[data-palette-card]');
                        if (!card) return;
                        const selected = option.checked;
                        card.classList.toggle('border-primary', selected);
                        card.classList.toggle('bg-primary/5', selected);
                        card.classList.toggle('ring-1', selected);
                        card.classList.toggle('ring-primary/20', selected);
                        card.classList.toggle('border-base-300', !selected);
                        card.classList.toggle('bg-base-100', !selected);
                    });

                    const card = input.closest('[data-palette-card]');
                    if (!card) return;
                    const root = document.documentElement;
                    const isDarkMode = root.getAttribute('data-theme') === 'posdark';
                    const primary = isDarkMode ? (card.dataset.primaryDark || card.dataset.primary) : card.dataset.primary;
                    root.style.setProperty('--primary', colorToRgb(primary));
                    root.style.setProperty('--primary-hover', colorToRgb(card.dataset.primaryHover));
                    root.style.setProperty('--secondary', colorToRgb(card.dataset.secondary));
                    root.style.setProperty('--accent', colorToRgb(card.dataset.accent));
                    root.style.setProperty('--palette-primary', card.dataset.primary);
                    root.style.setProperty('--palette-primary-hover', card.dataset.primaryHover);
                    root.style.setProperty('--palette-primary-dark', card.dataset.primaryDark);
                    root.style.setProperty('--palette-secondary', card.dataset.secondary);
                    root.style.setProperty('--palette-accent', card.dataset.accent);
                    root.style.setProperty('--bs-primary', primary);
                    root.style.setProperty('--bs-primary-rgb', colorToRgb(primary).replaceAll(' ', ', '));
                    root.style.setProperty('--bs-secondary', card.dataset.secondary);
                    root.style.setProperty('--bs-secondary-rgb', colorToRgb(card.dataset.secondary).replaceAll(' ', ', '));
                });
            });

            function bindPreview(input, preview, altText) {
                if (!input || !preview) {
                    return;
                }

                input.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    if (!file) {
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        preview.src = e.target.result;
                        preview.alt = altText;
                    };
                    reader.readAsDataURL(file);
                });
            }

            function bindSelectionStatus(input, statusNode, readyLabel) {
                if (!input || !statusNode) {
                    return;
                }

                input.addEventListener('change', function () {
                    const file = input.files && input.files[0];
                    statusNode.textContent = file ? readyLabel : '';
                });
            }

            bindPreview(logoInput, logoPreview, 'Logo');
            bindPreview(qrInput, qrPreview, 'QR de pago');

            if (companyNameInput && companyNamePreview) {
                companyNameInput.addEventListener('input', function () {
                    companyNamePreview.textContent = companyNameInput.value.trim() || '{{ config('app.name', 'Punto de venta') }}';
                });
            }

            bindSelectionStatus(
                logoInput,
                statusEl,
                'Logo listo. Presiona Guardar.'
            );

            bindSelectionStatus(
                qrInput,
                qrStatusEl,
                'QR listo. Presiona Guardar.'
            );
        })();
    </script>
@endsection
