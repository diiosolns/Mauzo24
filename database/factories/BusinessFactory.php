<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Business> */
class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition(): array
    {
        return [
            'businessid' => 'MB25'.fake()->unique()->numerify('9###'),
            'userid' => User::factory(),
            'name' => fake()->company(),
            'country' => 'Tanzania',
            'city' => 'Dar es Salaam',
            'street' => 'Street',
            'website' => '',
            'currency' => 'TZS',
            'type' => 2,
            'phone' => '0700000000',
            'email' => '',
            'img' => 'def.png',
            'status' => 'Active',
            'expdate' => now()->addDays(30)->toDateTimeString(),
        ];
    }
}
