<?php

/*
|--------------------------------------------------------------------------
| Farmasi
|--------------------------------------------------------------------------
|
| units: satuan yang bisa dipilih dokter dan farmasi (resep, racikan, resep luar,
| penjualan obat, master obat). Stok dipotong sebesar "nilai" dalam satuan stok obat;
| satuan di resep tidak dikonversi otomatis.
|
*/

return [
    'units' => [
        'Karton',
        'Box / Dus',
        'Strip',
        'Blister',
        'Catch Cover',
        'Botol / Flacon',
        'Tube',
        'Pot / Jar',
        'Sachet',
        'Ampul',
        'Vial',
        'Plabottle / Softbag',
        'Canister',
        'Tablet',
        'Kaplet',
        'Kapsul',
        'Pil',
        'mL / cc',
        'mg / gram',
        'Tetes',
        'UI / IU',
        'Sendok obat',
        'Bungkus',
    ],

    // Default satuan jumlah racikan (puyer)
    'racikan_unit' => 'Bungkus',
];
