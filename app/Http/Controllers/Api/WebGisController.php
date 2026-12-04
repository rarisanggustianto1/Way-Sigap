<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WebGisController extends Controller
{
    // Ambil seluruh layer GeoJSON langsung dari PostgreSQL (dengan deduplikasi & optimasi payload)
    public function getLayer(Request $req, string $layer)
    {
        $features = [];

        switch ($layer) {
            case 'kecamatan':
                $seen = [];
                foreach (DB::table('kecamatans')->orderBy('nama_kecamatan')->orderBy('id')->get() as $r) {
                    $key = $this->normalizeKecKey($r->nama_kecamatan);
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'nama_kecamatan' => $r->nama_kecamatan,
                            'luas_km2' => $r->luas_km2,
                            'jml_titik_banjir' => $r->jml_titik_banjir,
                            'tingkat_risiko_wilayah' => $r->tingkat_risiko_wilayah,
                        ],
                    ];
                }
                break;

            case 'jalan':
                // Gunakan file GeoJSON ringkas (< 3.5 MB) agar aman terhadap batas payload 4.5 MB Vercel
                $compactPath = public_path('dataset_postgres/02_jaringan_jalan.geojson');
                if (file_exists($compactPath)) {
                    return response()->file($compactPath, [
                        'Content-Type' => 'application/json; charset=UTF-8',
                        'Cache-Control' => 'public, max-age=3600',
                    ]);
                }
                foreach (DB::table('jaringan_jalans')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'nama_jalan' => $r->nama_jalan,
                            'kelas_jalan' => $r->kelas_jalan,
                            'status_akses' => $r->status_akses,
                        ],
                    ];
                }
                break;

            case 'sungai':
                foreach (DB::table('jaringan_sungais')->orderBy('id')->limit(10)->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'nama_sungai' => $r->nama_sungai,
                        ],
                    ];
                }
                break;

            case 'zona':
                $seenZona = [];
                foreach (DB::table('zona_kerawanans')->orderBy('id')->get() as $r) {
                    $zKey = strtolower(trim((string) $r->kelas_rawan));
                    if (isset($seenZona[$zKey])) {
                        continue;
                    }
                    $seenZona[$zKey] = true;
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'kelas_rawan' => $r->kelas_rawan,
                        ],
                    ];
                }
                break;

            case 'banjir':
                $qBanjir = DB::table('titik_banjirs')
                    ->whereNotIn('status_verifikasi', ['Ditolak', 'Surut'])
                    ->orderByDesc('tahun_kejadian')
                    ->orderByDesc('id');
                if ($req->filled('periode') && $req->input('periode') !== 'all') {
                    $qBanjir->where('periode', '=', $req->input('periode'));
                } elseif ($req->filled('tahun') && $req->input('tahun') !== 'all') {
                    $tahun = (int) $req->input('tahun');
                    if ($req->input('mode_tahun') === 'kumulatif') {
                        $qBanjir->where('tahun_kejadian', '<=', $tahun);
                    } else {
                        $qBanjir->where('tahun_kejadian', '=', $tahun);
                    }
                }
                foreach ($qBanjir->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [(float) $r->lng, (float) $r->lat]],
                        'properties' => [
                            'id' => $r->id,
                            'nama_lokasi' => $r->nama_lokasi,
                            'kecamatan' => $r->kecamatan,
                            'tahun_kejadian' => $r->tahun_kejadian,
                            'periode' => $r->periode,
                            'tinggi_air_cm' => $r->tinggi_air_cm,
                            'keterangan' => $r->keterangan,
                            'status_verifikasi' => $r->status_verifikasi,
                            'is_laporan_warga' => str_contains((string) $r->keterangan, '[LAPORAN WARGA]'),
                            'kode_tiket' => $r->kode_tiket ?? null,
                            'jumlah_konfirmasi' => (int) ($r->jumlah_konfirmasi ?? 1),
                            'catatan_tindak_lanjut' => $r->catatan_tindak_lanjut ?? null,
                        ],
                    ];
                }
                break;

            case 'titik-awal':
                $seenAwal = [];
                foreach (DB::table('titik_awal_evakuasis')->orderBy('id')->get() as $r) {
                    $aKey = strtolower(trim((string) $r->nama_titik));
                    if (isset($seenAwal[$aKey])) {
                        continue;
                    }
                    $seenAwal[$aKey] = true;
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [(float) $r->lng, (float) $r->lat]],
                        'properties' => [
                            'id' => $r->id,
                            'nama_titik' => $r->nama_titik,
                        ],
                    ];
                }
                break;

            case 'tes':
                $seenTes = [];
                foreach (DB::table('posko_tes')->orderBy('id')->get() as $r) {
                    $tKey = strtolower(trim((string) $r->nama_tes));
                    if (isset($seenTes[$tKey])) {
                        continue;
                    }
                    $seenTes[$tKey] = true;
                    $kapMaks = max(1, (int) $r->kapasitas_maks);
                    $terisi = max(0, (int) $r->terisi_saat_ini);
                    $sisa = max(0, $kapMaks - $terisi);
                    $statusOp = ($sisa <= 0) ? 'Penuh' : $r->status_operasional;
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [(float) $r->lng, (float) $r->lat]],
                        'properties' => [
                            'id' => $r->id,
                            'nama_tes' => $r->nama_tes,
                            'kapasitas_maks' => $kapMaks,
                            'terisi_saat_ini' => $terisi,
                            'sisa_kapasitas' => $sisa,
                            'persen_terisi' => round(min(100, ($terisi / $kapMaks) * 100), 1),
                            'fasilitas' => $r->fasilitas,
                            'status_operasional' => $statusOp,
                            'status_logistik' => $this->parseStatusLogistik($r->status_logistik ?? null),
                            'kebutuhan_mendesak' => $r->kebutuhan_mendesak ?? null,
                            'ramah_disabilitas' => (bool) ($r->ramah_disabilitas ?? true),
                            'ada_tenaga_medis' => (bool) ($r->ada_tenaga_medis ?? true),
                        ],
                    ];
                }
                break;

            case 'rute':
                $seenRute = [];
                foreach (DB::table('rute_evakuasis')->orderBy('titik_awal_id')->orderBy('peringkat_alternatif')->orderBy('id')->get() as $r) {
                    $rKey = $r->titik_awal_id.'|'.strtolower(trim((string) $r->tujuan_tes));
                    if (isset($seenRute[$rKey])) {
                        continue;
                    }
                    $seenRute[$rKey] = true;
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'titik_awal_id' => $r->titik_awal_id,
                            'nama_asal' => $r->nama_asal,
                            'tujuan_tes' => $r->tujuan_tes,
                            'peringkat_alternatif' => $r->peringkat_alternatif,
                            'jarak_km' => $r->jarak_km,
                            'waktu_menit' => $r->waktu_menit,
                            'persen_lintas_zona_rawan' => $r->persen_lintas_zona_rawan,
                            'skor_kebijakan' => $r->skor_kebijakan,
                            'rekomendasi_kebijakan' => $r->rekomendasi_kebijakan,
                        ],
                    ];
                }
                break;

            default:
                return response()->json(['message' => 'Layer tidak ditemukan'], 404);
        }

        $headers = in_array($layer, ['kecamatan', 'sungai', 'zona', 'titik-awal', 'rute'], true)
            ? ['Cache-Control' => 'public, max-age=300']
            : ['Cache-Control' => 'no-store'];

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
        ], 200, $headers);
    }

    // Mesin Rekomendasi Kebijakan Dinamis per Titik Awal / Wilayah (termasuk kapasitas & jumlah pengungsi)
    public function rekomendasiKebijakan(Request $req, int $titikAwalId)
    {
        $jumlahOrang = max(1, (int) $req->input('jumlah_orang', 1));
        $kelompokRentan = (int) $req->input('kelompok_rentan', 0) === 1;

        $rutes = DB::table('rute_evakuasis')
            ->where('titik_awal_id', $titikAwalId)
            ->orderBy('peringkat_alternatif')
            ->orderBy('id')
            ->get();

        // Deduplikasi posko berdasarkan nama_tes (prioritas ID terkecil)
        $tesMap = [];
        foreach (DB::table('posko_tes')->orderBy('id')->get() as $t) {
            if (! isset($tesMap[$t->nama_tes])) {
                $tesMap[$t->nama_tes] = $t;
            }
        }
        if ($kelompokRentan) {
            $rutes = $rutes->sortBy(function ($r) use ($tesMap) {
                $t = $tesMap[$r->tujuan_tes] ?? null;
                $inklusif = (bool) ($t && (int) ($t->ramah_disabilitas ?? 1) === 1 && (int) ($t->ada_tenaga_medis ?? 1) === 1);

                return $inklusif ? 0 : 1;
            })->values();
        }

        // Ambil titik banjir valid & terverifikasi Bandar Lampung untuk menghitung paparan banjir di tiap jalur
        $validFloods = DB::table('titik_banjirs')
            ->where('status_verifikasi', 'Terverifikasi')
            ->whereBetween('lat', [-10, 0])
            ->where('lng', '>', 100)
            ->get();

        $hasil = [];
        $utamaTerpilih = false;
        $seenTujuan = [];

        foreach ($rutes as $r) {
            if (isset($seenTujuan[$r->tujuan_tes])) {
                continue;
            }
            $seenTujuan[$r->tujuan_tes] = true;

            $tes = $tesMap[$r->tujuan_tes] ?? null;
            $kapMaks = $tes ? max(1, (int) $tes->kapasitas_maks) : 350;
            $terisi = $tes ? max(0, (int) $tes->terisi_saat_ini) : 0;
            $sisaKap = max(0, $kapMaks - $terisi);
            $statusTes = $tes ? (($sisaKap <= 0) ? 'Penuh' : $tes->status_operasional) : 'Aktif';
            $persenTerisi = round(min(100, ($terisi / $kapMaks) * 100), 1);

            $aktifTersedia = ($statusTes === 'Aktif' && $sisaKap > 0);
            $cukupRombongan = ($aktifTersedia && $sisaKap >= $jumlahOrang);

            $statusRekomendasi = 'Cadangan';
            if ($cukupRombongan && ! $utamaTerpilih) {
                $statusRekomendasi = 'DIREKOMENDASIKAN UTAMA';
                $utamaTerpilih = true;
            } elseif (! $aktifTersedia) {
                $statusRekomendasi = 'DIALIHKAN (Posko Penuh / Nonaktif)';
            } elseif (! $cukupRombongan) {
                $statusRekomendasi = "DIALIHKAN (Sisa {$sisaKap} < {$jumlahOrang} Jiwa)";
            }

            $geom = json_decode($r->geom_json, true);
            $banjirDiJalur = $this->hitungBanjirPadaGeometri($geom, $validFloods, 300);
            $inklusif = (bool) ($tes && (int) ($tes->ramah_disabilitas ?? 1) === 1 && (int) ($tes->ada_tenaga_medis ?? 1) === 1);

            if ($kelompokRentan && $inklusif && $aktifTersedia && $cukupRombongan && count($banjirDiJalur) === 0 && ! $utamaTerpilih) {
                $statusRekomendasi = 'DIREKOMENDASIKAN UTAMA';
                $utamaTerpilih = true;
            } elseif ($kelompokRentan && count($banjirDiJalur) > 0) {
                $statusRekomendasi = 'Dialihkan';
            } elseif ($kelompokRentan && ! $inklusif) {
                $statusRekomendasi = 'Dialihkan';
            }

            $hasil[] = [
                'id' => $r->id,
                'posko_tes_id' => $tes ? $tes->id : null,
                'peringkat_awal' => $r->peringkat_alternatif,
                'nama_asal' => $r->nama_asal,
                'tujuan_tes' => $r->tujuan_tes,
                'jarak_km' => $r->jarak_km,
                'waktu_menit' => $r->waktu_menit,
                'persen_lintas_zona_rawan' => $r->persen_lintas_zona_rawan,
                'skor_kebijakan' => $r->skor_kebijakan,
                'status_tes' => $statusTes,
                'kapasitas_maks' => $kapMaks,
                'terisi_saat_ini' => $terisi,
                'sisa_kapasitas' => $sisaKap,
                'persen_terisi' => $persenTerisi,
                'cukup_untuk_rombongan' => $cukupRombongan,
                'jumlah_banjir_di_jalur' => count($banjirDiJalur),
                'status_rekomendasi' => $statusRekomendasi,
                'kelompok_rentan' => $kelompokRentan,
                'ramah_disabilitas' => $inklusif,
                'badge_inklusif' => $inklusif,
                'geometry' => $geom,
            ];
        }

        // Jika semua 3 alternatif utama penuh, cari posko aktif lain di kota yang masih muat
        $pengalihanLain = null;
        if (! $utamaTerpilih) {
            foreach ($tesMap as $t) {
                $sisa = max(0, (int) $t->kapasitas_maks - (int) $t->terisi_saat_ini);
                if ($t->status_operasional === 'Aktif' && $sisa >= $jumlahOrang) {
                    $pengalihanLain = [
                        'posko_tes_id' => $t->id,
                        'nama_tes' => $t->nama_tes,
                        'kapasitas_maks' => (int) $t->kapasitas_maks,
                        'terisi_saat_ini' => (int) $t->terisi_saat_ini,
                        'sisa_kapasitas' => $sisa,
                        'lat' => (float) $t->lat,
                        'lng' => (float) $t->lng,
                    ];
                    break;
                }
            }
        }

        return response()->json([
            'titik_awal_id' => $titikAwalId,
            'jumlah_orang' => $jumlahOrang,
            'semua_penuh' => ! $utamaTerpilih,
            'pengalihan_lain' => $pengalihanLain,
            'alternatif' => $hasil,
        ]);
    }

    /**
     * Masyarakat memilih rute evakuasi & menginput jumlah orang yang akan menuju Posko TES.
     * Otomatis menambah terisi_saat_ini di PostgreSQL, mengubah status ke Penuh jika penuh,
     * dan merekomendasikan Posko alternatif jika kapasitas tidak cukup / penuh.
     */
    public function pilihRuteEvakuasi(Request $req)
    {
        $jumlahOrang = (int) $req->input('jumlah_orang', 1);
        if ($jumlahOrang < 1 || $jumlahOrang > 500) {
            return response()->json([
                'message' => 'Jumlah orang harus antara 1 sampai 500 jiwa.',
            ], 422);
        }

        $poskoId = $req->input('posko_tes_id');
        $tujuanTes = trim((string) $req->input('tujuan_tes', ''));
        $titikAwalId = $req->filled('titik_awal_id') ? (int) $req->input('titik_awal_id') : null;
        $namaAsal = trim((string) $req->input('nama_asal', 'Lokasi Warga'));
        $koordinator = trim((string) $req->input('nama_koordinator', 'Perwakilan Warga'));
        $catatan = trim((string) $req->input('catatan', ''));

        $result = DB::transaction(function () use ($poskoId, $tujuanTes, $jumlahOrang, $titikAwalId, $namaAsal, $koordinator, $catatan) {
            $query = DB::table('posko_tes');
            if ($poskoId) {
                $posko = $query->where('id', (int) $poskoId)->lockForUpdate()->first();
            } else {
                $posko = $query->where('nama_tes', $tujuanTes)->orderBy('id')->lockForUpdate()->first();
            }

            if (! $posko) {
                return ['code' => 404, 'payload' => ['message' => 'Posko TES tujuan tidak ditemukan.']];
            }

            $kapMaks = max(1, (int) $posko->kapasitas_maks);
            $terisi = max(0, (int) $posko->terisi_saat_ini);
            $sisa = max(0, $kapMaks - $terisi);
            $statusSekarang = ($sisa <= 0) ? 'Penuh' : $posko->status_operasional;

            // Cek apakah penuh atau tidak cukup untuk jumlah orang yang diinput
            if ($statusSekarang !== 'Aktif' || $sisa < $jumlahOrang) {
                $alternatif = $this->cariAlternatifPoskoTersedia($posko->id, $posko->nama_tes, $jumlahOrang, $titikAwalId);
                $alasan = ($statusSekarang !== 'Aktif' || $sisa <= 0)
                    ? "Posko {$posko->nama_tes} saat ini sudah PENUH ({$terisi}/{$kapMaks} jiwa)."
                    : "Kapasitas tersisa di {$posko->nama_tes} hanya {$sisa} jiwa, tidak cukup untuk {$jumlahOrang} orang.";

                $saran = ! empty($alternatif)
                    ? " Direkomendasikan beralih ke {$alternatif[0]['nama_tes']} (sisa {$alternatif[0]['sisa_kapasitas']} jiwa)."
                    : ' Seluruh Posko TES saat ini penuh atau tidak mencukupi rombongan ini; segera hubungi BPBD.';

                return [
                    'code' => 422,
                    'payload' => [
                        'status' => 'penuh_atau_kurang',
                        'message' => $alasan.$saran,
                        'posko' => [
                            'id' => $posko->id,
                            'nama_tes' => $posko->nama_tes,
                            'kapasitas_maks' => $kapMaks,
                            'terisi_saat_ini' => $terisi,
                            'sisa_kapasitas' => $sisa,
                            'status_operasional' => $statusSekarang,
                        ],
                        'alternatif_rekomendasi' => $alternatif,
                    ],
                ];
            }

            $terisiBaru = $terisi + $jumlahOrang;
            $sisaBaru = max(0, $kapMaks - $terisiBaru);
            $autoPenuh = ($sisaBaru <= 0);
            $statusBaru = $autoPenuh ? 'Penuh' : 'Aktif';
            $now = now();

            DB::table('posko_tes')->where('id', $posko->id)->update([
                'terisi_saat_ini' => $terisiBaru,
                'status_operasional' => $statusBaru,
                'updated_at' => $now,
            ]);

            $regId = null;
            if (Schema::hasTable('registrasi_evakuasis')) {
                $regId = DB::table('registrasi_evakuasis')->insertGetId([
                    'posko_tes_id' => $posko->id,
                    'nama_tes' => $posko->nama_tes,
                    'titik_awal_id' => $titikAwalId,
                    'nama_asal' => $namaAsal !== '' ? $namaAsal : 'Lokasi Warga',
                    'nama_koordinator' => $koordinator !== '' ? $koordinator : 'Perwakilan Warga',
                    'jumlah_orang' => $jumlahOrang,
                    'catatan' => $catatan !== '' ? $catatan : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $alternatifBerikutnya = $autoPenuh
                ? $this->cariAlternatifPoskoTersedia($posko->id, $posko->nama_tes, 1, $titikAwalId)
                : [];

            return [
                'code' => 200,
                'payload' => [
                    'status' => 'berhasil',
                    'registrasi_id' => $regId,
                    'auto_penuh' => $autoPenuh,
                    'message' => $autoPenuh
                        ? "Tercatat {$jumlahOrang} orang menuju {$posko->nama_tes}. Posko ini sekarang PENUH ({$terisiBaru}/{$kapMaks} jiwa) dan rute otomatis dialihkan untuk warga berikutnya."
                        : "Berhasil mendaftarkan {$jumlahOrang} orang menuju {$posko->nama_tes}. Terisi: {$terisiBaru}/{$kapMaks} jiwa (sisa {$sisaBaru} jiwa).",
                    'posko' => [
                        'id' => $posko->id,
                        'nama_tes' => $posko->nama_tes,
                        'kapasitas_maks' => $kapMaks,
                        'terisi_saat_ini' => $terisiBaru,
                        'sisa_kapasitas' => $sisaBaru,
                        'persen_terisi' => round(min(100, ($terisiBaru / $kapMaks) * 100), 1),
                        'status_operasional' => $statusBaru,
                    ],
                    'alternatif_berikutnya' => $alternatifBerikutnya,
                ],
            ];
        });

        return response()->json($result['payload'], $result['code']);
    }

    /**
     * Ringkasan live kapasitas seluruh Posko TES & riwayat registrasi warga terbaru.
     */
    public function ringkasanEvakuasi()
    {
        $poskos = [];
        $seen = [];
        $totalMaks = 0;
        $totalTerisi = 0;
        $poskoPenuh = 0;

        foreach (DB::table('posko_tes')->orderBy('id')->get() as $r) {
            $k = strtolower(trim((string) $r->nama_tes));
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $maks = max(1, (int) $r->kapasitas_maks);
            $terisi = max(0, (int) $r->terisi_saat_ini);
            $sisa = max(0, $maks - $terisi);
            $status = ($sisa <= 0) ? 'Penuh' : $r->status_operasional;
            $totalMaks += $maks;
            $totalTerisi += $terisi;
            if ($status !== 'Aktif' || $sisa <= 0) {
                $poskoPenuh++;
            }
            $poskos[] = [
                'id' => $r->id,
                'nama_tes' => $r->nama_tes,
                'kapasitas_maks' => $maks,
                'terisi_saat_ini' => $terisi,
                'sisa_kapasitas' => $sisa,
                'persen_terisi' => round(min(100, ($terisi / $maks) * 100), 1),
                'status_operasional' => $status,
            ];
        }

        $riwayat = [];
        $totalRegistrasi = 0;
        if (Schema::hasTable('registrasi_evakuasis')) {
            $totalRegistrasi = DB::table('registrasi_evakuasis')->count();
            $riwayat = DB::table('registrasi_evakuasis')
                ->orderByDesc('id')
                ->limit(15)
                ->get()
                ->map(fn ($x) => [
                    'id' => $x->id,
                    'nama_tes' => $x->nama_tes,
                    'nama_asal' => $x->nama_asal,
                    'nama_koordinator' => $x->nama_koordinator,
                    'jumlah_orang' => (int) $x->jumlah_orang,
                    'waktu' => $x->created_at,
                ])->toArray();
        }

        return response()->json([
            'total_kapasitas_maks' => $totalMaks,
            'total_terisi' => $totalTerisi,
            'total_sisa' => max(0, $totalMaks - $totalTerisi),
            'jumlah_posko_penuh' => $poskoPenuh,
            'total_registrasi' => $totalRegistrasi,
            'poskos' => $poskos,
            'riwayat_terbaru' => $riwayat,
        ]);
    }

    /**
     * Admin: Reset kapasitas terisi Posko TES (id=0 untuk reset semua posko & riwayat demo).
     */
    public function resetKapasitasTes(int $id)
    {
        $now = now();
        if ($id === 0) {
            DB::table('posko_tes')->update([
                'terisi_saat_ini' => 0,
                'status_operasional' => 'Aktif',
                'updated_at' => $now,
            ]);
            if (Schema::hasTable('registrasi_evakuasis')) {
                DB::table('registrasi_evakuasis')->delete();
            }

            return response()->json(['message' => 'Seluruh kapasitas Posko TES berhasil direset ke 0 (Aktif).']);
        }

        DB::table('posko_tes')->where('id', $id)->update([
            'terisi_saat_ini' => 0,
            'status_operasional' => 'Aktif',
            'updated_at' => $now,
        ]);
        if (Schema::hasTable('registrasi_evakuasis')) {
            DB::table('registrasi_evakuasis')->where('posko_tes_id', $id)->delete();
        }

        return response()->json(['message' => 'Kapasitas Posko TES berhasil direset ke 0 (Aktif).']);
    }

    /**
     * Admin: Monitoring jumlah & daftar kejadian banjir di koridor setiap jalur evakuasi.
     */
    public function monitoringBanjirJalur(Request $req)
    {
        $radiusM = max(50, min(2000, (int) $req->input('radius_m', 300)));
        $hanyaUtama = filter_var($req->input('hanya_utama', false), FILTER_VALIDATE_BOOLEAN);

        $qFlood = DB::table('titik_banjirs')
            ->where('status_verifikasi', 'Terverifikasi')
            ->whereBetween('lat', [-10, 0])
            ->where('lng', '>', 100)
            ->orderByDesc('tahun_kejadian')
            ->orderByDesc('id');

        if ($req->filled('tahun') && $req->input('tahun') !== 'all') {
            $qFlood->where('tahun_kejadian', '=', (int) $req->input('tahun'));
        }
        $floods = $qFlood->get();

        $qRute = DB::table('rute_evakuasis')
            ->orderBy('titik_awal_id')
            ->orderBy('peringkat_alternatif')
            ->orderBy('id');

        if ($hanyaUtama) {
            $qRute->where('peringkat_alternatif', 1);
        }

        $seenRute = [];
        $jalurList = [];
        $uniqueFloodIdsOnRoutes = [];
        $jalurTerdampak = 0;
        $totalPaparan = 0;

        foreach ($qRute->get() as $r) {
            $rKey = $r->titik_awal_id.'|'.strtolower(trim((string) $r->tujuan_tes));
            if (isset($seenRute[$rKey])) {
                continue;
            }
            $seenRute[$rKey] = true;

            $geom = json_decode($r->geom_json, true);
            $matched = $this->hitungBanjirPadaGeometri($geom, $floods, $radiusM);
            $jml = count($matched);

            if ($jml > 0) {
                $jalurTerdampak++;
                $totalPaparan += $jml;
                foreach ($matched as $m) {
                    $uniqueFloodIdsOnRoutes[$m['id']] = true;
                }
            }

            $statusJalur = $jml === 0 ? 'Aman' : ($jml <= 2 ? 'Waspada' : 'Terdampak Berat');

            $jalurList[] = [
                'id' => $r->id,
                'titik_awal_id' => $r->titik_awal_id,
                'nama_asal' => $r->nama_asal,
                'tujuan_tes' => $r->tujuan_tes,
                'peringkat_alternatif' => (int) $r->peringkat_alternatif,
                'jarak_km' => (float) $r->jarak_km,
                'waktu_menit' => (float) $r->waktu_menit,
                'jumlah_titik_banjir' => $jml,
                'status_jalur' => $statusJalur,
                'titik_banjir' => $matched,
                'geometry' => $geom,
            ];
        }

        usort($jalurList, function ($a, $b) {
            if ($b['jumlah_titik_banjir'] !== $a['jumlah_titik_banjir']) {
                return $b['jumlah_titik_banjir'] <=> $a['jumlah_titik_banjir'];
            }

            return $a['peringkat_alternatif'] <=> $b['peringkat_alternatif'];
        });

        return response()->json([
            'radius_m' => $radiusM,
            'ringkasan' => [
                'total_jalur' => count($jalurList),
                'jalur_terdampak' => $jalurTerdampak,
                'jalur_aman' => count($jalurList) - $jalurTerdampak,
                'total_kejadian_banjir_di_jalur' => count($uniqueFloodIdsOnRoutes),
                'total_paparan_kejadian' => $totalPaparan,
                'total_titik_banjir_valid' => $floods->count(),
            ],
            'jalur' => $jalurList,
        ]);
    }

    /**
     * Cari alternatif Posko TES aktif yang masih cukup menampung jumlah orang.
     */
    private function cariAlternatifPoskoTersedia(int $excludeId, string $excludeNama, int $jumlahOrang, ?int $titikAwalId = null): array
    {
        $allTes = [];
        $seen = [];
        foreach (DB::table('posko_tes')->orderBy('id')->get() as $t) {
            $k = strtolower(trim((string) $t->nama_tes));
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $allTes[$t->nama_tes] = $t;
        }

        $prioritasNama = [];
        $ruteMeta = [];
        if ($titikAwalId) {
            $rutes = DB::table('rute_evakuasis')
                ->where('titik_awal_id', $titikAwalId)
                ->orderBy('peringkat_alternatif')
                ->get();
            foreach ($rutes as $r) {
                $prioritasNama[] = $r->tujuan_tes;
                $ruteMeta[$r->tujuan_tes] = [
                    'jarak_km' => (float) $r->jarak_km,
                    'waktu_menit' => (float) $r->waktu_menit,
                    'peringkat_alternatif' => (int) $r->peringkat_alternatif,
                ];
            }
        }

        $candidates = [];
        foreach ($allTes as $nama => $t) {
            if ((int) $t->id === $excludeId || strcasecmp($nama, $excludeNama) === 0) {
                continue;
            }
            $maks = max(1, (int) $t->kapasitas_maks);
            $terisi = max(0, (int) $t->terisi_saat_ini);
            $sisa = max(0, $maks - $terisi);
            if ($t->status_operasional !== 'Aktif' || $sisa < $jumlahOrang) {
                continue;
            }

            $rank = array_search($nama, $prioritasNama, true);
            $candidates[] = [
                'posko_tes_id' => (int) $t->id,
                'nama_tes' => $t->nama_tes,
                'kapasitas_maks' => $maks,
                'terisi_saat_ini' => $terisi,
                'sisa_kapasitas' => $sisa,
                'lat' => (float) $t->lat,
                'lng' => (float) $t->lng,
                'jarak_km' => $ruteMeta[$nama]['jarak_km'] ?? null,
                'waktu_menit' => $ruteMeta[$nama]['waktu_menit'] ?? null,
                '_sort_rank' => ($rank === false) ? 999 : $rank,
            ];
        }

        usort($candidates, function ($a, $b) {
            if ($a['_sort_rank'] !== $b['_sort_rank']) {
                return $a['_sort_rank'] <=> $b['_sort_rank'];
            }

            return $b['sisa_kapasitas'] <=> $a['sisa_kapasitas'];
        });

        return array_map(function ($c) {
            unset($c['_sort_rank']);

            return $c;
        }, $candidates);
    }

    /**
     * Hitung daftar titik banjir yang berada dalam radius (meter) dari geometri LineString/MultiLineString jalur evakuasi.
     */
    private function hitungBanjirPadaGeometri(?array $geom, $floods, int $radiusM = 300): array
    {
        if (! $geom || empty($geom['coordinates'])) {
            return [];
        }

        $lines = [];
        $type = $geom['type'] ?? '';
        if ($type === 'LineString') {
            $lines[] = $geom['coordinates'];
        } elseif ($type === 'MultiLineString') {
            $lines = $geom['coordinates'];
        } else {
            return [];
        }

        // Precompute bounding box kasar (padding ~0.02 derajat ~2.2 km) agar sangat cepat
        $minLat = 90.0;
        $maxLat = -90.0;
        $minLng = 180.0;
        $maxLng = -180.0;
        foreach ($lines as $line) {
            foreach ($line as $pt) {
                if (! is_array($pt) || count($pt) < 2) {
                    continue;
                }
                $lng = (float) $pt[0];
                $lat = (float) $pt[1];
                if ($lat < $minLat) {
                    $minLat = $lat;
                }
                if ($lat > $maxLat) {
                    $maxLat = $lat;
                }
                if ($lng < $minLng) {
                    $minLng = $lng;
                }
                if ($lng > $maxLng) {
                    $maxLng = $lng;
                }
            }
        }
        $padDeg = ($radiusM / 111000.0) + 0.002;
        $minLat -= $padDeg;
        $maxLat += $padDeg;
        $minLng -= $padDeg;
        $maxLng += $padDeg;

        $matched = [];
        foreach ($floods as $f) {
            $fLat = (float) $f->lat;
            $fLng = (float) $f->lng;
            if ($fLat < $minLat || $fLat > $maxLat || $fLng < $minLng || $fLng > $maxLng) {
                continue;
            }

            $minDist = INF;
            foreach ($lines as $line) {
                $cnt = count($line);
                for ($i = 0; $i < $cnt - 1; $i++) {
                    $d = $this->jarakTitikKeSegmenMeter(
                        $fLat, $fLng,
                        (float) $line[$i][1], (float) $line[$i][0],
                        (float) $line[$i + 1][1], (float) $line[$i + 1][0]
                    );
                    if ($d < $minDist) {
                        $minDist = $d;
                    }
                }
            }

            if ($minDist <= $radiusM) {
                $matched[] = [
                    'id' => (int) $f->id,
                    'nama_lokasi' => $f->nama_lokasi,
                    'kecamatan' => $f->kecamatan,
                    'tahun_kejadian' => (int) $f->tahun_kejadian,
                    'tinggi_air_cm' => (int) ($f->tinggi_air_cm ?? 40),
                    'jarak_meter' => (int) round($minDist),
                    'lat' => $fLat,
                    'lng' => $fLng,
                ];
            }
        }

        usort($matched, fn ($a, $b) => $a['jarak_meter'] <=> $b['jarak_meter']);

        return $matched;
    }

    /**
     * Jarak terdekat (meter) dari titik (pLat, pLng) ke segmen garis (aLat, aLng) - (bLat, bLng).
     */
    private function jarakTitikKeSegmenMeter(float $pLat, float $pLng, float $aLat, float $aLng, float $bLat, float $bLng): float
    {
        $cosLat = cos(deg2rad($pLat));
        $mPerDegLat = 111132.0;
        $mPerDegLng = 111320.0 * $cosLat;

        $ax = ($aLng - $pLng) * $mPerDegLng;
        $ay = ($aLat - $pLat) * $mPerDegLat;
        $bx = ($bLng - $pLng) * $mPerDegLng;
        $by = ($bLat - $pLat) * $mPerDegLat;

        $dx = $bx - $ax;
        $dy = $by - $ay;
        $lenSq = $dx * $dx + $dy * $dy;

        if ($lenSq <= 1e-9) {
            return sqrt($ax * $ax + $ay * $ay);
        }

        $t = max(0.0, min(1.0, (-$ax * $dx - $ay * $dy) / $lenSq));
        $projX = $ax + $t * $dx;
        $projY = $ay + $t * $dy;

        return sqrt($projX * $projX + $projY * $projY);
    }

    // CRUD POSKO TES
    public function storeTes(Request $req)
    {
        $id = DB::table('posko_tes')->insertGetId([
            'nama_tes' => $req->input('nama_tes', 'Posko TES Baru'),
            'kapasitas_maks' => (int) $req->input('kapasitas_maks', 350),
            'terisi_saat_ini' => (int) $req->input('terisi_saat_ini', 0),
            'fasilitas' => $req->input('fasilitas', 'Tenda, Pos Kesehatan, Dapur Umum, MCK'),
            'status_operasional' => $req->input('status_operasional', 'Aktif'),
            'status_logistik' => json_encode([
                'makanan' => 'Tersedia',
                'air_bersih' => 'Tersedia',
                'selimut' => 'Tersedia',
                'obat_p3k' => 'Tersedia',
            ]),
            'kebutuhan_mendesak' => null,
            'ramah_disabilitas' => true,
            'ada_tenaga_medis' => true,
            'lat' => (float) $req->input('lat'),
            'lng' => (float) $req->input('lng'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Posko TES ditambahkan', 'id' => $id]);
    }

    public function updateTes(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'nama_tes', 'kapasitas_maks', 'terisi_saat_ini', 'fasilitas', 'status_operasional', 'lat', 'lng',
            'status_logistik', 'kebutuhan_mendesak', 'ramah_disabilitas', 'ada_tenaga_medis',
        ]), fn ($v) => $v !== null);
        $data['updated_at'] = now();
        DB::table('posko_tes')->where('id', $id)->update($data);

        return response()->json(['message' => 'Posko TES diperbarui']);
    }

    public function updateLogistikTes(Request $req, int $id)
    {
        $row = DB::table('posko_tes')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['message' => 'Posko TES tidak ditemukan.'], 404);
        }

        $status = [
            'makanan' => $req->input('makanan', $this->parseStatusLogistik($row->status_logistik ?? null)['makanan']),
            'air_bersih' => $req->input('air_bersih', $this->parseStatusLogistik($row->status_logistik ?? null)['air_bersih']),
            'selimut' => $req->input('selimut', $this->parseStatusLogistik($row->status_logistik ?? null)['selimut']),
            'obat_p3k' => $req->input('obat_p3k', $this->parseStatusLogistik($row->status_logistik ?? null)['obat_p3k']),
        ];
        $valid = ['Tersedia', 'Menipis', 'Habis'];
        foreach ($status as $key => $value) {
            $status[$key] = in_array($value, $valid, true) ? $value : 'Tersedia';
        }

        DB::table('posko_tes')->where('id', $id)->update([
            'status_logistik' => json_encode($status),
            'kebutuhan_mendesak' => $req->input('kebutuhan_mendesak'),
            'ramah_disabilitas' => filter_var($req->input('ramah_disabilitas', true), FILTER_VALIDATE_BOOLEAN),
            'ada_tenaga_medis' => filter_var($req->input('ada_tenaga_medis', true), FILTER_VALIDATE_BOOLEAN),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Status logistik Posko TES diperbarui.',
            'status_logistik' => $status,
        ]);
    }

    public function destroyTes(int $id)
    {
        DB::table('posko_tes')->where('id', $id)->delete();

        return response()->json(['message' => 'Posko TES dihapus']);
    }

    // CRUD TITIK BANJIR & ALUR LAPORAN WARGA -> VERIFIKASI ADMIN
    public function laporBanjirWarga(Request $req)
    {
        $lat = (float) $req->input('lat', 0);
        $lng = (float) $req->input('lng', 0);
        if ($lat < -10 || $lat > 0 || $lng < 100 || $lng > 110) {
            return response()->json(['message' => 'Koordinat lokasi laporan tidak valid di wilayah Bandar Lampung.'], 422);
        }

        $namaLokasi = trim((string) $req->input('nama_lokasi', ''));
        if ($namaLokasi === '') {
            return response()->json(['message' => 'Nama lokasi genangan banjir wajib diisi.'], 422);
        }

        $namaPelapor = trim((string) $req->input('nama_pelapor', 'Warga Setempat')) ?: 'Warga Setempat';
        $kecamatan = trim((string) $req->input('kecamatan', 'Bandar Lampung')) ?: 'Bandar Lampung';
        $tinggiAir = max(5, min(500, (int) $req->input('tinggi_air_cm', 50)));
        $ketAsli = trim((string) $req->input('keterangan', 'Laporan genangan banjir dari masyarakat.'));
        $periode = $req->input('periode');
        if (! $periode || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = '2026-10';
        }
        $tahun = (int) substr($periode, 0, 4);
        $keteranganTag = "[LAPORAN WARGA] Pelapor: {$namaPelapor} • {$ketAsli}";

        $id = DB::table('titik_banjirs')->insertGetId([
            'nama_lokasi' => $namaLokasi,
            'kecamatan' => $kecamatan,
            'tahun_kejadian' => $tahun,
            'periode' => $periode,
            'tinggi_air_cm' => $tinggiAir,
            'keterangan' => $keteranganTag,
            'status_verifikasi' => 'Menunggu Verifikasi',
            'kode_tiket' => null,
            'jumlah_konfirmasi' => 1,
            'lat' => $lat,
            'lng' => $lng,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $kodeTiket = 'SIGAP-'.$tahun.'-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
        DB::table('titik_banjirs')->where('id', $id)->update([
            'kode_tiket' => $kodeTiket,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => "Laporan banjir di {$namaLokasi} (Kec. {$kecamatan}) berhasil dikirim! Status: Menunggu Verifikasi Admin BPBD.",
            'id' => $id,
            'kode_tiket' => $kodeTiket,
            'kecamatan' => $kecamatan,
            'status_verifikasi' => 'Menunggu Verifikasi',
        ], 201);
    }

    public function lacakLaporanBanjir(string $kode)
    {
        $row = DB::table('titik_banjirs')->where('kode_tiket', strtoupper(trim($kode)))->first();
        if (! $row) {
            return response()->json(['message' => 'Kode tiket tidak ditemukan.'], 404);
        }

        return response()->json([
            'id' => (int) $row->id,
            'kode_tiket' => $row->kode_tiket,
            'nama_lokasi' => $row->nama_lokasi,
            'status_verifikasi' => $row->status_verifikasi,
            'tinggi_air_cm' => (int) $row->tinggi_air_cm,
            'kecamatan' => $row->kecamatan,
            'keterangan' => str_replace('[LAPORAN WARGA] ', '', (string) $row->keterangan),
            'jumlah_konfirmasi' => (int) ($row->jumlah_konfirmasi ?? 1),
            'catatan_tindak_lanjut' => $row->catatan_tindak_lanjut ?? null,
            'lat' => (float) $row->lat,
            'lng' => (float) $row->lng,
        ]);
    }

    public function konfirmasiLaporanBanjir(int $id)
    {
        $row = DB::table('titik_banjirs')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['message' => 'Laporan tidak ditemukan.'], 404);
        }
        if ($row->status_verifikasi !== 'Menunggu Verifikasi') {
            return response()->json(['message' => 'Laporan sudah tidak dalam status menunggu verifikasi.'], 422);
        }
        $jumlah = (int) ($row->jumlah_konfirmasi ?? 1) + 1;
        DB::table('titik_banjirs')->where('id', $id)->update([
            'jumlah_konfirmasi' => $jumlah,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Konfirmasi kejadian berhasil ditambahkan.',
            'id' => $id,
            'kode_tiket' => $row->kode_tiket,
            'jumlah_konfirmasi' => $jumlah,
        ]);
    }

    public function daftarLaporanBanjir()
    {
        $rows = DB::table('titik_banjirs')
            ->where(function ($q) {
                $q->where('status_verifikasi', 'Menunggu Verifikasi')
                    ->orWhere('status_verifikasi', 'Surut')
                    ->orWhere('keterangan', 'like', '%[LAPORAN WARGA]%');
            })
            ->where('status_verifikasi', '!=', 'Ditolak')
            ->orderByRaw("CASE WHEN jumlah_konfirmasi >= 3 AND status_verifikasi = 'Menunggu Verifikasi' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN status_verifikasi = 'Menunggu Verifikasi' THEN 0 WHEN status_verifikasi = 'Terverifikasi' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        $pendingCount = 0;
        $verifiedCount = 0;
        $surutCount = 0;
        $items = [];
        foreach ($rows as $r) {
            if ($r->status_verifikasi === 'Menunggu Verifikasi') {
                $pendingCount++;
            } elseif ($r->status_verifikasi === 'Terverifikasi') {
                $verifiedCount++;
            } elseif ($r->status_verifikasi === 'Surut') {
                $surutCount++;
            }
            $items[] = [
                'id' => (int) $r->id,
                'kode_tiket' => $r->kode_tiket ?? null,
                'jumlah_konfirmasi' => (int) ($r->jumlah_konfirmasi ?? 1),
                'prioritas_warga' => ((int) ($r->jumlah_konfirmasi ?? 1) >= 3),
                'catatan_tindak_lanjut' => $r->catatan_tindak_lanjut ?? null,
                'nama_lokasi' => $r->nama_lokasi,
                'kecamatan' => $r->kecamatan,
                'tinggi_air_cm' => (int) ($r->tinggi_air_cm ?? 40),
                'keterangan' => str_replace('[LAPORAN WARGA] ', '', (string) $r->keterangan),
                'status_verifikasi' => $r->status_verifikasi,
                'periode' => $r->periode,
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
                'created_at' => (string) $r->created_at,
            ];
        }

        return response()->json([
            'pending_count' => $pendingCount,
            'verified_count' => $verifiedCount,
            'surut_count' => $surutCount,
            'items' => $items,
        ]);
    }

    public function verifikasiLaporanBanjir(Request $req, int $id)
    {
        $row = DB::table('titik_banjirs')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['message' => 'Laporan banjir tidak ditemukan.'], 404);
        }

        $aksi = strtolower(trim((string) $req->input('aksi', 'verifikasi')));
        $catatan = trim((string) $req->input('catatan_tindak_lanjut', ''));
        if ($catatan !== '') {
            DB::table('titik_banjirs')->where('id', $id)->update([
                'catatan_tindak_lanjut' => $catatan,
                'updated_at' => now(),
            ]);
        }

        // 1. Tolak / Hapus permanen (untuk laporan palsu / bersih data demo)
        if (in_array($aksi, ['tolak', 'hapus'], true)) {
            DB::table('titik_banjirs')->where('id', $id)->delete();
            $msg = $aksi === 'hapus'
                ? "Riwayat laporan {$row->nama_lokasi} (Kec. {$row->kecamatan}) berhasil dihapus."
                : "Laporan banjir {$row->nama_lokasi} ditolak dan dihapus.";

            return response()->json([
                'message' => $msg,
                'aksi' => $aksi,
                'kecamatan' => $row->kecamatan,
            ]);
        }

        // 2. Nonaktifkan Area Banjir / Tandai Surut (poligon merah dimatikan, riwayat tetap tersimpan)
        if (in_array($aksi, ['surut', 'nonaktifkan'], true)) {
            $ket = (string) $row->keterangan;
            if (! str_contains($ket, '[LAPORAN WARGA]')) {
                $ket = '[LAPORAN WARGA] '.$ket;
            }
            DB::table('titik_banjirs')->where('id', $id)->update([
                'status_verifikasi' => 'Surut',
                'keterangan' => $ket,
                'updated_at' => now(),
            ]);

            // Hitung ulang jumlah titik banjir aktif & tingkat risiko kecamatan (tanpa tarik geom_json!)
            $kecKey = $this->normalizeKecKey($row->kecamatan);
            if ($kecKey !== '') {
                $jmlAktif = DB::table('titik_banjirs')
                    ->select('kecamatan')
                    ->where('status_verifikasi', 'Terverifikasi')
                    ->get()
                    ->filter(fn ($f) => $this->normalizeKecKey($f->kecamatan) === $kecKey)
                    ->count();
                $risikoBaru = $jmlAktif >= 4 ? 'Tinggi' : ($jmlAktif >= 2 ? 'Sedang' : 'Rendah');
                foreach (DB::table('kecamatans')->select('id', 'nama_kecamatan')->get() as $k) {
                    if ($this->normalizeKecKey($k->nama_kecamatan) === $kecKey) {
                        DB::table('kecamatans')->where('id', $k->id)->update([
                            'jml_titik_banjir' => $jmlAktif,
                            'tingkat_risiko_wilayah' => $risikoBaru,
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            return response()->json([
                'message' => "Area banjir {$row->nama_lokasi} (Kec. {$row->kecamatan}) DINONAKTIFKAN (Banjir Surut). Poligon tidak lagi berwarna merah.",
                'aksi' => 'surut',
                'id' => $id,
                'kecamatan' => $row->kecamatan,
                'status_verifikasi' => 'Surut',
            ]);
        }

        // 3. Verifikasi / Aktifkan kembali -> status Terverifikasi -> daerah berubah merah di peta
        $ket = (string) $row->keterangan;
        if (! str_contains($ket, '[LAPORAN WARGA]')) {
            $ket = '[LAPORAN WARGA] '.$ket;
        }
        DB::table('titik_banjirs')->where('id', $id)->update([
            'status_verifikasi' => 'Terverifikasi',
            'keterangan' => $ket,
            'updated_at' => now(),
        ]);

        $kecKey = $this->normalizeKecKey($row->kecamatan);
        if ($kecKey !== '') {
            $jmlBaru = DB::table('titik_banjirs')
                ->select('kecamatan')
                ->where('status_verifikasi', 'Terverifikasi')
                ->get()
                ->filter(fn ($f) => $this->normalizeKecKey($f->kecamatan) === $kecKey)
                ->count();
            foreach (DB::table('kecamatans')->select('id', 'nama_kecamatan')->get() as $k) {
                if ($this->normalizeKecKey($k->nama_kecamatan) === $kecKey) {
                    DB::table('kecamatans')->where('id', $k->id)->update([
                        'jml_titik_banjir' => $jmlBaru,
                        'tingkat_risiko_wilayah' => 'Tinggi',
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        return response()->json([
            'message' => "Laporan banjir di {$row->nama_lokasi} (Kec. {$row->kecamatan}) TERVERIFIKASI! Wilayah Kec. {$row->kecamatan} kini berubah MERAH (Siaga Banjir) di peta.",
            'aksi' => 'verifikasi',
            'id' => $id,
            'kecamatan' => $row->kecamatan,
            'status_verifikasi' => 'Terverifikasi',
        ]);
    }

    public function storeBanjir(Request $req)
    {
        $tahun = (int) $req->input('tahun_kejadian', 2026);
        $periode = $req->input('periode');
        if (! $periode || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = sprintf('%04d-%02d', $tahun, min(12, max(1, (int) date('m'))));
        }

        $id = DB::table('titik_banjirs')->insertGetId([
            'nama_lokasi' => $req->input('nama_lokasi', 'Titik Banjir Baru'),
            'kecamatan' => $req->input('kecamatan', 'Bandar Lampung'),
            'tahun_kejadian' => $tahun,
            'periode' => $periode,
            'tinggi_air_cm' => (int) $req->input('tinggi_air_cm', 50),
            'keterangan' => $req->input('keterangan', 'Laporan Web GIS Dinamis'),
            'status_verifikasi' => $req->input('status_verifikasi', 'Terverifikasi'),
            'lat' => (float) $req->input('lat'),
            'lng' => (float) $req->input('lng'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Titik banjir ditambahkan', 'id' => $id, 'periode' => $periode]);
    }

    public function updateBanjir(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'nama_lokasi', 'kecamatan', 'tahun_kejadian', 'periode', 'tinggi_air_cm', 'keterangan', 'status_verifikasi', 'lat', 'lng',
        ]), fn ($v) => $v !== null);
        $data['updated_at'] = now();
        DB::table('titik_banjirs')->where('id', $id)->update($data);

        return response()->json(['message' => 'Titik banjir diperbarui']);
    }

    public function destroyBanjir(int $id)
    {
        DB::table('titik_banjirs')->where('id', $id)->delete();

        return response()->json(['message' => 'Titik banjir dihapus']);
    }

    // UPDATE INFO WILAYAH KECAMATAN
    public function updateKecamatan(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'luas_km2', 'jml_titik_banjir', 'tingkat_risiko_wilayah',
        ]), fn ($v) => $v !== null);
        $data['updated_at'] = now();
        DB::table('kecamatans')->where('id', $id)->update($data);

        return response()->json(['message' => 'Data wilayah kecamatan diperbarui']);
    }

    // EKSPOR GEOJSON TERBARU
    public function exportLayer(Request $req, string $layer)
    {
        $geojson = $this->getLayer($req, $layer)->getData(true);

        return response()->json($geojson, 200, [
            'Content-Disposition' => "attachment; filename=export_{$layer}_postgres.geojson",
        ]);
    }

    /**
     * Normalisasi nama kecamatan agar pencocokan antar tabel selalu konsisten.
     */
    private function normalizeKecKey(?string $name): string
    {
        $clean = strtoupper(trim((string) $name));
        $clean = preg_replace('/^KEC\.?\s+/i', '', $clean);

        return preg_replace('/\s+/', '', $clean);
    }

    /**
     * Klasifikasi 5 kelas sequential curah hujan bulanan CHIRPS (mm/bulan).
     */
    private function klasifikasiCurahHujan(float $mm): array
    {
        if ($mm >= 325) {
            return ['kelas' => 'Sangat Tinggi (>325)', 'warna' => '#1e3a8a'];
        }
        if ($mm >= 250) {
            return ['kelas' => 'Tinggi (250–325)', 'warna' => '#1d4ed8'];
        }
        if ($mm >= 175) {
            return ['kelas' => 'Sedang (175–250)', 'warna' => '#3b82f6'];
        }
        if ($mm >= 100) {
            return ['kelas' => 'Rendah (100–175)', 'warna' => '#93c5fd'];
        }

        return ['kelas' => 'Sangat Rendah (<100)', 'warna' => '#dbeafe'];
    }

    /**
     * Ambil GeoJSON koroplet curah hujan bulanan per kecamatan (join tabel kecamatans).
     */
    public function getCurahHujan(Request $req)
    {
        $periodes = DB::table('curah_hujan_bulanans')
            ->select('periode')
            ->distinct()
            ->orderBy('periode')
            ->pluck('periode')
            ->toArray();

        $periode = $req->input('periode');
        if (! $periode && ! empty($periodes)) {
            $periode = end($periodes);
        }

        $rows = DB::table('curah_hujan_bulanans')
            ->where('periode', $periode)
            ->get();

        $chMap = [];
        foreach ($rows as $r) {
            $chMap[$this->normalizeKecKey($r->nama_kecamatan)] = $r;
        }

        $features = [];
        $nilaiList = [];
        $hasSimulasi = false;

        $seenKecCh = [];
        foreach (DB::table('kecamatans')->orderBy('nama_kecamatan')->orderBy('id')->get() as $k) {
            $kNorm = $this->normalizeKecKey($k->nama_kecamatan);
            if (isset($seenKecCh[$kNorm])) {
                continue;
            }
            $seenKecCh[$kNorm] = true;
            $row = $chMap[$kNorm] ?? null;
            $mm = $row ? round((float) $row->curah_hujan_mm, 1) : 0.0;
            $ket = $row ? $row->keterangan : 'Belum tersedia';
            if (stripos($ket, 'SIMULASI') !== false) {
                $hasSimulasi = true;
            }
            if ($row) {
                $nilaiList[] = $mm;
            }
            $klas = $this->klasifikasiCurahHujan($mm);

            $features[] = [
                'type' => 'Feature',
                'geometry' => json_decode($k->geom_json, true),
                'properties' => [
                    'id' => $k->id,
                    'nama_kecamatan' => $k->nama_kecamatan,
                    'luas_km2' => $k->luas_km2,
                    'jml_titik_banjir' => $k->jml_titik_banjir,
                    'tingkat_risiko_wilayah' => $k->tingkat_risiko_wilayah,
                    'periode' => $periode,
                    'curah_hujan_mm' => $mm,
                    'kelas_hujan' => $klas['kelas'],
                    'warna_koroplet' => $klas['warna'],
                    'keterangan' => $ket,
                ],
            ];
        }

        $summary = [
            'min_mm' => ! empty($nilaiList) ? round(min($nilaiList), 1) : 0,
            'max_mm' => ! empty($nilaiList) ? round(max($nilaiList), 1) : 0,
            'avg_mm' => ! empty($nilaiList) ? round(array_sum($nilaiList) / count($nilaiList), 1) : 0,
            'keterangan' => $hasSimulasi ? 'SIMULASI' : 'Data Asli (CHIRPS v3.0 UCSB)',
        ];

        return response()->json([
            'type' => 'FeatureCollection',
            'periode' => $periode,
            'periodes' => $periodes,
            'summary' => $summary,
            'features' => $features,
        ]);
    }

    /**
     * Ambil data runtun waktu tren curah hujan (CHIRPS) & kejadian banjir untuk Chart.js.
     */
    public function getCurahHujanTren(Request $req)
    {
        $kecFilter = $req->input('kecamatan', 'ALL');
        $kecKey = $this->normalizeKecKey($kecFilter);
        $isAll = ($kecFilter === 'ALL' || $kecFilter === '');

        $daftarKecamatan = DB::table('kecamatans')
            ->select('nama_kecamatan')
            ->distinct()
            ->orderBy('nama_kecamatan')
            ->pluck('nama_kecamatan')
            ->toArray();

        $allRain = DB::table('curah_hujan_bulanans')->orderBy('periode')->get();
        $groupedRain = [];
        foreach ($allRain as $r) {
            if (! $isAll && $this->normalizeKecKey($r->nama_kecamatan) !== $kecKey) {
                continue;
            }
            $groupedRain[$r->periode][] = $r;
        }
        ksort($groupedRain);

        $floodRows = DB::table('titik_banjirs')
            ->where('status_verifikasi', 'Terverifikasi')
            ->get();
        $floodByPeriod = [];
        $floodByYear = [];
        foreach ($floodRows as $f) {
            if (! $isAll && $this->normalizeKecKey($f->kecamatan) !== $kecKey) {
                continue;
            }
            if ($f->periode) {
                $floodByPeriod[$f->periode] = ($floodByPeriod[$f->periode] ?? 0) + 1;
            }
            $yr = (string) $f->tahun_kejadian;
            $floodByYear[$yr] = ($floodByYear[$yr] ?? 0) + 1;
        }
        ksort($floodByYear);

        $labels = [];
        $avgList = [];
        $maxList = [];
        $minList = [];
        $banjirList = [];
        $ketList = [];

        foreach ($groupedRain as $periode => $items) {
            $vals = array_map(fn ($x) => (float) $x->curah_hujan_mm, $items);
            $hasSim = false;
            foreach ($items as $it) {
                if (stripos((string) $it->keterangan, 'SIMULASI') !== false) {
                    $hasSim = true;
                    break;
                }
            }
            $labels[] = $periode;
            $avgList[] = round(array_sum($vals) / max(1, count($vals)), 1);
            $maxList[] = round(max($vals), 1);
            $minList[] = round(min($vals), 1);
            $banjirList[] = $floodByPeriod[$periode] ?? 0;
            $ketList[] = $hasSim ? 'SIMULASI' : 'Data Asli (CHIRPS v3.0 UCSB)';
        }

        return response()->json([
            'kecamatan' => $isAll ? 'ALL' : $kecFilter,
            'daftar_kecamatan' => $daftarKecamatan,
            'labels' => $labels,
            'curah_hujan_avg' => $avgList,
            'curah_hujan_max' => $maxList,
            'curah_hujan_min' => $minList,
            'kejadian_banjir' => $banjirList,
            'keterangan_per_periode' => $ketList,
            'tren_tahunan_banjir' => $floodByYear,
        ]);
    }

    /**
     * Simpan / perbarui data curah hujan periode baru via Form JSON atau Upload CSV.
     */
    public function storeCurahHujan(Request $req)
    {
        $kecamatans = DB::table('kecamatans')->orderBy('nama_kecamatan')->pluck('nama_kecamatan')->toArray();
        $kecByKey = [];
        foreach ($kecamatans as $nama) {
            $kecByKey[$this->normalizeKecKey($nama)] = $nama;
        }

        $now = now();
        $saved = 0;
        $lastPeriode = null;
        $lastKeterangan = $req->input('keterangan', 'SIMULASI');

        // Mode 1: Upload file CSV (kolom: nama_kecamatan, periode, curah_hujan_mm, keterangan)
        if ($req->hasFile('csv_file')) {
            $file = $req->file('csv_file');
            $content = file_get_contents($file->getRealPath());
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // Hapus UTF-8 BOM
            $lines = preg_split("/\r\n|\n|\r/", trim($content));

            if (count($lines) < 2) {
                return response()->json(['message' => 'File CSV kosong atau tidak memiliki baris data.'], 422);
            }

            $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
            $headers = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($lines[0], $delimiter));

            $idxKec = $this->findColIndex($headers, ['nama_kecamatan', 'kecamatan', 'wilayah']);
            $idxPer = $this->findColIndex($headers, ['periode', 'bulan', 'month']);
            $idxMm = $this->findColIndex($headers, ['curah_hujan_mm', 'curah_hujan', 'hujan_mm', 'mm', 'chirps']);
            $idxKet = $this->findColIndex($headers, ['keterangan', 'status', 'label', 'sumber']);

            if ($idxKec === null || $idxMm === null) {
                return response()->json(['message' => 'Header CSV wajib memiliki kolom nama_kecamatan dan curah_hujan_mm.'], 422);
            }

            $fallbackPeriode = $req->input('periode', '2026-11');

            for ($i = 1; $i < count($lines); $i++) {
                if (trim($lines[$i]) === '') {
                    continue;
                }
                $cols = str_getcsv($lines[$i], $delimiter);
                $rawKec = trim((string) ($cols[$idxKec] ?? ''));
                $periode = $idxPer !== null ? trim((string) ($cols[$idxPer] ?? '')) : $fallbackPeriode;
                if ($periode === '') {
                    $periode = $fallbackPeriode;
                }
                if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
                    continue;
                }
                $mmVal = str_replace(',', '.', trim((string) ($cols[$idxMm] ?? '0')));
                if (! is_numeric($mmVal)) {
                    continue;
                }
                $ket = ($idxKet !== null && trim((string) ($cols[$idxKet] ?? '')) !== '')
                    ? trim((string) $cols[$idxKet])
                    : $lastKeterangan;

                $canonicalKec = $kecByKey[$this->normalizeKecKey($rawKec)] ?? strtoupper($rawKec);
                if ($canonicalKec === '') {
                    continue;
                }

                DB::table('curah_hujan_bulanans')->updateOrInsert(
                    ['nama_kecamatan' => $canonicalKec, 'periode' => $periode],
                    [
                        'curah_hujan_mm' => round(max(0, (float) $mmVal), 1),
                        'keterangan' => $ket,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                $saved++;
                $lastPeriode = $periode;
                $lastKeterangan = $ket;
            }

            if ($saved === 0) {
                return response()->json(['message' => 'Tidak ada baris CSV valid yang berhasil diproses.'], 422);
            }

            return response()->json([
                'message' => "Berhasil mengimpor {$saved} baris data curah hujan dari CSV.",
                'periode' => $lastPeriode,
                'total_saved' => $saved,
                'keterangan' => $lastKeterangan,
            ]);
        }

        // Mode 2: Input Form JSON (per 20 kecamatan, seluruh kota, atau 1 kecamatan)
        $periode = trim((string) $req->input('periode', ''));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            return response()->json(['message' => 'Format periode harus YYYY-MM (contoh: 2026-11).'], 422);
        }

        $items = $req->input('items');
        if (is_array($items) && count($items) > 0) {
            foreach ($items as $item) {
                $rawKec = trim((string) ($item['nama_kecamatan'] ?? ''));
                if ($rawKec === '' || ! isset($item['curah_hujan_mm'])) {
                    continue;
                }
                $canonicalKec = $kecByKey[$this->normalizeKecKey($rawKec)] ?? strtoupper($rawKec);
                DB::table('curah_hujan_bulanans')->updateOrInsert(
                    ['nama_kecamatan' => $canonicalKec, 'periode' => $periode],
                    [
                        'curah_hujan_mm' => round(max(0, (float) $item['curah_hujan_mm']), 1),
                        'keterangan' => $lastKeterangan,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                $saved++;
            }
        } else {
            $targetKec = trim((string) $req->input('nama_kecamatan', 'ALL'));
            $baseMm = (float) $req->input('curah_hujan_mm', 310);

            if ($targetKec === '' || strtoupper($targetKec) === 'ALL') {
                $pakaiVariasi = filter_var($req->input('pakai_variasi', true), FILTER_VALIDATE_BOOLEAN);
                foreach ($kecamatans as $idx => $nama) {
                    $val = $pakaiVariasi
                        ? round(max(0, $baseMm * (0.90 + (($idx % 7) * 0.035))), 1)
                        : round(max(0, $baseMm), 1);

                    DB::table('curah_hujan_bulanans')->updateOrInsert(
                        ['nama_kecamatan' => $nama, 'periode' => $periode],
                        [
                            'curah_hujan_mm' => $val,
                            'keterangan' => $lastKeterangan,
                            'updated_at' => $now,
                            'created_at' => $now,
                        ]
                    );
                    $saved++;
                }
            } else {
                $canonicalKec = $kecByKey[$this->normalizeKecKey($targetKec)] ?? strtoupper($targetKec);
                DB::table('curah_hujan_bulanans')->updateOrInsert(
                    ['nama_kecamatan' => $canonicalKec, 'periode' => $periode],
                    [
                        'curah_hujan_mm' => round(max(0, $baseMm), 1),
                        'keterangan' => $lastKeterangan,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                $saved = 1;
            }
        }

        return response()->json([
            'message' => "Data curah hujan periode {$periode} ({$saved} kecamatan) berhasil disimpan.",
            'periode' => $periode,
            'total_saved' => $saved,
            'keterangan' => $lastKeterangan,
        ]);
    }

    /**
     * Unduh template CSV curah hujan untuk demo presentasi.
     */
    public function downloadTemplateCsvCurahHujan(Request $req)
    {
        $periode = $req->input('periode', '2026-11');
        $kecamatans = DB::table('kecamatans')->orderBy('nama_kecamatan')->pluck('nama_kecamatan')->toArray();

        $lines = ['nama_kecamatan,periode,curah_hujan_mm,keterangan'];
        foreach ($kecamatans as $idx => $nama) {
            $contohMm = round(280 + (($idx % 6) * 18.5), 1);
            $lines[] = "\"{$nama}\",{$periode},{$contohMm},SIMULASI";
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=template_curah_hujan_{$periode}.csv",
        ]);
    }

    /**
     * Hapus periode simulasi curah hujan (berguna untuk reset demo presentasi).
     */
    public function destroyCurahHujanPeriode(string $periode)
    {
        $deleted = DB::table('curah_hujan_bulanans')->where('periode', $periode)->delete();

        return response()->json([
            'message' => "Periode {$periode} dihapus ({$deleted} baris).",
            'deleted' => $deleted,
        ]);
    }

    public function earlyWarning()
    {
        $latestPeriode = DB::table('curah_hujan_bulanans')
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->value('periode');

        $rainMap = [];
        if ($latestPeriode) {
            foreach (DB::table('curah_hujan_bulanans')->where('periode', $latestPeriode)->get() as $rain) {
                $rainMap[$this->normalizeKecKey($rain->nama_kecamatan)] = (float) $rain->curah_hujan_mm;
            }
        }

        $floodMap = [];
        foreach (DB::table('titik_banjirs')->select('kecamatan')->where('status_verifikasi', 'Terverifikasi')->get() as $flood) {
            $key = $this->normalizeKecKey($flood->kecamatan);
            $floodMap[$key] = ($floodMap[$key] ?? 0) + 1;
        }

        $wilayah = [];
        foreach (DB::table('kecamatans')->select('nama_kecamatan')->orderBy('nama_kecamatan')->get() as $kec) {
            $key = $this->normalizeKecKey($kec->nama_kecamatan);
            $rain = $rainMap[$key] ?? 0;
            $activeFloods = $floodMap[$key] ?? 0;
            if ($rain > 325 && $activeFloods >= 3) {
                $status = 'AWAS';
            } elseif ($rain > 250 && $activeFloods >= 2) {
                $status = 'SIAGA';
            } elseif ($rain >= 175 || $activeFloods >= 1) {
                $status = 'WASPADA';
            } else {
                $status = 'NORMAL';
            }
            $wilayah[] = [
                'nama_kecamatan' => $kec->nama_kecamatan,
                'curah_hujan_mm' => round($rain, 1),
                'banjir_aktif' => $activeFloods,
                'status' => $status,
            ];
        }

        $poskoTersedia = [];
        foreach (DB::table('posko_tes')->where('status_operasional', 'Aktif')->get() as $tes) {
            $sisa = max(0, (int) $tes->kapasitas_maks - (int) $tes->terisi_saat_ini);
            if ($sisa > 0) {
                $poskoTersedia[] = [
                    'id' => $tes->id,
                    'nama_tes' => $tes->nama_tes,
                    'sisa_kapasitas' => $sisa,
                    'status_logistik' => $this->parseStatusLogistik($tes->status_logistik ?? null),
                    'kebutuhan_mendesak' => $tes->kebutuhan_mendesak,
                    'lat' => (float) $tes->lat,
                    'lng' => (float) $tes->lng,
                ];
            }
        }

        $peringatan = array_values(array_filter($wilayah, fn ($w) => in_array($w['status'], ['AWAS', 'SIAGA'], true)));

        return response()->json([
            'periode' => $latestPeriode,
            'peringatan' => $peringatan,
            'wilayah' => $wilayah,
            'posko_tersedia' => $poskoTersedia,
        ]);
    }

    public function executiveSummary()
    {
        $rainMap = [];
        $latestPeriode = DB::table('curah_hujan_bulanans')->select('periode')->distinct()->orderByDesc('periode')->value('periode');
        if ($latestPeriode) {
            foreach (DB::table('curah_hujan_bulanans')->where('periode', $latestPeriode)->get() as $rain) {
                $rainMap[$this->normalizeKecKey($rain->nama_kecamatan)] = (float) $rain->curah_hujan_mm;
            }
        }
        $floodMap = [];
        $totalVerifiedAll = 0;
        foreach (DB::table('titik_banjirs')->select('kecamatan')->where('status_verifikasi', 'Terverifikasi')->get() as $flood) {
            $key = $this->normalizeKecKey($flood->kecamatan);
            $floodMap[$key] = ($floodMap[$key] ?? 0) + 1;
            $totalVerifiedAll++;
        }

        $distribution = ['AWAS' => 0, 'SIAGA' => 0, 'WASPADA' => 0, 'NORMAL' => 0];
        $districtSummary = [];
        foreach (DB::table('kecamatans')->select('nama_kecamatan')->orderBy('nama_kecamatan')->get() as $kec) {
            $key = $this->normalizeKecKey($kec->nama_kecamatan);
            $rain = $rainMap[$key] ?? 0;
            $floodCount = $floodMap[$key] ?? 0;
            if ($rain > 325 && $floodCount >= 3) {
                $level = 'AWAS';
            } elseif ($rain > 250 && $floodCount >= 2) {
                $level = 'SIAGA';
            } elseif ($rain >= 175 || $floodCount >= 1) {
                $level = 'WASPADA';
            } else {
                $level = 'NORMAL';
            }
            $distribution[$level]++;
            $districtSummary[] = ['nama_kecamatan' => $kec->nama_kecamatan, 'level' => $level, 'banjir_aktif' => $floodCount];
        }

        $capacity = 0;
        $occupied = 0;
        $logisticsHelp = [];
        foreach (DB::table('posko_tes')->get() as $tes) {
            $capacity += (int) $tes->kapasitas_maks;
            $occupied += (int) $tes->terisi_saat_ini;
            $logistics = $this->parseStatusLogistik($tes->status_logistik ?? null);
            $needsHelp = $tes->kebutuhan_mendesak || in_array('Habis', $logistics, true) || in_array('Menipis', $logistics, true);
            if ($needsHelp) {
                $logisticsHelp[] = [
                    'id' => $tes->id,
                    'nama_tes' => $tes->nama_tes,
                    'kebutuhan_mendesak' => $tes->kebutuhan_mendesak,
                    'status_logistik' => $logistics,
                ];
            }
        }

        $totalReports = DB::table('titik_banjirs')->where('keterangan', 'like', '%[LAPORAN WARGA]%')->count();
        $verifiedReports = DB::table('titik_banjirs')
            ->where('keterangan', 'like', '%[LAPORAN WARGA]%')
            ->where('status_verifikasi', 'Terverifikasi')
            ->count();

        $jalanStatus = ['Aman' => 0, 'Waspada' => 0, 'Terdampak' => 0];
        foreach (DB::table('jaringan_jalans')->select('status_akses', DB::raw('COUNT(*) as total'))->groupBy('status_akses')->get() as $jalan) {
            $status = strtolower((string) $jalan->status_akses);
            $cnt = (int) $jalan->total;
            if (str_contains($status, 'dampak') || str_contains($status, 'tertutup') || str_contains($status, 'banjir')) {
                $jalanStatus['Terdampak'] += $cnt;
            } elseif (str_contains($status, 'waspada') || str_contains($status, 'sebagi')) {
                $jalanStatus['Waspada'] += $cnt;
            } else {
                $jalanStatus['Aman'] += $cnt;
            }
        }

        return response()->json([
            'periode' => $latestPeriode,
            'kecamatan_terdampak' => array_sum(array_filter($distribution, fn ($count, $level) => $level !== 'NORMAL', ARRAY_FILTER_USE_BOTH)),
            'distribusi_peringatan' => $distribution,
            'ringkasan_kecamatan' => $districtSummary,
            'total_kapasitas_posko' => $capacity,
            'total_pengungsi_terisi' => $occupied,
            'persentase_okupansi' => $capacity > 0 ? round(($occupied / $capacity) * 100, 1) : 0,
            'total_laporan_warga' => $totalReports,
            'total_laporan_terverifikasi' => $verifiedReports,
            'total_titik_banjir_terverifikasi' => $totalVerifiedAll,
            'posko_bantuan_logistik' => $logisticsHelp,
            'status_jalur_evakuasi' => $jalanStatus,
        ]);
    }

    private function parseStatusLogistik(?string $raw): array
    {
        $defaults = [
            'makanan' => 'Tersedia',
            'air_bersih' => 'Tersedia',
            'selimut' => 'Tersedia',
            'obat_p3k' => 'Tersedia',
        ];
        if (! $raw) {
            return $defaults;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    private function findColIndex(array $headers, array $candidates): ?int
    {
        foreach ($headers as $idx => $h) {
            if (in_array($h, $candidates, true)) {
                return $idx;
            }
        }

        return null;
    }
}
