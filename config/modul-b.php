<?php

return [
    /*
     * Sumber data halaman React Modul B.
     * false (bawaan) = data mock frontend (resources/js/mocks/modul-b/, Fase 1, tanpa database).
     * true           = data PostgreSQL lewat App\Services\ModulB\FrontendDataService (butuh migrasi Modul B).
     */
    'use_api' => (bool) env('MODUL_B_USE_API', false),
];
