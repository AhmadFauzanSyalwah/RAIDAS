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
    </style>
</head>
<body>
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

            if (!toggleBtn || !inputPw) return;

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
        });
    </script>
</body>
</html>