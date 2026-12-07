<x-app-layout title="Dashboard Kontributor - SIBI Dataset Platform" role="contributor">
    <div class="space-y-8">
        <!-- Page Header & Welcome Banner -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-6 sm:p-8 text-white shadow-xl flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-2 text-center md:text-left">
                <span class="inline-block px-3 py-1 bg-white/20 backdrop-blur-xs rounded-full text-xs font-bold uppercase tracking-wider">
                    {{ auth()->user()->name ?? 'Kontributor SIBI' }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Halo, Selamat Datang Kembali!</h1>
                <p class="text-xs sm:text-sm text-blue-100 max-w-xl">Terima kasih atas kontribusi Anda. Anda dapat mengunggah berkas dataset gerakan isyarat SIBI lebih dari 1 kali tanpa batas kuota.</p>
            </div>
            <x-button variant="primary" icon="cloud_upload" href="{{ route('contributor.dataset.upload') }}" class="bg-white hover:bg-slate-100 text-blue-700 shadow-md min-h-[44px] shrink-0">
                Unggah Dataset Baru
            </x-button>
        </div>

        @php
            $totalCount = $myDatasets->count();
            $validatedCount = $myDatasets->filter(fn($d) => ($d->status->value ?? $d->status) === 'validated')->count();
            $waitingExpertCount = $myDatasets->filter(fn($d) => ($d->status->value ?? $d->status) === 'waiting_expert_validation')->count();
            $waitingInitialCount = $myDatasets->filter(fn($d) => ($d->status->value ?? $d->status) === 'pending')->count();
        @endphp

        <!-- 4 Column Responsive Cards Grid for Contributor (REAL USER DATA) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <x-card title="Total Dataset Saya" value="{{ $totalCount }} Berkas" icon="folder" trend="Tersimpan di Sistem" :trendUp="true" />
            <x-card title="Dataset Tervalidasi" value="{{ $validatedCount }} Berkas" icon="check_circle" trend="Masuk Repository" :trendUp="true" />
            <x-card title="Menunggu Validasi Pakar" value="{{ $waitingExpertCount }} Berkas" icon="verified_user" trend="Lolos Validasi Awal" :trendUp="true" />
            <x-card title="Menunggu Validasi Awal" value="{{ $waitingInitialCount }} Berkas" icon="pending_actions" trend="Pemeriksaan Kualitas" :trendUp="false" />
        </div>

        <!-- High Priority Multi-Upload Call to Action -->
        <div class="bg-amber-50/80 border border-amber-200/80 rounded-3xl p-6 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center space-x-4">
                <div class="h-12 w-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-2xl">priority_high</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-amber-900">Bisa Unggah Berulang Kali!</h3>
                    <p class="text-xs text-amber-700 mt-0.5">Kontributor diperbolehkan mengunggah video isyarat SIBI yang sama atau berbeda berulang kali untuk memperkaya variasi dataset tanpa batasan kuota.</p>
                </div>
            </div>
            <a href="{{ route('contributor.dataset.upload') }}" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-sm transition min-h-[44px] flex items-center shrink-0">
                Unggah Dataset Lagi
            </a>
        </div>

        <!-- Kebutuhan Dataset SIBI (Overview Predefined & Kategori Utama) -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Kebutuhan Dataset SIBI</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar label isyarat yang membutuhkan kontribusi video (3 Kategori: Alfabet, Kata, Idiom/Ungkapan/Kata Majemuk).</p>
                </div>
                <a href="{{ route('contributor.kebutuhan.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Kebutuhan &rarr;</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($needs->take(6) as $need)
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex flex-col justify-between hover:border-blue-300 transition">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ in_array($need->category, ['Alfabet', 'Abjad']) ? 'bg-blue-50 text-blue-700 border border-blue-100' : (in_array($need->category, ['Idiom/Ungkapan/Kata Majemuk', 'Kata Majemuk']) ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100') }}">
                                    {{ \App\Services\SibiTaxonomyService::categoryName($need->category) ?? $need->category }}
                                </span>
                                @if($need->subcategory)
                                    <span class="text-[10px] text-slate-500 font-medium">
                                        {{ \App\Services\SibiTaxonomyService::subcategoryName($need->taxonomy_category_id, $need->subcategory) }}@if(!empty($need->group_name)) • {{ $need->group_name }}@endif
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 tracking-tight">{{ $need->title }}</h3>
                        </div>
                        <div class="pt-4 mt-3 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">
                                Terkumpul: <strong class="text-slate-800">{{ $need->current_count }}</strong> Video
                            </span>
                            <a href="{{ route('contributor.dataset.upload', ['need_id' => $need->id]) }}" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-lg transition inline-flex items-center space-x-1">
                                <span>Unggah</span>
                                <span class="material-symbols-outlined text-xs">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-3 bg-white p-6 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
                        Belum ada kebutuhan dataset yang aktif saat ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- My Uploaded Datasets Table (REAL CONTRIBUTOR UPLOADS) -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Dataset Diunggah Terbaru oleh Anda</h2>
                <a href="{{ route('contributor.dataset.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Dataset Saya ({{ $totalCount }}) &rarr;</a>
            </div>

            <x-table>
                <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Judul & Label SIBI</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Tanggal Unggah</th>
                        <th class="px-5 py-3.5">Validasi Awal (OpenCV)</th>
                        <th class="px-5 py-3.5">Status Validasi Pakar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($myDatasets->take(5) as $dataset)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4 font-bold text-slate-900">
                                {{ $dataset->title }}
                                <span class="block text-[11px] text-slate-500 font-normal">Label: "{{ $dataset->sign_label }}"</span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <span class="font-medium text-slate-700">{{ $dataset->category_display }}</span>
                                @if($dataset->subcategory_display)
                                    <span class="block text-[11px] text-slate-400 font-normal">
                                        {{ $dataset->subcategory_display }}@if(!empty($dataset->group_name)) • {{ $dataset->group_name }}@endif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $dataset->created_at ? $dataset->created_at->format('d M Y, H:i') : '-' }}</td>
                            <td class="px-5 py-4">
                                @if($dataset->auto_validation_status === 'passed')
                                    <span class="inline-flex items-center text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100">
                                        <span class="material-symbols-outlined text-xs mr-1 text-emerald-600">check_circle</span> Lolos Kualitas
                                    </span>
                                @elseif($dataset->auto_validation_status === 'failed')
                                    <span class="inline-flex items-center text-rose-700 font-bold text-[11px] bg-rose-50 px-2 py-0.5 rounded-md border border-rose-100">
                                        <span class="material-symbols-outlined text-xs mr-1 text-rose-600">cancel</span> Gagal Kualitas
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-amber-700 font-bold text-[11px] bg-amber-50 px-2 py-0.5 rounded-md border border-amber-100">
                                        <span class="material-symbols-outlined text-xs mr-1 text-amber-600">hourglass_top</span> Memproses
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if(($dataset->status->value ?? $dataset->status) === 'validated')
                                    <x-badge type="validated" label="Dataset Tervalidasi" />
                                @elseif(($dataset->status->value ?? $dataset->status) === 'waiting_expert_validation')
                                    <x-badge type="pending" label="Menunggu Validasi Pakar" />
                                @elseif(($dataset->status->value ?? $dataset->status) === 'pending')
                                    <x-badge type="info" label="Menunggu Validasi Awal" />
                                @elseif(($dataset->status->value ?? $dataset->status) === 'failed')
                                    <x-badge type="inactive" label="Gagal Validasi Awal" />
                                @else
                                    <x-badge type="inactive" label="Ditolak Pakar" />
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('dataset.detail', $dataset->id) }}" class="text-blue-600 hover:underline font-bold">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <span class="material-symbols-outlined text-slate-300 text-4xl">video_library</span>
                                    <p class="text-xs font-medium text-slate-500">Belum ada dataset yang diunggah.</p>
                                    <p class="text-[11px] text-slate-400">Klik tombol "Unggah Dataset Baru" untuk mulai berkontribusi video isyarat SIBI.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
        </div>
    </div>
</x-app-layout>
