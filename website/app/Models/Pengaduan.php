<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    use HasFactory;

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
        'kategori',
        'lokasi',
        'deskripsi',
        'foto',
        'status',
        'catatan_admin',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}