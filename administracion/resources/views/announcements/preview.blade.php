@extends('layouts.admin', ['title' => 'Vista previa de novedad'])
@section('content')
@include('announcements._styles')
<p class="eyebrow"><a class="link" href="{{ route('announcements.index') }}">Novedades</a> / Vista previa</p><h1>Revisa antes de enviar</h1><p>Así verá el correo {{ $sampleRecipient['name'] ?: $sampleRecipient['email'] }}; las variables se reemplazan con los datos de cada propietario. El envío se procesa en segundo plano.</p>
<div class="compose">
<section class="panel" style="padding:0;overflow:hidden"><iframe title="Vista previa del correo" sandbox srcdoc="{{ $emailHtml }}" style="width:100%;height:640px;border:0;display:block;background:#f4f7fa"></iframe></section>
<aside class="panel">
<h2>Destinatarios</h2>
<div class="stat" style="margin-top:8px">{{ $recipients->count() }}</div><p class="sub" style="margin-top:0">propietario(s) recibirán este correo</p>
<p style="margin:10px 0">@foreach($serviceNames as $name)<span class="chip">{{ $name }}</span>@endforeach</p>
@if($recipients->isEmpty())<div class="alert" style="background:#fff4dd;color:var(--amber);border-color:#f0d9a8">No hay propietarios con los servicios elegidos.</div>@else
<div class="recipients">@foreach($recipients as $recipient)<div><strong>{{ $recipient['name'] ?: $recipient['email'] }}</strong><span class="sub">{{ $recipient['email'] }}</span><span class="sub">{{ implode(', ', $recipient['companies']) }}</span></div>@endforeach</div>@endif
<form method="post" action="{{ route('announcements.store') }}" style="margin-top:16px" onsubmit="this.querySelector('button').disabled=true">@csrf<input type="hidden" name="subject" value="{{ $data['subject'] }}"><input type="hidden" name="body" value="{{ $data['body'] }}"><input type="hidden" name="scope" value="{{ $data['scope'] }}">@foreach($data['services'] ?? [] as $slug)<input type="hidden" name="services[]" value="{{ $slug }}">@endforeach
@if($recipients->isNotEmpty())<button class="button green" style="width:100%">Enviar a {{ $recipients->count() }} propietario(s)</button>@endif</form>
<form method="post" action="{{ route('announcements.edit-draft') }}" style="margin-top:8px">@csrf<input type="hidden" name="subject" value="{{ $data['subject'] }}"><input type="hidden" name="body" value="{{ $data['body'] }}"><input type="hidden" name="scope" value="{{ $data['scope'] }}">@foreach($data['services'] ?? [] as $slug)<input type="hidden" name="services[]" value="{{ $slug }}">@endforeach<button class="button light" style="width:100%">← Volver a editar</button></form>
<div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--line)"><h2 style="font-size:15px">Enviar prueba</h2><p class="sub" style="margin:3px 0 8px">Solo a esta dirección; no se envía a propietarios ni queda en el historial.</p>
@if($testStatus)<div class="alert" @unless($testStatus['ok']) style="background:#fff1f0;color:var(--red);border-color:#f2c5c1" @endunless>{{ $testStatus['message'] }}</div>@endif
<form method="post" action="{{ route('announcements.test') }}" onsubmit="this.querySelector('button').disabled=true">@csrf<input type="hidden" name="subject" value="{{ $data['subject'] }}"><input type="hidden" name="body" value="{{ $data['body'] }}"><input type="hidden" name="scope" value="{{ $data['scope'] }}">@foreach($data['services'] ?? [] as $slug)<input type="hidden" name="services[]" value="{{ $slug }}">@endforeach<input type="email" name="test_email" value="{{ old('test_email', $testEmail) }}" required aria-label="Correo de prueba">@error('test_email')<div class="error">{{ $message }}</div>@enderror<button class="button light" style="width:100%;margin-top:8px">Enviar prueba</button></form></div>

</aside>
</div>
@endsection
