@php
    $noticeStyles = [
        'success' => ['class' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'icon' => '✓', 'icon_class' => 'bg-emerald-600'],
        'error' => ['class' => 'border-rose-200 bg-rose-50 text-rose-900', 'icon' => '!', 'icon_class' => 'bg-rose-600'],
        'warning' => ['class' => 'border-amber-200 bg-amber-50 text-amber-900', 'icon' => '!', 'icon_class' => 'bg-amber-500'],
        'info' => ['class' => 'border-blue-200 bg-blue-50 text-blue-900', 'icon' => 'i', 'icon_class' => 'bg-blue-600'],
    ];

    $flashMessages = collect($noticeStyles)
        ->mapWithKeys(fn (array $styles, string $type): array => [$type => [
            'message' => session($type),
            ...$styles,
        ]])
        ->filter(fn (array $notice): bool => filled($notice['message']));

    $createdClass = session('class_created');
@endphp

@if($createdClass || $flashMessages->isNotEmpty())
    <div class="mb-4 space-y-2.5" aria-live="polite">
        @if($createdClass)
            <div
                x-data="{ visible: true, copied: false, copyFailed: false, async copyCode(code) { try { await navigator.clipboard.writeText(code); this.copied = true; this.copyFailed = false; } catch { this.copyFailed = true; this.copied = false; } } }"
                x-show="visible"
                x-transition.opacity
                role="status"
                class="flex flex-wrap items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900 sm:flex-nowrap sm:rounded-full sm:px-4"
            >
                <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-black text-white" aria-hidden="true">✓</span>
                <div class="min-w-0 flex-1">
                    <p class="font-extrabold">
                        Kelas {{ $createdClass['name'] ?? 'baru' }} berhasil dibuat!
                        <span class="font-medium">Bagikan kode ini kepada siswa:</span>
                    </p>
                </div>
                @if(!empty($createdClass['code']))
                    <button
                        type="button"
                        @click="copyCode($el.dataset.classCode)"
                        data-class-code="{{ $createdClass['code'] }}"
                        class="inline-flex items-center gap-2 rounded-full border border-dashed border-emerald-300 bg-white px-2.5 py-1 font-mono font-black tracking-widest text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                        aria-label="Salin kode kelas {{ $createdClass['code'] }}"
                    >
                        {{ $createdClass['code'] }}
                        <svg x-show="!copied" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="8" y="8" width="12" height="12" rx="2" stroke="currentColor" stroke-width="2"/>
                            <path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3" stroke="currentColor" stroke-width="2"/>
                        </svg>
                        <span x-show="copied" class="font-sans tracking-normal">Disalin</span>
                    </button>
                    <span x-show="copyFailed" class="text-[11px] font-semibold text-amber-800" role="status">Salin kode secara manual.</span>
                @endif
                <button
                    type="button"
                    @click="visible = false"
                    class="ml-auto flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-400 sm:ml-0"
                    aria-label="Tutup notifikasi"
                >&times;</button>
            </div>
        @endif

        @foreach($flashMessages as $type => $notice)
            <div
                x-data="{ visible: true }"
                x-show="visible"
                x-transition.opacity
                role="{{ $type === 'error' ? 'alert' : 'status' }}"
                class="flex items-center gap-2.5 rounded-2xl border px-3 py-2 text-xs font-semibold {{ $notice['class'] }} sm:rounded-full sm:px-4"
            >
                <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full text-xs font-black text-white {{ $notice['icon_class'] }}" aria-hidden="true">{{ $notice['icon'] }}</span>
                <span class="min-w-0 flex-1">{{ $notice['message'] }}</span>
                <button
                    type="button"
                    @click="visible = false"
                    class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full transition hover:bg-black/5 focus:outline-none focus:ring-2 focus:ring-current"
                    aria-label="Tutup notifikasi"
                >&times;</button>
            </div>
        @endforeach
    </div>
@endif
