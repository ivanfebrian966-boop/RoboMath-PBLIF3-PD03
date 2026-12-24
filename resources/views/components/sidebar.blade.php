<aside class="w-64 flex-shrink-0 hidden md:block self-stretch" id="app-sidebar">
    <div class="sticky top-20 flex max-h-[calc(100vh-6rem)] min-h-[480px] flex-col justify-between gap-6 overflow-y-auto rounded-[32px] border-2 border-amber-200/80 bg-white p-5 shadow-sm">
        
        <!-- Bagian Atas: Label & Navigasi -->
        <div class="space-y-3">
            @auth
                <!-- Label Menu Sesuai Peran -->
                <div class="px-1 text-xs font-black uppercase tracking-wider text-[#A16207]">
                    @if(auth()->user()->isSiswa())
                        MENU SISWA
                    @elseif(auth()->user()->isGuru())
                        MENU GURU
                    @else
                        MENU ADMIN
                    @endif
                </div>

                <!-- 1. Navigasi Siswa -->
                @if(auth()->user()->isSiswa())
                    <nav class="space-y-2">
                        {{-- Dashboard Siswa --}}
                        @php $isActive = request()->routeIs('siswa.dashboard') || request()->routeIs('siswa.achievements'); @endphp
                        <a href="{{ route('siswa.dashboard') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#EF383A] font-black text-white shadow-[0_10px_22px_rgba(239,56,58,0.32)]' : 'border border-transparent font-bold text-[#001738] hover:border-orange-200 hover:bg-orange-50' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5v10.5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V10.5Z" />
                                </svg>
                            </span>
                            <span>Dashboard Siswa</span>
                        </a>

                        {{-- Latihan Soal --}}
                        @php $isActive = request()->routeIs('siswa.quiz*') || request()->routeIs('siswa.topics*') || request()->routeIs('siswa.lessons*'); @endphp
                        <a href="{{ route('siswa.quiz') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#2563EB] font-black text-white shadow-[0_10px_22px_rgba(37,99,235,0.35)]' : 'border border-transparent font-bold text-[#001738] hover:border-blue-200 hover:bg-blue-50' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-blue-100 text-blue-700' : 'bg-[#E0EDFF] text-[#2563EB] group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-1.5m-3.2-3.3A5.5 5.5 0 1 1 15.2 13.2c-.7.7-1.2 1.6-1.2 2.6H10c0-1-.5-1.9-1.2-2.6ZM9.5 20.5h5" />
                                </svg>
                            </span>
                            <span>Latihan Soal</span>
                        </a>

                        {{-- Leaderboard --}}
                        @php $isActive = request()->routeIs('siswa.leaderboard*'); @endphp
                        <a href="{{ route('siswa.leaderboard') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#D97706] font-black text-white shadow-[0_10px_22px_rgba(217,119,6,0.35)]' : 'border border-transparent font-bold text-[#001738] hover:border-amber-200 hover:bg-amber-50' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-amber-100 text-amber-700' : 'bg-[#FEF3C7] text-[#D97706] group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9.5V7a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v4.5a5 5 0 0 1-5 5 5 5 0 0 1-5-5Zm0-2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2m10 4.5h2a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                                </svg>
                            </span>
                            <span>Leaderboard</span>
                        </a>

                        {{-- Profil --}}
                        @php $isActive = request()->routeIs('profil*'); @endphp
                        <a href="{{ route('profil.show') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#059669] font-black text-white shadow-[0_10px_22px_rgba(5,150,105,0.35)]' : 'border border-transparent font-bold text-[#001738] hover:border-emerald-200 hover:bg-emerald-50' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-[#DCFCE7] text-[#059669] group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <span>Profil</span>
                        </a>
                    </nav>

                <!-- 2. Navigasi Guru -->
                @elseif(auth()->user()->isGuru())
                    <nav class="space-y-2">
                        {{-- Dashboard Guru --}}
                        @php $isActive = request()->routeIs('guru.dashboard'); @endphp
                        <a href="{{ route('guru.dashboard') }}"
                           @if($isActive) aria-current="page" @endif
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#316CE5] font-black text-white shadow-[0_8px_20px_rgba(49,108,229,0.32)]' : 'font-bold text-slate-800 hover:bg-blue-50 hover:text-blue-900' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>
                                </svg>
                            </span>
                            <span>Dashboard Guru</span>
                        </a>

                        {{-- Kelola Kelas --}}
                        @php $isActive = request()->routeIs('guru.classes*'); @endphp
                        <a href="{{ route('guru.classes.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#059669] font-black text-white shadow-[0_8px_20px_rgba(5,150,105,0.35)]' : 'font-bold text-slate-800 hover:bg-emerald-50/70 hover:text-emerald-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                            </span>
                            <span>Kelola Kelas</span>
                        </a>

                        {{-- Bank Soal Disetujui --}}
                        @php $isActive = request()->routeIs('guru.bank-soal*'); @endphp
                        <a href="{{ route('guru.bank-soal.index') }}"
                           @if($isActive) aria-current="page" @endif
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#7C3AED] font-black text-white shadow-[0_8px_20px_rgba(124,58,237,0.35)]' : 'font-bold text-slate-800 hover:bg-violet-50/70 hover:text-violet-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-violet-100 text-violet-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v5h5"/>
                                </svg>
                            </span>
                            <span>Bank Soal Disetujui</span>
                        </a>

                        {{-- Progress Siswa --}}
                        @php $isActive = request()->routeIs('guru.leaderboard*') || request()->routeIs('guru.students.show'); @endphp
                        <a href="{{ route('guru.leaderboard') }}"
                           @if($isActive) aria-current="page" @endif
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#F59E0B] font-black text-slate-950 shadow-[0_8px_20px_rgba(245,158,11,0.35)]' : 'font-bold text-slate-800 hover:bg-amber-50/70 hover:text-amber-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-amber-200/70 text-slate-950' : 'bg-amber-100 text-amber-700 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 14l4-4 4 3 6-7"/>
                                </svg>
                            </span>
                            <span>Progress Siswa</span>
                        </a>

                        {{-- Profil --}}
                        @php $isActive = request()->routeIs('profil*'); @endphp
                        <a href="{{ route('profil.show') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#00A88F] font-black text-white shadow-[0_8px_20px_rgba(0,168,143,0.35)]' : 'font-bold text-slate-800 hover:bg-teal-50/70 hover:text-teal-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-teal-100 text-teal-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <span>Profil</span>
                        </a>
                    </nav>

                <!-- 3. Navigasi Admin -->
                @elseif(auth()->user()->isAdmin())
                    <nav class="space-y-2">
                        {{-- Dashboard Admin --}}
                        @php $isActive = request()->routeIs('admin.dashboard') || request()->routeIs('admin.reports*'); @endphp
                        <a href="{{ route('admin.dashboard') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#FF9500] font-black text-white shadow-[0_8px_20px_rgba(255,149,0,0.32)] hover:scale-[1.02]' : 'font-bold text-slate-800 hover:scale-[1.01] hover:bg-orange-50/70 hover:text-orange-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                </svg>
                            </span>
                            <span>Dashboard Admin</span>
                        </a>

                        {{-- Kelola Materi --}}
                        @php $isActive = request()->routeIs('admin.document-summarizer*') || request()->routeIs('admin.lessons*'); @endphp
                        <a href="{{ route('admin.document-summarizer.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#FF9500] font-black text-white shadow-[0_8px_20px_rgba(255,149,0,0.32)] hover:scale-[1.02]' : 'font-bold text-slate-800 hover:scale-[1.01] hover:bg-orange-50/70 hover:text-orange-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                                </svg>
                            </span>
                            <span>Kelola Materi</span>
                        </a>

                        {{-- Review AI --}}
                        @php $isActive = request()->routeIs('admin.ai-recommendations*') || request()->routeIs('admin.quizzes*'); @endphp
                        <a href="{{ route('admin.ai-recommendations.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#3B82F6] font-black text-white shadow-[0_8px_20px_rgba(59,130,246,0.35)] hover:scale-[1.02]' : 'font-bold text-slate-800 hover:scale-[1.01] hover:bg-blue-50/70 hover:text-blue-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-500 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4"/>
                                </svg>
                            </span>
                            <span>Review AI</span>
                            @if($pendingAiReviewCount > 0 && !$isActive)
                                <span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-black text-white">{{ $pendingAiReviewCount }}</span>
                            @endif
                        </a>

                        {{-- Kelola Pengguna --}}
                        @php $isActive = request()->routeIs('admin.users*'); @endphp
                        <a href="{{ route('admin.users.index') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#10B981] font-black text-white shadow-[0_8px_20px_rgba(16,185,129,0.35)] hover:scale-[1.02]' : 'font-bold text-slate-800 hover:scale-[1.01] hover:bg-emerald-50/70 hover:text-emerald-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                            <span>Kelola Pengguna</span>
                        </a>

                        {{-- Profil --}}
                        @php $isActive = request()->routeIs('profil*'); @endphp
                        <a href="{{ route('profil.show') }}"
                           class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#F59E0B] font-black text-slate-950 shadow-[0_8px_20px_rgba(245,158,11,0.35)] hover:scale-[1.02]' : 'font-bold text-slate-800 hover:scale-[1.01] hover:bg-amber-50/70 hover:text-amber-950' }}">
                            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-amber-200/60 text-slate-950' : 'bg-amber-100 text-amber-600 group-hover:scale-105' }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <span>Profil</span>
                        </a>
                    </nav>
                @endif
            @endauth
        </div>

        <!-- Bagian Bawah: Garis Warna-Warni & Tombol Keluar -->
        <div class="space-y-4 pt-2">
            @auth
                @if(auth()->user()->isSiswa())
                    @php
                        $score = auth()->user()->total_score ?? 0;
                        $lvl = auth()->user()->level ?? 1;
                        $nextTarget = match($lvl) {
                            1 => 500,
                            2 => 1500,
                            3 => 3000,
                            4 => 5000,
                            default => 5000,
                        };
                        $prevTarget = match($lvl) {
                            1 => 0,
                            2 => 500,
                            3 => 1500,
                            4 => 3000,
                            default => 5000,
                        };
                        $diff = max(1, $nextTarget - $prevTarget);
                        $progressPercent = $lvl >= 5 ? 100 : min(100, max(5, round((($score - $prevTarget) / $diff) * 100)));
                        $remaining = max(0, $nextTarget - $score);
                    @endphp
                @endif
            @endauth

            {{-- 4 Garis Warna-Warni Horisontal --}}
            <div class="flex h-1 w-full items-center gap-1.5" aria-hidden="true">
                <div class="h-full flex-1 rounded-full bg-[#FF3B30]"></div>
                <div class="h-full flex-1 rounded-full bg-[#FF9500]"></div>
                <div class="h-full flex-1 rounded-full bg-[#10B981]"></div>
                <div class="h-full flex-1 rounded-full bg-[#3478F6]"></div>
            </div>

            {{-- Tombol Keluar --}}
            @auth
                <form action="{{ route('logout') }}" method="POST" class="m-0 w-full">
                    @csrf
                    <button type="submit"
                            class="flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-full border border-rose-200/80 bg-[#FFF0F0] py-3 text-sm font-black text-rose-700 shadow-sm transition-all duration-200 hover:border-rose-300 hover:bg-rose-100 active:scale-95">
                        <svg class="h-4 w-4 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            @endauth
        </div>

    </div>
</aside>

<!-- ========================================== -->
<!-- MOBILE & iOS SIDEBAR DRAWER (OFF-CANVAS)   -->
<!-- HANYA TAMPIL DI UKURAN MOBILE (< md)       -->
<!-- ========================================== -->
@auth
<div class="md:hidden"
     x-cloak
     x-show="mobileSidebarOpen"
     @keydown.window.escape="mobileSidebarOpen = false">

    <!-- Backdrop Overlay dengan efek blur & fade -->
    <div x-show="mobileSidebarOpen"
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="mobileSidebarOpen = false"
         class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm transition-opacity"
         aria-hidden="true"></div>

    <!-- Panel Sidebar Drawer Bergerak Halus dari Kiri -->
    <div x-show="mobileSidebarOpen"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="-translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="-translate-x-full"
         class="touch-scroll pt-safe pb-safe fixed inset-y-0 left-0 z-50 flex w-[86%] max-w-[320px] flex-col justify-between overflow-y-auto border-r-2 border-amber-200/80 bg-white shadow-2xl"
         id="mobile-sidebar-drawer">
         
        <!-- Bagian Atas: Header, Profil Card & Navigasi -->
        <div class="space-y-4 p-5">
            <!-- Header Drawer: Logo + Role Badge + Tombol Tutup (X) -->
            <div class="flex items-center justify-between border-b border-amber-100 pb-3">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/logo.png') }}" alt="RoboMath Logo" class="h-7 w-auto drop-shadow-sm">
                    @if(auth()->user()->isAdmin())
                        <span class="inline-flex items-center rounded-full border border-[#FDE68A] bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-black text-[#92400E]">
                            Admin
                        </span>
                    @elseif(auth()->user()->isGuru())
                        <span class="inline-flex items-center rounded-full border border-[#BFDBFE] bg-[#DBEAFE] px-2.5 py-0.5 text-[11px] font-black text-[#1E40AF]">
                            Guru
                        </span>
                    @elseif(auth()->user()->isSiswa())
                        <span class="inline-flex items-center rounded-full border border-[#A7F3D0] bg-[#D1FAE5] px-2.5 py-0.5 text-[11px] font-black text-[#065F46]">
                            Siswa
                        </span>
                    @endif
                </div>

                <!-- Tombol Tutup (X) dengan target tap 40px -->
                <button type="button"
                        @click="mobileSidebarOpen = false"
                        class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-slate-100 text-slate-700 transition-all duration-150 hover:bg-slate-200 focus:outline-none active:scale-90"
                        aria-label="Tutup Menu">
                    <svg class="h-5 w-5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Profile Card Pengguna (Mobile) -->
            <div class="rounded-2xl border border-amber-200/70 bg-gradient-to-br from-amber-50/80 via-orange-50/40 to-white p-3.5 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-2xl bg-[#FF8A00] text-base font-black text-[#001738] shadow-sm">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="truncate text-sm font-black leading-tight text-slate-900">{{ auth()->user()->name }}</h4>
                        <p class="mt-0.5 truncate text-[11px] font-bold uppercase tracking-wider text-[#A15822]">{{ auth()->user()->role }}</p>
                    </div>
                </div>

                @if(auth()->user()->isSiswa())
                    <!-- Siswa XP Stats & Level Progress (Mobile) -->
                    <div class="mt-3 space-y-1.5 border-t border-amber-200/60 pt-2.5">
                        <div class="flex items-center justify-between text-xs font-black">
                            <span class="flex items-center gap-1 text-[#001738]">
                                <svg class="h-3.5 w-3.5 text-[#F59E0B]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                </svg>
                                {{ auth()->user()->total_score ?? 0 }} Poin
                            </span>
                            <span class="rounded-full bg-[#FF8A00] px-2 py-0.5 text-[11px] font-black text-[#001738]">
                                Level {{ auth()->user()->level ?? 1 }}
                            </span>
                        </div>

                        <!-- Progress Bar -->
                        <div class="h-2 w-full overflow-hidden rounded-full bg-amber-100/90">
                            <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 transition-all duration-500"
                                 style="width: {{ $progressPercent ?? 10 }}%"></div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Label Menu Sesuai Peran -->
            <div class="px-1 text-xs font-black uppercase tracking-wider text-[#A16207]">
                @if(auth()->user()->isSiswa())
                    MENU SISWA
                @elseif(auth()->user()->isGuru())
                    MENU GURU
                @else
                    MENU ADMIN
                @endif
            </div>

            <!-- 1. Navigasi Siswa (Mobile) -->
            @if(auth()->user()->isSiswa())
                <nav class="space-y-1.5">
                    {{-- Dashboard Siswa --}}
                    @php $isActive = request()->routeIs('siswa.dashboard') || request()->routeIs('siswa.achievements'); @endphp
                    <a href="{{ route('siswa.dashboard') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#EF383A] font-black text-white shadow-[0_8px_20px_rgba(239,56,58,0.32)]' : 'font-bold text-[#001738] hover:bg-orange-50 hover:text-orange-900' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5v10.5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V10.5Z" />
                            </svg>
                        </span>
                        <span>Dashboard Siswa</span>
                    </a>

                    {{-- Latihan Soal --}}
                    @php $isActive = request()->routeIs('siswa.quiz*') || request()->routeIs('siswa.topics*') || request()->routeIs('siswa.lessons*'); @endphp
                    <a href="{{ route('siswa.quiz') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#2563EB] font-black text-white shadow-[0_8px_20px_rgba(37,99,235,0.35)]' : 'font-bold text-[#001738] hover:bg-blue-50 hover:text-blue-900' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-blue-100 text-blue-700' : 'bg-[#E0EDFF] text-[#2563EB] group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-1.5m-3.2-3.3A5.5 5.5 0 1 1 15.2 13.2c-.7.7-1.2 1.6-1.2 2.6H10c0-1-.5-1.9-1.2-2.6ZM9.5 20.5h5" />
                            </svg>
                        </span>
                        <span>Latihan Soal</span>
                    </a>

                    {{-- Leaderboard --}}
                    @php $isActive = request()->routeIs('siswa.leaderboard*'); @endphp
                    <a href="{{ route('siswa.leaderboard') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#D97706] font-black text-white shadow-[0_8px_20px_rgba(217,119,6,0.35)]' : 'font-bold text-[#001738] hover:bg-amber-50 hover:text-amber-900' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-amber-100 text-amber-700' : 'bg-[#FEF3C7] text-[#D97706] group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9.5V7a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v4.5a5 5 0 0 1-5 5 5 5 0 0 1-5-5Zm0-2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2m10 4.5h2a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                            </svg>
                        </span>
                        <span>Leaderboard</span>
                    </a>

                    {{-- Profil --}}
                    @php $isActive = request()->routeIs('profil*'); @endphp
                    <a href="{{ route('profil.show') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#059669] font-black text-white shadow-[0_8px_20px_rgba(5,150,105,0.35)]' : 'font-bold text-[#001738] hover:bg-emerald-50 hover:text-emerald-900' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-[#DCFCE7] text-[#059669] group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <span>Profil</span>
                    </a>
                </nav>

            <!-- 2. Navigasi Guru (Mobile) -->
            @elseif(auth()->user()->isGuru())
                <nav class="space-y-1.5">
                    {{-- Dashboard Guru --}}
                    @php $isActive = request()->routeIs('guru.dashboard'); @endphp
                    <a href="{{ route('guru.dashboard') }}"
                       @click="mobileSidebarOpen = false"
                       @if($isActive) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#316CE5] font-black text-white shadow-[0_8px_20px_rgba(49,108,229,0.32)]' : 'font-bold text-slate-800 hover:bg-blue-50 hover:text-blue-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>
                            </svg>
                        </span>
                        <span>Dashboard Guru</span>
                    </a>

                    {{-- Kelola Kelas --}}
                    @php $isActive = request()->routeIs('guru.classes*'); @endphp
                    <a href="{{ route('guru.classes.index') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#059669] font-black text-white shadow-[0_8px_20px_rgba(5,150,105,0.35)]' : 'font-bold text-slate-800 hover:bg-emerald-50 hover:text-emerald-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </span>
                        <span>Kelola Kelas</span>
                    </a>

                    {{-- Bank Soal Disetujui --}}
                    @php $isActive = request()->routeIs('guru.bank-soal*'); @endphp
                    <a href="{{ route('guru.bank-soal.index') }}"
                       @click="mobileSidebarOpen = false"
                       @if($isActive) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#7C3AED] font-black text-white shadow-[0_8px_20px_rgba(124,58,237,0.35)]' : 'font-bold text-slate-800 hover:bg-violet-50 hover:text-violet-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-violet-100 text-violet-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v5h5"/>
                            </svg>
                        </span>
                        <span>Bank Soal Disetujui</span>
                    </a>

                    {{-- Progress Siswa --}}
                    @php $isActive = request()->routeIs('guru.leaderboard*') || request()->routeIs('guru.students.show'); @endphp
                    <a href="{{ route('guru.leaderboard') }}"
                       @click="mobileSidebarOpen = false"
                       @if($isActive) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#F59E0B] font-black text-slate-950 shadow-[0_8px_20px_rgba(245,158,11,0.35)]' : 'font-bold text-slate-800 hover:bg-amber-50 hover:text-amber-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-amber-200/60 text-slate-950' : 'bg-amber-100 text-amber-700 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 14l4-4 4 3 6-7"/>
                            </svg>
                        </span>
                        <span>Progress Siswa</span>
                    </a>

                    {{-- Profil --}}
                    @php $isActive = request()->routeIs('profil*'); @endphp
                    <a href="{{ route('profil.show') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#00A88F] font-black text-white shadow-[0_8px_20px_rgba(0,168,143,0.35)]' : 'font-bold text-slate-800 hover:bg-teal-50 hover:text-teal-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-teal-100 text-teal-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <span>Profil</span>
                    </a>
                </nav>

            <!-- 3. Navigasi Admin (Mobile) -->
            @elseif(auth()->user()->isAdmin())
                <nav class="space-y-1.5">
                    {{-- Dashboard Admin --}}
                    @php $isActive = request()->routeIs('admin.dashboard') || request()->routeIs('admin.reports*'); @endphp
                    <a href="{{ route('admin.dashboard') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#FF9500] font-black text-white shadow-[0_8px_20px_rgba(255,149,0,0.32)]' : 'font-bold text-slate-800 hover:bg-orange-50 hover:text-orange-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                        </span>
                        <span>Dashboard Admin</span>
                    </a>

                    {{-- Kelola Materi --}}
                    @php $isActive = request()->routeIs('admin.document-summarizer*') || request()->routeIs('admin.lessons*'); @endphp
                    <a href="{{ route('admin.document-summarizer.index') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#FF9500] font-black text-white shadow-[0_8px_20px_rgba(255,149,0,0.32)]' : 'font-bold text-slate-800 hover:bg-orange-50 hover:text-orange-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-orange-100 text-orange-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                            </svg>
                        </span>
                        <span>Kelola Materi</span>
                    </a>

                    {{-- Review AI --}}
                    @php $isActive = request()->routeIs('admin.ai-recommendations*') || request()->routeIs('admin.quizzes*'); @endphp
                    <a href="{{ route('admin.ai-recommendations.index') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#3B82F6] font-black text-white shadow-[0_8px_20px_rgba(59,130,246,0.35)]' : 'font-bold text-slate-800 hover:bg-blue-50 hover:text-blue-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-500 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4"/>
                            </svg>
                        </span>
                        <span>Review AI</span>
                        @if($pendingAiReviewCount > 0 && !$isActive)
                            <span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-black text-white">{{ $pendingAiReviewCount }}</span>
                        @endif
                    </a>

                    {{-- Kelola Pengguna --}}
                    @php $isActive = request()->routeIs('admin.users*'); @endphp
                    <a href="{{ route('admin.users.index') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#10B981] font-black text-white shadow-[0_8px_20px_rgba(16,185,129,0.35)]' : 'font-bold text-slate-800 hover:bg-emerald-50 hover:text-emerald-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </span>
                        <span>Kelola Pengguna</span>
                    </a>

                    {{-- Profil --}}
                    @php $isActive = request()->routeIs('profil*'); @endphp
                    <a href="{{ route('profil.show') }}"
                       @click="mobileSidebarOpen = false"
                       class="group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 text-sm transition-all duration-200 active:scale-95 {{ $isActive ? 'bg-[#F59E0B] font-black text-slate-950 shadow-[0_8px_20px_rgba(245,158,11,0.35)]' : 'font-bold text-slate-800 hover:bg-amber-50 hover:text-amber-950' }}">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-transform {{ $isActive ? 'bg-amber-200/60 text-slate-950' : 'bg-amber-100 text-amber-600 group-hover:scale-105' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <span>Profil</span>
                    </a>
                </nav>
            @endif
        </div>

        <!-- Bagian Bawah: Garis Warna-Warni & Tombol Keluar (Mobile) -->
        <div class="space-y-3.5 border-t border-amber-100 bg-[#FFFDF9] p-5">
            {{-- 4 Garis Warna-Warni Horisontal --}}
            <div class="flex h-1 w-full items-center gap-1.5" aria-hidden="true">
                <div class="h-full flex-1 rounded-full bg-[#FF3B30]"></div>
                <div class="h-full flex-1 rounded-full bg-[#FF9500]"></div>
                <div class="h-full flex-1 rounded-full bg-[#10B981]"></div>
                <div class="h-full flex-1 rounded-full bg-[#3478F6]"></div>
            </div>

            {{-- Tombol Keluar --}}
            <form action="{{ route('logout') }}" method="POST" class="m-0 w-full">
                @csrf
                <button type="submit"
                        class="flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-full border border-rose-200/80 bg-[#FFF0F0] py-3 text-sm font-black text-rose-700 shadow-sm transition-all duration-200 hover:border-rose-300 hover:bg-rose-100 active:scale-95">
                    <svg class="h-4 w-4 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>

    </div>
</div>
@endauth
