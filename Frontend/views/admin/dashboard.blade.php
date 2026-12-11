@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page_title', 'Admin Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Admin Dashboard</li>
@endsection

@section('content')
    @include('components.dashboard-content', ['isSuperAdmin' => false])
@endsection
