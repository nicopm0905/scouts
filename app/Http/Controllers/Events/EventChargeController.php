<?php

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Http\Requests\Events\StoreChargeFromEventRequest;
use App\Models\Event;
use App\Services\Finance\ChargeAssignmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

/** Crea un cobro ligado a un evento y lo reparte entre los miembros inscritos. */
class EventChargeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private ChargeAssignmentService $chargeAssignment) {}

    public function store(StoreChargeFromEventRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($request->user()->can('charges.manage'), 403);

        $enrolledMembers = $event->members()
            ->wherePivot('enrolled', true)
            ->get();

        $this->chargeAssignment->create([
            ...$request->validated(),
            'event_id' => $event->id,
            'target_branches' => $event->branches,
            'sibling_discount_applies' => $request->boolean('sibling_discount_applies', false),
        ], $request->user(), $enrolledMembers);

        return back()->with('success', 'Cobro creado y repartido entre los inscritos.');
    }
}
