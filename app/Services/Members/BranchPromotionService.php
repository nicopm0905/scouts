<?php

namespace App\Services\Members;

use App\Enums\MemberRole;
use App\Models\Member;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Calcula y aplica el paso de rama masivo por edad al inicio de curso.
 *
 * Rangos MSC / grupo (config/group.php):
 *   Castor 6-8 · Lobato 8-11 · Ranger 11-14 · Pionero 14-17 · Ruta 17-21.
 * Nunca incluye responsables ni propone pasar automáticamente a `responsable`.
 */
class BranchPromotionService
{
    /**
     * Devuelve la rama educativa correspondiente a una edad, o null si queda fuera del rango 6-21.
     */
    public function branchForAge(int $age): ?MemberRole
    {
        return match (true) {
            $age >= 6 && $age < 8 => MemberRole::Castor,
            $age >= 8 && $age < 11 => MemberRole::Lobato,
            $age >= 11 && $age < 14 => MemberRole::Ranger,
            $age >= 14 && $age < 17 => MemberRole::Pionero,
            $age >= 17 && $age <= 21 => MemberRole::Ruta,
            default => null,
        };
    }

    /**
     * Año de inicio de curso por defecto (ej. desde junio se prepara el curso del año actual).
     */
    public function defaultCourseYear(?CarbonInterface $now = null): int
    {
        $now = $now ? Carbon::instance($now) : Carbon::now();

        return $now->month >= 6 ? $now->year : $now->year - 1;
    }

    /**
     * Resuelve la fecha de referencia para el cálculo de edad.
     * Si se pasa un año de inicio de curso (int), se usa el 31 de diciembre de ese año
     * (criterio de promoción escolar/MSC por año de nacimiento).
     */
    public function referenceDate(int|CarbonInterface|null $courseYearOrDate = null): Carbon
    {
        if ($courseYearOrDate instanceof CarbonInterface) {
            return Carbon::instance($courseYearOrDate)->startOfDay();
        }

        $year = $courseYearOrDate ?? $this->defaultCourseYear();

        return Carbon::create($year, 12, 31)->startOfDay();
    }

    /**
     * Calcula la edad cumplida en la fecha de referencia.
     */
    public function ageAtReference(CarbonInterface $birthDate, CarbonInterface $referenceDate): int
    {
        return (int) floor(
            $birthDate->copy()->startOfDay()->diffInYears($referenceDate->copy()->startOfDay(), false)
        );
    }

    /**
     * Genera propuestas de paso de rama solo para educandos activos cuya sección cambia.
     *
     * @param  iterable<int, Member>|null  $members
     * @return Collection<int, array{
     *     member_id: int,
     *     full_name: string,
     *     birth_date: string,
     *     age: int,
     *     from_branch: string,
     *     from_label: string,
     *     to_branch: string,
     *     to_label: string,
     * }>
     */
    public function propose(int|CarbonInterface|null $courseYearOrDate = null, ?iterable $members = null): Collection
    {
        $reference = $this->referenceDate($courseYearOrDate);

        $candidates = $members !== null
            ? collect($members)
            : Member::query()
                ->active()
                ->where('role', '!=', MemberRole::Responsable->value)
                ->whereNotNull('birth_date')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

        $branchOrder = array_flip(array_map(fn (MemberRole $b) => $b->value, MemberRole::branches()));

        return $candidates
            ->filter(fn (Member $member) => $member->active && ! $member->isLeader() && $member->birth_date !== null)
            ->map(function (Member $member) use ($reference) {
                $age = $this->ageAtReference($member->birth_date, $reference);
                $target = $this->branchForAge($age);

                if ($target === null || $target === $member->role) {
                    return null;
                }

                return [
                    'member_id' => $member->id,
                    'full_name' => $member->full_name,
                    'birth_date' => $member->birth_date->format('d/m/Y'),
                    'age' => $age,
                    'from_branch' => $member->role->value,
                    'from_label' => $member->role->label(),
                    'to_branch' => $target->value,
                    'to_label' => $target->label(),
                ];
            })
            ->filter()
            ->sortBy(fn (array $proposal) => sprintf(
                '%02d-%s',
                $branchOrder[$proposal['from_branch']] ?? 99,
                mb_strtolower($proposal['full_name'])
            ))
            ->values();
    }

    /**
     * Ejecuta los cambios de rama en una transacción atómica y registra cada paso en activity_log.
     *
     * @param  array<int, array{member_id: int, to_branch: string|MemberRole}>  $promotions
     */
    public function apply(array $promotions, User $actor): int
    {
        return DB::transaction(function () use ($promotions, $actor): int {
            $updated = 0;

            foreach ($promotions as $item) {
                $toBranch = $item['to_branch'] instanceof MemberRole
                    ? $item['to_branch']
                    : MemberRole::tryFrom((string) ($item['to_branch'] ?? ''));

                if ($toBranch === null || $toBranch === MemberRole::Responsable) {
                    throw new InvalidArgumentException('La rama de destino no es una rama educativa válida.');
                }

                $member = Member::query()->find($item['member_id'] ?? null);

                if ($member === null || ! $member->active || $member->isLeader()) {
                    throw new InvalidArgumentException('Solo se puede aplicar el paso de rama a educandos activos.');
                }

                if ($member->role === $toBranch) {
                    continue;
                }

                $fromBranch = $member->role;

                $member->disableLogging();
                $member->role = $toBranch;
                $member->save();
                $member->enableLogging();

                activity('member')
                    ->causedBy($actor)
                    ->performedOn($member)
                    ->withProperties([
                        'from_branch' => $fromBranch->value,
                        'to_branch' => $toBranch->value,
                        'from_label' => $fromBranch->label(),
                        'to_label' => $toBranch->label(),
                    ])
                    ->log("Paso de rama: {$fromBranch->label()} → {$toBranch->label()}");

                $updated++;
            }

            return $updated;
        });
    }
}
