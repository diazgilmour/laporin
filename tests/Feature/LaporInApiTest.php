<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Facility;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LaporInApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_01_login_berhasil_mengembalikan_token_dan_profil(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'nim_nip'     => '2320506024',
            'password'    => 'password123',
            'device_name' => 'phpunit',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'token',
                    'user' => ['id', 'nim_nip', 'name', 'role'],
                ],
            ]);
    }

    public function test_02_login_gagal_password_salah_mengembalikan_401(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'nim_nip'  => '2320506024',
            'password' => 'salah123',
        ]);

        $response->assertStatus(401);
    }

    public function test_03_akses_endpoint_terproteksi_tanpa_token_mengembalikan_401_indonesia(): void
    {
        $response = $this->getJson('/api/v1/facilities');

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Sesi tidak valid, silakan login kembali.');
    }

   public function test_04_pelapor_dapat_melihat_daftar_fasilitas(): void
{
    $pelapor = User::where('nim_nip', '2320506024')->first();

    $response = $this->actingAs($pelapor)->getJson('/api/v1/facilities');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'code', 'name', 'is_vital'],
            ],
        ]);
}

    public function test_05_buat_pengaduan_fasilitas_vital_otomatis_prioritas_high(): void
    {
        $pelapor = User::where('nim_nip', '2320506024')->first();
        $vitalFacility = Facility::where('is_vital', true)->first();

        $response = $this->actingAs($pelapor)->postJson('/api/v1/complaints', [
            'facility_id' => $vitalFacility->id,
            'category'    => 'ac',
            'title'       => 'AC Ruang Kuliah Mati Total',
            'description' => 'Suhu ruangan sangat panas sejak pagi.',
            'photo'       => UploadedFile::fake()->create('ac_rusak.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'Menunggu');
    }

    public function test_06_buat_pengaduan_tanpa_foto_mengembalikan_422(): void
    {
        $pelapor = User::where('nim_nip', '2320506024')->first();

        $response = $this->actingAs($pelapor)->postJson('/api/v1/complaints', [
            'facility_id' => 1,
            'category'    => 'ac',
            'title'       => 'AC Mati',
            'description' => 'Tanpa lampiran foto',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_07_pelapor_dilarang_mengubah_status_pengaduan_403(): void
    {
        $pelapor = User::where('nim_nip', '2320506024')->first();

        $create = $this->actingAs($pelapor)->postJson('/api/v1/complaints', [
            'facility_id' => 1,
            'category'    => 'ac',
            'title'       => 'AC Bocor',
            'description' => 'Air menetes ke meja dosen',
            'photo'       => UploadedFile::fake()->create('bocor.jpg', 100, 'image/jpeg'),
        ]);

        $id = $create->json('data.id');

        $response = $this->actingAs($pelapor)->patchJson("/api/v1/complaints/{$id}/status", [
            'status' => 'Diproses',
            'notes'  => 'Coba ubah sendiri',
        ]);

        $response->assertStatus(403);
    }

    public function test_08_sarpras_dapat_menyelesaikan_pengaduan_dan_status_terkunci_409(): void
    {
        $pelapor = User::where('nim_nip', '2320506024')->first();
        $sarpras = User::where('nim_nip', 'SRP001')->first();

        $create = $this->actingAs($pelapor)->postJson('/api/v1/complaints', [
            'facility_id' => 1,
            'category'    => 'listrik',
            'title'       => 'Stopkontak Mati',
            'description' => 'Tidak ada aliran listrik',
            'photo'       => UploadedFile::fake()->create('listrik.jpg', 100, 'image/jpeg'),
        ]);

        $id = $create->json('data.id');

        $update = $this->actingAs($sarpras)->patchJson("/api/v1/complaints/{$id}/status", [
            'status' => 'Selesai',
            'notes'  => 'MCB telah diperbaiki.',
        ]);

        $update->assertStatus(200)
            ->assertJsonPath('data.status', 'Selesai');

        $conflict = $this->actingAs($sarpras)->patchJson("/api/v1/complaints/{$id}/status", [
            'status' => 'Diproses',
            'notes'  => 'Coba buka kembali',
        ]);

        $conflict->assertStatus(409);
    }

    public function test_09_kabag_dapat_mengakses_rekap_bulanan(): void
    {
        $kabag = User::where('nim_nip', 'KBG001')->first();

        $response = $this->actingAs($kabag)->getJson('/api/v1/reports/monthly');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_10_kirim_ulang_client_ref_sama_mengembalikan_200_idempoten(): void
    {
        $pelapor = User::where('nim_nip', '2320506024')->first();
        $clientRef = (string) Str::uuid();

        $payload = [
            'client_ref'  => $clientRef,
            'facility_id' => 1,
            'category'    => 'ac',
            'title'       => 'AC Lab Jaringan Mati',
            'description' => 'Dicoba kirim ulang saat jaringan tidak stabil',
            'photo'       => UploadedFile::fake()->create('ac.jpg', 100, 'image/jpeg'),
        ];

        $res1 = $this->actingAs($pelapor)->postJson('/api/v1/complaints', $payload);
        $res1->assertStatus(201);

        $res2 = $this->actingAs($pelapor)->postJson('/api/v1/complaints', $payload);
        $res2->assertStatus(200)
            ->assertJsonPath('message', 'Pengajuan sudah tercatat');

        $this->assertDatabaseCount('complaints', 1);
    }
}