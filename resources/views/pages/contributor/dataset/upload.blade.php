<x-app-layout title="Unggah Dataset - SIBI Dataset Platform" role="contributor">
    @php
        $isLockedFlow = isset($selectedNeed) && $selectedNeed !== null;
    @endphp

    <div class="max-w-6xl mx-auto space-y-8" x-data="{
        isLocked: {{ $isLockedFlow ? 'true' : 'false' }},
        taxonomy: {{ Js::from($taxonomyTree) }},
        needs: {{ Js::from($needs) }},

        // Cascading Dependent Dropdown States (Flow A)
        activeCategory: {{ Js::from($selectedNeed?->taxonomy_category_id ?? old('category_id', $uploadCategory ?? '')) }},
        activeSubcategory: '',
        activeGroup: '',
        selectedNeedId: '',
        selectedLabel: '',
        descriptionText: {{ Js::from(old('description', '')) }},
        selectedNeed: null,
        dynamicTitle: {{ Js::from(old('title', '')) }},
        dynamicLabel: {{ Js::from(old('sign_label', '')) }},
        sentenceContent: {{ Js::from(old('sentence_content', '')) }},
        storyContent: {{ Js::from(old('story_content', '')) }},

        get isDynamic() {
            return !!this.taxonomy[this.activeCategory]?.dynamic;
        },

        get hasSubcategories() {
            return !!(this.activeCategory && this.taxonomy[this.activeCategory] && this.taxonomy[this.activeCategory].has_subcategories);
        },
        get subcategoryOptions() {
            if (!this.hasSubcategories) return [];
            return Object.keys(this.taxonomy[this.activeCategory].subcategories || {});
        },
        get hasGroups() {
            return !!(this.hasSubcategories
                && this.activeSubcategory
                && this.taxonomy[this.activeCategory].subcategories[this.activeSubcategory]
                && this.taxonomy[this.activeCategory].subcategories[this.activeSubcategory].has_groups);
        },
        get groupOptions() {
            if (!this.hasGroups) return [];
            return Object.keys(this.taxonomy[this.activeCategory].subcategories[this.activeSubcategory].groups || {});
        },
        get availableNeedOptions() {
            if (!this.activeCategory || !this.taxonomy[this.activeCategory]) return [];
            const cat = this.taxonomy[this.activeCategory];
            if (cat.has_subcategories && !this.activeSubcategory) return [];
            if (this.hasGroups && !this.activeGroup) return [];

            return this.needs.filter(n => {
                if ((n.status?.value || n.status) === 'inactive') return false;
                if (n.category_id !== this.activeCategory) return false;
                if (cat.has_subcategories && (n.subcategory || '') !== this.activeSubcategory) return false;
                if (!cat.has_subcategories && (n.subcategory || '') !== '') return false;
                if (this.hasGroups && (n.group_name || '') !== this.activeGroup) return false;
                return true;
            });
        },

        onCategoryChange() {
            if (this.isLocked) return;
            this.activeSubcategory = '';
            this.activeGroup = '';
            this.selectedNeedId = '';
            this.selectedLabel = '';
            this.selectedNeed = null;
            this.dynamicTitle = '';
            this.dynamicLabel = '';
            this.sentenceContent = '';
            this.storyContent = '';
        },
        onSubcategoryChange() {
            if (this.isLocked) return;
            this.activeGroup = '';
            this.selectedNeedId = '';
            this.selectedLabel = '';
            this.selectedNeed = null;
        },
        onGroupChange() {
            if (this.isLocked) return;
            this.selectedNeedId = '';
            this.selectedLabel = '';
            this.selectedNeed = null;
        },
        onNeedChange(id) {
            if (this.isLocked) return;
            const found = this.availableNeedOptions.find(n => String(n.id) === String(id)) || null;
            this.selectedNeed = found;
            this.selectedNeedId = found ? found.id : '';
            this.selectedLabel = found ? found.title : '';
        },

        init() {
            if (this.isLocked) return;

            const oldId = {{ Js::from(old('dataset_need_id')) }};
            const oldSubcategory = {{ Js::from(old('subcategory')) }};
            const oldGroup = {{ Js::from(old('word_group')) }};
            if (!this.taxonomy[this.activeCategory]) this.activeCategory = '';
            if (this.isDynamic) return;

            this.$nextTick(() => {
                this.activeSubcategory = this.subcategoryOptions.includes(oldSubcategory) ? oldSubcategory : '';
                this.$nextTick(() => {
                    this.activeGroup = this.groupOptions.includes(oldGroup) ? oldGroup : '';
                    this.$nextTick(() => this.onNeedChange(oldId));
                });
            });
        }
    }">

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold space-y-1 shadow-xs">
                <div class="flex items-center gap-2 font-bold text-rose-900">
                    <span class="material-symbols-outlined text-rose-600 text-xl">warning</span>
                    <span>Perhatian:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ========================================================================= -->
        <!-- FLOW B: UPLOAD DATASET FROM DATASET REQUIREMENTS (SPECIFIC & LOCKED FLOW) -->
        <!-- ========================================================================= -->
        @if($isLockedFlow)
            <div>
                <div class="mb-6">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-3 py-0.5 bg-blue-100 text-blue-800 text-[10px] font-extrabold rounded-full uppercase tracking-wider">Flow B: Target Terkunci</span>
                        <span class="text-xs text-slate-400">• Dari Halaman Kebutuhan Dataset</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mb-2">Unggah Dataset Kebutuhan Khusus</h1>
                    <p class="text-sm text-slate-600 max-w-2xl leading-relaxed">
                        Anda memasuki alur pengunggahan khusus untuk label yang dipilih dari Kebutuhan Dataset. Kategori, subkategori, kelompok, dan label telah terkunci otomatis secara terikat.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <div class="lg:col-span-8 space-y-6">
                        <!-- LOCKED READ-ONLY INFORMATION CARD -->
                        <div class="bg-blue-50/80 border-2 border-blue-200 rounded-3xl p-6 sm:p-8 space-y-4 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-blue-200/80 pb-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold">
                                        <span class="material-symbols-outlined text-xl">lock</span>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-extrabold text-blue-900">Kategori & Label Dataset Terkunci (Read-Only)</h3>
                                        <p class="text-[11px] text-blue-700">Nilai ini diambil secara otomatis dari Kebutuhan Dataset pilihan Anda.</p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 bg-blue-100 text-blue-800 font-extrabold text-[11px] rounded-full">
                                    Terkumpul: {{ $selectedNeed->current_count }} Video
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="bg-white p-4 rounded-2xl border border-blue-100 space-y-1">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block">Kategori Terpilih</span>
                                    <p class="text-base font-black text-slate-900">{{ $taxonomyTree[$selectedNeed->taxonomy_category_id]['name'] }}</p>
                                    @if(!empty($selectedNeed->subcategory))
                                        <span class="text-xs text-slate-600 font-semibold block">Subkategori: {{ \App\Services\SibiTaxonomyService::subcategoryName($selectedNeed->taxonomy_category_id, $selectedNeed->subcategory) }}</span>
                                    @endif
                                    @if(!empty($selectedNeed->group_name))
                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-100">Kelompok: {{ $selectedNeed->group_name }}</span>
                                    @endif
                                </div>
                                <div class="bg-white p-4 rounded-2xl border border-blue-100">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider block mb-1">Label Terpilih</span>
                                    <p class="text-base font-black text-blue-600">{{ $selectedNeed->title }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Form for Locked Flow -->
                        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm space-y-6">
                            <form action="{{ route('contributor.dataset.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" id="uploadFormLocked">
                                @csrf
                                <input type="hidden" name="upload_flow" value="locked">
                                <input type="hidden" name="dataset_need_id" value="{{ $selectedNeed->id }}">
                                <input type="hidden" name="category" value="{{ $taxonomyTree[$selectedNeed->taxonomy_category_id]['name'] }}">
                                <input type="hidden" name="category_id" value="{{ $selectedNeed->taxonomy_category_id }}">
                                @if($taxonomyTree[$selectedNeed->taxonomy_category_id]['dynamic'])
                                    @include('pages.contributor.dataset.dynamic-fields')
                                @else
                                    <input type="hidden" name="subcategory" value="{{ $selectedNeed->subcategory }}">
                                    <input type="hidden" name="word_group" value="{{ $selectedNeed->group_name }}">
                                    <input type="hidden" name="title" value="Peragaan {{ $selectedNeed->title }}">
                                    <input type="hidden" name="sign_label" value="{{ $selectedNeed->title }}">
                                @endif

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Deskripsi Tambahan (Opsional)</label>
                                    <textarea name="description" x-model="descriptionText" class="w-full p-4 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 outline-none text-sm transition resize-none" placeholder="Tambahkan deskripsi singkat mengenai video peragaan..." rows="3"></textarea>
                                </div>

                                <!-- Upload Area Video -->
                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">File Video Peragaan (Maksimal 10 MB)</label>
                                    <div class="border-2 border-dashed border-slate-300 rounded-3xl p-8 flex flex-col items-center justify-center gap-4 bg-slate-50/50 hover:bg-blue-50/50 hover:border-blue-600 transition cursor-pointer relative group">
                                        <div class="w-16 h-16 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center mb-1 group-hover:scale-110 transition">
                                            <span class="material-symbols-outlined text-4xl">cloud_upload</span>
                                        </div>
                                        <div class="text-center">
                                            <p class="font-bold text-slate-800 text-base mb-1">Seret dan letakkan file video di sini</p>
                                            <p class="text-xs text-slate-500 mb-4">atau</p>
                                            <button class="px-6 py-2.5 bg-blue-600 text-white rounded-xl font-bold text-xs shadow-md pointer-events-none" type="button">Pilih Video</button>
                                            <p class="text-[11px] text-slate-400 mt-4">Format didukung: MP4, MOV, AVI (Maksimal 10 MB)</p>
                                        </div>
                                        <input accept="video/*" class="absolute inset-0 opacity-0 cursor-pointer" type="file" name="dataset_file" id="file-input-locked" required onchange="handleFileSelectLocked(this)">
                                    </div>
                                </div>

                                <div class="hidden bg-slate-50 border border-slate-200 rounded-2xl p-4 items-center gap-4 group" id="file-preview-locked">
                                    <div class="w-20 h-16 bg-slate-900 rounded-xl flex items-center justify-center text-white shrink-0">
                                        <span class="material-symbols-outlined text-3xl">play_circle</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="font-bold text-slate-900 text-sm truncate mb-1" id="file-name-locked">video_sample.mp4</h4>
                                        <p class="text-xs text-slate-500" id="file-size-locked">2.4 MB</p>
                                    </div>
                                    <button class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-full transition" type="button" onclick="removeSelectedFileLocked()">
                                        <span class="material-symbols-outlined">close</span>
                                    </button>
                                </div>

                                <div class="space-y-3 pt-2">
                                    <div class="flex items-start space-x-3 bg-blue-50/50 p-3.5 rounded-2xl border border-blue-100">
                                        <input class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" id="confirm-guidelines-locked" type="checkbox" required>
                                        <label class="text-xs font-semibold text-slate-700 cursor-pointer" for="confirm-guidelines-locked">Saya telah memastikan video mengikuti panduan perekaman SIBI.</label>
                                    </div>
                                </div>

                                <div class="flex items-center gap-4 pt-4 border-t border-slate-100">
                                    <a href="{{ route('contributor.kebutuhan.index') }}" class="px-6 min-h-[44px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-sm">arrow_back</span>
                                        Kembali ke Kebutuhan Dataset
                                    </a>
                                    <button class="flex-1 min-h-[44px] bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2" type="submit">
                                        <span class="material-symbols-outlined text-sm">publish</span>
                                        Unggah Dataset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="lg:col-span-4">
                        <x-video-guidelines />
                    </div>
                </div>
            </div>
        @else
            <!-- ========================================================================= -->
            <!-- FLOW A: UPLOAD DATASET WITH CASCADING DEPENDENT DROPDOWNS -->
            <!-- ========================================================================= -->
            <div>
                <!-- Hero Heading -->
                <div class="mb-6">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-3 py-0.5 bg-blue-100 text-blue-800 text-[10px] font-extrabold rounded-full uppercase tracking-wider">Unggah Video SIBI</span>
                        <span class="text-xs text-slate-400">• Struktur Kategori Resmi Penelitian</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mb-2">Unggah Video Dataset SIBI</h1>
                    <p class="text-sm text-slate-600 max-w-2xl leading-relaxed">
                        Pilih kategori utama. Untuk Alfabet, Kata, atau Idiom/Ungkapan/Kata Majemuk, pilih label yang tersedia. Untuk Kalimat atau Cerpen, isi teks yang Anda peragakan.
                    </p>
                </div>

                <!-- Selected Need Summary Card -->
                <template x-if="selectedNeed">
                    <div class="bg-blue-50/80 border border-blue-200/80 rounded-3xl p-6 flex flex-col md:flex-row items-center gap-6 mb-6">
                        <div class="w-14 h-14 rounded-2xl bg-blue-600 flex items-center justify-center text-white shrink-0 shadow-lg shadow-blue-600/20">
                            <span class="material-symbols-outlined text-3xl">dataset</span>
                        </div>
                        <div class="flex-1 w-full">
                            <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                                <div>
                                    <span class="text-[11px] font-bold text-blue-700 uppercase tracking-wider block">
                                        <span x-text="selectedNeed.category"></span>
                                        <template x-if="selectedNeed.subcategory">
                                            <span> &bull; <span x-text="taxonomy[activeCategory].subcategories[selectedNeed.subcategory]?.name || selectedNeed.subcategory"></span></span>
                                        </template>
                                        <template x-if="selectedNeed.group_name">
                                            <span> &bull; <span x-text="selectedNeed.group_name"></span></span>
                                        </template>
                                    </span>
                                    <h3 class="text-base font-bold text-blue-900" x-text="'Label Terpilih: ' + selectedNeed.title"></h3>
                                </div>
                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-bold" x-text="selectedNeed.current_count + ' Video Terkumpul'"></span>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Form Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <div class="lg:col-span-8 space-y-6">
                        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                            <form action="{{ route('contributor.dataset.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" id="uploadFormGeneral">
                                @csrf
                                <input type="hidden" name="upload_flow" value="general">
                                <input type="hidden" name="dataset_need_id" :value="selectedNeedId">
                                <input type="hidden" name="category" :value="activeCategory ? (taxonomy[activeCategory]?.name || '') : ''">
                                <input type="hidden" name="title" :disabled="isDynamic" :value="selectedLabel ? 'Peragaan ' + selectedLabel : ''">
                                <input type="hidden" name="sign_label" :disabled="isDynamic" :value="selectedLabel">

                                <!-- CASCADING / DEPENDENT DROPDOWNS -->
                                <div class="bg-slate-50/80 border border-slate-200 rounded-2xl p-5 space-y-4">
                                    <div class="flex items-center gap-2 text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                                        <span class="material-symbols-outlined text-blue-600 text-base">account_tree</span>
                                        <span>Pemilihan Kategori & Label Dataset</span>
                                    </div>

                                    <!-- 1. Kategori Utama -->
                                    <div>
                                        <label for="upload-category" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                            1. Kategori Utama <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="upload-category" name="category_id" x-model="activeCategory" @change="onCategoryChange()" required class="w-full h-12 pl-4 pr-10 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 text-slate-800 font-semibold text-sm transition shadow-xs appearance-none cursor-pointer">
                                                <option value="">-- Pilih Kategori Utama --</option>
                                                @foreach($taxonomyTree as $id => $category)
                                                    <option value="{{ $id }}">{{ $category['display_label'] }}</option>
                                                @endforeach
                                            </select>
                                            <span class="absolute right-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 pointer-events-none">expand_more</span>
                                        </div>
                                    </div>

                                    <!-- 2. Subkategori (Tampil hanya jika kategori memiliki subkategori) -->
                                    <div x-show="hasSubcategories" x-cloak>
                                        <label for="upload-subcategory" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                            2. Subkategori <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="upload-subcategory" name="subcategory" x-model="activeSubcategory" @change="onSubcategoryChange()" :required="hasSubcategories" :disabled="!hasSubcategories" class="w-full h-12 pl-4 pr-10 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 text-slate-800 font-semibold text-sm transition shadow-xs appearance-none cursor-pointer">
                                                <option value="">-- Pilih Subkategori --</option>
                                                <template x-for="sub in subcategoryOptions" :key="sub">
                                                    <option :value="sub" x-text="taxonomy[activeCategory].subcategories[sub].name"></option>
                                                </template>
                                            </select>
                                            <span class="absolute right-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 pointer-events-none">expand_more</span>
                                        </div>
                                    </div>

                                    <!-- 3. Kelompok Kata Benda (Tampil hanya jika Subkategori === 'Kata Benda') -->
                                    <div x-show="hasGroups" x-cloak>
                                        <label for="upload-group" class="block text-xs font-bold text-indigo-800 uppercase tracking-wider mb-1.5">
                                            3. Kelompok Kata Benda <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="upload-group" name="word_group" x-model="activeGroup" @change="onGroupChange()" :required="hasGroups" :disabled="!hasGroups" class="w-full h-12 pl-4 pr-10 bg-white border border-indigo-300 rounded-xl focus:ring-2 focus:ring-indigo-600 focus:border-indigo-600 text-slate-800 font-semibold text-sm transition shadow-xs appearance-none cursor-pointer">
                                                <option value="">-- Pilih Kelompok Kata Benda --</option>
                                                <template x-for="grp in groupOptions" :key="grp">
                                                    <option :value="grp" x-text="grp"></option>
                                                </template>
                                            </select>
                                            <span class="absolute right-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 pointer-events-none">expand_more</span>
                                        </div>
                                    </div>

                                    <!-- 4. Label SIBI -->
                                    <div x-show="!isDynamic">
                                        <label for="upload-label" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                            <span x-text="hasGroups ? '4. Label SIBI' : (hasSubcategories ? '3. Label SIBI' : '2. Label SIBI')"></span>
                                            <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="upload-label" :value="selectedNeedId" @change="onNeedChange($event.target.value)" :required="!isDynamic" :disabled="isDynamic || availableNeedOptions.length === 0" class="w-full h-12 pl-4 pr-10 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 text-slate-800 font-semibold text-sm transition shadow-xs appearance-none cursor-pointer disabled:bg-slate-100 disabled:text-slate-400">
                                                <option value="">-- Pilih Label SIBI --</option>
                                                <template x-for="item in availableNeedOptions" :key="item.id">
                                                    <option :value="item.id" :selected="String(item.id) === String(selectedNeedId)" x-text="item.title + ' (' + item.current_count + ' Video Terkumpul)'"></option>
                                                </template>
                                            </select>
                                            <span class="absolute right-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 pointer-events-none">expand_more</span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-1" x-show="availableNeedOptions.length === 0">
                                            Pilih kategori<span x-show="hasSubcategories">, subkategori</span><span x-show="hasGroups">, dan kelompok</span> terlebih dahulu untuk memuat pilihan label.
                                        </p>
                                    </div>
                                </div>

                                @include('pages.contributor.dataset.dynamic-fields')

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Deskripsi Tambahan (Opsional)</label>
                                    <textarea name="description" x-model="descriptionText" class="w-full p-4 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 outline-none text-sm transition resize-none" placeholder="Tambahkan deskripsi singkat mengenai video peragaan..." rows="3"></textarea>
                                </div>

                                <!-- Upload Area Video -->
                                <div class="relative group">
                                    <div class="border-2 border-dashed border-slate-300 rounded-3xl p-8 flex flex-col items-center justify-center gap-4 bg-slate-50/50 hover:bg-blue-50/50 hover:border-blue-600 transition cursor-pointer">
                                        <div class="w-16 h-16 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center mb-1 group-hover:scale-110 transition">
                                            <span class="material-symbols-outlined text-4xl">cloud_upload</span>
                                        </div>
                                        <div class="text-center">
                                            <p class="font-bold text-slate-800 text-base mb-1">Seret dan letakkan file video di sini</p>
                                            <p class="text-xs text-slate-500 mb-4">atau</p>
                                            <button class="px-6 py-2.5 bg-blue-600 text-white rounded-xl font-bold text-xs shadow-md pointer-events-none" type="button">Pilih Video</button>
                                            <p class="text-[11px] text-slate-400 mt-4">Format didukung: MP4, MOV, AVI (Maksimal 10 MB)</p>
                                        </div>
                                        <input accept="video/*" class="absolute inset-0 opacity-0 cursor-pointer" type="file" name="dataset_file" id="file-input-general" required onchange="handleFileSelectGeneral(this)">
                                    </div>
                                </div>

                                <div class="hidden bg-slate-50 border border-slate-200 rounded-2xl p-4 items-center gap-4 group" id="file-preview-general">
                                    <div class="w-20 h-16 bg-slate-900 rounded-xl flex items-center justify-center text-white shrink-0">
                                        <span class="material-symbols-outlined text-3xl">play_circle</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="font-bold text-slate-900 text-sm truncate mb-1" id="file-name-general">video_sample.mp4</h4>
                                        <p class="text-xs text-slate-500" id="file-size-general">2.4 MB</p>
                                    </div>
                                    <button class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-full transition" type="button" onclick="removeSelectedFileGeneral()">
                                        <span class="material-symbols-outlined">close</span>
                                    </button>
                                </div>

                                <div class="space-y-3 pt-2">
                                    <div class="flex items-start space-x-3 bg-blue-50/50 p-3.5 rounded-2xl border border-blue-100">
                                        <input class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" id="confirm-guidelines-general" type="checkbox" required>
                                        <label class="text-xs font-semibold text-slate-700 cursor-pointer" for="confirm-guidelines-general">Saya telah memastikan video mengikuti panduan perekaman SIBI.</label>
                                    </div>
                                </div>

                                <div class="flex items-center gap-4 pt-4 border-t border-slate-100">
                                    <a href="{{ route('contributor.dashboard') }}" class="px-6 min-h-[44px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-sm">arrow_back</span>
                                        Kembali ke Dashboard
                                    </a>
                                    <button :disabled="!activeCategory || (!isDynamic && !selectedNeedId)" class="disabled:opacity-50 disabled:cursor-not-allowed flex-1 min-h-[44px] bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2" type="submit">
                                        <span class="material-symbols-outlined text-sm">publish</span>
                                        Unggah Dataset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="lg:col-span-4">
                        <x-video-guidelines />
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        function handleFileSelectLocked(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                document.getElementById('file-name-locked').innerText = file.name;
                document.getElementById('file-size-locked').innerText = (file.size / (1024 * 1024)).toFixed(1) + ' MB';
                document.getElementById('file-preview-locked').classList.remove('hidden');
                document.getElementById('file-preview-locked').classList.add('flex');
            }
        }

        function removeSelectedFileLocked() {
            const input = document.getElementById('file-input-locked');
            if (input) input.value = '';
            document.getElementById('file-preview-locked').classList.add('hidden');
            document.getElementById('file-preview-locked').classList.remove('flex');
        }

        function handleFileSelectGeneral(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                document.getElementById('file-name-general').innerText = file.name;
                document.getElementById('file-size-general').innerText = (file.size / (1024 * 1024)).toFixed(1) + ' MB';
                document.getElementById('file-preview-general').classList.remove('hidden');
                document.getElementById('file-preview-general').classList.add('flex');
            }
        }

        function removeSelectedFileGeneral() {
            const input = document.getElementById('file-input-general');
            if (input) input.value = '';
            document.getElementById('file-preview-general').classList.add('hidden');
            document.getElementById('file-preview-general').classList.remove('flex');
        }
    </script>
</x-app-layout>
