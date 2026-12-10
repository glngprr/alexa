<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/icon-32.png?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="/icon-16.png?v=2">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
    <title>Create Account - Alexa</title>
    <meta name="description" content="Create your Alexa account and start exploring premium, minimal insulated drinkware.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">

    <style>
        :root {
            --bone: #efede8;
            --ink: #101010;
            --mid: #8a8781;
            --line: rgba(16, 16, 16, 0.14);
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            background: var(--bone);
            color: var(--ink);
            height: 100vh;
            overflow: hidden;
        }

        /* ─── Layout ─────────────────────────────────────────────────── */
        .auth-wrapper {
            display: flex;
            width: 100%;
            height: 100vh;
        }

        /* ─── Left Panel ─────────────────────────────────────────────── */
        .left-panel {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            width: 45%;
            height: 100%;
            padding: 2.5rem 2.75rem;
            background: #111111;
            border-right: none;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        /* Full-bleed product photograph */
        .left-panel-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 20%;
            display: block;
            z-index: 0;
        }

        /* Subtle gradient overlay — keeps text readable without killing the photo */
        .left-panel::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                linear-gradient(to bottom,
                    rgba(0,0,0,0.38) 0%,
                    rgba(0,0,0,0.05) 35%,
                    rgba(0,0,0,0.05) 65%,
                    rgba(0,0,0,0.42) 100%);
            z-index: 1;
            pointer-events: none;
        }

        .left-top,
        .left-bottom {
            position: relative;
            z-index: 2;
        }

        /* Wordmark */
        .left-wordmark {
            display: inline-block;
            font-family: 'Playfair Display', serif;
            font-size: 1.375rem;
            font-weight: 400;
            letter-spacing: -0.01em;
            color: #ffffff;
            text-shadow: 0 1px 4px rgba(0,0,0,0.3);
            text-decoration: none;
            cursor: pointer;
        }

        /* Bottom meta */
        .left-bottom {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 0.6875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: rgba(255,255,255,0.75);
        }

        /* ─── Right Panel ─────────────────────────────────────────────── */
        .right-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: safe center;
            width: 50%;
            height: 100%;
            padding: 2rem 3rem;
            background: var(--bone);
            position: relative;
            overflow-y: auto;
        }

        /* Mobile logo — shown only on small screens */
        .mobile-logo {
            display: none;
            position: absolute;
            top: 2rem;
            left: 2rem;
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem;
            font-weight: 400;
            color: var(--ink);
            letter-spacing: -0.01em;
            text-decoration: none;
            cursor: pointer;
        }

        .form-container {
            width: 100%;
            max-width: 380px;
        }

        /* Header */
        .form-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.875rem;
            font-weight: 400;
            letter-spacing: -0.02em;
            color: var(--ink);
            margin-bottom: 0.5rem;
        }

        .form-subtitle {
            font-size: 0.8125rem;
            color: var(--mid);
            font-weight: 400;
        }

        /* Error banner */
        .error-banner {
            background: rgba(124, 45, 45, 0.08);
            border: 1px solid rgba(124, 45, 45, 0.35);
            color: #7c2d2d;
            padding: 0.75rem 1rem;
            font-size: 0.8125rem;
            border-radius: 2px;
            margin-bottom: 1.25rem;
        }

        .error-banner ul {
            margin: 0;
            padding-left: 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        /* Field groups */
        .field-group {
            margin-bottom: 1rem;
        }

        .field-label {
            display: block;
            font-size: 0.6875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #66635d;
            margin-bottom: 0.4375rem;
        }

        .input-wrap {
            position: relative;
        }

        .field-input {
            width: 100%;
            padding: 0.8125rem 1rem;
            border: 1px solid var(--line);
            border-radius: 2px;
            font-size: 0.875rem;
            font-family: 'Inter', sans-serif;
            color: var(--ink);
            background: transparent;
            outline: none;
            box-shadow: none;
            transition: border-color 0.15s ease;
            -webkit-appearance: none;
        }

        .field-input.has-toggle {
            padding-right: 2.75rem;
        }

        .field-input.has-error {
            border-color: #9e4747;
        }

        .field-input::placeholder {
            color: var(--mid);
        }

        .field-input:focus {
            border-color: var(--ink);
            outline: 2px solid var(--ink);
            outline-offset: 2px;
            box-shadow: none;
        }

        .pw-toggle {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--mid);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            transition: color 0.15s ease;
        }

        .pw-toggle:hover {
            color: var(--ink);
        }

        .pw-toggle:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 2px;
            border-radius: 2px;
        }

        .field-hint {
            font-size: 0.725rem;
            color: var(--mid);
            margin-top: 0.375rem;
            letter-spacing: 0.01em;
        }

        .field-error {
            font-size: 0.75rem;
            color: #7c2d2d;
            margin-top: 0.375rem;
        }

        /* Submit button */
        .btn-submit {
            width: 100%;
            padding: 0.9375rem 1rem;
            background: var(--ink);
            color: var(--bone);
            border: none;
            border-radius: 2px;
            font-family: 'Inter', sans-serif;
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            cursor: pointer;
            margin-top: 0.625rem;
            position: relative;
            overflow: hidden;
            isolation: isolate;
        }

        .btn-submit span {
            position: relative;
            z-index: 2;
            display: block;
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            inset: 0;
            background: #2e2e2e;
            z-index: 1;
            transform: translateY(101%);
            transition: transform 0.45s cubic-bezier(.6, 0, .2, 1);
        }

        .btn-submit:hover:not(:disabled)::before {
            transform: translateY(0);
        }

        .btn-submit:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 4px;
        }

        .btn-submit:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        /* Divider */
        .form-divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1.5rem 0 1.25rem;
        }

        .divider-line {
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        .divider-label {
            font-size: 0.6875rem;
            color: var(--mid);
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        /* Sign In link */
        .form-footer {
            text-align: center;
            font-size: 0.8125rem;
            color: #66635d;
        }

        .form-footer a {
            color: var(--ink);
            font-weight: 500;
            text-decoration: none;
            position: relative;
            display: inline-block;
            padding-bottom: 2px;
        }

        .form-footer a::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            height: 1px;
            background: var(--ink);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.45s cubic-bezier(.6, 0, .2, 1);
        }

        .form-footer a:hover::after {
            transform: scaleX(1);
            transform-origin: left;
        }

        .form-footer a:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 4px;
        }

        /* Autofill override */
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px var(--bone) inset !important;
            -webkit-text-fill-color: var(--ink) !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        @media (prefers-reduced-motion: reduce) {
            .btn-submit::before,
            .form-footer a::after,
            .field-input,
            .pw-toggle {
                transition: none !important;
            }
        }

        /* ─── Responsive ─────────────────────────────────────────────── */
        @media (max-width: 768px) {
            body {
                height: auto;
                overflow: auto;
            }

            .auth-wrapper {
                flex-direction: column;
                height: auto;
                min-height: 100vh;
            }

            .left-panel {
                display: none;
            }

            .right-panel {
                width: 100%;
                height: auto;
                min-height: 100vh;
                padding: 5.5rem 2rem 3rem;
                justify-content: flex-start;
                overflow-y: visible;
            }

            .mobile-logo {
                display: block;
            }

            .form-container {
                max-width: 100%;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            .left-panel {
                width: 40%;
                padding: 2rem 2rem;
            }

            .right-panel {
                width: 60%;
            }
        }
    </style>
</head>
<body>

<div class="auth-wrapper">

    {{-- ── Left Panel: Product Photography ───────────────────────── --}}
    <div class="left-panel">

        {{-- Full-bleed product photo --}}
        <img
            src="{{ asset('images/assets/quokkabottles-6gLya_-tnP8-unsplash.jpg') }}"
            alt="Alexa stainless steel bottle"
            class="left-panel-photo"
        >

        <div class="left-top">
            <a href="{{ route('home') }}" class="left-wordmark" aria-label="Alexa — Go to homepage">Alexa</a>
        </div>

        <div class="left-bottom">
            <span>Stainless Steel</span>
            <span>&copy; {{ date('Y') }} Alexa</span>
        </div>

    </div>

    {{-- ── Right Panel: Registration Form ────────────────────────── --}}
    <div class="right-panel">

        {{-- Mobile wordmark (hidden on desktop) --}}
        <a href="{{ route('home') }}" class="mobile-logo" aria-label="Alexa — Go to homepage">Alexa</a>

        <div class="form-container">

            <div class="form-header">
                <h1 class="form-title">Join Alexa</h1>
                <p class="form-subtitle">Create your Alexa account.</p>
            </div>

            @if ($errors->any())
                <div class="error-banner">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.post') }}" method="POST" id="register-form" autocomplete="on">
                @csrf

                {{-- Full Name --}}
                <div class="field-group">
                    <label for="name" class="field-label">Full Name</label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="field-input @error('name') has-error @enderror"
                        value="{{ old('name') }}"
                        placeholder="Your full name"
                        autocomplete="name"
                        required
                        autofocus
                    >
                    @error('name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div class="field-group">
                    <label for="email" class="field-label">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="field-input @error('email') has-error @enderror"
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="field-group">
                    <label for="password" class="field-label">Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="field-input has-toggle @error('password') has-error @enderror"
                            placeholder="Min. 8 chars, uppercase &amp; number"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            id="toggle-password"
                            class="pw-toggle"
                            onclick="togglePasswordVisibility('password', 'eye-icon-pw')"
                            aria-label="Toggle password visibility"
                        >
                            <svg id="eye-icon-pw" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <p class="field-hint">
                        At least 8 characters, one uppercase letter, and one number.
                    </p>
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Confirm Password --}}
                <div class="field-group">
                    <label for="password_confirmation" class="field-label">Confirm Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="field-input has-toggle @error('password_confirmation') has-error @enderror"
                            placeholder="Repeat your password"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            id="toggle-confirm-password"
                            class="pw-toggle"
                            onclick="togglePasswordVisibility('password_confirmation', 'eye-icon-confirm')"
                            aria-label="Toggle confirm password visibility"
                        >
                            <svg id="eye-icon-confirm" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-submit" id="btn-submit-register">
                    <span>Create Account</span>
                </button>
            </form>

            <div class="form-divider">
                <div class="divider-line"></div>
                <span class="divider-label">or</span>
                <div class="divider-line"></div>
            </div>

            <p class="form-footer">
                Already have an account?
                <a href="{{ route('login') }}" id="link-sign-in">Sign In</a>
            </p>

        </div>
    </div>

</div>

<script>
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    icon.innerHTML = isHidden
        ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>'
        : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
}
</script>

</body>
</html>
