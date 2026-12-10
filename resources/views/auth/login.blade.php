<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f7f2">
  <title>Masuk · SAHABAT AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/roles.css') }}">
  <style>
    body.login-page{min-height:100vh;display:grid;place-items:center;padding:22px;background:radial-gradient(circle at 14% 12%,#e8f0e4 0,transparent 31%),#f5f7f2}.login-card{width:min(410px,100%);background:#fff;border:1px solid #e9eee8;border-radius:15px;padding:30px;box-shadow:0 22px 70px #314c3510}.login-card .brand{padding:0 0 25px}.login-card h1{font-size:25px;margin:5px 0 7px}.login-card>p{font-size:10px;color:#87948d;line-height:1.6;margin-bottom:20px}.login-card label{display:block;font-size:9px;font-weight:700;color:#4c6052;margin:13px 0 7px}.login-card input{display:block;width:100%;height:39px;border:1px solid #e5ebe4;border-radius:7px;padding:0 11px;font-size:10px;outline:none}.login-card input:focus{border-color:#92b596}.password-field{position:relative}.password-field input{padding-right:55px}.password-toggle{position:absolute;right:7px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:#63836a;font-size:8px;font-weight:700;padding:6px;cursor:pointer}.login-card .button{width:100%;justify-content:center;margin-top:18px}.login-error{background:#fbefeb;color:#9d5f50;border-radius:7px;padding:9px 10px;font-size:9px;margin:12px 0}.login-foot{border-top:1px solid #eef1ed;padding-top:14px;margin-top:17px;font-size:8px;line-height:1.6;color:#94a098}.login-foot strong{color:#6f8673}
  </style>
</head>
<body class="login-page">
  <main class="login-card">
    <a class="brand" href="{{ route('login') }}" aria-label="SAHABAT AI">
      <span class="brand-mark"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 34S5 25.3 5 14.8C5 8 13 5 20 12c7-7 15-4 15 2.8C35 25.3 20 34 20 34Z"/><path d="M13 19.5h4l2-4 3.2 9 2-5H29"/></svg></span>
      <span><strong>SAHABAT<span>AI</span></strong><small>BERSAMA, LINGKUNGAN AMAN</small></span>
    </a>
    <div class="eyebrow"><span class="eyebrow-dot"></span>RUANG AMAN UNTUK BERTUMBUH</div>
    <h1>Selamat datang.</h1>
    <p>Masuk dengan akun yang sudah terdaftar di SAHABAT AI.</p>
    @if ($errors->any())
      <div class="login-error" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('login.store') }}" autocomplete="on">
      @csrf
      <label for="username">Nama pengguna</label>
      <input id="username" name="username" autocomplete="username" required maxlength="60" value="{{ old('username') }}">
      <label for="password">Kata sandi</label>
      <div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" required><button class="password-toggle" id="passwordToggle" type="button" aria-controls="password" aria-pressed="false">Lihat</button></div>
      <button class="button button-primary" type="submit">Masuk dengan aman <span>→</span></button>
    </form>
    <div class="login-foot"><strong>Privasi dan perlindungan.</strong> Akun siswa yang belum mendapat persetujuan tidak dapat masuk. Hubungi administrator institusi jika akunmu belum aktif.</div>
  </main>
  <script>
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('passwordToggle');
    passwordToggle.addEventListener('click', () => {
      const visible = passwordInput.type === 'password';
      passwordInput.type = visible ? 'text' : 'password';
      passwordToggle.textContent = visible ? 'Sembunyikan' : 'Lihat';
      passwordToggle.setAttribute('aria-pressed', String(visible));
    });
  </script>
</body>
</html>
