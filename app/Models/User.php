<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\ResetPasswordNotification;
class User extends Authenticatable
{
    use Notifiable;
    
    public function hasRole($role)
    {
        return $this->role === $role;
    }

    protected $fillable = [
        'name',
        'jenis_kelamin',
        'email',
        'password',
        'role',
        'mou_id',
        'device_id',
        'is_approved',
        'program_studi',
        'password_tampil',
        'reset_diminta_at'
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'password_tampil',
    ];

    protected $casts = [
        'diblokir_at' => 'datetime',
    ];

    /** Akun diblokir admin: tidak bisa login dan tidak bisa absen. */
    public function diblokir(): bool
    {
        return !empty($this->diblokir_at);
    }

    public function pesanBlokir(): string
    {
        return 'Akun Anda diblokir oleh admin Diklat' . ($this->alasan_blokir ? ' (alasan: ' . $this->alasan_blokir . ')' : '')
            . '. Hubungi admin Diklat RSUD Simpang Lima Gumul.';
    }

    public function mou()
    {
        return $this->belongsTo(Mou::class);
    }
public function mahasiswa()
    {
        return $this->hasOne(Mahasiswa::class, 'user_id')->latest();
    }

    /**
     * Mengambil SELURUH riwayat magang user.
     * Berguna jika Anda ingin membuat halaman "Riwayat Magang" di frontend.
     */
    public function mahasiswas()
    {
        return $this->hasMany(Mahasiswa::class, 'user_id');
    }
public function sendPasswordResetNotification($token)
{
    $this->notify(new ResetPasswordNotification($token, $this->email));
}
}
