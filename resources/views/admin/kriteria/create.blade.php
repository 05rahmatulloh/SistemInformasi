@extends('layouts.app')
@section('title', 'Tambah Kriteria')
@section('heading', 'Tambah Kriteria')
@section('content')
<form method="POST" action="{{ route('admin.kriteria.store') }}" class="rounded-lg bg-white p-5 shadow-sm">
    @csrf
    @include('admin.kriteria._form')
</form>
@endsection
