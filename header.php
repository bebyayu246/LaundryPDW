<?php
require_once 'config.php';
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CleanWave - Jasa Laundry Online Premium</title>
    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        cyber: {
                            cyan: '#22d3ee',
                            blue: '#3b82f6',
                            indigo: '#6366f1',
                            purple: '#a855f7',
                            emerald: '#10b981',
                            rose: '#f43f5e',
                            dark: '#020617',
                            card: 'rgba(15, 23, 42, 0.45)',
                            border: 'rgba(51, 65, 85, 0.55)',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .cyber-bg {
            background-color: #020617;
        }
        .cyber-glass {
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(51, 65, 85, 0.4);
        }
        .neon-text-cyan {
            text-shadow: 0 0 10px rgba(34, 211, 238, 0.3);
        }
        .neon-border-cyan:hover {
            box-shadow: 0 0 15px rgba(34, 211, 238, 0.15);
            border-color: rgba(34, 211, 238, 0.5);
        }
        .gradient-text {
            background: linear-gradient(135deg, #22d3ee 0%, #6366f1 50%, #a855f7 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .gradient-btn {
            background: linear-gradient(135deg, #0ea5e9 0%, #6366f1 100%);
            transition: all 0.3s ease;
        }
        .gradient-btn:hover {
            background: linear-gradient(135deg, #22d3ee 0%, #4f46e5 100%);
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.4);
            transform: translateY(-1px);
        }
        @keyframes spin-slow {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .animate-spin-slow {
            animation: spin-slow 12s linear infinite;
        }
        .neon-shadow-cyan {
            box-shadow: 0 0 25px rgba(34, 211, 238, 0.25);
        }
    </style>
</head>
<body class="cyber-bg text-slate-300 font-sans min-h-screen flex flex-col relative overflow-x-hidden">

    <!-- Glowing Background Blobs -->
    <div class="fixed top-[-10%] left-[-10%] w-[600px] h-[600px] rounded-full bg-cyan-500/10 blur-[130px] pointer-events-none z-[-1]"></div>
    <div class="fixed bottom-[-10%] right-[-10%] w-[600px] h-[600px] rounded-full bg-indigo-500/10 blur-[130px] pointer-events-none z-[-1]"></div>
    <div class="fixed top-[40%] left-[35%] w-[400px] h-[400px] rounded-full bg-purple-500/5 blur-[120px] pointer-events-none z-[-1]"></div>

    <!-- Navigation Header -->
    <header class="sticky top-0 z-50 backdrop-blur-md bg-cyber-dark/65 border-b border-slate-900 shadow-xl transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center">
                    <a href="index.php" class="flex items-center gap-3 group">
                        <div class="p-2.5 bg-slate-900 border border-slate-800 text-cyan-400 rounded-2xl shadow-lg shadow-cyan-500/10 group-hover:scale-105 transition-transform duration-300">
                            <!-- Washing Machine Icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 animate-spin-slow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                        </div>
                        <span class="text-2xl font-black tracking-tight gradient-text">CleanWave</span>
                    </a>
                </div>

                <!-- Navigation Links - Desktop -->
                <nav class="hidden md:flex space-x-8 items-center">
                    <a href="index.php" class="text-slate-400 hover:text-cyan-400 font-semibold transition-colors duration-200">Home</a>
                    <a href="catalog.php" class="text-slate-400 hover:text-cyan-400 font-semibold transition-colors duration-200">Katalog Layanan</a>
                    <a href="track.php" class="text-slate-400 hover:text-cyan-400 font-semibold transition-colors duration-200 flex items-center gap-1.5">
                        Lacak Pesanan
                        <span class="flex h-2 w-2 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-500"></span>
                        </span>
                    </a>
                    
                    <!-- Cart Button -->
                    <a href="cart.php" class="relative p-2 text-slate-400 hover:text-cyan-400 transition-colors duration-200 flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-cyan-500 text-[10px] font-bold text-cyber-dark ring-2 ring-cyber-dark animate-pulse shadow-sm shadow-cyan-400">
                                <?= $cart_count ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- Admin Portal Link -->
                    <a href="admin/login.php" class="ml-4 px-4 py-2 text-sm font-semibold text-slate-400 border border-slate-800 rounded-xl hover:text-cyan-400 hover:border-cyan-500/50 transition-all duration-200">
                        Admin Portal
                    </a>
                </nav>

                <!-- Mobile Menu Button -->
                <div class="md:hidden flex items-center gap-4">
                    <!-- Mobile Cart icon -->
                    <a href="cart.php" class="relative p-2 text-slate-400 hover:text-cyan-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-cyan-500 text-[9px] font-bold text-cyber-dark ring-1 ring-cyber-dark">
                                <?= $cart_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    
                    <button type="button" onclick="toggleMobileMenu()" class="text-slate-400 hover:text-cyan-400 focus:outline-none">
                        <svg id="menuIcon" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Panel -->
        <div id="mobileMenu" class="hidden md:hidden bg-cyber-dark/95 border-b border-slate-900 transition-all duration-300">
            <div class="px-2 pt-2 pb-4 space-y-1 sm:px-3 text-center">
                <a href="index.php" class="block px-3 py-2.5 rounded-md text-base font-semibold text-slate-400 hover:bg-slate-900 hover:text-cyan-400">Home</a>
                <a href="catalog.php" class="block px-3 py-2.5 rounded-md text-base font-semibold text-slate-400 hover:bg-slate-900 hover:text-cyan-400">Katalog Layanan</a>
                <a href="track.php" class="block px-3 py-2.5 rounded-md text-base font-semibold text-slate-400 hover:bg-slate-900 hover:text-cyan-400">Lacak Pesanan</a>
                <a href="admin/login.php" class="block mx-4 my-2 px-3 py-2 rounded-xl text-base font-semibold text-slate-400 border border-slate-800 hover:text-cyan-400 hover:border-cyan-500/50">Admin Portal</a>
            </div>
        </div>
    </header>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const icon = document.getElementById('menuIcon');
            menu.classList.toggle('hidden');
            
            if (menu.classList.contains('hidden')) {
                icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />`;
            } else {
                icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />`;
            }
        }
    </script>

    <!-- Content Container -->
    <main class="flex-grow pb-20">
        <!-- Banner Flash Message -->
        <?php $flash = get_flash_message(); if ($flash): ?>
            <div class="max-w-4xl mx-auto mt-6 px-4">
                <div class="p-4 rounded-2xl shadow-lg flex items-center justify-between border <?php 
                    if ($flash['type'] === 'success') echo 'bg-emerald-950/40 border-emerald-500/35 text-emerald-300';
                    elseif ($flash['type'] === 'error') echo 'bg-rose-950/40 border-rose-500/35 text-rose-300';
                    elseif ($flash['type'] === 'warning') echo 'bg-amber-950/40 border-amber-500/35 text-amber-300';
                    else echo 'bg-blue-950/40 border-blue-500/35 text-blue-300';
                ?> backdrop-blur-md">
                    <div class="flex items-center gap-3">
                        <?php if ($flash['type'] === 'success'): ?>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        <?php elseif ($flash['type'] === 'error'): ?>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        <?php else: ?>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        <?php endif; ?>
                        <span class="font-semibold text-sm"><?= $flash['message'] ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-slate-500 hover:text-slate-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
            </div>
        <?php endif; ?>
