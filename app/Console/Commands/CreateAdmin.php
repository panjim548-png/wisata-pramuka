<?php

namespace App\Console\Commands;

use App\Models\Akun;
use App\Models\Admin;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Buat akun administrator khusus';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama admin'));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->error('Nama wajib diisi dan maksimal 100 karakter.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Email admin')));
        if (strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Alamat email tidak valid atau melebihi 100 karakter.');

            return self::FAILURE;
        }

        if (Akun::byEmail($email)) {
            $this->error('Email tersebut sudah dipakai akun lain.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi admin (minimal 12 karakter)');
        $confirmation = (string) $this->secret('Ulangi kata sandi admin');
        if (strlen($password) < 12 || !hash_equals($password, $confirmation)) {
            $this->error('Kata sandi harus minimal 12 karakter dan kedua isian harus sama.');

            return self::FAILURE;
        }

        Admin::create($name, $email, $password);

        $this->info("Akun admin {$email} berhasil dibuat. Masuk melalui /login.");

        return self::SUCCESS;
    }
}
