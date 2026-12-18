@extends('layouts.admin', ['title' => 'Vista previa de plantilla'])
@section('content')
@include('announcements._styles')
<p class="eyebrow"><a class="link" href="{{ route('announcements.index') }}">Novedades</a> / <a class="link" href="{{ route('announcements.templates.index') }}">Plantillas</a> / Vista previa</p>
<h1>{{ $name }}</h1>
<p>Así le llega el correo a <strong>{{ $recipient['name'] ?: $recipient['email'] }}</strong>@if($viewAs === '') (propietario de ejemplo)@endif. Las variables cambian con los datos de cada propietario.@if($draft) <strong>Estos cambios aún no están guardados.</strong>@endif</p>
<div class="compose">
<section class="panel" style="padding:0;overflow:hidden">
<div style="padding:12px 18px;border-bottom:1px solid var(--line);font-size:14px"><span class="sub" style="display:inline">Asunto:</span> <strong>{{ $renderedSubject }}</strong></div>
<iframe title="Vista previa del correo" sandbox srcdoc="{{ $emailHtml }}" style="width:100%;height:720px;border:0;display:block;background:#f4f7fa"></iframe>
</section>
<aside class="panel">
<h2>Ver como</h2>
<p class="sub" style="margin:3px 0 8px">Elige un propietario para ver su saludo y sus datos.</p>
<form method="{{ $draft ? 'post' : 'get' }}" action="{{ $draft ? route('announcements.templates.preview-draft') : route('announcements.templates.show', $template) }}">
@if($draft)@csrf<input type="hidden" name="name" value="{{ $name }}"><input type="hidden" name="subject" value="{{ $subject }}"><input type="hidden" name="body" value="{{ $body }}">@if($template)<input type="hidden" name="template_id" value="{{ $template->id }}">@endif @endif
<select name="como" aria-label="Ver como" onchange="this.form.submit()">
<option value="">Propietario de ejemplo (María Pérez)</option>
@foreach($owners as $owner)<option value="{{ $owner['email'] }}" @selected($viewAs === $owner['email'])>{{ $owner['name'] ?: $owner['email'] }} · {{ implode(', ', $owner['companies']) }}</option>@endforeach
</select>
<noscript><button class="button light small" style="margin-top:8px">Ver</button></noscript>
</form>
<div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--line);display:grid;gap:8px">
<form method="post" action="{{ route('announcements.edit-draft') }}">@csrf<input type="hidden" name="subject" value="{{ $subject }}"><input type="hidden" name="body" value="{{ $body }}"><input type="hidden" name="scope" value="all"><button class="button" style="width:100%">Usar para redactar una novedad</button></form>
@if($template && ! $draft)<a class="button light" style="text-align:center" href="{{ route('announcements.templates.edit', $template) }}">Editar plantilla</a>@endif
@if($draft)<p class="sub" style="margin:0">Vuelve a la pestaña del editor para seguir editando y guardar.</p>@endif
<a class="button light" style="text-align:center" href="{{ route('announcements.templates.index') }}">← Volver a plantillas</a>
</div>
</aside>
</div>
@endsection
