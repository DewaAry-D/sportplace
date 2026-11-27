<x-layouts.mitra title="Profil & Legalitas — SportPlace" heading="Profil & Legalitas">
    <div class="space-y-6">
        {{-- 1. Header & Status Verifikasi --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-slate-100">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-xl font-bold text-slate-900">{{ $profile->nama_usaha }}</h2>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-[#0B7B69] border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0B7B69]"></span>
                            Terverifikasi
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1.5">
                        @if ($profile->reviewed_at)
                            Disetujui pada {{ $profile->reviewed_at->format('d M Y • H:i') }} WIB
                            @if ($profile->reviewer)
                                oleh {{ $profile->reviewer->name }}
                            @endif
                        @else
                            Akun mitra aktif dan terverifikasi.
                        @endif
                    </p>
                </div>

                <a
                    href="{{ route('mitra.dashboard') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Kembali ke Dashboard
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-5 text-sm">
                <div>
                    <span class="text-xs text-slate-400 block mb-0.5">Nama Pemilik Akun</span>
                    <span class="font-semibold text-slate-900">{{ $user->name }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-400 block mb-0.5">Email Terdaftar</span>
                    <span class="font-semibold text-slate-900">{{ $user->email }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-400 block mb-0.5">Nomor HP / WhatsApp</span>
                    <span class="font-semibold text-slate-900">{{ $user->no_hp ?: '-' }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- 2. Informasi Usaha & Identitas --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100 mb-4">
                    Informasi Usaha & Identitas
                </h3>

                <dl class="space-y-3.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Bentuk Badan Usaha</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $profile->bentuk_badan_usaha ?: '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Kota Operasional</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $profile->kota_operasional ?: '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">NIK Pemilik</dt>
                        <dd class="font-semibold text-slate-900 text-right tabular-nums">{{ $profile->maskedValue('nik') ?: '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">NPWP</dt>
                        <dd class="font-semibold text-slate-900 text-right tabular-nums">{{ $profile->maskedValue('npwp') ?: '-' }}</dd>
                    </div>
                    <div class="pt-2 border-t border-slate-100">
                        <dt class="text-slate-500 mb-1">Deskripsi Usaha</dt>
                        <dd class="text-slate-700 leading-relaxed">{{ $profile->deskripsi_usaha ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- 3. Rekening Pencairan Dana --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100 mb-4">
                    Rekening Pencairan Dana
                </h3>

                <dl class="space-y-3.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Nama Bank</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $profile->bank_nama ?: '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Nomor Rekening</dt>
                        <dd class="font-semibold text-slate-900 text-right tabular-nums">{{ $profile->maskedAccountNumber() ?: '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Nama Pemilik Rekening</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $profile->nama_rekening ?: '-' }}</dd>
                    </div>
                </dl>

                <div class="mt-6 p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80 text-xs text-[#0B7B69] leading-relaxed">
                    Data sensitif (NIK, NPWP, dan nomor rekening) disamarkan untuk keamanan. Hubungi tim SportPlace jika memerlukan pembaruan data rekening atau legalitas.
                </div>
            </div>
        </div>

        {{-- 4. Dokumen Legalitas --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100 mb-4">
                Dokumen Legalitas
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($documents as $doc)
                    <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate">{{ $doc['label'] }}</p>
                            <div class="mt-1 flex items-center gap-2">
                                @if ($doc['uploaded'])
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-[#0B7B69] border border-emerald-200">
                                        Terunggah
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                        Belum diunggah
                                    </span>
                                @endif
                                @if ($doc['required'])
                                    <span class="text-[11px] text-slate-400">Wajib</span>
                                @else
                                    <span class="text-[11px] text-slate-400">Opsional</span>
                                @endif
                            </div>
                        </div>

                        @if ($doc['uploaded'] && $doc['download_url'])
                            <a
                                href="{{ $doc['download_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#0B7B69] hover:bg-[#086354] text-white text-xs font-semibold transition"
                            >
                                Lihat / Unduh
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.mitra>
