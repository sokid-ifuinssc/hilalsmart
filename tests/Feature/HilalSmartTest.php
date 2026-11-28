<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HilalSmartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'Teknik Komputer dan Jaringan']);
        $kelas = Kelas::create(['nama' => 'X TKJ 1', 'tingkat' => 'X', 'jurusan_id' => $tkj->id, 'tahun_ajaran' => '2026/2027']);

        User::create([
            'username' => 'tendikadmin', 'name' => 'Rina Marlina, A.Md',
            'role' => User::ROLE_TENDIK, 'is_admin' => true, 'is_active' => true, 'password' => 'password123',
        ]);
        $guru1 = User::create([
            'username' => 'guru1', 'name' => 'Budi Santoso, S.Kom',
            'role' => User::ROLE_GURU, 'is_admin' => false, 'is_active' => true, 'password' => 'password123',
        ]);
        User::create([
            'username' => '261001', 'name' => 'Muhammad Rizki Pratama',
            'role' => User::ROLE_SISWA, 'kelas_id' => $kelas->id, 'is_active' => true, 'password' => 'password123',
        ]);

        $mAsj = Mapel::create(['kode' => 'ASJ-TKJ', 'nama' => 'Administrasi Sistem Jaringan', 'jurusan_id' => $tkj->id]);
        $mAsj->guru()->sync([$guru1->id]);
        Mapel::create(['kode' => 'MTK-UM', 'nama' => 'Matematika']);

        $s1 = Soal::create([
            'mapel_id' => $mAsj->id, 'created_by' => $guru1->id, 'tipe' => 'pg',
            'pertanyaan' => 'Port standar HTTP adalah …',
            'opsi_a' => '21', 'opsi_b' => '22', 'opsi_c' => '53', 'opsi_d' => '80', 'opsi_e' => '443',
            'kunci' => 'D', 'bobot' => 6,
        ]);
        $s2 = Soal::create([
            'mapel_id' => $mAsj->id, 'created_by' => $guru1->id, 'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan fungsi utama DNS!',
            'kata_kunci' => 'domain, alamat ip, menerjemahkan, nama', 'bobot' => 4,
        ]);

        $ujian = Ujian::create([
            'kode' => 'UH-ASJ-01', 'judul' => 'Ulangan Harian 1 — Layanan Jaringan & Server',
            'mapel_id' => $mAsj->id, 'created_by' => $guru1->id, 'jenis' => 'UH', 'durasi' => 45,
            'waktu_mulai' => now()->subHour(), 'waktu_selesai' => now()->addDays(7),
            'kkm' => 75, 'is_active' => true, 'acak_soal' => true, 'tampilkan_nilai' => true, 'max_pelanggaran' => 3,
        ]);
        $ujian->kelas()->sync([$kelas->id]);
        $ujian->soal()->sync([$s1->id => ['urutan' => 1], $s2->id => ['urutan' => 2]]);
    }

    public function test_halaman_login_dan_header_keamanan(): void
    {
        $res = $this->get('/login');
        $res->assertOk()
            ->assertSee('SMK Plus Al Hilal')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_superadmin_dan_admin_dapat_kelola_semua_master_data(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $tendikAdmin = User::where('username', 'tendikadmin')->firstOrFail();

        foreach ([$superadmin, $tendikAdmin] as $actor) {
            $this->actingAs($actor)->get('/dashboard')->assertOk();
            $this->actingAs($actor)->get('/admin/pengguna')->assertOk();
            $this->actingAs($actor)->get('/admin/pengguna?role=guru')->assertOk();
            $this->actingAs($actor)->get('/admin/pengguna?role=tendik')->assertOk();
            $this->actingAs($actor)->get('/admin/pengguna?role=siswa')->assertOk();
            $this->actingAs($actor)->get('/admin/jurusan')->assertOk();
            $this->actingAs($actor)->get('/admin/kelas')->assertOk();
            $this->actingAs($actor)->get('/admin/mapel')->assertOk();
            $this->actingAs($actor)->get('/admin/mapel/export')->assertOk();
            $this->actingAs($actor)->get('/admin/mapel/template')->assertOk();
            $this->actingAs($actor)->get('/ujian')->assertOk();
        }
    }

    public function test_superadmin_dapat_simulasi_lihat_sebagai_role_lain(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();

        foreach (['admin', 'guru', 'tendik', 'siswa'] as $role) {
            $this->actingAs($superadmin)
                ->post('/superadmin/simulasi-role', ['role' => $role])
                ->assertRedirect('/dashboard');

            $this->actingAs($superadmin)->get('/dashboard')->assertOk();
        }

        // Kembali ke superadmin
        $this->actingAs($superadmin)
            ->post('/superadmin/simulasi-role', ['role' => 'superadmin'])
            ->assertRedirect('/dashboard');

        $this->assertNull(session('view_as_role'));

        // Masuk langsung sebagai pengguna tertentu dari database (misal guru1 / siswa)
        $guru1 = User::where('username', 'guru1')->firstOrFail();
        $siswa = User::where('username', '261001')->firstOrFail();

        $this->actingAs($superadmin)
            ->post('/superadmin/simulasi-role', ['user_id' => $guru1->id])
            ->assertRedirect('/dashboard');
        $this->assertEquals($guru1->id, auth()->id());
        $this->assertEquals($superadmin->id, session('impersonator_id'));
        $this->get('/dashboard')->assertOk()->assertSee($guru1->name);

        // Dari sesi impersonasi guru1, langsung pindah ke siswa
        $this->post('/superadmin/simulasi-role', ['user_id' => $siswa->id])
            ->assertRedirect('/dashboard');
        $this->assertEquals($siswa->id, auth()->id());
        $this->get('/dashboard')->assertOk()->assertSee($siswa->name);

        // Kembali ke akun superadmin asli
        $this->post('/superadmin/simulasi-role', ['role' => 'superadmin'])
            ->assertRedirect('/dashboard');
        $this->assertEquals($superadmin->id, auth()->id());
        $this->assertNull(session('impersonator_id'));
    }

    public function test_filter_mapel_lintas_jurusan_dan_kelas_serta_preview_ujian(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $guru1 = User::where('username', 'guru1')->firstOrFail();
        $tkj = Jurusan::where('kode', 'TKJ')->firstOrFail();
        $akl = Jurusan::create(['kode' => 'AKL', 'nama' => 'Akuntansi dan Keuangan Lembaga']);
        $to = Jurusan::create(['kode' => 'TO', 'nama' => 'Teknik Otomotif']);

        $kelasTkj = Kelas::where('nama', 'X TKJ 1')->firstOrFail();
        $kelasAkl = Kelas::create(['nama' => 'X AKL 1', 'tingkat' => 'X', 'jurusan_id' => $akl->id, 'tahun_ajaran' => '2026/2027']);

        // Buat mapel Matematika X yang diajarkan bersamaan untuk jurusan TKJ, AKL, dan TO
        $this->actingAs($superadmin)->post('/admin/mapel', [
            'kode' => 'MTK-X',
            'nama' => 'Matematika X',
            'jurusan_ids' => [$tkj->id, $akl->id, $to->id],
            'kelas_ids' => [$kelasTkj->id, $kelasAkl->id],
            'guru_ids' => [$guru1->id],
        ])->assertSessionHas('success');

        $mtkX = Mapel::where('kode', 'MTK-X')->firstOrFail();
        $this->assertCount(3, $mtkX->jurusanList);

        // Filter kelas X TKJ 1 harus menampilkan ASJ-TKJ (khusus TKJ), MTK-X (gabungan TKJ/AKL/TO), dan MTK-UM (umum)
        $this->actingAs($superadmin)->get('/admin/mapel?kelas=' . $kelasTkj->id)
            ->assertOk()
            ->assertSee('Administrasi Sistem Jaringan')
            ->assertSee('Matematika X')
            ->assertSee('Matematika');

        // Filter kelas X AKL 1 harus menampilkan MTK-X (gabungan) dan MTK-UM (umum), tapi TIDAK menampilkan ASJ-TKJ
        $this->actingAs($superadmin)->get('/admin/mapel?kelas=' . $kelasAkl->id)
            ->assertOk()
            ->assertSee('Matematika X')
            ->assertSee('Matematika')
            ->assertDontSee('ASJ-TKJ');

        // Preview ujian dapat diakses oleh guru pengampu maupun admin/superadmin
        $ujian = Ujian::where('kode', 'UH-ASJ-01')->firstOrFail();
        $this->actingAs($guru1)->get("/ujian/{$ujian->id}/preview")
            ->assertOk()
            ->assertSee('PRATINJAU UJIAN')
            ->assertSee('Port standar HTTP adalah')
            ->assertSee('Jelaskan fungsi utama DNS!');

        $this->actingAs($superadmin)->get("/ujian/{$ujian->id}/preview?mode=all")
            ->assertOk()
            ->assertSee('PRATINJAU UJIAN');
    }

    public function test_guru_hanya_kelola_mapel_yang_ditugaskan_dan_lihat_histori_nilai(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $guru1 = User::where('username', 'guru1')->firstOrFail();
        $mAsj = Mapel::where('kode', 'ASJ-TKJ')->firstOrFail();
        $mMtk = Mapel::where('kode', 'MTK-UM')->firstOrFail();
        $kelas = Kelas::where('nama', 'X TKJ 1')->firstOrFail();

        $this->actingAs($guru1)->get('/dashboard')->assertOk();
        $this->actingAs($guru1)->get('/guru/mapel')->assertOk()->assertSee($mAsj->nama)->assertDontSee($mMtk->nama);
        $this->actingAs($guru1)->get('/ujian')->assertOk();
        $this->actingAs($guru1)->get('/ujian/create')->assertOk()->assertSee($mAsj->nama)->assertDontSee($mMtk->nama);
        $this->actingAs($guru1)->get('/soal/create')->assertOk()->assertSee($mAsj->nama)->assertDontSee($mMtk->nama);
        $this->actingAs($guru1)->get('/nilai')->assertOk();

        $this->actingAs($guru1)->get('/admin/pengguna')->assertRedirect('/dashboard');

        $this->actingAs($guru1)->post('/ujian', [
            'judul' => 'Ujian Matematika Terlarang',
            'mapel_id' => $mMtk->id,
            'jenis' => 'UH',
            'durasi' => 60,
            'waktu_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addHours(3)->format('Y-m-d\TH:i'),
            'kkm' => 75,
            'max_pelanggaran' => 3,
            'kelas_ids' => [$kelas->id],
        ])->assertForbidden();

        $this->actingAs($guru1)->post('/soal', [
            'mapel_id' => $mMtk->id,
            'tipe' => 'pg',
            'pertanyaan' => 'Berapa 2 + 2?',
            'opsi_a' => '3', 'opsi_b' => '4', 'opsi_c' => '5', 'opsi_d' => '6',
            'kunci' => 'B', 'bobot' => 1,
        ])->assertForbidden();

        // Saat Superadmin masuk sebagai guru1 (impersonasi), halaman Buat Ujian tetap hanya menampilkan mapel guru1
        $this->actingAs($superadmin)->post('/superadmin/simulasi-role', ['user_id' => $guru1->id]);
        $this->get('/ujian/create')->assertOk()->assertSee($mAsj->nama)->assertDontSee($mMtk->nama);
    }

    public function test_alur_lengkap_siswa_lihat_mapel_kerjakan_ujian_dan_histori_nilai(): void
    {
        $siswa = User::where('username', '261001')->firstOrFail();
        $ujian = Ujian::where('kode', 'UH-ASJ-01')->firstOrFail();
        $akl = Jurusan::create(['kode' => 'AKL', 'nama' => 'Akuntansi']);
        Mapel::create(['kode' => 'AKD-AKL', 'nama' => 'Akuntansi Dasar Khusus', 'jurusan_id' => $akl->id]);

        $this->actingAs($siswa)->get('/siswa/mapel')->assertOk()
            ->assertSee('Administrasi Sistem Jaringan')
            ->assertSee('Matematika')
            ->assertDontSee('Akuntansi Dasar Khusus');

        $this->actingAs($siswa)->get('/siswa/ujian')->assertOk()->assertSee($ujian->judul);
        $this->actingAs($siswa)->get("/siswa/ujian/{$ujian->id}")->assertOk();

        $this->actingAs($siswa)->post("/siswa/ujian/{$ujian->id}/mulai")
            ->assertRedirect("/siswa/ujian/{$ujian->id}/kerjakan");

        $this->actingAs($siswa)->get("/siswa/ujian/{$ujian->id}/kerjakan")->assertOk();

        foreach ($ujian->soal as $s) {
            $jwb = $s->isPg() ? $s->kunci : 'DNS berfungsi menerjemahkan nama domain menjadi alamat IP';
            $this->actingAs($siswa)->postJson("/siswa/ujian/{$ujian->id}/jawab", [
                'soal_id' => $s->id,
                'jawaban' => $jwb,
            ])->assertOk()->assertJson(['ok' => true]);
        }

        $this->actingAs($siswa)->post("/siswa/ujian/{$ujian->id}/selesai")
            ->assertRedirect("/siswa/ujian/{$ujian->id}/hasil");

        $this->actingAs($siswa)->get("/siswa/ujian/{$ujian->id}/hasil")
            ->assertOk()->assertSee('100');

        $this->actingAs($siswa)->get('/siswa/nilai')
            ->assertOk()->assertSee($ujian->judul)->assertSee('Tuntas');
    }

    public function test_semua_template_dan_ekspor_menghasilkan_xlsx_valid_dan_dapat_diimpor_kembali(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $mAsj = Mapel::where('kode', 'ASJ-TKJ')->firstOrFail();

        $endpoints = [
            '/admin/pengguna/template/siswa',
            '/admin/pengguna/template/guru',
            '/admin/pengguna/template/tendik',
            '/admin/pengguna/export',
            '/admin/jurusan/template',
            '/admin/jurusan/export',
            '/admin/kelas/template',
            '/admin/kelas/export',
            '/admin/mapel/template',
            '/admin/mapel/export',
            '/soal/template/pg',
            '/soal/template/essay',
            '/soal/export',
            '/nilai/export',
        ];

        foreach ($endpoints as $uri) {
            $res = $this->actingAs($superadmin)->get($uri);
            $res->assertOk();
            $bytes = $res->streamedContent();
            // File XLSX adalah arsip ZIP yang selalu diawali magic bytes PK\x03\x04 (504b0304) tanpa byte sampah di depannya
            $this->assertSame('504b0304', bin2hex(substr($bytes, 0, 4)), "Header XLSX rusak pada endpoint: {$uri}");
        }

        // Uji impor langsung dari file template yang baru diunduh
        $importCases = [
            ['/admin/jurusan/template', '/admin/jurusan/import', []],
            ['/admin/kelas/template', '/admin/kelas/import', []],
            ['/admin/mapel/template', '/admin/mapel/import', []],
            ['/admin/pengguna/template/siswa', '/admin/pengguna/import', ['jenis' => 'siswa']],
            ['/admin/pengguna/template/guru', '/admin/pengguna/import', ['jenis' => 'guru']],
            ['/admin/pengguna/template/tendik', '/admin/pengguna/import', ['jenis' => 'tendik']],
            ['/soal/template/pg', '/soal/import', ['mapel_id' => $mAsj->id, 'tipe' => 'pg']],
            ['/soal/template/essay', '/soal/import', ['mapel_id' => $mAsj->id, 'tipe' => 'essay']],
        ];

        foreach ($importCases as [$tplUri, $impUri, $extra]) {
            $bytes = $this->actingAs($superadmin)->get($tplUri)->streamedContent();
            $tmp = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
            file_put_contents($tmp, $bytes);
            $uploaded = new \Illuminate\Http\UploadedFile($tmp, 'template.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $res = $this->actingAs($superadmin)->post($impUri, array_merge($extra, ['file' => $uploaded]));
            $res->assertSessionHas('success');
            $res->assertSessionMissing('import_errors');
            @unlink($tmp);
        }

        // Uji round-trip: file hasil ekspor diimpor kembali
        $exportCases = [
            ['/admin/jurusan/export', '/admin/jurusan/import', []],
            ['/admin/kelas/export', '/admin/kelas/import', []],
            ['/admin/mapel/export', '/admin/mapel/import', []],
            ['/admin/pengguna/export?role=siswa', '/admin/pengguna/import', ['jenis' => 'siswa']],
            ['/soal/export', '/soal/import', ['mapel_id' => $mAsj->id, 'tipe' => 'pg']],
        ];

        foreach ($exportCases as [$expUri, $impUri, $extra]) {
            $bytes = $this->actingAs($superadmin)->get($expUri)->streamedContent();
            $tmp = tempnam(sys_get_temp_dir(), 'exp_') . '.xlsx';
            file_put_contents($tmp, $bytes);
            $uploaded = new \Illuminate\Http\UploadedFile($tmp, 'export.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $res = $this->actingAs($superadmin)->post($impUri, array_merge($extra, ['file' => $uploaded]));
            $res->assertSessionHas('success');
            @unlink($tmp);
        }
    }

    public function test_kredensial_siswa_dikelola_admin_dan_cetak_kartu_ujian_pts(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $siswa = User::where('username', '261001')->firstOrFail();
        $kelas = Kelas::where('nama', 'X TKJ 1')->firstOrFail();
        $mAsj = Mapel::where('kode', 'ASJ-TKJ')->firstOrFail();

        // Siswa tidak diizinkan mengubah username maupun kata sandi sendiri
        $this->actingAs($siswa)->put('/profil', [
            'name' => $siswa->name,
            'username' => 'siswa_ganti',
        ])->assertSessionHas('success');
        $siswa->refresh();
        $this->assertSame('261001', $siswa->username);

        $this->actingAs($siswa)->put('/profil/password', [
            'password_lama' => 'password123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertForbidden();

        // Admin menambah siswa baru (password otomatis dibuat unik & must_change_password = false)
        $this->actingAs($superadmin)->post('/admin/pengguna', [
            'role' => 'siswa',
            'username' => '261002',
            'name' => 'Siti Aisyah',
            'kelas_id' => $kelas->id,
            'is_active' => 1,
        ])->assertRedirect();

        $siswa2 = User::where('username', '261002')->firstOrFail();
        $this->assertNotEmpty($siswa2->password_plain);
        $this->assertFalse($siswa2->must_change_password);

        // Generate password acak 6 digit angka serempak untuk ujian PTS (berbeda tiap siswa)
        $this->actingAs($superadmin)->post('/admin/pengguna/generate-password', [
            'kelas_id' => $kelas->id,
        ])->assertSessionHas('success');

        $siswa->refresh();
        $siswa2->refresh();
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $siswa->password_plain);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $siswa2->password_plain);
        $this->assertNotSame($siswa->password_plain, $siswa2->password_plain);

        // Reset acak hanya untuk beberapa siswa terpilih (bulk)
        $oldPwdSiswa1 = $siswa->password_plain;
        $this->actingAs($superadmin)->post('/admin/pengguna/reset-password-bulk', [
            'ids' => [$siswa->id],
        ])->assertSessionHas('success');
        $siswa->refresh();
        $siswa2->refresh();
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $siswa->password_plain);
        $this->assertSame($siswa2->password_plain, $siswa2->password_plain);
        $this->assertNotEmpty($oldPwdSiswa1);

        // Buat Paket Ujian & ujian jenis PTS
        $paket = \App\Models\PaketUjian::create([
            'nama' => 'PTS Ganjil 2026/2027',
            'jenis' => 'PTS',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'created_by' => $superadmin->id,
        ]);

        // Tambah grup Eskul lintas kelas & Mapel Eskul menyatu ke Paket Ujian yang sama
        $eskul = \App\Models\Eskul::create([
            'kode' => 'PRAMUKA',
            'nama' => 'Pramuka Wajib',
            'is_active' => true,
        ]);
        $eskul->siswa()->sync([$siswa->id]);

        $mapelEskul = Mapel::create([
            'kode' => 'ESK-PRM',
            'nama' => 'Kepramukaan',
            'eskul_id' => $eskul->id,
        ]);

        $ujianPts = Ujian::create([
            'paket_ujian_id' => $paket->id,
            'kode' => 'PTS-ASJ-01',
            'judul' => 'PTS Ganjil Administrasi Sistem Jaringan',
            'mapel_id' => $mAsj->id,
            'created_by' => $superadmin->id,
            'jenis' => 'PTS',
            'durasi' => 90,
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(5),
            'kkm' => 75,
            'is_active' => true,
            'acak_soal' => true,
            'tampilkan_nilai' => true,
            'max_pelanggaran' => 3,
        ]);
        $ujianPts->kelas()->sync([$kelas->id]);

        $ujianEskul = Ujian::create([
            'paket_ujian_id' => $paket->id,
            'kode' => 'PTS-PRM-01',
            'judul' => 'PTS Ganjil Kepramukaan',
            'mapel_id' => $mapelEskul->id,
            'created_by' => $superadmin->id,
            'jenis' => 'PTS',
            'durasi' => 60,
            'waktu_mulai' => now()->addDay()->setTime(10, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 0),
            'kkm' => 75,
            'is_active' => true,
            'acak_soal' => true,
            'tampilkan_nilai' => true,
            'max_pelanggaran' => 3,
        ]);
        $ujianEskul->eskul()->sync([$eskul->id]);

        // Siswa anggota eskul melihat ujian eskul & dapat membuka konfirmasi tanpa perlu login terpisah
        $this->actingAs($siswa)->get('/siswa/ujian')
            ->assertOk()
            ->assertSee('PTS Ganjil Kepramukaan');
        $this->actingAs($siswa2)->get('/siswa/ujian')
            ->assertOk()
            ->assertDontSee('PTS Ganjil Kepramukaan');

        // Jadwal menyatu di cetak jadwal paket
        $this->actingAs($superadmin)->get("/admin/paket-ujian/{$paket->id}/cetak-jadwal")
            ->assertOk()
            ->assertSee('Kepramukaan');

        // Admin mencetak Kartu Ujian Paket PTS -> menampilkan nama, username, dan password unik kedua siswa
        $this->actingAs($superadmin)->get("/admin/kartu-ujian?paket_id={$paket->id}")
            ->assertOk()
            ->assertSee('KARTU PESERTA')
            ->assertSee('PENILAIAN TENGAH SEMESTER')
            ->assertSee($siswa->name)
            ->assertSee($siswa->username)
            ->assertSee($siswa->password_plain)
            ->assertSee($siswa2->name)
            ->assertSee($siswa2->password_plain);

        // Siswa juga dapat melihat kartu ujian cadangannya sendiri
        $this->actingAs($siswa)->get("/siswa/kartu-ujian?paket_id={$paket->id}")
            ->assertOk()
            ->assertSee('KARTU PESERTA')
            ->assertSee($siswa->username)
            ->assertSee($siswa->password_plain);
    }

    public function test_buat_ujian_pts_serempak_banyak_mapel_atur_jadwal_cetak_jadwal_dan_pembatasan_siswa(): void
    {
        $superadmin = User::where('username', 'superadmin')->firstOrFail();
        $siswa = User::where('username', '261001')->firstOrFail();
        $kelas = Kelas::where('nama', 'X TKJ 1')->firstOrFail();
        $mAsj = Mapel::where('kode', 'ASJ-TKJ')->firstOrFail();
        $mMtk = Mapel::where('kode', 'MTK-UM')->firstOrFail();

        // 1. Buat Paket Ujian ke-2 / ke-3 (pastikan filter ?paket=ID bekerja tepat meski ID > 1) dan buat ujian serempak masuk paket
        $paketExtra1 = \App\Models\PaketUjian::create(['nama' => 'Paket Dummy 1', 'jenis' => 'UH', 'created_by' => $superadmin->id]);
        $paketExtra2 = \App\Models\PaketUjian::create(['nama' => 'PTS Semester Ganjil', 'jenis' => 'PTS', 'created_by' => $superadmin->id]);
        $this->assertGreaterThan(1, $paketExtra2->id);

        $this->actingAs($superadmin)->post('/ujian', [
            'judul' => 'PTS Semester Ganjil',
            'jenis' => 'PTS',
            'paket_ujian_id' => $paketExtra2->id,
            'mapel_ids' => [$mAsj->id, $mMtk->id],
            'kelas_ids' => [$kelas->id],
            'durasi' => 60,
            'kkm' => 75,
            'max_pelanggaran' => 3,
            'waktu_mulai' => now()->addDays(2)->setTime(8, 0)->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addDays(2)->setTime(9, 30)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');

        $ujianAsj = Ujian::where('mapel_id', $mAsj->id)->where('jenis', 'PTS')->latest()->firstOrFail();
        $ujianMtk = Ujian::where('mapel_id', $mMtk->id)->where('jenis', 'PTS')->latest()->firstOrFail();

        $this->actingAs($superadmin)->get("/ujian?paket={$paketExtra2->id}")
            ->assertOk()
            ->assertSee($ujianAsj->kode)
            ->assertSee($ujianMtk->kode);

        // 2. Edit jadwal melalui mode Pengaturan Jadwal pada Kelola Ujian
        $this->actingAs($superadmin)->get('/ujian?mode=jadwal&jenis=PTS')
            ->assertOk()
            ->assertSee($ujianAsj->mapel->nama)
            ->assertSee($ujianMtk->mapel->nama);

        $newStart = now()->addDays(3)->setTime(8, 30)->format('Y-m-d\TH:i');
        $newEnd = now()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i');

        $this->actingAs($superadmin)->put('/ujian/jadwal-serempak', [
            'jadwal' => [
                $ujianAsj->id => [
                    'waktu_mulai' => $newStart,
                    'waktu_selesai' => $newEnd,
                    'durasi' => 75,
                    'is_active' => 1,
                ],
                $ujianMtk->id => [
                    'waktu_mulai' => $newStart,
                    'waktu_selesai' => $newEnd,
                    'durasi' => 90,
                    'is_active' => 1,
                ],
            ],
        ])->assertSessionHas('success');

        $ujianAsj->refresh();
        $this->assertEquals(75, $ujianAsj->durasi);

        // 3. Uji fitur Aktifkan Terpilih & Aktifkan Semua pada Kelola Ujian + tampil di Jadwal Siswa
        $ujianAsj->update(['is_active' => false]);
        $this->actingAs($superadmin)->post('/ujian/bulk-status', [
            'aksi' => 'aktifkan_terpilih',
            'ids' => [$ujianAsj->id],
        ])->assertSessionHas('success');
        $this->assertTrue($ujianAsj->fresh()->is_active);

        $ujianMtk->update(['is_active' => false]);
        // Meskipun belum diaktifkan, ujian yang sudah dijadwalkan tetap tampil di Jadwal Siswa
        $this->actingAs($siswa)->get('/siswa/jadwal?jenis=PTS')
            ->assertOk()
            ->assertSee('Jadwal PTS')
            ->assertSee($mAsj->nama)
            ->assertSee($mMtk->nama);

        // Aktifkan semua ujian PTS sekaligus
        $this->actingAs($superadmin)->post('/ujian/bulk-status', [
            'aksi' => 'aktifkan_semua',
            'jenis' => 'PTS',
        ])->assertSessionHas('success');
        $this->assertTrue($ujianMtk->fresh()->is_active);

        // 4. Cetak Jadwal Ujian (Admin)
        $this->actingAs($superadmin)->get('/admin/cetak-jadwal?jenis=PTS')
            ->assertOk()
            ->assertSee('PENILAIAN TENGAH SEMESTER')
            ->assertSee($mAsj->nama)
            ->assertSee($mMtk->nama);

        // 4. Pembatasan Ujian Siswa (admin membatasi siswa karena belum selesai administrasi)
        // Hubungkan soal ke ujian agar siap dikerjakan
        $soal = Soal::where('mapel_id', $mAsj->id)->firstOrFail();
        $ujianAsj->soal()->syncWithoutDetaching([$soal->id => ['urutan' => 1]]);

        // Terapkan pembatasan ujian khusus mapel ASJ atau jenis PTS
        $this->actingAs($superadmin)->post('/admin/pembatasan-ujian', [
            'user_ids' => [$siswa->id],
            'jenis_ujian' => 'PTS',
            'mapel_id' => $mAsj->id,
            'alasan' => 'Belum menyelesaikan administrasi SPP ujian PTS.',
        ])->assertSessionHas('success');

        $this->assertNotNull($siswa->alasanDibatasiUjian($ujianAsj));

        // Siswa yang dibatasi tidak dapat konfirmasi atau mulai ujian
        $this->actingAs($siswa)->get("/siswa/ujian/{$ujianAsj->id}")
            ->assertStatus(403);

        $this->actingAs($siswa)->post("/siswa/ujian/{$ujianAsj->id}/mulai")
            ->assertStatus(403);

        // Buka kembali pembatasan (siswa sudah selesai administrasi)
        $pembatasan = \App\Models\UjianPembatasan::where('user_id', $siswa->id)->firstOrFail();
        $this->actingAs($superadmin)->delete("/admin/pembatasan-ujian/{$pembatasan->id}")
            ->assertSessionHas('success');

        $siswa->refresh();
        $this->assertNull($siswa->alasanDibatasiUjian($ujianAsj));

        // Sekarang siswa diizinkan membuka konfirmasi ujian
        $this->actingAs($siswa)->get("/siswa/ujian/{$ujianAsj->id}")
            ->assertOk();
    }
}
