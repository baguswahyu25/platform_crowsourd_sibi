<x-app-layout title="Kebutuhan Dataset - SIBI Dataset Platform" role="contributor">
    <div class="space-y-8" x-data="{
        activeCat: 'all',
        activeSubcat: 'all',
        activeGroup: 'all',
        searchTerm: '',

        setCat(cat) {
            this.activeCat = cat;
            this.activeSubcat = 'all';
            this.activeGroup = 'all';
        },
        setSubcat(sub) {
            this.activeSubcat = sub;
            this.activeGroup = 'all';
        }
    }">
        <!-- Header Section -->
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mb-2">Kebutuhan Dataset SIBI</h1>
            <p class="text-sm text-slate-600 max-w-3xl leading-relaxed">
                Daftar kebutuhan dataset video Bahasa Isyarat Indonesia (SIBI). Pilih kategori, subkategori, atau kelompok untuk melihat kebutuhan pengumpulan video.
            </p>
        </div>

        <!-- 3 OFFICIAL CATEGORY FILTER TABS -->
        <div class="bg-white p-2 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap gap-2 overflow-x-auto">
            <button type="button" @click="setCat('all')" :class="activeCat === 'all' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-slate-100'" class="px-4 py-2.5 rounded-xl font-extrabold text-xs transition">
                Semua Kategori ({{ $needs->count() }})
            </button>
            @foreach($taxonomyTree as $id => $category)
                <button type="button" @click="setCat({{ Js::from($id) }})" :class="activeCat === {{ Js::from($id) }} ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-slate-100'" class="px-4 py-2.5 rounded-xl font-extrabold text-xs transition">
                    {{ $category['display_label'] }}
                </button>
            @endforeach
        </div>

        @foreach($taxonomyTree as $id => $category)
            @if($category['has_subcategories'])
                <div x-show="activeCat === {{ Js::from($id) }}" x-cloak class="space-y-3">
                    <div class="bg-blue-50/70 p-3.5 rounded-2xl border border-blue-100 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-bold text-blue-900 uppercase tracking-wider mr-2 text-[11px]">Subkategori {{ $category['name'] }}</span>
                        <button type="button" @click="setSubcat('all')" :class="activeSubcat === 'all' ? 'bg-blue-600 text-white font-bold' : 'bg-white text-slate-700 hover:bg-slate-100'" class="px-3 py-1 rounded-lg transition">Semua</button>
                        @foreach($category['subcategories'] as $name => $subcategory)
                            <button type="button" @click="setSubcat({{ Js::from($name) }})" :class="activeSubcat === {{ Js::from($name) }} ? 'bg-blue-600 text-white font-bold' : 'bg-white text-slate-700 hover:bg-slate-100'" class="px-3 py-1 rounded-lg transition">{{ $subcategory['name'] }}</button>
                        @endforeach
                    </div>
                    @foreach($category['subcategories'] as $name => $subcategory)
                        @if($subcategory['has_groups'])
                            <div x-show="activeSubcat === {{ Js::from($name) }}" x-cloak class="bg-indigo-50/80 p-3.5 rounded-2xl border border-indigo-100 flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-bold text-indigo-900 uppercase tracking-wider mr-2 text-[11px]">Kelompok {{ $name }}</span>
                                <button type="button" @click="activeGroup = 'all'" :class="activeGroup === 'all' ? 'bg-indigo-600 text-white font-bold' : 'bg-white text-slate-700 hover:bg-slate-100'" class="px-3 py-1 rounded-lg transition">Semua Kelompok</button>
                                @foreach(array_keys($subcategory['groups']) as $group)
                                    <button type="button" @click="activeGroup = {{ Js::from($group) }}" :class="activeGroup === {{ Js::from($group) }} ? 'bg-indigo-600 text-white font-bold' : 'bg-white text-slate-700 hover:bg-slate-100'" class="px-3 py-1 rounded-lg transition">{{ $group }}</button>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        @endforeach

        <!-- Search Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="relative w-full sm:w-96">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400">search</span>
                <input x-model="searchTerm" class="w-full pl-11 pr-4 py-2.5 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 transition text-sm text-slate-800" placeholder="Cari label SIBI..." type="text">
            </div>
        </div>

        @foreach($taxonomyTree as $id => $category)
            @if($category['dynamic'])
                <a x-show="activeCat === {{ Js::from($id) }}" x-cloak href="{{ route('contributor.dataset.upload', ['category' => $id]) }}" class="inline-flex rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white">
                    Unggah {{ $category['name'] }}
                </a>
            @endif
        @endforeach

        <!-- GRID PREDEFINED DATASET NEEDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($needs->where('status.value', '!=', 'inactive') as $need)
                @php
                    $catId = $need->taxonomy_category_id;
                    $subGroup = $taxonomyTree[$catId]['dynamic'] ? '' : ($need->subcategory ?? '');
                    $wordGroup = $need->group_name ?? '';
                    $searchHaystack = mb_strtolower($need->title . ' ' . $subGroup . ' ' . $wordGroup);

                    if ($catId === 'alphabet') {
                        $icon = $subGroup === 'Angka' ? '123' : 'spellcheck';
                        $bgIcon = $subGroup === 'Angka' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700';
                    } elseif ($catId === 'word') {
                        $icon = 'waving_hand';
                        $bgIcon = 'bg-emerald-100 text-emerald-700';
                    } elseif ($catId === 'idiom_expression') {
                        $icon = 'auto_awesome';
                        $bgIcon = 'bg-indigo-100 text-indigo-700';
                    } else {
                        $icon = 'dataset';
                        $bgIcon = 'bg-blue-100 text-blue-700';
                    }
                @endphp

                <div x-show="(activeCat === 'all' || activeCat === '{{ $catId }}') &&
                            (activeSubcat === 'all' || activeSubcat === {{ Js::from($subGroup) }}) &&
                            (activeGroup === 'all' || activeGroup === {{ Js::from($wordGroup) }}) &&
                            (searchTerm === '' || {{ Js::from($searchHaystack) }}.includes(searchTerm.toLowerCase().trim()))"
                     class="dataset-card bg-white border border-slate-200 rounded-3xl p-6 flex flex-col h-full hover:shadow-lg transition-all duration-200">
                    
                    <div class="flex justify-between items-start mb-4 gap-2">
                        <div class="w-14 h-14 {{ $bgIcon }} rounded-2xl flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-3xl">{{ $icon }}</span>
                        </div>
                        <div class="text-right space-y-1">
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 font-extrabold text-[10px] uppercase inline-block border border-blue-100">{{ $taxonomyTree[$catId]['name'] ?? $need->category }}</span>
                            @if(!empty($subGroup))
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-extrabold text-[10px] block">{{ $taxonomyTree[$catId]['subcategories'][$subGroup]['name'] ?? $subGroup }}</span>
                            @endif
                            @if(!empty($wordGroup))
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-extrabold text-[10px] block border border-indigo-100">{{ $wordGroup }}</span>
                            @endif
                        </div>
                    </div>

                    <h3 class="text-base font-bold text-slate-900 mb-1">{{ $need->title }}</h3>
                    <p class="text-xs text-slate-500 mb-6 leading-relaxed">{{ $need->description }}</p>

                    <div class="mt-auto space-y-4">
                        <div class="bg-blue-50/70 p-3 rounded-2xl border border-blue-100 flex items-center justify-between">
                            <div>
                                <p class="text-[10px] text-blue-600 uppercase font-extrabold">Progres Pengumpulan</p>
                                <p class="text-xs text-slate-700 font-bold">Video Terkumpul</p>
                            </div>
                            <span class="px-3 py-1 bg-blue-600 text-white font-extrabold text-xs rounded-xl shadow-xs">
                                {{ $need->current_count }} Video
                            </span>
                        </div>

                        <a href="{{ route('contributor.dataset.upload', ['need_id' => $need->id]) }}" class="w-full py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition flex items-center justify-center gap-2 text-xs shadow-md min-h-[44px]">
                            <span class="material-symbols-outlined text-base">cloud_upload</span>
                            Unggah Dataset
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12">
                    <p class="text-slate-500 text-sm">Belum ada kebutuhan dataset aktif yang terdaftar saat ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
