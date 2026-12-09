@extends('layouts.app')

@section('title', 'Buat Kelas Baru - Guru RoboMath')

@section('content')
<div
    x-data="{
        className: '{{ old('name', '') }}',
        kelasLevel: '{{ old('kelas_level', '') }}',
        selectedTopics: {{ json_encode(old('topic_ids', [])) }},
        topicSearch: '',
        init() {
            this.selectedTopics = this.selectedTopics.map(Number);
        },
        toggleTopic(id) {
            const idx = this.selectedTopics.indexOf(id);
            if (idx === -1) {
                this.selectedTopics.push(id);
            } else {
                this.selectedTopics.splice(idx, 1);
            }
        },
        isSelected(id) {
            return this.selectedTopics.includes(id);
        },
        get topikTerpilih() {
            return this.selectedTopics.length;
        },
        get kelasLabel() {
            return this.kelasLevel ? 'Kelas ' + this.kelasLevel + ' SD' : '-';
        },
        updateKelasLevel(level) {
            this.kelasLevel = level;
            this.selectedTopics = this.selectedTopics.filter((id) => {
                const card = [...document.querySelectorAll('[data-topic-card]')]
                    .find((topicCard) => Number(topicCard.dataset.topicId) === id);
                return card && card.dataset.kelasLevel === String(level);
            });
        },
        get classNameLabel() {
            return this.className.trim() ? this.className.trim() : '-';
        },
        get visibleTopicIds() {
            return [...document.querySelectorAll('[data-topic-card]')]
                .filter((card) => (!this.kelasLevel || this.kelasLevel == card.dataset.kelasLevel)
                    && card.dataset.title.includes(this.topicSearch.toLowerCase().trim()))
                .map((card) => Number(card.dataset.topicId));
        },
        selectVisibleTopics() {
            const ids = this.visibleTopicIds;
            if (ids.length > 0 && ids.every((id) => this.isSelected(id))) {
                this.selectedTopics = this.selectedTopics.filter((id) => !ids.includes(id));
                return;
            }

            this.selectedTopics = [...new Set([...this.selectedTopics, ...ids])];
        },
        get selectedTopicTitles() {
            return [...document.querySelectorAll('[data-topic-card]')]
                .filter((card) => this.isSelected(Number(card.dataset.topicId)))
                .map((card) => card.dataset.topicName);
        }
    }"
    class="max-w-6xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-5 rounded-[2rem] bg-[#007A4D] px-6 py-7 text-white shadow-sm md:flex-row md:items-center md:justify-between md:px-9">
        <div class="flex items-start gap-4">
            <a href="{{ route('guru.classes.index') }}"
               class="inline-flex h-10 items-center rounded-full bg-white/20 px-4 text-sm font-black text-white transition hover:bg-white/30">
                &larr; Kembali
            </a>
            <div>
                <h1 class="text-3xl font-black tracking-tight md:text-4xl">Buat Kelas Baru</h1>
                <p class="mt-2 text-sm font-semibold text-emerald-100">Isi nama kelas, pilih topik, lalu bagikan kode ke siswa.</p>
            </div>
        </div>
    </div>

    <form action="{{ route('guru.classes.store') }}" method="POST">
        @csrf

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">

            {{-- Main Card --}}
            <div class="space-y-6 rounded-[2rem] border border-[#E8E1D5] bg-white p-6 shadow-sm lg:col-span-2">

                {{-- Row: Nama kelas + Tingkatan --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-600">Nama kelas</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            x-model="className"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Matematika Ceria 1-A"
                            class="w-full rounded-full border border-[#E8E1D5] bg-[#FAF8F4] px-5 py-3 text-sm font-medium text-slate-800 outline-none transition focus:border-[#056B48] focus:ring-2 focus:ring-emerald-100"
                            required>
                        @error('name')
                            <p class="text-rose-500 text-xs font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="kelas_level" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-600">Tingkatan kelas (SD)</label>
                        <select
                            id="kelas_level"
                            name="kelas_level"
                            x-model="kelasLevel"
                            @change="updateKelasLevel($event.target.value)"
                            class="w-full rounded-full border border-[#E8E1D5] bg-[#FAF8F4] px-5 py-3 text-sm font-medium text-slate-800 outline-none transition focus:border-[#056B48] focus:ring-2 focus:ring-emerald-100"
                            required>
                            <option value="">Pilih Tingkat Kelas</option>
                            @for($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}" {{ old('kelas_level') == $i ? 'selected' : '' }}>Kelas {{ $i }} SD</option>
                            @endfor
                        </select>
                        @error('kelas_level')
                            <p class="text-rose-500 text-xs font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Topik Section --}}
                <div>
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-black text-slate-800">Topik materi yang ditugaskan</p>
                            <p class="mt-1 text-xs font-semibold text-slate-400">Siswa di kelas ini akan fokus pada topik yang kamu pilih.</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-blue-100 px-3 py-1.5 text-xs font-black text-blue-700" x-text="topikTerpilih + ' dipilih'"></span>
                    </div>

                    @error('topic_ids')
                        <p class="text-rose-500 text-xs font-bold mb-3">{{ $message }}</p>
                    @enderror

                    @if($topics->isEmpty())
                        <p class="text-sm text-slate-400">Belum ada topik materi yang tersedia.</p>
                    @else
                        <div class="mb-3 flex gap-2">
                            <div class="relative min-w-0 flex-1">
                                <svg class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="m21 21-4.35-4.35"></path>
                                </svg>
                                <input type="search" x-model="topicSearch" placeholder="Cari topik"
                                       class="w-full rounded-full border border-[#E8E1D5] bg-[#FAF8F4] py-2.5 pl-11 pr-4 text-sm outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-100">
                            </div>
                            <button type="button" @click="selectVisibleTopics()"
                                    class="shrink-0 rounded-full border border-[#E8E1D5] px-4 py-2.5 text-xs font-black text-slate-700 transition hover:bg-slate-50">
                                Pilih semua
                            </button>
                        </div>
                        <div class="grid max-h-[430px] grid-cols-1 gap-3 overflow-y-auto pr-1 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($topics as $topic)
                            <label
                                @click.prevent="toggleTopic({{ $topic->id }})"
                                data-topic-card
                                data-topic-id="{{ $topic->id }}"
                                data-kelas-level="{{ $topic->kelas_level }}"
                                data-title="{{ strtolower($topic->title) }}"
                                data-topic-name="{{ $topic->title }}"
                                x-show="(!kelasLevel || kelasLevel == $el.dataset.kelasLevel) && $el.dataset.title.includes(topicSearch.toLowerCase().trim())"
                                :class="isSelected({{ $topic->id }})
                                    ? 'border-blue-500 bg-blue-50'
                                    : 'border-[#EEE7DB] bg-[#FCFAF7] hover:border-slate-300'"
                                class="flex min-h-[145px] cursor-pointer flex-col justify-between rounded-[1.4rem] border-2 p-4 transition">
                                <div class="flex items-start justify-between gap-2">
                                    <span
                                        :class="isSelected({{ $topic->id }})
                                            ? 'bg-blue-500 border-blue-500'
                                            : 'border-slate-300 bg-white'"
                                        class="flex h-6 w-6 items-center justify-center rounded-lg border-2 transition">
                                    <svg x-show="isSelected({{ $topic->id }})" class="h-3.5 w-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    </span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-500">Kelas {{ $topic->kelas_level }}</span>
                                </div>
                                <input
                                    type="checkbox"
                                    name="topic_ids[]"
                                    value="{{ $topic->id }}"
                                    :checked="isSelected({{ $topic->id }})"
                                    class="hidden">
                                <div>
                                    <p class="text-sm font-black leading-snug text-slate-800">{{ $topic->title }}</p>
                                    @if($topic->quizzes_count > 0)
                                        <a href="{{ route('guru.bank-soal.index', ['topic_id' => $topic->id]) }}"
                                           @click.stop
                                           class="mt-2 block text-xs font-bold text-emerald-700 hover:text-emerald-900">
                                            Lihat {{ $topic->quizzes_count }} soal disetujui
                                        </a>
                                    @else
                                        <p class="mt-2 text-xs font-semibold text-slate-400">Belum ada soal</p>
                                    @endif
                                </div>
                            </label>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            {{-- Right: Ringkasan --}}
            <div class="lg:col-span-1">
                <div class="sticky top-6 space-y-4 rounded-[2rem] border border-[#E8E1D5] bg-white p-6 shadow-sm">
                    <h3 class="text-xl font-black text-slate-900">Ringkasan</h3>

                    <div class="space-y-3 text-sm">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">Nama kelas</p>
                            <p class="mt-1 truncate font-bold text-slate-400" x-text="classNameLabel"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">Tingkatan</p>
                            <p class="mt-1 font-bold text-slate-400" x-text="kelasLabel"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">Topik terpilih</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <template x-for="title in selectedTopicTitles" :key="title">
                                    <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[10px] font-black text-blue-700" x-text="title"></span>
                                </template>
                                <span x-show="topikTerpilih === 0" class="text-sm font-bold text-slate-400">Belum dipilih</span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-amber-200 bg-[#FFF8EC] p-4">
                        <p class="text-xs font-semibold leading-relaxed text-amber-800">ⓘ &nbsp;Kode gabung siswa dibuat otomatis setelah kelas disimpan.</p>
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-full bg-[#101828] py-3 text-sm font-black text-white transition hover:bg-slate-800">
                        Buat kelas &amp; dapatkan kode
                    </button>

                    <a href="{{ route('guru.classes.index') }}"
                       class="block w-full rounded-full border border-[#E8E1D5] py-3 text-center text-sm font-black text-slate-700 transition hover:bg-slate-50">
                        Batal
                    </a>
                </div>
            </div>

        </div>
    </form>

</div>
@endsection
