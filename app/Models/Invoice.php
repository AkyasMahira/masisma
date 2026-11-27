<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model {
    
    // Semua kolom bisa diisi kecuali ID
    protected $guarded = ['id'];

    /**
     * Helper untuk generate nomor invoice otomatis
     * Format: 900/001/418.101/2026 (Menyesuaikan contoh gambar kamu)
     */
    public static function generateNumber() {
        $date = now();
        $tahun = $date->format('Y');
        // Ambil nomor urut terbesar tahun berjalan (bukan count, agar tidak bentrok setelah ada yang dihapus).
        // Panggil di dalam transaksi + lockForUpdate (lihat InvoiceController::store) agar aman dari simpan bersamaan.
        $max = self::where('no_invoice', 'like', "%/{$tahun}")
            ->lockForUpdate()
            ->pluck('no_invoice')
            ->map(function ($no) {
                $parts = explode('/', $no);
                return isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : 0;
            })
            ->max() ?? 0;
        $sequence = str_pad($max + 1, 2, '0', STR_PAD_LEFT);
        
        // Kode 418.101 biasanya kode instansi RSUD SLG
        return "900/{$sequence}/418.101/{$tahun}";
    }
public function items() {
    return $this->hasMany(InvoiceItem::class); // Sesuaikan nama model detailnya
}
    /**
     * Scope untuk mempermudah filter status di Controller
     */
    public function scopeStatus($query, $status) {
        if ($status) {
            return $query->where('status', $status);
        }
    }
    
    
}