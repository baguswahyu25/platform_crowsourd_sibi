<div class="my-4 grid gap-3 sm:grid-cols-3">
    @foreach([
        'Percobaan pemeriksaan tercatat' => $attempts->sum(),
        'Lolos teknis tercatat' => $attempts->get('passed', 0),
        'Gagal kualitas tercatat' => $attempts->get('quality_failed', 0),
        'Gangguan sistem tercatat' => $attempts->get('system_error', 0),
        'Menunggu pakar' => $datasets->where('status.value', 'waiting_expert_validation')->count(),
        'Ditolak pakar' => $datasets->where('status.value', 'rejected')->count(),
        'Disetujui dengan bukti validasi berlapis' => $approvedCount,
        'Dataset tersimpan' => $datasets->count(),
        'Pencapaian target pengumpulan' => 'Belum ada target',
        'Pengguna platform (semua kategori)' => $userCount,
        'Kebutuhan dataset' => $needCount,
    ] as $label => $value)
        <article class="rounded-xl border border-slate-200 p-3">
            <p class="text-xs text-slate-600">{{ $label }}</p>
            <p class="text-lg font-bold">{{ $value }}</p>
        </article>
    @endforeach
</div>
