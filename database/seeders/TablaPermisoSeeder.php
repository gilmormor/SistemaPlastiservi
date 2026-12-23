<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin\Permiso; // Upgrade L8: la carpeta es Admin con mayuscula; en Linux el `use` en minuscula no resuelve

class TablaPermisoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Permiso::factory()->count(50)->create(); // Upgrade L8: el helper factory() ya no existe
        //factory(Permiso::class)->times(50)->create();
    }
}
