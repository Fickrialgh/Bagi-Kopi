<?php

declare(strict_types=1);

class Kriteria
{
    private int $idKriteria;
    private string $kodeKriteria;
    private string $namaKriteria;
    private string $jenisAtribut;
    private float $bobot;

    public function __construct(
        int $idKriteria,
        string $kodeKriteria,
        string $namaKriteria,
        string $jenisAtribut,
        float $bobot
    ) {
        $jenisAtribut = strtolower(trim($jenisAtribut));

        if (!in_array($jenisAtribut, ['benefit', 'cost'], true)) {
            throw new InvalidArgumentException('Jenis atribut harus benefit atau cost.');
        }

        $this->idKriteria = $idKriteria;
        $this->kodeKriteria = $kodeKriteria;
        $this->namaKriteria = $namaKriteria;
        $this->jenisAtribut = $jenisAtribut;
        $this->ubahBobot($bobot);
    }

    public function tambahKriteria(array &$daftarKriteria): void
    {
        if (isset($daftarKriteria[$this->idKriteria])) {
            throw new InvalidArgumentException('ID kriteria sudah terdaftar.');
        }

        $daftarKriteria[$this->idKriteria] = $this;
    }

    public function ubahKriteria(Kriteria $dataBaru): void
    {
        $this->kodeKriteria = $dataBaru->kodeKriteria;
        $this->namaKriteria = $dataBaru->namaKriteria;
        $this->jenisAtribut = $dataBaru->jenisAtribut;
    }

    public function ubahBobot(float $bobot): void
    {
        if (!is_finite($bobot) || $bobot < 0 || $bobot > 1) {
            throw new InvalidArgumentException('Bobot harus di antara 0 dan 1.');
        }

        $this->bobot = $bobot;
    }

    public function getIdKriteria(): int
    {
        return $this->idKriteria;
    }

    public function getJenisAtribut(): string
    {
        return $this->jenisAtribut;
    }

    public function getBobot(): float
    {
        return $this->bobot;
    }
}
