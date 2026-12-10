<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.0-alpha
 * Revision : 34ddc84
 * Description : Validates SimulateCombatRequest request data.
 */

namespace App\Http\Requests;

use App\Services\GameModules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SimulateCombatRequest extends FormRequest
{
    /**
     * Allows any caller admitted by the route to submit a simulation; this request adds no user-specific policy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Defines allowlisted fleet codes, bounded side technologies and optional custom unit profiles.
     *
     * Attacker fleet codes are restricted to ships; defender codes may include all configured unit types.
     * A custom profile's three stats become required when that custom unit is used by either side.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $availableUnits = collect(config('combat.units'))
            ->filter(fn (array $unit, int $code): bool => app(GameModules::class)->elementEnabled($code, $this->user()?->universe_id));
        $unitCodes = $availableUnits->keys()->implode(',');
        $shipCodes = $availableUnits
            ->filter(fn (array $unit): bool => $unit['type'] === 'ships')
            ->keys()->implode(',');

        $rules = [
            'attacker' => ['required', 'array:fleet,technologies'],
            'attacker.fleet' => ['required', 'array:'.$shipCodes],
            'attacker.fleet.*' => ['required', 'integer', 'between:0,'.config('combat.max_units_per_side')],
            'attacker.technologies' => ['required', 'array:weapons,shields,armour'],
            'attacker.technologies.weapons' => ['required', 'integer', 'between:0,100'],
            'attacker.technologies.shields' => ['required', 'integer', 'between:0,100'],
            'attacker.technologies.armour' => ['required', 'integer', 'between:0,100'],
            'defender' => ['required', 'array:fleet,technologies'],
            'defender.fleet' => ['required', 'array:'.$unitCodes],
            'defender.fleet.*' => ['required', 'integer', 'between:0,'.config('combat.max_units_per_side')],
            'defender.technologies' => ['required', 'array:weapons,shields,armour'],
            'defender.technologies.weapons' => ['required', 'integer', 'between:0,100'],
            'defender.technologies.shields' => ['required', 'integer', 'between:0,100'],
            'defender.technologies.armour' => ['required', 'integer', 'between:0,100'],
            'seed' => ['nullable', 'integer', 'between:0,2147483647'],
        ];

        $specialCodes = $availableUnits
            ->filter(fn (array $unit): bool => $unit['custom_profile'] ?? false)
            ->keys();
        $rules['special_profiles'] = ['sometimes', 'array:'.$specialCodes->implode(',')];

        foreach ($specialCodes as $code) {
            $attackerCount = $this->input("attacker.fleet.$code");
            $defenderCount = $this->input("defender.fleet.$code");
            $used = (is_numeric($attackerCount) && $attackerCount > 0)
                || (is_numeric($defenderCount) && $defenderCount > 0);
            $rules["special_profiles.$code"] = ['sometimes', 'array:attack,shield,hull'];
            foreach (['attack', 'shield', 'hull'] as $stat) {
                $minimum = $stat === 'hull' ? 1 : 0;
                $rules["special_profiles.$code.$stat"] = [$used ? 'required' : 'nullable', 'integer', "between:$minimum,1000000000"];
            }
        }

        return $rules;
    }

    /**
     * Adds cross-field validation requiring each side to field at least one unit and stay within the total cap.
     *
     * Totals are checked only after that side's individual fleet fields pass validation, avoiding misleading
     * aggregate errors for malformed fleet input.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (['attacker', 'defender'] as $side) {
                    $hasFleetErrors = collect($validator->errors()->keys())
                        ->contains(fn (string $key): bool => $key === "$side.fleet" || str_starts_with($key, "$side.fleet."));

                    if ($hasFleetErrors) {
                        continue;
                    }

                    $fleet = $this->input("$side.fleet", []);
                    $total = array_sum(array_map('intval', $fleet));

                    if ($total === 0) {
                        $validator->errors()->add("$side.fleet", 'Chaque camp doit engager au moins une unité.');
                    } elseif ($total > config('combat.max_units_per_side')) {
                        $validator->errors()->add(
                            "$side.fleet",
                            'Chaque camp peut engager au maximum '.config('combat.max_units_per_side').' unités.',
                        );
                    }
                }
            },
        ];
    }

    /**
     * Supplies localized validation feedback for common fleet and seed constraint failures.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attacker.fleet.required' => 'Définissez la flotte de l’attaquant.',
            'attacker.fleet.array' => 'La flotte de l’attaquant contient une unité non prise en charge.',
            'attacker.fleet.*.integer' => 'Les effectifs de l’attaquant doivent être des nombres entiers.',
            'attacker.fleet.*.between' => 'Les effectifs de l’attaquant doivent être compris entre 0 et '.config('combat.max_units_per_side').'.',
            'defender.fleet.required' => 'Définissez la flotte du défenseur.',
            'defender.fleet.array' => 'La flotte du défenseur contient une unité non prise en charge.',
            'defender.fleet.*.integer' => 'Les effectifs du défenseur doivent être des nombres entiers.',
            'defender.fleet.*.between' => 'Les effectifs du défenseur doivent être compris entre 0 et '.config('combat.max_units_per_side').'.',
            'seed.integer' => 'La graine doit être un nombre entier.',
            'seed.between' => 'La graine doit être comprise entre 0 et 2 147 483 647.',
        ];
    }
}
