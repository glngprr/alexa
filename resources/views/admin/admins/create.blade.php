@extends('layouts.admin')

@section('title', 'Add Admin - Alexa Admin')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Add Admin</h1>
        <p class="page-subtitle">Create a new administrator account.</p>
    </div>
</div>

<form action="{{ route('admin.admins.store') }}" method="POST" style="max-width: 560px;">
    @csrf

    <div class="card">
        <div class="form-group">
            <label class="form-label" for="name">Full name</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus class="form-input" placeholder="e.g. Alexa Administrator">
            @error('name')
                <span style="color: #991B1B; font-size: 0.75rem; display: block; margin-top: 0.25rem;">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Email address</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required class="form-input" placeholder="admin@example.com">
            @error('email')
                <span style="color: #991B1B; font-size: 0.75rem; display: block; margin-top: 0.25rem;">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input type="password" name="password" id="password" required class="form-input" autocomplete="new-password">
            <span style="color: var(--color-text-muted); font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                At least 8 characters, one uppercase letter, and one number.
            </span>
            @error('password')
                <span style="color: #991B1B; font-size: 0.75rem; display: block; margin-top: 0.25rem;">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required class="form-input" autocomplete="new-password">
            @error('password_confirmation')
                <span style="color: #991B1B; font-size: 0.75rem; display: block; margin-top: 0.25rem;">{{ $message }}</span>
            @enderror
        </div>

        <div style="margin-top: 1.5rem;">
            <button type="submit" class="btn-editorial btn-editorial-primary" id="btn-create-admin">
                Create admin
            </button>
        </div>
    </div>
</form>
@endsection
