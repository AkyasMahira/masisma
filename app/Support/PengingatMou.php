<?php

namespace App\Support;

use App\Models\Mou;
use Carbon\Carbon;

/**
 * Pengingat masa berlaku MoU/PKS untuk akun instansi.
 * level: 'habis' (sudah lewat), 'segera' (<= 30 hari), 'dekat' (<= 90 hari), 'aman', atau null bila tanggal kosong.
 */
class PengingatMou
{
    const HARI_SEGERA = 30;
    const HARI_DEKAT = 90;

    public static function untuk(?Mou $mou): ?array
    {
        if (!$mou || !$mou->tanggal_keluar) return null;
        $akhir = Carbon::parse($mou->tanggal_keluar)->startOfDay();
        $sisa = (int) now()->startOfDay()->diffInDays($akhir, false);

        if ($sisa < 0) {
            $level = 'habis';
            $pesan = 'Masa berlaku MoU/PKS instansi Anda sudah berakhir sejak ' . $akhir->translatedFormat('d F Y') . '. Booking ruangan dan pendaftaran mahasiswa baru tidak dapat diproses sampai MoU diperpanjang.';
        } elseif ($sisa <= self::HARI_SEGERA) {
            $level = 'segera';
            $pesan = 'MoU/PKS instansi Anda berakhir ' . ($sisa === 0 ? 'hari ini' : "dalam {$sisa} hari") . ' (' . $akhir->translatedFormat('d F Y') . '). Segera ajukan perpanjangan ke Tim Diklat.';
        } elseif ($sisa <= self::HARI_DEKAT) {
            $level = 'dekat';
            $pesan = "MoU/PKS instansi Anda berakhir dalam {$sisa} hari (" . $akhir->translatedFormat('d F Y') . '). Siapkan dokumen perpanjangan.';
        } else {
            $level = 'aman';
            $pesan = 'MoU/PKS berlaku sampai ' . $akhir->translatedFormat('d F Y') . " ({$sisa} hari lagi).";
        }

        $mulai = $mou->tanggal_masuk ? Carbon::parse($mou->tanggal_masuk)->startOfDay() : null;
        $persen = null;
        if ($mulai && $akhir->gt($mulai)) {
            $total = $mulai->diffInDays($akhir);
            $persen = (int) max(0, min(100, round($mulai->diffInDays(now()->startOfDay(), false) / $total * 100)));
        }

        return ['level' => $level, 'sisa' => max(0, $sisa), 'lewat' => $sisa < 0 ? -$sisa : 0, 'akhir' => $akhir, 'mulai' => $mulai, 'persen' => $persen, 'pesan' => $pesan];
    }

    /** Daftar dokumen MoU yang tersedia: [label, path, ikon]. */
    public static function dokumen(Mou $mou): array
    {
        $daftar = [
            'draft_mou'                   => ['Draft / Naskah MoU', 'bi-file-earmark-richtext'],
            'file_mou'                    => ['Dokumen MoU', 'bi-file-earmark-check'],
            'surat_keterangan'            => ['Surat Keterangan', 'bi-file-earmark-text'],
            'surat_permohonan'            => ['Surat Permohonan', 'bi-envelope-paper'],
            'sk_pengangkatan_pimpinan'    => ['SK Pengangkatan Pimpinan', 'bi-person-badge'],
            'sertifikat_akreditasi_prodi' => ['Sertifikat Akreditasi Prodi', 'bi-award'],
        ];
        $hasil = [];
        foreach ($daftar as $kolom => [$label, $ikon]) {
            $path = trim((string) ($mou->getAttribute($kolom) ?? ''));
            if ($path === '' || str_contains($path, '..')) continue;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $hasil[] = ['kolom' => $kolom, 'label' => $label, 'ikon' => $ikon, 'ext' => $ext ?: 'file',
                'url' => preg_match('#^https?://#i', $path) ? $path : asset('storage/' . ltrim($path, '/'))];
        }
        return $hasil;
    }
}
