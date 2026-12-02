<?php

declare(strict_types=1);

require_once __DIR__ . '/penilaian.php';
require_once __DIR__ . '/hasil_perankingan.php';

class PerhitunganSAW
{
    private int $idPerhitungan;
    private DateTimeImmutable $tanggalHitung;
    private string $status = 'belum dihitung';
    private array $daftarSupplier;
    private array $daftarKriteria;
    private array $daftarPenilaian;
    private array $daftarHasil = [];

    /**
     * @param Supplier[] $daftarSupplier
     * @param Kriteria[] $daftarKriteria
     * @param Penilaian[] $daftarPenilaian
     */
    public function __construct(
        int $idPerhitungan,
        DateTimeImmutable $tanggalHitung,
        array $daftarSupplier,
        array $daftarKriteria,
        array $daftarPenilaian
    ) {
        if ($daftarSupplier === [] || $daftarKriteria === [] || $daftarPenilaian === []) {
            throw new InvalidArgumentException('Perhitungan memerlukan supplier, kriteria, dan penilaian.');
        }

        $this->idPerhitungan = $idPerhitungan;
        $this->tanggalHitung = $tanggalHitung;

        $this->daftarSupplier = [];
        foreach ($daftarSupplier as $supplier) {
            $this->daftarSupplier[$supplier->getIdSupplier()] = $supplier;
        }

        $this->daftarKriteria = [];
        foreach ($daftarKriteria as $kriteria) {
            $this->daftarKriteria[$kriteria->getIdKriteria()] = $kriteria;
        }

        if (count($this->daftarSupplier) !== count($daftarSupplier)
            || count($this->daftarKriteria) !== count($daftarKriteria)) {
            throw new InvalidArgumentException('ID supplier dan ID kriteria harus unik.');
        }

        $this->daftarPenilaian = $daftarPenilaian;
    }

    public function normalisasiMatriks(): array
    {
        $matriksNilai = [];

        foreach ($this->daftarPenilaian as $penilaian) {
            $idSupplier = $penilaian->getIdSupplier();
            $idKriteria = $penilaian->getIdKriteria();

            if (($this->daftarSupplier[$idSupplier] ?? null) !== $penilaian->getSupplier()
                || ($this->daftarKriteria[$idKriteria] ?? null) !== $penilaian->getKriteria()) {
                throw new InvalidArgumentException('Penilaian merujuk ke supplier atau kriteria di luar perhitungan.');
            }

            if (isset($matriksNilai[$idSupplier][$idKriteria])) {
                throw new InvalidArgumentException("Penilaian supplier $idSupplier dan kriteria $idKriteria ganda.");
            }

            $matriksNilai[$idSupplier][$idKriteria] = $penilaian->getNilai();
        }

        $matriksNormalisasi = [];

        foreach ($this->daftarKriteria as $idKriteria => $kriteria) {
            $nilaiKriteria = [];
            foreach (array_keys($this->daftarSupplier) as $idSupplier) {
                $nilaiKriteria[$idSupplier] = $matriksNilai[$idSupplier][$idKriteria]
                    ?? throw new InvalidArgumentException("Nilai supplier $idSupplier untuk kriteria $idKriteria belum diisi.");
            }

            $isCost = $kriteria->getJenisAtribut() === 'cost';
            $nilaiAcuan = $isCost ? min($nilaiKriteria) : max($nilaiKriteria);

            if ($isCost && $nilaiAcuan <= 0) {
                throw new InvalidArgumentException("Nilai untuk kriteria cost $idKriteria harus lebih besar dari nol.");
            }

            foreach ($nilaiKriteria as $idSupplier => $nilai) {
                // SAW: cost = minimum / nilai, benefit = nilai / maksimum.
                if ($isCost) {
                    $nilaiNormalisasi = $nilaiAcuan / $nilai;
                } else {
                    $nilaiNormalisasi = $nilaiAcuan > 0 ? $nilai / $nilaiAcuan : 0.0;
                }

                $matriksNormalisasi[$idSupplier][$idKriteria] = $nilaiNormalisasi;
            }
        }

        return $matriksNormalisasi;
    }

    public function hitungPreferensi(array $matriksNormalisasi): array
    {
        $totalBobot = 0.0;
        foreach ($this->daftarKriteria as $kriteria) {
            $totalBobot += $kriteria->getBobot();
        }

        if (abs($totalBobot - 1.0) > 0.000001) {
            throw new InvalidArgumentException('Total bobot kriteria harus sama dengan 1.');
        }

        $nilaiPreferensi = [];
        foreach (array_keys($this->daftarSupplier) as $idSupplier) {
            $nilaiPreferensi[$idSupplier] = 0.0;

            foreach ($this->daftarKriteria as $idKriteria => $kriteria) {
                $nilaiNormalisasi = $matriksNormalisasi[$idSupplier][$idKriteria]
                    ?? throw new InvalidArgumentException('Matriks normalisasi tidak lengkap.');

                $nilaiPreferensi[$idSupplier] += $nilaiNormalisasi * $kriteria->getBobot();
            }
        }

        return $nilaiPreferensi;
    }

    /** @return HasilPerankingan[] */
    public function urutkanPeringkat(array $nilaiPreferensi): array
    {
        if (array_diff_key($this->daftarSupplier, $nilaiPreferensi) !== []
            || array_diff_key($nilaiPreferensi, $this->daftarSupplier) !== []) {
            throw new InvalidArgumentException('Nilai preferensi harus tersedia untuk setiap supplier dalam perhitungan.');
        }

        // PHP 8 mempertahankan urutan sebelumnya jika nilai preferensinya sama.
        ksort($nilaiPreferensi, SORT_NUMERIC);
        arsort($nilaiPreferensi, SORT_NUMERIC);

        $daftarHasil = [];
        $peringkat = 1;

        foreach ($nilaiPreferensi as $idSupplier => $nilaiPref) {
            $hasil = new HasilPerankingan(
                $peringkat,
                $this->idPerhitungan,
                $this->daftarSupplier[$idSupplier],
                $nilaiPref,
                $peringkat
            );
            $hasil->simpanHasil($daftarHasil);
            $peringkat++;
        }

        $this->daftarHasil = $daftarHasil;
        $this->status = 'selesai';

        return $this->getDaftarHasil();
    }

    /** @return HasilPerankingan[] */
    public function getDaftarHasil(): array
    {
        return $this->daftarHasil;
    }

    public function getTanggalHitung(): DateTimeImmutable
    {
        return $this->tanggalHitung;
    }

    public function getStatus(): string
    {
        return $this->status;
    }
}
