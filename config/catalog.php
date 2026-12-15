<?php

/*
| Kategori katalog untuk halaman Customer.
| Urutan penting: keyword pertama yang cocok di deskripsi part dipakai.
| 'photo' = file di public/images/categories/
*/
return [
    'categories' => [
        'bearing' => ['label' => 'Bearing', 'keywords' => ['BEARING'], 'photo' => 'bearing.jpg'],
        'packing' => ['label' => 'Packing', 'keywords' => ['PACKING'], 'photo' => 'packing.jpg'],
        'seal'    => ['label' => 'Seal',    'keywords' => ['SEAL'],    'photo' => 'seal.jpg'],
        'bolt'    => ['label' => 'Bolt',    'keywords' => ['BOLT'],    'photo' => 'bolt.jpg'],
        'screw'   => ['label' => 'Screw',   'keywords' => ['SCREW'],   'photo' => 'screw.jpg'],
        'washer'  => ['label' => 'Washer',  'keywords' => ['WASHER'],  'photo' => 'washer.jpg'],
    ],
    'other' => ['label' => 'Other Parts', 'photo' => 'lainnya.png'],
];
