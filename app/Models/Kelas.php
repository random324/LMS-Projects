<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
    'mata_kuliah_id',
    'dosen_id',
    'nama_kelas',
    'kode_gabung',
    'tahun_ajaran',
    'hari',
    'jam_mulai',
    'jam_berakhir',
    'maks_mahasiswa',
    'dibuka_untuk_mahasiswa',
    ];


    protected $casts = [
        'maks_mahasiswa' => 'integer',
        'dibuka_untuk_mahasiswa' => 'boolean',
    ];

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function mahasiswa()
    {
        return $this->belongsToMany(User::class, 'kelas_mahasiswa', 'kelas_id', 'mahasiswa_id')
                    ->withTimestamps();
    }

    public function pertemuan()
    {
        return $this->hasMany(Pertemuan::class, 'kelas_id')->orderBy('pertemuan_ke');
    }
}
