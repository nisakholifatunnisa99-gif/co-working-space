@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.finance'))

@section('title', 'Laporan Keuangan Finance — Pangrango Space')

@section('content')
    @include('partials.financial-report-content')
@endsection
