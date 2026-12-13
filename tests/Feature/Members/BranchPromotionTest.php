<?php

use App\Enums\MemberRole;
use App\Models\Member;
use Spatie\Activitylog\Models\Activity;

it('permite a admin y secretaría abrir el asistente de paso de rama', function (string $role) {
    $user = userWithRole($role);

    $castor = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-04-10',
        'active' => true,
    ]);
    // Miembro ya en su rama correcta: no debe salir.
    Member::factory()->create([
        'role' => MemberRole::Lobato,
        'birth_date' => '2017-04-10',
        'active' => true,
    ]);
    // Responsable e inactivo: no deben salir.
    Member::factory()->leader()->create(['birth_date' => '2007-04-10', 'active' => true]);
    Member::factory()->inactive()->create(['role' => MemberRole::Castor, 'birth_date' => '2018-04-10']);

    $this->actingAs($user)
        ->get(route('members.promotion.index', ['year' => 2026]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Members/Promote')
            ->where('courseYear', 2026)
            ->has('proposals', 1)
            ->where('proposals.0.member_id', $castor->id)
            ->where('proposals.0.from_branch', MemberRole::Castor->value)
            ->where('proposals.0.to_branch', MemberRole::Lobato->value)
            ->has('branches', 5));
})->with(['admin', 'secretaria']);

it('devuelve 403 en GET y POST a roles sin gestión global de miembros', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $member = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-04-10',
        'active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('members.promotion.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('members.promotion.store'), [
            'promotions' => [
                ['member_id' => $member->id, 'to_branch' => MemberRole::Lobato->value],
            ],
        ])
        ->assertForbidden();

    expect($member->fresh()->role)->toBe(MemberRole::Castor);
})->with([
    'responsable' => ['responsable', [MemberRole::Castor->value, MemberRole::Lobato->value]],
    'tesoreria' => ['tesoreria', null],
    'intendencia' => ['intendencia', null],
    'familia' => ['familia', null],
]);

it('expone canPromote en el listado de miembros solo a admin y secretaría', function (string $role, ?array $branches, bool $expected) {
    $user = userWithRole($role, $branches);

    $this->actingAs($user)
        ->get(route('members.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Members/Index')
            ->where('canPromote', $expected));
})->with([
    'admin' => ['admin', null, true],
    'secretaria' => ['secretaria', null, true],
    'responsable' => ['responsable', [MemberRole::Lobato->value], false],
    'tesoreria' => ['tesoreria', null, false],
]);

it('aplica los pasos de rama seleccionados y registra cada cambio en activity_log', function () {
    $secretaria = userWithRole('secretaria');

    $castor = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-04-10',
        'active' => true,
    ]);
    $lobato = Member::factory()->create([
        'role' => MemberRole::Lobato,
        'birth_date' => '2015-03-01',
        'active' => true,
    ]);
    $unselected = Member::factory()->create([
        'role' => MemberRole::Ranger,
        'birth_date' => '2012-06-15',
        'active' => true,
    ]);

    Activity::query()->delete();

    $this->actingAs($secretaria)
        ->post(route('members.promotion.store'), [
            'promotions' => [
                ['member_id' => $castor->id, 'to_branch' => MemberRole::Lobato->value],
                // Excepción manual: salta a Pionero
                ['member_id' => $lobato->id, 'to_branch' => MemberRole::Pionero->value],
            ],
        ])
        ->assertRedirect(route('members.index'))
        ->assertSessionHas('success');

    expect($castor->fresh()->role)->toBe(MemberRole::Lobato)
        ->and($lobato->fresh()->role)->toBe(MemberRole::Pionero)
        ->and($unselected->fresh()->role)->toBe(MemberRole::Ranger);

    $logs = Activity::query()
        ->where('causer_id', $secretaria->id)
        ->where('subject_type', Member::class)
        ->get();

    expect($logs)->toHaveCount(2);
    expect($logs->firstWhere('subject_id', $lobato->id)->properties->get('to_branch'))
        ->toBe(MemberRole::Pionero->value);
});

it('rechaza IDs inexistentes, ramas inválidas, paso a responsable, responsables e inactivos', function () {
    $admin = userWithRole('admin');
    $activeScout = Member::factory()->create(['role' => MemberRole::Castor, 'active' => true]);
    $inactiveScout = Member::factory()->inactive()->create(['role' => MemberRole::Castor]);
    $leader = Member::factory()->leader()->create(['active' => true]);

    // Lista vacía
    $this->actingAs($admin)
        ->post(route('members.promotion.store'), ['promotions' => []])
        ->assertSessionHasErrors('promotions');

    // ID inexistente
    $this->actingAs($admin)
        ->post(route('members.promotion.store'), [
            'promotions' => [['member_id' => 999999, 'to_branch' => MemberRole::Lobato->value]],
        ])
        ->assertSessionHasErrors('promotions.0.member_id');

    // Rama inválida
    $this->actingAs($admin)
        ->post(route('members.promotion.store'), [
            'promotions' => [['member_id' => $activeScout->id, 'to_branch' => 'inventada']],
        ])
        ->assertSessionHasErrors('promotions.0.to_branch');

    // Nunca permite pasar a responsable
    $this->actingAs($admin)
        ->post(route('members.promotion.store'), [
            'promotions' => [['member_id' => $activeScout->id, 'to_branch' => MemberRole::Responsable->value]],
        ])
        ->assertSessionHasErrors('promotions.0.to_branch');

    // Nunca permite tocar inactivos
    $this->actingAs($admin)
        ->post(route('members.promotion.store'), [
            'promotions' => [['member_id' => $inactiveScout->id, 'to_branch' => MemberRole::Lobato->value]],
        ])
        ->assertSessionHasErrors('promotions.0.member_id');

    // Nunca permite tocar responsables
    $this->actingAs($admin)
        ->post(route('members.promotion.store'), [
            'promotions' => [['member_id' => $leader->id, 'to_branch' => MemberRole::Ruta->value]],
        ])
        ->assertSessionHasErrors('promotions.0.member_id');

    expect($activeScout->fresh()->role)->toBe(MemberRole::Castor)
        ->and($inactiveScout->fresh()->role)->toBe(MemberRole::Castor)
        ->and($leader->fresh()->role)->toBe(MemberRole::Responsable);
});
