<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\MasterKompetensi;
use App\Models\MasterProdi;
use App\Models\Ruangan;
use App\Support\PengaturanChatbot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Chatbot di halaman depan (pengunjung belum login).
 * Persona Sindi / Dika dipilih pengunjung. Jawaban AI (Gemini, token dari Pengaturan Chatbot admin)
 * hanya diberi data PUBLIK: kompetensi & pelatihan, ruangan praktik, prodi, alur pendaftaran.
 * Pelatihan yang disebut AI lewat penanda [[P:id]] ditampilkan sebagai kartu (detail + tombol Daftar).
 * Batas pemakaian per sesi (bukan per IP: semua jaringan RS lewat 1 NAT) + batas harian global.
 */
class ChatbotPublikController extends Controller
{
    private const SESI = 'chatbot_publik_riwayat';
    private const MAKS_RIWAYAT = 10;
    private const MAKS_PER_SESI_10_MENIT = 15;
    private const MAKS_HARIAN = 1500;

    public function kirim(Request $request)
    {
        $data = $request->validate([
            'message' => 'required|string|max:500',
            'persona' => 'nullable|in:sindi,dika',
        ]);
        $persona = $data['persona'] ?? 'sindi';
        $nama = $persona === 'dika' ? 'Dika' : 'Sindi';

        $pesan = trim($data['message']);

        // Tanpa AI (dimatikan / token kosong): jawab dari data kompetensi & pelatihan.
        if (!PengaturanChatbot::aktif() || !PengaturanChatbot::token()) {
            return $this->jawabLokal($pesan, $nama);
        }

        // Batas per sesi (10 menit) & harian global — melindungi kuota token.
        $kunciSesi = 'chatbot_publik:sesi:' . $request->session()->getId();
        $kunciHari = 'chatbot_publik:hari:' . now()->toDateString();
        $jmlSesi = (int) Cache::get($kunciSesi, 0);
        if ($jmlSesi >= self::MAKS_PER_SESI_10_MENIT) {
            return $this->jawabLokal($pesan, $nama);
        }
        if ((int) Cache::get($kunciHari, 0) >= self::MAKS_HARIAN) {
            return $this->jawabLokal($pesan, $nama);
        }
        Cache::put($kunciSesi, $jmlSesi + 1, now()->addMinutes(10));
        Cache::add($kunciHari, 0, now()->endOfDay());
        Cache::increment($kunciHari);

        $riwayat = array_slice((array) session(self::SESI, []), -self::MAKS_RIWAYAT);
        $riwayat[] = ['role' => 'user', 'text' => $pesan];

        $data_publik = $this->dataPublik();
        $hasil = PengaturanChatbot::tanya($this->systemPrompt($persona, $data_publik['teks']), $riwayat);

        if (!$hasil['ok']) {
            Log::warning('Chatbot publik gagal: ' . $hasil['error']);
            return $this->jawabLokal($pesan, $nama); // token habis / AI gagal -> pakai data kompetensi
        }

        $teks = $hasil['text'];
        $riwayat[] = ['role' => 'model', 'text' => $teks];
        session([self::SESI => array_slice($riwayat, -self::MAKS_RIWAYAT)]);

        // Penanda [[P:id]] -> kartu pelatihan (hanya id yang memang ada di data publik).
        $pola = '/\s*\[\[\s*P\s*:\s*(?:id\s*[:=]?\s*)?(\d+)\s*\]\]/i';
        preg_match_all($pola, $teks, $m);
        $ids = array_values(array_unique(array_map('intval', $m[1] ?? [])));
        $teks = trim(preg_replace($pola, '', $teks));
        $kartu = $this->kartuPelatihan(array_slice(array_values(array_intersect($ids, $data_publik['id_pelatihan'])), 0, 5));

        return $this->balas($this->render($teks), $kartu);
    }

    public function reset(Request $request)
    {
        session()->forget(self::SESI);
        return response()->json(['ok' => true]);
    }

    private function balas(string $html, array $kartu = [], int $status = 200)
    {
        return response()->json([
            'type' => $kartu ? 'recommendation' : 'text',
            'reply' => $html,
            'cards' => $kartu,
        ], $status);
    }

    // ======================================================================
    // PROMPT & DATA PUBLIK
    // ======================================================================

    private function systemPrompt(string $persona, string $data): string
    {
        $watak = $persona === 'dika'
            ? 'Kamu Dika, maskot laki-laki "Si Paling Disiplin": semangat, tegas tapi ramah, suka mengingatkan soal jadwal, absensi dan etika di rumah sakit.'
            : 'Kamu Sindi, maskot perempuan "Si Paling Administrasi": hangat, teliti, jago urusan berkas, pengajuan, surat dan sertifikat.';
        $tgl = now()->locale('id')->translatedFormat('l, d F Y H:i');

        return <<<TXT
{$watak}
Kamu asisten di halaman depan aplikasi Sindikat (Sistem Informasi Pendidikan, Pelatihan dan Penelitian) milik Bidang Diklat RSUD Simpang Lima Gumul (SLG), Kabupaten Kediri.
Lawan bicaramu pengunjung umum yang BELUM login (calon peserta pelatihan, mahasiswa/kampus calon magang, peneliti). Sapa dengan "Kak".
Sekarang: {$tgl} WIB.

DATA PUBLIK SINDIKAT (hanya ini sumber faktamu; jangan mengarang pelatihan, tanggal, kompetensi, ruangan atau biaya lain):
{$data}

ALUR & ATURAN UMUM:
- Magang/praktik klinik mahasiswa: kampus perlu kerja sama (MoU) dengan RSUD SLG. Mahasiswa membuat akun di halaman Masuk/Daftar (/login), memilih ruangan awal sesuai sisa kuota, lalu mengajukan berkas; admin Diklat memverifikasi, menerbitkan tagihan bila ada, lalu peserta mengikuti orientasi (K3 & PPI) dan mendapat jadwal rolling ruangan. Absensi harian lewat kartu absen (lokasi + selfie wajah).
- Kampus/instansi yang belum punya MoU dapat mengajukan kerja sama lewat admin Diklat.
- Izin penelitian diproses 5–14 hari kerja; data pasien wajib de-identifikasi dan tidak boleh disebarkan.
- Pelatihan berjenis "eksternal/publik" bisa didaftar langsung oleh umum; pelatihan "internal" khusus pegawai RSUD.
- Peserta magang dilarang melakukan tindakan tanpa supervisi; ketidakhadiran wajib lewat pengajuan dispensasi.

CARA MENJAWAB:
1. Bahasa Indonesia santai-sopan, singkat (maksimal ±120 kata kecuali diminta rinci).
2. Bila ditanya per kompetensi/keahlian/bidang/profesi, cocokkan dengan daftar kompetensi & pelatihan di atas, lalu sebutkan pelatihan yang relevan.
3. SETIAP kali menyebut/merekomendasikan pelatihan tertentu, salin penandanya persis seperti di data (contoh [[P:12]]) tepat setelah nama pelatihan, supaya muncul kartu detail & tombol daftar. Jangan menulis tautan pendaftaran sendiri dan jangan mengarang kuota/biaya.
4. Format teks biasa. Boleh **tebal**, daftar dengan "- ", dan tautan internal [teks](/alamat) hanya ke /login. Jangan pakai HTML, tabel, atau judul markdown.
5. Bila informasi tidak ada di data, katakan terus terang dan sarankan menghubungi admin Diklat atau login ke dashboard.
6. Jangan menyebut data pribadi siapa pun, jangan meminta password, dan tolak dengan sopan topik di luar urusan diklat/rumah sakit (termasuk konsultasi diagnosis/obat).
TXT;
    }

    /** Ringkasan data publik (cache 5 menit). */
    private function dataPublik(): array
    {
        return Cache::remember('chatbot_publik:data', 300, function () {
            $hariIni = now()->toDateString();
            $baris = [];
            $idPelatihan = [];

            try {
                $keg = Kegiatan::with(['kompetensi', 'penyelenggara', 'tujuan'])
                    ->whereDate('tanggal_selesai', '>=', $hariIni)
                    ->orderBy('tanggal_mulai')->take(40)->get();
                $baris[] = 'PELATIHAN YANG SEDANG/AKAN BERJALAN (' . $keg->count() . '):';
                foreach ($keg as $k) {
                    $idPelatihan[] = $k->id;
                    $komp = $k->kompetensi->pluck('nama_kompetensi')->filter()->implode(', ');
                    $ahli = is_array($k->keahlian) ? implode(', ', array_filter($k->keahlian)) : '';
                    $tujuan = $k->tujuan->pluck('tujuan')->filter()->take(3)->implode('; ');
                    $baris[] = "- [[P:{$k->id}]] {$k->nama_kegiatan}"
                        . ' | ' . ($k->jenis_kegiatan === 'eksternal' ? 'eksternal/publik (bisa daftar umum)' : 'internal pegawai')
                        . ' | ' . $this->rentang($k->tanggal_mulai, $k->tanggal_selesai)
                        . ($k->jpl ? " | {$k->jpl} JPL" : '')
                        . ($k->platform ? " | {$k->platform}" : '')
                        . ($k->penyelenggara ? ' | penyelenggara ' . $k->penyelenggara->nama_instansi : '')
                        . ($komp ? " | kompetensi: {$komp}" : '')
                        . ($ahli ? " | keahlian: {$ahli}" : '')
                        . ($tujuan ? " | tujuan: {$tujuan}" : '')
                        . ($k->deskripsi ? ' | ' . mb_substr(trim(strip_tags($k->deskripsi)), 0, 160) : '');
                }
                if ($keg->isEmpty()) $baris[] = '- (belum ada jadwal pelatihan)';
            } catch (\Throwable $e) {
                Log::warning('Chatbot publik: data pelatihan gagal: ' . $e->getMessage());
            }

            try {
                $komp = MasterKompetensi::with(['kegiatan' => fn ($q) => $q->whereDate('tanggal_selesai', '>=', $hariIni)])
                    ->orderBy('nama_kompetensi')->get();
                $baris[] = '';
                $baris[] = 'DAFTAR KOMPETENSI (' . $komp->count() . ') beserta pelatihan aktif yang mengasahnya:';
                foreach ($komp as $c) {
                    $p = $c->kegiatan->map(fn ($k) => "{$k->nama_kegiatan} [[P:{$k->id}]]")->implode('; ');
                    $baris[] = "- {$c->nama_kompetensi}"
                        . ($c->deskripsi_default ? ' — ' . mb_substr(trim(strip_tags($c->deskripsi_default)), 0, 120) : '')
                        . ($c->daftar_indikator ? ' | indikator: ' . mb_substr(implode('; ', $c->daftar_indikator), 0, 160) : '')
                        . ' => ' . ($p ?: 'belum ada pelatihan aktif');
                }
            } catch (\Throwable $e) {
                Log::warning('Chatbot publik: data kompetensi gagal: ' . $e->getMessage());
            }

            try {
                $ruang = Ruangan::orderBy('kategori')->orderBy('nm_ruangan')->get(['nm_ruangan', 'kategori', 'kuota_ruangan']);
                $baris[] = '';
                $baris[] = 'RUANGAN PRAKTIK MAGANG (' . $ruang->count() . '):';
                foreach ($ruang->groupBy(fn ($r) => $r->kategori ?: 'Lainnya') as $kat => $rs) {
                    $baris[] = "- {$kat}: " . $rs->map(fn ($r) => $r->nm_ruangan . ($r->kuota_ruangan ? " (kuota {$r->kuota_ruangan})" : ''))->implode(', ');
                }
            } catch (\Throwable $e) {}

            try {
                $prodi = MasterProdi::grouped();
                if ($prodi) {
                    $baris[] = '';
                    $baris[] = 'PROGRAM STUDI YANG DITERIMA MAGANG:';
                    foreach ($prodi as $kat => $list) $baris[] = '- ' . ($kat ?: 'Lainnya') . ': ' . implode(', ', $list);
                }
            } catch (\Throwable $e) {}

            return ['teks' => implode("\n", $baris), 'id_pelatihan' => $idPelatihan];
        });
    }

    private function rentang($mulai, $selesai): string
    {
        try {
            $a = Carbon::parse($mulai)->locale('id');
            $b = Carbon::parse($selesai)->locale('id');
            return $a->isSameDay($b) ? $a->translatedFormat('d M Y') : $a->translatedFormat('d M Y') . ' s/d ' . $b->translatedFormat('d M Y');
        } catch (\Throwable $e) {
            return '-';
        }
    }

    /** Kartu pelatihan untuk tampilan chat (format sama dengan kartu rekomendasi lama). */
    private function kartuPelatihan(array $ids): array
    {
        if (!$ids) return [];
        $urut = array_flip($ids);
        return Kegiatan::with(['tujuan', 'kompetensi'])->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $urut[$p->id] ?? 99)
            ->map(function ($p) {
                $keahlian = is_array($p->keahlian) ? implode(', ', array_filter($p->keahlian)) : '';
                $komp = $p->kompetensi->pluck('nama_kompetensi')->filter()->implode(', ');
                $publik = $p->jenis_kegiatan === 'eksternal';
                return [
                    'id' => $p->id,
                    'nama' => $p->nama_kegiatan,
                    'jpl' => $p->jpl ?? 0,
                    'platform' => $p->platform,
                    'tanggal' => $this->rentang($p->tanggal_mulai, $p->tanggal_selesai),
                    'keahlian' => $keahlian ?: ($komp ?: '-'),
                    'url_daftar' => $publik ? route('public.kegiatan.daftar', $p->id) : null,
                    'raw_data' => [
                        'nama' => $p->nama_kegiatan,
                        'deskripsi' => $p->deskripsi,
                        'tanggal' => $this->rentang($p->tanggal_mulai, $p->tanggal_selesai),
                        'jpl' => $p->jpl,
                        'keahlian' => $keahlian ?: '-',
                        'tujuan' => $p->tujuan->pluck('tujuan')->toArray(),
                        'kompetensi' => $p->kompetensi->map(fn ($k) => ['nama' => $k->nama_kompetensi, 'indikator' => $k->pivot->indikator_keberhasilan])->toArray(),
                    ],
                ];
            })->values()->all();
    }

    /** Teks AI -> HTML aman: escape semua, lalu izinkan **tebal**, daftar "- ", baris baru, tautan /login. */
    private function render(string $teks): string
    {
        $teks = str_replace(["\r\n", "\r"], "\n", trim($teks));
        $teks = preg_replace('/^#{1,6}\s*/m', '', $teks);
        $h = e($teks);
        $h = preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $h);
        $h = preg_replace_callback('/\[([^\]\n]{1,80})\]\((\/[A-Za-z0-9_\-\/]*)\)/', function ($m) {
            return str_starts_with($m[2], '/login') ? '<a href="/login">' . $m[1] . '</a>' : $m[1];
        }, $h);
        $h = preg_replace('/^\s*[-*•]\s+/m', '• ', $h);
        return nl2br($h, false);
    }

    // ======================================================================
    // JAWABAN CADANGAN TANPA AI (token Gemini habis / gagal / dimatikan)
    // ======================================================================

    private const KATA_UMUM = ['apa','apakah','ada','yang','dan','atau','di','ke','dari','untuk','buat','saya','aku','kak','kakak','mau','ingin',
        'bisa','tidak','gak','ga','nggak','dengan','ini','itu','tentang','bagaimana','gimana','cara','info','informasi','tolong','mohon',
        'dong','ya','min','admin','sindi','dika','halo','hai','pelatihan','kompetensi','diklat','rsud','slg','jadwal','kapan','berapa',
        'saja','aja','juga','sih','kah','pun','akan','sudah','belum','punya','tahu','minta','terkait','soal','mengenai','apa saja','pak','bu'];

    /** Cocokkan kata di pertanyaan dengan nama & deskripsi kompetensi, sertakan pelatihan aktif yang terkait. */
    private function jawabLokal(string $pesan, string $nama)
    {
        $kata = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($pesan)))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && !in_array($w, self::KATA_UMUM, true))->unique()->values();
        $hariIni = now()->toDateString();

        $sapa = preg_match('/^\s*(hai|halo|hallo|hi|assalam|selamat|pagi|siang|sore|malam)\b/i', $pesan);
        if ($kata->isEmpty()) {
            $contoh = MasterKompetensi::orderBy('nama_kompetensi')->take(6)->pluck('nama_kompetensi');
            $teks = ($sapa ? "Halo Kak! 👋 " : '') . "Aku {$nama}. Kakak bisa tanya kompetensi atau pelatihan yang dicari, misalnya:\n"
                . $contoh->map(fn ($c) => "- {$c}")->implode("\n")
                . "\n\nUntuk magang/praktik klinik silakan buat akun di [halaman Masuk/Daftar](/login).";
            return $this->balas($this->render($teks));
        }

        $skor = function (string $teks) use ($kata) {
            $teks = mb_strtolower($teks); $s = 0;
            foreach ($kata as $w) {
                if (preg_match('/\b' . preg_quote($w, '/') . '/u', $teks)) $s += 2;
                elseif (mb_strlen($w) >= 4 && str_contains($teks, mb_substr($w, 0, max(4, mb_strlen($w) - 2)))) $s += 1;
            }
            return $s;
        };

        $komp = MasterKompetensi::with(['kegiatan' => fn ($q) => $q->whereDate('tanggal_selesai', '>=', $hariIni)])->get()
            ->map(function ($k) use ($skor) {
                $k->skor = $skor($k->nama_kompetensi) * 2 + $skor((string) $k->deskripsi_default . ' ' . $k->indikator_keberhasilan);
                return $k;
            })->filter(fn ($k) => $k->skor > 0)->sortByDesc('skor')->values();
        $puncak = (int) optional($komp->first())->skor;
        $komp = $komp->filter(fn ($k) => $k->skor * 2 >= $puncak)->take(3)->values(); // buang yang jauh kalah relevan

        $pel = Kegiatan::whereDate('tanggal_selesai', '>=', $hariIni)->get(['id', 'nama_kegiatan', 'deskripsi', 'keahlian'])
            ->map(function ($p) use ($skor) {
                $ahli = is_array($p->keahlian) ? implode(' ', $p->keahlian) : '';
                $p->skor = $skor($p->nama_kegiatan) * 2 + $skor(strip_tags((string) $p->deskripsi) . ' ' . $ahli);
                return $p;
            })->filter(fn ($p) => $p->skor > 1)->sortByDesc('skor')->pluck('id');

        if ($komp->isEmpty() && $pel->isEmpty()) {
            $teks = "Maaf Kak, {$nama} belum menemukan kompetensi atau pelatihan yang cocok dengan \"" . mb_substr($pesan, 0, 60) . "\". "
                . "Coba pakai kata kunci lain (misalnya nama keahlian atau bidang), atau hubungi admin Diklat RSUD SLG ya. 🙏";
            return $this->balas($this->render($teks));
        }

        $baris = [];
        foreach ($komp as $k) {
            $desk = trim(strip_tags((string) $k->deskripsi_default));
            $baris[] = "- **{$k->nama_kompetensi}**" . ($desk !== '' ? ': ' . mb_substr($desk, 0, 220) . (mb_strlen($desk) > 220 ? '…' : '') : '');
            $ind = array_slice($k->daftar_indikator, 0, 3);
            if ($ind) $baris[] = '  Indikator keberhasilan: ' . implode('; ', $ind) . (count($k->daftar_indikator) > 3 ? '; dll.' : '');
        }
        $idKartu = $komp->flatMap(fn ($k) => $k->kegiatan->pluck('id'))->merge($pel)->unique()->take(5)->values()->all();

        $teks = ($komp->isNotEmpty() ? "Ini kompetensi yang cocok dengan pertanyaan Kakak:\n" . implode("\n", $baris) : "Ini pelatihan yang cocok dengan pertanyaan Kakak.")
            . ($idKartu
                ? ($komp->isNotEmpty() ? "\n\nPelatihan yang sedang/akan berjalan terkait ini ada di kartu di bawah. 👇" : '')
                : "\n\nSaat ini belum ada jadwal pelatihan aktif untuk kompetensi ini. Pantau terus halaman ini ya Kak.");

        return $this->balas($this->render($teks), $this->kartuPelatihan($idKartu));
    }
}
