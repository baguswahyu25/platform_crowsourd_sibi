<template x-if="isDynamic">
    <div class="space-y-4">
        <template x-if="activeCategory === 'sentence'">
            <div class="space-y-4">
                <label class="block text-sm font-bold text-slate-700">
                    Teks kalimat
                    <textarea name="sentence_content" x-model="sentenceContent" rows="4" required class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea>
                </label>
                <label class="block text-sm font-bold text-slate-700">
                    Label kalimat
                    <input type="text" name="sign_label" x-model="dynamicLabel" maxlength="255" :required="Array.from(String(sentenceContent ?? '')).length > 255" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    <span class="text-xs font-normal text-slate-500">Jika dikosongkan, teks kalimat dipakai sebagai label. Isi label singkat jika teks melebihi 255 karakter.</span>
                </label>
            </div>
        </template>
        <template x-if="activeCategory === 'short_story'">
            <div class="space-y-4">
                <label class="block text-sm font-bold text-slate-700">
                    Judul cerpen
                    <input type="text" name="title" x-model="dynamicTitle" maxlength="255" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>
                <label class="block text-sm font-bold text-slate-700">
                    Label cerpen
                    <input type="text" name="sign_label" x-model="dynamicLabel" maxlength="255" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>
                <label class="block text-sm font-bold text-slate-700">
                    Teks cerita
                    <textarea name="story_content" x-model="storyContent" rows="6" required class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea>
                </label>
            </div>
        </template>
    </div>
</template>
