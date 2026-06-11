<?php
require_once __DIR__ . '/../config.php';

// If already logged in, redirect to dashboard
if (is_admin_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize(filter_input(INPUT_POST, 'username', FILTER_DEFAULT));
    $password = sanitize(filter_input(INPUT_POST, 'password', FILTER_DEFAULT));

    // Simple hardcoded check as defined in requirements
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        set_flash_message('success', 'Selamat datang kembali, Administrator!');
        header("Location: dashboard.php");
        exit;
    } else {
        $error = 'Username atau Password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CleanWave Admin Console - Authenticator</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        mono: ['Share Tech Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        .cyber-bg {
            background-color: #020617;
            background-image: 
                radial-gradient(rgba(34, 211, 238, 0.03) 1px, transparent 0),
                radial-gradient(rgba(99, 102, 241, 0.03) 1px, transparent 0);
            background-size: 24px 24px;
            background-position: 0 0, 12px 12px;
        }
        .neon-glow-cyan {
            box-shadow: 0 0 20px rgba(34, 211, 238, 0.15);
        }
        .neon-glow-cyan:hover {
            box-shadow: 0 0 30px rgba(34, 211, 238, 0.3);
        }
        .gradient-btn {
            background: linear-gradient(135deg, #0ea5e9 0%, #6366f1 100%);
            transition: all 0.3s ease;
        }
        .gradient-btn:hover {
            background: linear-gradient(135deg, #22d3ee 0%, #4f46e5 100%);
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.35);
        }
    </style>
</head>
<body class="cyber-bg text-slate-200 font-sans min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Glowing Background Blobs -->
    <div class="fixed top-[-15%] left-[-15%] w-[500px] h-[500px] rounded-full bg-cyan-500/10 blur-[130px] pointer-events-none z-0"></div>
    <div class="fixed bottom-[-15%] right-[-15%] w-[500px] h-[500px] rounded-full bg-indigo-500/10 blur-[130px] pointer-events-none z-0"></div>

    <div class="w-full max-w-md bg-slate-900/40 backdrop-blur-xl border border-slate-800/80 p-8 rounded-3xl shadow-2xl relative z-10 space-y-8 neon-glow-cyan transition-all duration-300">
        <!-- High tech grid details -->
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-cyan-400 via-indigo-500 to-purple-600"></div>
        
        <div class="text-center space-y-3">
            <div class="w-14 h-14 bg-slate-950 border border-cyan-500/30 text-cyan-400 rounded-2xl flex items-center justify-center mx-auto shadow-inner shadow-black/80 relative group">
                <span class="absolute inset-0 rounded-2xl bg-cyan-400/5 animate-pulse"></span>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 relative z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-black text-white tracking-tight uppercase font-mono">System Authenticator</h1>
                <p class="text-xs text-slate-500 font-mono mt-1">Status: SECURE NODE // PORTAL ADMIN</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="p-4 bg-rose-500/10 border border-rose-500/25 text-rose-400 text-xs font-semibold rounded-xl text-center font-mono">
                [ERROR]: <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="space-y-6">
            <div>
                <label for="username" class="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-2 font-mono">System Identity (Username)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-600 font-mono text-xs">SYS_ID ></span>
                    <input type="text" id="username" name="username" required placeholder="admin" class="w-full pl-16 pr-4 py-3.5 bg-slate-950/80 border border-slate-800 rounded-xl focus:border-cyan-500/60 focus:ring-1 focus:ring-cyan-500/30 outline-none transition-all text-sm text-cyan-400 placeholder-slate-800 font-mono">
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-2 font-mono">Access Passcode (Password)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-600 font-mono text-xs">PASS ></span>
                    <input type="password" id="password" name="password" required placeholder="••••••••" class="w-full pl-16 pr-4 py-3.5 bg-slate-950/80 border border-slate-800 rounded-xl focus:border-cyan-500/60 focus:ring-1 focus:ring-cyan-500/30 outline-none transition-all text-sm text-cyan-400 placeholder-slate-800 font-mono">
                </div>
            </div>
            
            <button type="submit" class="w-full py-4 gradient-btn active:scale-95 text-white font-extrabold text-xs tracking-widest uppercase rounded-xl transition-all duration-200 shadow-lg font-mono">
                Execute Verification
            </button>
        </form>

        <div class="text-center pt-2">
            <a href="../index.php" class="text-xs text-slate-500 hover:text-cyan-400 transition-colors duration-200 flex items-center justify-center gap-1.5 font-mono">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                [ RETURN_HOME ]
            </a>
        </div>
    </div>

</body>
</html>
