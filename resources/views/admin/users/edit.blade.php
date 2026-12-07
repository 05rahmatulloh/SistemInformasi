@extends('layouts.app')
@section('title', 'Ubah User')
@section('heading', 'Ubah User')
@section('content')
<form method="POST" action="{{ route('admin.users.update', $user) }}" class="rounded-lg bg-white p-5 shadow-sm">
    @csrf @method('PUT')
    @include('admin.users._form', ['user' => $user])
</form>
@endsection
