@extends('layouts.app')

@section('title', 'Super Admin Dashboard')
@section('page_title', 'Super Admin Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Super Admin Dashboard</li>
@endsection

@section('content')
    @include('components.dashboard-content', ['isSuperAdmin' => true])
@endsection
