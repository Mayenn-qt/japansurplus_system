@extends('layouts.app')

@section('title', 'User Management - Ohaiyo Japan Surplus')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">User Management</h1>
                <p class="text-muted mb-0">Manage the owner and branch staff accounts.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 ps-4">Name</th>
                            <th class="py-3">Role</th>
                            <th class="py-3">Assigned Branch</th>
                            <th class="py-3 pe-4 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-semibold d-block">{{ $user->name }}</span>
                                    <span class="text-muted small">{{ $user->email }}</span>
                                </td>
                                <td>{{ $user->role === 'owner' ? 'Admin / Owner' : 'Branch Staff' }}</td>
                                <td>{{ $user->branch?->branch_name ?? '—' }}</td>
                                <td class="pe-4 text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('owner.users.edit', $user) }}">
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No user accounts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
