<?php

namespace Tests\Feature;

use App\Modules\Common\Services\SavedAddressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedAddressTest extends TestCase
{
    use RefreshDatabase;

    private array $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = $this->registerAndLogin('particulier');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Maison',
            'address' => 'Rue de Marseille, Tunis',
            'lat' => 36.8,
            'lng' => 10.1,
        ], $overrides);
    }

    public function test_client_can_create_list_update_and_remove_addresses()
    {
        $id = $this->postJson('/api/v1/saved-addresses', $this->payload(), $this->client['headers'])
            ->assertCreated()
            ->assertJsonPath('data.label', 'Maison')
            ->assertJsonPath('data.lat', 36.8)
            ->json('data.id');

        $this->postJson('/api/v1/saved-addresses', $this->payload(['label' => 'Travail', 'lat' => 36.9]), $this->client['headers'])->assertCreated();

        // Newest first.
        $this->getJson('/api/v1/saved-addresses', $this->client['headers'])->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.label', 'Travail');

        $this->putJson("/api/v1/saved-addresses/{$id}", $this->payload(['label' => 'Chez maman']), $this->client['headers'])
            ->assertOk()
            ->assertJsonPath('data.label', 'Chez maman');

        $this->deleteJson("/api/v1/saved-addresses/{$id}", [], $this->client['headers'])->assertOk();
        $this->getJson('/api/v1/saved-addresses', $this->client['headers'])->assertJsonCount(1, 'data');
    }

    public function test_a_client_cannot_touch_another_clients_address()
    {
        $id = $this->postJson('/api/v1/saved-addresses', $this->payload(), $this->client['headers'])->json('data.id');

        $stranger = $this->registerAndLogin('particulier');
        $this->putJson("/api/v1/saved-addresses/{$id}", $this->payload(['label' => 'Hack']), $stranger['headers'])->assertNotFound();
        $this->deleteJson("/api/v1/saved-addresses/{$id}", [], $stranger['headers'])->assertNotFound();
        $this->getJson('/api/v1/saved-addresses', $stranger['headers'])->assertJsonCount(0, 'data');
    }

    public function test_artisans_cannot_use_the_saved_address_endpoints()
    {
        $artisan = $this->registerAndLogin('artisan');
        $this->getJson('/api/v1/saved-addresses', $artisan['headers'])->assertStatus(403);
        $this->postJson('/api/v1/saved-addresses', $this->payload(), $artisan['headers'])->assertStatus(403);
    }

    public function test_the_number_of_saved_addresses_is_capped()
    {
        for ($i = 0; $i < SavedAddressService::MAX_PER_USER; $i++) {
            $this->postJson('/api/v1/saved-addresses', $this->payload(['label' => "A{$i}"]), $this->client['headers'])->assertCreated();
        }

        $this->postJson('/api/v1/saved-addresses', $this->payload(['label' => 'Too many']), $this->client['headers'])->assertStatus(409);
    }
}
