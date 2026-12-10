<!DOCTYPE html>
<html class="scroll-smooth" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Repository Dataset SIBI Publik - SIBI Dataset Platform</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography,aspect-ratio,line-clamp"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #faf8ff; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="antialiased text-slate-800 flex flex-col min-h-screen">
    <!-- Navbar Publik (Stitch Theme) -->
    <nav class="sticky top-0 w-full z-50 bg-white border-b border-slate-200 shadow-xs">
        <div class="flex justify-between items-center h-16 px-4 sm:px-8 max-w-7xl mx-auto">
            <a href="{{ route('landing') }}" class="flex items-center space-x-2.5">
                <img alt="Logo SIBI Dataset Platform" class="w-8 h-8 rounded-lg object-cover shadow-xs" src="{{ asset('storage/logo.jpg') }}"/>
                <span class="font-extrabold text-blue-600 text-lg tracking-tight">SIBI Dataset Platform</span>
            </a>

            <div class="hidden md:flex items-center space-x-8 text-sm font-semibold">
                <a class="text-slate-600 hover:text-blue-600 transition" href="{{ route('landing') }}">Beranda</a>
                <a class="text-blue-600 border-b-2 border-blue-600 font-bold py-5 transition" href="{{ route('repository.index') }}">Repository Dataset</a>
            </div>

            <div class="flex items-center space-x-3">
                @auth
                    @php
                        $userRole = is_object(auth()->user()->role) ? auth()->user()->role->value : auth()->user()->role;
                        $dashboardRoute = match($userRole) {
                            'admin' => route('admin.dashboard'),
                            'validator' => route('validator.dashboard'),
                            default => route('contributor.dashboard'),
                        };
                    @endphp
                    <a href="{{ $dashboardRoute }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold text-xs shadow-xs hover:bg-blue-700 transition">Dashboard Saya</a>
                @else
                    <a href="{{ route('auth.login') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition">Masuk</a>
                    <a href="{{ route('auth.register') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold text-xs shadow-xs hover:bg-blue-700 transition">Daftar</a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Main Content Workspace -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-8 py-8 space-y-8">
        <!-- Hero Section (Stitch Gradient Card Design) -->
        <div class="bg-gradient-to-r from-blue-700 via-indigo-700 to-purple-800 text-white p-8 sm:p-12 rounded-[28px] shadow-xl relative overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
                <div class="lg:col-span-8 space-y-4">
                    <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-white/20 text-white text-xs font-bold uppercase tracking-wider backdrop-blur-xs border border-white/30">
                        <span class="material-symbols-outlined text-sm mr-1.5">verified</span> REPOSITORY PUBLIK TERVERIFIKASI
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight text-white">
                        Katalog Dataset Video SIBI
                    </h1>

                    <p class="text-sm sm:text-base text-blue-100 leading-relaxed max-w-2xl font-normal">
                        Kumpulan berkas sampel rekaman Bahasa Isyarat Indonesia (SIBI) yang telah melewati validasi awal AI dan dinyatakan benar oleh Validator Pakar SIBI.
                    </p>

                    <!-- Feature Tags -->
                    <div class="pt-2 flex flex-wrap gap-3 text-xs font-semibold text-white">
                        <span class="px-3 py-1.5 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 flex items-center">
                            <span class="material-symbols-outlined text-sm mr-1 text-emerald-300">check_circle</span> Repositori SIBI
                        </span>
                        <span class="px-3 py-1.5 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 flex items-center">
                            <span class="material-symbols-outlined text-sm mr-1 text-blue-300">video_library</span> Format Video Standar
                        </span>
                        <span class="px-3 py-1.5 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 flex items-center">
                            <span class="material-symbols-outlined text-sm mr-1 text-purple-300">lock_open</span> Akses Publik Terbuka
                        </span>
                    </div>
                </div>

                <!-- Visual Play Illustration -->
                <div class="hidden lg:flex lg:col-span-4 items-center justify-center relative">
                    <div class="w-44 h-44 rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 flex flex-col items-center justify-center text-white shadow-2xl space-y-3 transform rotate-3 hover:rotate-0 transition duration-500">
                        <div class="w-16 h-16 rounded-full bg-white text-blue-700 flex items-center justify-center shadow-lg">
                            <span class="material-symbols-outlined text-4xl pl-1">play_arrow</span>
                        </div>
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-100">SIBI Repository</span>
                    </div>
                </div>
            </div>

            <!-- Background Glow -->
            <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-purple-500/20 rounded-full blur-3xl pointer-events-none"></div>
        </div>

        <!-- Search & Filter Bar (Single Card Horizontal) -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
            <form method="GET" action="{{ route('repository.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                <!-- Search Input -->
                <div class="md:col-span-6 relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-3 text-slate-400">search</span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari berdasarkan label isyarat, judul, atau deskripsi..." class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-600 focus:border-blue-600 text-xs text-slate-800 placeholder-slate-400" />
                </div>

                <!-- Category Filter Dropdown -->
                <div class="md:col-span-4">
                    <select name="category" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-600 focus:border-blue-600 text-xs text-slate-800">
                        <option value="all" {{ $category === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                        @foreach(\App\Services\SibiTaxonomyService::categories() as $id => $definition)
                            <option value="{{ $id }}" @selected(\App\Services\SibiTaxonomyService::resolveCategoryId($category) === $id)>{{ $definition['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="md:col-span-2 flex space-x-2">
                    <button type="submit" class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center justify-center">
                        <span class="material-symbols-outlined text-sm mr-1">filter_alt</span> Filter
                    </button>
                    @if(!empty($search) || $category !== 'all')
                        <a href="{{ route('repository.index') }}" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center justify-center" title="Reset Filter">
                            <span class="material-symbols-outlined text-sm">restart_alt</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Dataset Terverifikasi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kumpulan video SIBI yang telah melalui proses validasi AI dan Validator Pakar SIBI.</p>
            </div>
            <div class="text-xs font-bold text-blue-700 bg-blue-50 px-3.5 py-1.5 rounded-full border border-blue-100 self-start sm:self-auto">
                Menampilkan {{ $datasets->total() }} dataset terverifikasi
            </div>
        </div>

        <!-- Dataset Cards Grid (3 Columns Desktop, 2 Tablet, 1 Mobile) -->
        <div>
            @if($datasets->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($datasets as $ds)
                        <div class="bg-white rounded-3xl border border-slate-200 shadow-xs hover:shadow-md transition duration-300 overflow-hidden flex flex-col justify-between">
                            <div class="p-5 space-y-4">
                                <!-- Video Preview Player (16:9 Aspect Ratio) -->
                                <div class="relative rounded-2xl overflow-hidden bg-slate-900 aspect-video shadow-xs group">
                                    @if($ds->has_video)
                                        <video controls controlsList="nodownload" preload="metadata" class="w-full h-full object-cover">
                                            <source src="{{ $ds->video_url }}" type="{{ $ds->video_mime_type }}">
                                            Browser Anda tidak mendukung pemutar video HTML5.
                                        </video>
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-4 text-center bg-slate-950">
                                            <span class="material-symbols-outlined text-4xl mb-1 text-slate-500">videocam_off</span>
                                            <span class="text-[11px]">Berkas video fisik tidak tersedia</span>
                                        </div>
                                    @endif

                                    <!-- Category Badge Overlay -->
                                    <div class="absolute top-3 left-3 bg-blue-600/90 text-white font-bold text-[11px] px-3 py-1 rounded-lg backdrop-blur-xs shadow-xs pointer-events-none">
                                        {{ $ds->category_display }}
                                    </div>

                                    @if($ds->file_type)
                                        <div class="absolute top-3 right-3 bg-slate-900/80 text-slate-200 text-[10px] font-bold uppercase px-2 py-0.5 rounded-md backdrop-blur-xs pointer-events-none">
                                            {{ strtoupper($ds->file_type) }}
                                        </div>
                                    @endif
                                </div>

                                <!-- Card Content -->
                                <div class="space-y-2">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 font-bold text-xs border border-blue-100">
                                        Label: "{{ $ds->sign_label }}"
                                    </span>

                                    <h3 class="font-extrabold text-slate-900 text-base leading-snug">
                                        {{ $ds->title }}
                                    </h3>

                                    <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                        {{ $ds->description ?? 'Tidak ada deskripsi tambahan.' }}
                                    </p>
                                </div>

                                <!-- Status & Validator Info -->
                                <div class="pt-3 border-t border-slate-100 flex flex-col space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px] border border-emerald-100">
                                            <span class="material-symbols-outlined text-sm mr-1">{{ $ds->approval ? 'check_circle' : 'history' }}</span> {{ $ds->approval ? 'Disetujui pakar' : 'Historis · tanpa catatan pakar' }}
                                        </span>
                                        @php
                                            $valDate = optional($ds->approval)->created_at ?? $ds->created_at;
                                        @endphp
                                        <span class="text-[11px] text-slate-400 font-medium">
                                            {{ $valDate ? ($ds->approval?->created_at ? 'Validasi: ' : 'Diunggah: ') . $valDate->format('d M Y') : '-' }}
                                        </span>
                                    </div>

                                    @if($ds->approval && $ds->approval->validator)
                                        <span class="text-[11px] text-slate-500 block">
                                            Oleh: <strong class="text-slate-700 font-semibold">{{ $ds->approval->validator->name }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Card Action Buttons (Detail & Download) -->
                            <div class="px-5 py-4 bg-slate-50 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs">
                                <a href="{{ route('repository.show', $ds->id) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition text-center flex items-center justify-center">
                                    Lihat Detail &rarr;
                                </a>
                                <a href="{{ route('repository.download', $ds->id) }}" class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] shadow-xs transition text-center flex items-center justify-center">
                                    <span class="material-symbols-outlined text-sm mr-1">download</span> Unduh
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8 flex justify-center">
                    {{ $datasets->links() }}
                </div>
            @else
                <!-- Empty State (No Dummy Data) -->
                <div class="bg-white p-12 rounded-3xl border border-slate-200 shadow-xs text-center space-y-4">
                    <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-3xl">folder_off</span>
                    </div>
                    <div class="max-w-md mx-auto space-y-1">
                        <h3 class="text-base font-bold text-slate-900">Belum terdapat dataset terverifikasi.</h3>
                        <p class="text-xs text-slate-500">
                            @if(!empty($search) || $category !== 'all')
                                Tidak ada sampel dataset terverifikasi yang cocok dengan kriteria pencarian atau filter Anda.
                            @else
                                Belum ada berkas rekaman dataset SIBI yang dinyatakan valid oleh Validator Pakar SIBI saat ini.
                            @endif
                        </p>
                    </div>
                    @if(!empty($search) || $category !== 'all')
                        <a href="{{ route('repository.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-blue-600 text-white font-bold text-xs hover:bg-blue-700 transition">
                            Tampilkan Semua Dataset
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </main>

    <!-- Footer Publik (Stitch Dark Navy Theme) -->
    <footer class="bg-slate-900 text-slate-400 text-xs py-8 border-t border-slate-800 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-8 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center space-x-2">
                <img alt="Logo SIBI" class="w-6 h-6 rounded-md" src="{{ asset('storage/logo.jpg') }}"/>
                <span class="font-bold text-white">SIBI Dataset Platform</span>
            </div>
            <p>© {{ date('Y') }} SIBI Dataset Platform. Repository Publik Bahasa Isyarat Indonesia.</p>
        </div>
    </footer>
</body>
</html>
