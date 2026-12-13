<?php

use App\Enums\BudgetStatus;
use App\Enums\EventType;
use App\Enums\MemberRole;
use App\Models\Activity;
use App\Models\Budget;
use App\Models\Charge;
use App\Models\Event;
use App\Models\EventChecklistItem;
use App\Models\EventMember;
use App\Models\Invoice;
use App\Models\Member;
use Illuminate\Support\Str;

it('permite duplicar un evento a admin, secretaria y responsable de una rama del evento', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->create([
        'title' => 'Acampada de primavera 2025',
        'type' => EventType::Acampada,
        'branches' => [MemberRole::Lobato->value, MemberRole::Ranger->value],
    ]);

    $newStart = now()->addMonths(2)->startOfHour();
    $newEnd = $newStart->copy()->addDays(2);

    $response = $this->actingAs($user)->post(route('events.duplicate', $event), [
        'title' => 'Acampada de primavera 2026',
        'start_at' => $newStart->toDateTimeString(),
        'end_at' => $newEnd->toDateTimeString(),
    ]);

    $duplicated = Event::where('title', 'Acampada de primavera 2026')->first();

    expect($duplicated)->not->toBeNull()
        ->and($duplicated->id)->not->toBe($event->id)
        ->and($duplicated->created_by)->toBe($user->id)
        ->and($duplicated->start_at->toDateTimeString())->toBe($newStart->toDateTimeString())
        ->and($duplicated->end_at->toDateTimeString())->toBe($newEnd->toDateTimeString());

    $response->assertRedirect(route('events.show', $duplicated))
        ->assertSessionHas('success', 'Evento duplicado correctamente.');
})->with([
    'admin' => ['admin', null],
    'secretaria' => ['secretaria', null],
    'responsable de rama coincidente' => ['responsable', [MemberRole::Lobato->value]],
]);

it('copia datos MSC, checklist reseteada, actividades y presupuesto en borrador sin facturas', function () {
    $user = userWithRole('secretaria');
    $coordinator = userWithRole('responsable', [MemberRole::Pionero->value]);
    $assignee = userWithRole('responsable', [MemberRole::Pionero->value]);

    $event = Event::factory()->create([
        'title' => 'Campamento de verano 2025',
        'type' => EventType::Campamento,
        'description' => 'Campamento anual en la sierra.',
        'branches' => [MemberRole::Pionero->value, MemberRole::Ruta->value],
        'location' => 'Albergue Los Pinos',
        'location_city' => 'Cazorla',
        'theme_description' => 'Expedición a las estrellas',
        'coordinator_id' => $coordinator->id,
        'has_eucharist' => true,
        'has_hike' => true,
        'drive_folder_id' => 'drive-folder-original-123',
    ]);

    EventChecklistItem::create([
        'event_id' => $event->id,
        'label' => 'Permiso de la Junta',
        'done' => true,
        'assigned_to' => $assignee->id,
        'due_at' => now()->subMonth(),
        'drive_file_id' => 'drive-file-check-1',
        'notes' => 'Tramitar con 30 días de antelación',
        'position' => 1,
    ]);
    EventChecklistItem::create([
        'event_id' => $event->id,
        'label' => 'Reservar autobús',
        'done' => true,
        'assigned_to' => $assignee->id,
        'due_at' => now()->subWeeks(2),
        'notes' => null,
        'position' => 2,
    ]);

    $activities = Activity::factory()->count(2)->create();
    $event->activities()->attach($activities->pluck('id'));

    $budget = Budget::create([
        'name' => 'Presupuesto: Campamento de verano 2025',
        'description' => 'Estimación del curso anterior',
        'event_id' => $event->id,
        'status' => BudgetStatus::Finished,
    ]);

    $incomeItem = $budget->items()->create([
        'description' => 'Cuotas de participantes',
        'type' => 'income',
        'amount' => 1800.00,
    ]);
    $expenseItem = $budget->items()->create([
        'description' => 'Alquiler de autobús',
        'type' => 'expense',
        'amount' => 950.50,
    ]);

    // Factura asociada a una partida del presupuesto original: NO debe copiarse.
    Invoice::factory()->create([
        'budget_item_id' => $expenseItem->id,
        'amount' => 950.50,
    ]);

    $newStart = now()->addMonths(4)->startOfHour();
    $newEnd = $newStart->copy()->addDays(10);

    $this->actingAs($user)->post(route('events.duplicate', $event), [
        'title' => 'Campamento de verano 2026',
        'start_at' => $newStart->toDateTimeString(),
        'end_at' => $newEnd->toDateTimeString(),
    ])->assertRedirect();

    $duplicated = Event::where('title', 'Campamento de verano 2026')
        ->with(['checklistItems', 'activities', 'budget.items.invoices'])
        ->firstOrFail();

    expect($duplicated->type)->toBe(EventType::Campamento)
        ->and($duplicated->description)->toBe('Campamento anual en la sierra.')
        ->and($duplicated->branches)->toBe([MemberRole::Pionero->value, MemberRole::Ruta->value])
        ->and($duplicated->location)->toBe('Albergue Los Pinos')
        ->and($duplicated->location_city)->toBe('Cazorla')
        ->and($duplicated->theme_description)->toBe('Expedición a las estrellas')
        ->and($duplicated->coordinator_id)->toBe($coordinator->id)
        ->and($duplicated->has_eucharist)->toBeTrue()
        ->and($duplicated->has_hike)->toBeTrue()
        ->and($duplicated->drive_folder_id)->toBeNull();

    // Checklist copiada y reseteada
    $items = $duplicated->checklistItems->sortBy('position')->values();
    expect($items)->toHaveCount(2)
        ->and($items[0]->label)->toBe('Permiso de la Junta')
        ->and($items[0]->notes)->toBe('Tramitar con 30 días de antelación')
        ->and($items[0]->position)->toBe(1)
        ->and($items[0]->done)->toBeFalse()
        ->and($items[0]->assigned_to)->toBeNull()
        ->and($items[0]->due_at)->toBeNull()
        ->and($items[0]->drive_file_id)->toBeNull()
        ->and($items[1]->label)->toBe('Reservar autobús')
        ->and($items[1]->done)->toBeFalse()
        ->and($items[1]->assigned_to)->toBeNull()
        ->and($items[1]->due_at)->toBeNull();

    // Actividades vinculadas
    expect($duplicated->activities->pluck('id')->sort()->values()->all())
        ->toBe($activities->pluck('id')->sort()->values()->all());

    // Presupuesto en draft con partidas copiadas y sin facturas
    expect($duplicated->budget)->not->toBeNull()
        ->and($duplicated->budget->id)->not->toBe($budget->id)
        ->and($duplicated->budget->status)->toBe(BudgetStatus::Draft)
        ->and($duplicated->budget->description)->toBe('Estimación del curso anterior')
        ->and($duplicated->budget->items)->toHaveCount(2);

    $copiedItems = $duplicated->budget->items->keyBy('description');
    expect((float) $copiedItems[$incomeItem->description]->amount)->toBe(1800.0)
        ->and($copiedItems[$incomeItem->description]->type)->toBe('income')
        ->and((float) $copiedItems[$expenseItem->description]->amount)->toBe(950.5)
        ->and($copiedItems[$expenseItem->description]->type)->toBe('expense')
        ->and($copiedItems[$expenseItem->description]->invoices)->toHaveCount(0);

    // La factura sigue únicamente en el presupuesto original
    expect($expenseItem->fresh()->invoices)->toHaveCount(1);
});

it('no copia inscripciones antiguas, firmas, autorizaciones, cobros ni drive_folder_id e inicializa limpio el censo actual', function () {
    $user = userWithRole('admin');

    $activeLobato = Member::factory()->branch(MemberRole::Lobato)->create();
    $newLobato = Member::factory()->branch(MemberRole::Lobato)->create();
    $inactiveLobato = Member::factory()->branch(MemberRole::Lobato)->inactive()->create();
    $exceptionalPionero = Member::factory()->branch(MemberRole::Pionero)->create();

    $event = Event::factory()->create([
        'title' => 'Salida de lobatos 2025',
        'type' => EventType::Salida,
        'branches' => [MemberRole::Lobato->value],
        'drive_folder_id' => 'drive-folder-old',
    ]);

    $oldToken = Str::random(48);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $activeLobato->id,
        'enrolled' => true,
        'public_token' => $oldToken,
        'confirmed_at' => now()->subYear(),
        'authorization_file_id' => 'drive-auth-123',
        'signature_data' => 'data:image/png;base64,fake-signature',
        'medical_consent' => true,
        'image_consent' => true,
        'notes' => 'Alergia leve',
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $inactiveLobato->id,
        'enrolled' => true,
        'public_token' => Str::random(48),
        'confirmed_at' => now()->subYear(),
    ]);
    EventMember::create([
        'event_id' => $event->id,
        'member_id' => $exceptionalPionero->id,
        'enrolled' => true,
        'public_token' => Str::random(48),
    ]);

    Charge::factory()->create([
        'event_id' => $event->id,
        'title' => 'Cuota salida 2025',
        'amount' => 25,
    ]);

    $this->actingAs($user)->post(route('events.duplicate', $event), [
        'title' => 'Salida de lobatos 2026',
        'start_at' => now()->addMonth()->toDateTimeString(),
        'end_at' => now()->addMonth()->addDay()->toDateTimeString(),
    ])->assertRedirect();

    $duplicated = Event::where('title', 'Salida de lobatos 2026')
        ->with(['enrollments', 'charges', 'budget'])
        ->firstOrFail();

    expect($duplicated->drive_folder_id)->toBeNull()
        ->and($duplicated->charges)->toHaveCount(0)
        ->and($duplicated->budget)->toBeNull();

    // Solo miembros activos del censo actual de la rama, todos en estado pendiente y sin datos antiguos.
    $enrolledMemberIds = $duplicated->enrollments->pluck('member_id')->sort()->values()->all();
    expect($enrolledMemberIds)->toBe(collect([$activeLobato->id, $newLobato->id])->sort()->values()->all());

    foreach ($duplicated->enrollments as $enrollment) {
        expect($enrollment->enrolled)->toBeFalse()
            ->and($enrollment->confirmed_at)->toBeNull()
            ->and($enrollment->authorization_file_id)->toBeNull()
            ->and($enrollment->signature_data)->toBeNull()
            ->and($enrollment->notes)->toBeNull()
            ->and($enrollment->public_token)->not->toBe($oldToken);
    }
});

it('no genera inscripciones al duplicar un evento que no requiere inscripción', function () {
    $user = userWithRole('secretaria');
    Member::factory()->branch(MemberRole::Lobato)->count(2)->create();

    $event = Event::factory()->create([
        'title' => 'Reunión de inicio 2025',
        'type' => EventType::Reunion,
        'branches' => [MemberRole::Lobato->value],
    ]);

    $this->actingAs($user)->post(route('events.duplicate', $event), [
        'title' => 'Reunión de inicio 2026',
        'start_at' => now()->addWeek()->toDateTimeString(),
        'end_at' => null,
    ])->assertRedirect();

    $duplicated = Event::where('title', 'Reunión de inicio 2026')->firstOrFail();

    expect($duplicated->end_at)->toBeNull()
        ->and($duplicated->enrollments()->count())->toBe(0);
});

it('valida título obligatorio, fecha de inicio obligatoria y fecha de fin posterior o igual al inicio', function () {
    $user = userWithRole('secretaria');
    $event = Event::factory()->create(['type' => EventType::Salida, 'branches' => [MemberRole::Lobato->value]]);

    $this->actingAs($user)
        ->post(route('events.duplicate', $event), [
            'title' => '',
            'start_at' => '',
        ])
        ->assertSessionHasErrors(['title', 'start_at']);

    $start = now()->addWeeks(2);
    $this->actingAs($user)
        ->post(route('events.duplicate', $event), [
            'title' => 'Salida con fecha inválida',
            'start_at' => $start->toDateTimeString(),
            'end_at' => $start->copy()->subHour()->toDateTimeString(),
        ])
        ->assertSessionHasErrors(['end_at']);

    expect(Event::where('title', 'Salida con fecha inválida')->exists())->toBeFalse();

    // end_at igual a start_at sí es válido
    $this->actingAs($user)
        ->post(route('events.duplicate', $event), [
            'title' => 'Salida mismo día',
            'start_at' => $start->toDateTimeString(),
            'end_at' => $start->toDateTimeString(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
});

it('deniega con 403 a responsable de otra rama, tesoreria, intendencia y familia', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->create([
        'title' => 'Campamento pioneros',
        'type' => EventType::Campamento,
        'branches' => [MemberRole::Pionero->value],
    ]);

    $this->actingAs($user)
        ->post(route('events.duplicate', $event), [
            'title' => 'Copia no autorizada',
            'start_at' => now()->addMonth()->toDateTimeString(),
        ])
        ->assertForbidden();

    expect(Event::where('title', 'Copia no autorizada')->exists())->toBeFalse();
})->with([
    'responsable de otra rama' => ['responsable', [MemberRole::Lobato->value]],
    'tesoreria' => ['tesoreria', null],
    'intendencia' => ['intendencia', null],
    'familia' => ['familia', null],
]);

it('deniega con 403 a un responsable al intentar duplicar un evento de grupo sin ramas', function () {
    $user = userWithRole('responsable', [MemberRole::Lobato->value]);
    $event = Event::factory()->create([
        'title' => 'Asamblea de grupo',
        'type' => EventType::Asamblea,
        'branches' => [],
    ]);

    $this->actingAs($user)
        ->post(route('events.duplicate', $event), [
            'title' => 'Asamblea de grupo 2026',
            'start_at' => now()->addMonth()->toDateTimeString(),
        ])
        ->assertForbidden();
});
