<div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-6">
    <div>
        <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Panduan Perekaman Video</h3>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pastikan video memenuhi 4 kriteria berikut sebelum diunggah.</p>
    </div>

    <!-- 4 Prescribed Guidelines -->
    <ul class="space-y-4 text-xs">
        <li class="flex items-start space-x-3.5">
            <span class="material-symbols-outlined text-blue-600 text-lg shrink-0 mt-0.5">light_mode</span>
            <div>
                <h4 class="font-bold text-slate-900">1. Pencahayaan</h4>
                <p class="text-slate-500 mt-0.5 leading-relaxed">Pastikan pencahayaan cukup sehingga wajah, tangan, dan gerakan terlihat dengan jelas. Hindari kondisi terlalu gelap atau terlalu terang.</p>
            </div>
        </li>
        <li class="flex items-start space-x-3.5">
            <span class="material-symbols-outlined text-blue-600 text-lg shrink-0 mt-0.5">high_quality</span>
            <div>
                <h4 class="font-bold text-slate-900">2. Ketajaman Video</h4>
                <p class="text-slate-500 mt-0.5 leading-relaxed">Pastikan video tidak buram atau blur. Kamera harus menghasilkan gambar yang cukup jelas agar gerakan dapat terlihat.</p>
            </div>
        </li>
        <li class="flex items-start space-x-3.5">
            <span class="material-symbols-outlined text-blue-600 text-lg shrink-0 mt-0.5">slow_motion_video</span>
            <div>
                <h4 class="font-bold text-slate-900">3. Kelancaran Video</h4>
                <p class="text-slate-500 mt-0.5 leading-relaxed">Pastikan video direkam dengan lancar dan tidak mengalami macet, freeze, atau patah-patah secara berlebihan.</p>
            </div>
        </li>
        <li class="flex items-start space-x-3.5">
            <span class="material-symbols-outlined text-blue-600 text-lg shrink-0 mt-0.5">movie</span>
            <div>
                <h4 class="font-bold text-slate-900">4. Resolusi dan Frame Rate</h4>
                <p class="text-slate-500 mt-0.5 leading-relaxed">Gunakan video dengan resolusi dan frame rate yang memadai agar gerakan dapat direkam dan dilihat dengan jelas.</p>
            </div>
        </li>
    </ul>

    <!-- Note Box (Catatan Penting) -->
    <div class="p-4 bg-blue-50/80 border border-blue-100 rounded-2xl space-y-1">
        <h5 class="text-xs font-bold text-blue-800 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm">info</span>
            Catatan penting:
        </h5>
        <p class="text-[11px] text-slate-600 leading-relaxed">
            Video yang tidak memenuhi salah satu atau beberapa kriteria akan mendapatkan informasi hasil pemeriksaan dan kontributor dapat melakukan upload ulang sebelum video diteruskan ke tahap validasi pakar SIBI.
        </p>
    </div>

    <!-- Stepper Footer -->
    <style>
        @container (max-width: 239px) {
            .video-guidelines-flow { display: none; }
        }
    </style>
    <div style="container-type: inline-size">
        <div class="video-guidelines-flow pt-4 border-t border-slate-100 flex items-center justify-between text-center text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
            <div class="flex flex-col items-center gap-1">
                <span class="material-symbols-outlined text-sm">cloud_upload</span>
                <span>UNGGAH</span>
            </div>
            <span class="material-symbols-outlined text-xs">chevron_right</span>
            <div class="flex flex-col items-center gap-1 text-blue-600 font-black">
                <span class="material-symbols-outlined text-sm">document_scanner</span>
                <span>VALIDASI AWAL</span>
            </div>
            <span class="material-symbols-outlined text-xs">chevron_right</span>
            <div class="flex flex-col items-center gap-1">
                <span class="material-symbols-outlined text-sm">verified_user</span>
                <span>VALIDASI PAKAR</span>
            </div>
            <span class="material-symbols-outlined text-xs">chevron_right</span>
            <div class="flex flex-col items-center gap-1">
                <span class="material-symbols-outlined text-sm">database</span>
                <span>REPOSITORI</span>
            </div>
        </div>
    </div>
</div>
