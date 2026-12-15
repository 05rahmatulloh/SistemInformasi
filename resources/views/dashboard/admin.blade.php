@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('content')
<p class="mb-4 text-sm text-slate-600">Kelola akun, kriteria, alternatif, dan latih ulang model.</p>
<div class="grid gap-4 sm:grid-cols-3">
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Pengguna</div><div class="text-2xl font-semibold">{{ $stat['user'] }}</div></div>
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Kriteria aktif</div><div class="text-2xl font-semibold">{{ $stat['kriteria'] }}</div></div>
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Pelamar</div><div class="text-2xl font-semibold">{{ $stat['alternatif'] }}</div></div>
</div>
<div class="mt-4">@include('partials.ml_status', ['status' => $mlStatus])</div>
@endsection
