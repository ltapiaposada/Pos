@extends('layouts.admin')
@section('title', 'Nueva cita')
@section('content')
<div class="page-header"><div class="page-header-row"><div><h1 class="page-title">Nueva cita</h1><p class="page-subtitle">Elige un servicio del catálogo para que pueda facturarse como producto.</p></div></div></div>
<section class="panel"><div class="panel-body"><form method="POST" action="{{ route('appointments.store') }}">@include('appointments._form', ['appointment' => new \App\Models\Appointment])</form></div></section>
@endsection
