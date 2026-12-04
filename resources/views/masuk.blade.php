<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk | RAIDAS</title>
    <link rel="icon" href="{{ asset('images/raidas-logo.png') }}" type="image/png">
    <script>try{var t=localStorage.getItem('raidas-tema')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.dataset.theme=t}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:ital,wght@0,600;0,700;1,700&display=swap">
    @vite(['resources/css/masuk.css'])
    <style>
        .brand-logo {
            height: auto;
            object-fit: contain;
        }
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }
        .password-wrapper input[type="password"],
        .password-wrapper input[type="text"] {
            width: 100%;
            padding-right: 44px;
            box-sizing: border-box;
        }
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
        }
        .toggle-password:hover {
            color: #111827;
        }
        [data-theme="dark"] .toggle-password {
            color: #9ca3af;
        }
        [data-theme="dark"] .toggle-password:hover {
            color: #f3f4f6;
        }
        .toggle-password svg {
            width: 20px;
            height: 20px;
            pointer-events: none;
        }

        /* ---- animasi masuk logo RAIDAS ---- */
        .login-splash {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: grid;
            place-items: center;
            background: linear-gradient(160deg, #1b2254 0%, #00007a 65%, #10143a 100%);
            opacity: 1;
            visibility: visible;
            transition: opacity 0.6s ease, visibility 0.6s ease;
        }
        [data-theme="dark"] .login-splash {
            background: linear-gradient(160deg, #0b0d26 0%, #161a44 65%, #06081a 100%);
        }
        .login-splash.is-done {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .login-splash__box {
            display: grid;
            justify-items: center;
            gap: 22px;
            padding: 28px;
            animation: logoSplashIn 0.85s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .login-splash__logo {
            width: clamp(112px, 24vw, 176px);
            height: auto;
            max-width: 100%;
            object-fit: contain;
            filter: drop-shadow(0 14px 28px rgba(0, 0, 0, 0.45));
            animation: logoSplashFloat 1.6s ease-in-out infinite alternate;
        }
        .login-splash__bar {
            width: 180px;
            height: 4px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.22);
            overflow: hidden;
        }
        .login-splash__bar i {
            display: block;
            height: 100%;
            width: 45%;
            border-radius: 999px;
            background: #38bdf8;
            animation: splashBarMove 1.2s ease-in-out infinite alternate;
        }
        @keyframes logoSplashIn {
            from {
                opacity: 0;
                transform: translateY(16px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        @keyframes logoSplashFloat {
            from {
                transform: translateY(4px) scale(0.98);
            }
            to {
                transform: translateY(-6px) scale(1.03);
            }
        }
        @keyframes splashBarMove {
            from {
                transform: translateX(-25%);
            }
            to {
                transform: translateX(145%);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .login-splash,
            .login-splash__box,
            .login-splash__logo,
            .login-splash__bar i {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>
    <!-- Animasi masuk logo RAIDAS -->
    <div id="login-splash" class="login-splash" aria-hidden="true">
        <div class="login-splash__box">
            <img src="{{ asset('images/raidas-logo.png') }}" alt="RAIDAS" class="login-splash__logo">
            <span class="login-splash__bar"><i></i></span>
        </div>
    </div>

    <main class="lg">
        <section class="l" style="--logo-url: url('{{ asset('images/raidas-logo.png') }}');">
            <div class="l-inner">
                <img class="brand-logo" src="{{ asset('images/raidas-logo.png') }}" width="69" height="117" alt="RAIDAS" fetchpriority="high">
                <h1>Selamat datang!</h1>
                <span class="q">“Saluran tanpa sampah, Raidas solusinya”</span>
                <a class="btn-more" href="{{ route('tentang') }}">Pelajari Selengkapnya...</a>
            </div>
        </section>
        <section class="r">
            <form method="post" action="{{ route('login.store') }}">
                @csrf
                <h2>MASUK</h2>
                <p>Khusus operator RAIDAS</p>
                @if ($errors->any())
                    <div class="errt" role="alert">{{ $errors->first() }}</div>
                @endif
                <label for="username">Nama pengguna</label>
                <input id="username" name="username" type="text" autocomplete="username" autocapitalize="none" required placeholder="Nama pengguna" value="{{ old('username') }}">

                <label for="password">Kata sandi</label>
                <div class="password-wrapper">
                    <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Kata sandi">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Lihat kata sandi" title="Lihat kata sandi">
                        <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg id="eyeClosed" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>

                <button class="btn" type="submit">MASUK</button>
            </form>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('togglePassword');
            const inputPw = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');

            if (toggleBtn && inputPw) {
                toggleBtn.addEventListener('click', function () {
                    const show = inputPw.type === 'password';
                    inputPw.type = show ? 'text' : 'password';

                    if (eyeOpen && eyeClosed) {
                        eyeOpen.style.display = show ? 'none' : 'block';
                        eyeClosed.style.display = show ? 'block' : 'none';
                    }

                    const label = show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';
                    toggleBtn.setAttribute('aria-label', label);
                    toggleBtn.setAttribute('title', label);
                });
            }

            const splash = document.getElementById('login-splash');
            if (splash) {
                const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const delay = prefersReduced ? 0 : 1800;
                const fadeMs = prefersReduced ? 0 : 600;
                let hidden = false;

                const hideSplash = function () {
                    if (hidden) return;
                    hidden = true;
                    splash.classList.add('is-done');
                    setTimeout(function () {
                        if (splash.parentNode) {
                            splash.remove();
                        }
                    }, fadeMs);
                };

                setTimeout(hideSplash, delay);
                window.addEventListener('load', function () {
                    setTimeout(hideSplash, delay);
                }, { once: true });
            }
        });
    </script>
</body>
</html>