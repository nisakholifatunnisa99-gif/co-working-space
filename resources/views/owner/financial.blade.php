@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@section('title', 'Laporan Keuangan Owner — Pangrango Space')

@section('content')
    @include('partials.financial-report-content')
@endsection
