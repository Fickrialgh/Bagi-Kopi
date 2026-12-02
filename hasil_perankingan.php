<?php

declare(strict_types=1);

require_once __DIR__ . '/supplier.php';

class HasilPerankingan
{
    private int $idHasil;
    private int $idPerhitungan;
    private int $idSupplier;
    private float $nilaiPref;
    private int $peringkat;
    private string $namaSupplier;

    public function __construct(
        int $idHasil,
        int $idPerhitungan,
        Supplier $supplier,
        float $nilaiPref,
        int $peringkat
    ) {
        $this->idHasil = $idHasil;
        $this->idPerhitungan = $idPerhitungan;
        $this->idSupplier = $supplier->getIdSupplier();
        $this->nilaiPref = $nilaiPref;
        $this->peringkat = $peringkat;
        $this->namaSupplier = $supplier->getNamaSupplier();
    }

    public function simpanHasil(array &$daftarHasil): void
    {
        if (isset($daftarHasil[$this->idHasil])) {
            throw new InvalidArgumentException('ID hasil sudah terdaftar dalam perhitungan ini.');
        }

        $daftarHasil[$this->idHasil] = $this;
    }

    public function getDataHasil(): array
    {
        return [
            'idHasil' => $this->idHasil,
            'idPerhitungan' => $this->idPerhitungan,
            'idSupplier' => $this->idSupplier,
            'namaSupplier' => $this->namaSupplier,
            'nilaiPref' => $this->nilaiPref,
            'peringkat' => $this->peringkat,
        ];
    }
}
