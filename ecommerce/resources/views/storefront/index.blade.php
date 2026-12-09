@extends('storefront.layouts.app')

@push('styles')
.hero{position:relative;overflow:hidden;background:var(--forest);color:#fff}.hero__inner{position:relative;z-index:1;max-width:1280px;margin:auto;padding:80px 48px 56px;display:grid;grid-template-columns:1.15fr .7fr;gap:60px;align-items:end}.hero__motif{position:absolute;right:-10px;top:0;width:255px;height:250px;display:grid;grid-template-columns:repeat(2,1fr);opacity:.35;pointer-events:none}.hero__motif span{border:7px solid #fff;border-radius:48px}.hero__eyebrow{margin-bottom:18px;color:#fff;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;opacity:.76}.hero h1{max-width:12ch;margin:0;font-size:48px;font-weight:560;line-height:1.1}.hero p{max-width:42ch;margin:18px 0 0;color:#fff;font-size:16.5px;line-height:1.55;opacity:.86}.search{max-width:480px;margin-top:30px;padding:5px;border-radius:var(--radius);background:#fff;display:flex;gap:8px}.search input{min-width:0;flex:1;border:0;outline:0;padding:11px 14px;color:#15181d}.search button,.add{border:0;border-radius:6px;background:var(--forest);color:#fff;font-weight:700}.search button{padding:0 22px}.hero-panel{border-radius:var(--radius-m);background:var(--forest-tint);color:var(--ink);padding:24px}.hero-panel__kicker{font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--forest-dark)}.hero-panel__figure{margin-top:6px;font-family:Fraunces,Georgia,serif;font-size:42px;line-height:1}.hero-panel__label{margin-top:5px;color:var(--soft);font-size:13px}.hero-panel hr{border:0;border-top:1px solid var(--gold-tint);margin:16px 0}.hero-panel li{padding:5px 0;list-style:none;color:var(--soft);font-size:13px}.discover,.categories,.catalog,.story{max-width:1280px;margin:auto;padding-left:48px;padding-right:48px}.discover{padding-top:44px}.discover h2{margin:0 0 20px;font-size:20px}.discover__row{display:grid;grid-template-columns:repeat(6,1fr);gap:14px}.discover__tile{border:1px solid var(--line);border-radius:var(--radius);background:var(--paper);padding:20px 10px;display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;font-size:12.5px;font-weight:700}.discover__tile:hover{border-color:var(--forest);background:var(--forest-tint)}.dot{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;font-family:Fraunces,Georgia,serif;font-size:20px}.categories{margin-top:14px;padding-top:26px;padding-bottom:22px;border-bottom:1px solid var(--line);display:flex;gap:26px;overflow:auto}.chip{border:0;border-bottom:2px solid transparent;background:transparent;color:var(--soft);padding:0 0 4px;white-space:nowrap;cursor:pointer}.chip.active{border-color:var(--forest);color:var(--ink);font-weight:700}.catalog{padding-top:36px}.catalog__head{margin-bottom:26px;display:flex;align-items:baseline;justify-content:space-between;gap:18px}.catalog__head h2{margin:0;font-size:24px;font-weight:560}.catalog__head span{color:var(--soft);font-size:13.5px}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:30px 24px}.product{min-width:0;display:flex;flex-direction:column}.product[hidden]{display:none}.media{position:relative;aspect-ratio:4/5;border-radius:var(--radius);overflow:hidden;margin-bottom:14px;display:grid;place-items:center}.media img{width:100%;height:100%;object-fit:cover}.initial{font-family:Fraunces,Georgia,serif;font-size:96px;text-transform:uppercase}.stock{position:absolute;left:10px;top:10px;border:1px solid var(--line);border-radius:99px;background:var(--paper);padding:4px 10px;font-size:11px;font-weight:700}.product h3{margin:0;font-family:Inter,sans-serif;font-size:14.5px}.product__category,.product__meta{margin-top:5px;color:var(--soft);font-size:12.5px}.badge{display:inline-flex;width:max-content;margin-top:7px;border:1px solid var(--line);border-radius:99px;background:var(--paper);padding:3px 9px;font-size:11px;font-weight:700}.price{display:inline-block;width:max-content;margin-top:8px;border-radius:6px;font-family:Fraunces,Georgia,serif;font-size:17px;padding:3px 10px}.product form{margin-top:auto;padding-top:14px}.select{width:100%;min-height:38px;border:1px solid var(--line);border-radius:6px;background:var(--paper);color:var(--ink);padding:6px;font-size:12px}.buy-row{display:flex;gap:8px;margin-top:8px}.buy-row input{width:52px;min-height:38px;border:1px solid var(--line);border-radius:6px;background:var(--paper);color:var(--ink);text-align:center}.add{flex:1;min-height:38px;font-size:12.5px;cursor:pointer}.add:hover{background:var(--forest-dark)}.add[disabled]{opacity:.65;cursor:wait}.cart-toast{position:fixed;right:22px;bottom:22px;z-index:100;padding:13px 16px;border-radius:9px;background:var(--forest);color:#fff;box-shadow:0 10px 28px color-mix(in srgb,var(--forest) 30%,transparent);font-size:13px;font-weight:700;opacity:0;transform:translateY(12px);pointer-events:none;transition:opacity .2s,transform .2s}.cart-toast.show{opacity:1;transform:translateY(0)}.cart-toast.error{background:#8d4030}.empty{border:1px solid var(--line);border-radius:var(--radius);padding:22px;color:var(--soft)}.story{margin-top:60px;padding-top:50px;padding-bottom:64px;border-top:1px solid var(--line);display:grid;grid-template-columns:.85fr 1.15fr;gap:60px}.story h2{max-width:12ch;margin:0;font-size:30px;font-weight:560}.story__item{display:flex;gap:16px;margin-bottom:24px}.story__num{color:var(--forest);font-family:Fraunces,Georgia,serif;font-size:22px}.story__item h3{margin:0;font-family:Inter,sans-serif;font-size:15px}.story__item p{margin:4px 0;color:var(--soft);font-size:13.5px;line-height:1.5}@media(max-width:960px){.hero__inner,.story{grid-template-columns:1fr}.discover__row{grid-template-columns:repeat(3,1fr)}}@media(max-width:640px){.hero__motif{width:170px;height:170px;right:-30px}.hero__inner{padding:44px 20px 40px;gap:28px}.hero h1{font-size:34px}.search{flex-direction:column}.search button{min-height:42px}.discover,.categories,.catalog,.story{padding-left:20px;padding-right:20px}.discover__row{grid-template-columns:repeat(2,1fr)}.cart-toast{right:16px;left:16px;bottom:16px;text-align:center}}
@endpush

@push('styles')
/* Las categorías y tarjetas ya no usan la paleta antigua grabada en línea. */
.discover__tile .dot{background:var(--forest-tint)!important;color:var(--forest-dark)}
.product .media[style]{background:var(--forest-tint)!important}
.product .initial[style]{color:var(--forest)!important}
.product .price[style]{background:var(--forest-tint)!important;color:var(--forest-dark)!important}
@endpush

@section('content')
@if($catalogError)<div class="shop-page"><div class="alert alert--error">{{ $catalogError }}</div></div>@endif
<section class="hero"><div class="hero__motif" aria-hidden="true"><span></span><span></span><span></span><span></span></div><div class="hero__inner"><div><div class="hero__eyebrow">Compra verificada</div><h1>Todo lo que buscas, en un solo lugar</h1><p>Explora el catálogo disponible, agrega al carrito y finaliza tu pedido con confirmación inmediata.</p><form class="search" onsubmit="return false"><input id="product-search" placeholder="Buscar productos por nombre o categoría"><button type="submit">Buscar</button></form></div><aside class="hero-panel"><div class="hero-panel__kicker">Ahora mismo</div><div class="hero-panel__figure">{{ $availableProductCount }}</div><div class="hero-panel__label">productos disponibles</div><hr><ul><li>✓ Pago rápido y seguro</li><li>✓ Confirmación inmediata</li><li>✓ Compra desde cualquier dispositivo</li></ul></aside></div></section>
@php($categories = $products->map(fn($product) => $product['payload']['category'] ?? null)->filter()->unique()->values())
@php($palette = [['tint' => '#f1e7d2', 'tone' => '#a9781f', 'accent' => '#1e4a3d'], ['tint' => '#f1e1da', 'tone' => '#9c4b34', 'accent' => '#3e4f63'], ['tint' => '#e5ece8', 'tone' => '#1e4a3d', 'accent' => '#a9781f'], ['tint' => '#e4e8ed', 'tone' => '#3e4f63', 'accent' => '#9c4b34']])
@if($categories->isNotEmpty())<section class="discover" id="categorias"><h2>Explora por categoría</h2><div class="discover__row">@foreach($categories as $index => $category)<button class="discover__tile category-filter" data-category="{{ $category }}"><span class="dot" style="background:{{ ['#f1e7d2','#f1e1da','#e5ece8','#e4e8ed'][$index % 4] }}">{{ mb_strtoupper(mb_substr($category,0,1)) }}</span><span>{{ $category }}</span></button>@endforeach</div></section><nav class="categories"><button class="chip active category-filter" data-category="">Todo el catálogo</button>@foreach($categories as $category)<button class="chip category-filter" data-category="{{ $category }}">{{ $category }}</button>@endforeach</nav>@endif
<section class="catalog"><div class="catalog__head"><h2>Productos destacados</h2><span id="product-count">{{ $availableProductCount }} disponibles</span></div><div class="grid" id="product-grid">@forelse($products as $product)@php($category = $product['payload']['category'] ?? '')@php($tone = $palette[$loop->index % count($palette)])@php($isAppointmentService = ($product['payload']['product_type'] ?? null) === 'service')@php($requiresInventory = !in_array($product['payload']['product_type'] ?? 'simple', ['service', 'digital'], true))@php($unavailable = !$product['is_active'] || ($requiresInventory && (float)($product['stock'] ?? 0) <= 0))<article class="product" data-product data-available="{{ $unavailable ? '0' : '1' }}" data-name="{{ mb_strtolower($product['name']) }}" data-category="{{ $category }}"><div class="media" style="background:{{ $tone['tint'] }}">@if($product['image_url'])<img src="{{ $product['image_url'] }}" alt="{{ $product['name'] }}">@else <span class="initial" style="color:{{ $tone['tone'] }}">{{ mb_substr($product['name'],0,1) }}</span>@endif @if($requiresInventory)<span class="stock">{{ $unavailable ? 'Agotado' : 'Disponible' }}</span>@endif</div><h3>{{ $product['name'] }}</h3>@if($category)<div class="product__category">{{ $category }}</div>@endif @if($isAppointmentService)<span class="badge">Reserva de cita</span>@elseif(collect($product['payload']['variants'] ?? [])->isNotEmpty())<span class="badge">Variantes</span>@endif @if($product['description'])<div class="product__meta">{{ \Illuminate\Support\Str::limit($product['description'], 95) }}</div>@endif<span class="price" style="background:{{ $tone['tint'] }};color:{{ $tone['accent'] }}">{{ $product['currency'] }} {{ number_format((float)$product['price'],2) }}</span><form method="POST" action="{{ route('shop.cart.add') }}" data-cart-form>@csrf<input type="hidden" name="product_id" value="{{ $product['id'] }}">@if(collect($product['payload']['variants'] ?? [])->isNotEmpty())<select name="variant_id" class="select" aria-label="Variante de {{ $product['name'] }}" @disabled($unavailable)>@foreach($product['payload']['variants'] as $variant)<option value="{{ $variant['id'] }}">{{ $variant['name'] }} · {{ $product['currency'] }} {{ number_format((float)$variant['price'],2) }}</option>@endforeach</select>@endif @if($isAppointmentService)<label class="product__meta" for="appointment-{{ $product['id'] }}">Fecha y hora de la cita</label><input id="appointment-{{ $product['id'] }}" class="select" type="datetime-local" name="appointment_at" min="{{ now()->addHour()->format('Y-m-d\\TH:i') }}" required @disabled($unavailable)><input type="hidden" name="quantity" value="1">@else <div class="buy-row"><input type="number" name="quantity" min="1" max="999" value="1" aria-label="Cantidad" @disabled($unavailable)>@endif<button class="add" @disabled($unavailable)>{{ $unavailable ? 'Agotado' : ($isAppointmentService ? 'Reservar cita' : 'Agregar') }}</button>@if(!$isAppointmentService)</div>@endif</form></article>@empty <div class="empty">No hay productos para mostrar.</div>@endforelse</div></section>
<section class="story"><h2>Una experiencia de compra clara y cercana.</h2><div><div class="story__item"><span class="story__num">01</span><div><h3>Elige con confianza</h3><p>El catálogo refleja los productos que la empresa publica desde su POS.</p></div></div><div class="story__item"><span class="story__num">02</span><div><h3>Envía tu pedido</h3><p>Antes de registrar la venta, el POS vuelve a validar el inventario disponible.</p></div></div><div class="story__item"><span class="story__num">03</span><div><h3>Consulta el estado</h3><p>Desde Mis pedidos puedes ver la evolución de cada compra.</p></div></div></div></section>
@endsection

@push('scripts')
<script>
(() => {
    const slotsUrl = @json(route('shop.appointment-slots'));
    const datesUrl = @json(route('shop.appointment-dates'));

    document.querySelectorAll('input[type="datetime-local"][name="appointment_at"]').forEach((dateInput) => {
        const form = dateInput.closest('form');
        const productId = form?.querySelector('input[name="product_id"]')?.value;
        if (!productId) return;

        dateInput.type = 'hidden';
        dateInput.name = '';
        dateInput.required = false;
        dateInput.disabled = true;
        dateInput.id = `appointment-date-${productId}`;

        const originalLabel = form.querySelector(`label[for="appointment-${productId}"]`);
        if (originalLabel) {
            originalLabel.textContent = 'Fecha de la cita';
            originalLabel.htmlFor = `appointment-date-select-${productId}`;
        }

        const dates = document.createElement('select');
        dates.id = `appointment-date-select-${productId}`;
        dates.className = 'select';
        dates.required = true;
        dates.disabled = true;
        dates.innerHTML = '<option value="">Cargando fechas disponibles…</option>';

        const slotsLabel = document.createElement('label');
        slotsLabel.className = 'product__meta';
        slotsLabel.htmlFor = `appointment-slot-${productId}`;
        slotsLabel.textContent = 'Hora disponible';

        const slots = document.createElement('select');
        slots.id = `appointment-slot-${productId}`;
        slots.name = 'appointment_at';
        slots.className = 'select';
        slots.required = true;
        slots.disabled = true;
        slots.innerHTML = '<option value="">Primero selecciona una fecha</option>';

        dateInput.insertAdjacentElement('afterend', dates);
        dates.insertAdjacentElement('afterend', slotsLabel);
        slotsLabel.insertAdjacentElement('afterend', slots);

        dates.addEventListener('change', async () => {
            slots.disabled = true;
            slots.innerHTML = '<option value="">Buscando horarios…</option>';
            if (!dates.value) {
                slots.innerHTML = '<option value="">Primero selecciona una fecha</option>';
                return;
            }
            try {
                const url = new URL(slotsUrl, window.location.origin);
                url.searchParams.set('product_id', productId);
                url.searchParams.set('date', dates.value);
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'No fue posible consultar los horarios.');
                const availableSlots = payload.slots || [];
                slots.innerHTML = '<option value="">Selecciona una hora</option>';
                availableSlots.forEach((slot) => slots.add(new Option(slot.label, slot.value)));
                if (!availableSlots.length) slots.innerHTML = '<option value="">No hay horarios disponibles</option>';
                slots.disabled = !availableSlots.length;
            } catch (error) {
                slots.innerHTML = `<option value="">${error.message || 'No fue posible consultar los horarios.'}</option>`;
            }
        });

        (async () => {
            try {
                const url = new URL(datesUrl, window.location.origin);
                url.searchParams.set('product_id', productId);
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'No fue posible consultar las fechas.');
                const availableDates = payload.dates || [];
                dates.innerHTML = '<option value="">Selecciona una fecha</option>';
                availableDates.forEach((value) => {
                    const label = new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(`${value}T12:00:00`));
                    dates.add(new Option(label.charAt(0).toUpperCase() + label.slice(1), value));
                });
                if (!availableDates.length) dates.innerHTML = '<option value="">No hay fechas disponibles</option>';
                dates.disabled = !availableDates.length;
            } catch (error) {
                dates.innerHTML = `<option value="">${error.message || 'No fue posible consultar las fechas.'}</option>`;
            }
        })();
    });
})();
</script>
<script>(()=>{const search=document.getElementById('product-search'),buttons=document.querySelectorAll('.category-filter'),cards=[...document.querySelectorAll('[data-product]')],count=document.getElementById('product-count');let category='';const apply=()=>{const term=(search?.value||'').toLowerCase();let visible=0;cards.forEach(card=>{const show=(!category||card.dataset.category===category)&&card.dataset.name.includes(term);card.hidden=!show;if(show && card.dataset.available==='1')visible++});count.textContent=`${visible} disponibles`};search?.addEventListener('input',apply);buttons.forEach(button=>button.addEventListener('click',()=>{category=button.dataset.category;document.querySelectorAll('.chip').forEach(chip=>chip.classList.toggle('active',chip.dataset.category===category));apply()}));const toast=document.createElement('div');toast.className='cart-toast';document.body.append(toast);let toastTimer;const showToast=(message,error=false)=>{toast.textContent=message;toast.classList.toggle('error',error);toast.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>toast.classList.remove('show'),2600)};document.querySelectorAll('[data-cart-form]').forEach(form=>form.addEventListener('submit',async event=>{event.preventDefault();const button=form.querySelector('.add'),label=button.textContent;button.disabled=true;button.textContent='Agregando…';try{const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},body:new FormData(form),credentials:'same-origin'});const payload=await response.json();if(!response.ok)throw new Error(payload.message||'No fue posible agregar el producto.');document.querySelectorAll('.cart-count').forEach(item=>item.textContent=payload.cart_count);button.textContent='Agregado ✓';showToast(payload.message)}catch(error){button.textContent=label;showToast(error.message||'No fue posible agregar el producto.',true)}finally{setTimeout(()=>{button.disabled=false;if(button.textContent==='Agregado ✓')button.textContent=label},700)}}))})();</script>
@endpush
