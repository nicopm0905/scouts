<?php

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Http\Requests\Events\DuplicateEventRequest;
use App\Models\Event;
use App\Services\Events\DuplicateEventAction;
use Illuminate\Http\RedirectResponse;

class EventDuplicateController extends Controller
{
    public function __invoke(
        DuplicateEventRequest $request,
        Event $event,
        DuplicateEventAction $duplicateEvent,
    ): RedirectResponse {
        $duplicated = $duplicateEvent->execute($event, $request->validated(), $request->user());

        return redirect()
            ->route('events.show', $duplicated)
            ->with('success', 'Evento duplicado correctamente.');
    }
}
