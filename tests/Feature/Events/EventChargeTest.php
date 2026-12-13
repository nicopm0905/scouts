<?php

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Enums\MemberRole;
use App\Models\Charge;
use App\Models\Event;
use App\Models\Family;
use App\Models\Member;
use App\Models\Setting;
use Illuminate\Support\Str;

it('crea un cobro desde un evento sin descuento por defecto solo para miembros inscritos', function () {
    Setting::set('finance.sibling_discount_percent', 20);

    $admin = userWithRole('admin');
    $event = Event::factory()->camp()->create(['branches' => [MemberRole::Lobato->value, MemberRole::Ranger->value]]);

    $family = Family::factory()->create();
    $older = Member::factory()->branch(MemberRole::Ranger)->create(['birth_date' => now()->subYears(13)]);
    $younger = Member::factory()->branch(MemberRole::Lobato)->create(['birth_date' => now()->subYears(10)]);
    $notEnrolled = Member::factory()->branch(MemberRole::Lobato)->create(['birth_date' => now()->subYears(9)]);

    $family->members()->attach([
        $older->id => ['relationship' => 'hijo'],
        $younger->id => ['relationship' => 'hijo'],
        $notEnrolled->id => ['relationship' => 'hijo'],
    ]);

    $event->members()->attach($older->id, ['enrolled' => true, 'public_token' => Str::random(40)]);
    $event->members()->attach($younger->id, ['enrolled' => true, 'public_token' => Str::random(40)]);
    $event->members()->attach($notEnrolled->id, ['enrolled' => false, 'public_token' => Str::random(40)]);

    $this->actingAs($admin)->post(route('events.charges.store', $event), [
        'title' => 'Campamento de verano',
        'description' => 'Cuota base del campamento',
        'amount' => 120,
        'due_date' => now()->addDays(15)->toDateString(),
        'type' => ChargeType::Campamento->value,
    ])->assertRedirect();

    $charge = Charge::firstWhere('title', 'Campamento de verano');

    expect($charge)->not->toBeNull()
        ->and($charge->event_id)->toBe($event->id)
        ->and($charge->sibling_discount_applies)->toBeFalse()
        ->and($charge->assignments()->count())->toBe(2);

    $olderAssignment = $charge->assignments()->where('member_id', $older->id)->first();
    $youngerAssignment = $charge->assignments()->where('member_id', $younger->id)->first();
    $notEnrolledAssignment = $charge->assignments()->where('member_id', $notEnrolled->id)->first();

    expect($olderAssignment)->not->toBeNull()
        ->and((float) $olderAssignment->amount)->toBe(120.0)
        ->and($olderAssignment->status)->toBe(ChargeStatus::Pending)
        ->and($youngerAssignment)->not->toBeNull()
        ->and((float) $youngerAssignment->amount)->toBe(120.0)
        ->and($youngerAssignment->status)->toBe(ChargeStatus::Pending)
        ->and($notEnrolledAssignment)->toBeNull();
});

it('aplica el descuento de hermanos solo entre los hermanos inscritos cuando sibling_discount_applies es true', function () {
    Setting::set('finance.sibling_discount_percent', 25);

    $admin = userWithRole('admin');
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Pionero->value, MemberRole::Ranger->value, MemberRole::Lobato->value],
    ]);

    $family = Family::factory()->create();
    $eldestNotEnrolled = Member::factory()->branch(MemberRole::Pionero)->create(['birth_date' => now()->subYears(16)]);
    $firstEnrolled = Member::factory()->branch(MemberRole::Pionero)->create(['birth_date' => now()->subYears(14)]);
    $secondEnrolled = Member::factory()->branch(MemberRole::Ranger)->create(['birth_date' => now()->subYears(12)]);
    $thirdEnrolled = Member::factory()->branch(MemberRole::Lobato)->create(['birth_date' => now()->subYears(9)]);
    $unrelatedEnrolled = Member::factory()->branch(MemberRole::Lobato)->create(['birth_date' => now()->subYears(10)]);

    $family->members()->attach([
        $eldestNotEnrolled->id => ['relationship' => 'hijo'],
        $firstEnrolled->id => ['relationship' => 'hijo'],
        $secondEnrolled->id => ['relationship' => 'hijo'],
        $thirdEnrolled->id => ['relationship' => 'hijo'],
    ]);

    $event->members()->attach($eldestNotEnrolled->id, ['enrolled' => false, 'public_token' => Str::random(40)]);
    $event->members()->attach($firstEnrolled->id, ['enrolled' => true, 'public_token' => Str::random(40)]);
    $event->members()->attach($secondEnrolled->id, ['enrolled' => true, 'public_token' => Str::random(40)]);
    $event->members()->attach($thirdEnrolled->id, ['enrolled' => true, 'public_token' => Str::random(40)]);
    $event->members()->attach($unrelatedEnrolled->id, ['enrolled' => true, 'public_token' => Str::random(40)]);

    $this->actingAs($admin)->post(route('events.charges.store', $event), [
        'title' => 'Campamento con descuento hermanos',
        'amount' => 100,
        'type' => ChargeType::Campamento->value,
        'sibling_discount_applies' => true,
    ])->assertRedirect();

    $charge = Charge::firstWhere('title', 'Campamento con descuento hermanos');

    expect($charge)->not->toBeNull()
        ->and($charge->event_id)->toBe($event->id)
        ->and($charge->sibling_discount_applies)->toBeTrue()
        ->and($charge->assignments()->count())->toBe(4)
        ->and($charge->assignments()->where('member_id', $eldestNotEnrolled->id)->exists())->toBeFalse();

    expect((float) $charge->assignments()->where('member_id', $firstEnrolled->id)->first()->amount)->toBe(100.0)
        ->and((float) $charge->assignments()->where('member_id', $secondEnrolled->id)->first()->amount)->toBe(75.0)
        ->and((float) $charge->assignments()->where('member_id', $thirdEnrolled->id)->first()->amount)->toBe(75.0)
        ->and((float) $charge->assignments()->where('member_id', $unrelatedEnrolled->id)->first()->amount)->toBe(100.0);
});

it('respeta la autorización al crear cobros desde un evento', function () {
    $event = Event::factory()->camp()->create(['branches' => [MemberRole::Lobato->value]]);
    $member = Member::factory()->branch(MemberRole::Lobato)->create();
    $event->members()->attach($member->id, ['enrolled' => true, 'public_token' => Str::random(40)]);

    $payload = [
        'title' => 'Salida de primavera',
        'amount' => 30,
        'type' => ChargeType::Salida->value,
        'sibling_discount_applies' => false,
    ];

    // Tesorería no tiene events.manage → bloqueado por EventPolicy@update
    $tesoreria = userWithRole('tesoreria');
    $this->actingAs($tesoreria)
        ->post(route('events.charges.store', $event), $payload)
        ->assertForbidden();

    // Responsable de la rama sin charges.manage → bloqueado
    $responsable = userWithRole('responsable', [MemberRole::Lobato->value]);
    $this->actingAs($responsable)
        ->post(route('events.charges.store', $event), $payload)
        ->assertForbidden();

    // Responsable de otra rama incluso con charges.manage → bloqueado por EventPolicy@update
    $otherBranchLeader = userWithRole('responsable', [MemberRole::Pionero->value]);
    $otherBranchLeader->givePermissionTo('charges.manage');
    $this->actingAs($otherBranchLeader)
        ->post(route('events.charges.store', $event), $payload)
        ->assertForbidden();

    // Familia → bloqueada
    $familia = userWithRole('familia');
    $this->actingAs($familia)
        ->post(route('events.charges.store', $event), $payload)
        ->assertForbidden();

    expect(Charge::count())->toBe(0);

    // Usuario con gestión del evento (en su rama) y permiso charges.manage → permitido
    $responsable->givePermissionTo('charges.manage');
    $this->actingAs($responsable)
        ->post(route('events.charges.store', $event), $payload)
        ->assertRedirect();

    expect(Charge::count())->toBe(1)
        ->and(Charge::first()->assignments()->count())->toBe(1);
});

it('valida los campos del formulario de cobro desde evento', function () {
    $admin = userWithRole('admin');
    $event = Event::factory()->camp()->create(['branches' => [MemberRole::Lobato->value]]);

    $this->actingAs($admin)->post(route('events.charges.store', $event), [
        'title' => '',
        'amount' => -5,
        'type' => 'tipo_invalido',
        'sibling_discount_applies' => 'no-booleano',
    ])->assertSessionHasErrors(['title', 'amount', 'type', 'sibling_discount_applies']);

    $this->actingAs($admin)->post(route('events.charges.store', $event), [
        'title' => 'Salida gratuita',
        'amount' => 0,
        'type' => ChargeType::Salida->value,
        'sibling_discount_applies' => false,
    ])->assertRedirect()
        ->assertSessionHasNoErrors();
});
