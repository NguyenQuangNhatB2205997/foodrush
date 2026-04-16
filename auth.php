<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In / Register | FoodRush</title>
  <meta name="description" content="Sign in or create your FoodRush account to start ordering amazing food." />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: { extend: {
        colors: { primary:{ DEFAULT:'#FF4D24', light:'#FF6B4A', dark:'#E03D18' }, secondary:'#1A1A1A' },
        fontFamily: { sans:['Inter','sans-serif'], heading:['Poppins','sans-serif'] }
      }}
    }
  </script>
  <link rel="stylesheet" href="assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <style>
    body { min-height: 100vh; background: #F8F9FA; }
    .auth-surface {
      background: #fff;
      border-radius: 28px;
      box-shadow: 0 20px 60px rgba(0,0,0,.10);
    }
    /* View transitions */
    .auth-view { display: none; }
    .auth-view.active { display: block; }

    /* OTP inputs */
    .otp-inputs { display: flex; gap: 10px; justify-content: center; }
    .otp-input {
      width: 52px; height: 60px;
      border: 2px solid #E5E7EB;
      border-radius: 14px;
      font-size: 24px;
      font-weight: 800;
      text-align: center;
      font-family: 'Poppins', sans-serif;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
      color: #1A1A1A;
    }
    .otp-input:focus {
      border-color: #FF4D24;
      box-shadow: 0 0 0 3px rgba(255,77,36,.12);
    }
    .otp-input.filled { border-color: #FF4D24; background: rgba(255,77,36,.05); }

    /* Password strength bar */
    .strength-bar { height: 4px; border-radius: 99px; background: #E5E7EB; overflow:hidden; }
    .strength-fill { height: 100%; border-radius: 99px; width: 0; transition: width .4s, background .4s; }

    /* Social buttons */
    .social-btn {
      display: flex; align-items: center; justify-content: center; gap: 10px;
      padding: 13px 20px;
      border: 1.5px solid #E5E7EB;
      border-radius: 14px;
      font-weight: 600; font-size: 14px;
      cursor: pointer; transition: all .2s;
      background: #fff; color: #1A1A1A;
      font-family: 'Inter', sans-serif;
    }
    .social-btn:hover { border-color: #FF4D24; background: rgba(255,77,36,.04); }

    /* Tab pill */
    .tab-pill {
      position: relative;
      display: flex;
      background: #F1F3F5;
      padding: 4px;
      border-radius: 14px;
      gap: 0;
    }
    .tab-pill-btn {
      flex: 1; padding: 10px 0;
      font-weight: 700; font-size: 14px;
      text-align: center; cursor: pointer;
      border-radius: 10px;
      transition: all .25s;
      color: #9CA3AF;
      border: none; background: transparent;
      font-family: 'Inter', sans-serif;
    }
    .tab-pill-btn.active { background: #fff; color: #1A1A1A; box-shadow: 0 2px 8px rgba(0,0,0,.08); }

    /* Divider */
    .or-divider { display: flex; align-items: center; gap: 12px; color: #9CA3AF; font-size: 13px; }
    .or-divider::before, .or-divider::after { content: ''; flex: 1; height: 1px; background: #E5E7EB; }

    /* Country code */
    .phone-prefix {
      display: flex; align-items: center; gap: 6px;
      padding: 12px 14px; background: #F8F9FA;
      border: 1.5px solid #E5E7EB; border-right: none;
      border-radius: 12px 0 0 12px; font-size: 14px; font-weight: 600;
      cursor: pointer; white-space: nowrap;
    }
    .phone-prefix + .input-field { border-radius: 0 12px 12px 0; }

    @keyframes shake {
      0%,100% { transform: translateX(0); }
      20%,60%  { transform: translateX(-6px); }
      40%,80%  { transform: translateX(6px); }
    }
    .shake { animation: shake .4s ease; }
  </style>
</head>
<body class="flex flex-col min-h-screen">

<!-- ══════ TOP BRAND BAR ══════ -->
<div class="pt-8 pb-4 px-4 text-center">
  <a href="index.php" class="inline-flex items-center gap-2 justify-center">
    <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center">
      <i data-lucide="zap" class="text-white w-5 h-5"></i>
    </div>
    <span class="font-heading font-black text-2xl" style="color:#1A1A1A">Food<span style="color:#FF4D24">Rush</span></span>
  </a>
</div>

<!-- ══════ MAIN CARD ══════ -->
<div class="flex-1 flex items-start justify-center px-4 pb-10">
  <div class="auth-surface w-full max-w-md p-6 md:p-8">

    <!-- ── VIEW: Login / Register Tabs ── -->
    <div class="auth-view active" id="view-main">
      <!-- Tab Toggle -->
      <div class="tab-pill mb-6">
        <button class="tab-pill-btn active" id="tab-login" onclick="switchTab('login')">Sign In</button>
        <button class="tab-pill-btn" id="tab-register" onclick="switchTab('register')">Create Account</button>
      </div>

      <!-- ── LOGIN FORM ── -->
      <div id="form-login">
        <h2 class="font-heading font-black text-2xl text-gray-900 mb-1">Welcome back 👋</h2>
        <p class="text-gray-500 text-sm mb-6">Sign in to continue ordering</p>

        <div class="space-y-3 mb-5">
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</label>
            <div class="relative mt-1">
              <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
              <input id="login-email" type="email" placeholder="you@example.com" class="input-field pl-9 text-sm" />
            </div>
          </div>
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Password</label>
            <div class="relative mt-1">
              <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
              <input id="login-password" type="password" placeholder="••••••••" class="input-field pl-9 pr-10 text-sm" />
              <button onclick="togglePwd('login-password','eye-login')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary">
                <i data-lucide="eye" id="eye-login" class="w-4 h-4"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="flex justify-between items-center mb-6">
          <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
            <input type="checkbox" class="accent-[#FF4D24] w-4 h-4" /> Remember me
          </label>
          <button onclick="showView('view-forgot')" class="text-sm text-primary font-semibold hover:underline">Forgot Password?</button>
        </div>

        <button id="login-btn" onclick="doLogin()" class="btn btn-primary w-full btn-lg font-bold mb-5" style="border-radius:14px">
          <i data-lucide="log-in" class="w-4 h-4"></i> Sign In
        </button>

        <div class="or-divider mb-5">or continue with</div>

        <!-- Social -->
        <div class="grid grid-cols-2 gap-3 mb-5">
          <button class="social-btn" onclick="socialLogin('Google')">
            <svg width="18" height="18" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.875 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.282-1.117-.282-1.71s.102-1.17.282-1.71V4.958H.957C.347 6.173 0 7.548 0 9s.348 2.826.957 4.042l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.958L3.964 6.29C4.672 4.163 6.656 3.58 9 3.58z"/></svg>
            Google
          </button>
          <button class="social-btn" onclick="socialLogin('Facebook')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.268h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>
            Facebook
          </button>
        </div>

        <!-- Phone login -->
        <button onclick="showView('view-otp-request')" class="social-btn w-full">
          <i data-lucide="smartphone" class="w-4 h-4 text-primary"></i>
          Sign in with Phone Number
        </button>
      </div>

      <!-- ── REGISTER FORM ── -->
      <div id="form-register" class="hidden">
        <h2 class="font-heading font-black text-2xl text-gray-900 mb-1">Create account 🚀</h2>
        <p class="text-gray-500 text-sm mb-6">Join 50,000+ food lovers</p>

        <div class="space-y-3 mb-5">
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Full Name</label>
            <div class="relative mt-1">
              <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
              <input id="reg-name" type="text" placeholder="Nguyen Quang Nhat" class="input-field pl-9 text-sm" />
            </div>
          </div>
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</label>
            <div class="relative mt-1">
              <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
              <input id="reg-email" type="email" placeholder="you@example.com" class="input-field pl-9 text-sm" />
            </div>
          </div>
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Phone</label>
            <div class="flex mt-1">
              <div class="phone-prefix text-sm">🇻🇳 +84</div>
              <input id="reg-phone" type="tel" placeholder="901 234 567" class="input-field text-sm flex-1" style="border-radius:0 12px 12px 0" />
            </div>
          </div>
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Password</label>
            <div class="relative mt-1">
              <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
              <input id="reg-password" type="password" placeholder="Min. 8 characters" class="input-field pl-9 pr-10 text-sm" oninput="checkStrength(this.value)" />
              <button onclick="togglePwd('reg-password','eye-reg')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary">
                <i data-lucide="eye" id="eye-reg" class="w-4 h-4"></i>
              </button>
            </div>
            <div class="strength-bar mt-2"><div class="strength-fill" id="strength-fill"></div></div>
            <div class="text-xs text-gray-400 mt-1" id="strength-label">Password strength</div>
          </div>
        </div>

        <label class="flex items-start gap-2 text-sm text-gray-500 mb-5 cursor-pointer">
          <input type="checkbox" class="accent-[#FF4D24] w-4 h-4 mt-0.5 flex-shrink-0" id="tos-check" />
          I agree to the <a href="#" class="text-primary font-semibold hover:underline mx-1">Terms of Service</a> and <a href="#" class="text-primary font-semibold hover:underline">Privacy Policy</a>.
        </label>

        <button onclick="doRegister()" class="btn btn-primary w-full btn-lg font-bold mb-5" style="border-radius:14px">
          <i data-lucide="user-plus" class="w-4 h-4"></i> Create Account
        </button>

        <div class="or-divider mb-5">or sign up with</div>

        <div class="grid grid-cols-2 gap-3">
          <button class="social-btn" onclick="socialLogin('Google')">
            <svg width="18" height="18" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.875 2.684-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z"/><path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.282-1.117-.282-1.71s.102-1.17.282-1.71V4.958H.957C.347 6.173 0 7.548 0 9s.348 2.826.957 4.042l3.007-2.332z"/><path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.958L3.964 6.29C4.672 4.163 6.656 3.58 9 3.58z"/></svg>
            Google
          </button>
          <button class="social-btn" onclick="socialLogin('Facebook')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.268h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>
            Facebook
          </button>
        </div>
      </div>
    </div>

    <!-- ── VIEW: OTP Phone Request ── -->
    <div class="auth-view" id="view-otp-request">
      <button onclick="showView('view-main')" class="btn btn-ghost btn-sm mb-5 -ml-2">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
      </button>
      <div class="text-4xl mb-4 text-center">📱</div>
      <h2 class="font-heading font-black text-2xl text-center mb-2">Enter Phone Number</h2>
      <p class="text-gray-500 text-sm text-center mb-6">We'll send you a 6-digit OTP code to verify your number</p>

      <div class="flex mb-5">
        <div class="phone-prefix text-sm">🇻🇳 +84</div>
        <input id="otp-phone" type="tel" placeholder="901 234 567" class="input-field text-sm flex-1" style="border-radius:0 12px 12px 0" />
      </div>
      <button onclick="sendOTP()" class="btn btn-primary w-full btn-lg font-bold" style="border-radius:14px">
        <i data-lucide="send" class="w-4 h-4"></i> Send OTP Code
      </button>
    </div>

    <!-- ── VIEW: OTP Verify ── -->
    <div class="auth-view" id="view-otp-verify">
      <button onclick="showView('view-otp-request')" class="btn btn-ghost btn-sm mb-5 -ml-2">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
      </button>
      <div class="text-4xl mb-4 text-center">🔐</div>
      <h2 class="font-heading font-black text-2xl text-center mb-2">Verify OTP</h2>
      <p class="text-gray-500 text-sm text-center mb-2" id="otp-sent-to">Code sent to +84 901 234 567</p>
      <div class="otp-inputs mb-6" id="otp-container">
        <input class="otp-input" type="text" maxlength="1" inputmode="numeric" />
        <input class="otp-input" type="text" maxlength="1" inputmode="numeric" />
        <input class="otp-input" type="text" maxlength="1" inputmode="numeric" />
        <input class="otp-input" type="text" maxlength="1" inputmode="numeric" />
        <input class="otp-input" type="text" maxlength="1" inputmode="numeric" />
        <input class="otp-input" type="text" maxlength="1" inputmode="numeric" />
      </div>
      <button id="verify-btn" onclick="verifyOTP()" class="btn btn-primary w-full btn-lg font-bold mb-4" style="border-radius:14px">
        <i data-lucide="check-circle" class="w-4 h-4"></i> Verify & Sign In
      </button>
      <div class="text-center text-sm text-gray-500">
        Didn't receive code?
        <button onclick="resendOTP()" class="text-primary font-semibold hover:underline ml-1" id="resend-btn">Resend in <span id="countdown">30</span>s</button>
      </div>
    </div>

    <!-- ── VIEW: Forgot Password ── -->
    <div class="auth-view" id="view-forgot">
      <button onclick="showView('view-main')" class="btn btn-ghost btn-sm mb-5 -ml-2">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to Sign In
      </button>
      <div class="text-4xl mb-4 text-center">🔑</div>
      <h2 class="font-heading font-black text-2xl text-center mb-2">Reset Password</h2>
      <p class="text-gray-500 text-sm text-center mb-6">Enter your email and we'll send a reset link</p>

      <div id="forgot-form">
        <div class="relative mb-5">
          <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
          <input id="forgot-email" type="email" placeholder="you@example.com" class="input-field pl-9 text-sm" />
        </div>
        <button onclick="sendReset()" class="btn btn-primary w-full btn-lg font-bold" style="border-radius:14px">
          <i data-lucide="send" class="w-4 h-4"></i> Send Reset Link
        </button>
      </div>

      <div id="forgot-success" class="hidden text-center">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
          <i data-lucide="check" class="w-8 h-8 text-green-600"></i>
        </div>
        <h3 class="font-bold text-lg mb-2">Email Sent!</h3>
        <p class="text-gray-500 text-sm">Check your inbox for the password reset link. It expires in 15 minutes.</p>
        <button onclick="showView('view-main')" class="btn btn-outline w-full mt-5" style="border-radius:14px">Back to Sign In</button>
      </div>
    </div>

  </div><!-- /auth-surface -->
</div>

<script>
  lucide.createIcons();

  // ── View system ──
  function showView(id) {
    document.querySelectorAll('.auth-view').forEach(v => v.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    lucide.createIcons();
  }

  // ── Tab toggle ──
  let currentTab = 'login';
  function switchTab(tab) {
    currentTab = tab;
    document.getElementById('tab-login').classList.toggle('active', tab === 'login');
    document.getElementById('tab-register').classList.toggle('active', tab === 'register');
    document.getElementById('form-login').classList.toggle('hidden', tab !== 'login');
    document.getElementById('form-register').classList.toggle('hidden', tab !== 'register');
    lucide.createIcons();
  }

  // ── Toggle password visibility ──
  function togglePwd(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const open = inp.type === 'password';
    inp.type = open ? 'text' : 'password';
    document.getElementById(iconId).setAttribute('data-lucide', open ? 'eye-off' : 'eye');
    lucide.createIcons();
  }

  // ── Password strength ──
  function checkStrength(val) {
    const fill = document.getElementById('strength-fill');
    const label = document.getElementById('strength-label');
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
      { pct:'0%', color:'#E5E7EB', lbl:'' },
      { pct:'25%', color:'#EF4444', lbl:'Weak' },
      { pct:'50%', color:'#F59E0B', lbl:'Fair' },
      { pct:'75%', color:'#3B82F6', lbl:'Good' },
      { pct:'100%', color:'#22C55E', lbl:'Strong 🎉' },
    ];
    const lvl = levels[score] || levels[0];
    fill.style.width = lvl.pct;
    fill.style.background = lvl.color;
    label.textContent = lvl.lbl;
    label.style.color = lvl.color;
  }

  // ── Login ──
  function doLogin() {
    const email = document.getElementById('login-email').value.trim();
    const pwd = document.getElementById('login-password').value;
    if (!email || !pwd) { shakeBtn('login-btn'); return; }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) { alert('Invalid email format.'); return; }
    const btn = document.getElementById('login-btn');
    btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span> Signing in…';
    btn.disabled = true;
    
    let formData = new FormData();
    formData.append('action', 'login');
    formData.append('email', email);
    formData.append('password', pwd);

    fetch('api/auth-action.php', { method: 'POST', body: formData })
      .then(r => r.json()).then(res => {
        if(res.success) { window.location.href = res.redirect; }
        else { alert(res.message); btn.innerHTML = '<i data-lucide="log-in" class="w-4 h-4"></i> Sign In'; btn.disabled = false; lucide.createIcons(); }
      }).catch(e => { alert('Error occurred'); btn.innerHTML = '<i data-lucide="log-in" class="w-4 h-4"></i> Sign In'; btn.disabled = false; lucide.createIcons(); });
  }

  // ── Register ──
  function doRegister() {
    if (!document.getElementById('tos-check').checked) { alert('Please accept the Terms of Service to continue.'); return; }
    
    const name = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const phone = document.getElementById('reg-phone').value.trim();
    const pwd = document.getElementById('reg-password').value;
    
    if (!name || !email || !pwd) { alert('Name, Email, and Password are required.'); return; }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) { alert('Invalid email format.'); return; }
    if (pwd.length < 8) { alert('Password must be at least 8 characters.'); return; }

    let formData = new FormData();
    formData.append('action', 'register');
    formData.append('name', name);
    formData.append('email', email);
    formData.append('phone', phone);
    formData.append('password', pwd);

    fetch('api/auth-action.php', { method: 'POST', body: formData })
      .then(r => r.json()).then(res => {
        if(res.success) { window.location.href = res.redirect; }
        else { alert(res.message); }
      }).catch(e => { alert('Error occurred'); });
  }

  // ── Social ──
  function socialLogin(provider) {
    alert(`Redirecting to ${provider} sign-in…`);
    setTimeout(() => window.location.href = 'index.php', 800);
  }

  // ── OTP flow ──
  function sendOTP() {
    const phone = document.getElementById('otp-phone').value;
    if (!phone) return;
    document.getElementById('otp-sent-to').textContent = `Code sent to +84 ${phone}`;
    showView('view-otp-verify');
    initOTPInputs();
    startCountdown();
  }

  function initOTPInputs() {
    const inputs = document.querySelectorAll('.otp-input');
    inputs.forEach((inp, idx) => {
      inp.value = '';
      inp.classList.remove('filled');
      inp.oninput = () => {
        inp.classList.toggle('filled', inp.value.length > 0);
        if (inp.value && idx < inputs.length - 1) inputs[idx + 1].focus();
      };
      inp.onkeydown = e => {
        if (e.key === 'Backspace' && !inp.value && idx > 0) inputs[idx - 1].focus();
      };
    });
    inputs[0].focus();
  }

  let countdown = 30;
  let countdownTimer;
  function startCountdown() {
    const btn = document.getElementById('resend-btn');
    const span = document.getElementById('countdown');
    btn.disabled = true;
    countdown = 30;
    clearInterval(countdownTimer);
    countdownTimer = setInterval(() => {
      countdown--;
      span.textContent = countdown;
      if (countdown <= 0) {
        clearInterval(countdownTimer);
        btn.disabled = false;
        btn.innerHTML = 'Resend Code';
      }
    }, 1000);
  }

  function resendOTP() { startCountdown(); alert('OTP resent!'); }

  function verifyOTP() {
    const code = [...document.querySelectorAll('.otp-input')].map(i => i.value).join('');
    if (code.length < 6) { document.getElementById('otp-container').classList.add('shake'); setTimeout(() => document.getElementById('otp-container').classList.remove('shake'), 400); return; }
    window.location.href = 'index.php';
  }

  // ── Forgot password ──
  function sendReset() {
    const email = document.getElementById('forgot-email').value;
    if (!email) return;
    document.getElementById('forgot-form').classList.add('hidden');
    document.getElementById('forgot-success').classList.remove('hidden');
    lucide.createIcons();
  }

  function shakeBtn(id) {
    const el = document.getElementById(id);
    el.classList.add('shake');
    setTimeout(() => el.classList.remove('shake'), 400);
  }
</script>
</body>
</html>
