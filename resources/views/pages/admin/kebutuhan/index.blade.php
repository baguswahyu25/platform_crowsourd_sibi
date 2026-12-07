<x-app-layout title="Kelola Kebutuhan & Label Dataset - Administrator" role="admin">
    <div class="space-y-6" x-data="{
        taxonomy: {{ Js::from($taxonomyTree) }},
        editModalOpen: false,

        // Add Form Dependent State
        addCat: '',
        addPriority: 'high',
        addSubcat: '',
        addGroup: '',
        addTitle: '',

        // Edit Form Dependent State
        editData: {
            id: '',
            category_id: '',
            subcategory: '',
            word_group: '',
            title: '',
            priority: 'high',
            status: 'active',
            locked: false,
            identity: ''
        },

        get addHasSubcategories() {
            return !!(this.taxonomy[this.addCat] && this.taxonomy[this.addCat].has_subcategories);
        },
        get addSubcategoryOptions() {
            if (!this.addHasSubcategories) return [];
            return Object.keys(this.taxonomy[this.addCat].subcategories || {});
        },
        get addHasGroups() {
            return !!(this.addHasSubcategories
                && this.addSubcat
                && this.taxonomy[this.addCat].subcategories[this.addSubcat]
                && this.taxonomy[this.addCat].subcategories[this.addSubcat].has_groups);
        },
        get addGroupOptions() {
            if (!this.addHasGroups) return [];
            return Object.keys(this.taxonomy[this.addCat].subcategories[this.addSubcat].groups || {});
        },
        get addLabelOptions() {
            const cat = this.taxonomy[this.addCat];
            if (!cat) return [];
            if (!cat.has_subcategories) {
                return cat.labels || [];
            }
            if (!this.addSubcat || !cat.subcategories[this.addSubcat]) return [];
            const sub = cat.subcategories[this.addSubcat];
            if (sub.has_groups) {
                if (!this.addGroup || !sub.groups[this.addGroup]) return [];
                return sub.groups[this.addGroup] || [];
            }
            return sub.labels || [];
        },

        onAddCategoryChange() {
            this.addSubcat = '';
            this.addGroup = '';
            this.addTitle = '';
        },
        onAddSubcategoryChange() {
            this.addGroup = '';
            this.addTitle = '';
        },
        onAddGroupChange() {
            this.addTitle = '';
        },

        get editHasSubcategories() {
            return !!(this.taxonomy[this.editData.category_id] && this.taxonomy[this.editData.category_id].has_subcategories);
        },
        get editSubcategoryOptions() {
            if (!this.editHasSubcategories) return [];
            return Object.keys(this.taxonomy[this.editData.category_id].subcategories || {});
        },
        get editHasGroups() {
            return !!(this.editHasSubcategories
                && this.editData.subcategory
                && this.taxonomy[this.editData.category_id].subcategories[this.editData.subcategory]
                && this.taxonomy[this.editData.category_id].subcategories[this.editData.subcategory].has_groups);
        },
        get editGroupOptions() {
            if (!this.editHasGroups) return [];
            return Object.keys(this.taxonomy[this.editData.category_id].subcategories[this.editData.subcategory].groups || {});
        },
        get editLabelOptions() {
            const cat = this.taxonomy[this.editData.category_id];
            if (!cat) return [];
            if (!cat.has_subcategories) {
                return cat.labels || [];
            }
            if (!this.editData.subcategory || !cat.subcategories[this.editData.subcategory]) return [];
            const sub = cat.subcategories[this.editData.subcategory];
            if (sub.has_groups) {
                if (!this.editData.word_group || !sub.groups[this.editData.word_group]) return [];
                return sub.groups[this.editData.word_group] || [];
            }
            return sub.labels || [];
        },

        onEditCategoryChange() {
            this.editData.subcategory = '';
            this.editData.word_group = '';
            this.editData.title = '';
        },
        onEditSubcategoryChange() {
            this.editData.word_group = '';
            this.editData.title = '';
        },
        onEditGroupChange() {
            this.editData.title = '';
        },

        init() {
            const oldInput = {{ Js::from(\Illuminate\Support\Arr::only(session()->getOldInput(), ['need_form', 'category_id', 'subcategory', 'word_group', 'title', 'priority', 'status'])) }};
            this.addCat = Object.keys(this.taxonomy)[0];
            const editNeed = {{ Js::from($restoredEditNeed) }};
            if (editNeed) {
                this.$nextTick(() => this.openEdit(editNeed, oldInput));
            } else if (oldInput.need_form === 'add') {
                if (this.taxonomy[oldInput.category_id]) this.addCat = oldInput.category_id;
                if (['high', 'medium', 'low'].includes(oldInput.priority)) this.addPriority = oldInput.priority;
                this.$nextTick(() => {
                    this.$dispatch('open-modal', 'add-need-modal');
                    this.addSubcat = this.addSubcategoryOptions.includes(oldInput.subcategory) ? oldInput.subcategory : '';
                    this.$nextTick(() => {
                        this.addGroup = this.addGroupOptions.includes(oldInput.word_group) ? oldInput.word_group : '';
                        this.$nextTick(() => {
                            this.addTitle = (this.taxonomy[this.addCat]?.dynamic || this.addLabelOptions.includes(oldInput.title)) ? oldInput.title : '';
                        });
                    });
                });
            }
        },

        openEdit(need, restored = null) {
            const locked = need.datasets_count > 0 || need.current_count > 0;
            const selection = restored && !locked ? restored : need;
            const selectedCategory = selection.taxonomy_category_id || selection.category_id;
            const catId = this.taxonomy[selectedCategory] ? selectedCategory : Object.keys(this.taxonomy)[0];
            const subcategories = this.taxonomy[catId].subcategories;
            const subcat = subcategories?.[selection.subcategory] ? selection.subcategory : '';
            const group = selection.word_group || selection.group_name || '';
            const wordGroup = subcategories?.[subcat]?.groups?.[group] ? group : '';

            this.editData = {
                id: need.id,
                category_id: catId,
                subcategory: '',
                word_group: '',
                title: '',
                priority: ['high', 'medium', 'low'].includes(restored?.priority) ? restored.priority : need.priority,
                status: ['active', 'fulfilled', 'inactive'].includes(restored?.status) ? restored.status : need.status,
                locked,
                identity: [need.category, need.subcategory, need.group_name, need.title].filter(Boolean).join(' / ')
            };

            this.editModalOpen = true;
            this.$nextTick(() => {
                this.editData.subcategory = subcat;
                this.$nextTick(() => {
                    this.editData.word_group = wordGroup;
                    this.$nextTick(() => {
                        this.editData.title = (this.taxonomy[catId]?.dynamic || this.editLabelOptions.includes(selection.title)) ? selection.title : '';
                    });
                });
            });
        }
    }">
        <x-breadcrumb :items="['Panel Admin' => route('admin.dashboard'), 'Kelola Kebutuhan & Label' => '']" />

        <!-- Validation Errors Alert -->
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold space-y-1">
                <div class="flex items-center gap-2 font-bold">
                    <span class="material-symbols-outlined text-rose-600 text-xl">warning</span>
                    <span>Validasi data gagal. Periksa kembali isian formulir:</span>
                </div>
                <ul class="list-disc list-inside text-rose-700 pl-7">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Kebutuhan & Label Dataset</h1>
                <p class="text-xs text-slate-500 mt-1">Kelola kebutuhan label tetap dan pengajuan Kalimat serta Cerpen.</p>
            </div>
            <x-button variant="primary" icon="add" x-on:click="$dispatch('open-modal', 'add-need-modal')">Tambah Kebutuhan Dataset</x-button>
        </div>

        <!-- CATEGORY & SUBCATEGORY FILTER BAR -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.kebutuhan.index', ['category' => 'all', 'status' => $statusFilter]) }}" class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $categoryFilter === 'all' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                        Semua Kategori
                    </a>
                    @foreach($taxonomyTree as $id => $category)
                        <a href="{{ route('admin.kebutuhan.index', ['category' => $id, 'status' => $statusFilter]) }}" class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $categoryFilter === $id ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                            {{ $category['display_label'] }}
                        </a>
                    @endforeach
                </div>

                <!-- Status Filter Toggle -->
                <div class="flex flex-wrap gap-1.5 bg-slate-50 p-1 rounded-xl border border-slate-200">
                    <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'subcategory' => $subcategoryFilter, 'group' => $groupFilter, 'status' => 'active']) }}" class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $statusFilter === 'active' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-white' }}">
                        Aktif ({{ $activeCount }})
                    </a>
                    <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'subcategory' => $subcategoryFilter, 'group' => $groupFilter, 'status' => 'inactive']) }}" class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $statusFilter === 'inactive' ? 'bg-slate-700 text-white' : 'text-slate-600 hover:bg-white' }}">
                        Nonaktif / Data Lama ({{ $inactiveCount }})
                    </a>
                    <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'subcategory' => $subcategoryFilter, 'group' => $groupFilter, 'status' => 'all']) }}" class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $statusFilter === 'all' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-white' }}">
                        Semua ({{ $activeCount + $inactiveCount }})
                    </a>
                </div>
            </div>

            <!-- Subcategory Filter Pills -->
            @if(!empty($taxonomyTree[$categoryFilter]['subcategories']))
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs">
                    <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Subkategori {{ $taxonomyTree[$categoryFilter]['name'] }}:</span>
                    <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'status' => $statusFilter]) }}" class="px-3 py-1 rounded-lg font-bold transition {{ $subcategoryFilter === 'all' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Semua</a>
                    @foreach(array_keys($taxonomyTree[$categoryFilter]['subcategories']) as $sub)
                        <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'subcategory' => $sub, 'status' => $statusFilter]) }}" class="px-3 py-1 rounded-lg font-bold transition {{ $subcategoryFilter === $sub ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $taxonomyTree[$categoryFilter]['subcategories'][$sub]['name'] }}</a>
                    @endforeach
                </div>
                @if(!empty($taxonomyTree[$categoryFilter]['subcategories'][$subcategoryFilter]['groups']))
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs">
                        <span class="font-bold text-indigo-700 uppercase tracking-wider text-[10px]">Kelompok Kata Benda:</span>
                        <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'subcategory' => $subcategoryFilter, 'status' => $statusFilter]) }}" class="px-3 py-1 rounded-lg font-bold transition {{ $groupFilter === 'all' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }}">Semua Kelompok</a>
                        @foreach(array_keys($taxonomyTree[$categoryFilter]['subcategories'][$subcategoryFilter]['groups']) as $grp)
                            <a href="{{ route('admin.kebutuhan.index', ['category' => $categoryFilter, 'subcategory' => $subcategoryFilter, 'group' => $grp, 'status' => $statusFilter]) }}" class="px-3 py-1 rounded-lg font-bold transition {{ $groupFilter === $grp ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }}">{{ $grp }}</a>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>

        <!-- TABLE PREDEFINED LABELS -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Daftar Kebutuhan & Master Label SIBI</h3>
                <span class="text-xs text-slate-500">Menampilkan: {{ $needs->count() }} Label</span>
            </div>
            <x-table>
                <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Label SIBI</th>
                        <th class="px-5 py-3.5">Kategori Utama</th>
                        <th class="px-5 py-3.5">Subkategori</th>
                        <th class="px-5 py-3.5">Kelompok</th>
                        <th class="px-5 py-3.5">Video Terkumpul</th>
                        <th class="px-5 py-3.5">Prioritas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($needs as $need)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4 font-bold text-slate-900">{{ $need->title }}</td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-extrabold text-[10px]">
                                    {{ \App\Services\SibiTaxonomyService::categoryName($need->category) ?? $need->category }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ \App\Services\SibiTaxonomyService::subcategoryName($need->taxonomy_category_id, $need->subcategory) ?? '-' }}</td>
                            <td class="px-5 py-4">
                                @if(!empty($need->group_name))
                                    <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[10px]">
                                        {{ $need->group_name }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-700 font-bold">
                                {{ $need->current_count }} Video
                            </td>
                            <td class="px-5 py-4">
                                @if(($need->priority->value ?? $need->priority) === 'high')
                                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[10px] font-extrabold">TINGGI</span>
                                @elseif(($need->priority->value ?? $need->priority) === 'medium')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[10px] font-extrabold">SEDANG</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[10px] font-extrabold">RENDAH</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if(($need->status->value ?? $need->status) === 'active')
                                    <x-badge type="active" label="Aktif" />
                                @elseif(($need->status->value ?? $need->status) === 'fulfilled')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">Terpenuhi</span>
                                @else
                                    <x-badge type="inactive" label="Nonaktif" />
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-2">
                                <button type="button" @click="openEdit({{ Js::from($need) }})" class="text-blue-600 font-bold hover:underline">Edit</button>
                                <form action="{{ route('admin.kebutuhan.toggle', $need->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-amber-600 font-bold hover:underline">
                                        {{ ($need->status->value ?? $need->status) === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada label kebutuhan dataset untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
        </div>

        @if($sentenceSubmissions->isNotEmpty())
            <!-- LEGACY SENTENCE SUBMISSIONS REVIEW SECTION -->
            <div id="sentence-section" class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-teal-100 text-teal-700 rounded-xl flex items-center justify-center font-bold">
                            <span class="material-symbols-outlined text-xl">notes</span>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-base">Pengajuan Kalimat</h3>
                            <p class="text-xs text-slate-500">Sampel Kalimat dari kontributor.</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-teal-100 text-teal-800 rounded-full font-bold text-xs">{{ $sentenceSubmissions->count() }} Pengajuan</span>
                </div>

                <x-table>
                    <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">ID</th>
                            <th class="px-5 py-3.5">Kontributor</th>
                            <th class="px-5 py-3.5">Kalimat Bahasa Indonesia</th>
                            <th class="px-5 py-3.5">Tanggal Unggah</th>
                            <th class="px-5 py-3.5">Status Validasi</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($sentenceSubmissions as $ds)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-4 font-bold text-blue-600">#DS-{{ $ds->id }}</td>
                                <td class="px-5 py-4 font-bold text-slate-800">{{ $ds->user->name ?? 'Kontributor' }}</td>
                                <td class="px-5 py-4 text-slate-900 font-medium max-w-xs">"{{ $ds->story_content ?? $ds->title }}"</td>
                                <td class="px-5 py-4 text-slate-500">{{ $ds->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-800">{{ $ds->status->value ?? $ds->status }}</span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('validator.detail', $ds->id) }}" class="text-blue-600 font-bold hover:underline">Tinjau Sampel</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
        @endif

        @if($shortStorySubmissions->isNotEmpty())
            <!-- LEGACY SHORT STORY SUBMISSIONS REVIEW SECTION -->
            <div id="short-story-section" class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-purple-100 text-purple-700 rounded-xl flex items-center justify-center font-bold">
                            <span class="material-symbols-outlined text-xl">auto_stories</span>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-base">Pengajuan Cerpen</h3>
                            <p class="text-xs text-slate-500">Naskah dan sampel Cerpen dari kontributor.</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full font-bold text-xs">{{ $shortStorySubmissions->count() }} Pengajuan</span>
                </div>

                <x-table>
                    <thead class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">ID</th>
                            <th class="px-5 py-3.5">Judul & Label Cerita</th>
                            <th class="px-5 py-3.5">Kontributor</th>
                            <th class="px-5 py-3.5">Ringkasan Naskah Transkrip</th>
                            <th class="px-5 py-3.5">Tanggal Unggah</th>
                            <th class="px-5 py-3.5">Status Validasi</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($shortStorySubmissions as $ds)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-4 font-bold text-blue-600">#DS-{{ $ds->id }}</td>
                                <td class="px-5 py-4 font-bold text-slate-900">
                                    {{ $ds->title }}
                                    <span class="block text-[11px] text-purple-700 font-semibold">Tag: "{{ $ds->sign_label }}"</span>
                                </td>
                                <td class="px-5 py-4 text-slate-800">{{ $ds->user->name ?? 'Kontributor' }}</td>
                                <td class="px-5 py-4 text-slate-600 italic max-w-xs truncate">"{{ Str::limit($ds->story_content ?? $ds->description, 80) }}"</td>
                                <td class="px-5 py-4 text-slate-500">{{ $ds->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-800">{{ $ds->status->value ?? $ds->status }}</span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('validator.detail', $ds->id) }}" class="text-blue-600 font-bold hover:underline">Tinjau Sampel</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
        @endif

        <!-- MODAL TAMBAH KEBUTUHAN DATASET (DEPENDENT DROPDOWNS) -->
        <x-modal name="add-need-modal" title="Tambah Kebutuhan Dataset SIBI">
            <form action="{{ route('admin.kebutuhan.store') }}" method="POST" class="space-y-4">
                <input type="hidden" name="need_form" value="add">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kategori Utama</label>
                    <select name="category_id" x-model="addCat" @change="onAddCategoryChange()" required class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                        @foreach($taxonomyTree as $id => $category)
                            <option value="{{ $id }}">{{ $category['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="addHasSubcategories" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Subkategori</label>
                    <select name="subcategory" x-model="addSubcat" @change="onAddSubcategoryChange()" :required="addHasSubcategories" :disabled="!addHasSubcategories" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                        <option value="">-- Pilih Subkategori --</option>
                        <template x-for="sub in addSubcategoryOptions" :key="sub">
                            <option :value="sub" x-text="taxonomy[addCat].subcategories[sub].name"></option>
                        </template>
                    </select>
                </div>

                <div x-show="addHasGroups" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kelompok (Kata Benda)</label>
                    <select name="word_group" x-model="addGroup" @change="onAddGroupChange()" :required="addHasGroups" :disabled="!addHasGroups" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                        <option value="">-- Pilih Kelompok --</option>
                        <template x-for="grp in addGroupOptions" :key="grp">
                            <option :value="grp" x-text="grp"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Label SIBI Resmi</label>
                    <input type="text" name="title" x-model="addTitle" maxlength="255" x-show="taxonomy[addCat]?.dynamic" :required="!!taxonomy[addCat]?.dynamic" :disabled="!taxonomy[addCat]?.dynamic" class="w-full rounded-xl border-slate-300 text-xs">
                            <select name="title" x-model="addTitle" x-show="!taxonomy[addCat]?.dynamic" :required="!taxonomy[addCat]?.dynamic" :disabled="!!taxonomy[addCat]?.dynamic" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                        <option value="">-- Pilih Label --</option>
                        <template x-for="lbl in addLabelOptions" :key="lbl">
                            <option :value="lbl" x-text="lbl"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Prioritas</label>
                    <select name="priority" x-model="addPriority" required class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                        <option value="high" selected>Tinggi</option>
                        <option value="medium">Sedang</option>
                        <option value="low">Rendah</option>
                    </select>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <x-button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'add-need-modal')">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan Kebutuhan</x-button>
                </div>
            </form>
        </x-modal>

        <!-- MODAL EDIT KEBUTUHAN DATASET (DEPENDENT DROPDOWNS) -->
        <div x-show="editModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" @click="editModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div x-show="editModalOpen" x-transition class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100 p-6 space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Edit Kebutuhan Dataset SIBI</h3>

                    <div x-show="editData.locked" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 font-semibold">
                        <span x-text="editData.identity"></span>
                        <p>Identitas kebutuhan dikunci karena sudah memiliki video.</p>
                    </div>

                    <form :action="'/admin/kebutuhan/' + editData.id" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <fieldset x-show="!editData.locked" :disabled="editData.locked" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kategori Utama</label>
                            <select name="category_id" x-model="editData.category_id" @change="onEditCategoryChange()" required class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                                @foreach($taxonomyTree as $id => $category)
                                    <option value="{{ $id }}">{{ $category['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="editHasSubcategories">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Subkategori</label>
                            <select name="subcategory" x-model="editData.subcategory" @change="onEditSubcategoryChange()" :required="editHasSubcategories" :disabled="!editHasSubcategories" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                                <option value="">-- Pilih Subkategori --</option>
                                <template x-for="sub in editSubcategoryOptions" :key="sub">
                                    <option :value="sub" x-text="taxonomy[editData.category_id].subcategories[sub].name"></option>
                                </template>
                            </select>
                        </div>

                        <div x-show="editHasGroups">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kelompok (Kata Benda)</label>
                            <select name="word_group" x-model="editData.word_group" @change="onEditGroupChange()" :required="editHasGroups" :disabled="!editHasGroups" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                                <option value="">-- Pilih Kelompok --</option>
                                <template x-for="grp in editGroupOptions" :key="grp">
                                    <option :value="grp" x-text="grp"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Label SIBI Resmi</label>
                            <input type="text" name="title" x-model="editData.title" maxlength="255" x-show="taxonomy[editData.category_id]?.dynamic" :required="!!taxonomy[editData.category_id]?.dynamic" :disabled="!taxonomy[editData.category_id]?.dynamic" class="w-full rounded-xl border-slate-300 text-xs">
                            <select name="title" x-model="editData.title" x-show="!taxonomy[editData.category_id]?.dynamic" :required="!taxonomy[editData.category_id]?.dynamic" :disabled="!!taxonomy[editData.category_id]?.dynamic" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                                <option value="">-- Pilih Label --</option>
                                <template x-for="lbl in editLabelOptions" :key="lbl">
                                    <option :value="lbl" x-text="lbl"></option>
                                </template>
                            </select>
                        </div>

                        </fieldset>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Prioritas</label>
                                <select name="priority" x-model="editData.priority" required class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                                    <option value="high">Tinggi</option>
                                    <option value="medium">Sedang</option>
                                    <option value="low">Rendah</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status</label>
                                <select name="status" x-model="editData.status" required class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-blue-600 outline-none">
                                    <option value="active">Aktif</option>
                                    <option value="fulfilled">Terpenuhi</option>
                                    <option value="inactive">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl font-bold text-xs hover:bg-slate-200">Batal</button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl font-bold text-xs hover:bg-blue-700 shadow-md">Simpan Pembaruan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
