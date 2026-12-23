<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicClass>
 */
class AcademicClassFactory extends Factory
{
    protected $model = AcademicClass::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('BSCS-##-?'),
            'teacher_id' => User::factory()->teacher(),
            'status' => 'active',
        ];
    }
}
