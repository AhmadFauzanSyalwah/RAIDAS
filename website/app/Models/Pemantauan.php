<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pemantauan extends Model
{
    protected $table = 'pemantauan';

    protected $primaryKey = 'id_pemantauan';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'waktu_pemantauan' => 'datetime',
            'waktu_diterima' => 'datetime',
        ];
    }

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(PerangkatIot::class, 'id_perangkat', 'id_perangkat');
    }

    public function dataSensor(): HasOne
    {
        return $this->hasOne(DataSensor::class, 'id_pemantauan', 'id_pemantauan');
    }

    public function gambar(): HasOne
    {
        return $this->hasOne(Gambar::class, 'id_pemantauan', 'id_pemantauan');
    }

    public function status(): HasOne
    {
        return $this->hasOne(StatusKondisi::class, 'id_pemantauan', 'id_pemantauan');
    }
}
