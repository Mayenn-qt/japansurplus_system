@extends('layouts.app')

@section('title', 'Edit User - Ohaiyo Japan Surplus')

@section('content')
    <div class="container-fluid">
        <div class="mb-4">
            <a href="{{ route('owner.user') }}" class="text-decoration-none">&larr; Back to users</a>
            <h1 class="h4 fw-bold mt-3 mb-1">Edit User</h1>
            <p class="text-muted mb-0">{{ $user->role === 'owner' ? 'Admin / Owner' : 'Branch Staff' }} account</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('owner.users.update', $user) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $user->name) }}" required maxlength="255">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email / Username</label>
                        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="username">
                    </div>

                    <div class="mb-3">
                        <label for="branch_id" class="form-label">Assigned Branch</label>
                        <select id="branch_id" name="branch_id" class="form-select" @required($user->role === 'staff')}>
                            @if ($user->role === 'owner')
                                <option value="">No branch (Admin / Owner)</option>
                            @endif
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $user->branch_id) == $branch->id)>
                                    {{ $branch->branch_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">New Password <span class="text-muted">(optional)</span></label>
                        <input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password">
                        <div class="form-text">Leave blank to keep the current password. New passwords must be at least 8 characters.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="{{ route('owner.user') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
