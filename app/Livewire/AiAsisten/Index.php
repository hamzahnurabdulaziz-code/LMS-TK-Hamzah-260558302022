<?php

namespace App\Livewire\AiAsisten;

use App\Livewire\AiAsistenRealtime;

class Index extends AiAsistenRealtime
{
    public function render()
    {
        $allowedKelasIds = \App\Models\Kelas::authorizedIdsFor(\Illuminate\Support\Facades\Auth::user());
        $siswaQuery = \App\Models\Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
            ->with('kelasModel:id,nama_kelas')
            ->orderBy('nama_lengkap');
        if ($allowedKelasIds !== null) {
            $siswaQuery->whereIn('kelas_id', empty($allowedKelasIds) ? [-1] : $allowedKelasIds);
        }

        $siswas = $siswaQuery->get();
        $aspekList = \App\Models\PerkembanganSiswa::ASPEK_LIST;

        $hasGemini = !empty(\App\Services\GeminiAiService::getActiveKey($this->custom_api_key));

        return view('livewire.ai-asisten.index', [
            'siswas' => $siswas,
            'aspekList' => $aspekList,
            'hasGemini' => $hasGemini,
        ]);
    }
}
