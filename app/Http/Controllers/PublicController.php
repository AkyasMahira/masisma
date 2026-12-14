<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\MahasiswaPenelitian;
use App\Models\Mou;
use App\Models\Kegiatan;
use App\Models\Pengajuan;
use App\Models\PraPenelitian;
use App\Models\PraPenelitianAnggota;
use App\Models\Ruangan;
use App\Models\RuanganKetersediaan;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicController extends Controller
{
    public function landing()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        $mahasiswa  = Mahasiswa::count();
        $pengajuan  = Mou::count();
        $pelatihan  = Kegiatan::count(); 
        $ruangan    = Ruangan::count();
        $mitra      = Mou::count(); 

        $statusPengajuan = Pengajuan::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // AMBIL DATA PELATIHAN YANG SEDANG TERSEDIA (Berjalan / Akan Datang)
        $kegiatanTersedia = Kegiatan::with('penyelenggara')
            ->whereDate('tanggal_selesai', '>=', now())
            ->orderBy('tanggal_mulai', 'asc')
            ->get();

        return view('landing', [
            'chart' => [
                'mahasiswa' => $mahasiswa,
                'pengajuan' => $pengajuan,
                'pelatihan' => $pelatihan,
                'ruangan'   => $ruangan,
                'mitra'     => $mitra,
            ],
            'statusPengajuan' => $statusPengajuan,
            'kegiatanTersedia' => $kegiatanTersedia
        ]);
    }
}
