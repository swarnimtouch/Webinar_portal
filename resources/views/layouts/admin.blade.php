@extends('layouts.master')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-workspace.css') }}">
@endpush

@section('body')
    @include('partials.header')
    @include('partials.toolbar')
    @yield('content')
    @include('partials.footer')
@endsection
