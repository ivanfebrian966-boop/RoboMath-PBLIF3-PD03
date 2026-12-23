@php
    $loginRole = request()->query('role');
    $loginRole = in_array($loginRole, ['siswa', 'guru', 'admin'], true) ? $loginRole : 'siswa';
    $loginRoles = [
        'siswa' => [
            'label' => 'Siswa',
            'kicker' => 'Halaman login siswa',
            'heading' => 'Yuk, masuk ke dashboard belajarmu!',
            'description' => 'Lanjutkan latihan soal, kumpulkan poin, dan lihat peringkatmu hari ini.',
            'submit' => 'Masuk ke Dashboard Siswa',
            'note' => 'Akun siswa dibuat oleh admin sekolah.',
            'icon' => '♟',
        ],
        'guru' => [
            'label' => 'Guru',
            'kicker' => 'Halaman login guru',
            'heading' => 'Selamat datang, Bapak/Ibu Guru!',
            'description' => 'Kelola kelas, bagikan kode ke siswa, dan pantau progres belajar mereka.',
            'submit' => 'Masuk ke Dashboard Guru',
            'note' => 'Akun guru dibuat oleh admin sekolah.',
            'icon' => '⌂',
        ],
        'admin' => [
            'label' => 'Admin',
            'kicker' => 'Halaman login admin',
            'heading' => 'Panel Admin RoboMath',
            'description' => 'Kelola materi dan review konten AI sebelum sampai ke siswa.',
            'submit' => 'Masuk ke Dashboard Admin',
            'note' => 'Khusus pengelola RoboMath.',
            'icon' => '⬡',
        ],
    ];
    $activeRole = $loginRoles[$loginRole];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - RoboMath</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --ink:#0f172a; --muted:#64748b; --line:#e8e2d9;
  --cream:#fbf6ef; --white:#fff;
  --red:#ff3b30; --blue:#3478f6; --orange:#ff9500; --green:#10b981; --purple:#7c3aed;
  --role-accent:#00976d; --role-soft:#e4f8ef; --role-shadow:rgba(0,151,109,.32);
}
*{box-sizing:border-box;margin:0}
html,body{min-height:100%}
body{
  font-family:'Inter',system-ui,sans-serif; color:var(--ink);
  background:
    radial-gradient(60% 50% at 30% 10%, #fff1d6 0%, transparent 70%),
    radial-gradient(50% 50% at 85% 90%, #ffe4e1 0%, transparent 70%),
    var(--cream);
  display:flex; align-items:center; justify-content:center; padding:24px;
  overflow-x:hidden;
}
.shell{
  width:100%; max-width:1040px; display:grid; grid-template-columns:1.05fr 1fr; gap:28px; align-items:stretch;
}

/* Left: playful panel */
.hero{display:flex;flex-direction:column;justify-content:center;gap:24px;padding:8px 8px 8px 0;position:relative}
.topbar{display:contents}
.home-button{
  display:inline-flex;align-items:center;gap:6px;padding:8px 13px;border:1px solid var(--line);border-radius:999px;
  background:rgba(255,255,255,.85);color:var(--ink);font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap;
  transition:background .15s,transform .15s;
}
.home-button{display:none}
.home-button:hover{background:#fff;transform:translateY(-1px)}
.home-button:focus-visible{outline:3px solid var(--role-accent);outline-offset:2px}

/* Official Logo Brand */
.logo-wrap{
  display:inline-flex; align-items:center; text-decoration:none; width:fit-content;
  transition:transform .25s cubic-bezier(0.34,1.56,0.64,1);
}
.logo-wrap:hover{transform:scale(1.05) rotate(-1deg)}
.brand-logo{
  height:42px; width:auto; display:block; filter:drop-shadow(0 2px 8px rgba(0,0,0,.06));
}

/* Playful Multicolored Headline */
.hero-title{
  font-family:'Poppins',sans-serif; font-weight:800;
  font-size:clamp(32px, 4.4vw, 50px); line-height:1.14; letter-spacing:-.035em;
  color:var(--ink); user-select:none;
}
.hero-lead{
  color:#0f172a; display:inline-block; margin-bottom:2px;
}
.word-group{
  display:inline-block; white-space:nowrap;
}
.char{
  display:inline-block; cursor:default;
  transition:transform 0.24s cubic-bezier(0.34,1.56,0.64,1), filter 0.22s ease;
  will-change:transform;
}
.char:hover{
  transform:translateY(-9px) scale(1.22) rotate(var(--r, 3deg));
  filter:drop-shadow(0 8px 14px rgba(0,0,0,0.18));
}

.hero p{color:var(--muted);line-height:1.6;max-width:420px}
.tiles{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;max-width:460px}
.tile{
  aspect-ratio:1;border-radius:22px;color:#fff;display:grid;place-items:center;
  font-family:'Poppins',sans-serif;font-weight:800;font-size:40px;
  box-shadow:0 14px 28px -12px rgba(0,0,0,.28);
}
.tile{
  --rot:0deg; --y:0px; transform:translateY(var(--y)) rotate(var(--rot));
  animation:pop .6s cubic-bezier(.34,1.56,.64,1) both, float 4s ease-in-out infinite;
  animation-delay:var(--d,0s), calc(var(--d,0s) + .6s);
}
.tile.g{background:var(--green);--rot:-5deg;--d:.1s}
.tile.b{background:var(--blue);--rot:3deg;--y:10px;--d:.25s}
.tile.o{background:var(--orange);--rot:-2deg;--d:.4s}
.tile.m{background:var(--red);--rot:4deg;--y:8px;--d:.55s}
@keyframes pop{from{opacity:0;transform:translateY(24px) scale(.6) rotate(calc(var(--rot) - 12deg))}
  to{opacity:1;transform:translateY(var(--y)) scale(1) rotate(var(--rot))}}
@keyframes float{0%,100%{transform:translateY(var(--y)) rotate(var(--rot))}
  50%{transform:translateY(calc(var(--y) - 8px)) rotate(calc(var(--rot) + 2deg))}}
.tile small{display:block;font:600 12px 'Inter',sans-serif;opacity:.9;text-align:center;margin-top:-6px}

/* Right: form card */
.card{
  background:rgba(255,255,255,.9); border:1px solid #fff; border-radius:32px; padding:44px 40px;
  box-shadow:0 30px 60px -28px rgba(15,23,42,.25), 0 0 0 1px var(--line);
}
.card h2{font-family:'Poppins',sans-serif;font-weight:800;font-size:32px;letter-spacing:-.03em}
.card .sub{color:var(--muted);margin:6px 0 28px;font-size:15px}
.role-switch{
  display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px;padding:4px;margin-bottom:24px;
  border:1px solid var(--line);border-radius:999px;background:#fff;
}
.role-tab{
  display:flex;align-items:center;justify-content:center;gap:6px;min-width:0;padding:9px 8px;border-radius:999px;
  color:#475569;font-size:12px;font-weight:700;text-decoration:none;transition:background .15s,color .15s,box-shadow .15s;
}
.role-tab:hover{background:#f8fafc}
.role-tab.active{background:var(--role-accent);color:#fff;box-shadow:0 5px 12px var(--role-shadow)}
.role-tab:focus-visible{outline:3px solid var(--role-accent);outline-offset:2px}
.role-icon{font-size:13px;line-height:1}
.role-kicker{
  display:inline-flex;align-items:center;gap:6px;margin-bottom:10px;padding:5px 10px;border-radius:999px;
  background:var(--role-soft);color:var(--role-accent);font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;
}
.mobile-footer{display:block;margin-top:auto;padding-top:24px;text-align:center;color:var(--muted);font-size:11px}
.role-switch,.role-kicker,.mobile-role-copy,.mobile-submit,.mobile-footer{display:none}
.field{margin-bottom:18px}
.row{display:flex;justify-content:space-between;align-items:baseline}
label{font-weight:600;font-size:13px}
.input{position:relative;margin-top:8px}
input[type=email],input[type=password],input[type=text]{
  width:100%;height:54px;border-radius:999px;border:1.5px solid var(--line);background:#fff;
  padding:0 22px;font:500 15px 'Inter',sans-serif;color:var(--ink);transition:border-color .15s, box-shadow .15s;
}
input::placeholder{color:#a3acb9}
input:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 4px rgba(52,120,246,.15)}
.input.err input{border-color:var(--red)}
.toggle{position:absolute;right:8px;top:7px;height:40px;padding:0 14px;border:0;border-radius:999px;background:transparent;color:var(--muted);font:600 13px 'Inter',sans-serif;cursor:pointer}
.toggle:hover{background:#f4f1ea}
.toggle:focus-visible{outline:3px solid var(--blue)}
.msg{color:#d92d20;font-size:13px;margin:8px 0 0 6px}
.remember{display:flex;align-items:center;gap:10px;font-size:14px;color:var(--muted);margin:4px 0 24px;cursor:pointer}
.remember input{width:20px;height:20px;accent-color:var(--blue);border-radius:6px}
.btn{
  width:100%;height:56px;border:0;border-radius:999px;color:#fff;cursor:pointer;
  font:700 16px 'Poppins',sans-serif;letter-spacing:-.01em;
  background:linear-gradient(135deg,#1D78F5,#3478F6);
  box-shadow:0 14px 24px -10px rgba(52,120,246,.55);transition:transform .15s, box-shadow .15s;
}
.btn:hover{transform:translateY(-2px);box-shadow:0 18px 28px -10px rgba(52,120,246,.65)}
.btn:active{transform:translateY(0)}
.btn:focus-visible{outline:4px solid rgba(52,120,246,.4);outline-offset:3px}
.back{display:block;text-align:center;margin-top:22px;font-size:14px;font-weight:600;color:var(--muted);text-decoration:none}
.back:hover{color:var(--ink)}
.alert{background:#fff1f0;border:1px solid #ffd3cf;color:#b42318;border-radius:18px;padding:12px 16px;font-size:14px;margin-bottom:18px}

/* After Effects / Cursor Sparkle Particles */
.cursor-particle {
  position: fixed;
  pointer-events: none;
  border-radius: 50%;
  transform: translate(-50%, -50%);
  animation: particleFade 0.65s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
  z-index: 99999;
}
@keyframes particleFade {
  0% {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1);
  }
  100% {
    opacity: 0;
    transform: translate(calc(-50% + var(--dx, 0px)), calc(-50% + var(--dy, -24px))) scale(0.2);
  }
}

@media (max-width:860px){
  body{
    min-height:100vh;align-items:flex-start;justify-content:center;padding:0;
    background:linear-gradient(180deg,var(--role-soft),#fff 56%,var(--role-soft));
  }
  body[data-login-role="guru"]{--role-accent:#3478f6;--role-soft:#e7efff;--role-shadow:rgba(52,120,246,.32)}
  body[data-login-role="admin"]{--role-accent:#f59e0b;--role-soft:#fff5d8;--role-shadow:rgba(245,158,11,.3)}
  body[data-login-role="guru"] .btn{background:linear-gradient(135deg,#1D78F5,#3478F6);box-shadow:0 14px 24px -10px var(--role-shadow)}
  body[data-login-role="admin"] .btn{background:var(--role-accent)}
  body[data-login-role="siswa"] .btn{background:var(--role-accent)}
  body[data-login-role="guru"] .btn:hover,
  body[data-login-role="admin"] .btn:hover,
  body[data-login-role="siswa"] .btn:hover{box-shadow:0 18px 28px -10px var(--role-shadow);filter:brightness(.96)}
  body[data-login-role="guru"] input:focus,
  body[data-login-role="admin"] input:focus,
  body[data-login-role="siswa"] input:focus{border-color:var(--role-accent);box-shadow:0 0 0 4px var(--role-shadow)}
  body[data-login-role="guru"] .toggle,
  body[data-login-role="admin"] .toggle,
  body[data-login-role="siswa"] .toggle{color:var(--role-accent)}
  body[data-login-role="guru"] .toggle:focus-visible,
  body[data-login-role="admin"] .toggle:focus-visible,
  body[data-login-role="siswa"] .toggle:focus-visible{outline-color:var(--role-accent)}
  body[data-login-role="guru"] .remember input,
  body[data-login-role="admin"] .remember input,
  body[data-login-role="siswa"] .remember input{accent-color:var(--role-accent)}
  .shell{grid-template-columns:1fr;gap:0;width:100%;max-width:460px;min-height:100vh;padding:18px 24px 24px}
  .hero{gap:0;padding:0;align-items:stretch;text-align:left}
  .hero-title,.hero p,.tiles{display:none}
  .topbar{display:flex}
  .home-button{display:inline-flex}
  .brand-logo{height:34px}
  .home-button{padding:7px 11px;font-size:11px}
  .card{display:flex;flex-direction:column;min-height:calc(100vh - 76px);padding:26px 0 8px;border:0;border-radius:0;background:transparent;box-shadow:none}
  .role-switch{display:grid}
  .role-kicker,.mobile-role-copy,.mobile-submit,.mobile-footer{display:block}
  .desktop-role-copy,.desktop-submit,.back{display:none}
  .role-switch{gap:3px;margin-bottom:22px;padding:4px}
  .role-tab{gap:5px;padding:9px 5px;font-size:12px}
  .card h2{max-width:370px;font-size:26px}
  .card .sub{max-width:390px;margin:7px 0 22px;font-size:13px;line-height:1.55}
  .field{margin-bottom:16px}
  input[type=email],input[type=password],input[type=text]{height:52px;padding:0 18px;font-size:14px}
  .remember{margin:2px 0 22px;font-size:12px}
  .btn{height:52px;font-size:14px}
  .mobile-footer{padding-top:20px;font-size:10px}
}
@media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}.cursor-particle{display:none!important}}
</style>
</head>
<body data-login-role="{{ $loginRole }}">
<main class="shell">
 
  <section class="hero" aria-hidden="false">
    <div class="topbar">
      <a class="logo-wrap" href="{{ url('/') }}" aria-label="RoboMath">
        <img src="{{ asset('images/logo.png') }}" alt="RoboMath Logo" class="brand-logo">
      </a>
      <a class="home-button" href="{{ url('/') }}"><span aria-hidden="true">‹</span> Beranda</a>
    </div>

    <!-- Headline Warna-Warni Sesuai Desain & Interaktif -->
    <h1 class="hero-title">
      <span class="hero-lead">Yuk, lanjutkan</span><br>
      <span class="word-group">
        <span class="char" style="color:#FF3B30; --r:-4deg;">p</span><span class="char" style="color:#FF5E1A; --r:4deg;">e</span><span class="char" style="color:#FF8500; --r:-3deg;">t</span><span class="char" style="color:#FF9500; --r:3deg;">u</span><span class="char" style="color:#FFA600; --r:-4deg;">a</span><span class="char" style="color:#FFB700; --r:4deg;">l</span><span class="char" style="color:#E5B800; --r:-3deg;">a</span><span class="char" style="color:#C6B800; --r:3deg;">n</span><span class="char" style="color:#8CC61E; --r:-4deg;">g</span><span class="char" style="color:#10B981; --r:4deg;">a</span><span class="char" style="color:#10B981; --r:-3deg;">n</span>
      </span><br>
      <span class="word-group">
        <span class="char" style="color:#10B981; --r:-4deg;">m</span><span class="char" style="color:#0EA57A; --r:4deg;">a</span><span class="char" style="color:#0B9B74; --r:-3deg;">t</span><span class="char" style="color:#00A88F; --r:3deg;">e</span><span class="char" style="color:#0299B8; --r:-4deg;">m</span><span class="char" style="color:#0284C7; --r:4deg;">a</span><span class="char" style="color:#1D78F5; --r:-3deg;">t</span><span class="char" style="color:#3478F6; --r:3deg;">i</span><span class="char" style="color:#4F62ED; --r:-4deg;">k</span><span class="char" style="color:#6D4FE6; --r:4deg;">a</span><span class="char" style="color:#7C3AED; --r:-3deg;">m</span><span class="char" style="color:#7C3AED; --r:3deg;">u</span><span class="char" style="color:#7C3AED; --r:-4deg;">!</span>
      </span>
    </h1>

    <p>Kumpulkan poin, selesaikan tantangan hari ini, dan raih prestasi terbaikmu.</p>

    <div class="tiles" aria-hidden="true">
      <div class="tile g">+</div>
      <div class="tile b">&times;</div>
      <div class="tile o">&divide;</div>
      <div class="tile m">&minus;</div>
    </div>
  </section>
 
  <section class="card">
    <nav class="role-switch" aria-label="Pilih jenis akun">
      @foreach($loginRoles as $roleKey => $role)
        <a
          href="{{ route('login', ['role' => $roleKey]) }}"
          class="role-tab {{ $loginRole === $roleKey ? 'active' : '' }}"
          @if($loginRole === $roleKey) aria-current="page" @endif
        >
          <span class="role-icon" aria-hidden="true">{{ $role['icon'] }}</span>
          {{ $role['label'] }}
        </a>
      @endforeach
    </nav>

    <span class="role-kicker">{{ $activeRole['kicker'] }}</span>
    <h2><span class="desktop-role-copy">Selamat datang!</span><span class="mobile-role-copy">{{ $activeRole['heading'] }}</span></h2>
    <p class="sub"><span class="desktop-role-copy">Masuk untuk lanjutkan belajar matematika.</span><span class="mobile-role-copy">{{ $activeRole['description'] }}</span></p>
 
    @if (isset($errors) && $errors->any())
      <div class="alert" role="alert">{{ $errors->first() }}</div>
    @endif
 
    <form method="POST" action="{{ route('login') }}">
      @csrf
 
      <div class="field">
        <label for="email">Alamat email</label>
        <div class="input @error('email') err @enderror">
          <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="contoh@email.com" autocomplete="email" required autofocus>
        </div>
      </div>
 
      <div class="field">
        <div class="row">
          <label for="password">Kata sandi</label>
        </div>
        <div class="input">
          <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
          <button type="button" class="toggle" id="toggle" aria-label="Tampilkan kata sandi">Lihat</button>
        </div>
      </div>
 
      <label class="remember">
        <input type="checkbox" name="remember"> Ingat saya
      </label>
 
      <button type="submit" class="btn"><span class="desktop-submit">Masuk sekarang</span><span class="mobile-submit">{{ $activeRole['submit'] }} <span aria-hidden="true">→</span></span></button>
      <a class="back" href="{{ url('/') }}">Kembali ke beranda</a>

    </form>
    <p class="mobile-footer">{{ $activeRole['note'] }}</p>
  </section>
 
</main>

<script>
  // Toggle password visibility
  const pw = document.getElementById('password'), tg = document.getElementById('toggle');
  if (tg && pw) {
    tg.addEventListener('click', () => {
      const show = pw.type === 'password';
      pw.type = show ? 'text' : 'password';
      tg.textContent = show ? 'Sembunyi' : 'Lihat';
      tg.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
  }

  // After Effects / Playful Cursor Particle Trail Effect
  const colors = ['#FF3B30', '#FF9500', '#FFCC00', '#10B981', '#00A88F', '#3478F6', '#7C3AED', '#EC4899'];
  let lastX = 0, lastY = 0, lastTime = 0;

  window.addEventListener('mousemove', (e) => {
    const now = Date.now();
    const dist = Math.hypot(e.clientX - lastX, e.clientY - lastY);
    if (now - lastTime > 35 && dist > 8) {
      lastTime = now;
      lastX = e.clientX;
      lastY = e.clientY;
      createParticle(e.clientX, e.clientY);
    }
  });

  function createParticle(x, y) {
    const p = document.createElement('div');
    p.className = 'cursor-particle';
    const size = Math.floor(Math.random() * 6) + 5; // 5px - 10px
    const color = colors[Math.floor(Math.random() * colors.length)];
    const dx = (Math.random() - 0.5) * 36;
    const dy = - (Math.random() * 24 + 12);

    p.style.width = size + 'px';
    p.style.height = size + 'px';
    p.style.background = color;
    p.style.left = x + 'px';
    p.style.top = y + 'px';
    p.style.setProperty('--dx', dx + 'px');
    p.style.setProperty('--dy', dy + 'px');

    document.body.appendChild(p);
    setTimeout(() => { p.remove(); }, 650);
  }
</script>
</body>
</html>
