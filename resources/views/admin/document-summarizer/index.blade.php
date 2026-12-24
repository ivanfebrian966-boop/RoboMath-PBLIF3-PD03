@extends('layouts.admin')

@section('title', 'Kelola Materi - RoboMath')

@section('content')
<style>
    .kelola-materi-page,
    .kelola-materi-page *,
    .kelola-materi-page button,
    .kelola-materi-page input,
    .kelola-materi-page select,
    .kelola-materi-page textarea {
        font-family: 'Poppins', sans-serif !important;
    }
</style>

<div class="kelola-materi-page space-y-3 sm:space-y-4">

    <header class="rounded-[24px] bg-[#FF9500] px-5 py-4 text-white shadow-[0_8px_20px_rgba(255,149,0,0.24)] sm:px-7 sm:py-4">
        <h1 class="text-xl font-black tracking-tight sm:text-[28px]">Kelola Materi</h1>
        <p class="mt-1.5 max-w-2xl text-xs font-medium leading-relaxed text-orange-50 sm:text-sm">
            Unggah dokumen materi, lalu biarkan AI meringkasnya menjadi paket soal yang siap dipakai siswa.
        </p>
    </header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-[20px] border border-[#F0E7DA] bg-white p-4 shadow-sm">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#FFE9D4] text-[#D94B0A]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-black uppercase tracking-wide text-slate-500">Dokumen diupload</p>
                <p class="text-2xl font-black leading-tight text-slate-900" id="stat-total-summaries">{{ $totalSummaries }}</p>
                <p class="text-xs text-slate-500">Materi terdaftar</p>
            </div>
        </div>

        <div class="flex items-center gap-3 rounded-[20px] border border-[#F0E7DA] bg-white p-4 shadow-sm">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-blue-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-black uppercase tracking-wide text-slate-500">Sedang diproses</p>
                <p class="text-2xl font-black leading-tight text-slate-900">{{ $processingSummariesCount }}</p>
                <p class="text-xs text-slate-500">{{ $processingSummariesCount === 0 ? 'Antrean AI kosong' : 'Dokumen menunggu' }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3 rounded-[20px] border border-[#F0E7DA] bg-white p-4 shadow-sm">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-black uppercase tracking-wide text-slate-500">Paket soal siap</p>
                <p class="text-2xl font-black leading-tight text-slate-900">{{ $readySummariesCount }}</p>
                <p class="text-xs text-slate-500">Siap dikerjakan siswa</p>
            </div>
        </div>
    </div>

    <div class="space-y-3">

        <div class="rounded-[22px] border border-[#F0E7DA] bg-white p-4 shadow-sm sm:p-5">
            <h2 class="mb-4 text-lg font-black text-slate-900">Ubah dokumen jadi soal</h2>

            <form id="summarizer-form" enctype="multipart/form-data" method="POST"
                  action="{{ route('admin.document-summarizer.summarize') }}"
                  data-no-spa>
                @csrf

                <input type="hidden" name="summary_style" value="kuis_latihan">
                <input type="hidden" name="summary_length" id="summary_length" value="5_soal">

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section class="space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#FFE9D4] text-xs font-black text-[#C94A0A]">1</span>
                            <h3 class="text-sm font-black text-slate-800">Pilih sumber materi</h3>
                        </div>

                        <div class="inline-flex rounded-full bg-[#F3EEE5] p-1 text-xs font-black">
                            <button type="button" onclick="setInputMode('file')" id="btn-mode-file"
                                    class="rounded-full border border-transparent bg-white px-4 py-2 text-slate-800 shadow-sm">
                                Unggah file
                            </button>
                            <button type="button" onclick="setInputMode('text')" id="btn-mode-text"
                                    class="rounded-full px-4 py-2 text-slate-500 transition hover:text-slate-800">
                                Tempel teks
                            </button>
                        </div>

                        <div id="mode-file-container" class="space-y-3">
                            <input type="file" id="document_file" name="document_file" accept=".pdf,.docx,.doc,.txt,.md,.csv,.json"
                                   style="display: none !important;">

                            <div id="dropzone" onclick="document.getElementById('document_file').click()"
                                 class="flex min-h-[214px] cursor-pointer flex-col items-center justify-center rounded-[20px] border-2 border-dashed border-[#9AB7FF] bg-[#EEF4FF] p-4 text-center transition hover:bg-[#E5EFFF] sm:p-6">
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#2F6BEA] text-white shadow-sm">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                    </svg>
                                </div>
                                <p class="mt-3 text-sm font-black text-slate-800">Tarik dokumen ke sini</p>
                                <p class="mt-1 text-xs text-slate-500">PDF, DOCX, PPTX • maksimal 10 MB</p>
                                <span class="mt-3 inline-block rounded-full border border-blue-200 bg-white px-5 py-2 text-xs font-black text-[#2F6BEA] transition hover:bg-blue-50">
                                    Pilih dokumen
                                </span>
                            </div>

                            <div id="file-preview-card" class="hidden rounded-2xl border border-[#F0E7DA] bg-[#FAF6EE] p-4 transition-all">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-xl bg-blue-600 font-bold text-white shadow-sm" id="file-ext-badge-container">
                                            <span class="text-[11px] font-bold uppercase tracking-wider" id="file-ext-badge">PDF</span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate text-xs font-bold text-slate-800 sm:text-sm" id="file-name-label">document.pdf</div>
                                            <div class="mt-0.5 text-xs text-slate-500">
                                                <span id="file-size-label">1.2 MB</span>
                                                <span class="mx-1">•</span>
                                                <button type="button" onclick="document.getElementById('document_file').click()" class="font-bold text-blue-600 hover:underline">
                                                    Ganti Berkas
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" onclick="clearSelectedFile()" class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-500" title="Hapus Berkas">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="mode-text-container" class="hidden space-y-2">
                            <div class="relative">
                                <textarea id="direct_text" name="direct_text" rows="8"
                                          placeholder="Salin atau ketik teks materi pembelajaran di sini (minimal 20 karakter)..."
                                          class="w-full resize-y rounded-2xl border border-[#E8DDCB] bg-[#F8F5EE] p-4 text-sm font-medium text-slate-800 transition-all placeholder:text-slate-400 focus:border-[#FF9500] focus:bg-white focus:ring-2 focus:ring-orange-100"
                                          oninput="updateTextCounter(this)"></textarea>
                                <div class="absolute bottom-3 right-3 rounded-md bg-slate-200 px-2 py-0.5 text-[11px] font-bold text-slate-600" id="text-char-count">
                                    0 kata
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#FFE9D4] text-xs font-black text-[#C94A0A]">2</span>
                            <h3 class="text-sm font-black text-slate-800">Atur paket soal</h3>
                        </div>

                        <div class="space-y-1.5">
                            <label for="custom_title" class="block text-xs font-bold text-slate-700">Judul paket soal</label>
                            <input type="text" id="custom_title" name="custom_title" placeholder="Contoh: Hasil Pembelajaran Matematika"
                                   class="w-full rounded-xl border border-[#E8DDCB] bg-[#F8F5EE] px-3 py-2.5 text-sm font-medium text-slate-800 transition placeholder:text-slate-400 focus:border-[#FF9500] focus:bg-white focus:ring-2 focus:ring-orange-100">
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="kelas_level" class="mb-1.5 block text-xs font-bold text-slate-700">Tingkat kelas</label>
                                <select id="kelas_level" name="kelas_level" class="w-full rounded-xl border border-[#E8DDCB] bg-[#F8F5EE] px-3 py-2.5 text-sm font-medium text-slate-800 focus:border-[#FF9500] focus:ring-2 focus:ring-orange-100">
                                    <option value="3">Kelas 3 SD</option>
                                </select>
                            </div>
                            <div>
                                <label for="points" class="mb-1.5 block text-xs font-bold text-slate-700">Poin per soal</label>
                                <div class="relative">
                                    <input type="number" id="points" name="points" value="10" min="1" max="100" placeholder="10"
                                           class="w-full rounded-xl border border-[#E8DDCB] bg-[#F8F5EE] py-2.5 pl-3 pr-14 text-sm font-bold text-slate-800 transition focus:border-[#FF9500] focus:bg-white focus:ring-2 focus:ring-orange-100">
                                    <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500">Poin</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="topic_category" class="mb-1.5 block text-xs font-bold text-slate-700">Topik materi</label>
                            <select id="topic_category" name="topic_category" class="w-full rounded-xl border border-[#E8DDCB] bg-[#F8F5EE] px-3 py-2.5 text-sm font-medium text-slate-800 focus:border-[#FF9500] focus:ring-2 focus:ring-orange-100">
                                @foreach(config('curriculum.chapters', []) as $chapter)
                                    <option value="{{ $chapter['category'] }}">{{ $chapter['title'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="button" id="btn-new-topic" onclick="toggleNewTopicCard()" aria-expanded="false"
                                class="inline-flex items-center gap-2 rounded-full border border-[#F3C27A] bg-[#FFF8EA] px-4 py-2 text-xs font-black text-[#C84B0A] transition hover:bg-[#FFF1D4]">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                            </svg>
                            <span>Topik baru</span>
                        </button>

                        <div id="new-topic-card" class="hidden space-y-3 rounded-[18px] border border-[#F3C27A] bg-[#FFF8EA] p-4">
                            <div class="flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#FF9500] text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                                    </svg>
                                </span>
                                <h4 class="text-xs font-black text-slate-800">Tambah topik baru</h4>
                            </div>

                            <div class="space-y-1.5">
                                <label for="new_topic_title" class="block text-xs font-bold text-slate-700">Nama Topik</label>
                                <input type="text" id="new_topic_title" name="new_topic_title" maxlength="255"
                                       placeholder="Contoh: Pecahan Senilai"
                                       class="w-full rounded-xl border border-[#E8DDCB] bg-white px-3 py-2.5 text-sm font-medium text-slate-800 transition placeholder:text-slate-400 focus:border-[#FF9500] focus:ring-2 focus:ring-orange-100">
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="new_topic_grade" class="mb-1.5 block text-xs font-bold text-slate-700">Kelas</label>
                                    <input type="text" id="new_topic_grade" value="Kelas 3 SD" readonly
                                           class="w-full rounded-xl border border-[#E8DDCB] bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-500">
                                </div>
                                <div class="flex items-end">
                                    <button type="button" onclick="saveNewTopic()"
                                            class="w-full rounded-full bg-slate-900 px-4 py-2.5 text-xs font-black text-white transition hover:bg-slate-700">
                                        Simpan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label for="custom_prompt" class="block text-xs font-bold text-slate-700">
                                Instruksi tambahan untuk AI <span class="font-normal text-slate-500">· opsional</span>
                            </label>
                            <textarea id="custom_prompt" name="custom_prompt" rows="3"
                                      placeholder="Contoh: fokus pada soal cerita"
                                      class="w-full resize-y rounded-xl border border-[#E8DDCB] bg-[#F8F5EE] p-3 text-sm font-medium text-slate-800 transition placeholder:text-slate-400 focus:border-[#FF9500] focus:bg-white focus:ring-2 focus:ring-orange-100"></textarea>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" id="btn-submit-summarize"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#008260] px-6 py-3 text-sm font-black text-white shadow-sm transition hover:bg-[#006F51] active:scale-[0.99] sm:w-auto">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                                </svg>
                                <span>Hasilkan soal sekarang</span>
                            </button>
                        </div>
                    </section>
                </div>
            </form>
        </div>

        <div class="rounded-[22px] border border-[#F0E7DA] bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-black text-slate-900">Riwayat paket soal</h2>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-[11px] font-black text-amber-800">{{ $summaries->total() }} paket</span>
            </div>

            <form action="{{ route('admin.document-summarizer.index') }}" method="GET" class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-[minmax(190px,1.1fr)_minmax(150px,1fr)_minmax(130px,auto)] xl:items-center">
                <label for="summary-search" class="sr-only">Cari materi</label>
                <div class="flex min-w-0 items-center gap-2 rounded-full border border-[#E8DDCB] bg-white px-3.5">
                    <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                        <path d="m20 20-4-4" stroke-linecap="round" stroke-width="1.8" />
                    </svg>
                    <input id="summary-search" type="search" name="q" value="{{ $search }}"
                           placeholder="Cari materi"
                           class="min-w-0 flex-1 border-0 bg-transparent py-2 text-xs text-slate-700 outline-none ring-0 placeholder:text-slate-500 focus:ring-0 sm:text-sm">
                    <button type="submit" class="sr-only">Cari</button>
                </div>

                <label class="flex min-w-0 items-center gap-2 text-xs font-semibold text-slate-500">
                    Topik
                    <select name="category" onchange="this.form.submit()"
                            class="min-w-0 flex-1 rounded-full border border-[#E8DDCB] bg-white px-3 py-2 text-xs font-bold text-slate-700 focus:border-[#FF9500] focus:ring-2 focus:ring-orange-100 sm:text-sm">
                        <option value="all" @selected($categoryFilter === 'all')>Semua topik</option>
                        @foreach(config('curriculum.category_labels', []) as $category => $label)
                            <option value="{{ $category }}" @selected($categoryFilter === $category)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                    Status
                    <select name="status" onchange="this.form.submit()"
                            class="min-w-0 flex-1 rounded-full border border-[#E8DDCB] bg-white px-3 py-2 text-xs font-bold text-slate-700 focus:border-[#FF9500] focus:ring-2 focus:ring-orange-100 sm:text-sm">
                        <option value="all" @selected($statusFilter === 'all')>Semua status</option>
                        <option value="selesai" @selected($statusFilter === 'selesai')>Siap</option>
                        <option value="gagal" @selected($statusFilter === 'gagal')>Gagal</option>
                        <option value="ditolak" @selected($statusFilter === 'ditolak')>Ditolak</option>
                        <option value="proses" @selected($statusFilter === 'proses')>Proses</option>
                    </select>
                </label>
            </form>

            @if($summaries->isEmpty())
                <div class="space-y-2 py-12 text-center text-slate-400">
                    <div class="text-4xl">📂</div>
                    <div class="text-sm font-bold text-slate-600">Belum ada paket soal.</div>
                    <p class="text-xs text-slate-400">Gunakan formulir di atas untuk membuat paket soal pertama Anda.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] table-fixed text-left text-xs xl:min-w-0">
                        <thead>
                            <tr class="border-b border-[#E8DDCB] text-[11px] font-black uppercase tracking-wider text-slate-500">
                                <th class="w-[29%] px-2 py-3">Materi</th>
                                <th class="w-[27%] px-2 py-3">Topik</th>
                                <th class="w-[10%] px-2 py-3">Poin</th>
                                <th class="w-[10%] px-2 py-3">Tanggal</th>
                                <th class="w-[12%] px-2 py-3">Status</th>
                                <th class="w-[12%] px-2 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F5EFE6]">
                            @foreach($summaries as $item)
                                @php
                                    $words = preg_split('/\s+/', trim($item->title));
                                    $initials = strtoupper(substr($words[0] ?? 'X', 0, 1) . substr($words[1] ?? '', 0, 1));
                                    $topic = $item->topics->first();
                                    $topicCategory = $topic?->category;
                                    $topicLabel = $topic?->category_label ?? '—';
                                    $topicColors = [
                                        'urutan' => 'bg-red-50 text-red-700 border-red-200',
                                        'pola' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'percabangan' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                        'pengulangan' => 'bg-blue-50 text-blue-800 border-blue-200',
                                        'dekomposisi' => 'bg-purple-50 text-purple-800 border-purple-200',
                                    ];
                                    $badgeStyle = $topicColors[$topicCategory] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                                    $pointsPerQuestion = $topic?->quizzes->first()?->points ?? 10;
                                @endphp
                                <tr class="transition-colors hover:bg-[#FFFAF1]">
                                    <td class="px-2 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFE9D4] text-xs font-black text-[#B9380A]">
                                                {{ $initials }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="max-w-[200px] text-xs font-black leading-tight text-slate-800" title="{{ $item->title }}">
                                                    {{ $item->title }}
                                                </div>
                                                <p class="mt-0.5 text-[11px] text-slate-500">Kelas {{ $topic?->kelas_level ?? config('curriculum.grade_level', 3) }} SD</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-2 py-3">
                                        <span class="inline-flex max-w-[185px] rounded-full border px-2.5 py-1 text-[11px] font-bold leading-tight {{ $badgeStyle }}">
                                            {{ $topicLabel }}
                                        </span>
                                    </td>
                                    <td class="px-2 py-3">
                                        <span class="inline-flex whitespace-nowrap rounded-xl bg-amber-100 px-2.5 py-1 text-[11px] font-black text-amber-800">+{{ $pointsPerQuestion }} poin</span>
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-3 text-[11px] text-slate-500">
                                        {{ $item->created_at->translatedFormat('d M') }}
                                    </td>
                                    <td class="px-2 py-3">
                                        @if($item->status === 'selesai')
                                            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-black text-emerald-800">Siap</span>
                                        @elseif($item->status === 'ditolak')
                                            <span class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-[11px] font-black text-rose-800" title="{{ $item->error_message }}">Ditolak</span>
                                        @elseif($item->status === 'gagal')
                                            <span class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-[11px] font-black text-rose-800" title="{{ $item->error_message }}">Gagal</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-[11px] font-black text-amber-800">
                                                <span aria-hidden="true">◷</span> Proses
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-2 py-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button" onclick="viewSummaryModal({{ $item->id }})"
                                                    class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-100 text-blue-700 transition hover:bg-blue-200" title="Lihat detail">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>

                                            <form action="{{ route('admin.document-summarizer.destroy', $item->id) }}" method="POST"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus arsip soal ini?');" class="inline m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="flex h-7 w-7 items-center justify-center rounded-full bg-rose-100 text-rose-700 transition hover:bg-rose-200" title="Hapus riwayat">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-2 flex flex-col gap-3 border-t border-[#F0E7DA] pt-3 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>Menampilkan {{ $summaries->firstItem() ?? 0 }}–{{ $summaries->lastItem() ?? 0 }} dari {{ $summaries->total() }} paket</p>
                    @if($summaries->lastPage() > 1)
                        @php
                            $firstVisiblePage = max(1, min($summaries->currentPage() - 1, $summaries->lastPage() - 2));
                            $lastVisiblePage = min($summaries->lastPage(), $firstVisiblePage + 2);
                        @endphp
                        <nav class="flex items-center gap-1" aria-label="Navigasi riwayat paket soal">
                            @if($summaries->onFirstPage())
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#F3EEE5] text-slate-400" aria-disabled="true">‹</span>
                            @else
                                <a href="{{ $summaries->previousPageUrl() }}" class="flex h-7 w-7 items-center justify-center rounded-full border border-[#E8DDCB] bg-white text-slate-600 transition hover:bg-[#FFFAF1]" aria-label="Halaman sebelumnya">‹</a>
                            @endif

                            @foreach($summaries->getUrlRange($firstVisiblePage, $lastVisiblePage) as $page => $url)
                                @if($page === $summaries->currentPage())
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#FF9500] font-black text-white" aria-current="page">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="flex h-7 w-7 items-center justify-center rounded-full border border-[#E8DDCB] bg-white font-bold text-slate-600 transition hover:bg-[#FFFAF1]">{{ $page }}</a>
                                @endif
                            @endforeach

                            @if($summaries->hasMorePages())
                                <a href="{{ $summaries->nextPageUrl() }}" class="flex h-7 w-7 items-center justify-center rounded-full border border-[#E8DDCB] bg-white text-slate-600 transition hover:bg-[#FFFAF1]" aria-label="Halaman berikutnya">›</a>
                            @else
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#F3EEE5] text-slate-400" aria-disabled="true">›</span>
                            @endif
                        </nav>
                    @endif
                </div>
            @endif
        </div>

    </div>

</div>

<!-- ======================================================== -->
<!-- HIDDEN DATA CONTAINERS (Preserves JS functionality) -->
<!-- ======================================================== -->
<div id="result-placeholder" class="hidden"></div>
<div id="result-container" class="hidden">
    <span id="res-badge-type"></span>
    <span id="res-title"></span>
    <span id="res-date"></span>
    <span id="res-provider"></span>
    <span id="res-compression"></span>
    <span id="res-words-original"></span>
    <span id="res-words-summary"></span>
    <div id="res-markdown-body"></div>
    <div id="res-key-points-box"><ul id="res-key-points-list"></ul></div>
</div>

<!-- ======================================================== -->
<!-- LOADING MODAL OVERLAY -->
<!-- ======================================================== -->
<div id="result-loading" class="fixed inset-0 z-[80] hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="w-full max-w-sm sm:max-w-md bg-white rounded-3xl p-6 sm:p-7 shadow-2xl border border-slate-100 text-center space-y-4 font-poppins">
        <div class="relative w-20 h-20 sm:w-24 sm:h-24 mx-auto">
            <div id="loading-ring-progress" class="absolute inset-0 rounded-full" style="background: conic-gradient(#2563EB 0deg, #F1F5F9 0deg);"></div>
            <div class="absolute inset-1 rounded-full bg-white"></div>
            <div class="absolute inset-0 flex items-center justify-center">
                <svg class="w-10 h-10 sm:w-12 sm:h-12" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                    <path d="M40 11v10" stroke="#17182F" stroke-width="5" stroke-linecap="round"/>
                    <circle cx="40" cy="10" r="6" fill="#EF342B"/>
                    <rect x="16" y="22" width="48" height="42" rx="15" fill="#2563EB" stroke="#17182F" stroke-width="5"/>
                    <circle cx="31" cy="41" r="5" fill="white"/>
                    <circle cx="49" cy="41" r="5" fill="white"/>
                    <path d="M31 54h18" stroke="white" stroke-width="5" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
        <div class="space-y-2">
            <h3 class="text-base sm:text-lg font-black text-[#17182F] tracking-tight" id="loading-stage-text">Mengekstrak materi dokumen...</h3>
            <p class="text-xs sm:text-sm text-slate-500 font-medium leading-relaxed" id="loading-detail-text">
                <span id="loading-speed-text">Mengukur kecepatan pemrosesan…</span>
            </p>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border border-[#FFDE67] bg-[#FFFBEB] text-[11px] sm:text-xs text-amber-900 font-semibold">
                <span>⏱️</span>
                <span>Progres nyata • </span>
                <span id="loading-elapsed-time" role="timer" aria-live="off">00:00</span>
                <span>berlalu</span>
            </div>
        </div>
        <div class="space-y-2 pt-1 max-w-xs mx-auto">
            <div
                class="w-full bg-slate-100 h-2 sm:h-2.5 rounded-full overflow-hidden"
                role="progressbar"
                aria-label="Kemajuan pemrosesan dokumen"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="0"
            >
                <div id="loading-progress-bar" class="bg-[#2563EB] h-full w-0 rounded-full transition-all duration-300"></div>
            </div>
            <div class="flex items-center justify-between gap-3 text-xs font-bold text-slate-500">
                <span id="loading-progress-label">Menyiapkan dokumen</span>
                <span><span id="loading-progress-percent">0%</span> diproses</span>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL POPUP: LIHAT DETAIL RINGKASAN LENGKAP (Riwayat) -->
<!-- ======================================================== -->
<div id="summary-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-3xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden">
        
        <!-- Modal Top Bar -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div class="min-w-0 pr-4">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-blue-100 text-blue-800 uppercase" id="modal-badge-style">
                    Soal & Kuis Latihan
                </span>
                <h3 class="text-base sm:text-lg font-black text-slate-900 truncate mt-1" id="modal-title">Judul Dokumen</h3>
                <p class="text-xs text-slate-400 font-medium" id="modal-meta">Berkas: - • Dibuat: -</p>
            </div>

            <button type="button" onclick="closeSummaryModal()" class="w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-400 hover:text-slate-800 flex items-center justify-center transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Modal Body Content -->
        <div class="p-5 sm:p-6 overflow-y-auto flex-1 space-y-5">
            <div id="modal-markdown-body" class="prose prose-blue max-w-none text-slate-700 text-sm leading-relaxed"></div>

            <div id="modal-key-points-box" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 space-y-2">
                <div class="text-xs font-black text-amber-900 uppercase tracking-wider">Poin Kunci Utama</div>
                <ul class="text-xs font-medium text-slate-700 space-y-1.5 list-disc pl-4" id="modal-key-points-list"></ul>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
            <button type="button" onclick="copyModalContent()" class="px-4 py-2 rounded-full text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                <span>Salin Teks Ringkasan</span>
            </button>

            <button type="button" onclick="closeSummaryModal()" class="px-5 py-2 rounded-full text-xs font-bold bg-[#2563EB] text-white hover:bg-blue-700 shadow-sm">
                Tutup
            </button>
        </div>

    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL POPUP BESAR: HASIL SOAL AI (Setelah Generate) -->
<!-- ======================================================== -->
<div id="result-popup-modal" class="fixed inset-0 z-[60] hidden bg-slate-900/60 backdrop-blur-sm">
    <div class="flex items-stretch justify-center min-h-screen p-0 sm:p-4">
        <div class="bg-[#FAF6EF] rounded-none sm:rounded-[30px] w-full max-w-5xl flex flex-col shadow-2xl overflow-hidden" style="max-height: 100vh;">

            <!-- Popup Header Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 sm:px-7 py-4 bg-white border-b border-[#E9E0D4] flex-shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7.5L19.25 8.5v11.75H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Zm7.5 0V8.5h4.75M9 13h6m-6 3.5h6"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-xl font-black text-slate-900 truncate" id="popup-res-title">Paket Soal AI</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5 truncate">
                            <span id="popup-res-badge-type"></span> · <span id="popup-res-provider"></span> · <span id="popup-res-date"></span>
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                    <!-- Action buttons in header -->
                    <button type="button" onclick="openPublishModal()" title="Ajukan soal ke Review AI"
                            class="flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-black bg-slate-900 hover:bg-slate-700 text-white shadow-sm transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <span>Ajukan ke Review AI</span>
                    </button>
                    <button type="button" onclick="copySummaryText()" title="Salin Semua"
                            class="p-2 rounded-full border border-[#E9E0D4] hover:bg-slate-50 text-slate-700 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    </button>
                    <button type="button" onclick="downloadCurrentSummary()" title="Unduh .MD"
                            class="p-2 rounded-full border border-[#E9E0D4] hover:bg-slate-50 text-slate-700 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </button>
                    <button type="button" onclick="closeResultPopup()"
                            class="w-10 h-10 rounded-full border border-[#E9E0D4] bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center font-black text-base transition-all" aria-label="Tutup">&times;</button>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 px-5 sm:px-7 py-4 flex-shrink-0">
                <div class="rounded-2xl bg-white border border-[#E9E0D4] p-3.5">
                    <span class="block text-[11px] text-slate-500 font-black uppercase tracking-wider">Kata sumber</span>
                    <span class="block text-lg font-black text-slate-900 mt-0.5" id="popup-res-words-original">—</span>
                </div>
                <div class="rounded-2xl bg-white border border-[#E9E0D4] p-3.5">
                    <span class="block text-[11px] text-slate-500 font-black uppercase tracking-wider">Panjang soal</span>
                    <span class="block text-lg font-black text-slate-900 mt-0.5" id="popup-res-words-summary">—</span>
                </div>
                <div class="rounded-2xl bg-[#FFF3D9] border border-amber-100 p-3.5">
                    <span class="block text-[11px] text-amber-800 font-black uppercase tracking-wider">Jumlah soal</span>
                    <span class="block text-lg font-black text-amber-800 mt-0.5" id="popup-res-question-count">—</span>
                </div>
                <div class="rounded-2xl bg-[#FFFBEB] border border-[#FFDE67] p-3.5">
                    <span class="block text-xs font-black text-slate-900">Perlu ditinjau guru</span>
                    <span class="block text-[11px] text-amber-950 font-semibold mt-1 leading-relaxed">Tinjau dan setujui soal sebelum dipakai siswa.</span>
                </div>
            </div>

            <!-- Main Body: Questions Scroll Area -->
            <div class="flex-1 overflow-y-auto px-5 sm:px-7 pb-5 space-y-3" id="popup-res-markdown-body" style="scroll-behavior: smooth;">
                <!-- Dynamic question cards rendered here -->
            </div>

            <!-- Footer -->
            <div class="px-5 sm:px-7 py-3 border-t border-[#E9E0D4] bg-[#FAF6EF] flex items-center justify-between gap-3 flex-shrink-0">
                <p class="text-xs text-slate-500 font-medium">Dibuat oleh RoboMath AI</p>
                <button type="button" onclick="closeResultPopup()"
                        class="px-5 py-2 rounded-full text-xs font-bold bg-white border border-[#E9E0D4] text-slate-900 hover:bg-slate-50 shadow-sm transition-all">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: PUBLISH SOAL KE REVIEW AI -->
<!-- ============================================================ -->
<div id="publish-modal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-3 sm:p-4 overflow-y-auto bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-[#FAF6EF] rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4 relative my-auto">
        <!-- Modal Header -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="text-lg sm:text-xl font-black tracking-tight text-[#17182F]">Ajukan soal ke Review AI</h3>
            </div>
            <button type="button" onclick="closePublishModal()" aria-label="Tutup" class="w-8 h-8 rounded-full bg-white border border-[#E9E0D4] hover:bg-slate-100 text-slate-700 flex items-center justify-center font-black text-lg transition-all">&times;</button>
        </div>

        <!-- Info Card -->
        <div class="p-3 sm:p-3.5 rounded-2xl bg-[#DBEAFE] text-xs sm:text-sm font-medium text-blue-900 leading-relaxed">
            Soal disimpan dengan status <strong>“Menunggu tinjauan”</strong> di halaman Review AI sebelum dikerjakan siswa.
        </div>

        <!-- Preview -->
        <div id="publish-preview" class="hidden flex p-3 rounded-2xl bg-[#ECFDF5] border border-emerald-300 text-xs sm:text-sm font-black text-slate-900 items-center gap-2.5">
            <svg class="w-5 h-5 text-emerald-700 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 12.75 2.25 2.25L15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            <span id="publish-preview-text"></span>
        </div>

        <!-- Form Fields -->
        <div class="space-y-3.5">
            <!-- Pilih Topik -->
            <div>
                <label class="block text-[11px] sm:text-xs font-black text-slate-600 mb-1.5 uppercase tracking-wider">Topik tujuan <span class="text-[#EF342B]">*</span></label>
                <select id="publish-topic-id" aria-describedby="publish-topic-help" @disabled($topics->isEmpty()) class="w-full px-3.5 py-2.5 rounded-xl border border-[#E9E0D4] focus:border-[#2563EB] bg-white font-bold text-slate-800 text-xs sm:text-sm outline-none transition-all disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500">
                    <option value="">{{ $topics->isEmpty() ? 'Belum ada topik tersedia' : 'Pilih topik' }}</option>
                    @foreach($topics as $topic)
                        <option value="{{ $topic->id }}">{{ $topic->title }} (Kelas {{ $topic->kelas_level }})</option>
                    @endforeach
                </select>
                <p id="publish-topic-help" class="mt-1.5 text-[11px] font-medium text-slate-500">
                    @if($topics->isEmpty())
                        Topik matematika Kelas {{ config('curriculum.grade_level', 3) }} belum tersedia. Jalankan seeder kurikulum untuk menambahkannya.
                    @else
                        Pilih bab matematika tujuan untuk soal yang diajukan.
                    @endif
                </p>
            </div>

            <!-- Format Soal -->
            <div>
                <label class="block text-[11px] sm:text-xs font-black text-slate-600 mb-1.5 uppercase tracking-wider">Format soal</label>
                <div class="rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2.5 text-xs sm:text-sm font-black text-blue-900">
                    Pilihan Ganda (A-D)
                </div>
            </div>

            <!-- Tingkat Kesulitan -->
            <div>
                <label class="block text-[11px] sm:text-xs font-black text-slate-600 mb-1.5 uppercase tracking-wider">Tingkat kesulitan</label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-[#E8E1D5] bg-white text-xs font-black text-[#17182F] cursor-pointer transition-all has-[:checked]:border-emerald-300 has-[:checked]:bg-[#CFFAE9] has-[:checked]:text-emerald-950">
                        <input type="radio" name="publish-difficulty" value="mudah" class="sr-only" checked> Mudah
                    </label>
                    <label class="flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-[#E8E1D5] bg-white text-xs font-black text-[#17182F] cursor-pointer transition-all has-[:checked]:border-amber-300 has-[:checked]:bg-amber-100">
                        <input type="radio" name="publish-difficulty" value="sedang" class="sr-only"> Sedang
                    </label>
                    <label class="flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-[#E8E1D5] bg-white text-xs font-black text-[#17182F] cursor-pointer transition-all has-[:checked]:border-rose-300 has-[:checked]:bg-rose-100">
                        <input type="radio" name="publish-difficulty" value="sulit" class="sr-only"> Sulit
                    </label>
                </div>
            </div>

            <!-- Poin per Soal -->
            <div>
                <label class="block text-[11px] sm:text-xs font-black text-slate-600 mb-1.5 uppercase tracking-wider">Poin per soal</label>
                <div class="flex items-center gap-3">
                    <input type="range" id="publish-points" min="5" max="50" step="5" value="10"
                           oninput="document.getElementById('publish-points-label').textContent = this.value"
                           class="flex-1 accent-[#2563EB]">
                    <span class="w-20 shrink-0 text-center font-black text-amber-800 text-xs sm:text-sm bg-[#FEF3C7] px-3 py-1.5 rounded-xl">
                        <span id="publish-points-label">10</span> Poin
                    </span>
                </div>
            </div>
        </div>

        <!-- Modal Actions -->
        <div class="flex flex-col-reverse sm:flex-row items-center gap-2.5 pt-1">
            <button type="button" onclick="closePublishModal()" class="flex-1 w-full px-4 py-2.5 rounded-full bg-white border border-[#E9E0D4] hover:bg-slate-100 text-slate-800 font-black text-xs sm:text-sm transition-all">
                Batal
            </button>
            <button type="button" onclick="submitPublishToStudents()" id="btn-publish-confirm"
                    @disabled($topics->isEmpty())
                    class="flex-1 w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-slate-900 hover:bg-slate-700 text-white font-black text-xs sm:text-sm shadow-sm transition-all disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:bg-slate-300">
                <span>Ajukan ke Review AI</span>
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify/dist/purify.min.js"></script>
<script>
    function initSummarizerPage() {
        console.log('🤖 initSummarizerPage() executed');

        if (typeof window._summarizerState === 'undefined') {
            window._summarizerState = {
                inputMode: 'file',
                activeSummaryMarkdown: '',
                activeSummaryTitle: '',
                activeReviewUrl: null,
                modalMarkdownCache: '',
            };
        }
        const state = window._summarizerState;

        // Switch Input Mode between Upload File and Paste Text
        window.setInputMode = function(mode) {
            state.inputMode = mode;
            const fileContainer = document.getElementById('mode-file-container');
            const textContainer = document.getElementById('mode-text-container');
            const btnFile = document.getElementById('btn-mode-file');
            const btnText = document.getElementById('btn-mode-text');

            if (mode === 'file') {
                if (fileContainer) fileContainer.classList.remove('hidden');
                if (textContainer) textContainer.classList.add('hidden');
                if (btnFile) btnFile.className = 'px-4 py-1.5 rounded-full transition-all bg-white text-slate-800 border border-slate-200 shadow-sm font-bold';
                if (btnText) btnText.className = 'px-4 py-1.5 rounded-full transition-all text-slate-500 hover:text-slate-800 font-medium';
            } else {
                if (fileContainer) fileContainer.classList.add('hidden');
                if (textContainer) textContainer.classList.remove('hidden');
                if (btnText) btnText.className = 'px-4 py-1.5 rounded-full transition-all bg-white text-slate-800 border border-slate-200 shadow-sm font-bold';
                if (btnFile) btnFile.className = 'px-4 py-1.5 rounded-full transition-all text-slate-500 hover:text-slate-800 font-medium';
            }
        };

        // Handle File Selection
        window.handleFileSelected = function(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];
            displaySelectedFile(file);
        };

        // Display Selected File Details
        window.displaySelectedFile = function(file) {
            if (!file) return;
            const ext = file.name.split('.').pop().toUpperCase();
            const sizeFormatted = formatFileSize(file.size);

            const badgeText = document.getElementById('file-ext-badge');
            const nameLabel = document.getElementById('file-name-label');
            const sizeLabel = document.getElementById('file-size-label');
            const dropzone = document.getElementById('dropzone');
            const previewCard = document.getElementById('file-preview-card');

            if (badgeText) badgeText.textContent = ext;
            if (nameLabel) nameLabel.textContent = file.name;
            if (sizeLabel) sizeLabel.textContent = sizeFormatted;

            if (dropzone) {
                dropzone.style.display = 'none';
                dropzone.classList.add('hidden');
            }
            if (previewCard) {
                previewCard.style.display = 'block';
                previewCard.classList.remove('hidden');
            }

            // Auto-fill custom title if empty
            const titleInput = document.getElementById('custom_title');
            if (titleInput && !titleInput.value) {
                const rawName = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
                titleInput.value = rawName.replace(/[-_]/g, ' ');
            }
        };

        // Clear Selected File
        window.clearSelectedFile = function() {
            const input = document.getElementById('document_file');
            if (input) input.value = '';
            const dropzone = document.getElementById('dropzone');
            const previewCard = document.getElementById('file-preview-card');
            if (dropzone) {
                dropzone.style.display = 'block';
                dropzone.classList.remove('hidden');
            }
            if (previewCard) {
                previewCard.style.display = 'none';
                previewCard.classList.add('hidden');
            }
        };

        // Live Word Counter
        window.updateTextCounter = function(textarea) {
            const text = textarea.value.trim();
            const words = text ? text.split(/\s+/).length : 0;
            const counterElem = document.getElementById('text-char-count');
            if (counterElem) counterElem.textContent = `${words} kata`;
        };

        window.toggleNewTopicCard = function() {
            const card = document.getElementById('new-topic-card');
            const button = document.getElementById('btn-new-topic');
            if (!card || !button) return;

            const isHidden = card.classList.toggle('hidden');
            button.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
            if (!isHidden) {
                document.getElementById('new_topic_title')?.focus();
            }
        };

        window.saveNewTopic = function() {
            const input = document.getElementById('new_topic_title');
            const button = document.getElementById('btn-new-topic');
            const card = document.getElementById('new-topic-card');
            const title = input?.value.trim() ?? '';

            if (!title) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Nama Topik Belum Diisi',
                    text: 'Silakan isi nama topik baru terlebih dahulu.',
                    confirmButtonColor: '#2563EB'
                });
                input?.focus();
                return;
            }

            if (button) {
                button.querySelector('span').textContent = title;
                button.setAttribute('aria-expanded', 'false');
            }
            card?.classList.add('hidden');
        };

        function formatFileSize(bytes) {
            if (!bytes || bytes <= 0) return '0 B';
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
            if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return bytes + ' B';
        }

        function cleanLatexInJs(text) {
            if (!text) return '';
            return text
                .replace(/\\?frac\s*\{([^{}]+)\}\s*\{([^{}]+)\}/gi, '$1/$2')
                .replace(/\\times/gi, 'x')
                .replace(/\\div/gi, ':')
                .replace(/\$([^\$]+)\$/g, '$1')
                .replace(/\$/g, '')
                .replace(/\\/g, '');
        }

        // Markdown / Question Parser
        function parseMarkdownToHtml(markdownText) {
            if (!markdownText) return '';

            let cleaned = cleanLatexInJs(markdownText.replace(/^(?:Sebagai\s+Asisten|Tentu|Halo|Berikut\s+adalah|Saya\s+telah|Baiklah|Berikut\s+ini).*?(?=(##|###|📝|Soal\s+1))/is, '').trim());

            try {
                const questionRegex = /###\s*(?:📝|🌟)?\s*Soal\s*(\d+)[\s\S]*?(?=(?:###\s*(?:📝|🌟)?\s*Soal\s*\d+|###\s*📌|$))/gi;
                const matches = [...cleaned.matchAll(questionRegex)];

                if (matches.length > 0) {
                    let finalHtml = '';

                    const headerMatch = cleaned.match(/^##\s*(.+)$/m);
                    if (headerMatch) {
                        const cleanTitle = headerMatch[1].replace(/[*#]/g, '').trim();
                        finalHtml += `
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#CFFAE9] mb-3">
                                <div>
                                    <h2 class="text-base sm:text-lg font-black text-emerald-950">${cleanTitle}</h2>
                                    <p class="text-xs font-semibold text-emerald-800 mt-0.5">Dibuat dari “${state.activeSummaryTitle || 'dokumen materi'}”.</p>
                                </div>
                            </div>
                        `;
                    }

                    matches.forEach((m, idx) => {
                        const block = m[0];
                        const numMatch = block.match(/###\s*(?:📝|🌟)?\s*Soal\s*(\d+)/i);
                        const qNum = numMatch ? numMatch[1] : (idx + 1);

                        const options = [];
                        const lines = block.split('\n');
                        lines.forEach(line => {
                            const trimmed = line.trim();
                            if (!trimmed.startsWith('>') && !trimmed.startsWith('###') && !trimmed.includes('Kunci Jawaban') && !trimmed.includes('Pembahasan')) {
                                const optLineMatch = trimmed.match(/^(?:[-*]\s*)?([A-D])[\.\)]\s+(.+)$/i);
                                if (optLineMatch) {
                                    const letter = optLineMatch[1].toUpperCase();
                                    const optText = optLineMatch[2].replace(/[*_]/g, '').trim();
                                    if (optText && !options.some(o => o.letter === letter)) {
                                        options.push({ letter, text: optText });
                                    }
                                }
                            }
                        });

                        const isMultipleChoice = options.length >= 2;

                        const bodyLines = [];
                        for (const line of lines) {
                            const trimmed = line.trim();
                            if (/^###\s*(?:📝|🌟)?\s*Soal/i.test(trimmed)) continue;
                            // Baris metadata soal (mis. "> **📝 Tipe:** Essay") bukan bagian pertanyaan.
                            if (/^>\s*\*{0,2}\s*(?:📝\s*)?Tipe\s*\*{0,2}\s*:/i.test(trimmed)) continue;
                            if (/^>\s*⚠️/.test(trimmed)) continue;
                            if (trimmed.startsWith('>') || /^(?:[-*]\s*)?[A-D][\.\)]\s+/i.test(trimmed) || /^(?:🔑|💡|\*\*🔑|\*\*💡)/i.test(trimmed)) break;
                            if (trimmed) bodyLines.push(trimmed);
                        }
                        const questionBody = bodyLines.join(' ').replace(/[*_#]/g, '').trim();

                        let keyAnswer = '';
                        let explanation = '';
                        const keyMatch = block.match(/(?:🔑\s*Kunci\s*Jawaban|Kunci\s*Jawaban)\s*:\s*\*?\*?\s*([^\n]+)/i);
                        if (keyMatch) keyAnswer = keyMatch[1].replace(/[*_>]/g, '').trim();

                        const expMatch = block.match(/(?:💡\s*Pembahasan(?:\s*Seru|\s*&\s*Langkah)?|Pembahasan(?:\s*&\s*Langkah)?)\s*:\s*\*?\*?\s*([^\n\r#]+)/i);
                        if (expMatch) explanation = expMatch[1].replace(/[*_>]/g, '').trim();

                        let optionsHtml = '';
                        if (isMultipleChoice) {
                            optionsHtml = `
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                    ${options.map(opt => `
                                        <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-white border-2 border-[#E9E0D4] text-xs font-semibold text-slate-700 min-w-0 overflow-hidden">
                                            <span class="w-5 h-5 rounded-full bg-[#F2EDE4] text-slate-800 flex items-center justify-center font-black text-[11px] flex-shrink-0">
                                                ${opt.letter}
                                            </span>
                                            <span class="leading-relaxed min-w-0 break-words" style="overflow-wrap: anywhere;">${opt.text}</span>
                                        </div>
                                    `).join('')}
                                </div>
                            `;
                        }

                        let answerBoxHtml = '';
                        if (keyAnswer || explanation) {
                            answerBoxHtml = `
                                <div class="mt-1 p-3 rounded-2xl bg-[#ECFDF5] border border-emerald-300 text-slate-800 space-y-1 overflow-hidden">
                                    ${keyAnswer ? `
                                        <div class="text-xs leading-relaxed break-words" style="overflow-wrap: anywhere;">
                                            <strong>Kunci jawaban:</strong> ${keyAnswer}
                                        </div>
                                    ` : ''}
                                    ${explanation ? `
                                        <div class="text-xs leading-relaxed break-words" style="overflow-wrap: anywhere;">
                                            <strong>Pembahasan:</strong> ${explanation}
                                        </div>
                                    ` : ''}
                                </div>
                            `;
                        }

                        finalHtml += `
                            <div class="bg-white rounded-3xl p-4 sm:p-5 border border-[#E9E0D4] shadow-[0_8px_24px_rgba(15,23,42,0.05)] space-y-3 overflow-hidden">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-black bg-[#FFE4E1] text-[#C92A20]">
                                        Soal ${qNum}
                                    </span>
                                    <span class="text-[11px] font-black ${isMultipleChoice ? 'text-blue-800' : 'text-slate-700'} bg-slate-100 px-2.5 py-1 rounded-full">
                                        ${isMultipleChoice ? 'Pilihan ganda' : 'Essay / uraian'}
                                    </span>
                                </div>

                                <div class="text-sm font-black text-slate-900 leading-relaxed break-words" style="overflow-wrap: anywhere;">
                                    ${questionBody || 'Pertanyaan materi latihan'}
                                </div>

                                ${optionsHtml}
                                ${answerBoxHtml}
                            </div>
                        `;
                    });

                    if (typeof DOMPurify !== 'undefined') {
                        finalHtml = DOMPurify.sanitize(finalHtml);
                    }
                    return finalHtml;
                }
            } catch (err) {
                console.warn('Custom parser fallback error:', err);
            }

            if (typeof marked !== 'undefined' && typeof marked.parse === 'function') {
                try {
                    let parsedHtml = marked.parse(cleaned);
                    if (typeof DOMPurify !== 'undefined') parsedHtml = DOMPurify.sanitize(parsedHtml);
                    return parsedHtml;
                } catch (e) {
                    console.warn(e);
                }
            }

            return `<p class="my-2 leading-relaxed">${cleaned.replace(/\n/g, '<br>')}</p>`;
        }

        // Initialize Dropzone Events
        function initDropzoneEvents() {
            const dropzone = document.getElementById('dropzone');
            const fileInput = document.getElementById('document_file');

            if (fileInput) {
                fileInput.removeEventListener('change', window._fileInputHandler);
                window._fileInputHandler = function() { handleFileSelected(this); };
                fileInput.addEventListener('change', window._fileInputHandler);
            }

            if (dropzone && fileInput) {
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    dropzone.addEventListener(eventName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }, false);
                });

                ['dragenter', 'dragover'].forEach(eventName => {
                    dropzone.addEventListener(eventName, function() {
                        dropzone.classList.add('border-blue-500', 'bg-blue-50/30');
                    }, false);
                });

                ['dragleave', 'dragend', 'drop'].forEach(eventName => {
                    dropzone.addEventListener(eventName, function() {
                        dropzone.classList.remove('border-blue-500', 'bg-blue-50/30');
                    }, false);
                });

                dropzone.addEventListener('drop', function(e) {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    if (files && files.length > 0) {
                        fileInput.files = files;
                        displaySelectedFile(files[0]);
                    }
                }, false);
            }
        }

        initDropzoneEvents();

        // Form Submit
        const formElement = document.getElementById('summarizer-form');
        if (formElement && !formElement.dataset.listenerAttached) {
            formElement.dataset.listenerAttached = '1';

            formElement.addEventListener('submit', async function(e) {
                e.preventDefault();
                e.stopPropagation();

                const fileInput = document.getElementById('document_file');
                const textInput = document.getElementById('direct_text');

                if (state.inputMode === 'file' && (!fileInput || !fileInput.files || !fileInput.files[0])) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Berkas Belum Dipilih',
                        text: 'Silakan pilih atau seret berkas dokumen (PDF, DOCX, TXT) terlebih dahulu!',
                        confirmButtonColor: '#2563EB'
                    });
                    return;
                }

                if (state.inputMode === 'text' && (!textInput || !textInput.value || textInput.value.trim().length < 10)) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Teks Terlalu Singkat',
                        text: 'Silakan masukkan teks materi minimal 10 karakter agar AI dapat menganalisisnya!',
                        confirmButtonColor: '#2563EB'
                    });
                    return;
                }

                showLoadingState(true);

                const formData = new FormData(formElement);
                if (state.inputMode === 'file') {
                    formData.delete('direct_text');
                    if (fileInput && fileInput.files[0]) {
                        formData.set('document_file', fileInput.files[0]);
                    }
                } else {
                    formData.delete('document_file');
                }

                try {
                    const controller = new AbortController();
                    const fetchTimeout = setTimeout(() => controller.abort(), 250000);

                    const response = await fetch("{{ route('admin.document-summarizer.summarize') }}", {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": "{{ csrf_token() }}",
                            "Accept": "application/x-ndjson",
                            "X-Stream-Progress": "1"
                        },
                        body: formData,
                        signal: controller.signal
                    });
                    clearTimeout(fetchTimeout);

                    const contentType = (response.headers.get("content-type") || "").toLowerCase();
                    let data = null;

                    if (contentType.includes("application/x-ndjson") && response.body) {
                        const reader = response.body.getReader();
                        const decoder = new TextDecoder();
                        let buffer = "";
                        let streamError = null;

                        const handleLine = (line) => {
                            const trimmed = line.trim();
                            if (!trimmed) return;
                            let event;
                            try {
                                event = JSON.parse(trimmed);
                            } catch (parseError) {
                                return;
                            }
                            if (!event || typeof event !== 'object') return;
                            if (event.type === 'progress') {
                                updateLoadingProgress(event);
                            } else if (event.type === 'result') {
                                data = event.result || null;
                            } else if (event.type === 'error') {
                                streamError = event;
                            }
                        };

                        while (true) {
                            const { value, done } = await reader.read();
                            if (done) break;
                            buffer += decoder.decode(value, { stream: true });
                            let newlineIndex;
                            while ((newlineIndex = buffer.indexOf("\n")) !== -1) {
                                handleLine(buffer.slice(0, newlineIndex));
                                buffer = buffer.slice(newlineIndex + 1);
                            }
                        }
                        buffer += decoder.decode();
                        if (buffer.trim()) handleLine(buffer);

                        if (streamError) {
                            handleSummarizeFailure(streamError.payload || { message: streamError.error || 'Dokumen gagal diproses.' });
                            return;
                        }
                        if (!response.ok || !data || !data.success) {
                            handleSummarizeFailure(data || { message: 'Respons pemrosesan dokumen tidak lengkap.' });
                            return;
                        }
                    } else {
                        data = await response.json();
                        if (!response.ok || !data.success) {
                            handleSummarizeFailure(data);
                            return;
                        }
                    }

                    updateLoadingProgress({
                        percent: 100,
                        phase: 'done',
                        stage: 'Selesai',
                        label: 'Paket soal siap digunakan!',
                        eta_seconds: 0
                    });
                    renderSummaryResult(data);

                    Swal.fire({
                        icon: 'success',
                        title: 'Paket Soal Berhasil Dibuat!',
                        text: `${data.quiz_count} soal untuk topik "${data.topic_title}" tersimpan dan menunggu persetujuan admin.`,
                        confirmButtonText: 'Tinjau hasil AI',
                        showCancelButton: true,
                        cancelButtonText: 'Tetap di sini',
                        confirmButtonColor: '#2563EB'
                    }).then((result) => {
                        if (result.isConfirmed && data.review_url) {
                            window.location.href = data.review_url;
                        }
                    });

                } catch (error) {
                    console.error(error);
                    const isTimeout = error.name === 'AbortError';
                    const isRejected = Boolean(error.isRejected);
                    Swal.fire({
                        icon: isRejected ? 'warning' : 'error',
                        title: isTimeout
                            ? 'Waktu Habis (Timeout)'
                            : (isRejected ? 'Bukan Materi Matematika SD' : 'Gagal Membuat Soal'),
                        text: isTimeout
                            ? 'Model AI terlalu lama merespons. Pastikan server AI aktif, lalu coba lagi.'
                            : (error.message || 'Terjadi gangguan koneksi pada server AI.'),
                        confirmButtonColor: '#2563EB'
                    });
                } finally {
                    showLoadingState(false);
                }
            });
        }

        function handleSummarizeFailure(data) {
            if (data && data.rejected) {
                let detailHtml = `<p class="text-sm text-slate-700 leading-relaxed mb-4">${data.message || data.reason}</p>`;
                if (data.suggested_materials && data.suggested_materials.length > 0) {
                    detailHtml += `<div class="text-left text-xs bg-amber-50 p-3.5 rounded-2xl border border-amber-200 text-amber-900">
                        <strong class="block mb-1.5 font-bold text-amber-950">💡 Contoh materi yang sesuai dataset kurikulum matematika SD:</strong>
                        <ul class="list-disc space-y-1 pl-4">
                            ${data.suggested_materials.map(m => `<li>${m}</li>`).join('')}
                        </ul>
                    </div>`;
                }
                Swal.fire({
                    icon: 'warning',
                    title: 'Dokumen Ditolak AI',
                    html: detailHtml,
                    confirmButtonText: 'Pahami & Unggah Materi Baru',
                    confirmButtonColor: '#EF4444'
                });
                return;
            }

            let errorMsg = (data && data.message) || 'Terjadi kesalahan saat memproses ringkasan dokumen.';
            if (data && data.errors) {
                const validationMessages = Object.values(data.errors).flat();
                if (validationMessages.length > 0) errorMsg = validationMessages.join('\n');
            }
            const err = new Error(errorMsg);
            err.isRejected = Boolean(data && data.rejected);
            throw err;
        }

        function formatLoadingNumber(value) {
            return Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 });
        }

        function formatLoadingEta(seconds) {
            if (!Number.isFinite(seconds)) return '';
            const rounded = Math.max(0, Math.round(seconds));
            if (rounded < 1) return 'kurang dari 1 dtk';
            if (rounded < 60) return `±${rounded} dtk`;
            const minutes = Math.floor(rounded / 60);
            const rest = rounded % 60;
            return `±${minutes} mnt ${rest} dtk`;
        }

        function getLiveLoadingEta() {
            if (state.loadingEtaSeconds !== null && state.loadingEtaReceivedAt) {
                const elapsedSinceEvent = (Date.now() - state.loadingEtaReceivedAt) / 1000;
                return Math.max(0, state.loadingEtaSeconds - elapsedSinceEvent);
            }
            if (state.loadingProgress > 1 && state.loadingStartedAt) {
                const elapsedSeconds = (Date.now() - state.loadingStartedAt) / 1000;
                return Math.max(0, elapsedSeconds * (100 - state.loadingProgress) / state.loadingProgress);
            }
            return null;
        }

        function applyLoadingView() {
            const progressBar = document.getElementById('loading-progress-bar');
            const progressPercent = document.getElementById('loading-progress-percent');
            const progressLabel = document.getElementById('loading-progress-label');
            const progressRing = document.getElementById('loading-ring-progress');
            const progressTrack = progressBar?.parentElement;
            const elapsedTime = document.getElementById('loading-elapsed-time');
            const stageText = document.getElementById('loading-stage-text');
            const speedText = document.getElementById('loading-speed-text');

            const progress = Math.max(0, Math.min(100, Number(state.loadingProgress) || 0));
            const roundedProgress = Math.round(progress);
            const degrees = progress * 3.6;
            const elapsed = state.loadingStartedAt ? Math.max(0, Date.now() - state.loadingStartedAt) : 0;
            const elapsedSeconds = Math.floor(elapsed / 1000);
            const minutes = String(Math.floor(elapsedSeconds / 60)).padStart(2, '0');
            const seconds = String(elapsedSeconds % 60).padStart(2, '0');

            if (stageText) stageText.textContent = state.loadingLabel || 'Mengekstrak materi dokumen...';
            if (progressLabel) progressLabel.textContent = state.loadingStage || 'Menyiapkan dokumen';
            if (progressPercent) progressPercent.textContent = `${roundedProgress}%`;
            if (progressBar) progressBar.style.width = `${progress}%`;
            if (progressRing) {
                progressRing.style.background = `conic-gradient(#2563EB ${degrees}deg, #F1F5F9 ${degrees}deg)`;
            }
            if (progressTrack) progressTrack.setAttribute('aria-valuenow', String(roundedProgress));
            if (elapsedTime) elapsedTime.textContent = `${minutes}:${seconds}`;

            if (speedText) {
                const etaText = progress >= 100
                    ? 'selesai diproses'
                    : formatLoadingEta(getLiveLoadingEta());
                if (state.loadingSpeed !== null && Number.isFinite(state.loadingSpeed) && state.loadingUnit) {
                    const speedLabel = `${formatLoadingNumber(state.loadingSpeed)} ${state.loadingUnit}/dtk`;
                    speedText.textContent = etaText ? `Kecepatan ${speedLabel} • perkiraan sisa ${etaText}` : `Kecepatan ${speedLabel}`;
                } else if (etaText) {
                    speedText.textContent = progress > 0 ? `Perkiraan sisa ${etaText}` : 'Mengukur kecepatan pemrosesan…';
                } else {
                    speedText.textContent = 'Mengukur kecepatan pemrosesan…';
                }
            }
        }

        function updateLoadingProgress(event) {
            if (!event || typeof event !== 'object') return;

            const serverPercent = Number(event.percent);
            if (Number.isFinite(serverPercent)) {
                state.loadingProgress = Math.max(state.loadingProgress || 0, Math.max(0, Math.min(100, serverPercent)));
            }
            if (event.phase) state.loadingPhase = String(event.phase);
            if (event.stage) state.loadingStage = String(event.stage);
            if (event.label) state.loadingLabel = String(event.label);

            const speedValue = Number(event.speed);
            if (event.speed !== undefined && event.speed !== null && Number.isFinite(speedValue)) {
                state.loadingSpeed = speedValue;
                state.loadingUnit = event.unit ? String(event.unit) : '';
            } else {
                state.loadingSpeed = null;
            }

            const etaValue = Number(event.eta_seconds);
            if (event.eta_seconds !== undefined && event.eta_seconds !== null && Number.isFinite(etaValue)) {
                state.loadingEtaSeconds = Math.max(0, etaValue);
                state.loadingEtaReceivedAt = Date.now();
            } else if (serverPercent >= 100) {
                state.loadingEtaSeconds = 0;
                state.loadingEtaReceivedAt = Date.now();
            } else {
                state.loadingEtaSeconds = null;
                state.loadingEtaReceivedAt = 0;
            }

            applyLoadingView();
        }

        function showLoadingState(isLoading) {
            const loading = document.getElementById('result-loading');
            const submitBtn = document.getElementById('btn-submit-summarize');

            if (isLoading) {
                if (loading) { loading.style.display = 'flex'; loading.classList.remove('hidden'); }
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }

                state.loadingStartedAt = Date.now();
                state.loadingProgress = 1;
                state.loadingPhase = 'prepare';
                state.loadingStage = 'Menyiapkan dokumen';
                state.loadingLabel = 'Mengunggah dan menyiapkan dokumen...';
                state.loadingSpeed = null;
                state.loadingUnit = '';
                state.loadingEtaSeconds = null;
                state.loadingEtaReceivedAt = 0;

                if (window.loadingInterval) clearInterval(window.loadingInterval);
                applyLoadingView();
                window.loadingInterval = setInterval(applyLoadingView, 250);
            } else {
                if (loading) { loading.style.display = 'none'; loading.classList.add('hidden'); }
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                }
                if (window.loadingInterval) clearInterval(window.loadingInterval);
                window.loadingInterval = null;

                state.loadingStartedAt = 0;
                state.loadingProgress = 0;
                state.loadingPhase = 'prepare';
                state.loadingStage = 'Menyiapkan dokumen';
                state.loadingLabel = 'Mengekstrak materi dokumen...';
                state.loadingSpeed = null;
                state.loadingUnit = '';
                state.loadingEtaSeconds = null;
                state.loadingEtaReceivedAt = 0;
                applyLoadingView();
            }
        }

        function renderSummaryResult(data) {
            state.activeSummaryMarkdown = data.summary_markdown;
            state.activeSummaryTitle = data.title;
            state.activeSummaryId = data.summary_id || null;
            state.activeReviewUrl = data.review_url || null;

            const resTitle = document.getElementById('res-title');
            const badgeType = document.getElementById('res-badge-type');
            const resDate = document.getElementById('res-date');
            const resProvider = document.getElementById('res-provider');
            const resCompression = document.getElementById('res-compression');
            const resWordsOrig = document.getElementById('res-words-original');
            const resWordsSum = document.getElementById('res-words-summary');
            const markdownBody = document.getElementById('res-markdown-body');
            const popupQuestionCount = document.getElementById('popup-res-question-count');
            const questionCount = (data.summary_markdown.match(/###\s*(?:📝|🌟)?\s*Soal\s*\d+/gi) || []).length;
            state.activeQuizCount = questionCount;

            if (resTitle) resTitle.textContent = data.title;
            if (badgeType) badgeType.textContent = `${data.file_type} • ${data.file_size_formatted}`;
            if (resDate) resDate.textContent = data.created_at;
            if (resProvider) resProvider.textContent = data.provider;
            if (resCompression) resCompression.textContent = `${data.compression_ratio}%`;
            if (resWordsOrig) resWordsOrig.textContent = `${(data.word_count_original || 0).toLocaleString()} Kata`;
            if (resWordsSum) resWordsSum.textContent = `${(data.word_count_summary || 0).toLocaleString()} Kata`;
            if (popupQuestionCount) popupQuestionCount.textContent = `${questionCount} soal`;

            if (markdownBody) {
                markdownBody.innerHTML = parseMarkdownToHtml(data.summary_markdown);
            }

            openResultPopup();
        }

        window.openResultPopup = function() {
            const popupModal = document.getElementById('result-popup-modal');
            if (!popupModal) return;

            const fields = [
                ['popup-res-title',          'res-title'],
                ['popup-res-badge-type',     'res-badge-type'],
                ['popup-res-provider',       'res-provider'],
                ['popup-res-date',           'res-date'],
                ['popup-res-compression',    'res-compression'],
                ['popup-res-words-original', 'res-words-original'],
                ['popup-res-words-summary',  'res-words-summary'],
            ];
            fields.forEach(([popupId, srcId]) => {
                const src = document.getElementById(srcId);
                const dst = document.getElementById(popupId);
                if (src && dst) dst.textContent = src.textContent;
            });

            const srcBody = document.getElementById('res-markdown-body');
            const dstBody = document.getElementById('popup-res-markdown-body');
            if (srcBody && dstBody) {
                dstBody.innerHTML = srcBody.innerHTML;
            }

            popupModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        };

        window.closeResultPopup = function() {
            const popupModal = document.getElementById('result-popup-modal');
            if (popupModal) popupModal.classList.add('hidden');
            document.body.style.overflow = '';
        };

        document.getElementById('result-popup-modal')?.addEventListener('click', function(e) {
            if (e.target === this || e.target === this.firstElementChild) closeResultPopup();
        });

        window.copySummaryText = function() {
            if (!state.activeSummaryMarkdown) return;
            navigator.clipboard.writeText(state.activeSummaryMarkdown).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Teks Berhasil Disalin!',
                    timer: 1500,
                    showConfirmButton: false
                });
            });
        };

        window.downloadCurrentSummary = function() {
            if (!state.activeSummaryMarkdown) return;
            const blob = new Blob([state.activeSummaryMarkdown], { type: 'text/markdown;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            const safeTitle = (state.activeSummaryTitle || 'Ringkasan_Dokumen').replace(/[^a-zA-Z0-9_-]/g, '_');
            a.href = url;
            a.download = `Ringkasan_RoboMath_${safeTitle}.md`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        };

        window.viewSummaryModal = async function(summaryId) {
            try {
                const response = await fetch(`{{ url('admin/document-summarizer') }}/${summaryId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                state.modalMarkdownCache = data.summary;
                const titleElem = document.getElementById('modal-title');
                const styleElem = document.getElementById('modal-badge-style');
                const metaElem = document.getElementById('modal-meta');
                const modalBody = document.getElementById('modal-markdown-body');

                if (titleElem) titleElem.textContent = data.title;
                if (styleElem) styleElem.textContent = data.summary_style;
                if (metaElem) metaElem.textContent = `Berkas: ${data.original_filename} (${data.file_size}) • Hemat: ${data.compression_ratio}% kata • ${data.created_at}`;

                if (modalBody) {
                    modalBody.innerHTML = parseMarkdownToHtml(data.summary);
                }

                const pointsList = document.getElementById('modal-key-points-list');
                const pointsBox = document.getElementById('modal-key-points-box');

                if (pointsList) {
                    pointsList.innerHTML = '';
                    if (data.key_points && data.key_points.length > 0) {
                        if (pointsBox) pointsBox.classList.remove('hidden');
                        data.key_points.forEach(point => {
                            const li = document.createElement('li');
                            li.textContent = point;
                            pointsList.appendChild(li);
                        });
                    } else {
                        if (pointsBox) pointsBox.classList.add('hidden');
                    }
                }

                const modal = document.getElementById('summary-modal');
                if (modal) modal.classList.remove('hidden');
            } catch (err) {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Membuka Detail',
                    confirmButtonColor: '#2563EB'
                });
            }
        };

        window.closeSummaryModal = function() {
            const modal = document.getElementById('summary-modal');
            if (modal) modal.classList.add('hidden');
        };

        window.copyModalContent = function() {
            if (!state.modalMarkdownCache) return;
            navigator.clipboard.writeText(state.modalMarkdownCache).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Teks Berhasil Disalin!',
                    timer: 1500,
                    showConfirmButton: false
                });
            });
        };

        // Publish to Review AI
        window.openPublishModal = function() {
            if (!state.activeSummaryMarkdown) {
                Swal.fire({ icon: 'warning', title: 'Belum Ada Antrian Tinjauan', text: 'Buat paket soal dari dokumen terlebih dahulu.', confirmButtonColor: '#2563EB' });
                return;
            }

            const preview = document.getElementById('publish-preview');
            const previewText = document.getElementById('publish-preview-text');
            const modal = document.getElementById('publish-modal');

            if (previewText) {
                previewText.textContent = `${state.activeQuizCount || 0} butir soal siap diajukan`;
            }
            if (preview) preview.classList.remove('hidden');
            if (modal) modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        };

        window.closePublishModal = function() {
            const modal = document.getElementById('publish-modal');
            if (modal) modal.classList.add('hidden');
            const resultPopup = document.getElementById('result-popup-modal');
            if (!resultPopup || resultPopup.classList.contains('hidden')) {
                document.body.style.overflow = '';
            }
        };

        window.submitPublishToStudents = async function() {
            const topicId = document.getElementById('publish-topic-id')?.value;
            const difficulty = document.querySelector('input[name="publish-difficulty"]:checked')?.value || 'sedang';
            const points = document.getElementById('publish-points')?.value || '10';
            if (!topicId) {
                Swal.fire({ icon: 'warning', title: 'Pilih topik', text: 'Silakan pilih topik tujuan untuk soal-soal ini.', background: '#FAF6EF', color: '#17182F', confirmButtonColor: '#2563EB' });
                return;
            }

            const confirmBtn = document.getElementById('btn-publish-confirm');
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Mengajukan ke Review AI...';
            }

            try {
                const res = await fetch("{{ route('admin.document-summarizer.publish-to-students') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        topic_id: topicId,
                        summary_id: state.activeSummaryId,
                        markdown: state.activeSummaryMarkdown,
                        difficulty: difficulty,
                        points: parseInt(points),
                    })
                });

                const data = await res.json();
                closePublishModal();

                if (data.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: `${data.count} soal berhasil diajukan`,
                        text: 'Membuka halaman Review AI untuk meninjau soal yang baru diajukan.',
                        background: '#FAF6EF',
                        color: '#17182F',
                        iconColor: '#07835E',
                        buttonsStyling: false,
                        timer: 900,
                        timerProgressBar: true,
                        showConfirmButton: false,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            popup: 'rounded-[32px] !border-0 !shadow-2xl !px-6 !py-8 sm:!px-10 sm:!py-10',
                            icon: '!rounded-[28px] !border-0 !bg-[#CFFAE9] after:!text-[#07835E]',
                            title: '!text-2xl sm:!text-3xl !font-black !text-[#17182F]',
                            htmlContainer: '!text-sm sm:!text-lg !leading-relaxed !text-slate-600',
                        },
                    });
                    window.location.href = data.review_url;
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal mengajukan', text: data.message || 'Terjadi kesalahan.', background: '#FAF6EF', color: '#17182F', confirmButtonColor: '#EF342B' });
                }
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Gagal mengajukan', text: 'Terjadi gangguan koneksi.', background: '#FAF6EF', color: '#17182F', confirmButtonColor: '#EF342B' });
            } finally {
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Ajukan ke Review AI';
                }
            }
        };

        document.getElementById('publish-modal')?.addEventListener('click', function(e) {
            if (e.target === this) closePublishModal();
        });

    } // end initSummarizerPage

    initSummarizerPage();

    document.addEventListener('robomath:spa-loaded', function() {
        if (document.getElementById('summarizer-form')) {
            initSummarizerPage();
        }
    });
</script>

@endsection
