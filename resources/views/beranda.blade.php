@extends('layouts.app')

@section('title', 'Dashboard — Pigura Matahari')

@section('content')
    @if ($user->role === 'pemilik')
        @include('dashboard._pemilik')
    @elseif ($user->role === 'karyawan')
        @include('dashboard._karyawan')
    @else
        @include('dashboard._pelanggan')
    @endif
@endsection
