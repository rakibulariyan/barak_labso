<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.pwa-head', ['themeColor' => '#020617', 'appleStatusBar' => 'black-translucent'])
    <title>Reset Password | {{ \App\Models\Setting::get('site_title') ?: \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}</title>
    @if(\App\Models\Setting::get('lab_favicon'))
      <link class="favicon" rel="icon" type="image/png" href="{{ asset('storage/' . \App\Models\Setting::get('lab_favicon')) }}">
    @else
      <link class="favicon" rel="icon" type="image/png" href="/favicon.ico">
    @endif

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :focus-visible {
            outline: 2px solid #38BDF8 !important;
            outline-offset: 2px;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.3);
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(145deg, #020617 0%, #07162D 50%, #0F172A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: #F8FAFC;
        }
        .auth-wrapper { width: 100%; max-width: 420px; }
        .auth-card {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 20px;
            padding: 2.25rem 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6), 0 0 40px rgba(56, 189, 248, 0.08);
        }
        .brand { text-align: center; margin-bottom: 1.75rem; }
        .brand .logo {
            display: inline-flex; align-items: center; justify-content: center;
            width: 64px; height: 64px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38BDF8; border-radius: 16px; font-size: 26px; margin-bottom: 0.75rem;
        }
        .brand h1 { font-size: 1.4rem; font-weight: 700; color: #FFFFFF; margin-bottom: 0.35rem; }
        .brand p { color: #94A3B8; font-size: 0.875rem; margin-bottom: 0; }
        .form-group label { font-weight: 500; font-size: 0.9rem; color: #CBD5E1; }
        .input-group-text {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-right: 0;
            color: #38BDF8;
            border-radius: 12px 0 0 12px;
            padding: 0 14px;
        }
        .form-control-custom {
            flex: 1;
            height: 48px;
            border-radius: 0 12px 12px 0;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-left: 0;
            padding: 0 16px;
            font-size: 0.95rem;
            background: rgba(255, 255, 255, 0.06);
            color: #FFFFFF;
            outline: none;
        }
        .form-control-custom::placeholder { color: #64748B; }
        .btn-submit {
            height: 48px; border-radius: 12px; font-weight: 600; font-size: 0.95rem;
            background: linear-gradient(135deg, #0066cc 0%, #38BDF8 100%);
            border: none; color: #fff; width: 100%;
            box-shadow: 0 4px 15px rgba(56, 189, 248, 0.25);
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #0052a3 0%, #22b8f0 100%);
            color: #fff;
        }
        .back-link { color: #38BDF8; font-size: 0.875rem; text-decoration: none; }
        .back-link:hover { color: #7DD3FC; text-decoration: underline; }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        @php
            $authSiteName = \App\Models\Setting::get('site_title') ?: \App\Models\Setting::get('lab_name', 'Barak Pathology Lab');
        @endphp
        <div class="brand">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1>Reset Password</h1>
            <p>Choose a new password for your account.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger small" role="alert">
                <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" id="resetForm">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group text-left">
                <label for="emailInput">Email Address</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text">
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>
                    <input type="email" name="email" id="emailInput" class="form-control-custom" value="{{ old('email', $email) }}" required autofocus>
                </div>
            </div>

            <div class="form-group text-left">
                <label for="passwordInput">New Password</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </div>
                    </div>
                    <input type="password" name="password" id="passwordInput" class="form-control-custom" placeholder="Minimum 8 characters" required>
                </div>
            </div>

            <div class="form-group text-left mb-4">
                <label for="passwordConfirmInput">Confirm Password</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </div>
                    </div>
                    <input type="password" name="password_confirmation" id="passwordConfirmInput" class="form-control-custom" placeholder="Re-enter new password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-submit" id="submitBtn">
                Reset Password <i class="fas fa-check ml-1"></i>
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="{{ route('login') }}" class="back-link">
                <i class="fas fa-arrow-left mr-1"></i> Back to Sign In
            </a>
        </div>
        <div class="text-center mt-3" style="color: #64748B; font-size: 0.8rem;">
            &copy; {{ date('Y') }} {{ $authSiteName }}
        </div>
    </div>
</div>
<script>
    document.getElementById('resetForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Resetting...';
        btn.disabled = true;
    });
</script>
</body>
</html>
