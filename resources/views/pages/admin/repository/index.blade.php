<x-app-layout title="Kelola Repository Dataset - Administrator SIBI Platform" role="admin">
    <div class="space-y-6">
        <x-breadcrumb :items="['Panel Admin' => route('admin.dashboard'), 'Kelola Repository' => '']" />

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Repository Dataset SIBI</h1>
                <p class="text-xs text-slate-500 mt-1">Kelola dan pantau seluruh berkas sampel dataset terverifikasi yang dipublikasikan pada repository publik.</p>
            </div>
            <div class="px-4 py-2 bg-emerald-50 text-emerald-700 rounded-xl font-bold text-xs border border-emerald-100 self-start sm:self-auto flex items-center space-x-1.5">
                <span class="material-symbols-outlined text-sm">verified</span>
                <span>{{ $datasets->total() }} Dataset Terverifikasi</span>
            </div>
        </div>

        <!-- Filter & Search Bar Section -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <form method="GET" action="{{ route('admin.repository.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-7 relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-3.5 text-slate-400">search</span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari berdasarkan label isyarat, judul, atau deskripsi..." class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-xs text-slate-800 placeholder-slate-400" />
                </div>
                <div class="md:col-span-3">
                    <select name="category" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-xs text-slate-800">
                        <option value="all" {{ $category === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                        @foreach(\App\Services\SibiTaxonomyService::categories() as $id => $definition)
                            <option value="{{ $id }}" @selected(\App\Services\SibiTaxonomyService::resolveCategoryId($category) === $id)>{{ $definition['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 flex space-x-2">
                    <button type="submit" class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center justify-center">
                        <span class="material-symbols-outlined text-sm mr-1">filter_alt</span> Filter
                    </button>
                    @if(!empty($search) || $category !== 'all')
                        <a href="{{ route('admin.repository.index') }}" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center justify-center" title="Reset Filter">
                            <span class="material-symbols-outlined text-sm">restart_alt</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Repository Dataset Table -->
        <x-table>
            <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">ID & Judul Sampel</th>
                    <th class="px-5 py-3.5">Kontributor</th>
                    <th class="px-5 py-3.5">Kategori</th>
                    <th class="px-5 py-3.5">Catatan Validator & Waktu</th>
                    <th class="px-5 py-3.5 text-right">Aksi Admin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @forelse($datasets as $dataset)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-5 py-4 font-bold text-slate-900">
                            #DS-{{ $dataset->id }} - {{ $dataset->title }}
                            <span class="block text-[11px] text-slate-500 font-normal">Label: "{{ $dataset->sign_label }}"</span>
                        </td>
                        <td class="px-5 py-4 text-slate-600">
                            <span class="font-bold block text-slate-900">{{ $dataset->user->name ?? 'Kontributor' }}</span>
                            <span class="text-[11px] text-slate-400">{{ $dataset->contributor_code ?? ('ID: ' . $dataset->user_id) }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-1 bg-blue-50 text-blue-700 rounded-md font-medium text-[11px] border border-blue-100">
                                {{ $dataset->category_display }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-slate-600">
                            <span class="font-bold text-slate-900 block">{{ $dataset->validation ? ($dataset->validation->validator?->name ?? 'Nama validator tidak tercatat') : 'Catatan validator tidak tersedia' }}</span>
                            @if($dataset->validation?->created_at)
                                <span class="text-[11px] text-slate-500">Validasi: {{ $dataset->validation->created_at->format('d M Y, H:i') }}</span>
                            @elseif($dataset->created_at)
                                <span class="text-[11px] text-slate-500">Diunggah: {{ $dataset->created_at->format('d M Y, H:i') }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right space-x-2">
                            <a href="{{ route('repository.show', $dataset->id) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                                <span class="material-symbols-outlined text-sm mr-1">visibility</span> Lihat
                            </a>
                            <form action="{{ route('admin.repository.destroy', $dataset->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dataset terverifikasi ini dari repository?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition">
                                    <span class="material-symbols-outlined text-sm mr-1">delete</span> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">
                            Belum ada dataset terverifikasi di repository.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>

        <!-- Pagination -->
        <div class="mt-4">
            {{ $datasets->links() }}
        </div>
    </div>
</x-app-layout>
