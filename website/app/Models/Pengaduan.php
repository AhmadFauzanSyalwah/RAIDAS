<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    protected $table = 'pengaduan';

    public const KATEGORI = [
        'Sampah Menumpuk',
        'Drainase Tersumbat',
        'Genangan atau Banjir',
    ];

    public const STATUS = [
        'Menunggu',
        'Diproses',
        'Selesai',
        'Tidak Valid',
    ];

    protected $fillable = [
        'user_id',
        'firebase_uid',
        'kategori',
        'lokasi',
        'deskripsi',
        'foto',
        'status',
        'catatan_admin',
    ];

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}