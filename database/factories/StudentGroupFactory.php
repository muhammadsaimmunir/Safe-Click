<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\StudentGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentGroup>
 */
class StudentGroupFactory extends Factory
{
    protected $model = StudentGroup::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Group-?##'),
            'class_id' => AcademicClass::factory(),
        ];
    }
}
