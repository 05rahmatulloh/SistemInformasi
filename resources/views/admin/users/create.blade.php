@extends('layouts.app')
@section('title', 'Tambah User')
@section('heading', 'Tambah User')
@section('content')
<form method="POST" action="{{ route('admin.users.store') }}" class="rounded-lg bg-white p-5 shadow-sm">
    @csrf
    @include('admin.users._form')
</form>
@endsection
