<?php

namespace Database\Factories;

use App\Enums\SymbolType;
use App\Models\Company;
use App\Models\Symbol;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Symbol>
 */
final class SymbolFactory extends Factory
{
    protected $model = Symbol::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'SYM' . fake()->unique()->numberBetween(int1: 1000, int2: 999999);

        return [
            'name'           => $name,
            'display_name'   => strtoupper($name),
            'type'           => SymbolType::Forex,
            'base_currency'  => 'EUR',
            'quote_currency' => 'USD',
            'logo_path'      => null,
            'is_active'      => true,
        ];
    }

    /**
     * Attach a specification for every company that already exists.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Symbol $symbol): void {

            $specification = self::specificationFor(symbol: $symbol);

            Company::query()->each(
                callback: static fn(Company $company) => $company->symbols()->syncWithoutDetaching([
                    $symbol->id => $specification,
                ]),
            );
        });
    }

    /**
     * Return the contract and point sizes used for a factory symbol.
     *
     * @return array{contract_size: string, point_size: string}
     */
    public static function specificationFor(Symbol $symbol): array
    {
        return match ($symbol->name) {
            'XAUUSD'           => ['contract_size' => '100.0000000000', 'point_size' => '0.0010000000'],
            'XAGUSD'           => ['contract_size' => '5000.0000000000', 'point_size' => '0.0001000000'],
            'USDJPY', 'GBPJPY' => ['contract_size' => '100000.0000000000', 'point_size' => '0.0010000000'],
            'DJIUSD', 'NDXUSD' => ['contract_size' => '10.0000000000', 'point_size' => '0.0100000000'],
            'BTCUSD', 'ETHUSD' => ['contract_size' => '1.0000000000', 'point_size' => '0.0010000000'],
            default            => ['contract_size' => '100000.0000000000', 'point_size' => '0.0000100000'],
        };
    }

    /**
     * Configure a 100-ounce gold symbol.
     */
    public function gold(): static
    {
        return $this->state(fn(): array => [
            'name'           => 'XAUUSD',
            'display_name'   => 'Gold',
            'type'           => SymbolType::Metal,
            'base_currency'  => 'XAU',
            'quote_currency' => 'USD',
        ]);
    }

    /**
     * Configure a standard forex pair.
     */
    public function forex(string $name = 'EURUSD'): static
    {
        return $this->state(fn(): array => [
            'name'           => $name,
            'display_name'   => strtoupper($name),
            'type'           => SymbolType::Forex,
            'base_currency'  => substr($name, 0, 3),
            'quote_currency' => substr($name, 3, 3),
        ]);
    }
}
