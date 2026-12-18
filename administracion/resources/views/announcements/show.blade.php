@extends('layouts.admin', ['title' => $announcement->subject])
@section('content')
@include('announcements._styles')
@php($emailHtml = \App\Mail\SystemAnnouncementEmail::fromAnnouncement($announcement, ($announcement->recipients ?? [])[0] ?? \App\Http\Controllers\AnnouncementController::SAMPLE_RECIPIENT)->render())
<p class="eyebrow"><a class="link" href="{{ route('announcements.index') }}">Novedades</a> / Detalle</p>
<div style="display:flex;justify-content:space-between;align-items:end;gap:14px;flex-wrap:wrap"><div><h1>{{ $announcement->subject }}</h1><p style="margin:0">Creada el {{ $announcement->created_at->format('d/m/Y H:i') }} por {{ $announcement->author?->name ?? 'Sistema' }}</p></div><a class="button light" href="{{ route('announcements.duplicate', $announcement) }}">Usar como base</a></div>
<div class="compose" style="margin-top:18px">
<section class="panel" style="padding:0;overflow:hidden"><iframe title="Correo enviado" sandbox srcdoc="{{ $emailHtml }}" style="width:100%;height:640px;border:0;display:block;background:#f4f7fa"></iframe></section>
<aside class="panel">
<h2>Estado del envío</h2>
<p style="margin:10px 0"><span class="badge {{ match($announcement->status) { 'sent' => '', 'failed' => 'failed', default => 'pending' } }}">{{ \App\Support\SpanishLabel::announcementStatus($announcement->status) }}</span></p>
<table><tbody><tr><td>Destinatarios</td><td><strong>{{ $announcement->recipients_count }}</strong></td></tr><tr><td>Enviados</td><td><strong>{{ $announcement->sent_count }}</strong></td></tr><tr><td>Fallidos</td><td><strong>{{ $announcement->failed_count }}</strong></td></tr><tr><td>Finalizado</td><td>{{ $announcement->completed_at?->format('d/m/Y H:i') ?? '—' }}</td></tr></tbody></table>
@if($announcement->last_error)<p class="error" style="font-size:13px">{{ $announcement->last_error }}</p>@endif
<p style="margin:14px 0 6px">@foreach($serviceNames as $name)<span class="chip">{{ $name }}</span>@endforeach</p>
<div class="recipients">@foreach($announcement->recipients ?? [] as $recipient)<div><strong>{{ $recipient['name'] ?: $recipient['email'] }}</strong><span class="sub">{{ $recipient['email'] }}</span><span class="sub">{{ implode(', ', $recipient['companies'] ?? []) }}</span></div>@endforeach</div>
</aside>
</div>
@endsection
