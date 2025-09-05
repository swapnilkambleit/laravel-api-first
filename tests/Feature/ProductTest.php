<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_products(): void
    {
        $this->getJson('/api/products')->assertStatus(401);
    }

    public function test_authenticated_user_can_crud_products(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // CREATE
        $res = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 99.99,
            'description' => 'Test Desc',
            'stock' => 5,
        ]);
        $res->assertCreated();
        $id = $res->json('id');

        // READ
        $this->getJson("/api/products/{$id}")->assertOk()->assertJson(['id' => $id]);

        // UPDATE
        $this->putJson("/api/products/{$id}", ['price' => 199.99])
        ->assertOk()->assertJson(['id' => $id, 'price' => 199.99]);

        // DELETE
        $this->deleteJson("/api/products/{$id}")->assertNoContent();
        $this->getJson("/api/products/{$id}")->assertStatus(404);
    }


    public function test_store_validation_errors(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $res = $this->postJson('/api/products', [
            'name' => '', 'price' => -10
        ]);
        $res->assertStatus(422)->assertJsonValidationErrors(['name', 'price']);
    }

}
