@extends('layouts.app')
@section('title', 'Tambah Pelamar')
@section('heading', 'Tambah Pelamar')
@section('content')
<form method="POST" action="{{ route('admin.alternatif.store') }}" class="rounded-lg bg-white p-5 shadow-sm">
    @csrf
    @include('admin.alternatif._form')
</form>
@endsection
