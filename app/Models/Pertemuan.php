<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pertemuan extends Model
{
    protected $table = 'pertemuan';

    protected $fillable = [
        'kelas_id',
        'pertemuan_ke',
        'judul_topik',
        'tanggal',
        'status_presensi',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function materi()
    {
        return $this->hasMany(Materi::class, 'pertemuan_id');
    }

    public function tugas()
    {
        return $this->hasMany(Tugas::class, 'pertemuan_id');
    }

    public function presensi()
    {
        return $this->hasMany(Presensi::class, 'pertemuan_id');
    }

    public function pengajuanRevisi()
    {
        return $this->hasMany(PengajuanRevisi::class, 'pertemuan_id');
    }
}