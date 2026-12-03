<?php
/**
 * Data uji absen wajah di DATABASE LOKAL (APP_ENV=lokal). Aman diulang.
 * Jalankan:  $env:APP_ENV='lokal'; php face-service/siapkan_uji_lokal.php
 *
 * Membuat: admin uji, mahasiswa uji (aktif, ruangan shift "Ruang Uji Wajah"),
 * shift "Uji" mulai = sekarang, pulang = sekarang + 2 menit, absen wajah AKTIF.
 * Opsi --reset-wajah : hapus wajah terdaftar & absen mahasiswa uji (mulai dari awal).
 */

if (getenv('APP_ENV') !== 'lokal') {
    fwrite(STDERR, "Hanya untuk APP_ENV=lokal.\n");
    exit(1);
}
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Absensi, Mahasiswa, Mou, RoomSequence, RoomShift, Ruangan, ShiftSchedule, User, WajahTerdaftar};
use Illuminate\Support\Facades\Hash;

if (app()->environment() !== 'lokal' || config('database.connections.mysql.database') === 'masisma') {
    fwrite(STDERR, "Bukan database lokal, dibatalkan.\n");
    exit(1);
}

$now = now();
$pw = 'uji12345';

/** Buat/perbarui akun uji. Password HANYA diset saat akun baru: mengganti hash password
 *  memutus sesi yang sedang login (middleware AuthenticateSession). */
function akunUji(string $email, array $data, string $pw): User {
    $u = User::firstOrNew(['email' => $email]);
    $u->fill($data);
    if (!$u->exists) $u->password = Hash::make($pw);
    $u->save();
    return $u;
}

$admin = akunUji('admin.uji@lokal.test', [
    'name' => 'ADMIN UJI', 'role' => 'admin', 'is_approved' => 1, 'jenis_kelamin' => 'L',
], $pw);

$mou = Mou::firstOrCreate(['nama_universitas' => 'KAMPUS UJI'], [
    'nama_instansi' => 'KAMPUS UJI', 'tanggal_masuk' => $now->copy()->subYear()->toDateString(), 'tanggal_keluar' => $now->copy()->addYear()->toDateString(),
]);

$mhsUser = akunUji('mahasiswa.uji@lokal.test', [
    'name' => 'MAHASISWA UJI', 'role' => 'user', 'is_approved' => 1,
    'mou_id' => $mou->id, 'program_studi' => 'D3 Keperawatan', 'jenis_kelamin' => 'P',
], $pw);

$ruangan = Ruangan::firstOrCreate(['nm_ruangan' => 'Ruang Uji Wajah'], ['kuota_ruangan' => 10, 'kategori' => 'shift']);

$mhs = Mahasiswa::where('user_id', $mhsUser->id)->first() ?? new Mahasiswa();
$mhs->forceFill([
    'user_id' => $mhsUser->id, 'nm_mahasiswa' => 'MAHASISWA UJI', 'mou_id' => $mou->id, 'prodi' => 'D3 Keperawatan', 'no_hp' => '0800000000',
    'ruangan_id' => $ruangan->id, 'status' => 'aktif', 'share_token' => $mhs->share_token ?: 'ujiwajah' . bin2hex(random_bytes(6)),
    'tanggal_mulai' => $now->copy()->subDays(7)->toDateString(), 'tanggal_berakhir' => $now->copy()->addDays(30)->toDateString(),
])->save();

RoomSequence::updateOrCreate(['mahasiswa_id' => $mhs->id, 'ruangan_id' => $ruangan->id], [
    'start_date' => $now->copy()->subDays(7)->toDateString(), 'end_date' => $now->copy()->addDays(30)->toDateString(),
]);

RoomShift::updateOrCreate(['ruangan_id' => $ruangan->id, 'nama_shift' => 'Uji'], [
    'jam_masuk' => $now->format('H:i:00'), 'jam_keluar' => $now->copy()->addMinutes(2)->format('H:i:00'), 'lintas_hari' => 0,
]);
ShiftSchedule::updateOrCreate(['mahasiswa_id' => $mhs->id, 'tanggal' => $now->toDateString()], ['ruangan_id' => $ruangan->id, 'shift_type' => 'Uji']);

// Karu uji untuk ruangan ini
$karu = akunUji('karu.uji@lokal.test', ['name' => 'KARU UJI', 'role' => 'ruangan', 'is_approved' => 1, 'jenis_kelamin' => 'P'], $pw);
$ruangan->update(['user_id' => $karu->id]);

if (in_array('--reset-wajah', $argv, true)) {
    WajahTerdaftar::where('user_id', $mhsUser->id)->delete();
    Absensi::where('mahasiswa_id', $mhs->id)->delete();
    $mhsUser->update(['device_id' => null]);
    echo "Wajah, absen, dan kunci HP mahasiswa uji direset.\n";
} else {
    // Absen hari ini dibersihkan supaya bisa absen MASUK lagi
    Absensi::where('mahasiswa_id', $mhs->id)->whereDate('created_at', $now->toDateString())->delete();
}

// Default: masa transisi 1 minggu (selfie boleh dipilih). Opsi --wajib : langsung wajib selfie.
\App\Support\AbsenWajah::simpan(true, \App\Support\AbsenWajah::ambang(), $admin->id, in_array('--wajib', $argv, true) ? null : $now->copy()->addWeek()->toDateString());
if (in_array('--wajah-palsu', $argv, true) && !WajahTerdaftar::where('user_id', $mhsUser->id)->exists()) {
    // Template acak HANYA untuk melihat tampilan absen tanpa kamera (selfie asli tidak akan cocok)
    $v = array_map(fn () => mt_rand(-1000, 1000) / 1000, range(1, 128));
    $n = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));
    WajahTerdaftar::create(['user_id' => $mhsUser->id, 'embedding' => array_map(fn ($x) => $x / $n, $v), 'skor_konsistensi' => 1, 'persetujuan_at' => now()]);
    echo "Wajah palsu didaftarkan (hanya untuk uji tampilan).\n";
}

echo "Siap. Shift uji: masuk " . $now->format('H:i') . ", pulang " . $now->copy()->addMinutes(2)->format('H:i') . " (masuk boleh s/d 15 menit dari sekarang).\n";
echo "Kartu absen : " . url('/absensi/' . $mhs->share_token) . "\n";
echo "Login admin : admin.uji@lokal.test / {$pw}\n";
echo "Login karu  : karu.uji@lokal.test / {$pw}\n";
echo "Login mhs   : mahasiswa.uji@lokal.test / {$pw}\n";
