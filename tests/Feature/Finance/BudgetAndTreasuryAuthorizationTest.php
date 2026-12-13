<?php

use App\Enums\BudgetStatus;
use App\Enums\EventType;
use App\Enums\MemberRole;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Event;

it('bloquea el panel de tesorería a roles sin permiso financiero', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);

    $this->actingAs($user)->get(route('finance.dashboard'))->assertForbidden();
})->with([
    'secretaría' => ['secretaria', null],
    'intendencia' => ['intendencia', null],
    'responsable' => ['responsable', [MemberRole::Lobato->value]],
    'familia' => ['familia', null],
]);

it('permite el panel de tesorería a tesorería y coordinación', function (string $role) {
    $user = userWithRole($role);

    $this->actingAs($user)->get(route('finance.dashboard'))->assertOk();
})->with(['tesoreria', 'admin']);

it('bloquea todas las acciones de presupuestos a roles sin permiso', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $event = Event::factory()->create(['type' => EventType::Acampada]);
    $budget = Budget::create([
        'name' => 'Presupuesto Acampada',
        'event_id' => $event->id,
        'status' => BudgetStatus::Draft->value,
    ]);
    $item = BudgetItem::create([
        'budget_id' => $budget->id,
        'description' => 'Autobús',
        'type' => 'expense',
        'amount' => 300,
    ]);

    $this->actingAs($user)->get(route('budgets.show', $budget))->assertForbidden();
    $this->actingAs($user)->post(route('budgets.store'), ['event_id' => $event->id])->assertForbidden();
    $this->actingAs($user)->put(route('budgets.update', $budget), ['status' => BudgetStatus::Active->value])->assertForbidden();
    $this->actingAs($user)->post(route('budgets.items.store', $budget), [
        'description' => 'Comida',
        'type' => 'expense',
        'amount' => 120,
    ])->assertForbidden();
    $this->actingAs($user)->put(route('budgets.items.update', $item), [
        'description' => 'Autobús hackeado',
        'amount' => 999,
    ])->assertForbidden();
    $this->actingAs($user)->delete(route('budgets.items.destroy', $item))->assertForbidden();
})->with([
    'secretaría' => ['secretaria', null],
    'intendencia' => ['intendencia', null],
    'responsable' => ['responsable', [MemberRole::Lobato->value]],
    'familia' => ['familia', null],
]);

it('permite a tesorería crear, ver, editar y borrar partidas de presupuestos', function () {
    $user = userWithRole('tesoreria');
    $event = Event::factory()->create(['type' => EventType::Acampada]);

    $this->actingAs($user)
        ->post(route('budgets.store'), ['event_id' => $event->id])
        ->assertRedirect();

    $budget = Budget::where('event_id', $event->id)->firstOrFail();

    $this->actingAs($user)->get(route('budgets.show', $budget))->assertOk();
    $this->actingAs($user)->put(route('budgets.update', $budget), ['status' => BudgetStatus::Active->value])->assertRedirect();

    $this->actingAs($user)->post(route('budgets.items.store', $budget), [
        'description' => 'Comida',
        'type' => 'expense',
        'amount' => 150,
    ])->assertRedirect();

    $item = $budget->items()->firstOrFail();

    $this->actingAs($user)->put(route('budgets.items.update', $item), [
        'description' => 'Comida y cena',
        'amount' => 180,
    ])->assertRedirect();

    $this->actingAs($user)->delete(route('budgets.items.destroy', $item))->assertRedirect();

    $this->assertDatabaseMissing('budget_items', ['id' => $item->id]);
});
