@extends($user->isAdmin() ? 'layouts.admin' : 'layouts.app')

@section('title', 'Profil Saya - RoboMath')

@section('content')
<div class="w-full space-y-6 sm:space-y-7 font-poppins">

    @if($user->isAdmin())
        {{-- ======================================================== --}}
        {{-- TAMPILAN KHUSUS ADMIN                                    --}}
        {{-- ======================================================== --}}
        @php
            $totalDocuments = \App\Models\DocumentSummary::count();
            $totalUsers = \App\Models\User::count();
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
            {{-- KOLOM KIRI: KARTU PROFIL UTAMA ADMIN --}}
            <div class="lg:col-span-4 bg-white border border-[#EDE7DB] rounded-[28px] sm:rounded-[32px] p-6 sm:p-7 shadow-xs flex flex-col items-center justify-between text-center">
                <div class="w-full flex flex-col items-center">
                    {{-- Avatar Squircle Oranye --}}
                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-[26px] bg-[#FF9500] flex items-center justify-center text-4xl sm:text-5xl font-extrabold text-[#111827] shadow-xs font-poppins select-none">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>

                    {{-- Nama & Email --}}
                    <h1 class="text-2xl sm:text-[26px] font-extrabold text-[#111827] tracking-tight leading-snug mt-5 break-words font-poppins">
                        {{ $user->name }}
                    </h1>
                    <p class="text-sm font-medium text-slate-500 mt-1 truncate max-w-full font-poppins">
                        {{ $user->email }}
                    </p>
                </div>

                {{-- Tombol Edit Profil --}}
                <div class="w-full mt-6">
                    <a href="{{ route('profil.edit') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#0F172A] hover:bg-[#1E293B] text-white font-bold text-sm tracking-wide shadow-sm transition-all duration-200 hover:scale-[1.01] active:scale-[0.99] font-poppins">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/>
                        </svg>
                        <span>Edit profil</span>
                    </a>
                </div>
            </div>

            {{-- KOLOM KANAN: STATISTIK + INFORMASI AKUN ADMIN --}}
            <div class="lg:col-span-8 flex flex-col gap-5 sm:gap-6">
                {{-- 3 KARTU STATISTIK ADMIN --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    {{-- KARTU 1: TOTAL DOKUMEN --}}
                    <div class="bg-[#FFFDF2] border-2 border-[#FDE68A] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#FF9500] flex items-center justify-center text-[#111827] flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-[#111827]" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                TOTAL DOKUMEN
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#0F172A] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $totalDocuments }}
                            </p>
                            <p class="text-xs font-medium text-slate-500 mt-0.5 sm:mt-1 truncate font-poppins">
                                Materi dan soal AI
                            </p>
                        </div>
                    </div>

                    {{-- KARTU 2: TOTAL PENGGUNA --}}
                    <div class="bg-[#F5F9FF] border-2 border-[#BFDBFE] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#2563EB] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                TOTAL PENGGUNA
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#0F172A] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $totalUsers }} akun
                            </p>
                            <p class="text-xs font-medium text-slate-500 mt-0.5 sm:mt-1 truncate font-poppins">
                                Siswa, guru, dan admin
                            </p>
                        </div>
                    </div>

                    {{-- KARTU 3: STATUS AKUN --}}
                    <div class="bg-[#F0FDF6] border-2 border-[#A7F3D0] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#059669] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                STATUS AKUN
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#047857] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </p>
                            <p class="text-xs font-semibold text-[#047857] mt-0.5 sm:mt-1 truncate font-poppins">
                                Bergabung {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '29 Okt 2026' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- KARTU INFORMASI AKUN (ADMIN) --}}
                <div class="bg-white border border-[#EDE7DB] rounded-[28px] sm:rounded-[32px] p-6 sm:p-7 shadow-xs flex-1 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#0F172A] tracking-tight font-poppins">
                            Informasi akun
                        </h2>
                        <a href="{{ route('profil.edit') }}"
                           class="hidden sm:inline-flex items-center justify-center px-5 py-2 rounded-full border border-[#E5DEC9] bg-white hover:bg-[#FAF6EF] text-[#0F172A] font-bold text-xs sm:text-sm transition-colors font-poppins">
                            Ubah data
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        {{-- ITEM 1: NAMA LENGKAP --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#DBEAFE] flex items-center justify-center text-[#2563EB] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">NAMA LENGKAP</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ $user->name }}</p>
                            </div>
                        </div>

                        {{-- ITEM 2: EMAIL --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#FEF3C7] flex items-center justify-center text-[#B45309] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">EMAIL</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ $user->email }}</p>
                            </div>
                        </div>

                        {{-- ITEM 3: PERAN --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7] sm:col-span-2">
                            <div class="w-11 h-11 rounded-[14px] bg-[#FEE2E2] flex items-center justify-center text-[#EF4444] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">PERAN</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ ucfirst($user->role) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @elseif($user->isGuru())
        {{-- ======================================================== --}}
        {{-- TAMPILAN KHUSUS GURU                                     --}}
        {{-- ======================================================== --}}
        @php
            $totalClasses = $user->teachingClassRooms()->count();
            $totalStudents = \App\Models\User::where('role', 'siswa')
                ->whereHas('classRooms', fn($q) => $q->where('kelas.teacher_id', $user->id))
                ->count();
            $schoolName = $user->sekolah->nama_sekolah ?? ($user->teachingClassRooms->first()?->school?->nama_sekolah ?? 'SDN 1 Bandung');
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
            {{-- KOLOM KIRI: KARTU PROFIL UTAMA GURU --}}
            <div class="lg:col-span-4 bg-white border border-[#EDE7DB] rounded-[28px] sm:rounded-[32px] p-6 sm:p-7 shadow-xs flex flex-col items-center justify-between text-center">
                <div class="w-full flex flex-col items-center">
                    {{-- Avatar Squircle Oranye --}}
                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-[26px] bg-[#FF9500] flex items-center justify-center text-4xl sm:text-5xl font-extrabold text-[#111827] shadow-xs font-poppins select-none">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>

                    {{-- Nama & Email --}}
                    <h1 class="text-2xl sm:text-[26px] font-extrabold text-[#111827] tracking-tight leading-snug mt-5 break-words font-poppins">
                        {{ $user->name }}
                    </h1>
                    <p class="text-sm font-medium text-slate-500 mt-1 truncate max-w-full font-poppins">
                        {{ $user->email }}
                    </p>

                    {{-- Badge Peran & Sekolah --}}
                    <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                        <span class="px-3.5 py-1 rounded-full bg-[#DBEAFE] text-[#2563EB] text-xs font-bold font-poppins">
                            {{ ucfirst($user->role) }}
                        </span>
                        <span class="px-3.5 py-1 rounded-full bg-[#DCFCE7] text-[#059669] text-xs font-bold font-poppins truncate max-w-[200px]">
                            {{ $schoolName }}
                        </span>
                    </div>
                </div>

                {{-- Tombol Edit Profil --}}
                <div class="w-full mt-6">
                    <a href="{{ route('profil.edit') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#0F172A] hover:bg-[#1E293B] text-white font-bold text-sm tracking-wide shadow-sm transition-all duration-200 hover:scale-[1.01] active:scale-[0.99] font-poppins">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/>
                        </svg>
                        <span>Edit profil</span>
                    </a>
                </div>
            </div>

            {{-- KOLOM KANAN: STATISTIK + INFORMASI AKUN GURU --}}
            <div class="lg:col-span-8 flex flex-col gap-5 sm:gap-6">
                {{-- 3 KARTU STATISTIK GURU --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    {{-- KARTU 1: TOTAL KELAS --}}
                    <div class="bg-[#F5F9FF] border-2 border-[#BFDBFE] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#2563EB] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                TOTAL KELAS
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#0F172A] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $totalClasses }} kelas
                            </p>
                            <p class="text-xs font-medium text-slate-500 mt-0.5 sm:mt-1 truncate font-poppins">
                                Kelas diampu
                            </p>
                        </div>
                    </div>

                    {{-- KARTU 2: SISWA TERPANTAU --}}
                    <div class="bg-[#FFFDF2] border-2 border-[#FDE68A] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#FF9500] flex items-center justify-center text-[#111827] flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-[#111827]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                SISWA TERPANTAU
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#0F172A] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $totalStudents }} siswa
                            </p>
                            <p class="text-xs font-medium text-slate-500 mt-0.5 sm:mt-1 truncate font-poppins">
                                Siswa aktif terdaftar
                            </p>
                        </div>
                    </div>

                    {{-- KARTU 3: STATUS AKUN --}}
                    <div class="bg-[#F0FDF6] border-2 border-[#A7F3D0] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#059669] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                STATUS AKUN
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#047857] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </p>
                            <p class="text-xs font-semibold text-[#047857] mt-0.5 sm:mt-1 truncate font-poppins">
                                Bergabung {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '29 Okt 2026' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- KARTU INFORMASI AKUN (GURU) --}}
                <div class="bg-white border border-[#EDE7DB] rounded-[28px] sm:rounded-[32px] p-6 sm:p-7 shadow-xs flex-1 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#0F172A] tracking-tight font-poppins">
                            Informasi akun
                        </h2>
                        <a href="{{ route('profil.edit') }}"
                           class="hidden sm:inline-flex items-center justify-center px-5 py-2 rounded-full border border-[#E5DEC9] bg-white hover:bg-[#FAF6EF] text-[#0F172A] font-bold text-xs sm:text-sm transition-colors font-poppins">
                            Ubah data
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        {{-- ITEM 1: NAMA LENGKAP --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#DBEAFE] flex items-center justify-center text-[#2563EB] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">NAMA LENGKAP</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ $user->name }}</p>
                            </div>
                        </div>

                        {{-- ITEM 2: EMAIL --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#FEF3C7] flex items-center justify-center text-[#B45309] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">EMAIL</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ $user->email }}</p>
                            </div>
                        </div>

                        {{-- ITEM 3: PERAN --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#FEE2E2] flex items-center justify-center text-[#EF4444] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">PERAN</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ ucfirst($user->role) }}</p>
                            </div>
                        </div>

                        {{-- ITEM 4: SEKOLAH --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#CCFBF1] flex items-center justify-center text-[#0F766E] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14v7" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">SEKOLAH</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">
                                    {{ $schoolName }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @else
        {{-- ======================================================== --}}
        {{-- TAMPILAN KHUSUS SISWA                                    --}}
        {{-- ======================================================== --}}
        @php
            $totalQuizzes = \App\Models\Quiz::whereHas('topic', fn($q) => $q->availableToStudent($user))
                ->where('is_active', true)
                ->where('review_status', 'approved')
                ->count();
            if ($totalQuizzes === 0) {
                $totalQuizzes = \App\Models\Quiz::where('is_active', true)->count() ?: 8;
            }
            $completedQuizzes = \App\Models\QuizAttempt::where('user_id', $user->id)
                ->where('is_correct', true)
                ->distinct('quiz_id')
                ->count('quiz_id');
            $progressPercentage = $totalQuizzes > 0 ? min(100, (int) round(($completedQuizzes / $totalQuizzes) * 100)) : 0;
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
            {{-- KOLOM KIRI: KARTU PROFIL UTAMA SISWA --}}
            <div class="lg:col-span-4 bg-white border border-[#EDE7DB] rounded-[28px] sm:rounded-[32px] p-6 sm:p-7 shadow-xs flex flex-col items-center justify-between text-center">
                <div class="w-full flex flex-col items-center">
                    {{-- Avatar Squircle Oranye --}}
                    <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-[28px] bg-[#FF9500] flex items-center justify-center text-5xl font-extrabold text-[#111827] shadow-xs font-poppins select-none">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>

                    {{-- Nama & Email --}}
                    <h1 class="text-2xl sm:text-[26px] font-extrabold text-[#111827] tracking-tight leading-snug mt-5 break-words font-poppins">
                        {{ $user->name }}
                    </h1>
                    <p class="text-sm font-medium text-slate-500 mt-1 truncate max-w-full font-poppins">
                        {{ $user->email }}
                    </p>

                    {{-- Badge Peran & Kelas --}}
                    <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                        <span class="px-3.5 py-1 rounded-full bg-[#DCFCE7] text-[#059669] text-xs font-bold font-poppins">
                            {{ ucfirst($user->role) }}
                        </span>
                        <span class="px-3.5 py-1 rounded-full bg-[#DBEAFE] text-[#2563EB] text-xs font-bold font-poppins">
                            Kelas {{ $user->kelas ?? 1 }} SD
                        </span>
                    </div>

                    {{-- Box Streak --}}
                    <div class="w-full mt-6 rounded-[20px] bg-[#FFF4EB] border border-[#FED7AA] p-3.5 flex items-center gap-3.5 text-left">
                        <div class="w-11 h-11 rounded-[14px] bg-[#FF9500] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M12 2c.5 3.5-2 5.5-2 8a3 3 0 0 0 6 0c0-1.5-.5-2.5-1-3.5 2.5 1.5 4 4 4 7a7 7 0 1 1-14 0c0-3.5 2.5-6.5 6-11.5Z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-base font-extrabold text-[#111827] leading-tight font-poppins">
                                {{ max(1, $user->streak_saat_ini ?? 1) }} hari beruntun
                            </p>
                            <p class="text-xs font-medium text-[#9A3412] mt-0.5 font-poppins">
                                Terus belajar tiap hari!
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Tombol Edit Profil --}}
                <div class="w-full mt-6">
                    <a href="{{ route('profil.edit') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#0F172A] hover:bg-[#1E293B] text-white font-bold text-sm tracking-wide shadow-sm transition-all duration-200 hover:scale-[1.01] active:scale-[0.99] font-poppins">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/>
                        </svg>
                        <span>Edit profil</span>
                    </a>
                </div>
            </div>

            {{-- KOLOM KANAN: STATISTIK + INFORMASI AKUN --}}
            <div class="lg:col-span-8 flex flex-col gap-5 sm:gap-6">
                {{-- 3 KARTU STATISTIK SISWA --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    {{-- KARTU 1: TOTAL POIN --}}
                    <div class="bg-[#FFFDF2] border-2 border-[#FDE68A] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#FF9500] flex items-center justify-center text-[#111827] flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-[#111827]" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                TOTAL POIN
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#0F172A] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ number_format($user->total_score ?? 0) }}
                            </p>
                            <p class="text-xs font-semibold text-[#9A3412] mt-0.5 sm:mt-1 font-poppins">
                                Level {{ $user->level ?? 1 }}
                            </p>
                        </div>
                    </div>

                    {{-- KARTU 2: SOAL SELESAI --}}
                    <div class="bg-[#F5F9FF] border-2 border-[#BFDBFE] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#2563EB] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <line x1="8" y1="6" x2="21" y2="6"></line>
                                <line x1="8" y1="12" x2="21" y2="12"></line>
                                <line x1="8" y1="18" x2="21" y2="18"></line>
                                <line x1="3" y1="6" x2="3.01" y2="6"></line>
                                <line x1="3" y1="12" x2="3.01" y2="12"></line>
                                <line x1="3" y1="18" x2="3.01" y2="18"></line>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                SOAL SELESAI
                            </p>
                            <p class="leading-tight mt-0.5 sm:mt-1 font-poppins">
                                <span class="text-3xl sm:text-4xl font-extrabold text-[#0F172A] tracking-tight">{{ $completedQuizzes }}</span>
                                <span class="text-lg font-bold text-slate-400">/{{ $totalQuizzes }}</span>
                            </p>
                            <div class="w-full h-1.5 bg-[#DBEAFE] rounded-full overflow-hidden mt-2">
                                <div class="h-full bg-[#2563EB] rounded-full transition-all duration-300" style="width: {{ $progressPercentage }}%"></div>
                            </div>
                            <p class="text-xs font-semibold text-[#1D4ED8] mt-1.5 font-poppins">
                                Kemajuan {{ $progressPercentage }}%
                            </p>
                        </div>
                    </div>

                    {{-- KARTU 3: STATUS AKUN --}}
                    <div class="bg-[#F0FDF6] border-2 border-[#A7F3D0] rounded-[26px] sm:rounded-[28px] p-5 shadow-xs flex flex-row sm:flex-col items-center sm:items-start gap-4 sm:gap-0 justify-between">
                        <div class="w-12 h-12 sm:w-11 sm:h-11 rounded-[16px] sm:rounded-[14px] bg-[#059669] flex items-center justify-center text-white flex-shrink-0 shadow-xs">
                            <svg class="w-6 h-6 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                <path d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 sm:w-full sm:mt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">
                                STATUS AKUN
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-[#047857] tracking-tight leading-tight mt-0.5 sm:mt-1 font-poppins">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </p>
                            <p class="text-xs font-semibold text-[#047857] mt-0.5 sm:mt-1 truncate font-poppins">
                                Bergabung {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '29 Okt 2026' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- KARTU INFORMASI AKUN (SISWA) --}}
                <div class="bg-white border border-[#EDE7DB] rounded-[28px] sm:rounded-[32px] p-6 sm:p-7 shadow-xs flex-1 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#0F172A] tracking-tight font-poppins">
                            Informasi akun
                        </h2>
                        <a href="{{ route('profil.edit') }}"
                           class="hidden sm:inline-flex items-center justify-center px-5 py-2 rounded-full border border-[#E5DEC9] bg-white hover:bg-[#FAF6EF] text-[#0F172A] font-bold text-xs sm:text-sm transition-colors font-poppins">
                            Ubah data
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        {{-- ITEM 1: NAMA LENGKAP --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#DBEAFE] flex items-center justify-center text-[#2563EB] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">NAMA LENGKAP</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ $user->name }}</p>
                            </div>
                        </div>

                        {{-- ITEM 2: EMAIL --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#FEF3C7] flex items-center justify-center text-[#B45309] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">EMAIL</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ $user->email }}</p>
                            </div>
                        </div>

                        {{-- ITEM 3: PERAN --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#DCFCE7] flex items-center justify-center text-[#059669] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">PERAN</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">{{ ucfirst($user->role) }}</p>
                            </div>
                        </div>

                        {{-- ITEM 4: KELAS (SISWA) --}}
                        <div class="border border-[#EFE9DC] rounded-[20px] p-4 flex items-center gap-3.5 bg-[#FDFBF7]">
                            <div class="w-11 h-11 rounded-[14px] bg-[#CCFBF1] flex items-center justify-center text-[#0F766E] flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20a1 1 0 001 1h12a1 1 0 001-1V9.5M9 21v-6a1 1 0 011-1h4a1 1 0 011 1v6" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 font-poppins">KELAS</p>
                                <p class="text-sm sm:text-base font-bold text-[#0F172A] mt-0.5 truncate font-poppins">
                                    Kelas {{ $user->kelas ?? 1 }} SD
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
