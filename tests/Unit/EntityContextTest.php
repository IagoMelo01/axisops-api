<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Entity;
use App\Models\User;
use App\Support\EntityContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EntityContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolve_returns_authenticated_entity_for_regular_user(): void
    {
        $entity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();
        $user = User::factory()->for($entity)->create([
            'role' => UserRole::ADMIN,
        ]);

        $request = Request::create('/api/users', 'GET', [], [], [], [
            'HTTP_X_ENTITY_ID' => $otherEntity->id,
        ]);
        $request->setUserResolver(fn () => $user);

        $this->assertSame($entity->id, EntityContext::resolve($request));
    }

    public function test_resolve_allows_super_admin_to_select_entity_via_header(): void
    {
        $superEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $targetEntity = Entity::factory()->create();
        $superAdmin = User::factory()->for($superEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        $request = Request::create('/api/users', 'GET', [], [], [], [
            'HTTP_X_ENTITY_ID' => $targetEntity->id,
        ]);
        $request->setUserResolver(fn () => $superAdmin);

        $this->assertSame($targetEntity->id, EntityContext::resolve($request));
    }

    public function test_scope_filters_results_by_overridden_entity(): void
    {
        $superEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $targetEntity = Entity::factory()->create();
        $otherEntity = Entity::factory()->create();

        $superAdmin = User::factory()->for($superEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        $targetUsers = User::factory()->count(2)->for($targetEntity)->create();
        User::factory()->count(3)->for($otherEntity)->create();

        $request = Request::create('/api/users', 'GET', [], [], [], [
            'HTTP_X_ENTITY_ID' => $targetEntity->id,
        ]);
        $request->setUserResolver(fn () => $superAdmin);

        $scopedIds = EntityContext::scope(User::query(), $request)
            ->pluck('id')
            ->all();

        $this->assertEqualsCanonicalizing($targetUsers->pluck('id')->all(), $scopedIds);
    }

    public function test_scope_requires_entity_for_super_admin_when_flag_enabled(): void
    {
        $superEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $superAdmin = User::factory()->for($superEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        $request = Request::create('/api/users', 'GET');
        $request->setUserResolver(fn () => $superAdmin);

        $this->expectException(ValidationException::class);

        EntityContext::scope(User::query(), $request, 'entity_id', true);
    }

    public function test_resolve_requires_entity_for_super_admin_when_flag_enabled(): void
    {
        $superEntity = Entity::factory()->create(['slug' => Entity::SLUG_SUPER_ADMIN]);
        $superAdmin = User::factory()->for($superEntity)->create([
            'role' => UserRole::ADMIN,
            'company_id' => null,
        ]);

        $request = Request::create('/api/users', 'POST');
        $request->setUserResolver(fn () => $superAdmin);

        $this->expectException(ValidationException::class);

        EntityContext::resolve($request, true);
    }
}
