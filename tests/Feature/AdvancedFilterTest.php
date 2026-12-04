<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedFilterTest extends TestCase
{
    use RefreshDatabase;

    private function criterion(string $field, string $operator, mixed $value = null, string $conjunction = 'and'): array
    {
        return ['type' => 'criterion', 'conjunction' => $conjunction, 'field' => $field, 'operator' => $operator, 'value' => $value];
    }

    private function group(array $children, string $conjunction = 'and'): array
    {
        return ['type' => 'group', 'conjunction' => $conjunction, 'children' => $children];
    }

    /** @return list<string> emails found by the users list for the given filter tree */
    private function emails(User $admin, array $filter): array
    {
        return $this->actingAs($admin)
            ->getJson('/api/users?sort_by=email&filter='.urlencode(json_encode($filter)))
            ->assertOk()
            ->json('data.*.email');
    }

    public function test_nested_groups_and_conjunctions(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Root', 'email' => 'root@x.com']);
        User::factory()->create(['name' => 'Ana Silva', 'email' => 'ana@x.com']);
        User::factory()->create(['name' => 'Ana Souza', 'email' => 'anas@x.com']);
        User::factory()->create(['name' => 'Bruno Silva', 'email' => 'bruno@x.com']);

        // name starts with "Ana" AND (name ends with "Silva" OR email = anas@x.com) -> both Anas
        $filter = $this->group([
            $this->criterion('name', 'starts_with', 'Ana'),
            $this->group([
                $this->criterion('name', 'ends_with', 'Silva'),
                $this->criterion('email', 'eq', 'anas@x.com', 'or'),
            ]),
        ]);
        $this->assertSame(['ana@x.com', 'anas@x.com'], $this->emails($admin, $filter));

        // name starts with "Ana" AND NOT silva-ending -> only Souza
        $filter = $this->group([
            $this->criterion('name', 'starts_with', 'Ana'),
            $this->criterion('name', 'ends_with', 'Silva'),
        ]);
        $this->assertSame(['ana@x.com'], $this->emails($admin, $filter));

        // OR at the top level
        $filter = $this->group([
            $this->criterion('email', 'eq', 'bruno@x.com'),
            $this->criterion('email', 'eq', 'root@x.com', 'or'),
        ]);
        $this->assertSame(['bruno@x.com', 'root@x.com'], $this->emails($admin, $filter));
    }

    public function test_operators(): void
    {
        // created_at pinned: the factory's random date would make the date assertions below flaky.
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Root', 'email' => 'root@x.com', 'created_at' => '2026-03-01 00:00:00']);
        $a = User::factory()->create(['name' => '100% Real', 'email' => 'a@x.com', 'created_at' => '2026-01-10 15:00:00']);
        $b = User::factory()->create(['name' => '100x Fake', 'email' => 'b@x.com', 'created_at' => '2026-02-01 08:00:00']);

        $run = fn (array $c) => $this->emails($admin, $this->group([$c]));

        // User-typed "%" is literal for starts_with.
        $this->assertSame(['a@x.com'], $run($this->criterion('name', 'starts_with', '100%')));
        // Contains follows the search rules: whitespace/"??" wildcards, literal "%".
        $this->assertSame(['a@x.com', 'b@x.com'], $run($this->criterion('name', 'like', '100')));
        $this->assertSame(['a@x.com'], $run($this->criterion('name', 'like', '100%')));
        $this->assertSame(['a@x.com'], $run($this->criterion('name', 'like', '100% real')));
        $this->assertSame(['b@x.com'], $run($this->criterion('name', 'like', '100??fake')));
        $this->assertSame(['a@x.com'], $run($this->criterion('name', 'like', '??real')));
        $this->assertSame(['b@x.com', 'root@x.com'], $run($this->criterion('name', 'not_like', 'real')));
        $this->assertSame(['a@x.com'], $run($this->criterion('created_at', 'eq', '2026-01-10')));
        $this->assertSame(['b@x.com', 'root@x.com'], $run($this->criterion('created_at', 'gte', '2026-02-01')));
        $this->assertSame(['a@x.com', 'b@x.com'], $run($this->criterion('id', 'between', [$a->id, $b->id])));
        $this->assertSame(['root@x.com'], $run($this->criterion('id', 'not_between', [$a->id, $b->id])));
        $this->assertSame(['a@x.com', 'b@x.com'], $run($this->criterion('email', 'in', ['a@x.com', 'b@x.com'])));
        $this->assertCount(3, $run($this->criterion('email', 'not_null')));
        $this->assertSame([], $run($this->criterion('email', 'is_null')));
        $this->assertSame(['a@x.com', 'b@x.com'], $run($this->criterion('is_admin', 'eq', false)));
    }

    public function test_rejects_unknown_fields_operators_and_bad_shapes(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        foreach ([
            $this->group([$this->criterion('password', 'eq', 'x')]),
            $this->group([$this->criterion('name', 'regexp', 'x')]),
            $this->group([$this->criterion('name; drop table users', 'eq', 'x')]),
            $this->group([$this->criterion('id', 'between', [1])]),
            $this->group([$this->criterion('id', 'in', [])]),
            $this->group([['type' => 'nope']]),
            ['type' => 'group'],
        ] as $filter) {
            $this->actingAs($admin)
                ->getJson('/api/users?filter='.urlencode(json_encode($filter)))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('filter');
        }
    }
}
