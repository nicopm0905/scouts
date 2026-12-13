<?php

namespace App\Services\Events;

use App\Enums\BudgetStatus;
use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Duplica un evento (salida, acampada, campamento o reunión) con nuevo título y fechas,
 * conservando su configuración MSC, checklist reseteada, actividades vinculadas y presupuesto
 * en borrador sin facturas, pero sin arrastrar inscripciones, autorizaciones, cobros ni carpeta de Drive.
 */
class DuplicateEventAction
{
    /**
     * @param  array{title: string, start_at: string, end_at?: ?string}  $data
     */
    public function execute(Event $source, array $data, User $actor): Event
    {
        return DB::transaction(function () use ($source, $data, $actor): Event {
            $duplicated = Event::create([
                'title' => $data['title'],
                'type' => $source->type,
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'] ?? null,
                'location' => $source->location,
                'location_city' => $source->location_city,
                'description' => $source->description,
                'branches' => $source->branches ?? [],
                'theme_description' => $source->theme_description,
                'coordinator_id' => $source->coordinator_id,
                'has_eucharist' => (bool) $source->has_eucharist,
                'has_hike' => (bool) $source->has_hike,
                'drive_folder_id' => null,
                'created_by' => $actor->id,
            ]);

            $this->copyChecklistItems($source, $duplicated);
            $this->copyActivities($source, $duplicated);
            $this->copyBudget($source, $duplicated);

            if ($duplicated->requiresEnrollment()) {
                $this->autoEnrollMembers($duplicated);
            }

            return $duplicated;
        });
    }

    private function copyChecklistItems(Event $source, Event $duplicated): void
    {
        $items = $source->checklistItems()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($items as $item) {
            $duplicated->checklistItems()->create([
                'label' => $item->label,
                'done' => false,
                'assigned_to' => null,
                'due_at' => null,
                'drive_file_id' => null,
                'notes' => $item->notes,
                'position' => $item->position,
            ]);
        }
    }

    private function copyActivities(Event $source, Event $duplicated): void
    {
        $activityIds = $source->activities()->pluck('activities.id')->all();

        if ($activityIds !== []) {
            $duplicated->activities()->sync($activityIds);
        }
    }

    private function copyBudget(Event $source, Event $duplicated): void
    {
        $sourceBudget = $source->budget()->with('items')->first();

        if (! $sourceBudget) {
            return;
        }

        $newBudget = $duplicated->budget()->create([
            'name' => 'Presupuesto: '.$duplicated->title,
            'description' => $sourceBudget->description,
            'status' => BudgetStatus::Draft,
        ]);

        foreach ($sourceBudget->items as $item) {
            $newBudget->items()->create([
                'description' => $item->description,
                'type' => $item->type,
                'amount' => $item->amount,
            ]);
        }
    }

    /**
     * Inicializa inscripciones limpias (pendientes, sin confirmaciones ni autorizaciones antiguas)
     * para los miembros activos del censo actual de las ramas del evento, igual que EventController::store.
     */
    private function autoEnrollMembers(Event $event): void
    {
        $branches = $event->branches ?? [];

        if (empty($branches)) {
            return;
        }

        $participants = Member::query()->active()->whereIn('role', $branches)->get();

        $leaders = Member::query()->active()
            ->where('role', MemberRole::Responsable->value)
            ->with('leaderProfile')
            ->get()
            ->filter(function (Member $member) use ($branches): bool {
                $assigned = $member->leaderProfile?->branches ?? [];

                return empty($assigned) || (bool) array_intersect($assigned, $branches);
            });

        foreach ($participants->merge($leaders) as $member) {
            EventMember::firstOrCreate(
                ['event_id' => $event->id, 'member_id' => $member->id],
                ['enrolled' => false, 'public_token' => Str::random(48)]
            );
        }
    }
}
