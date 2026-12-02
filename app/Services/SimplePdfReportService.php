<?php

namespace App\Services;

use Illuminate\Support\Collection;

class SimplePdfReportService
{
    public function generateGuruRekapPdf(Collection $gurus, string $schoolName = 'TKIT AL-KAUTSAR KABUPATEN BEKASI'): string
    {
        $lines = [
            $schoolName,
            'REKAPITULASI DATA TENAGA PENDIDIK (GURU)',
            'Tanggal Cetak: ' . now()->timezone('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB | Total: ' . $gurus->count() . ' Guru',
            str_repeat('-', 92),
            sprintf('%-4s %-22s %-32s %-4s %-22s %-12s', 'No', 'NIP', 'Nama Lengkap', 'JK', 'Jabatan', 'Status'),
            str_repeat('-', 92),
        ];

        $no = 1;
        foreach ($gurus as $guru) {
            $nip = mb_strimwidth((string) ($guru->nip ?: '-'), 0, 20, '..');
            $nama = mb_strimwidth((string) $guru->nama_lengkap, 0, 30, '..');
            $jabatan = mb_strimwidth((string) ($guru->jabatan ?: 'Guru Kelas'), 0, 20, '..');
            $status = match ($guru->status ?? 'aktif') {
                'arsip' => 'Arsip',
                'tidak_aktif' => 'Nonaktif',
                default => $guru->isActive() ? 'Aktif' : 'Nonaktif',
            };

            $lines[] = sprintf(
                '%-4s %-22s %-32s %-4s %-22s %-12s',
                (string) $no++,
                $this->toAscii($nip),
                $this->toAscii($nama),
                $guru->jenis_kelamin === 'L' ? 'L' : 'P',
                $this->toAscii($jabatan),
                $status
            );
        }

        if ($gurus->isEmpty()) {
            $lines[] = 'Belum ada data tenaga pendidik.';
        }

        $pages = array_chunk($lines, 42);
        return $this->compilePdf($pages);
    }

    private function compilePdf(array $pages): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';

        $pageIds = [];
        $nextId = 4;

        foreach ($pages as $pageLines) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId;

            $stream = "BT\n/F1 9 Tf\n36 756 Td\n14 TL\n";
            foreach ($pageLines as $idx => $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                if ($idx === 0) {
                    $stream .= '(' . $escaped . ") Tj\n";
                } else {
                    $stream .= "T*\n(" . $escaped . ") Tj\n";
                }
            }
            $stream .= "ET\n";

            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] "
                . "/Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream";
        }

        $kids = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageIds));
        $objects[2] = "<< /Type /Pages /Kids [ {$kids} ] /Count " . count($pageIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function toAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $ascii = $converted !== false ? $converted : $text;
        return preg_replace('/[^\x20-\x7E]/', ' ', $ascii) ?? '';
    }
}
