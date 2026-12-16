<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAgama();
        $this->seedPendidikan();
        $this->seedPekerjaan();
        $this->seedPenghasilan();
        $this->seedKebutuhanKhusus();
        $this->seedTempatTinggal();
        $this->seedModaTransportasi();
        $this->seedAlasanLayakPip();
        $this->seedProgramBantuan();
        $this->seedAlasanMutasi();
    }

    private function upsert(string $table, array $rows): void
    {
        foreach ($rows as $i => $row) {
            $row['sort'] = $row['sort'] ?? ($i + 1); // urutan berurutan 1,2,3,... (tanpa jarak 10)
            $row['is_active'] = $row['is_active'] ?? true;
            $row['created_at'] = now();
            $row['updated_at'] = now();
            DB::table($table)->updateOrInsert(['kode' => $row['kode']], $row);
        }
    }

    private function seedAgama(): void
    {
        $this->upsert('agama', [
            ['kode' => '01', 'label' => 'Islam', 'alias' => 'Islam'],
            ['kode' => '02', 'label' => 'Kristen/Protestan', 'alias' => 'Kristen,Protestan'],
            ['kode' => '03', 'label' => 'Katolik', 'alias' => 'Katolik'],
            ['kode' => '04', 'label' => 'Hindu', 'alias' => 'Hindu'],
            ['kode' => '05', 'label' => 'Buddha', 'alias' => 'Buddha,Budha'],
            ['kode' => '06', 'label' => 'Khonghucu', 'alias' => 'Khonghucu,Konghucu'],
            ['kode' => '07', 'label' => 'Kepercayaan kepada Tuhan YME', 'alias' => 'Kepercayaan'],
        ]);
    }

    private function seedPendidikan(): void
    {
        $this->upsert('pendidikan', [
            ['kode' => '01', 'label' => 'Tidak sekolah', 'alias' => 'Tidak sekolah,Belum sekolah'],
            ['kode' => '02', 'label' => 'SD / sederajat', 'alias' => 'SD,Sederajat SD'],
            ['kode' => '03', 'label' => 'SMP / sederajat', 'alias' => 'SMP,Sederajat SMP'],
            ['kode' => '04', 'label' => 'SMA / sederajat', 'alias' => 'SMA,SMU,Sederajat SMA'],
            ['kode' => '05', 'label' => 'D1', 'alias' => 'D1,Diploma 1'],
            ['kode' => '06', 'label' => 'D2', 'alias' => 'D2,Diploma 2'],
            ['kode' => '07', 'label' => 'D3', 'alias' => 'D3,Diploma 3'],
            ['kode' => '08', 'label' => 'D4/S1', 'alias' => 'S1,D4,Sarjana'],
            ['kode' => '09', 'label' => 'S2', 'alias' => 'S2,Magister'],
            ['kode' => '10', 'label' => 'S3', 'alias' => 'S3,Doktor'],
        ]);
    }

    private function seedPekerjaan(): void
    {
        $this->upsert('pekerjaan', [
            ['kode' => '01', 'label' => 'Tidak bekerja', 'alias' => 'Tidak bekerja'],
            ['kode' => '02', 'label' => 'Nelayan', 'alias' => 'Nelayan'],
            ['kode' => '03', 'label' => 'Petani', 'alias' => 'Petani'],
            ['kode' => '04', 'label' => 'Peternak', 'alias' => 'Peternak'],
            ['kode' => '05', 'label' => 'PNS/TNI/Polri', 'alias' => 'PNS,TNI,Polri,ASN'],
            ['kode' => '06', 'label' => 'Karyawan Swasta', 'alias' => 'Karyawan Swasta,Swasta'],
            ['kode' => '07', 'label' => 'Pedagang Kecil', 'alias' => 'Pedagang Kecil'],
            ['kode' => '08', 'label' => 'Pedagang Besar', 'alias' => 'Pedagang Besar'],
            ['kode' => '09', 'label' => 'Wiraswasta', 'alias' => 'Wiraswasta,Wirausaha'],
            ['kode' => '10', 'label' => 'Wirausaha', 'alias' => 'Wirausaha'],
            ['kode' => '11', 'label' => 'Buruh', 'alias' => 'Buruh'],
            ['kode' => '12', 'label' => 'Pensiunan', 'alias' => 'Pensiunan'],
            ['kode' => '13', 'label' => 'Meninggal Dunia', 'alias' => 'Meninggal Dunia,Almarhum'],
            ['kode' => '99', 'label' => 'Lainnya', 'alias' => 'Lainnya,Lain-lain'],
        ]);
    }

    private function seedPenghasilan(): void
    {
        $this->upsert('penghasilan_rangkaian', [
            ['kode' => '01', 'label' => '< Rp 500.000', 'alias' => '<500rb,< Rp 500.000'],
            ['kode' => '02', 'label' => 'Rp 500.000 - Rp 999.999', 'alias' => '500rb-1jt'],
            ['kode' => '03', 'label' => 'Rp 1.000.000 - Rp 1.999.999', 'alias' => '1jt-2jt'],
            ['kode' => '04', 'label' => 'Rp 2.000.000 - Rp 4.999.999', 'alias' => '2jt-5jt'],
            ['kode' => '05', 'label' => 'Rp 5.000.000 - Rp 20.000.000', 'alias' => '5jt-20jt'],
            ['kode' => '06', 'label' => '> Rp 20.000.000', 'alias' => '>20jt'],
            ['kode' => '07', 'label' => 'Tidak Berpenghasilan', 'alias' => 'Tidak Berpenghasilan,0'],
        ]);
    }

    private function seedKebutuhanKhusus(): void
    {
        $this->upsert('kebutuhan_khusus', [
            ['kode' => '00', 'label' => 'Tidak ada', 'alias' => 'Tidak,Tidak ada'],
            ['kode' => 'A', 'label' => 'Tuna Netra', 'alias' => 'Netra,A'],
            ['kode' => 'B', 'label' => 'Tuna Rungu', 'alias' => 'Rungu,B'],
            ['kode' => 'C', 'label' => 'Tuna Grahita Ringan', 'alias' => 'Grahita Ringan,C'],
            ['kode' => 'C1', 'label' => 'Tuna Grahita Sedang', 'alias' => 'Grahita Sedang,C1'],
            ['kode' => 'D', 'label' => 'Tuna Daksa Ringan', 'alias' => 'Daksa Ringan,D'],
            ['kode' => 'D1', 'label' => 'Tuna Daksa Sedang', 'alias' => 'Daksa Sedang,D1'],
            ['kode' => 'E', 'label' => 'Tuna Laras', 'alias' => 'Laras,E'],
            ['kode' => 'F', 'label' => 'Tuna Wicara', 'alias' => 'Wicara,F'],
            ['kode' => 'G', 'label' => 'Tuna Ganda', 'alias' => 'Ganda,G'],
            ['kode' => 'H', 'label' => 'Hiper Aktif', 'alias' => 'Hiper Aktif,H'],
            ['kode' => 'I', 'label' => 'Cerdas Istimewa', 'alias' => 'Cerdas Istimewa,I'],
            ['kode' => 'J', 'label' => 'Bakat Istimewa', 'alias' => 'Bakat Istimewa,J'],
            ['kode' => 'K', 'label' => 'Kesulitan Belajar', 'alias' => 'Kesulitan Belajar,K'],
            ['kode' => 'N', 'label' => 'Narkoba', 'alias' => 'Narkoba,N'],
            ['kode' => 'O', 'label' => 'Indigo', 'alias' => 'Indigo,O'],
            ['kode' => 'P', 'label' => 'Down Syndrome', 'alias' => 'Down Syndrome,P'],
            ['kode' => 'Q', 'label' => 'Autis', 'alias' => 'Autis,Q'],
        ]);
    }

    private function seedTempatTinggal(): void
    {
        $this->upsert('tempat_tinggal', [
            ['kode' => '01', 'label' => 'Bersama orang tua', 'alias' => 'Orang tua'],
            ['kode' => '02', 'label' => 'Wali', 'alias' => 'Wali'],
            ['kode' => '03', 'label' => 'Kos', 'alias' => 'Kos,Kost'],
            ['kode' => '04', 'label' => 'Asrama', 'alias' => 'Asrama'],
            ['kode' => '05', 'label' => 'Panti Asuhan', 'alias' => 'Panti Asuhan'],
            ['kode' => '99', 'label' => 'Lainnya', 'alias' => 'Lainnya'],
        ]);
    }

    private function seedModaTransportasi(): void
    {
        $this->upsert('moda_transportasi', [
            ['kode' => '01', 'label' => 'Jalan kaki', 'alias' => 'Jalan kaki'],
            ['kode' => '02', 'label' => 'Kendaraan pribadi', 'alias' => 'Kendaraan pribadi,Motor,Mobil'],
            ['kode' => '03', 'label' => 'Kendaraan Umum/angkot', 'alias' => 'Angkot,Angkutan umum'],
            ['kode' => '04', 'label' => 'Jemputan sekolah', 'alias' => 'Jemputan sekolah,Antar jemput'],
            ['kode' => '05', 'label' => 'Kereta api', 'alias' => 'Kereta api'],
            ['kode' => '06', 'label' => 'Ojek', 'alias' => 'Ojek'],
            ['kode' => '07', 'label' => 'Andong/Bendi/Sado/Dokar/Delman/Beca', 'alias' => 'Andong,Bendi,Dokar'],
            ['kode' => '08', 'label' => 'Perahu penyebrangan/Rakit/Getek', 'alias' => 'Perahu,Rakit'],
            ['kode' => '99', 'label' => 'Lainnya', 'alias' => 'Lainnya'],
        ]);
    }

    private function seedAlasanLayakPip(): void
    {
        $this->upsert('alasan_layak_pip', [
            ['kode' => '01', 'label' => 'Pemegang PKH/KPS/KIP', 'alias' => 'PKH,KPS,KIP'],
            ['kode' => '02', 'label' => 'Penerima BSM 2014', 'alias' => 'BSM'],
            ['kode' => '03', 'label' => 'Yatim Piatu/Panti Asuhan/Panti Sosial', 'alias' => 'Yatim,Panti'],
            ['kode' => '04', 'label' => 'Dampak bencana alam', 'alias' => 'Bencana'],
            ['kode' => '05', 'label' => 'Pernah drop out', 'alias' => 'Drop out'],
            ['kode' => '06', 'label' => 'Siswa miskin/rentan miskin', 'alias' => 'Miskin,Rentan miskin'],
            ['kode' => '07', 'label' => 'Daerah konflik', 'alias' => 'Konflik'],
            ['kode' => '08', 'label' => 'Keluarga terpidana', 'alias' => 'Terpidana,Lapas'],
            ['kode' => '09', 'label' => 'Kelainan fisik', 'alias' => 'Kelainan fisik'],
        ]);
    }

    private function seedProgramBantuan(): void
    {
        $this->upsert('program_bantuan', [
            ['kode' => 'PIP', 'label' => 'Program Indonesia Pintar (PIP)', 'alias' => 'PIP'],
            ['kode' => 'KIP', 'label' => 'Kartu Indonesia Pintar (KIP)', 'alias' => 'KIP'],
            ['kode' => 'PKH', 'label' => 'Program Keluarga Harapan (PKH)', 'alias' => 'PKH'],
            ['kode' => 'BSM', 'label' => 'Bantuan Siswa Miskin (BSM)', 'alias' => 'BSM'],
            ['kode' => 'KKS', 'label' => 'Kartu Keluarga Sejahtera (KKS)', 'alias' => 'KKS'],
            ['kode' => 'SIABAZKu', 'label' => 'Bantuan SIABAZKu', 'alias' => 'SIABAZKu,SIABAZ,SIBAZ'],
        ]);
    }

    private function seedAlasanMutasi(): void
    {
        $this->call(AlasanMutasiSeeder::class);
    }
}