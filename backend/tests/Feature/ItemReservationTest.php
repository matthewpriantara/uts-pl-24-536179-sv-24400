<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_reservation_endpoints(): void
    {
        $this->getJson('/api/reservations')->assertStatus(401);

        $this->postJson('/api/reservations', [
            'item_id' => 1,
            'quantity' => 1,
        ])->assertStatus(401);

        $this->patchJson('/api/reservations/1/release')->assertStatus(401);
    }

    public function test_authenticated_user_can_create_and_list_reservations(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['stock' => 10]);

        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/reservations', [
            'item_id' => $item->id,
            'quantity' => 3,
            'note' => 'Kebutuhan proyek rak B',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'reservation_code',
                    'item_id',
                    'user_id',
                    'quantity',
                    'status',
                    'note',
                    'released_at',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.item_id', $item->id)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('item_reservations', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'quantity' => 3,
            'status' => 'active',
        ]);

        $listResponse = $this->getJson('/api/reservations');

        $listResponse->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'reservation_code',
                        'item_id',
                        'user_id',
                        'quantity',
                        'status',
                        'item' => ['id', 'name', 'sku', 'stock'],
                        'user' => ['id', 'name', 'email'],
                    ],
                ],
                'meta' => [
                    'active_user_reservations',
                    'max_user_reservations',
                ],
            ])
            ->assertJsonPath('meta.active_user_reservations', 1)
            ->assertJsonPath('meta.max_user_reservations', 3);
    }

    public function test_fourth_active_reservation_by_same_user_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $items = Item::factory()->count(4)->create(['stock' => 20]);

        Sanctum::actingAs($user);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/reservations', [
                'item_id' => $items[$i]->id,
                'quantity' => 1,
            ])->assertStatus(201);
        }

        $fourthResponse = $this->postJson('/api/reservations', [
            'item_id' => $items[3]->id,
            'quantity' => 1,
        ]);

        $fourthResponse->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $this->assertDatabaseCount('item_reservations', 3);
    }

    public function test_reservation_violating_safety_stock_of_two_units_is_rejected_with_422(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $item = Item::factory()->create(['stock' => 10]);

        Sanctum::actingAs($userA);
        $this->postJson('/api/reservations', [
            'item_id' => $item->id,
            'quantity' => 5,
        ])->assertStatus(201);

        Sanctum::actingAs($userB);
        $overLimitResponse = $this->postJson('/api/reservations', [
            'item_id' => $item->id,
            'quantity' => 4,
        ]);

        $overLimitResponse->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $exactLimitResponse = $this->postJson('/api/reservations', [
            'item_id' => $item->id,
            'quantity' => 3,
        ]);

        $exactLimitResponse->assertStatus(201)
            ->assertJsonPath('data.quantity', 3);
    }

    public function test_creating_reservation_with_invalid_input_or_missing_item_returns_422_or_404(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['stock' => 10]);

        Sanctum::actingAs($user);

        $this->postJson('/api/reservations', [
            'item_id' => $item->id,
            'quantity' => 0,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->postJson('/api/reservations', [
            'item_id' => 999999,
            'quantity' => 1,
        ])->assertStatus(404);
    }

    public function test_only_owner_can_release_reservation_and_frees_quota_and_stock(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $items = Item::factory()->count(4)->create(['stock' => 5]);

        Sanctum::actingAs($owner);

        $firstId = $this->postJson('/api/reservations', [
            'item_id' => $items[0]->id,
            'quantity' => 3,
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/reservations', [
            'item_id' => $items[1]->id,
            'quantity' => 1,
        ])->assertStatus(201);

        $this->postJson('/api/reservations', [
            'item_id' => $items[2]->id,
            'quantity' => 1,
        ])->assertStatus(201);

        Sanctum::actingAs($otherUser);
        $this->patchJson("/api/reservations/{$firstId}/release")->assertStatus(403);

        Sanctum::actingAs($owner);
        $releaseResponse = $this->patchJson("/api/reservations/{$firstId}/release");
        $releaseResponse->assertStatus(200)
            ->assertJsonPath('data.status', 'released');

        $this->assertNotNull($releaseResponse->json('data.released_at'));

        $this->patchJson("/api/reservations/{$firstId}/release")->assertStatus(422);

        $this->postJson('/api/reservations', [
            'item_id' => $items[3]->id,
            'quantity' => 1,
        ])->assertStatus(201);

        Sanctum::actingAs($otherUser);
        $this->postJson('/api/reservations', [
            'item_id' => $items[0]->id,
            'quantity' => 3,
        ])->assertStatus(201);
    }
}
