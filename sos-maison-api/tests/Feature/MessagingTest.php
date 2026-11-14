<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    public function test_participants_can_exchange_messages_once_assigned()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.1], $artisan['headers']);
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers']);

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Fuite',
            'pricing_type' => 'hourly',
            'budget_hours' => 1,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->json('data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 20,
        ], $artisan['headers'])->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers']);

        $this->postJson("/api/v1/missions/{$mission['id']}/messages", [
            'body' => 'Bonjour, je vous attends',
        ], $particulier['headers'])->assertCreated();

        $this->postJson("/api/v1/missions/{$mission['id']}/messages", [
            'body' => "J'arrive dans 10 min",
        ], $artisan['headers'])->assertCreated();

        $this->getJson("/api/v1/missions/{$mission['id']}/messages", $particulier['headers'])
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_non_participant_cannot_read_or_send_messages()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $outsider = $this->registerAndLogin('artisan');

        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.1], $artisan['headers']);
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers']);

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Fuite',
            'pricing_type' => 'hourly',
            'budget_hours' => 1,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->json('data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 20,
        ], $artisan['headers'])->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers']);

        $this->getJson("/api/v1/missions/{$mission['id']}/messages", $outsider['headers'])->assertStatus(403);
        $this->postJson("/api/v1/missions/{$mission['id']}/messages", [
            'body' => 'intrusion',
        ], $outsider['headers'])->assertStatus(403);
    }
}
