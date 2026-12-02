<?php

declare(strict_types=1);

require_once __DIR__ . '/hasil_perankingan.php';

class Laporan
{
    private int $idLaporan;
    private string $periode;
    private DateTimeImmutable $tanggalCetak;
    private string $format;
    private array $daftarHasil;

    /** @param HasilPerankingan[] $daftarHasil */
    public function __construct(
        int $idLaporan,
        string $periode,
        DateTimeImmutable $tanggalCetak,
        array $daftarHasil
    ) {
        if ($daftarHasil === []) {
            throw new InvalidArgumentException('Laporan memerlukan minimal satu hasil perankingan.');
        }

        $this->idLaporan = $idLaporan;
        $this->periode = $periode;
        $this->tanggalCetak = $tanggalCetak;
        $this->format = 'PDF';
        $this->daftarHasil = $daftarHasil;
    }

    public function cetakLaporan(): string
    {
        $baris = [
            'LAPORAN PERANKINGAN SUPPLIER',
            'Nomor laporan: ' . $this->idLaporan,
            'Periode: ' . $this->periode,
            'Tanggal cetak: ' . $this->tanggalCetak->format('d-m-Y'),
            'Format: ' . $this->format,
            '',
        ];

        foreach ($this->daftarHasil as $hasil) {
            $data = $hasil->getDataHasil();
            $nilai = number_format($data['nilaiPref'], 4, '.', '');
            $baris[] = $data['peringkat'] . '. ' . $data['namaSupplier'] . ' | Nilai SAW: ' . $nilai;
        }

        return implode("\n", $baris);
    }

    /** Mengembalikan isi file PDF untuk disimpan atau dikirim ke browser. */
    public function unduhPDF(): string
    {
        $teks = $this->cetakLaporan();
        $teks = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $teks);
        $teksPdf = function_exists('iconv') ? iconv('UTF-8', 'Windows-1252//TRANSLIT', $teks) : false;
        if ($teksPdf === false) {
            $teksPdf = preg_replace('/[^\x20-\x7E\n]/u', '?', $teks) ?? $teks;
        }

        $baris = explode("\n", wordwrap($teksPdf, 78, "\n", true));
        $halaman = array_chunk($baris, 46);
        $objek = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
        ];
        $referensiHalaman = [];

        // Tiap halaman PDF memiliki satu objek halaman dan satu objek berisi teks.
        foreach ($halaman as $barisHalaman) {
            $idHalaman = count($objek) + 1;
            $idIsi = $idHalaman + 1;
            $referensiHalaman[] = "$idHalaman 0 R";

            $isi = "BT\n/F1 10 Tf\n16 TL\n50 790 Td\n";
            foreach ($barisHalaman as $barisTeks) {
                $barisTeks = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $barisTeks);
                $isi .= "($barisTeks) Tj\nT*\n";
            }
            $isi .= "ET\n";

            $objek[$idHalaman] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842]"
                . " /Resources << /Font << /F1 3 0 R >> >> /Contents $idIsi 0 R >>";
            $objek[$idIsi] = '<< /Length ' . strlen($isi) . " >>\nstream\n" . $isi . 'endstream';
        }

        $objek[2] = '<< /Type /Pages /Kids [' . implode(' ', $referensiHalaman) . '] /Count '
            . count($halaman) . ' >>';

        return $this->susunObjekPDF($objek);
    }

    private function susunObjekPDF(array $objek): string
    {
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsetObjek = [];

        foreach ($objek as $id => $isiObjek) {
            $offsetObjek[] = strlen($pdf);
            $pdf .= "$id 0 obj\n$isiObjek\nendobj\n";
        }

        // Tabel xref menyimpan posisi byte tiap objek di dalam file.
        $posisiXref = strlen($pdf);
        $jumlahObjek = count($objek) + 1;
        $pdf .= "xref\n0 $jumlahObjek\n0000000000 65535 f \n";
        foreach ($offsetObjek as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . "trailer\n<< /Size $jumlahObjek /Root 1 0 R >>\nstartxref\n$posisiXref\n%%EOF\n";
    }
}
