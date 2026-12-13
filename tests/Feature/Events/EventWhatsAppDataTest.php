<?php

use App\Enums\ChargeType;
use App\Enums\MemberRole;
use App\Models\Charge;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\Family;
use App\Models\Member;
use Illuminate\Support\Str;

it('expone en Events/Show los datos reales del evento, el primer cobro asociado y el nombre del grupo', function () {
    $user = userWithRole('secretaria');

    $event = Event::factory()->camp()->create([
        'title' => 'Campamento de Verano en Cazorla',
        'branches' => [MemberRole::Lobato->value, MemberRole::Ranger->value],
        'start_at' => '2026-07-15 09:00:00',
        'end_at' => '2026-07-22 18:00:00',
        'location' => 'Campamento El Robledo',
        'location_city' => 'Cazorla',
    ]);

    $firstCharge = Charge::factory()->create([
        'event_id' => $event->id,
        'title' => 'Cuota campamento Cazorla',
        'amount' => 120.00,
        'due_date' => '2026-06-30',
        'type' => ChargeType::Campamento,
        'created_by' => $user->id,
        'created_at' => now()->subHour(),
    ]);

    Charge::factory()->create([
        'event_id' => $event->id,
        'title' => 'Suplemento camiseta',
        'amount' => 15.00,
        'due_date' => '2026-07-05',
        'type' => ChargeType::Otro,
        'created_by' => $user->id,
        'created_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('group.short_name', config('group.short_name'))
            ->where('event.title', 'Campamento de Verano en Cazorla')
            ->where('event.branches', [MemberRole::Lobato->value, MemberRole::Ranger->value])
            ->where('event.location', 'Campamento El Robledo')
            ->where('event.city', 'Cazorla')
            ->where('event.start_at', $event->start_at->toIso8601String())
            ->where('event.end_at', $event->end_at->toIso8601String())
            ->has('charges', 2)
            ->where('charges.0.id', $firstCharge->id)
            ->where('charges.0.amount', '120.00')
            ->where('charges.0.due_date', '2026-06-30'));
});

it('expone una lista vacía de cobros cuando el evento no tiene cobros asociados', function () {
    $user = userWithRole('secretaria');
    $event = Event::factory()->camp()->create([
        'title' => 'Salida sin coste',
        'branches' => [MemberRole::Castor->value],
        'location' => 'Parque del Retiro',
    ]);

    $this->actingAs($user)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.title', 'Salida sin coste')
            ->where('event.location', 'Parque del Retiro')
            ->has('charges', 0));
});

it('expone teléfonos familiares con respaldo y estado has_authorization por inscripción', function () {
    $user = userWithRole('responsable', [MemberRole::Lobato->value]);
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Lobato->value],
    ]);

    // Miembro A: primera familia sin teléfono, segunda familia con teléfono; autorización entregada.
    $ana = Member::factory()->branch(MemberRole::Lobato)->create([
        'first_name' => 'Ana',
        'last_name' => 'Alonso',
        'phone' => '600111111',
    ]);
    $familyWithoutPhone = Family::factory()->create(['name' => 'Sin Teléfono', 'contact_phone' => null]);
    $familyWithPhone = Family::factory()->create(['name' => 'Alonso Ruiz', 'contact_phone' => '611222333']);
    $ana->families()->attach($familyWithoutPhone->id, ['relationship' => 'padre']);
    $ana->families()->attach($familyWithPhone->id, ['relationship' => 'madre']);

    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $ana->id,
        'enrolled' => true,
        'authorization_file_id' => 'drive-auth-ana',
        'public_token' => Str::random(40),
    ]);

    // Miembro B: sin teléfono familiar, solo teléfono propio; sin autorización.
    $bruno = Member::factory()->branch(MemberRole::Lobato)->create([
        'first_name' => 'Bruno',
        'last_name' => 'Benítez',
        'phone' => '699888777',
    ]);

    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $bruno->id,
        'enrolled' => false,
        'public_token' => Str::random(40),
    ]);

    // Miembro C: teléfono y nombre familiar rellenados en la propia inscripción; sin autorización.
    $clara = Member::factory()->branch(MemberRole::Lobato)->create([
        'first_name' => 'Clara',
        'last_name' => 'Campos',
        'phone' => null,
    ]);

    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $clara->id,
        'enrolled' => false,
        'contact_phone' => '655444333',
        'family_name' => 'Campos Díaz',
        'public_token' => Str::random(40),
    ]);

    $this->actingAs($user)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->has('enrollments', 3)
            ->where('enrollments.0.member_name', 'Ana Alonso')
            ->where('enrollments.0.family_phone', '611222333')
            ->where('enrollments.0.family_name', 'Alonso Ruiz')
            ->where('enrollments.0.has_authorization', true)
            ->has('enrollments.0.public_url')
            ->where('enrollments.1.member_name', 'Bruno Benítez')
            ->where('enrollments.1.family_phone', null)
            ->where('enrollments.1.phone', '699888777')
            ->where('enrollments.1.has_authorization', false)
            ->has('enrollments.1.public_url')
            ->where('enrollments.2.member_name', 'Clara Campos')
            ->where('enrollments.2.family_phone', '655444333')
            ->where('enrollments.2.family_name', 'Campos Díaz')
            ->where('enrollments.2.has_authorization', false)
            ->has('enrollments.2.public_url'));
});

it('nunca expone public_url a roles sin permiso de gestión del evento', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Pionero->value],
    ]);

    $member = Member::factory()->branch(MemberRole::Pionero)->create(['phone' => '600123456']);
    $family = Family::factory()->create(['contact_phone' => '611999888']);
    $member->families()->attach($family->id, ['relationship' => 'madre']);

    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $member->id,
        'enrolled' => false,
        'public_token' => Str::random(40),
    ]);

    $this->actingAs($user)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('can.update', false)
            ->has('enrollments', 1)
            ->where('enrollments.0.family_phone', '611999888')
            ->where('enrollments.0.has_authorization', false)
            ->missing('enrollments.0.public_url'));
})->with([
    'tesorería' => ['tesoreria', null],
    'intendencia' => ['intendencia', null],
    'responsable de otra rama' => ['responsable', [MemberRole::Castor->value]],
]);

it('expone public_url únicamente a roles con permiso de gestión sobre el evento', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Pionero->value],
    ]);

    $member = Member::factory()->branch(MemberRole::Pionero)->create();
    $enrollment = EventMember::create([
        'event_id' => $event->id,
        'member_id' => $member->id,
        'enrolled' => false,
        'public_token' => Str::random(40),
    ]);

    $this->actingAs($user)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('can.update', true)
            ->where('enrollments.0.public_url', route('public.enrollment.show', ['token' => $enrollment->public_token])));
})->with([
    'admin' => ['admin', null],
    'secretaría' => ['secretaria', null],
    'responsable de la misma rama' => ['responsable', [MemberRole::Pionero->value]],
]);
