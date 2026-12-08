<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\Monster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function monster(array $attrs = []): Monster
    {
        return Monster::create(array_merge([
            'poi_id' => 'poi_test_01', 'dex_number' => 1, 'mascot_name' => 'Kibo', 'location_name' => 'Gedung TULT',
            'category' => 'Fakultas', 'card_color' => '#E36414', 'latitude' => -6.968946, 'longitude' => 107.628098,
            'trigger_radius_m' => 20, 'exit_hysteresis_m' => 3, 'is_active' => true,
        ], $attrs));
    }

    private function fakeGoogle(array $claims = []): void
    {
        config(['geoar.google_client_ids' => ['web-client-id.apps.googleusercontent.com']]);
        Http::fake(['oauth2.googleapis.com/*' => Http::response(array_merge([
            'iss' => 'https://accounts.google.com', 'aud' => 'web-client-id.apps.googleusercontent.com',
            'sub' => '1234567890', 'email' => 'rani@student.telkomuniversity.ac.id', 'email_verified' => 'true',
            'name' => 'Rani Putri', 'picture' => 'https://example.com/a.png', 'exp' => (string) (time() + 3600),
        ], $claims))]);
    }

    public function test_google_login_creates_player_and_returns_token(): void
    {
        $this->fakeGoogle();

        $res = $this->postJson('/api/v1/auth/google', ['id_token' => 'dummy'])->assertOk()
            ->assertJsonPath('is_new_player', true)
            ->assertJsonPath('player.email', 'rani@student.telkomuniversity.ac.id');

        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$res->json('token')])
            ->assertOk()->assertJsonPath('data.name', 'Rani Putri');

        // Login kedua: akun yang sama, bukan pemain baru
        $this->postJson('/api/v1/auth/google', ['id_token' => 'dummy'])->assertJsonPath('is_new_player', false);
        $this->assertSame(1, User::count());
    }

    public function test_google_login_rejects_token_for_other_app(): void
    {
        $this->fakeGoogle(['aud' => 'other-app']);
        $this->postJson('/api/v1/auth/google', ['id_token' => 'dummy'])->assertUnprocessable()->assertJsonValidationErrors('id_token');
    }

    public function test_register_then_login_with_password(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Rani', 'email' => 'Rani@Test.id', 'password' => 'rahasia123'])
            ->assertCreated()->assertJsonPath('player.email', 'rani@test.id')->assertJsonStructure(['token']);

        $this->postJson('/api/v1/auth/register', ['name' => 'Rani 2', 'email' => 'rani@test.id', 'password' => 'rahasia123'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/auth/login', ['email' => 'rani@test.id', 'password' => 'salah-sandi'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $token = $this->postJson('/api/v1/auth/login', ['email' => 'rani@test.id', 'password' => 'rahasia123'])
            ->assertOk()->json('token');
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertOk()->assertJsonPath('data.name', 'Rani');
    }

    public function test_file_urls_follow_request_host(): void
    {
        $this->monster(['portrait_path' => 'monsters/1/portrait.png']);
        $this->getJson('http://192.168.1.50:8000/api/v1/monsters')
            ->assertJsonPath('data.0.portrait_url', fn ($url) => str_starts_with($url, 'http://192.168.1.50:8000/storage/'));
    }

    public function test_suspended_player_is_blocked(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@test.id', 'status' => 'suspended', 'suspended_reason' => 'GPS palsu']);
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/me')->assertForbidden()->assertJsonPath('code', 'account_suspended');
    }

    public function test_monster_list_only_contains_active_monsters(): void
    {
        $this->monster();
        $this->monster(['poi_id' => 'poi_hidden', 'mascot_name' => 'Hidden', 'is_active' => false]);

        $this->getJson('/api/v1/monsters')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.poi_id', 'poi_test_01')
            ->assertJsonStructure(['version', 'data' => [['model', 'portrait_url', 'fun_facts']]]);
    }

    public function test_capture_far_away_is_rejected(): void
    {
        $this->monster();
        Sanctum::actingAs(User::create(['name' => 'A', 'email' => 'a@test.id']));

        // ±1 km dari titik monster
        $this->postJson('/api/v1/captures', ['poi_id' => 'poi_test_01', 'latitude' => -6.9779, 'longitude' => 107.6281, 'accuracy_m' => 5])
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
    }

    public function test_demo_mode_capture_only_for_demo_tester_accounts(): void
    {
        $this->monster();
        config(['geoar.accept_mock_captures' => false]);
        $far = ['poi_id' => 'poi_test_01', 'latitude' => -6.9779, 'longitude' => 107.6281, 'accuracy_m' => 5, 'via_mock' => true];

        Sanctum::actingAs(User::create(['name' => 'Biasa', 'email' => 'b@test.id']));
        $this->getJson('/api/v1/me')->assertJsonPath('data.is_demo', false);
        $this->postJson('/api/v1/captures', $far)->assertUnprocessable()->assertJsonValidationErrors('via_mock');

        $this->seed(\Database\Seeders\DemoTesterSeeder::class);
        $presenter = User::where('email', 'presenter1@teluquest.test')->firstOrFail();
        Sanctum::actingAs($presenter);
        $this->getJson('/api/v1/me')->assertJsonPath('data.is_demo', true);
        $this->postJson('/api/v1/captures', $far)->assertCreated()->assertJsonPath('is_new', true);

        $this->assertSame(3, User::where('is_demo_tester', true)->count());
    }

    public function test_capture_nearby_unlocks_dex_and_achievement_and_is_idempotent(): void
    {
        $this->monster();
        Achievement::create(['code' => 'first', 'name' => 'Langkah Pertama', 'description' => 'x', 'rule_type' => 'total_captures', 'rule_params' => ['count' => 1], 'points' => 10]);
        $user = User::create(['name' => 'A', 'email' => 'a@test.id']);
        Sanctum::actingAs($user);

        $payload = ['poi_id' => 'poi_test_01', 'latitude' => -6.968950, 'longitude' => 107.628100, 'accuracy_m' => 6, 'client_id' => 'abc-1'];
        $this->postJson('/api/v1/captures', $payload)->assertCreated()
            ->assertJsonPath('is_new', true)
            ->assertJsonPath('new_achievements.0.code', 'first');

        // Kiriman ulang dengan client_id sama tidak menambah pertemuan
        $this->postJson('/api/v1/captures', $payload)->assertOk()->assertJsonPath('capture.encounter_count', 1);
        // Pertemuan baru
        $this->postJson('/api/v1/captures', [...$payload, 'client_id' => 'abc-2'])->assertOk()->assertJsonPath('capture.encounter_count', 2);

        $this->getJson('/api/v1/me/captures')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/me/achievements')->assertJsonPath('points', 10);
    }

    public function test_photo_upload_list_and_delete(): void
    {
        Storage::fake('public');
        $user = User::create(['name' => 'A', 'email' => 'a@test.id']);
        Sanctum::actingAs($user);

        // PNG 1x1 asli (server memeriksa tipe file dari isinya)
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $path = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($path, $png);
        $file = new UploadedFile($path, 'foto.png', 'image/png', null, true);

        $id = $this->post('/api/v1/photos', ['image' => $file, 'client_id' => 'p1'], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        $this->getJson('/api/v1/me/photos')->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/me/photos/{$id}")->assertOk();
        $this->getJson('/api/v1/me/photos')->assertJsonCount(0, 'data');
    }
}
