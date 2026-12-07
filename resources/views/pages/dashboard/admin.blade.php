<x-app-layout title="Dashboard Administrator - SIBI Dataset Platform" role="admin">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dashboard Overview Administrator</h1>
                <p class="text-xs text-slate-500 mt-1">Ringkasan statistik pengguna, antrean validasi, dan kesehatan sistem SIBI.</p>
            </div>
            <div class="flex items-center space-x-3">
                <x-button variant="primary" icon="add" href="{{ route('admin.kebutuhan.index') }}">Tambah Kebutuhan Dataset</x-button>
            </div>
        </div>

        @php
            $contributorCount = $users->filter(fn($u) => ($u->role->value ?? $u->role) === 'contributor')->count();
            $validatorCount = $users->filter(fn($u) => ($u->role->value ?? $u->role) === 'validator')->count();
            $initialPendingCount = $datasets->filter(fn($d) => ($d->status->value ?? $d->status) === 'pending')->count();
            $pendingExpertCount = $datasets->filter(fn($d) => ($d->status->value ?? $d->status) === 'waiting_expert_validation')->count();
            $validatedCount = $datasets->filter(fn($d) => ($d->status->value ?? $d->status) === 'validated')->count();
            $rejectedCount = $datasets->filter(fn($d) => in_array($d->status->value ?? $d->status, ['rejected', 'failed']))->count();
        @endphp

        <!-- 4 Column Responsive Cards Grid (REAL DATA FROM DATABASE) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <x-card title="Total Dataset SIBI" value="{{ $datasets->count() }} Berkas" icon="folder" trend="Tersimpan di Sistem" :trendUp="true" />
            <x-card title="Total Kontributor" value="{{ $contributorCount }} Pengguna" icon="groups" trend="Kontributor Terdaftar" :trendUp="true" />
            <x-card title="Validator Pakar" value="{{ $validatorCount }} Pakar" icon="verified_user" trend="Pakar SIBI Terdaftar" :trendUp="true" />
            <x-card title="Antrean Validasi" value="{{ $pendingExpertCount }} Antrean" icon="pending_actions" trend="Menunggu Validasi Pakar" :trendUp="false" />
        </div>

        <!-- Charts Grid (Real Dynamic Chart Data) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900">Distribusi Kategori Dataset SIBI</h3>
                    <span class="text-xs text-slate-400 font-medium">Metrik Real-time Basis Data</span>
                </div>
                <div class="h-64 flex items-center justify-center">
                    @if($datasets->isEmpty())
                        <div class="text-center py-8">
                            <span class="material-symbols-outlined text-slate-300 text-4xl mb-2">bar_chart</span>
                            <p class="text-xs font-medium text-slate-400">Belum ada data kategori dataset terkumpul.</p>
                        </div>
                    @else
                        <canvas id="adminCategoryChart"></canvas>
                    @endif
                </div>
            </div>
            <div class="lg:col-span-4 bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900">Distribusi Status Validasi</h3>
                    <span class="text-xs text-slate-400 font-medium">Metrik Status</span>
                </div>
                <div class="h-64 flex items-center justify-center">
                    @if($datasets->isEmpty())
                        <div class="text-center py-8">
                            <span class="material-symbols-outlined text-slate-300 text-4xl mb-2">pie_chart</span>
                            <p class="text-xs font-medium text-slate-400">Belum ada data status validasi dataset.</p>
                        </div>
                    @else
                        <canvas id="validationDoughnutChart"></canvas>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Datasets Management Table (REAL DATA FROM DATABASE) -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Aktivitas Dataset Terbaru</h2>
                <a href="{{ route('admin.laporan.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Laporan &rarr;</a>
            </div>

            <x-table>
                <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">ID & Title</th>
                        <th class="px-5 py-3.5">Kontributor</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($datasets->take(5) as $dataset)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4 font-bold text-slate-900">
                                #DS-{{ $dataset->id }} - {{ $dataset->title }}
                                <span class="block text-[11px] text-slate-500 font-normal">Label: "{{ $dataset->sign_label }}"</span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $dataset->user->name ?? 'Kontributor' }}</td>
                            <td class="px-5 py-4 font-medium text-slate-700">{{ $dataset->category_display }}</td>
                            <td class="px-5 py-4">
                                @if(($dataset->status->value ?? $dataset->status) === 'validated')
                                    <x-badge type="validated" label="Dataset Tervalidasi" />
                                @elseif(($dataset->status->value ?? $dataset->status) === 'waiting_expert_validation')
                                    <x-badge type="pending" label="Menunggu Validasi Pakar" />
                                @elseif(($dataset->status->value ?? $dataset->status) === 'pending')
                                    <x-badge type="info" label="Menunggu Validasi Awal" />
                                @else
                                    <x-badge type="inactive" label="Ditolak / Gagal" />
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('dataset.detail', $dataset->id) }}" class="text-blue-600 hover:underline font-bold">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data dataset yang terdaftar di database.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
        </div>
    </div>

    @php
        $taxonomy = \App\Services\SibiTaxonomyService::categories();
        $counts = $datasets->countBy(fn ($dataset) => $dataset->taxonomy_category_id ?? 'legacy');
        $chartLabels = array_column($taxonomy, 'name');
        $chartData = array_map(fn ($id) => $counts->get($id, 0), array_keys($taxonomy));
        $chartColors = ['#2563eb', '#10b981', '#6366f1', '#0d9488', '#9333ea'];
        if ($counts->get('legacy', 0) > 0) {
            $chartLabels[] = 'Data Lama';
            $chartData[] = $counts->get('legacy');
            $chartColors[] = '#94a3b8';
        }
    @endphp

    <!-- Real Dynamic Chart.js Init Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx1 = document.getElementById('adminCategoryChart')?.getContext('2d');
            if(ctx1) {
                new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: {{ Js::from($chartLabels) }},
                        datasets: [{
                            label: 'Jumlah Video Real',
                            data: {{ Js::from($chartData) }},
                            backgroundColor: {{ Js::from($chartColors) }},
                            borderRadius: 8
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });
            }

            const ctx2 = document.getElementById('validationDoughnutChart')?.getContext('2d');
            if(ctx2) {
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Dataset Tervalidasi', 'Menunggu Validasi Pakar', 'Menunggu Validasi Awal', 'Ditolak / Gagal'],
                        datasets: [{
                            data: [{{ $validatedCount }}, {{ $pendingExpertCount }}, {{ $initialPendingCount }}, {{ $rejectedCount }}],
                            backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#f43f5e']
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });
            }
        });
    </script>
</x-app-layout>
