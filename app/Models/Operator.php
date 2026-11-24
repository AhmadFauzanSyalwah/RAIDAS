<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Operator extends Authenticatable
{
    protected $table = 'operator';

    protected $primaryKey = 'id_operator';

    public $timestamps = false;

    protected $fillable = ['nama_operator', 'username', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
