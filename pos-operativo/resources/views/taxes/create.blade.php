@extends('layouts.admin')

@section('content')
    <div class="page-header"><div class="page-header-row"><div><h1 class="page-title">Nuevo impuesto</h1><p class="page-subtitle">Define la tasa que se podrá asignar a productos.</p></div></div></div>
    <div class="mt-6 panel"><div class="panel-body"><form action="{{ route('taxes.store') }}" method="POST">@include('taxes._form', ['tax' => new \App\Models\Tax()])</form></div></div>
@endsection
