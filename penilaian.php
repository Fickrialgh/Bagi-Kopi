<?php

declare(strict_types=1);

require_once __DIR__ . '/supplier.php';
require_once __DIR__ . '/kriteria.php';

class Penilaian
{
    private int $idPenilaian;
    private int $idSupplier;
    private int $idKriteria;
    private float $nilai;
    private Supplier $supplier;
    private Kriteria $kriteria;

    public function __construct(int $idPenilaian, Supplier $supplier, Kriteria $kriteria, float $nilai)
    {
        $this->idPenilaian = $idPenilaian;
        $this->idSupplier = $supplier->getIdSupplier();
        $this->idKriteria = $kriteria->getIdKriteria();
        $this->supplier = $supplier;
        $this->kriteria = $kriteria;
        $this->ubahNilai($nilai);
    }

    public function inputNilai(array &$daftarPenilaian): void
    {
        if (isset($daftarPenilaian[$this->idPenilaian])) {
            throw new InvalidArgumentException('ID penilaian sudah terdaftar.');
        }

        $daftarPenilaian[$this->idPenilaian] = $this;
    }

    public function ubahNilai(float $nilai): void
    {
        if (!is_finite($nilai) || $nilai < 0 || ($this->kriteria->getJenisAtribut() === 'cost' && $nilai == 0)) {
            throw new InvalidArgumentException('Nilai harus nonnegatif dan nilai cost harus lebih besar dari nol.');
        }

        $this->nilai = $nilai;
    }

    public function getIdPenilaian(): int
    {
        return $this->idPenilaian;
    }

    public function getIdSupplier(): int
    {
        return $this->idSupplier;
    }

    public function getIdKriteria(): int
    {
        return $this->idKriteria;
    }

    public function getSupplier(): Supplier
    {
        return $this->supplier;
    }

    public function getKriteria(): Kriteria
    {
        return $this->kriteria;
    }

    public function getNilai(): float
    {
        return $this->nilai;
    }
}
