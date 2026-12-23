<?php

namespace Database\Factories\Admin;

use App\Models\Admin\Permiso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Upgrade Laravel 8: las factories pasan de closures ($factory->define) a clases.
 *
 * Vive en el subdirectorio Admin/ a proposito: Factory::resolveFactoryName()
 * quita el prefijo App\Models\ del modelo y conserva el resto del camino, asi
 * que para App\Models\Admin\Permiso busca Database\Factories\Admin\PermisoFactory.
 */
class PermisoFactory extends Factory
{
    /** @var string */
    protected $model = Permiso::class;

    public function definition()
    {
        return [
            'nombre' => $this->faker->word,
            'slug' => $this->faker->word,
        ];
    }
}
