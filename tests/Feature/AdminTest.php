<?php

namespace Tests\Feature;

use App\Jobs\ConvertMonsterModel;
use App\Models\Admin;
use App\Models\Monster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Admin', 'email' => 'admin@test.id', 'password' => 'rahasia123']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_log_in(): void
    {
        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@test.id', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'admin@test.id', 'password' => 'rahasia123'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Ringkasan');
    }

    public function test_create_monster_with_zip_queues_conversion(): void
    {
        Storage::fake('public');
        Queue::fake();

        // ZIP berisi FBX + folder Textures, plus file berbahaya yang harus diabaikan
        $zipPath = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::OVERWRITE);
        $zip->addFromString('Maskot/Maskot.fbx', 'fbx-binary');
        $zip->addFromString('Maskot/Textures/warna.png', 'png');
        $zip->addFromString('../../evil.php', '<?php echo 1;');
        $zip->close();

        $this->actingAs($this->admin(), 'admin')->post('/admin/monsters', [
            'mascot_name' => 'Volta', 'location_name' => 'Fakultas Teknik Elektro', 'category' => 'Fakultas',
            'card_color' => '#f9c80e', 'latitude' => -6.97, 'longitude' => 107.63, 'trigger_radius_m' => 20,
            'exit_hysteresis_m' => 3, 'is_active' => 1, 'fun_facts' => ['Fakta 1', ''],
            'model_fbx' => new UploadedFile($zipPath, 'volta.zip', 'application/zip', null, true),
        ])->assertRedirect();

        $m = Monster::firstOrFail();
        $this->assertSame('poi_fakultas_teknik_elektro', $m->poi_id);
        $this->assertSame(['Fakta 1'], $m->fun_facts);
        $this->assertSame('#F9C80E', $m->card_color);
        $this->assertSame('queued', $m->model_status);
        $this->assertStringEndsWith('Maskot/Maskot.fbx', $m->model_fbx_path);
        Storage::disk('public')->assertExists("monsters/{$m->id}/source/Maskot/Textures/warna.png");
        $this->assertEmpty(array_filter(Storage::disk('public')->allFiles(), fn ($f) => str_ends_with($f, '.php')));
        Queue::assertPushed(ConvertMonsterModel::class);
    }

    public function test_soft_delete_and_restore_monster(): void
    {
        $m = Monster::create(['poi_id' => 'poi_x', 'mascot_name' => 'X', 'location_name' => 'L', 'latitude' => 0, 'longitude' => 0]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->delete("/admin/monsters/{$m->id}")->assertRedirect('/admin/monsters');
        $this->assertSoftDeleted($m);
        $this->getJson('/api/v1/monsters')->assertJsonCount(0, 'data');

        $this->actingAs($admin, 'admin')->post("/admin/monsters/{$m->id}/restore");
        $this->assertNotSoftDeleted($m);
    }

    public function test_suspend_player_revokes_tokens(): void
    {
        $user = User::create(['name' => 'P', 'email' => 'p@test.id']);
        $user->createToken('app');

        $this->actingAs($this->admin(), 'admin')->post("/admin/players/{$user->id}/suspend", ['reason' => 'GPS palsu'])->assertRedirect();

        $this->assertTrue($user->fresh()->isSuspended());
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_players_csv_export(): void
    {
        User::create(['name' => 'Rani', 'email' => 'rani@test.id']);
        $res = $this->actingAs($this->admin(), 'admin')->get('/admin/players/export')->assertOk();
        $this->assertStringContainsString('rani@test.id', $res->streamedContent());
    }
}
