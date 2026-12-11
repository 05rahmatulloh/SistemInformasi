@extends('layouts.app')
@section('title', 'Ubah Kriteria')
@section('heading', 'Ubah Kriteria ' . $kriteria->kode_kriteria)
@section('content')
<form method="POST" action="{{ route('admin.kriteria.update', $kriteria) }}" class="rounded-lg bg-white p-5 shadow-sm">
    @csrf @method('PUT')
    @include('admin.kriteria._form', ['kriteria' => $kriteria])
</form>
@endsection
