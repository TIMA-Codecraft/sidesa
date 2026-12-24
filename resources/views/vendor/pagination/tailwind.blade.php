@php
    $isAdminOrCitizen = request()->is('admin*') || request()->is('warga*');
    $theme = $isAdminOrCitizen ? 'admin' : active_theme();

    $accent = match ($theme) {
        'emerald' => [
            'active' => 'bg-emerald-600 text-white border-emerald-600 shadow-sm',
            'hover' => 'hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200',
            'focus' => 'focus:ring-emerald-500/30 focus:border-emerald-500',
        ],
        'default' => [
            'active' => 'bg-sky-600 text-white border-sky-600 shadow-sm',
            'hover' => 'hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200',
            'focus' => 'focus:ring-sky-500/30 focus:border-sky-500',
        ],
        default => [
            'active' => 'bg-blue-600 text-white border-blue-600 shadow-sm',
            'hover' => 'hover:bg-slate-50 hover:text-blue-600 hover:border-slate-300',
            'focus' => 'focus:ring-blue-500/30 focus:border-blue-500',
        ],
    };

    $perPageOptions = $paginationPerPageOptions ?? [10, 15, 25, 50, 100];
    if (! in_array($paginator->perPage(), $perPageOptions, true)) {
        $perPageOptions[] = $paginator->perPage();
        sort($perPageOptions);
    }

    $selectId = 'per-page-' . $paginator->getPageName();

    // Batasi jumlah tombol halaman yang tampil agar tetap ringkas dan tidak melebar
    // Maksimal 7 tombol saat total halaman <= 7; jika > 7 tampilkan pola ringkas dengan "..."
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $compactElements = [];

    if ($lastPage <= 7) {
        $compactElements = range(1, $lastPage);
    } elseif ($currentPage <= 3) {
        $compactElements = [1, 2, 3, 4, '...', $lastPage];
    } elseif ($currentPage >= $lastPage - 2) {
        $compactElements = [1, '...', $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
    } else {
        $compactElements = [1, '...', $currentPage - 1, $currentPage, $currentPage + 1, '...', $lastPage];
    }
@endphp

@if ($paginator->total() > 0)
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        {{-- Info jumlah data & pemilih limit per halaman --}}
        <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-start">
            <p class="text-xs sm:text-sm text-slate-600 leading-5">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-semibold text-slate-800">{{ number_format($paginator->firstItem(), 0, ',', '.') }}</span>
                    –
                    <span class="font-semibold text-slate-800">{{ number_format($paginator->lastItem(), 0, ',', '.') }}</span>
                @else
                    <span class="font-semibold text-slate-800">{{ number_format($paginator->count(), 0, ',', '.') }}</span>
                @endif
                dari
                <span class="font-semibold text-slate-800">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
                data
            </p>

            <form method="GET" action="{{ url()->current() }}" class="inline-flex items-center gap-1.5">
                @foreach (request()->except(['per_page', $paginator->getPageName()]) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $subKey => $subValue)
                            @if (! is_array($subValue) && $subValue !== null && $subValue !== '')
                                <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                            @endif
                        @endforeach
                    @elseif ($value !== null && $value !== '')
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach

                <label for="{{ $selectId }}" class="text-xs text-slate-500 whitespace-nowrap">Tampilkan</label>
                <select
                    id="{{ $selectId }}"
                    name="per_page"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-xs focus:outline-none focus:ring-2 {{ $accent['focus'] }} cursor-pointer transition"
                >
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($paginator->perPage() === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <span class="text-xs text-slate-500 whitespace-nowrap">per halaman</span>
            </form>
        </div>

        {{-- Tombol navigasi halaman --}}
        @if ($paginator->hasPages())
            {{-- Mobile: Sebelumnya / Berikutnya --}}
            <div class="flex items-center justify-between gap-2 sm:hidden">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex items-center px-3.5 py-2 text-xs font-medium text-slate-400 bg-slate-50 border border-slate-200 cursor-default rounded-lg">
                        &laquo; Sebelumnya
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg {{ $accent['hover'] }} focus:outline-none focus:ring-2 {{ $accent['focus'] }} transition">
                        &laquo; Sebelumnya
                    </a>
                @endif

                <span class="text-xs font-medium text-slate-500">
                    Hal {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                </span>

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg {{ $accent['hover'] }} focus:outline-none focus:ring-2 {{ $accent['focus'] }} transition">
                        Berikutnya &raquo;
                    </a>
                @else
                    <span class="inline-flex items-center px-3.5 py-2 text-xs font-medium text-slate-400 bg-slate-50 border border-slate-200 cursor-default rounded-lg">
                        Berikutnya &raquo;
                    </span>
                @endif
            </div>

            {{-- Desktop: Nomor halaman lengkap --}}
            <div class="hidden sm:flex sm:items-center">
                <span class="inline-flex items-center gap-1">
                    {{-- Tombol Sebelumnya --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya">
                            <span class="inline-flex items-center justify-center w-8 h-8 text-slate-300 bg-slate-50 border border-slate-200 cursor-default rounded-lg" aria-hidden="true">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center w-8 h-8 text-slate-600 bg-white border border-slate-200 rounded-lg {{ $accent['hover'] }} focus:outline-none focus:ring-2 {{ $accent['focus'] }} transition" aria-label="Halaman sebelumnya">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @endif

                    {{-- Elemen Halaman (dibatasi agar ringkas) --}}
                    @foreach ($compactElements as $item)
                        @if ($item === '...')
                            <span aria-disabled="true">
                                <span class="inline-flex items-center justify-center min-w-[2rem] h-8 px-1.5 text-xs font-medium text-slate-400 cursor-default">&hellip;</span>
                            </span>
                        @elseif ($item === $currentPage)
                            <span aria-current="page">
                                <span class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2.5 text-xs font-bold border rounded-lg cursor-default {{ $accent['active'] }}">{{ $item }}</span>
                            </span>
                        @else
                            <a href="{{ $paginator->url($item) }}" class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg {{ $accent['hover'] }} focus:outline-none focus:ring-2 {{ $accent['focus'] }} transition" aria-label="Ke halaman {{ $item }}">
                                {{ $item }}
                            </a>
                        @endif
                    @endforeach

                    {{-- Tombol Berikutnya --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center w-8 h-8 text-slate-600 bg-white border border-slate-200 rounded-lg {{ $accent['hover'] }} focus:outline-none focus:ring-2 {{ $accent['focus'] }} transition" aria-label="Halaman berikutnya">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya">
                            <span class="inline-flex items-center justify-center w-8 h-8 text-slate-300 bg-slate-50 border border-slate-200 cursor-default rounded-lg" aria-hidden="true">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        @endif
    </nav>
@endif
