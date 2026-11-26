<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KamarMaintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KamarMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_to_maintenance_endpoints_returns_401(): void
    {
        $kamar = Kamar::factory()->create();

        $this->getJson("/api/kamars/{$kamar->id}/maintenances")
            ->assertStatus(401);

        $this->postJson("/api/kamars/{$kamar->id}/maintenances", [
            'kode_tiket' => 'MT-001',
            'judul' => 'Lampu mati',
            'prioritas' => 'Rendah',
        ])->assertStatus(401);
    }

    public function test_creating_maintenance_ticket_sets_available_kamar_to_perbaikan(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kamar = Kamar::factory()->create(['status' => 'Tersedia']);

        $response = $this->postJson("/api/kamars/{$kamar->id}/maintenances", [
            'kode_tiket' => 'MT-101',
            'judul' => 'AC bocor',
            'deskripsi' => 'Menetes di atas kasur',
            'prioritas' => 'Tinggi',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.kode_tiket', 'MT-101')
            ->assertJsonPath('data.status', 'Terbuka');

        $this->assertDatabaseHas('kamars', [
            'id' => $kamar->id,
            'status' => 'Perbaikan',
        ]);
    }

    public function test_cannot_create_more_than_two_active_maintenance_tickets_per_kamar(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kamar = Kamar::factory()->create(['status' => 'Tersedia']);

        KamarMaintenance::create([
            'kamar_id' => $kamar->id,
            'kode_tiket' => 'MT-201',
            'judul' => 'Kran bocor',
            'prioritas' => 'Sedang',
            'status' => 'Terbuka',
        ]);

        KamarMaintenance::create([
            'kamar_id' => $kamar->id,
            'kode_tiket' => 'MT-202',
            'judul' => 'Saklar rusak',
            'prioritas' => 'Tinggi',
            'status' => 'Diproses',
        ]);

        $response = $this->postJson("/api/kamars/{$kamar->id}/maintenances", [
            'kode_tiket' => 'MT-203',
            'judul' => 'Cat mengelupas',
            'prioritas' => 'Rendah',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['kamar_id']);

        $this->assertDatabaseMissing('kamar_maintenances', [
            'kode_tiket' => 'MT-203',
        ]);
    }

    public function test_duplicate_kode_tiket_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kamarA = Kamar::factory()->create();
        $kamarB = Kamar::factory()->create();

        KamarMaintenance::create([
            'kamar_id' => $kamarA->id,
            'kode_tiket' => 'MT-DUP',
            'judul' => 'Pintu seret',
            'prioritas' => 'Rendah',
            'status' => 'Terbuka',
        ]);

        $response = $this->postJson("/api/kamars/{$kamarB->id}/maintenances", [
            'kode_tiket' => 'MT-DUP',
            'judul' => 'Jendela macet',
            'prioritas' => 'Sedang',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['kode_tiket']);
    }

    public function test_resolving_last_active_ticket_restores_kamar_status_to_tersedia(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kamar = Kamar::factory()->create(['status' => 'Perbaikan']);

        $ticket = KamarMaintenance::create([
            'kamar_id' => $kamar->id,
            'kode_tiket' => 'MT-301',
            'judul' => 'Exhaust fan mati',
            'prioritas' => 'Sedang',
            'status' => 'Terbuka',
        ]);

        $response = $this->patchJson("/api/maintenances/{$ticket->id}/resolve");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'Selesai');

        $this->assertDatabaseHas('kamars', [
            'id' => $kamar->id,
            'status' => 'Tersedia',
        ]);
    }

    public function test_resolving_already_resolved_ticket_returns_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kamar = Kamar::factory()->create(['status' => 'Tersedia']);

        $ticket = KamarMaintenance::create([
            'kamar_id' => $kamar->id,
            'kode_tiket' => 'MT-401',
            'judul' => 'Kunci diganti',
            'prioritas' => 'Rendah',
            'status' => 'Selesai',
        ]);

        $this->patchJson("/api/maintenances/{$ticket->id}/resolve")
            ->assertStatus(422);
    }
}
