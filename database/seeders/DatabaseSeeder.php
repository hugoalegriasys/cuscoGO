<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SitioPatrimonial;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Siembra usuarios demo, sitios operativos y el catálogo patrimonial.
     */
    public function run(): void
    {
        // Las credenciales demo solo existen en local/pruebas: nunca en producción.
        if (app()->environment(['local', 'testing'])) {
            $usuarios = [
                [
                    'email' => (string) env('SEED_ADMIN_EMAIL', 'admin@cuscogo.test'),
                    'password' => (string) env('SEED_ADMIN_PASSWORD', 'Admin12345!'),
                    'name' => 'Administrador CuscoGO',
                    'role' => User::ROL_ADMIN,
                ],
                [
                    'email' => (string) env('SEED_TURISTA_EMAIL', 'turista@cuscogo.test'),
                    'password' => (string) env('SEED_TURISTA_PASSWORD', 'Turista12345!'),
                    'name' => 'Turista Demo',
                    'role' => User::ROL_TURISTA,
                ],
                /*
                 * Flujo unificado: credenciales documentadas para probar roles
                 * desde el navegador. Se mantienen además las cuentas .test
                 * porque Cypress y las pruebas históricas las usan como fallback.
                 */
                [
                    'email' => 'admin@cuscogo.pe',
                    'password' => 'password',
                    'name' => 'Administrador cuscoGO',
                    'role' => User::ROL_ADMIN,
                ],
                [
                    'email' => 'turista@cuscogo.pe',
                    'password' => 'password',
                    'name' => 'Turista cuscoGO',
                    'role' => User::ROL_TURISTA,
                ],
            ];

            foreach ($usuarios as $usuario) {
                User::query()->firstOrCreate(
                    ['email' => $usuario['email']],
                    [
                        'name' => $usuario['name'],
                        'password' => Hash::make($usuario['password']),
                        'role' => $usuario['role'],
                    ],
                );
            }
        }

        $this->call(SitioSeeder::class);

        /*
         * Given: el catálogo del CUS-03 debe contener patrimonio real del Cusco.
         * When: se ejecuta el seeder sobre una base vacía o con registros previos.
         * Then: quedan 17 sitios (12 arqueológicos y 5 museos) con horarios de
         *       referencia, sin duplicar ni borrar lo que ya registró el usuario.
         *       updateOrCreate por nombre hace que la operación sea idempotente.
         */
        $sitios = [
            [
                'nombre' => 'Machu Picchu',
                'direccion' => 'Distrito de Machupicchu, Provincia de Urubamba',
                'descripcion' => 'Ciudadela inca declarada Patrimonio de la Humanidad por la UNESCO.',
                'hora_apertura' => '06:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Qorikancha',
                'direccion' => 'Calle Santo Domingo, Cusco',
                'descripcion' => 'Templo del Sol, recinto ceremonial inca de gran significado religioso.',
                'hora_apertura' => '08:30',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Sacsayhuamán',
                'direccion' => 'Camino Sacsayhuamán s/n, Cusco',
                'descripcion' => 'Fortaleza ceremonial inca con muros de piedra megalítica.',
                'hora_apertura' => '07:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Salineras de Maras',
                'direccion' => 'Distrito de Maras, Provincia de Urubamba',
                'descripcion' => 'Complejo de pozas de sal explotadas desde épocas preincaicas.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '17:30',
                'activo' => false,
            ],
            [
                'nombre' => 'Ollantaytambo',
                'direccion' => 'Distrito de Ollantaytambo, Provincia de Urubamba',
                'descripcion' => 'Fortaleza inca y pueblo tradicional del Valle Sagrado de los Incas.',
                'hora_apertura' => '07:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Pisac',
                'direccion' => 'Distrito de Pisac, Provincia de Calca',
                'descripcion' => 'Complejo arqueológico inca sobre la ladera del Valle Sagrado.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Tipón',
                'direccion' => 'Distrito de Oropesa, Provincia de Quispicanchi',
                'descripcion' => 'Terrazas incas y sistema hidráulico ceremonial de Tipón.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '16:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Pikillacta',
                'direccion' => 'Distrito de Oropesa, Provincia de Quispicanchi',
                'descripcion' => 'Ciudad preincaica de la cultura Wari, cerca de Cusco.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Moray',
                'direccion' => 'Distrito de Maras, Provincia de Urubamba',
                'descripcion' => 'Terrazas circulares incas usadas para cultivo de altura.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Tambomachay',
                'direccion' => 'Camino a Puca Pucara, Cusco',
                'descripcion' => 'Baños incas y fuente ceremonial conocida como el Baño del Inca.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => "Q'enqo",
                'direccion' => 'Camino Sacsayhuamán, Cusco',
                'descripcion' => 'Santuario inca de rocas talladas y ceremonias rituales.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Puka Pukara',
                'direccion' => 'Camino Sacsayhuamán, Cusco',
                'descripcion' => 'Fortaleza inca de piedra rojiza que custodiaba el acceso a Cusco.',
                'hora_apertura' => '08:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Museo Inka',
                'direccion' => 'Calle Tordo s/n, Plaza de Armas, Cusco',
                'descripcion' => 'Museo dedicado a la cultura inca, su historia y su legado.',
                'hora_apertura' => '09:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Museo de Arte Religioso',
                'direccion' => 'Plaza Nazarenas s/n, Cusco',
                'descripcion' => 'Colección de arte colonial y religioso del Cusco.',
                'hora_apertura' => '09:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Museo de Arte Precolombino',
                'direccion' => 'Calle Marqués 231, Cusco',
                'descripcion' => 'Piezas de oro, plata y cerámica de las culturas precolombinas.',
                'hora_apertura' => '10:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Museo Nacional de Arqueología',
                'direccion' => 'Av. El Sol s/n, Cusco',
                'descripcion' => 'Museo nacional con colecciones arqueológicas del sur andino.',
                'hora_apertura' => '09:00',
                'hora_cierre' => '17:00',
                'activo' => true,
            ],
            [
                'nombre' => 'Museo de la Coca',
                'direccion' => 'Calle Marqués 285, Cusco',
                'descripcion' => 'Museo dedicado a la historia y el uso cultural de la hoja de coca.',
                'hora_apertura' => '10:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ],
        ];

        foreach ($sitios as $sitio) {
            SitioPatrimonial::query()->updateOrCreate(
                ['nombre' => $sitio['nombre']],
                $sitio,
            );
        }
    }
}
