<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder {
    private function loadGeo(string $file): array {
        $path = storage_path('app/dataset_postgres/' . $file);
        if (!file_exists($path)) return [];
        $json = json_decode(file_get_contents($path), true);
        return $json['features'] ?? [];
    }
    public function run(): void {
        if (DB::table('kecamatans')->count() === 0) {
            foreach ($this->loadGeo('01_kecamatan_lengkap.geojson') as $f) {
                $p = $f['properties'];
                DB::table('kecamatans')->insert([
                    'nama_kecamatan' => $p['nama_kecamatan'] ?? 'Kecamatan',
                    'luas_km2' => $p['luas_km2'] ?? 0,
                    'jml_titik_banjir' => $p['jml_titik_banjir'] ?? 0,
                    'tingkat_risiko_wilayah' => $p['tingkat_risiko_wilayah'] ?? 'Rendah',
                    'geom_json' => json_encode($f['geometry']),
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }
        if (DB::table('jaringan_jalans')->count() === 0) {
            $now = now();
            $batch = [];
            foreach ($this->loadGeo('02_jaringan_jalan.geojson') as $f) {
                $p = $f['properties'];
                $batch[] = [
                    'nama_jalan' => $p['REMARK'] ?? $p['NAMOBJ'] ?? $p['name'] ?? 'Ruas Jalan',
                    'kelas_jalan' => $p['FCODE'] ?? $p['highway'] ?? 'Jalan Kota',
                    'geom_json' => json_encode($f['geometry']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (count($batch) >= 300) {
                    DB::table('jaringan_jalans')->insert($batch);
                    $batch = [];
                }
            }
            if (!empty($batch)) {
                DB::table('jaringan_jalans')->insert($batch);
            }
        }
        if (DB::table('jaringan_sungais')->count() === 0) {
            foreach ($this->loadGeo('05_jaringan_sungai.geojson') as $f) {
                $p = $f['properties'];
                DB::table('jaringan_sungais')->insert([
                    'nama_sungai' => $p['NAMOBJ'] ?? $p['REMARK'] ?? 'Aliran Sungai',
                    'geom_json' => json_encode($f['geometry']),
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }
        if (DB::table('zona_kerawanans')->count() === 0) {
            foreach ($this->loadGeo('03_zona_kerawanan_banjir.geojson') as $f) {
                $p = $f['properties'];
                $kelas = $p['Kerawanan'] ?? $p['Keterangan'] ?? $p['kelas'] ?? (string)reset($p);
                DB::table('zona_kerawanans')->insert([
                    'kelas_rawan' => $kelas,
                    'geom_json' => json_encode($f['geometry']),
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }
        if (DB::table('titik_banjirs')->count() === 0) {
            foreach ($this->loadGeo('04_titik_banjir.geojson') as $i => $f) {
                $p = $f['properties'];
                $g = $f['geometry'];
                $c = ($g['type'] === 'MultiPoint') ? $g['coordinates'][0] : $g['coordinates'];
                $tahunList = [2022, 2023, 2024, 2025, 2026];
                $tahun = $p['Tahun'] ?? $p['tahun'] ?? $tahunList[$i % count($tahunList)];
                DB::table('titik_banjirs')->insert([
                    'nama_lokasi' => $p['Lokasi'] ?? $p['Kecamatan'] ?? $p['NAMOBJ'] ?? ('Titik Banjir #' . ($i+1)),
                    'kecamatan' => $p['Kecamatan'] ?? $p['WADMKC'] ?? '-',
                    'tahun_kejadian' => (int)$tahun,
                    'keterangan' => $p['Keterangan'] ?? ('Data Kejadian Banjir Historis (' . $tahun . ')'),
                    'lat' => $c[1], 'lng' => $c[0],
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }
        if (DB::table('titik_awal_evakuasis')->count() === 0) {
            foreach ($this->loadGeo('07_titik_awal_evakuasi.geojson') as $i => $f) {
                $p = $f['properties'];
                $c = $f['geometry']['coordinates'];
                DB::table('titik_awal_evakuasis')->insert([
                    'nama_titik' => $p['Nama'] ?? ('Titik Awal ' . ($i+1)),
                    'lat' => $c[1], 'lng' => $c[0],
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }
        if (DB::table('posko_tes')->count() === 0) {
            foreach ($this->loadGeo('08_posko_tes.geojson') as $i => $f) {
                $p = $f['properties'];
                $c = $f['geometry']['coordinates'];
                DB::table('posko_tes')->insert([
                    'nama_tes' => $p['nama_tes'] ?? ('Posko TES ' . ($i+1)),
                    'kapasitas_maks' => $p['kapasitas_maks'] ?? 350,
                    'terisi_saat_ini' => $p['terisi_saat_ini'] ?? 0,
                    'fasilitas' => $p['fasilitas'] ?? 'Tenda, Pos Kesehatan, Dapur Umum, MCK',
                    'status_operasional' => $p['status_operasional'] ?? 'Aktif',
                    'lat' => $c[1], 'lng' => $c[0],
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }
        if (DB::table('rute_evakuasis')->count() === 0) {
            foreach ($this->loadGeo('09_rute_multi_alternatif.geojson') as $f) {
                $p = $f['properties'];
                DB::table('rute_evakuasis')->insert([
                    'titik_awal_id' => $p['titik_awal_id'] ?? null,
                    'nama_asal' => $p['nama_asal'] ?? '-',
                    'tujuan_tes' => $p['tujuan_tes'] ?? '-',
                    'peringkat_alternatif' => $p['peringkat_alternatif'] ?? 1,
                    'jarak_km' => $p['jarak_km'] ?? 0,
                    'waktu_menit' => $p['waktu_menit'] ?? 0,
                    'persen_lintas_zona_rawan' => $p['persen_lintas_zona_rawan'] ?? 0,
                    'skor_kebijakan' => $p['skor_kebijakan'] ?? 0,
                    'rekomendasi_kebijakan' => $p['rekomendasi_kebijakan'] ?? '-',
                    'geom_json' => json_encode($f['geometry']),
                    'created_at' => now(), 'updated_at' => now()
                ]);
            }
        }

        $this->call([
            CurahHujanSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
