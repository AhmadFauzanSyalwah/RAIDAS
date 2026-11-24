<?php

namespace App\Console\Commands;

use App\Models\Operator;
use Illuminate\Console\Command;

class BuatOperator extends Command
{
    protected $signature = 'raidas:operator {username} {nama}';

    protected $description = 'Buat akun operator RAIDAS';

    public function handle(): int
    {
        $username = $this->argument('username');
        if (Operator::where('username', $username)->exists()) {
            $this->error("Nama pengguna {$username} sudah dipakai.");

            return self::FAILURE;
        }

        $sandi = $this->secret('Kata sandi (minimal 8 karakter)');
        if (strlen((string) $sandi) < 8) {
            $this->error('Kata sandi terlalu pendek.');

            return self::FAILURE;
        }
        if ($sandi !== $this->secret('Ulangi kata sandi')) {
            $this->error('Kata sandi tidak sama.');

            return self::FAILURE;
        }

        Operator::create(['username' => $username, 'nama_operator' => $this->argument('nama'), 'password' => $sandi]);
        $this->info("Operator {$username} dibuat.");

        return self::SUCCESS;
    }
}
