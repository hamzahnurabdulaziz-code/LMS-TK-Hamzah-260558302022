<?php

namespace App\Livewire\AiAsisten;

use App\Livewire\AiAsistenRealtime;

class Index extends AiAsistenRealtime
{
    public function render()
    {
        $siswas = \App\Models\Siswa::with('kelasModel')->orderBy('nama_lengkap')->get();
        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif & Logika',
            'Bahasa & Literasi',
            'Sosial Emosional & Kemandirian',
            'Seni & Kreativitas',
        ];

        $hasGemini = !empty(\App\Services\GeminiAiService::getActiveKey($this->custom_api_key));

        return view('livewire.ai-asisten.index', [
            'siswas' => $siswas,
            'aspekList' => $aspekList,
            'hasGemini' => $hasGemini,
        ]);
    }
}
