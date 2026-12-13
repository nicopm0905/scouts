<?php

namespace App\Http\Controllers\Events;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventMedicalSheetController extends Controller
{
    use AuthorizesRequests;

    /**
     * Hoja médica rápida en pantalla (móvil) con datos de salud y contacto
     * de emergencia de los asistentes inscritos al evento.
     */
    public function __invoke(Request $request, Event $event): JsonResponse
    {
        $this->authorize('view', $event);
        abort_unless(self::canAccess($request->user(), $event), 403);

        $attendees = $event->enrollments()
            ->where('enrolled', true)
            ->with(['member.healthRecord', 'member.families'])
            ->get()
            ->filter(fn (EventMember $enrollment) => $enrollment->member !== null)
            ->map(function (EventMember $enrollment) {
                $member = $enrollment->member;
                $families = $member->families ?? collect();
                $primaryFamily = $families->first(fn ($family) => filled($family->contact_phone))
                    ?? $families->first();
                $healthRecord = $member->healthRecord;

                $phone = filled($enrollment->contact_phone)
                    ? $enrollment->contact_phone
                    : (filled($primaryFamily?->contact_phone) ? $primaryFamily->contact_phone : ($member->phone ?: null));

                $familyName = filled($enrollment->family_name)
                    ? $enrollment->family_name
                    : ($primaryFamily?->name ?: null);

                $allergies = filled($healthRecord?->allergies) ? $healthRecord->allergies : null;
                $intolerances = filled($healthRecord?->intolerances) ? $healthRecord->intolerances : null;
                $medication = filled($healthRecord?->medication) ? $healthRecord->medication : null;
                $observations = filled($healthRecord?->observations) ? $healthRecord->observations : null;
                $healthCardNumber = filled($healthRecord?->health_card_number) ? $healthRecord->health_card_number : null;

                return [
                    'member_id' => $member->id,
                    'full_name' => $member->full_name,
                    'role_label' => $member->role?->label(),
                    'phone' => $phone,
                    'family_name' => $familyName,
                    'allergies' => $allergies,
                    'intolerances' => $intolerances,
                    'medication' => $medication,
                    'observations' => $observations,
                    'health_card_number' => $healthCardNumber,
                    'has_medical_alerts' => $allergies !== null || $intolerances !== null || $medication !== null,
                ];
            })
            ->sortBy('full_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        activity()
            ->causedBy($request->user())
            ->performedOn($event)
            ->log('Consulta en pantalla de la hoja médica de asistentes');

        return response()->json([
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
            ],
            'attendees' => $attendees,
        ]);
    }

    /**
     * Regla estricta RGPD Art. 9 para consultar datos médicos de asistentes:
     * solo quien tiene members.sensitive (admin/secretaría) o un responsable
     * con ámbito sobre alguna rama del evento (nunca tesorería, intendencia ni familia).
     */
    public static function canAccess(User $user, Event $event): bool
    {
        if (! $user->can('view', $event)) {
            return false;
        }

        if ($user->can('members.sensitive')) {
            return true;
        }

        if (! $user->hasRole(UserRole::Responsable->value)) {
            return false;
        }

        return (bool) array_intersect($event->branches ?? [], $user->branches ?? []);
    }
}
