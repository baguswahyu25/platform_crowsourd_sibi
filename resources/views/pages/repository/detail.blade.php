<!DOCTYPE html>
<html class="scroll-smooth" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Detail Dataset #DS-{{ $dataset->id }} - Repository Publik SIBI</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography,aspect-ratio"></script>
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
                <a href="{{ route('repository.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition inline-flex items-center">
                    <span class="material-symbols-outlined text-sm mr-1">arrow_back</span> Kembali ke Repository
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content Workspace -->
    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-8 py-8 space-y-6">
        <!-- Breadcrumb & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center space-x-2 text-xs text-slate-500">
                <a href="{{ route('landing') }}" class="hover:underline">Beranda</a>
                <span>/</span>
                <a href="{{ route('repository.index') }}" class="hover:underline">Repository Dataset</a>
                <span>/</span>
                <span class="text-slate-900 font-bold">#DS-{{ $dataset->id }}</span>
            </div>

            <!-- Download Button in Header -->
            <a href="{{ route('repository.download', $dataset->id) }}" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition inline-flex items-center self-start sm:self-auto">
                <span class="material-symbols-outlined text-base mr-1.5">download</span> Unduh Dataset Video
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left Column: Video Player -->
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-slate-900 rounded-3xl overflow-hidden shadow-lg border border-slate-800 aspect-video relative">
                    @if($dataset->has_video)
                        <video controls controlsList="nodownload" preload="metadata" class="w-full h-full object-contain">
                            <source src="{{ $dataset->video_url }}" type="{{ $dataset->video_mime_type }}">
                            Browser Anda tidak mendukung pemutar video.
                        </video>
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-6 text-center bg-slate-950">
                            <span class="material-symbols-outlined text-5xl mb-2 text-slate-500">videocam_off</span>
                            <span class="text-xs">Berkas video tidak ditemukan pada storage server</span>
                        </div>
                    @endif
                </div>

                <!-- Video Technical Metrics -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Spesifikasi Berkas Video</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px]">Resolusi</span>
                            <span class="font-bold text-slate-800">{{ $dataset->video_width && $dataset->video_height ? "{$dataset->video_width}x{$dataset->video_height}" : '-' }}</span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px]">FPS Video</span>
                            <span class="font-bold text-slate-800">{{ $dataset->video_fps ? round($dataset->video_fps, 1) . ' FPS' : '-' }}</span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px]">Format Berkas</span>
                            <span class="font-bold uppercase text-slate-800">{{ $dataset->file_type ?? 'mp4' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Metadata Overview & Validator Note -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Dataset Overview -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 bg-blue-50 text-blue-700 font-bold text-xs rounded-full border border-blue-100">
                            {{ $dataset->category_display }}
                        </span>
                        <span class="text-xs text-slate-400">ID: #DS-{{ $dataset->id }}</span>
                    </div>

                    <div>
                        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $dataset->title }}</h1>
                        <div class="mt-2 inline-flex items-center px-3 py-1 bg-emerald-50 text-emerald-700 rounded-xl text-xs font-bold border border-emerald-100">
                            <span class="material-symbols-outlined text-sm mr-1">check_circle</span> Label Isyarat: "{{ $dataset->sign_label }}"
                        </div>
                    </div>

                    @if($dataset->story_content && \App\Services\SibiTaxonomyService::isDynamic($dataset->taxonomy_category_id))
                        <section class="mt-4">
                            <h2 class="text-sm font-bold text-slate-900">{{ $dataset->taxonomy_category_id === 'sentence' ? 'Teks Kalimat' : 'Naskah Cerpen' }}</h2>
                            <p class="mt-1 whitespace-pre-wrap text-sm text-slate-700">{{ $dataset->story_content }}</p>
                        </section>
                    @endif

                    @if($dataset->description && $dataset->description !== $dataset->story_content)
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Deskripsi / Naskah</h4>
                            <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-3.5 rounded-xl border border-slate-100">
                                {{ $dataset->description }}
                            </p>
                        </div>
                    @endif

                    <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kode Kontributor</span>
                            <span class="font-bold text-slate-700">{{ $dataset->contributor_code ?? ('Kontributor ' . $dataset->user_id) }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">{{ $dataset->validation?->created_at ? 'Tanggal Validasi' : 'Tanggal Unggah' }}</span>
                            @php
                                $valDate = optional($dataset->validation)->created_at ?? $dataset->created_at;
                            @endphp
                            <span class="font-bold text-slate-700">{{ $valDate ? $valDate->format('d M Y, H:i') : '-' }}</span>
                        </div>
                    </div>

                    <!-- Direct Download Button in Card -->
                    <div class="pt-2">
                        <a href="{{ route('repository.download', $dataset->id) }}" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center">
                            <span class="material-symbols-outlined text-base mr-2">download</span> Unduh Dataset Berkas Video
                        </a>
                    </div>
                </div>

                <!-- Validation Status & Expert Note Card -->
                <div class="bg-emerald-50/70 border border-emerald-200 p-6 rounded-3xl space-y-3">
                    <div class="flex items-center space-x-2 text-emerald-800">
                        <span class="material-symbols-outlined text-xl">fact_check</span>
                        <h3 class="text-sm font-extrabold">Status Validasi Pakar SIBI</h3>
                    </div>

                    <p class="text-xs text-emerald-900 font-medium leading-relaxed">
                        @if($dataset->validation)
                            Dataset ini tercatat telah diperiksa dan disetujui oleh Validator Pakar SIBI.
                        @else
                            Dataset historis ini berstatus tervalidasi. Catatan validator tidak tersedia.
                        @endif
                    </p>

                    @if($dataset->validation)
                        <div class="bg-white/80 p-4 rounded-2xl border border-emerald-100 space-y-1.5 text-xs">
                            <span class="text-emerald-800 font-bold block">Catatan Evaluasi Pakar:</span>
                            <p class="text-slate-700 italic">
                                "{{ $dataset->validation->feedback ?? 'Gerakan isyarat sangat presisi dan sesuai standar SIBI.' }}"
                            </p>
                            <div class="pt-1 flex items-center justify-between text-[11px] text-slate-500">
                                <span>Pakar: <strong>{{ optional($dataset->validation->validator)->name ?? 'Pakar Validator' }}</strong></span>
                                <span>{{ $dataset->validation->created_at ? $dataset->validation->created_at->format('d M Y') : '-' }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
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
