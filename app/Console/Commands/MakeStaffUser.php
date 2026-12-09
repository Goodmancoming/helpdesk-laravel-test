<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('helpdesk:make-staff {email : Email pengguna terdaftar}')]
#[Description('Promosikan akun pengguna yang sudah terdaftar menjadi petugas helpdesk')]
class MakeStaffUser extends Command
{
    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Akun tidak ditemukan. Daftarkan akun terlebih dahulu.');

            return Command::FAILURE;
        }

        $user->forceFill(['role' => 'staff'])->save();
        $this->info("{$user->email} sekarang memiliki role petugas.");

        return Command::SUCCESS;
    }
}
