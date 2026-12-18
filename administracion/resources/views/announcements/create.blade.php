@extends('layouts.admin', ['title' => 'Redactar novedad'])
@section('content')
@include('announcements._styles')
<p class="eyebrow"><a class="link" href="{{ route('announcements.index') }}">Novedades</a> / Redactar</p><h1>Redactar novedad</h1><p>Escribe el mensaje o parte de una plantilla, elige a qué servicios va dirigido y revisa la vista previa antes de enviarlo. Solo lo reciben los propietarios de cada empresa.</p>
<form method="post" action="{{ route('announcements.preview') }}" class="compose">@csrf
<section class="panel">
<div style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;padding-bottom:14px;margin-bottom:4px;border-bottom:1px solid var(--line)"><div style="flex:1;min-width:220px"><label for="template-picker" style="margin-top:0">Plantilla</label><select id="template-picker"><option value="">@if($templates->isEmpty())No hay plantillas guardadas @else Elegir una plantilla…@endif</option>@foreach($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select></div><button type="button" class="button light" id="template-apply" @disabled($templates->isEmpty())>Usar plantilla</button><a class="button light" href="{{ route('announcements.templates.index') }}">Gestionar plantillas</a></div>
<label for="subject">Asunto *</label><input id="subject" name="subject" maxlength="180" value="{{ $subject }}" placeholder="Ej.: Nueva agenda de citas disponible" required>@error('subject')<div class="error">{{ $message }}</div>@enderror
<label for="body">Mensaje *</label>
<textarea id="body" name="body" data-jodit data-height="480" placeholder="Escribe aquí las novedades…">{{ $body !== '' ? $body : '<p>Hola {nombre},</p><p><br></p>' }}</textarea>@error('body')<div class="error">{{ $message }}</div>@enderror
<p class="sub" style="margin-top:8px">Variables disponibles en asunto y mensaje: @foreach($variables as $key => $label)<code title="{{ $label }}" style="background:#edf5fb;border-radius:5px;padding:1px 5px;margin-right:4px">{{ $key }}</code>@endforeach. Las imágenes se insertan por URL pública (https).</p>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px"><input type="hidden" name="from_compose" value="1"><input type="hidden" name="name" id="template-name"><button type="submit" class="button light" id="save-as-template" formaction="{{ route('announcements.templates.store') }}" formnovalidate>Guardar como plantilla</button></div>@error('name')<div class="error">{{ $message }}</div>@enderror
</section>
<aside class="panel">
<h2>Destinatarios</h2><p class="sub" style="margin:4px 0 12px">Propietarios de empresas activas con el servicio vigente.</p>
<div class="scope"><label><input type="radio" name="scope" value="all" @checked($scope === 'all')><span>Todos los servicios<span class="sub">{{ $totalOwners }} propietario(s)</span></span></label><label><input type="radio" name="scope" value="selected" @checked($scope === 'selected')><span>Solo algunos servicios</span></label></div>
<div class="service-list" id="service-list">@forelse($services as $service)<label><input type="checkbox" name="services[]" value="{{ $service->slug }}" @checked(in_array($service->slug, (array) $selected, true))> {{ $service->name }}@unless($service->is_active)<span class="sub">(inactivo)</span>@endunless<span class="count">{{ $counts[$service->slug] ?? 0 }}</span></label>@empty<p class="sub">No hay servicios registrados.</p>@endforelse</div>
@error('services')<div class="error">{{ $message }}</div>@enderror @error('services.*')<div class="error">{{ $message }}</div>@enderror
<button class="button" style="width:100%;margin-top:18px">Vista previa y conteo →</button>
</aside>
</form>

<script type="application/json" id="announcement-templates">{!! json_encode($templates->map->only(['id', 'name', 'subject', 'body'])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
<script>window.announcementVariables = @json($variables);</script>
@vite('resources/js/announcement-editor.js')
<script>
(function(){var list=document.getElementById('service-list'),all=document.querySelector('input[name=scope][value=all]'),some=document.querySelector('input[name=scope][value=selected]');function sync(){list.style.opacity=all.checked?.55:1}all.addEventListener('change',function(){list.querySelectorAll('input').forEach(function(i){i.checked=false});sync()});some.addEventListener('change',sync);list.querySelectorAll('input').forEach(function(i){i.addEventListener('change',function(){if(i.checked){some.checked=true;sync()}})});sync()})();
</script>
@endsection
