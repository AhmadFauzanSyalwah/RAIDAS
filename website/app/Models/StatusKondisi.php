<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusKondisi extends Model
{
    protected $table = 'status_kondisi';

    protected $primaryKey = 'id_status';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['waktu_status' => 'datetime'];
    }

    public function pemantauan(): BelongsTo
    {
        return $this->belongsTo(Pemantauan::class, 'id_pemantauan', 'id_pemantauan');
    }
}
