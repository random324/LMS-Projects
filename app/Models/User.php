<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nomor_induk',
        'name',
        'email',
        'prodi',
        'password',
        'role',
        'must_change_password',
        'bidang_keahlian',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    // Relasi: Dosen mengajar banyak kelas
    public function kelasDiampu()
    {
        return $this->hasMany(Kelas::class, 'dosen_id');
    }

    // Relasi: Mahasiswa mengikuti banyak kelas (Many-to-Many)
    public function kelasDiikuti()
    {
        return $this->belongsToMany(Kelas::class, 'kelas_mahasiswa', 'mahasiswa_id', 'kelas_id')
                    ->withTimestamps();
    }
}