@extends('layouts.app')

@section('title', 'Kelola Kelas - Guru RoboMath')

@section('content')
@php
    $kelasLevels = $classRooms->pluck('kelas_level')->unique()->sort()->values();

    // Tema warna per kartu sesuai gambar persis:
    // Kartu 1: Hijau pastel muda (#D1FBE5), badge hijau teks hijau (#007A4D)
    // Kartu 2: Biru pastel muda (#DBEAFE), badge biru teks biru (#2563EB)
    // Kartu 3: Kuning/cream pastel muda (#FEF3C7), badge kuning teks kecoklatan (#92400E)
    $cardThemes = [
        [
            'header_bg' => 'bg-[#D1FBE5]',
            'badge_bg' => 'bg-white',
            'badge_text' => 'text-[#007A4D]',
        ],
        [
            'header_bg' => 'bg-[#DBEAFE]',
            'badge_bg' => 'bg-white',
            'badge_text' => 'text-[#2563EB]',
        ],
        [
            'header_bg' => 'bg-[#FEF3C7]',
            'badge_bg' => 'bg-white',
            'badge_text' => 'text-[#92400E]',
        ],
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-6" x-data="{
    filter: 'semua',
    search: '',
    filterClass(level, name, code) {
        const matchFilter = this.filter === 'semua' || this.filter == level;
        const q = this.search.toLowerCase().trim();
        const matchSearch = !q || name.toLowerCase().includes(q) || code.toLowerCase().includes(q);
        return matchFilter && matchSearch;
    }
}">

    {{-- Header Banner Hijau Gelap --}}
    <div class="rounded-[2.5rem] bg-[#007A4D] px-10 py-9 text-white shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div>
            <h1 class="text-3xl md:text-5xl font-black tracking-tight">Kelola Kelas</h1>
            <p class="text-emerald-100 text-sm md:text-base font-semibold mt-2.5">Buat kelas, bagikan kode ke siswa, lalu atur materi belajarnya.</p>
        </div>
        <div>
            <a href="{{ route('guru.classes.create') }}" class="inline-flex items-center gap-2 bg-white text-slate-900 px-7 py-3.5 rounded-full font-black text-sm shadow hover:bg-slate-50 transition active:scale-95 whitespace-nowrap">
                <span class="text-xl font-black leading-none text-slate-900">+</span>
                <span>Buat kelas baru</span>
            </a>
        </div>
    </div>

    {{-- Success Alert (dipertahankan untuk test) --}}
    @if(session('class_created'))
    <div role="alert" class="p-5 bg-emerald-50 border-2 border-emerald-300 text-emerald-900 rounded-3xl shadow-sm flex flex-col sm:flex-row sm:items-center gap-4">
        <span class="text-3xl" aria-hidden="true">✅</span>
        <div class="flex-1">
            <p class="font-extrabold">Kelas {{ session('class_created.name') }} berhasil dibuat!</p>
            <p class="text-sm text-emerald-800 mt-1">Bagikan kode ini kepada siswa agar mereka bisa bergabung:</p>
        </div>
        <div class="font-mono bg-white border-2 border-emerald-300 text-emerald-800 text-xl font-black tracking-widest rounded-2xl px-5 py-3">
            {{ session('class_created.code') }}
        </div>
    </div>
    @endif

    @if(session('success'))
    <div role="alert" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-semibold">
        {{ session('success') }}
    </div>
    @endif

    {{-- Filter Bar & Search Container Putih --}}
    <div class="bg-white rounded-full border border-slate-200/80 p-2 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
        {{-- Filter Buttons --}}
        <div class="flex items-center gap-2 overflow-x-auto w-full sm:w-auto px-2">
            <button @click="filter = 'semua'"
                :class="filter === 'semua' ? 'bg-[#101828] text-white shadow' : 'bg-transparent text-slate-700 hover:bg-slate-100'"
                class="px-6 py-2.5 rounded-full text-xs md:text-sm font-black transition whitespace-nowrap">
                Semua
            </button>
            @foreach($kelasLevels as $lvl)
            <button @click="filter = '{{ $lvl }}'"
                :class="filter == '{{ $lvl }}' ? 'bg-[#101828] text-white shadow' : 'bg-transparent text-slate-700 hover:bg-slate-100'"
                class="px-6 py-2.5 rounded-full text-xs md:text-sm font-black transition whitespace-nowrap">
                Kelas {{ $lvl }}
            </button>
            @endforeach
        </div>

        {{-- Search Input Pill --}}
        <div class="relative w-full sm:w-96 pr-2">
            <span class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none text-slate-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
            </span>
            <input type="text"
                x-model="search"
                placeholder="Cari nama atau kode"
                class="w-full pl-11 pr-5 py-2.5 bg-[#FAF7F2]/60 border border-slate-200/90 rounded-full text-xs md:text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
        </div>
    </div>

    {{-- Empty State --}}
    @if($classRooms->isEmpty())
    <div class="bg-white rounded-[2.5rem] border-2 border-dashed border-slate-200 p-12 text-center">
        <div class="w-16 h-16 rounded-full bg-[#D1FBE5] text-[#007A4D] flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path d="M12 5v14m-7-7h14"/>
            </svg>
        </div>
        <h3 class="font-black text-slate-900 text-lg">Belum Ada Kelas yang Dibuat</h3>
        <p class="text-sm text-slate-500 mt-1 max-w-sm mx-auto">Mulai dengan membuat kelas pertama Anda untuk mendapatkan kode kelas yang bisa Anda bagikan ke siswa.</p>
        <a href="{{ route('guru.classes.create') }}" class="mt-6 inline-flex items-center gap-2 bg-[#007A4D] hover:bg-emerald-800 text-white font-bold px-7 py-3 rounded-full text-sm transition">
            <span>+</span> Buat Kelas Sekarang
        </a>
    </div>
    @else

    {{-- Tabel Daftar Kelas --}}
    <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left">
                <thead class="border-b border-slate-100 bg-slate-50/80">
                    <tr class="text-[11px] font-black uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-4">Nama kelas</th>
                        <th class="px-5 py-4">Tingkat</th>
                        <th class="px-5 py-4">Kode kelas</th>
                        <th class="px-5 py-4">Siswa</th>
                        <th class="px-5 py-4">Dibuat</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($classRooms as $class)
                    <tr x-show="filterClass('{{ $class->kelas_level }}', '{{ addslashes($class->name) }}', '{{ $class->code }}')"
                        x-transition
                        class="hover:bg-slate-50/70 transition">
                        <td class="px-6 py-4">
                            <p class="font-black text-slate-900">{{ $class->name }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-700">
                                Kelas {{ $class->kelas_level }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="inline-flex items-center gap-2 rounded-xl border border-dashed border-amber-300 bg-amber-50/40 px-3 py-2">
                                <span class="font-mono text-sm font-black tracking-widest text-slate-900">{{ $class->code }}</span>
                                <button type="button"
                                    title="Salin kode"
                                    onclick="navigator.clipboard.writeText('{{ $class->code }}')"
                                    class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 transition hover:text-emerald-700">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                    </svg>
                                </button>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="font-black text-slate-800">{{ $class->students_count }}</span>
                            <span class="text-xs font-semibold text-slate-400"> siswa</span>
                        </td>
                        <td class="px-5 py-4 text-sm font-semibold text-slate-500">
                            {{ $class->created_at->translatedFormat('d M Y') }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('guru.classes.show', $class) }}"
                                    class="inline-flex items-center justify-center rounded-xl bg-[#101828] px-4 py-2 text-xs font-black text-white transition hover:bg-slate-800">
                                    Lihat detail
                                </a>
                                <form action="{{ route('guru.classes.destroy', $class) }}" method="POST" onsubmit="return confirm('Hapus kelas {{ $class->name }}? Siswa tidak akan lagi terdaftar di kelas ini.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus kelas"
                                        class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path d="M3 6h18m-2 0v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6m3 0V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>
@endsection
