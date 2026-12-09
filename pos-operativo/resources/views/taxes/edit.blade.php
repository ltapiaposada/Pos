@extends('layouts.admin')

@section('content')
    <div class="page-header"><div class="page-header-row"><div><h1 class="page-title">Editar impuesto</h1><p class="page-subtitle">Actualiza la tasa o su disponibilidad.</p></div></div></div>
    <div class="mt-6 panel"><div class="panel-body"><form action="{{ route('taxes.update', $tax) }}" method="POST">@csrf @method('PUT') @include('taxes._form', ['tax' => $tax])</form></div></div>
@endsection
