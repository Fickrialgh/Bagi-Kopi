<?php

declare(strict_types=1);

require_once __DIR__ . '/login.php';
require_once __DIR__ . '/laporan.php';

class PemilikCafe extends Login
{
    private int $idPemilik;

    public function __construct(
        int $idPengguna,
        string $nama,
        string $username,
        string $hashPassword,
        int $idPemilik
    ) {
        parent::__construct($idPengguna, $nama, $username, $hashPassword, 'pemilik_cafe');
        $this->idPemilik = $idPemilik;
    }

    /** @param HasilPerankingan[] $daftarHasil */
    public function lihatHasil(array $daftarHasil): array
    {
        $hasil = [];

        foreach ($daftarHasil as $perankingan) {
            $hasil[] = $perankingan->getDataHasil();
        }

        return $hasil;
    }

    public function cetakLaporan(Laporan $laporan): string
    {
        return $laporan->cetakLaporan();
    }
}
