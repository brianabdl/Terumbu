<?php

namespace App\Http\Requests\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTeamMemberRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(array_column(TeamRole::assignable(), 'value'))],
        ];
    }

    /**
     * A studio must always keep at least one owner (WSP-007).
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Team $team */
                $team = $this->route('team');
                /** @var User $member */
                $member = $this->route('user');

                $isOwner = $member->teamRole($team) === TeamRole::Owner;
                $ownerCount = $team->memberships()->where('role', TeamRole::Owner->value)->count();

                if ($isOwner && $ownerCount <= 1) {
                    $validator->errors()->add('role', 'Studio harus punya minimal satu pemilik.');
                }
            },
        ];
    }
}
