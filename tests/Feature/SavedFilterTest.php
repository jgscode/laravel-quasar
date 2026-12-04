<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedFilterTest extends TestCase
{
    use RefreshDatabase;

    private array $definition = [
        'type' => 'group',
        'conjunction' => 'and',
        'children' => [['type' => 'criterion', 'conjunction' => 'and', 'field' => 'name', 'operator' => 'eq', 'value' => 'Ana']],
    ];

    public function test_guest_is_unauthorized(): void
    {
        $this->getJson('/api/filters?resource=users')->assertUnauthorized();
    }

    public function test_save_replace_list_and_delete(): void
    {
        $user = User::factory()->create();
        $payload = ['resource' => 'users', 'name' => 'Anas', 'definition' => $this->definition];

        $id = $this->actingAs($user)->postJson('/api/filters', $payload)->assertOk()->json('id');
        $this->actingAs($user)->postJson('/api/filters', ['resource' => 'orders'] + $payload)->assertOk();

        // Same name again replaces instead of duplicating.
        $payload['definition']['children'][0]['value'] = 'Bia';
        $this->actingAs($user)->postJson('/api/filters', $payload)->assertOk()->assertJsonPath('id', $id);

        $this->actingAs($user)->getJson('/api/filters?resource=users')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.definition.children.0.value', 'Bia');

        $this->actingAs($user)->deleteJson("/api/filters/{$id}")->assertNoContent();
        $this->actingAs($user)->getJson('/api/filters?resource=users')->assertJsonCount(0);
    }

    public function test_filters_are_private_to_their_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $id = $this->actingAs($owner)
            ->postJson('/api/filters', ['resource' => 'users', 'name' => 'Mine', 'definition' => $this->definition])
            ->json('id');

        $this->actingAs($other)->getJson('/api/filters?resource=users')->assertJsonCount(0);
        $this->actingAs($other)->deleteJson("/api/filters/{$id}")->assertNotFound();
    }

    public function test_rejects_malformed_definition(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/filters', ['resource' => 'users', 'name' => 'Bad', 'definition' => ['type' => 'group']])
            ->assertUnprocessable();
    }
}
