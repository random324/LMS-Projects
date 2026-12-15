<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanRevisi extends Model
{
    protected $table = 'pengajuan_revisi';

    protected $fillable = [
        'pertemuan_id',
        'dosen_id',
        'alasan',
        'status',
        'catatan_admin',
    ];

    public function pertemuan()
    {
        return $this->belongsTo(Pertemuan::class, 'pertemuan_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}