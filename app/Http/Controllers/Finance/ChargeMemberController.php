<?php

namespace App\Http\Controllers\Finance;

use App\Enums\ChargeStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\MarkChargeMemberPaidRequest;
use App\Models\Charge;
use App\Models\ChargeMember;
use App\Models\Member;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ChargeMemberController extends Controller
{
    use AuthorizesRequests;

    public function markPaid(MarkChargeMemberPaidRequest $request, ChargeMember $chargeMember): RedirectResponse
    {
        $chargeMember->update([
            'notes' => $request->input('notes', $chargeMember->notes),
        ]);
        $chargeMember->markPaid(PaymentMethod::from($request->validated('payment_method')));

        return back()->with('success', 'Pago registrado.');
    }

    /** Genera y devuelve en PDF el recibo de un pago ya registrado. */
    public function receipt(ChargeMember $chargeMember): HttpResponse
    {
        $chargeMember->loadMissing(['charge', 'member.families']);

        $this->authorize('view', $chargeMember->charge);

        abort_unless(
            $chargeMember->status === ChargeStatus::Paid,
            422,
            'Solo se puede emitir recibo de pagos ya registrados.'
        );

        $group = [
            'name' => Setting::get('finance.group_name') ?: config('group.name'),
            'short_name' => config('group.short_name'),
            'federation' => config('group.federation'),
            'tax_id' => Setting::get('finance.group_tax_id'),
            'address' => Setting::get('finance.group_address') ?: config('group.contact.address'),
            'postal_code' => Setting::get('finance.group_postal_code') ?: config('group.contact.postal_code'),
            'city' => Setting::get('finance.group_city') ?: config('group.contact.locality'),
            'email' => Setting::get('finance.group_email') ?: config('group.contact.email'),
            'phone' => Setting::get('finance.group_phone') ?: config('group.contact.phone'),
        ];

        $receiptNumber = sprintf(
            'REC-%s-%05d',
            ($chargeMember->paid_at ?? now())->format('Y'),
            $chargeMember->id
        );

        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'assignment' => $chargeMember,
            'charge' => $chargeMember->charge,
            'member' => $chargeMember->member,
            'group' => $group,
            'receiptNumber' => $receiptNumber,
        ])->setPaper('a4', 'portrait');

        $slug = Str::slug($chargeMember->member->full_name);

        return $pdf->stream("recibo-{$chargeMember->id}-{$slug}.pdf");
    }

    /** Historial de cobros de un miembro concreto (para la vista de control). */
    public function history(Request $request, Member $member): Response
    {
        $this->authorize('viewAny', Charge::class);

        // El miembro debe ser visible para el usuario (roles globales ven todo;
        // el resto solo miembros de sus ramas).
        $user = $request->user();
        abort_unless(
            $user->canSeeAllBranches() || Member::visibleTo($user)->whereKey($member->id)->exists(),
            403
        );

        $assignments = ChargeMember::query()
            ->with('charge')
            ->where('member_id', $member->id)
            ->get()
            ->sortByDesc(fn ($a) => $a->charge->due_date)
            ->values();

        return Inertia::render('Charges/MemberHistory', [
            'member' => [
                'id' => $member->id,
                'name' => $member->full_name,
                'branch' => $member->role->label(),
            ],
            'history' => $assignments->map(fn ($a) => [
                'charge_id' => $a->charge->id,
                'title' => $a->charge->title,
                'type_label' => $a->charge->type->label(),
                'due_date' => $a->charge->due_date?->toDateString(),
                'amount' => (float) $a->amount,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'status_color' => $a->status->badgeColor(),
                'paid_at' => $a->paid_at?->toDateString(),
            ]),
        ]);
    }
}
