<?php

use App\Enums\MemberRole;
use App\Models\Member;
use App\Models\User;
use App\Services\Members\BranchPromotionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('asigna la rama correcta según los rangos de edad del grupo', function (int $age, ?MemberRole $expected) {
    $service = new BranchPromotionService;

    expect($service->branchForAge($age))->toBe($expected);
})->with([
    'menor de 6 años' => [5, null],
    '6 años → Castor' => [6, MemberRole::Castor],
    '7 años → Castor' => [7, MemberRole::Castor],
    '8 años → Lobato' => [8, MemberRole::Lobato],
    '10 años → Lobato' => [10, MemberRole::Lobato],
    '11 años → Ranger' => [11, MemberRole::Ranger],
    '13 años → Ranger' => [13, MemberRole::Ranger],
    '14 años → Pionero' => [14, MemberRole::Pionero],
    '16 años → Pionero' => [16, MemberRole::Pionero],
    '17 años → Ruta' => [17, MemberRole::Ruta],
    '21 años → Ruta' => [21, MemberRole::Ruta],
    'mayor de 21 años no pasa a responsable' => [22, null],
]);

it('genera propuestas solo para educandos activos cuya rama cambia en el año de curso indicado', function () {
    $castorToLobato = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-04-10', // 8 años en 2026
        'active' => true,
    ]);
    $castorLateYear = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-11-20', // cumple 8 en el año natural 2026
        'active' => true,
    ]);
    $lobatoToRanger = Member::factory()->create([
        'role' => MemberRole::Lobato,
        'birth_date' => '2015-03-01', // 11 años en 2026
        'active' => true,
    ]);
    $rangerToPionero = Member::factory()->create([
        'role' => MemberRole::Ranger,
        'birth_date' => '2012-06-15', // 14 años en 2026
        'active' => true,
    ]);
    $pioneroToRuta = Member::factory()->create([
        'role' => MemberRole::Pionero,
        'birth_date' => '2009-02-20', // 17 años en 2026
        'active' => true,
    ]);

    // No deben aparecer en propuestas:
    Member::factory()->create([
        'role' => MemberRole::Lobato,
        'birth_date' => '2017-05-01', // 9 años → ya es Lobato
        'active' => true,
    ]);
    Member::factory()->create([
        'role' => MemberRole::Responsable,
        'birth_date' => '2007-05-01', // 19 años pero es responsable
        'active' => true,
    ]);
    Member::factory()->inactive()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-04-10', // inactivo
    ]);
    Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => null, // sin fecha de nacimiento
        'active' => true,
    ]);
    Member::factory()->create([
        'role' => MemberRole::Ruta,
        'birth_date' => '2003-01-10', // 23 años → fuera de rango educando
        'active' => true,
    ]);

    $service = new BranchPromotionService;
    $proposals = $service->propose(2026);

    expect($proposals)->toHaveCount(5);

    $byId = $proposals->keyBy('member_id');

    expect($byId->get($castorToLobato->id)['to_branch'])->toBe(MemberRole::Lobato->value)
        ->and($byId->get($castorLateYear->id)['to_branch'])->toBe(MemberRole::Lobato->value)
        ->and($byId->get($lobatoToRanger->id)['to_branch'])->toBe(MemberRole::Ranger->value)
        ->and($byId->get($rangerToPionero->id)['to_branch'])->toBe(MemberRole::Pionero->value)
        ->and($byId->get($pioneroToRuta->id)['to_branch'])->toBe(MemberRole::Ruta->value);
});

it('respeta una fecha de referencia exacta cuando se pasa una instancia Carbon', function () {
    $bornMay = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-05-10', // 8 años el 2026-09-01
        'active' => true,
    ]);
    $bornNov = Member::factory()->create([
        'role' => MemberRole::Castor,
        'birth_date' => '2018-11-20', // todavía 7 años el 2026-09-01
        'active' => true,
    ]);

    $service = new BranchPromotionService;
    $proposals = $service->propose(Carbon::parse('2026-09-01'));

    expect($proposals->pluck('member_id')->all())->toBe([$bornMay->id])
        ->and($proposals->first()['to_branch'])->toBe(MemberRole::Lobato->value)
        ->and($proposals->first()['age'])->toBe(8)
        ->and($bornNov->fresh()->role)->toBe(MemberRole::Castor);
});

it('aplica los cambios en transacción, actualiza role y registra cada paso en activity_log', function () {
    $actor = User::factory()->create();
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

    Activity::query()->delete();

    $service = new BranchPromotionService;
    $updated = $service->apply([
        ['member_id' => $castor->id, 'to_branch' => MemberRole::Lobato->value],
        ['member_id' => $lobato->id, 'to_branch' => MemberRole::Ranger->value],
    ], $actor);

    expect($updated)->toBe(2)
        ->and($castor->fresh()->role)->toBe(MemberRole::Lobato)
        ->and($lobato->fresh()->role)->toBe(MemberRole::Ranger);

    $logs = Activity::query()
        ->where('causer_id', $actor->id)
        ->where('subject_type', Member::class)
        ->orderBy('id')
        ->get();

    expect($logs)->toHaveCount(2);

    $castorLog = $logs->firstWhere('subject_id', $castor->id);
    expect($castorLog)->not->toBeNull()
        ->and($castorLog->properties->get('from_branch'))->toBe(MemberRole::Castor->value)
        ->and($castorLog->properties->get('to_branch'))->toBe(MemberRole::Lobato->value);

    $lobatoLog = $logs->firstWhere('subject_id', $lobato->id);
    expect($lobatoLog)->not->toBeNull()
        ->and($lobatoLog->properties->get('from_branch'))->toBe(MemberRole::Lobato->value)
        ->and($lobatoLog->properties->get('to_branch'))->toBe(MemberRole::Ranger->value);
});

it('revierte toda la transacción si una promoción intenta pasar a responsable o tocar un miembro inactivo', function () {
    $actor = User::factory()->create();
    $validMember = Member::factory()->create([
        'role' => MemberRole::Castor,
        'active' => true,
    ]);
    $inactiveMember = Member::factory()->inactive()->create([
        'role' => MemberRole::Lobato,
    ]);

    $service = new BranchPromotionService;

    expect(fn () => $service->apply([
        ['member_id' => $validMember->id, 'to_branch' => MemberRole::Lobato->value],
        ['member_id' => $inactiveMember->id, 'to_branch' => MemberRole::Ranger->value],
    ], $actor))->toThrow(InvalidArgumentException::class);

    // El primero también se revierte por la transacción.
    expect($validMember->fresh()->role)->toBe(MemberRole::Castor);

    expect(fn () => $service->apply([
        ['member_id' => $validMember->id, 'to_branch' => MemberRole::Responsable->value],
    ], $actor))->toThrow(InvalidArgumentException::class);

    expect($validMember->fresh()->role)->toBe(MemberRole::Castor);
});
