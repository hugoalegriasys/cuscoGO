<?php

declare(strict_types=1);

/*
 * Given: las fotografías de patrimonio viven en public/images.
 * When: una vista necesita mostrar la imagen de un sitio arqueológico o museo.
 * Then: consulta este mapa usando Str::slug($nombre) como clave; si no hay
 *       entrada, la vista aplica su degradado/ícono de respaldo.
 *
 * Clave = slug del nombre del sitio. Valor = archivo dentro de public/images.
 */
return [
    'imagenes' => [
        /*
         * La Plaza de Armas del flujo unificado ya tiene fotografía propia en
         * public/images; antes caía en el ícono de respaldo por faltar la clave.
         */
        'plaza-de-armas-cusco' => 'plaza_de_armas.jpg',
        'machu-picchu' => 'machu-picchu-3.jpg',
        'qorikancha' => 'Qoricancha.jpg',
        'sacsayhuaman' => 'sacsayhuaman.jpg',
        'salineras-de-maras' => 'interna-Salineras-de-Maras-1.jpg',
        'ollantaytambo' => 'Ollantaytambo.jpg',
        'pisac' => '15-Pisac-nX-2.jpg',
        'tipon' => 'Tipon.jpg',
        'pikillacta' => 'Piquillacta_Archaeological_site_-_street.jpg',
        'moray' => 'Moray_-_Qechuyoq.JPG',
        'tambomachay' => 'Tambomachay.jpg',
        'qenqo' => 'complejo-arqueologico-qenqo_portada.jpg',
        'puka-pukara' => 'puca-pucara-full.jpg',
        'museo-inka' => 'entrada-museo-inka-cusco-sm.jpg',
        'museo-de-arte-religioso' => 'museo-de-arte-religioso.jpg',
        'museo-de-arte-precolombino' => 'Casa_Cabrera_Cusco.jpg',
        'museo-de-la-coca' => 'Museo-de-la-Coca.jpg',
    ],
];
