<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AforoLectura;
use App\Models\HorarioAtencion;
use App\Models\Sitio;
use Illuminate\Database\Seeder;

class SitioSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Códigos de sensor realistas y estables (CUS-06). Los usamos tanto
         * en la demo web como en Cypress: al ser fijos, la última lectura
         * histórica de cada sitio siempre es la misma después de sembrar.
         * El Museo de Arte Religioso se deja sin histórico a propósito para
         * poder demostrar el HTTP 503 cuando no hay respaldo en BD.
         */
        $lecturasIniciales = [
            'MP-01' => 70,
            'QK-02' => 45,
            'SC-03' => 62,
            'OL-04' => 38,
            'PA-05' => 55,
        ];

        /*
         * Flujo unificado: cada sitio lleva una descripción general y una
         * historia breve y verificable. La capacidad de referencia se usa en
         * la ficha cuando el proveedor IoT solo informa ocupación.
         */
        $sitios = [
            [
                'nombre' => 'Plaza de Armas Cusco',
                'slug' => 'plaza-de-armas-cusco',
                'sensor_id' => 'PA-05',
                'categoria' => 'Urbano',
                'ubicacion' => 'Centro historico de Cusco',
                'latitud' => -13.5167,
                'longitud' => -71.9781,
                'descripcion' => 'Corazón de la ciudad: soportales coloniales, iglesias y murales que hoy albergan cafés y galerías.',
                'historia' => 'Se levanta sobre el antiguo Huacaypata, plaza ceremonial del Cusco incaico. Tras la fundación española de 1534 se edificaron la Catedral y la Iglesia de la Sociedad, dando forma al conjunto colonial actual.',
                'capacidad' => 500,
            ],
            [
                'nombre' => 'Qorikancha',
                'slug' => 'qorikancha',
                'sensor_id' => 'QK-02',
                'categoria' => 'Arqueologico',
                'ubicacion' => 'Av. El Sol, Cusco',
                'latitud' => -13.5200,
                'longitud' => -71.9750,
                'descripcion' => 'Templo del Sol y convento de Santo Domingo: piedra inca y arquitectura colonial en un mismo recinto.',
                'historia' => 'Fue el templo principal del dios Inti y centro religioso del imperio. Sus muros, recubiertos originalmente con láminas de oro, sirvieron de cimentación al convento de Santo Domingo tras la conquista.',
                'capacidad' => 250,
            ],
            [
                'nombre' => 'Sacsayhuaman',
                'slug' => 'sacsayhuaman',
                'sensor_id' => 'SC-03',
                'categoria' => 'Arqueologico',
                'ubicacion' => 'Zona norte de Cusco',
                'latitud' => -13.5098,
                'longitud' => -71.9817,
                'descripcion' => 'Fortaleza ceremonial con terrazas y muros de piedra megalítica sobre la ciudad del Cusco.',
                'historia' => 'Su construcción se atribuye a Pachacútec y se terminó bajo Túpac Inca Yupanqui. Los bloques de más de 100 toneladas encajados sin mortero muestran la ingeniería inca; el sitio fue escenario de la resistencia durante el sitio de Cusco.',
                'capacidad' => 400,
            ],
            [
                'nombre' => 'Museo de Arte Religioso',
                'slug' => 'museo-de-arte-religioso',
                'sensor_id' => 'MA-06',
                'categoria' => 'Museo',
                'ubicacion' => 'Plaza Nazarenas, Cusco',
                'descripcion' => 'Colección de pintura, escultura y orfebrería colonial cusqueña en una casona señorial.',
                'historia' => 'Ocupa el antiguo palacio de los marqueses de Oropesa, construido en el siglo XVII. Sus salas conservan techos de madera tallada y una destacada colección de arte religioso de la escuela cusqueña.',
                'capacidad' => 120,
            ],
            [
                'nombre' => 'Ollantaytambo',
                'slug' => 'ollantaytambo',
                'sensor_id' => 'OL-04',
                'categoria' => 'Arqueologico',
                'ubicacion' => 'Valle Sagrado de los Incas',
                'latitud' => -13.2584,
                'longitud' => -72.2633,
                'descripcion' => 'Fortaleza inca y pueblo vivo de calles empedradas en el Valle Sagrado.',
                'historia' => 'Fue residencia de Pachacútec y punto clave del sistema de terrazas agrícolas del valle. Sus muros inconclusos y la puerta de la fortaleza testimonian la resistencia inca frente a los españoles en 1536.',
                'capacidad' => 350,
            ],
            [
                'nombre' => 'Machu Picchu',
                'slug' => 'machu-picchu',
                'sensor_id' => 'MP-01',
                'categoria' => 'Arqueologico',
                'ubicacion' => 'Distrito de Machupicchu, Urubamba',
                'latitud' => -13.1631,
                'longitud' => -72.5450,
                'descripcion' => 'Ciudadela inca de terrazas, templos y miradores declarada Patrimonio de la Humanidad por la UNESCO.',
                'historia' => 'Construida hacia 1450 como residencia real de Pachacútec, permaneció oculta a los cronistas coloniales. Fue dada a conocer internacionalmente por Hiram Bingham en 1911 y es hoy uno de los principales destinos de América del Sur.',
                'capacidad' => 1000,
            ],
        ];

        foreach ($sitios as $datosSitio) {
            $sitio = Sitio::query()->updateOrCreate(
                ['nombre' => $datosSitio['nombre']],
                $datosSitio + ['activo' => true],
            );

            /*
             * Sembramos una lectura anterior para que el fallback tenga un
             * respaldo real desde el primer arranque. updateOrCreate evita
             * duplicados si el seeder se ejecuta más de una vez sobre la
             * misma base de datos.
             */
            $sensorId = (string) $datosSitio['sensor_id'];
            if (isset($lecturasIniciales[$sensorId])) {
                AforoLectura::query()->updateOrCreate(
                    [
                        'sitio_id' => $sitio->id,
                        'sensor_id' => $sensorId,
                        'fuente' => 'historial_demo',
                    ],
                    [
                        'ocupacion' => $lecturasIniciales[$sensorId],
                        'registrado_en' => now()->subMinutes(5),
                    ],
                );
            }

            foreach (range(1, 7) as $diaSemana) {
                HorarioAtencion::query()->updateOrCreate(
                    [
                        'sitio_id' => $sitio->id,
                        'dia_semana' => $diaSemana,
                    ],
                    [
                        'apertura' => '09:00',
                        'cierre' => '17:00',
                        'activo' => true,
                    ],
                );
            }
        }
    }
}
