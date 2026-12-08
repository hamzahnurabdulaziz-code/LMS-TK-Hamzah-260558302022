<?php

namespace App\Livewire\Actions;

use App\Models\Siswa;
use App\Services\GeminiAiService;
use Illuminate\Http\Request;

class AiAsistenAction
{
    protected GeminiAiService $geminiService;

    public function __construct(GeminiAiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    public function generate(Request $request)
    {
        $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'aspek_perkembangan' => 'required|string',
            'catatan_kasar' => 'required|string|min:3',
            'tone' => 'nullable|string|in:islami,formal,ringkas',
            'api_key' => 'nullable|string',
        ]);

        $user = \Illuminate\Support\Facades\Auth::user();
        $siswa = Siswa::with('kelasModel')->findOrFail($request->siswa_id);
        \App\Models\PerkembanganSiswa::authorizeClassAccess($user, $siswa);
        $aspek = $request->aspek_perkembangan;
        $draft = trim($request->catatan_kasar);
        $tone = $request->input('tone', 'islami');
        $customKey = ($user && $user->isAdmin()) ? $request->input('api_key') : null;

        $result = $this->geminiService->rapikanCatatan(
            $siswa->nama_panggilan ?: $siswa->nama_lengkap,
            $aspek,
            $draft,
            $tone,
            $customKey
        );

        return response()->json([
            'status' => 'success',
            'source' => $result['source'] ?? 'pedagogical-engine',
            'model' => $result['model'] ?? 'default',
            'siswa_nama' => $siswa->nama_lengkap,
            'panggilan' => $result['panggilan'] ?? $siswa->nama_lengkap,
            'aspek' => $aspek,
            'catatan_terapikan' => $result['catatan_terapikan'],
            'rekomendasi_ai' => $result['rekomendasi_ai'],
        ]);
    }

    public function generatePengumuman(Request $request)
    {
        $request->validate([
            'topik' => 'required|string|min:4',
            'detail' => 'required|string|min:5',
            'kategori' => 'nullable|string',
            'target' => 'nullable|string|in:Semua,Wali Murid,Guru',
            'api_key' => 'nullable|string',
        ]);

        $user = \Illuminate\Support\Facades\Auth::user();
        $result = $this->geminiService->susunPengumuman(
            $request->input('kategori', 'Kegiatan'),
            $request->input('topik'),
            $request->input('detail'),
            $request->input('target', 'Semua'),
            ($user && $user->isAdmin()) ? $request->input('api_key') : null
        );

        return response()->json($result);
    }

    public function tanyaFaq(Request $request)
    {
        $request->validate([
            'pertanyaan' => 'required|string|min:3',
            'api_key' => 'nullable|string',
        ]);

        $user = \Illuminate\Support\Facades\Auth::user();
        $result = $this->geminiService->tanyaFaqSekolah(
            $request->input('pertanyaan'),
            ($user && $user->isAdmin()) ? $request->input('api_key') : null
        );

        return response()->json($result);
    }

    public function testConnection(Request $request)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Hanya Administrator yang berwenang menguji koneksi API Key.');
        }

        $customKey = $request->input('api_key');
        $result = $this->geminiService->testConnection($customKey);

        if ($result['success'] && !empty($customKey)) {
            session(['gemini_api_key' => trim((string) $customKey)]);
        }

        return response()->json($result);
    }

    public function saveApiKey(Request $request)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Hanya Administrator yang berwenang menyimpan API Key.');
        }

        $request->validate([
            'api_key' => 'required|string|min:10',
        ]);

        session(['gemini_api_key' => trim($request->api_key)]);

        return back()->with('success', 'API Key Google Gemini berhasil disimpan di sesi browser!');
    }
}
