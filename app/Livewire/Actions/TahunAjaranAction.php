<?php

namespace App\Livewire\Actions;

use App\Models\AuditLog;
use App\Models\TahunAjaran;
use App\Support\AcademicValidationRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TahunAjaranAction
{
    public function store(Request $request)
    {
        Gate::authorize('create', TahunAjaran::class);

        $validated = $request->validate(AcademicValidationRules::tahunAjaranRules());
        $validated = array_merge($validated, AcademicValidationRules::resolveDefaultTahunAjaranDates(
            $validated['nama'],
            $validated['tanggal_mulai'] ?? null,
            $validated['tanggal_selesai'] ?? null
        ));

        $ta = DB::transaction(function () use ($validated) {
            if ($validated['status'] === 'aktif') {
                TahunAjaran::where('status', 'aktif')->lockForUpdate()->update(['status' => 'arsip']);
            }

            $ta = TahunAjaran::create($validated);
            TahunAjaran::flushActiveCache();
            AuditLog::log('create', 'tahun_ajarans', $ta->id, "Menambahkan tahun ajaran baru: {$ta->nama}");

            return $ta;
        });

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$ta->nama} berhasil ditambahkan!");
    }

    public function update(Request $request, TahunAjaran $tahunAjaran)
    {
        Gate::authorize('update', $tahunAjaran);

        $validated = $request->validate(AcademicValidationRules::tahunAjaranRules($tahunAjaran->id));
        $validated = array_merge($validated, AcademicValidationRules::resolveDefaultTahunAjaranDates(
            $validated['nama'],
            $validated['tanggal_mulai'] ?? null,
            $validated['tanggal_selesai'] ?? null
        ));

        $error = DB::transaction(function () use ($tahunAjaran, $validated) {
            $locked = TahunAjaran::lockForUpdate()->findOrFail($tahunAjaran->id);

            if ($locked->status === 'aktif' && $validated['status'] !== 'aktif') {
                $otherActiveExists = TahunAjaran::where('id', '!=', $locked->id)
                    ->where('status', 'aktif')
                    ->exists();
                if (!$otherActiveExists) {
                    return 'Tidak dapat menonaktifkan satu-satunya Tahun Ajaran aktif. Aktifkan tahun ajaran lain terlebih dahulu.';
                }
            }

            if ($validated['status'] === 'aktif' && $locked->status !== 'aktif') {
                TahunAjaran::where('id', '!=', $locked->id)
                    ->where('status', 'aktif')
                    ->update(['status' => 'arsip']);
            }

            $locked->update($validated);
            TahunAjaran::flushActiveCache();
            AuditLog::log('update', 'tahun_ajarans', $locked->id, "Memperbarui tahun ajaran: {$locked->nama}");

            return null;
        });

        if ($error !== null) {
            return redirect()->route('tahun-ajaran.index')->with('error', $error);
        }

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$tahunAjaran->nama} berhasil diperbarui!");
    }

    public function activate(TahunAjaran $tahunAjaran)
    {
        Gate::authorize('update', $tahunAjaran);

        DB::transaction(function () use ($tahunAjaran) {
            $locked = TahunAjaran::lockForUpdate()->findOrFail($tahunAjaran->id);
            TahunAjaran::where('id', '!=', $locked->id)
                ->where('status', 'aktif')
                ->update(['status' => 'arsip']);
            $locked->update(['status' => 'aktif']);
            TahunAjaran::flushActiveCache();

            AuditLog::log('update', 'tahun_ajarans', $locked->id, "Mengaktifkan tahun ajaran: {$locked->nama}");
        });

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$tahunAjaran->nama} kini menjadi tahun ajaran aktif!");
    }

    public function destroy(TahunAjaran $tahunAjaran)
    {
        Gate::authorize('delete', $tahunAjaran);

        if ($tahunAjaran->status === 'aktif') {
            return redirect()->route('tahun-ajaran.index')->with('error', "Tahun ajaran aktif {$tahunAjaran->nama} tidak dapat dihapus.");
        }

        if (
            $tahunAjaran->kelas()->exists()
            || $tahunAjaran->siswaKelas()->exists()
            || $tahunAjaran->raporSiswas()->exists()
            || $tahunAjaran->kegiatans()->exists()
        ) {
            return redirect()->route('tahun-ajaran.index')->with('error', "Tahun ajaran {$tahunAjaran->nama} tidak dapat dihapus karena memiliki data kelas, rapor, kegiatan, atau riwayat santri.");
        }

        $nama = $tahunAjaran->nama;
        $tahunAjaran->delete();
        TahunAjaran::flushActiveCache();
        AuditLog::log('delete', 'tahun_ajarans', null, "Menghapus tahun ajaran: {$nama}");

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$nama} berhasil dihapus.");
    }
}
