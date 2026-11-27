<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const DOCUMENT_META = [
        'ktp' => ['label' => 'KTP Pemilik', 'required' => true],
        'npwp' => ['label' => 'NPWP', 'required' => false],
        'nib' => ['label' => 'NIB / Izin Usaha', 'required' => false],
        'sewa' => ['label' => 'Bukti Kepemilikan / Sewa Lahan', 'required' => false],
    ];

    /**
     * Menampilkan halaman Profil & Legalitas mitra yang sudah terverifikasi.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->mitraProfile()->with('reviewer')->firstOrFail();

        $documents = collect(self::DOCUMENT_META)->map(function (array $meta, string $key) use ($profile) {
            $uploaded = ! empty($profile->documentPath($key));

            return [
                'key' => $key,
                'label' => $meta['label'],
                'required' => $meta['required'],
                'uploaded' => $uploaded,
                'download_url' => $uploaded ? route('mitra.document.download', ['type' => $key]) : null,
            ];
        })->values()->all();

        return view('mitra.profile.index', compact('user', 'profile', 'documents'));
    }
}
