<?php

namespace App\Livewire\AiAsisten;

use App\Livewire\AiAsistenRealtime;

class Index extends AiAsistenRealtime
{
    public function render()
    {
        $siswas = \App\Models\Siswa::select(['id', 'nama_lengkap', 'nis', 'kelas_id'])
            ->with('kelasModel:id,nama_kelas')
            ->orderBy('nama_lengkap')
            ->get();
        $aspekList = \App\Models\PerkembanganSiswa::ASPEK_LIST;

        $hasGemini = !empty(\App\Services\GeminiAiService::getActiveKey($this->custom_api_key));

        return view('livewire.ai-asisten.index', [
            'siswas' => $siswas,
            'aspekList' => $aspekList,
            'hasGemini' => $hasGemini,
        ]);
    }
}
