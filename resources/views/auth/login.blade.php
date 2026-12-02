<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.pwa-head', ['themeColor' => '#020617', 'appleStatusBar' => 'black-translucent'])
    <title>Log In | {{ \App\Models\Setting::get('site_title') ?: \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}</title>
    @if(\App\Models\Setting::get('lab_favicon'))
      <link class="favicon" rel="icon" type="image/png" href="{{ asset('storage/' . \App\Models\Setting::get('lab_favicon')) }}">
    @else
      <link class="favicon" rel="icon" type="image/png" href="/favicon.ico">
    @endif

    <!-- Google Font: Inter -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <!-- Bootstrap 4 (for grid & utilities) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <style>
        /* ----- Reset & Base ----- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :focus-visible {
            outline: 2px solid #38BDF8 !important;
            outline-offset: 2px;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.3);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #020617;
            height: 100vh;
            display: flex;
            overflow: hidden;
        }

        .split-layout {
            display: flex;
            width: 100%;
            height: 100vh;
        }

        /* ----- Left Side (65%) – Digital Globe ----- */
        .globe-side {
            flex: 0 0 65%;
            position: relative;
            background: #020617;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .globe-side canvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: block;
        }

        .globe-side::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, rgba(56, 189, 248, 0.05) 0%, rgba(2, 6, 23, 0.7) 100%);
            pointer-events: none;
        }

        /* ----- Right Side (35%) – Dark Gradient + Glass Card ----- */
        .form-side {
            flex: 1;
            position: relative;
            background: linear-gradient(145deg, #020617 0%, #07162D 50%, #0F172A 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            overflow: hidden;
        }

        /* Subtle background particles on right side */
        .form-side canvas#rightParticles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 400px;
            animation: fadeIn 0.8s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Glassmorphism Login Card */
        .login-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6), 0 0 40px rgba(56, 189, 248, 0.08);
            transition: box-shadow 0.3s ease;
        }

        .login-card:hover {
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7), 0 0 60px rgba(56, 189, 248, 0.12);
        }

        /* Branding inside card */
        .brand {
            text-align: center;
            margin-bottom: 2.2rem;
        }

        .brand .logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 72px;
            height: 72px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38BDF8;
            border-radius: 16px;
            font-size: 30px;
            font-weight: 700;
            margin-bottom: 0.75rem;
            box-shadow: 0 8px 20px rgba(56, 189, 248, 0.15);
            transition: border-color 0.3s;
        }

        .brand h1 {
            font-size: 1.6rem;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 0.25rem;
            letter-spacing: -0.5px;
        }

        .brand p {
            color: #94A3B8;
            font-size: 0.9rem;
            margin-bottom: 0;
        }

        /* Form fields */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            font-weight: 500;
            font-size: 0.9rem;
            color: #CBD5E1;
        }

        .input-group {
            position: relative;
        }

        .input-group .input-group-prepend .input-group-text {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-right: 0;
            color: #38BDF8;
            border-radius: 12px 0 0 12px;
            padding: 0 14px;
            backdrop-filter: blur(4px);
        }

        .form-control-custom {
            height: 48px;
            border-radius: 0 12px 12px 0;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-left: 0;
            padding-left: 16px;
            font-size: 0.95rem;
            background-color: rgba(255, 255, 255, 0.06);
            color: #FFFFFF;
            transition: all 0.3s ease;
            width: 100%;
        }

        .form-control-custom:focus {
            background-color: rgba(255, 255, 255, 0.10);
            border-color: #38BDF8;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.12);
            color: #FFFFFF;
            outline: 0;
        }

        .form-control-custom.is-invalid {
            border-color: #dc3545;
            box-shadow: none;
        }

        .form-control-custom.is-invalid:focus {
            box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.15);
        }

        .input-group .input-group-append .input-group-text {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-left: 0;
            border-radius: 0 12px 12px 0;
            color: #94A3B8;
            cursor: pointer;
            padding: 0 14px;
            backdrop-filter: blur(4px);
            transition: background 0.2s, color 0.2s;
        }

        .input-group .input-group-append .input-group-text:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #38BDF8;
        }

        /* Custom checkbox */
        .custom-checkbox .custom-control-label {
            color: #CBD5E1;
            font-size: 0.9rem;
        }

        .custom-checkbox .custom-control-label::before {
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.06);
        }

        .custom-checkbox .custom-control-input:checked ~ .custom-control-label::before {
            background-color: #38BDF8;
            border-color: #38BDF8;
        }

        /* Login button */
        .btn-login {
            height: 48px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            background: linear-gradient(135deg, #0066cc 0%, #38BDF8 100%);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            width: 100%;
            letter-spacing: 0.3px;
            box-shadow: 0 4px 15px rgba(56, 189, 248, 0.25);
        }

        .btn-login i {
            margin-left: 8px;
            transition: transform 0.2s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(56, 189, 248, 0.35);
            background: linear-gradient(135deg, #0052a3 0%, #22b8f0 100%);
        }

        .btn-login:hover i {
            transform: translateX(4px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        /* Footer */
        .login-footer {
            text-align: center;
            margin-top: 1.5rem;
            color: #64748B;
            font-size: 0.8rem;
        }

        /* ----- Responsive ----- */
        @media (max-width: 991.98px) {
            .globe-side {
                flex: 0 0 55%;
            }
            .form-side {
                padding: 1.5rem;
            }
            .login-wrapper {
                max-width: 360px;
            }
            .login-card {
                padding: 2rem 1.5rem;
            }
        }

        @media (max-width: 767.98px) {
            .split-layout {
                flex-direction: column;
            }
            .globe-side {
                flex: 0 0 0;
                height: 0;
                display: none;
            }
            .form-side {
                flex: 1;
                padding: 2rem 1.5rem;
                align-items: flex-start;
                padding-top: 3rem;
            }
            .login-wrapper {
                max-width: 100%;
            }
            .brand .logo {
                width: 60px;
                height: 60px;
                font-size: 22px;
            }
            .brand h1 {
                font-size: 1.4rem;
            }
            .login-card {
                padding: 2rem 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .form-side {
                padding: 1.5rem 1rem;
            }
            .brand .logo {
                width: 50px;
                height: 50px;
                font-size: 18px;
            }
            .login-card {
                padding: 1.5rem 1rem;
            }
        }
    </style>
</head>
<body>

<div class="split-layout">

    <!-- ===== LEFT SIDE: DIGITAL GLOBE (65%) ===== -->
    <div class="globe-side">
        <canvas id="globeCanvas"></canvas>
    </div>

    <!-- ===== RIGHT SIDE: DARK GRADIENT + GLASS CARD (35%) ===== -->
    <div class="form-side">
        <!-- Background particles canvas -->
        <canvas id="rightParticles"></canvas>

        <div class="login-wrapper">
            <div class="login-card">

                <!-- Brand -->
                @php
                  $authLogoUrl = \App\Models\Setting::get('lab_logo');
                  $authSiteName = \App\Models\Setting::get('site_title') ?: \App\Models\Setting::get('lab_name', 'Barak Pathology Lab');
                @endphp
                <div class="brand">
                    @if($authLogoUrl)
                      <div class="mb-3 text-center">
                        <img src="{{ asset('storage/' . $authLogoUrl) }}" alt="{{ $authSiteName }}" style="max-height: 55px;" onerror="this.style.display='none'">
                      </div>
                    @else
                      <div class="logo">
                          <i class="fas fa-flask"></i>
                      </div>
                    @endif
                    <h1>{{ $authSiteName }}</h1>
                    <p>Internal Lab Portal</p>
                </div>

                <!-- Alerts -->
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show text-left small" role="alert">
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="padding: .5rem 1rem;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show text-left small" role="alert">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="padding: .5rem 1rem;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if($errors->any() && !session('error'))
                    <div class="alert alert-warning alert-dismissible fade show text-left small" role="alert">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Please check the form for errors.
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="padding: .5rem 1rem;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <!-- Login Form -->
                <form action="{{ route('login') }}" method="post" id="loginForm">
                    @csrf

                    <!-- Employee ID -->
                    <div class="form-group text-left">
                        <label for="employeeIdInput">Employee ID</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="fas fa-id-card"></i>
                                </div>
                            </div>
                            <input type="text" name="employee_id" id="employeeIdInput" class="form-control-custom @error('employee_id') is-invalid @enderror" placeholder="e.g. E0001" value="{{ old('employee_id') }}" required autofocus>
                        </div>
                        @error('employee_id')
                            <span class="text-danger small mt-1 d-block">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div class="form-group text-left mb-4">
                        <div class="d-flex justify-content-between">
                            <label for="passwordInput">Password</label>
                            <a href="#" class="forgot-link" id="forgotPasswordLink">Forgot Password?</a>
                        </div>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </div>
                            </div>
                            <input type="password" name="password" id="passwordInput" class="form-control-custom @error('password') is-invalid @enderror" style="border-radius: 0; border-right: 0;" placeholder="Enter password" required>
                            <div class="input-group-append">
                                <button type="button" class="input-group-text" id="togglePassword" aria-label="Show password" aria-pressed="false">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        @error('password')
                            <span class="text-danger small mt-1 d-block">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <!-- Remember me -->
                    <div class="form-group text-left mb-4">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="remember">Remember me</label>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-login font-weight-bold" id="submitBtn">
                        Sign In <i class="fas fa-arrow-right-to-bracket"></i>
                    </button>
                </form>

                <div class="login-footer">
                    <div>&copy; {{ date('Y') }} {{ $authSiteName }}</div>
                    <div class="mt-2">
                        <button type="button"
                                class="btn btn-sm btn-outline-info d-none"
                                data-pwa-install-btn
                                hidden
                                aria-label="Install Barak Lab application">
                            <i class="fas fa-download mr-1" data-pwa-install-icon aria-hidden="true"></i>
                            <span data-pwa-install-label>Install App</span>
                        </button>
                    </div>
                </div>

            </div> <!-- /login-card -->
        </div> <!-- /login-wrapper -->
    </div> <!-- /form-side -->

</div> <!-- /split-layout -->

<!-- ============================================================ -->
<!--  LEFT GLOBE SCRIPT                                           -->
<!-- ============================================================ -->
<script>
    (function() {
        const canvas = document.getElementById('globeCanvas');
        const ctx = canvas.getContext('2d');

        let width, height;
        let particles = [];
        const numParticles = 400;
        const maxDist = 180;

        function resize() {
            const rect = canvas.parentElement.getBoundingClientRect();
            width = rect.width;
            height = rect.height;
            canvas.width = width;
            canvas.height = height;
        }

        function initParticles() {
            particles = [];
            for (let i = 0; i < numParticles; i++) {
                const theta = Math.random() * Math.PI * 2;
                const phi = Math.acos(2 * Math.random() - 1);
                const radius = 250 + Math.random() * 30;
                const x = Math.sin(phi) * Math.cos(theta) * radius;
                const y = Math.sin(phi) * Math.sin(theta) * radius;
                const z = Math.cos(phi) * radius;
                particles.push({
                    x, y, z,
                    theta: theta,
                    phi: phi,
                    speed: 0.002 + Math.random() * 0.002,
                    radius: radius,
                    r: 56 + Math.floor(Math.random() * 60),
                    g: 189 + Math.floor(Math.random() * 40),
                    b: 248 + Math.floor(Math.random() * 20),
                });
            }
        }

        function project(x, y, z) {
            const focal = 500;
            const scale = focal / (focal + z);
            const px = x * scale + width / 2;
            const py = y * scale + height / 2;
            return { px, py, scale };
        }

        function animate() {
            ctx.clearRect(0, 0, width, height);

            const angleY = 0.003;
            particles.forEach(p => {
                const cos = Math.cos(angleY);
                const sin = Math.sin(angleY);
                const x = p.x * cos + p.z * sin;
                const z = -p.x * sin + p.z * cos;
                p.x = x;
                p.z = z;
            });

            particles.sort((a, b) => a.z - b.z);

            for (let i = 0; i < particles.length; i++) {
                for (let j = i + 1; j < particles.length; j++) {
                    const dx = particles[i].x - particles[j].x;
                    const dy = particles[i].y - particles[j].y;
                    const dz = particles[i].z - particles[j].z;
                    const dist = Math.sqrt(dx*dx + dy*dy + dz*dz);
                    if (dist < maxDist) {
                        const proj1 = project(particles[i].x, particles[i].y, particles[i].z);
                        const proj2 = project(particles[j].x, particles[j].y, particles[j].z);
                        const opacity = 1 - (dist / maxDist);
                        ctx.beginPath();
                        ctx.moveTo(proj1.px, proj1.py);
                        ctx.lineTo(proj2.px, proj2.py);
                        ctx.strokeStyle = `rgba(56, 189, 248, ${opacity * 0.15})`;
                        ctx.lineWidth = 0.8;
                        ctx.stroke();
                    }
                }
            }

            particles.forEach(p => {
                const proj = project(p.x, p.y, p.z);
                const size = 2 + proj.scale * 1.5;
                const grad = ctx.createRadialGradient(
                    proj.px - 2, proj.py - 2, 0,
                    proj.px, proj.py, size
                );
                const alpha = 0.6 + proj.scale * 0.4;
                grad.addColorStop(0, `rgba(56, 189, 248, ${alpha})`);
                grad.addColorStop(0.5, `rgba(56, 189, 248, ${alpha * 0.8})`);
                grad.addColorStop(1, `rgba(56, 189, 248, 0)`);
                ctx.beginPath();
                ctx.arc(proj.px, proj.py, size, 0, Math.PI * 2);
                ctx.fillStyle = grad;
                ctx.fill();

                ctx.beginPath();
                ctx.arc(proj.px, proj.py, size * 0.4, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${0.5 + proj.scale * 0.5})`;
                ctx.fill();
            });

            requestAnimationFrame(animate);
        }

        window.addEventListener('resize', () => { resize(); });
        resize();
        initParticles();
        animate();
    })();
</script>

<!-- ============================================================ -->
<!--  RIGHT SIDE SUBTLE PARTICLES                                 -->
<!-- ============================================================ -->
<script>
    (function() {
        const canvas = document.getElementById('rightParticles');
        const ctx = canvas.getContext('2d');
        let width, height;
        let particles = [];
        const NUM = 60;
        const MAX_SPEED = 0.15;

        function resize() {
            const rect = canvas.parentElement.getBoundingClientRect();
            width = rect.width;
            height = rect.height;
            canvas.width = width;
            canvas.height = height;
        }

        function init() {
            particles = [];
            for (let i = 0; i < NUM; i++) {
                particles.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    vx: (Math.random() - 0.5) * MAX_SPEED,
                    vy: (Math.random() - 0.5) * MAX_SPEED,
                    radius: 1 + Math.random() * 2,
                    opacity: 0.1 + Math.random() * 0.15,
                });
            }
        }

        function animate() {
            ctx.clearRect(0, 0, width, height);

            particles.forEach(p => {
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0 || p.x > width) p.vx *= -1;
                if (p.y < 0 || p.y > height) p.vy *= -1;
                p.x = Math.max(0, Math.min(width, p.x));
                p.y = Math.max(0, Math.min(height, p.y));

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(56, 189, 248, ${p.opacity})`;
                ctx.fill();
            });

            requestAnimationFrame(animate);
        }

        window.addEventListener('resize', () => {
            resize();
            init();
        });

        resize();
        init();
        animate();
    })();
</script>

<!-- ============================================================ -->
<!--  PASSWORD TOGGLE & LOADING                                   -->
<!-- ============================================================ -->
<script>
    document.getElementById('togglePassword').addEventListener('click', function (e) {
        const passwordInput = document.getElementById('passwordInput');
        const icon = this.querySelector('i');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
            this.setAttribute('aria-pressed', 'true');
            this.setAttribute('aria-label', 'Hide password');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
            this.setAttribute('aria-pressed', 'false');
            this.setAttribute('aria-label', 'Show password');
        }
    });

    document.getElementById('loginForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Signing in...';
        btn.disabled = true;
    });

    // Import SweetAlert2 dynamically for the login page forgot password dialog
    const swalScript = document.createElement('script');
    swalScript.src = "https://cdn.jsdelivr.net/npm/sweetalert2@11";
    document.body.appendChild(swalScript);

    document.getElementById('forgotPasswordLink').addEventListener('click', function (e) {
        e.preventDefault();
        Swal.fire({
            title: 'Forgot Password?',
            html: '<p class="text-muted small">For security and audit tracking, password resets must be processed by a supervisor.</p>' +
                  '<p class="mb-2 font-weight-bold">Please contact the diagnostic lab administrator:</p>' +
                  '<p class="mb-1"><i class="fas fa-envelope text-primary mr-2"></i> {{ \App\Models\Setting::get("lab_email", "contact@baraklab.com") }}</p>' +
                  '<p><i class="fas fa-phone text-success mr-2"></i> {{ \App\Models\Setting::get("lab_phone", "+91 98765 43210") }}</p>',
            icon: 'info',
            confirmButtonText: 'Close',
            confirmButtonColor: '#0066cc',
            background: '#0f172a',
            color: '#ffffff'
        });
    });
</script>

@include('partials.pwa-ios-modal')
<script src="{{ asset('admin/js/pwa-accessibility.js') }}"></script>
</body>
</html>
