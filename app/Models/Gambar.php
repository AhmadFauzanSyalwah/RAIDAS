<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Gambar extends Model
{
    protected $table = 'gambar';

    protected $primaryKey = 'id_gambar';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['waktu_pengambilan' => 'datetime'];
    }

    public function penumpukan(): HasOne
    {
        return $this->hasOne(PenumpukanSampah::class, 'id_gambar', 'id_gambar');
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => str_starts_with($this->path_gambar, 'http')
            ? $this->path_gambar
            : Storage::disk('public')->url($this->path_gambar));
    }
}
