<?php

use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\Family;
use App\Models\HealthRecord;
use App\Models\Member;
use Illuminate\Support\Str;

it('devuelve en JSON solo los inscritos ordenados alfabéticamente con teléfono prioritario y datos médicos', function () {
    $user = userWithRole('secretaria');
    $event = Event::factory()->camp()->create([
        'title' => 'Campamento de Verano',
        'branches' => [MemberRole::Pionero->value],
    ]);

    // Inscrito C (Carlos) - primera familia sin teléfono, segunda con teléfono; con alergias y medicación.
    $carlos = Member::factory()->branch(MemberRole::Pionero)->create([
        'first_name' => 'Carlos',
        'last_name' => 'Cano',
        'phone' => '600333333',
    ]);
    $familyWithoutPhone = Family::factory()->create(['name' => 'Sin Teléfono', 'contact_phone' => null]);
    $familyWithPhone = Family::factory()->create(['name' => 'Cano López', 'contact_phone' => '611333333']);
    $carlos->families()->attach($familyWithoutPhone->id, ['relationship' => 'padre']);
    $carlos->families()->attach($familyWithPhone->id, ['relationship' => 'madre']);
    HealthRecord::factory()->create([
        'member_id' => $carlos->id,
        'allergies' => 'Frutos secos',
        'intolerances' => 'Lactosa',
        'medication' => 'Epipen en mochila',
        'observations' => 'Revisar etiquetas',
        'health_card_number' => 'AN1234567890',
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $carlos->id,
        'enrolled' => true,
        'public_token' => Str::random(40),
    ]);

    // Inscrita A (Ana) - sin teléfono familiar, fallback al teléfono del miembro; solo observaciones (has_medical_alerts = false).
    $ana = Member::factory()->branch(MemberRole::Pionero)->create([
        'first_name' => 'Ana',
        'last_name' => 'Alonso',
        'phone' => '600111111',
    ]);
    HealthRecord::factory()->create([
        'member_id' => $ana->id,
        'allergies' => null,
        'intolerances' => null,
        'medication' => null,
        'observations' => 'Usa gafas para leer',
        'health_card_number' => 'AN9999999999',
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $ana->id,
        'enrolled' => true,
        'public_token' => Str::random(40),
    ]);

    // Inscrito B (Bruno) - teléfono y familia informados en la inscripción; sin ficha médica.
    $bruno = Member::factory()->branch(MemberRole::Pionero)->create([
        'first_name' => 'Bruno',
        'last_name' => 'Benítez',
        'phone' => '600222222',
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $bruno->id,
        'enrolled' => true,
        'contact_phone' => '655222222',
        'family_name' => 'Benítez Ruiz',
        'public_token' => Str::random(40),
    ]);

    // No inscrita (Diana) - NO debe aparecer en la hoja médica.
    $diana = Member::factory()->branch(MemberRole::Pionero)->create([
        'first_name' => 'Diana',
        'last_name' => 'Díaz',
    ]);
    HealthRecord::factory()->create([
        'member_id' => $diana->id,
        'allergies' => 'Penicilina',
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $diana->id,
        'enrolled' => false,
        'public_token' => Str::random(40),
    ]);

    $response = $this->actingAs($user)
        ->getJson(route('events.medical-sheet', $event))
        ->assertOk();

    $response->assertJsonCount(3, 'attendees')
        ->assertJsonPath('attendees.0', [
            'member_id' => $ana->id,
            'full_name' => 'Ana Alonso',
            'role_label' => MemberRole::Pionero->label(),
            'phone' => '600111111',
            'family_name' => null,
            'allergies' => null,
            'intolerances' => null,
            'medication' => null,
            'observations' => 'Usa gafas para leer',
            'health_card_number' => 'AN9999999999',
            'has_medical_alerts' => false,
        ])
        ->assertJsonPath('attendees.1', [
            'member_id' => $bruno->id,
            'full_name' => 'Bruno Benítez',
            'role_label' => MemberRole::Pionero->label(),
            'phone' => '655222222',
            'family_name' => 'Benítez Ruiz',
            'allergies' => null,
            'intolerances' => null,
            'medication' => null,
            'observations' => null,
            'health_card_number' => null,
            'has_medical_alerts' => false,
        ])
        ->assertJsonPath('attendees.2', [
            'member_id' => $carlos->id,
            'full_name' => 'Carlos Cano',
            'role_label' => MemberRole::Pionero->label(),
            'phone' => '611333333',
            'family_name' => 'Cano López',
            'allergies' => 'Frutos secos',
            'intolerances' => 'Lactosa',
            'medication' => 'Epipen en mochila',
            'observations' => 'Revisar etiquetas',
            'health_card_number' => 'AN1234567890',
            'has_medical_alerts' => true,
        ]);
});

it('permite consultar la hoja médica a admin, secretaría y responsable de una rama del evento registrando en activity_log', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Lobato->value, MemberRole::Ranger->value],
    ]);

    $this->actingAs($user)
        ->getJson(route('events.medical-sheet', $event))
        ->assertOk()
        ->assertJsonStructure(['attendees']);

    $this->assertDatabaseHas('activity_log', [
        'causer_id' => $user->id,
        'subject_id' => $event->id,
        'subject_type' => Event::class,
        'description' => 'Consulta en pantalla de la hoja médica de asistentes',
    ]);
})->with([
    'admin' => ['admin', null],
    'secretaría' => ['secretaria', null],
    'responsable con rama en el evento' => ['responsable', [MemberRole::Ranger->value]],
]);

it('bloquea con 403 la hoja médica a roles sin autorización RGPD y no registra consulta exitosa', function (string $role, ?array $branches, array $eventBranches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->camp()->create([
        'branches' => $eventBranches,
    ]);

    $this->actingAs($user)
        ->getJson(route('events.medical-sheet', $event))
        ->assertForbidden();

    $this->assertDatabaseMissing('activity_log', [
        'causer_id' => $user->id,
        'subject_id' => $event->id,
        'subject_type' => Event::class,
        'description' => 'Consulta en pantalla de la hoja médica de asistentes',
    ]);
})->with([
    'responsable de otra rama' => ['responsable', [MemberRole::Castor->value], [MemberRole::Pionero->value]],
    'responsable en evento de grupo sin ramas' => ['responsable', [MemberRole::Pionero->value], []],
    'tesorería' => ['tesoreria', null, [MemberRole::Pionero->value]],
    'intendencia' => ['intendencia', null, [MemberRole::Pionero->value]],
    'familia' => ['familia', null, [MemberRole::Pionero->value]],
]);

it('expone can.viewMedicalSheet en Events/Show únicamente a quien puede consultarla', function (string $role, ?array $branches, bool $expected) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Pionero->value],
    ]);

    $this->actingAs($user)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('can.viewMedicalSheet', $expected));
})->with([
    'admin' => ['admin', null, true],
    'secretaría' => ['secretaria', null, true],
    'responsable de la rama' => ['responsable', [MemberRole::Pionero->value], true],
    'responsable de otra rama' => ['responsable', [MemberRole::Lobato->value], false],
    'tesorería' => ['tesoreria', null, false],
    'intendencia' => ['intendencia', null, false],
]);

it('no vuelca datos médicos sensibles en el payload inicial de Events/Show', function () {
    $admin = userWithRole('admin');
    $event = Event::factory()->camp()->create([
        'branches' => [MemberRole::Pionero->value],
    ]);

    $member = Member::factory()->branch(MemberRole::Pionero)->create([
        'first_name' => 'Elena',
        'last_name' => 'Esteban',
    ]);
    HealthRecord::factory()->create([
        'member_id' => $member->id,
        'allergies' => 'ALERGIA_SECRETA_CACAHUETE',
        'intolerances' => 'INTOLERANCIA_SECRETA_GLUTEN',
        'medication' => 'MEDICACION_SECRETA_VENTOLIN',
        'observations' => 'OBSERVACION_SECRETA_ASMA',
        'health_card_number' => 'AN0000111122',
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $member->id,
        'enrolled' => true,
        'public_token' => Str::random(40),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('can.viewMedicalSheet', true)
            ->has('enrollments', 1)
            ->missing('enrollments.0.allergies')
            ->missing('enrollments.0.intolerances')
            ->missing('enrollments.0.medication')
            ->missing('enrollments.0.observations')
            ->missing('enrollments.0.health_card_number')
            ->missing('enrollments.0.health_record')
            ->missing('medicalSheet'));

    $content = $response->getContent();
    expect($content)
        ->not->toContain('ALERGIA_SECRETA_CACAHUETE')
        ->not->toContain('INTOLERANCIA_SECRETA_GLUTEN')
        ->not->toContain('MEDICACION_SECRETA_VENTOLIN')
        ->not->toContain('OBSERVACION_SECRETA_ASMA')
        ->not->toContain('AN0000111122');
});
