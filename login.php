<?php
require_once __DIR__ . '/config/db.php';

$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both Studio Email and Password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Secure server-side password verification using bcrypt hash
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid email or password. Please verify your Studio credentials.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In – Sankalp Visual Studio</title>
  <link rel="icon" type="image/svg+xml" href="assets/logo-icon.svg">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="min-h-screen bg-[#070c18] flex flex-col justify-center items-center p-4 relative overflow-hidden select-none">
  <!-- Glowing cinematic backdrop -->
  <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[550px] h-[550px] bg-gradient-to-tr from-blue-600/15 via-indigo-600/10 to-transparent rounded-full blur-3xl pointer-events-none"></div>

  <div class="w-full max-w-md relative z-10 space-y-6">
    <!-- Brand Logo -->
    <div class="text-center flex flex-col items-center space-y-2">
      <div class="w-16 h-16 relative flex items-center justify-center">
        <svg viewBox="0 0 64 64" fill="none" class="w-full h-full filter drop-shadow-[0_0_15px_rgba(59,130,246,0.7)]">
          <defs>
            <linearGradient id="shieldGradLogin" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#1E3A8A" />
              <stop offset="50%" stop-color="#2563EB" />
              <stop offset="100%" stop-color="#0284C7" />
            </linearGradient>
            <linearGradient id="checkGradLogin" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#38BDF8" />
              <stop offset="100%" stop-color="#FFFFFF" />
            </linearGradient>
          </defs>
          <path d="M32 4 L56 14 C56 42 32 58 32 58 C32 58 8 42 8 14 Z" fill="url(#shieldGradLogin)" stroke="#60A5FA" stroke-width="2.5" />
          <path d="M32 9 L51 17 C51 40 32 52 32 52 C32 52 13 40 13 17 Z" fill="#0B132B" opacity="0.5" />
          <circle cx="32" cy="18" r="2.5" fill="#38BDF8" opacity="0.8" />
          <path d="M22 28 L28.5 35 L43 20" stroke="url(#checkGradLogin)" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </div>
      <h1 class="text-2xl font-black text-white tracking-wider">SANKALP</h1>
      <span class="text-sky-400 font-bold font-mono text-xs tracking-[0.3em] -mt-1">VISUAL STUDIO</span>
      <p class="text-xs text-slate-400 mt-1">Video Editing Work Management System</p>
    </div>

    <!-- Login Box -->
    <div class="p-8 rounded-3xl bg-[#0b1222]/90 backdrop-blur-xl border border-blue-500/30 shadow-[0_20px_50px_rgba(0,0,0,0.8)] space-y-6">
      <div class="border-b border-slate-800 pb-4">
        <h2 class="text-lg font-bold text-white tracking-wide">Studio Access Sign In</h2>
        <p class="text-xs text-slate-400 mt-0.5">Enter your credentials to enter the production workspace</p>
      </div>

      <?php if ($error): ?>
        <div class="p-3 rounded-xl bg-red-950/40 border border-red-500/40 text-red-300 text-xs flex items-center gap-2">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5 flex items-center gap-1.5">
            <i class="fa-regular fa-envelope text-sky-400"></i>
            <span>Studio Email</span>
          </label>
          <input type="email" name="email" id="loginEmail" required placeholder="sankalpvisualstudio@gmail.com" value="sankalpvisualstudio@gmail.com" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-blue-500">
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5 flex items-center gap-1.5">
            <i class="fa-solid fa-lock text-sky-400"></i>
            <span>Password</span>
          </label>
          <input type="password" name="password" id="loginPass" required placeholder="••••••••" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-blue-500">
        </div>

        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 flex items-center justify-center gap-2 transition-all">
          <span>Sign In to Studio</span>
          <i class="fa-solid fa-arrow-right"></i>
        </button>
      </form>

      <!-- 1-Click Demo Buttons -->
      <div class="pt-4 border-t border-slate-800/80 space-y-2.5">
        <div class="text-[10px] uppercase font-bold tracking-wider text-slate-400 flex items-center justify-between">
          <span>Quick Demo Personas</span>
          <span class="text-sky-400 flex items-center gap-1"><i class="fa-solid fa-wand-magic-sparkles"></i> 1-Click Test</span>
        </div>

        <div class="grid grid-cols-2 gap-2">
          <button type="button" onclick="fillAndSubmit('sankalpvisualstudio@gmail.com', 'admin123')" class="p-2.5 rounded-xl bg-slate-900 border border-amber-500/30 hover:border-amber-400 text-left transition-colors flex flex-col group">
            <div class="flex items-center gap-1 text-[11px] font-bold text-amber-300">
              <i class="fa-solid fa-shield-halved"></i>
              <span>Studio Admin</span>
            </div>
            <span class="text-[10px] text-slate-400 mt-0.5">Nikunj Dudhat</span>
          </button>

          <button type="button" onclick="fillAndSubmit('rahul@sankalpstudio.com', 'editor123')" class="p-2.5 rounded-xl bg-slate-900 border border-blue-500/30 hover:border-blue-400 text-left transition-colors flex flex-col group">
            <div class="flex items-center gap-1 text-[11px] font-bold text-sky-300">
              <i class="fa-solid fa-user-check"></i>
              <span>Video Editor</span>
            </div>
            <span class="text-[10px] text-slate-400 mt-0.5">Feni Gorasiya</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function fillAndSubmit(email, pass) {
      document.getElementById('loginEmail').value = email;
      document.getElementById('loginPass').value = pass;
      document.querySelector('form').submit();
    }
  </script>
</body>
</html>
