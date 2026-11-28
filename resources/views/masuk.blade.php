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
                <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Kata sandi">
                <button class="btn" type="submit">MASUK</button>
            </form>
        </section>
    </main>
</body>
</html>