@extends('layouts.admin', ['title' => $template->exists ? 'Editar plantilla' : 'Nueva plantilla'])
@section('content')
@include('announcements._styles')
<p class="eyebrow"><a class="link" href="{{ route('announcements.index') }}">Novedades</a> / <a class="link" href="{{ route('announcements.templates.index') }}">Plantillas</a> / {{ $template->exists ? 'Editar' : 'Nueva' }}</p>
<h1>{{ $template->exists ? 'Editar plantilla' : 'Nueva plantilla' }}</h1><p>Usa variables como <code>{nombre}</code> o <code>{empresa}</code>; se reemplazan con los datos de cada propietario al enviar.</p>
<section class="panel"><form method="post" action="{{ $template->exists ? route('announcements.templates.update', $template) : route('announcements.templates.store') }}">@csrf @if($template->exists) @method('put') @endif
<div class="form-grid"><div><label for="name">Nombre de la plantilla *</label><input id="name" name="name" maxlength="120" value="{{ old('name', $template->name) }}" placeholder="Ej.: Anuncio de nueva función" required>@error('name')<div class="error">{{ $message }}</div>@enderror</div><div><label for="subject">Asunto sugerido</label><input id="subject" name="subject" maxlength="180" value="{{ old('subject', $template->subject) }}" placeholder="Opcional">@error('subject')<div class="error">{{ $message }}</div>@enderror</div></div>
<label for="body">Contenido *</label>
<textarea id="body" name="body" data-jodit data-height="520">{{ old('body', $template->body ?? '<p>Hola {nombre},</p><p><br></p>') }}</textarea>@error('body')<div class="error">{{ $message }}</div>@enderror
@if($template->exists)<input type="hidden" name="template_id" value="{{ $template->id }}">@endif
<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap"><button class="button">{{ $template->exists ? 'Guardar cambios' : 'Crear plantilla' }}</button><button class="button light" formaction="{{ route('announcements.templates.preview-draft') }}" formtarget="_blank" formnovalidate title="Abre en otra pestaña cómo queda el correo, sin guardar">Ver cómo queda</button><a class="button light" href="{{ route('announcements.templates.index') }}">Cancelar</a></div>
</form></section>
<script>window.announcementVariables = @json(\App\Support\EmailHtml::VARIABLES);</script>
@vite('resources/js/announcement-editor.js')
@endsection
