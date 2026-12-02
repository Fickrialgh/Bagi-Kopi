<?php

declare(strict_types=1);

require_once __DIR__ . '/login.php';
require_once __DIR__ . '/perhitungan_saw.php';

class Admin extends Login
{
    private int $idAdmin;

    public function __construct(
        int $idPengguna,
        string $nama,
        string $username,
        string $hashPassword,
        int $idAdmin
    ) {
        parent::__construct($idPengguna, $nama, $username, $hashPassword, 'admin');
        $this->idAdmin = $idAdmin;
    }

    public function kelolaSupplier(
        string $aksi,
        array &$daftarSupplier,
        array &$daftarPenilaian,
        Supplier $dataSupplier
    ): void {
        $idSupplier = $dataSupplier->getIdSupplier();

        if ($aksi === 'tambah') {
            $dataSupplier->tambahSupplier($daftarSupplier);
            return;
        }

        $supplier = $daftarSupplier[$idSupplier]
            ?? throw new InvalidArgumentException('Supplier belum terdaftar.');

        switch ($aksi) {
            case 'ubah':
                $supplier->ubahSupplier($dataSupplier);
                break;
            case 'hapus':
                $supplier->hapusSupplier($daftarSupplier, $daftarPenilaian);
                break;
            default:
                throw new InvalidArgumentException('Aksi supplier harus tambah, ubah, atau hapus.');
        }
    }

    public function kelolaKriteria(string $aksi, array &$daftarKriteria, Kriteria $dataKriteria): void
    {
        switch ($aksi) {
            case 'tambah':
                $dataKriteria->tambahKriteria($daftarKriteria);
                break;
            case 'ubah':
                $kriteria = $daftarKriteria[$dataKriteria->getIdKriteria()]
                    ?? throw new InvalidArgumentException('Kriteria belum terdaftar.');
                $kriteria->ubahKriteria($dataKriteria);
                break;
            default:
                throw new InvalidArgumentException('Aksi kriteria harus tambah atau ubah.');
        }
    }

    public function kelolaBobot(Kriteria $kriteria, float $bobot): void
    {
        $kriteria->ubahBobot($bobot);
    }

    public function kelolaPenilaian(string $aksi, array &$daftarPenilaian, Penilaian $dataPenilaian): void
    {
        switch ($aksi) {
            case 'input':
                $dataPenilaian->inputNilai($daftarPenilaian);
                break;
            case 'ubah':
                $penilaian = $daftarPenilaian[$dataPenilaian->getIdPenilaian()]
                    ?? throw new InvalidArgumentException('Penilaian belum terdaftar.');

                if ($penilaian->getSupplier() !== $dataPenilaian->getSupplier()
                    || $penilaian->getKriteria() !== $dataPenilaian->getKriteria()) {
                    throw new InvalidArgumentException('Perubahan nilai harus memakai pasangan supplier dan kriteria yang sama.');
                }

                $penilaian->ubahNilai($dataPenilaian->getNilai());
                break;
            default:
                throw new InvalidArgumentException('Aksi penilaian harus input atau ubah.');
        }
    }

    /** @return HasilPerankingan[] */
    public function hitungSAW(PerhitunganSAW $perhitungan): array
    {
        $matriksNormalisasi = $perhitungan->normalisasiMatriks();
        $nilaiPreferensi = $perhitungan->hitungPreferensi($matriksNormalisasi);

        return $perhitungan->urutkanPeringkat($nilaiPreferensi);
    }
}
