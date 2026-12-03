@extends('layouts.app')

@section('title', 'Access Restricted - Alexa')

@section('content')
<div class="wrap" style="padding-top: 18vh; padding-bottom: 18vh; text-align: center;">
    <span class="lbl" style="display: block; color: var(--mid); margin-bottom: 1rem;">
        ERROR 403
    </span>

    <h1 class="serif" style="font-size: clamp(2.25rem, 4vw, 3rem); font-weight: 400; letter-spacing: -0.01em; color: var(--ink); margin-bottom: 1rem;">
        Access restricted.
    </h1>

    <p style="font-size: 0.9375rem; color: var(--mid); max-width: 40ch; margin: 0 auto 2.25rem; line-height: 1.7;">
        You don't have permission to view this page.
    </p>

    <div style="display: flex; align-items: center; justify-content: center; gap: 2rem; flex-wrap: wrap;">
        <a href="{{ route('home') }}" class="btn">
            <span>Back to home</span>
        </a>

        <a href="{{ route('products.index') }}" class="btn-line">
            Continue shopping
        </a>
    </div>
</div>
@endsection
