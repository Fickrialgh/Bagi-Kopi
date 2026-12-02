<?php

declare(strict_types=1);

class Supplier
{
    private int $idSupplier;
    private string $namaSupplier;
    private string $alamat;
    private string $kontak;
    private string $jenisBahan;

    public function __construct(
        int $idSupplier,
        string $namaSupplier,
        string $alamat,
        string $kontak,
        string $jenisBahan
    ) {
        $this->idSupplier = $idSupplier;
        $this->namaSupplier = $namaSupplier;
        $this->alamat = $alamat;
        $this->kontak = $kontak;
        $this->jenisBahan = $jenisBahan;
    }

    public function tambahSupplier(array &$daftarSupplier): void
    {
        if (isset($daftarSupplier[$this->idSupplier])) {
            throw new InvalidArgumentException('ID supplier sudah terdaftar.');
        }

        $daftarSupplier[$this->idSupplier] = $this;
    }

    public function ubahSupplier(Supplier $dataBaru): void
    {
        $this->namaSupplier = $dataBaru->namaSupplier;
        $this->alamat = $dataBaru->alamat;
        $this->kontak = $dataBaru->kontak;
        $this->jenisBahan = $dataBaru->jenisBahan;
    }

    /** @param Penilaian[] $daftarPenilaian */
    public function hapusSupplier(array &$daftarSupplier, array &$daftarPenilaian): void
    {
        foreach ($daftarPenilaian as $idPenilaian => $penilaian) {
            if ($penilaian->getIdSupplier() === $this->idSupplier) {
                unset($daftarPenilaian[$idPenilaian]);
            }
        }

        unset($daftarSupplier[$this->idSupplier]);
    }

    public function getIdSupplier(): int
    {
        return $this->idSupplier;
    }

    public function getNamaSupplier(): string
    {
        return $this->namaSupplier;
    }
}
