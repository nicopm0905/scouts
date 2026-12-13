<?php

namespace App\Http\Controllers\Members;

use App\Enums\MemberRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Members\PromoteBranchRequest;
use App\Models\Member;
use App\Services\Members\BranchPromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BranchPromotionController extends Controller
{
    public function __construct(private readonly BranchPromotionService $promotionService) {}

    public function index(Request $request): Response
    {
        Gate::authorize('promote', Member::class);

        $defaultYear = $this->promotionService->defaultCourseYear();
        $courseYear = (int) $request->integer('year', $defaultYear);

        if ($courseYear < 2000 || $courseYear > 2100) {
            $courseYear = $defaultYear;
        }

        $sectionAges = collect(config('group.sections', []))->pluck('ages', 'key');

        $branches = collect(MemberRole::branches())->map(fn (MemberRole $branch) => [
            'value' => $branch->value,
            'label' => $branch->label(),
            'ages' => $sectionAges->get($branch->value, ''),
        ])->values()->all();

        $availableYears = range($defaultYear - 1, $defaultYear + 1);

        if (! in_array($courseYear, $availableYears, true)) {
            $availableYears[] = $courseYear;
            sort($availableYears);
        }

        return Inertia::render('Members/Promote', [
            'courseYear' => $courseYear,
            'courseLabel' => sprintf('%d/%d', $courseYear, $courseYear + 1),
            'availableYears' => array_map(fn (int $year) => [
                'value' => $year,
                'label' => sprintf('Curso %d/%d', $year, $year + 1),
            ], $availableYears),
            'proposals' => $this->promotionService->propose($courseYear)->all(),
            'branches' => $branches,
        ]);
    }

    public function store(PromoteBranchRequest $request): RedirectResponse
    {
        $updated = $this->promotionService->apply(
            $request->validated('promotions'),
            $request->user(),
        );

        $message = $updated === 1
            ? 'Paso de rama aplicado: 1 scout actualizado.'
            : "Paso de rama aplicado: {$updated} scouts actualizados.";

        return redirect()->route('members.index')->with('success', $message);
    }
}
