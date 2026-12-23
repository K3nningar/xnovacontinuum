<?php

namespace App\Services;

class StellarEnvironment
{
    /** Return the deterministic star type generated for a system. */
    public function starType(int $universeId, int $galaxy, int $system): string
    {
        $roll = $this->roll($universeId, $galaxy, $system, 1, 'star', 100);

        return match (true) {
            $roll < 2 => 'black_hole',
            $roll < 5 => 'neutron_star',
            $roll < 13 => 'white_dwarf',
            $roll < 25 => 'blue_giant',
            $roll < 40 => 'red_giant',
            $roll < 70 => 'red_dwarf',
            default => 'yellow_dwarf',
        };
    }

    /** Return the configured solar-satellite yield multiplier for an orbital position and star type. */
    public function satelliteMultiplier(int $position, string $starType): float
    {
        return (float) (config("stellar-energy.multipliers.{$position}.{$starType}") ?? 1.0);
    }

    /** Estimate surface temperature from relative stellar flux using a 40 °C reference at position 8 around a yellow dwarf. */
    public function maximumTemperature(int $universeId, int $galaxy, int $system, int $position): int
    {
        $multiplier = $this->satelliteMultiplier($position, $this->starType($universeId, $galaxy, $system));

        return $this->temperatureForMultiplier($multiplier);
    }

    /** Convert relative stellar flux to a surface temperature in Celsius. */
    public function temperatureForMultiplier(float $multiplier): int
    {
        $referenceKelvin = (float) config('stellar-energy.reference_temperature_kelvin', 288.15);

        return (int) round($referenceKelvin * ($multiplier ** 0.25) - 273.15);
    }

    /** Return the temperature and stellar multiplier used by energy calculations for a planet. */
    public function forPlanet(int $universeId, int $galaxy, int $system, int $position): array
    {
        $starType = $this->starType($universeId, $galaxy, $system);

        return [
            'starType' => $starType,
            'satelliteMultiplier' => $this->satelliteMultiplier($position, $starType),
            'maxTemperature' => $this->maximumTemperature($universeId, $galaxy, $system, $position),
        ];
    }

    private function roll(int $universeId, int $galaxy, int $system, int $position, string $purpose, int $maximum): int
    {
        return (int) (hexdec(substr(hash('sha256', "galaxy-v1:{$universeId}:{$galaxy}:{$system}:{$position}:{$purpose}"), 0, 7)) % $maximum);
    }
}
