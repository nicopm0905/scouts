<?php

use App\Enums\ChargeStatus;
use App\Enums\MemberRole;
use App\Enums\PaymentMethod;
use App\Models\Charge;
use App\Models\ChargeMember;
use App\Models\Family;
use App\Models\Member;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;

function createPaidChargeMember(array $chargeOverrides = [], array $assignmentOverrides = []): ChargeMember
{
    $charge = Charge::factory()->create(array_merge([
        'title' => 'Campamento de Primavera',
        'amount' => 45.50,
    ], $chargeOverrides));

    $member = Member::factory()->branch(MemberRole::Lobato)->create([
        'first_name' => 'Lucía',
        'last_name' => 'García',
    ]);

    return ChargeMember::create(array_merge([
        'charge_id' => $charge->id,
        'member_id' => $member->id,
        'amount' => 45.50,
        'status' => ChargeStatus::Paid,
        'paid_at' => Carbon::parse('2026-03-15 11:30:00'),
        'payment_method' => PaymentMethod::Efectivo,
    ], $assignmentOverrides));
}

it('tesorería y admin pueden descargar el recibo PDF de un cobro pagado con todos los datos', function (string $role) {
    $user = userWithRole($role);
    $assignment = createPaidChargeMember();

    $capturedData = null;
    View::composer('pdf.payment-receipt', function ($view) use (&$capturedData) {
        $capturedData = $view->getData();
    });

    $response = $this->actingAs($user)
        ->get(route('charges.members.receipt', $assignment));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF')
        ->and($capturedData)->not->toBeNull();

    $html = view('pdf.payment-receipt', $capturedData)->render();

    expect($html)
        ->toContain(config('group.name'))
        ->toContain('Lucía García')
        ->toContain('Campamento de Primavera')
        ->toContain('45,50 €')
        ->toContain('15/03/2026')
        ->toContain('Efectivo');
})->with(['tesoreria', 'admin']);

it('el recibo PDF incluye los ajustes fiscales de Setting si están configurados', function () {
    Setting::set('finance.group_tax_id', 'G11223344');

    $user = userWithRole('tesoreria');
    $assignment = createPaidChargeMember();

    $capturedData = null;
    View::composer('pdf.payment-receipt', function ($view) use (&$capturedData) {
        $capturedData = $view->getData();
    });

    $this->actingAs($user)
        ->get(route('charges.members.receipt', $assignment))
        ->assertOk();

    $html = view('pdf.payment-receipt', $capturedData)->render();

    expect($html)->toContain('G11223344');
});

it('devuelve 422 con mensaje claro en español si el cobro está pendiente o exento', function (ChargeStatus $status) {
    $user = userWithRole('tesoreria');
    $assignment = createPaidChargeMember([], [
        'status' => $status,
        'paid_at' => null,
        'payment_method' => null,
    ]);

    $this->actingAs($user)
        ->get(route('charges.members.receipt', $assignment))
        ->assertStatus(422);

    $this->actingAs($user)
        ->getJson(route('charges.members.receipt', $assignment))
        ->assertStatus(422)
        ->assertJsonPath('message', 'Solo se puede emitir recibo de pagos ya registrados.');
})->with([
    'pendiente' => [ChargeStatus::Pending],
    'exento' => [ChargeStatus::Exempt],
]);

it('roles sin permiso de tesorería reciben 403 al solicitar el recibo PDF', function (string $role, ?array $branches) {
    $user = userWithRole($role, $branches);
    $assignment = createPaidChargeMember();

    $this->actingAs($user)
        ->get(route('charges.members.receipt', $assignment))
        ->assertForbidden();
})->with([
    'secretaria' => ['secretaria', null],
    'intendencia' => ['intendencia', null],
    'responsable' => ['responsable', [MemberRole::Lobato->value]],
    'familia' => ['familia', null],
]);

it('el detalle del cobro expone teléfono de contacto y etiqueta del método de pago para WhatsApp', function () {
    $user = userWithRole('tesoreria');
    $charge = Charge::factory()->create(['title' => 'Salida de Otoño', 'amount' => 20]);

    $memberWithFamily = Member::factory()->branch(MemberRole::Lobato)->create(['phone' => '600000001']);
    $family = Family::factory()->create(['contact_phone' => '611222333']);
    $memberWithFamily->families()->attach($family->id, ['relationship' => 'hermano']);

    $memberDirectPhone = Member::factory()->branch(MemberRole::Pionero)->create(['phone' => '699888777']);

    ChargeMember::create([
        'charge_id' => $charge->id,
        'member_id' => $memberWithFamily->id,
        'amount' => 20,
        'status' => ChargeStatus::Paid,
        'paid_at' => Carbon::parse('2026-10-10 10:00:00'),
        'payment_method' => PaymentMethod::Efectivo,
    ]);

    ChargeMember::create([
        'charge_id' => $charge->id,
        'member_id' => $memberDirectPhone->id,
        'amount' => 20,
        'status' => ChargeStatus::Pending,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('charges.show', $charge))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Charges/Show')
            ->has('assignments', 2)
            ->where('assignments.0.phone', '611222333')
            ->where('assignments.0.payment_method_label', 'Efectivo')
            ->where('assignments.1.phone', '699888777')
            ->where('assignments.1.payment_method_label', null)
        );
});
