<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Guru;
use App\Models\PerkembanganSiswa;
use App\Services\GeminiAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiAsistenController extends Controller
{
    protected GeminiAiService $geminiService;

    public function __construct(GeminiAiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    public function index()
    {
        $siswas = Siswa::with('kelasModel')->orderBy('nama_lengkap')->get();
        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif & Logika',
            'Bahasa & Literasi',
            'Sosial Emosional & Kemandirian',
            'Seni & Kreativitas',
        ];

        $hasGeminiKey = !empty(GeminiAiService::getActiveKey());

        return view('ai-asisten.index', compact('siswas', 'aspekList', 'hasGeminiKey'));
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

        $siswa = Siswa::findOrFail($request->siswa_id);
        $aspek = $request->aspek_perkembangan;
        $draft = trim($request->catatan_kasar);
        $tone = $request->input('tone', 'islami');
        $customKey = $request->input('api_key');

        $result = $this->geminiService->rapikanCatatan(
            $siswa->nama_lengkap,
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

        $result = $this->geminiService->susunPengumuman(
            $request->input('kategori', 'Kegiatan'),
            $request->input('topik'),
            $request->input('detail'),
            $request->input('target', 'Semua'),
            $request->input('api_key')
        );

        return response()->json($result);
    }

    public function tanyaFaq(Request $request)
    {
        $request->validate([
            'pertanyaan' => 'required|string|min:3',
            'api_key' => 'nullable|string',
        ]);

        $result = $this->geminiService->tanyaFaqSekolah(
            $request->input('pertanyaan'),
            $request->input('api_key')
        );

        return response()->json($result);
    }

    public function testConnection(Request $request)
    {
        $customKey = $request->input('api_key');
        $result = $this->geminiService->testConnection($customKey);

        if ($result['success'] && !empty($customKey)) {
            session(['gemini_api_key' => $customKey]);
        }

        return response()->json($result);
    }

    public function saveApiKey(Request $request)
    {
        $request->validate([
            'api_key' => 'required|string|min:10',
        ]);

        session(['gemini_api_key' => trim($request->api_key)]);

        return back()->with('success', 'API Key Google Gemini gratis berhasil disimpan di sesi browser!');
    }
}
