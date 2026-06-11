<?php
require_once __DIR__ . '/../config.php';
require_admin_login();

// Determine active page for navigation highlight
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CleanWave Admin Console</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        mono: ['Share Tech Mono', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            850: '#0c4a6e',
                            900: '#0369a1',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .admin-sidebar {
            background-color: #0f172a;
        }
        .gradient-btn {
            background: linear-gradient(135deg, #0ea5e9 0%, #6366f1 100%);
            transition: all 0.25s ease;
        }
        .gradient-btn:hover {
            background: linear-gradient(135deg, #0284c7 0%, #4f46e5 100%);
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.25);
        }
        /* Custom Laser Scan Line animation */
        @keyframes scan {
            0% { transform: translateY(0); }
            50% { transform: translateY(240px); }
            100% { transform: translateY(0); }
        }
        .scanner-line {
            animation: scan 4s linear infinite;
        }
        @keyframes spin-slow {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .animate-spin-slow {
            animation: spin-slow 12s linear infinite;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-850 font-sans min-h-screen flex relative overflow-x-hidden">

    <!-- Sidebar navigation -->
    <aside class="w-64 admin-sidebar text-slate-400 flex flex-col fixed inset-y-0 left-0 z-20 shadow-xl">
        <!-- Logo Header -->
        <div class="h-20 flex items-center px-6 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-slate-900 border border-slate-800 text-sky-400 rounded-xl shadow-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <span class="text-base font-black tracking-tight text-white block">CleanWave</span>
                    <span class="text-[9px] uppercase font-mono text-sky-400 tracking-widest">Admin Console</span>
                </div>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-grow py-6 px-4 space-y-2 overflow-y-auto">
            <!-- Dashboard -->
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl font-bold text-sm transition-all duration-200 <?= ($current_page == 'dashboard.php') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/15' : 'hover:bg-slate-800 hover:text-slate-200' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z" />
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Orders Management -->
            <a href="orders.php" class="flex items-center gap-3 px-4 py-3 rounded-xl font-bold text-sm transition-all duration-200 <?= ($current_page == 'orders.php') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/15' : 'hover:bg-slate-800 hover:text-slate-200' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
                <span>Kelola Pesanan</span>
            </a>

            <!-- Services CRUD -->
            <a href="services.php" class="flex items-center gap-3 px-4 py-3 rounded-xl font-bold text-sm transition-all duration-200 <?= ($current_page == 'services.php') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/15' : 'hover:bg-slate-800 hover:text-slate-200' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <span>Menu Layanan</span>
            </a>

            <!-- Reviews -->
            <a href="reviews.php" class="flex items-center gap-3 px-4 py-3 rounded-xl font-bold text-sm transition-all duration-200 <?= ($current_page == 'reviews.php') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/15' : 'hover:bg-slate-800 hover:text-slate-200' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>Ulasan Pelanggan</span>
            </a>
        </nav>

        <!-- Admin Info & Logout -->
        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 bg-slate-850 text-sky-400 rounded-xl flex items-center justify-center font-bold text-sm">
                        AD
                    </div>
                    <div>
                        <p class="text-xs text-slate-200 font-bold">Administrator</p>
                        <p class="text-[9px] text-slate-500 font-mono">SYS_ROOT // ACTIVE</p>
                    </div>
                </div>
            </div>
            <a href="logout.php" class="block w-full text-center px-4 py-2.5 bg-rose-600/10 hover:bg-rose-600 text-rose-450 hover:text-white border border-rose-900/30 hover:border-transparent font-bold text-xs rounded-xl transition-all duration-200">
                DISCONNECT (LOGOUT)
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-grow pl-64 min-h-screen flex flex-col relative z-10">
        <!-- Top bar -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 sticky top-0 z-10">
            <div class="flex items-center gap-3">
                <span class="flex h-2.5 w-2.5 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <h1 class="text-sm font-extrabold text-slate-800 font-mono tracking-tight uppercase">
                    <?php
                        switch($current_page) {
                            case 'dashboard.php': echo 'Console // Dashboard'; break;
                            case 'orders.php': echo 'Console // Order_Manager'; break;
                            case 'services.php': echo 'Console // Service_CRUD'; break;
                            case 'reviews.php': echo 'Console // Feedback_View'; break;
                            default: echo 'Console // Admin_Panel';
                        }
                    ?>
                </h1>
            </div>
            
            <div class="flex items-center gap-4">
                <a href="../index.php" target="_blank" class="flex items-center gap-1.5 text-xs font-bold text-sky-600 border border-sky-100 hover:border-sky-500/20 px-3.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100/50 transition-all duration-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                    CUSTOMER PORTAL
                </a>
            </div>
        </header>

        <!-- Dynamic Content Body -->
        <main class="flex-grow p-8">
            <!-- Flash Message Banner -->
            <?php $flash = get_flash_message(); if ($flash): ?>
                <div class="mb-8 p-4 rounded-2xl border flex items-center justify-between <?php 
                    if ($flash['type'] === 'success') echo 'bg-emerald-50 border-emerald-200 text-emerald-800';
                    elseif ($flash['type'] === 'error') echo 'bg-rose-50 border-rose-200 text-rose-800';
                    else echo 'bg-blue-50 border-blue-200 text-blue-800';
                ?>">
                    <span class="text-xs font-bold font-mono tracking-wide">[SYSTEM]: <?= $flash['message'] ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-650 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
            <?php endif; ?>
