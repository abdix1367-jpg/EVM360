<?php
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/view.php';
require_once __DIR__ . '/../app/core/csrf.php';

start_session();
$err = null;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $u = trim($_POST['username'] ?? '');
  $p = $_POST['password'] ?? '';
  if (login($u,$p)) {
    redirect('/public/index.php');
  } else {
    $err = 'نام کاربری یا رمز عبور نادرست است';
  }
}

ob_start(); ?>
<style>
  /* فقط برای لاگین */
  body { overflow:hidden; }

  .login-wrap{
    position: relative;
    min-height: 78vh;
    display:flex;
    align-items:center;
    justify-content:center;
  }

  #starCanvas{
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    z-index: 0;
    background: radial-gradient(1200px 700px at 70% 30%, rgba(255,255,255,.10), rgba(0,0,0,0)),
                radial-gradient(1000px 600px at 20% 70%, rgba(255,255,255,.08), rgba(0,0,0,0)),
                linear-gradient(180deg, #0b1220 0%, #060a12 100%);
  }

  .login-card{
    position: relative;
    z-index: 1;
    width: min(420px, 92vw);
    backdrop-filter: blur(8px);
    background: rgba(255,255,255,.92);
    border-radius: 18px;
    box-shadow: 0 18px 60px rgba(0,0,0,.25);
    overflow:hidden;
  }

  .login-card .head{
    padding: 18px 18px 0 18px;
    text-align:center;
  }

  .login-card .title{
    font-weight: 800;
    font-size: 1.35rem;
    margin-bottom: 4px;
  }

  .login-card .sub{
    color:#667085;
    font-size: .95rem;
  }

  .login-card .body{
    padding: 16px 18px 18px 18px;
  }

  .credit{
    position: relative;
    z-index: 1;
    text-align:center;
    margin-top: 14px;
    color: rgba(255,255,255,.85);
    font-size: 14px;
  }

  /* دکمه و ورودی‌ها کمی شیک‌تر */
  .form-control { border-radius: 14px; }
  .btn { border-radius: 14px; }

  /* در حالت چاپ لازم نیست */
  @media print {
    #starCanvas { display:none; }
  }
</style>

<canvas id="starCanvas"></canvas>

<div class="login-wrap">
  <div>
    <div class="login-card card p-0">
      <div class="head">
        <div class="title">ورود به سامانه</div>
        <div class="sub">ارزیابی عملکرد ۳۶۰ درجه</div>
      </div>

      <div class="body">
        <?php if($err): ?>
          <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endif; ?>

        <form method="post" class="mt-2">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <div class="mb-3">
            <label class="form-label">نام کاربری</label>
            <input class="form-control" name="username" required autocomplete="username">
          </div>
          <div class="mb-3">
            <label class="form-label">رمز عبور</label>
            <input class="form-control" name="password" type="password" required autocomplete="current-password">
          </div>
          <button class="btn btn-primary w-100">ورود</button>
        </form>
      </div>
    </div>

    <div class="credit">طراح سامانه: عبداله عبدی 09124015023</div>
  </div>
</div>

<script>
(() => {
  const canvas = document.getElementById('starCanvas');
  const ctx = canvas.getContext('2d', { alpha: true });

  // تنظیمات (ملایم و کنترل شده)
  const STAR_COUNT = 140;        // تعداد ستاره‌ها
  const BASE_SPEED = 0.18;       // سرعت پایه حرکت
  const DRIFT = 0.10;            // میزان شناوری
  const MOUSE_PULL = 0.0035;     // شدت جذب به سمت موس
  const MOUSE_RADIUS = 220;      // شعاع تاثیر موس
  const FRICTION = 0.985;        // اصطکاک برای نرم شدن حرکت
  const MAX_V = 1.35;            // سقف سرعت برای کنترل

  let w = 0, h = 0, dpr = 1;

  const mouse = { x: null, y: null, vx: 0, vy: 0, lastX: null, lastY: null };

  function resize(){
    dpr = Math.max(1, Math.min(2, window.devicePixelRatio || 1));
    w = Math.floor(window.innerWidth);
    h = Math.floor(window.innerHeight);
    canvas.width = Math.floor(w * dpr);
    canvas.height = Math.floor(h * dpr);
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function rand(min, max){ return Math.random() * (max - min) + min; }

  function makeStar(){
    const x = rand(0, w);
    const y = rand(0, h);
    const r = rand(0.6, 1.6);
    const a = rand(0.25, 0.9);
    const vx = rand(-DRIFT, DRIFT);
    const vy = rand(-DRIFT, DRIFT);
    return { x, y, r, a, vx, vy };
  }

  const stars = [];
  function init(){
    stars.length = 0;
    for(let i=0;i<STAR_COUNT;i++) stars.push(makeStar());
  }

  function clamp(v, min, max){ return Math.max(min, Math.min(max, v)); }

  function update(){
    ctx.clearRect(0,0,w,h);

    // کمی پس‌زمینه نرم
    // (خود canvas bg از CSS هست)

    for(const s of stars){
      // حرکت پایه
      s.x += s.vx + BASE_SPEED;
      s.y += s.vy;

      // جذب به سمت موس (اگر موس هست)
      if(mouse.x !== null && mouse.y !== null){
        const dx = mouse.x - s.x;
        const dy = mouse.y - s.y;
        const dist = Math.hypot(dx, dy);

        if(dist < MOUSE_RADIUS){
          // شدت جذب با نزدیک شدن بیشتر می‌شود
          const force = (1 - dist / MOUSE_RADIUS) * MOUSE_PULL;
          s.vx += dx * force;
          s.vy += dy * force;

          // تاثیر سرعت حرکت موس (خیلی کم، طبیعی)
          s.vx += mouse.vx * 0.004;
          s.vy += mouse.vy * 0.004;
        }
      }

      // اصطکاک + محدودیت سرعت
      s.vx *= FRICTION;
      s.vy *= FRICTION;
      s.vx = clamp(s.vx, -MAX_V, MAX_V);
      s.vy = clamp(s.vy, -MAX_V, MAX_V);

      // wrap
      if(s.x > w + 20) s.x = -20;
      if(s.x < -20) s.x = w + 20;
      if(s.y > h + 20) s.y = -20;
      if(s.y < -20) s.y = h + 20;

      // draw
      ctx.beginPath();
      ctx.fillStyle = `rgba(255,255,255,${s.a})`;
      ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
      ctx.fill();
    }

    requestAnimationFrame(update);
  }

  window.addEventListener('resize', () => {
    resize();
    init();
  });

  window.addEventListener('mousemove', (e) => {
    // سرعت موس برای تاثیر نرم
    if(mouse.lastX !== null){
      mouse.vx = e.clientX - mouse.lastX;
      mouse.vy = e.clientY - mouse.lastY;
      mouse.vx = clamp(mouse.vx, -25, 25);
      mouse.vy = clamp(mouse.vy, -25, 25);
    }
    mouse.lastX = e.clientX;
    mouse.lastY = e.clientY;

    mouse.x = e.clientX;
    mouse.y = e.clientY;
  });

  window.addEventListener('mouseleave', () => {
    mouse.x = null;
    mouse.y = null;
    mouse.vx = mouse.vy = 0;
    mouse.lastX = mouse.lastY = null;
  });

  resize();
  init();
  update();
})();
</script>

<?php
$content=ob_get_clean();
$title="ورود";
$tab = '';
include __DIR__ . '/_layout.php';
