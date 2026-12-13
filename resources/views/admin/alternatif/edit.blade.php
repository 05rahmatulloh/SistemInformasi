@extends('layouts.app')
@section('title', 'Ubah Pelamar')
@section('heading', 'Ubah Pelamar ' . $alternatif->nim)
@section('content')
<form method="POST" action="{{ route('admin.alternatif.update', $alternatif) }}" class="rounded-lg bg-white p-5 shadow-sm">
    @csrf @method('PUT')
    @include('admin.alternatif._form', ['alternatif' => $alternatif])
</form>
@endsection
