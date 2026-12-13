<?php

namespace App\Http\Requests\Members;

use App\Enums\MemberRole;
use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromoteBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('promote', Member::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $educationalBranches = array_map(
            fn (MemberRole $branch) => $branch->value,
            MemberRole::branches(),
        );

        return [
            'promotions' => ['required', 'array', 'min:1'],
            'promotions.*.member_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('members', 'id')
                    ->where('active', true)
                    ->whereNull('deleted_at')
                    ->whereNot('role', MemberRole::Responsable->value),
            ],
            'promotions.*.to_branch' => [
                'required',
                'string',
                Rule::in($educationalBranches),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'promotions.required' => 'Selecciona al menos un scout para aplicar el paso de rama.',
            'promotions.min' => 'Selecciona al menos un scout para aplicar el paso de rama.',
            'promotions.*.member_id.exists' => 'Uno de los miembros seleccionados no existe, está inactivo o es responsable.',
            'promotions.*.member_id.distinct' => 'Hay un miembro repetido en la solicitud de paso de rama.',
            'promotions.*.to_branch.in' => 'La rama de destino debe ser una sección educativa válida (no responsable).',
        ];
    }
}
