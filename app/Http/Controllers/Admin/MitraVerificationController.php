<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\Admin\MitraAlreadyProcessedException;
use App\Exceptions\Admin\MitraBlockedByChecksException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveMitraRequest;
use App\Http\Requests\Admin\RejectMitraRequest;
use App\Models\AuditLog;
use App\Models\MitraProfile;
use App\Services\Admin\MitraVerificationService;
use App\Services\Admin\MitraDataChecks;
use App\Support\Media;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MitraVerificationController extends Controller
{
    private const DOCUMENT_LABELS = [
        'ktp' => ['KTP', true],
        'npwp' => ['NPWP', false],
        'nib' => ['NIB', false],
        'sewa' => ['Sewa lahan', false],
    ];

    public function __construct(
        private MitraVerificationService $service,
        private MitraDataChecks $checks,
    ) {
    }

    public function show(MitraProfile $mitra): View
    {
        Gate::authorize('review', $mitra);

        $mitra->load(['user', 'reviewer']);
        $checks = $this->checks->run($mitra);

        return view('admin.verifikasi.show', [
            'mitra' => $mitra,
            'documents' => $this->documents($mitra),
            'history'   => $this->service->history($mitra),
            'checks'    => $checks,
            'blocked'   => $this->checks->isBlocked($checks),
        ]);
    }

    public function index(): View
    {
        Gate::authorize('viewAny', MitraProfile::class);

        return view('admin.verifikasi.index');
    }

    public function approve(ApproveMitraRequest $request, MitraProfile $mitra): RedirectResponse
    {
        try {
            $this->service->approve($mitra, $request->user(), $request->validated('checklist'));
        } catch (MitraAlreadyProcessedException $e) {
            return $this->backToList()->with('error', $e->getMessage());
        } catch (MitraBlockedByChecksException $e) {
            // Tetap di halaman detail: masalahnya ada di data pengajuan ini
            return redirect()->route('admin.verifikasi.show', $mitra)->with('error', $e->getMessage());
        }

        return $this->backToList()->with('success', "Mitra {$this->nameOf($mitra)} disetujui.");
    }

    public function reject(RejectMitraRequest $request, MitraProfile $mitra): RedirectResponse
    {
        try {
            $this->service->reject(
                $mitra,
                $request->user(),
                $request->validated('alasan_penolakan'),
                $request->validated('checklist') ?? [],
            );
        } catch (MitraAlreadyProcessedException $e) {
            return $this->backToList()->with('error', $e->getMessage());
        }

        return $this->backToList()->with('success', "Pendaftaran {$this->nameOf($mitra)} ditolak.");
    }

    /** Membuka berkas legalitas dari disk privat. Hanya admin; setiap pembukaan dicatat. */
    public function document(Request $request, MitraProfile $mitra, string $type): StreamedResponse
    {
        Gate::authorize('review', $mitra);

        $path = $mitra->documentPath($type);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(Media::privateDisk());

        abort_if(! $path || ! $disk->exists($path), 404, 'Berkas tidak ditemukan.');

        AuditLog::record($request->user(), 'MitraProfile', $mitra->id, 'lihat_dokumen', null, null, "Membuka berkas {$type}.");

        return $disk->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function reveal(Request $request, MitraProfile $mitra, string $field): JsonResponse
    {
        Gate::authorize('review', $mitra);
        abort_unless(array_key_exists($field, MitraProfile::SENSITIVE), 404);

        AuditLog::record($request->user(), 'MitraProfile', $mitra->id, 'lihat_data', null, null, "Menampilkan {$field} lengkap.");

        return response()
            ->json(['value' => $mitra->{MitraProfile::SENSITIVE[$field]}])
            ->header('Cache-Control', 'no-store');
    }

    private function documents(MitraProfile $mitra): Collection
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(Media::privateDisk());

        return collect(self::DOCUMENT_LABELS)->map(function (array $meta, string $key) use ($mitra, $disk) {
            $path = $mitra->documentPath($key);
            $available = $path && $disk->exists($path);

            return [
                'key' => $key,
                'label' => $meta[0],
                'required' => $meta[1],
                'available' => (bool) $available,
                'url' => $available ? route('admin.verifikasi.document', [$mitra, $key]) : null,
                'type' => $available && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : 'image',
                'size' => $available ? Number::fileSize($disk->size($path), 1) : null,
            ];
        })->values();
    }

    private function nameOf(MitraProfile $mitra): string
    {
        return $mitra->nama_usaha ?: "#{$mitra->id}";
    }

    private function backToList(): RedirectResponse
    {
        return redirect()->route(
            Route::has('admin.verifikasi.index') ? 'admin.verifikasi.index' : 'admin.dashboard'
        );
    }
}
