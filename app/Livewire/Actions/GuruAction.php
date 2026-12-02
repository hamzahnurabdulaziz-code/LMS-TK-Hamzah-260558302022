<?php

namespace App\Livewire\Actions;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Services\GuruExcelService;
use App\Services\GuruManagementService;
use App\Services\SimplePdfReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GuruAction
{
    public function __construct(
        private readonly GuruManagementService $guruService,
        private readonly GuruExcelService $excelService,
        private readonly SimplePdfReportService $pdfService
    ) {
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Guru::class);

        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', 'unique:gurus,nip'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:100', 'unique:gurus,email', 'unique:users,email'],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
            'jabatan' => ['required', 'string', 'max:100'],
            'tanggal_mulai_mengajar' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['aktif', 'tidak_aktif', 'arsip', 'nonaktif'])],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'foto.mimes' => 'Format foto guru harus berupa berkas JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto guru maksimal 2 MB.',
        ]);

        if (!isset($validated['status'])) {
            $isActive = $request->has('is_active') ? (bool) $request->is_active : true;
            $validated['status'] = $isActive ? 'aktif' : 'tidak_aktif';
        }

        $this->guruService->createGuru(
            $validated,
            $request->file('foto'),
            $request->boolean('send_invitation'),
            $request->user()
        );

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(Request $request, Guru $guru)
    {
        Gate::authorize('update', $guru);

        $emailUniqueUserRule = $guru->user_id
            ? Rule::unique('users', 'email')->ignore($guru->user_id)
            : Rule::unique('users', 'email');

        $validated = $request->validate([
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('gurus', 'nip')->ignore($guru->id),
            ],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('gurus', 'email')->ignore($guru->id),
                $emailUniqueUserRule,
            ],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
            'jabatan' => ['required', 'string', 'max:100'],
            'tanggal_mulai_mengajar' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['aktif', 'tidak_aktif', 'arsip', 'nonaktif'])],
            'foto' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'foto.mimes' => 'Format foto guru harus berupa berkas JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto guru maksimal 2 MB.',
        ]);

        if (!isset($validated['status'])) {
            $isActive = $request->has('is_active') ? (bool) $request->is_active : (bool) $guru->is_active;
            $validated['status'] = $isActive ? 'aktif' : 'tidak_aktif';
        }

        $this->guruService->updateGuru($guru, $validated, $request->file('foto'), $request->user());

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru)
    {
        Gate::authorize('delete', $guru);

        $result = $this->guruService->deletePermanently($guru, Auth::user());

        if (!$result['deleted']) {
            return redirect()
                ->route('gurus.index')
                ->with('error', 'Penghapusan ditolak: ' . $result['reason']);
        }

        return redirect()
            ->route('gurus.index')
            ->with('success', $result['reason']);
    }

    public function downloadTemplate()
    {
        Gate::authorize('import', Guru::class);

        $binary = $this->excelService->generateTemplateXlsx();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template_import_guru_tkit_alkautsar.xlsx"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function exportExcel(Request $request)
    {
        Gate::authorize('export', Guru::class);

        $gurus = $this->filteredGurusQuery($request)->orderBy('nama_lengkap')->get();
        $binary = $this->excelService->exportGurusXlsx($gurus);

        $statusTag = $request->string('status')->toString() ?: 'semua';
        $filename = 'data_guru_tkit_alkautsar_' . preg_replace('/[^a-z0-9_-]/i', '_', $statusTag) . '_' . date('Ymd_His') . '.xlsx';

        AuditLog::log('export', 'gurus', null, "Export Excel data guru (filter: {$statusTag}, total: {$gurus->count()})", Auth::id());

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function downloadPdf(Request $request)
    {
        Gate::authorize('viewAny', Guru::class);

        $gurus = $this->filteredGurusQuery($request)->orderBy('nama_lengkap')->get();
        $pdfBinary = $this->pdfService->generateGuruRekapPdf($gurus);

        AuditLog::log('export', 'gurus', null, "Unduh PDF Rekapitulasi Data Guru (total: {$gurus->count()})", Auth::id());

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="rekap_data_guru_tkit_alkautsar_' . date('Ymd') . '.pdf"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function filteredGurusQuery(Request $request)
    {
        $query = Guru::with(['kelasAmpuan.tahunAjaran']);

        $idsParam = trim((string) $request->query('ids', ''));
        if ($idsParam !== '') {
            $ids = array_filter(array_map('intval', explode(',', $idsParam)));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        $status = $request->query('status', '');
        if ($status === 'aktif') {
            $query->where('is_active', true)->where('status', 'aktif');
        } elseif ($status === 'tidak_aktif') {
            $query->where(function ($q) {
                $q->where('is_active', false)->orWhere('status', 'tidak_aktif');
            })->where('status', '!=', 'arsip');
        } elseif ($status === 'arsip') {
            $query->where('status', 'arsip');
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', '%' . $search . '%')
                    ->orWhere('nip', 'like', '%' . $search . '%')
                    ->orWhere('jabatan', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $jabatan = trim((string) $request->query('jabatan', ''));
        if ($jabatan !== '') {
            $query->where('jabatan', $jabatan);
        }

        $kelasId = $request->query('kelas_id');
        if (!empty($kelasId)) {
            $query->whereHas('kelasAmpuan', fn ($q) => $q->where('kelas.id', (int) $kelasId));
        }

        $taId = $request->query('tahun_ajaran_id');
        if (!empty($taId)) {
            $query->whereHas('riwayatMengajars', fn ($q) => $q->where('tahun_ajaran_id', (int) $taId));
        }

        return $query;
    }
}
