<?php

/*
 * Katalog resmi Raaflorist ("Raaflorist .pdf", 18 halaman).
 * Format: kode SKU => [nama, harga jual, kategori].
 * KTL-<halaman>-<urutan foto>, sehingga tiap produk bisa dicocokkan ke fotonya.
 * Nama yang kembar di katalog diberi keterangan warna/isi sesuai foto.
 */
return [
    // Satin Rose
    'STN-06' => ['Satin Rose 6 Tangkai', 100000, 'satin'],
    'STN-07' => ['Satin Rose 7 Tangkai', 110000, 'satin'],
    'STN-10' => ['Satin Rose 10 Tangkai', 120000, 'satin'],
    'STN-15' => ['Satin Rose 15 Tangkai', 175000, 'satin'],
    'STN-20' => ['Satin Rose 20 Tangkai', 240000, 'satin'],
    'STN-25' => ['Satin Rose 25 Tangkai', 290000, 'satin'],
    'STN-30' => ['Satin Rose 30 Tangkai', 345000, 'satin'],
    'STN-40' => ['Satin Rose 40 Tangkai', 465000, 'satin'],
    'STN-50' => ['Satin Rose 50 Tangkai', 645000, 'satin'],
    // Satin Kriwil Rose
    'KRW-06' => ['Satin Kriwil Rose 6 Tangkai', 100000, 'kriwil'],
    'KRW-07' => ['Satin Kriwil Rose 7 Tangkai', 135000, 'kriwil'],
    'KRW-10' => ['Satin Kriwil Rose 10 Tangkai', 150000, 'kriwil'],
    'KRW-15' => ['Satin Kriwil Rose 15 Tangkai', 200000, 'kriwil'],
    'KRW-20' => ['Satin Kriwil Rose 20 Tangkai', 235000, 'kriwil'],
    'KRW-25' => ['Satin Kriwil Rose 25 Tangkai', 300000, 'kriwil'],
    'KRW-30' => ['Satin Kriwil Rose 30 Tangkai', 365000, 'kriwil'],
    'KRW-40' => ['Satin Kriwil Rose 40 Tangkai', 485000, 'kriwil'],
    'KRW-50' => ['Satin Kriwil Rose 50 Tangkai', 700000, 'kriwil'],
    // Artificial Flower
    'ART-06' => ['Artificial Flower 6 Tangkai', 60000, 'artificial'],
    'ART-10' => ['Artificial Flower 10 Tangkai', 85000, 'artificial'],
    'ART-15' => ['Artificial Flower 15 Tangkai', 100000, 'artificial'],
    'ART-20' => ['Artificial Flower 20 Tangkai', 120000, 'artificial'],
    'ART-25' => ['Artificial Flower 25 Tangkai', 135000, 'artificial'],
    'ART-30' => ['Artificial Flower 30 Tangkai', 150000, 'artificial'],
    'ART-35' => ['Artificial Flower 35 Tangkai', 170000, 'artificial'],
    'ART-40' => ['Artificial Flower 40 Tangkai', 185000, 'artificial'],
    'ART-45' => ['Artificial Flower 45 Tangkai', 200000, 'artificial'],
    'ART-50' => ['Artificial Flower 50 Tangkai', 235000, 'artificial'],
    // Money Bouquet (jasa, belum termasuk uang)
    'MNY-10' => ['Money Bouquet (jasa, belum termasuk uang) 10 Lembar', 50000, 'money'],
    'MNY-15' => ['Money Bouquet (jasa, belum termasuk uang) 15 Lembar', 55000, 'money'],
    'MNY-20' => ['Money Bouquet (jasa, belum termasuk uang) 20 Lembar', 65000, 'money'],
    'MNY-25' => ['Money Bouquet (jasa, belum termasuk uang) 25 Lembar', 80000, 'money'],
    'MNY-30' => ['Money Bouquet (jasa, belum termasuk uang) 30 Lembar', 85000, 'money'],
    'MNY-35' => ['Money Bouquet (jasa, belum termasuk uang) 35 Lembar', 90000, 'money'],
    'MNY-40' => ['Money Bouquet (jasa, belum termasuk uang) 40 Lembar', 100000, 'money'],
    'MNY-45' => ['Money Bouquet (jasa, belum termasuk uang) 45 Lembar', 120000, 'money'],
    'MNY-50' => ['Money Bouquet (jasa, belum termasuk uang) 50 Lembar', 150000, 'money'],

    // Halaman 6
    'KTL-06-1' => ['Lily Bouquet Pink', 285000, 'lily'],
    'KTL-06-2' => ['Lily Bouquet Biru', 200000, 'lily'],
    'KTL-06-3' => ['Lily Wrap Mutiara', 235000, 'lily'],
    'KTL-06-4' => ['Rose 50T Extra', 300000, 'artificial'],
    'KTL-06-5' => ['Thumbelina XL', 225000, 'mixed'],
    'KTL-06-6' => ['Thumbelina Wrap Rose', 100000, 'mixed'],
    'KTL-06-7' => ['Thumbelina Wrap Lily', 100000, 'mixed'],
    'KTL-06-8' => ['Pipe Cleaner Sunflower', 100000, 'pipe'],
    'KTL-06-9' => ['Artificial 50T Pink', 250000, 'artificial'],

    // Halaman 7
    'KTL-07-1' => ['Artificial 15T Pink', 100000, 'artificial'],
    'KTL-07-2' => ['Pink Goni', 150000, 'mixed'],
    'KTL-07-3' => ['Brown Goni', 150000, 'mixed'],
    'KTL-07-4' => ['Rose Mix Lily', 310000, 'lily'],
    'KTL-07-5' => ['Mini Korean', 65000, 'mixed'],
    'KTL-07-6' => ['Premium Korean', 215000, 'mixed'],
    'KTL-07-7' => ['Layer Rose', 160000, 'artificial'],
    'KTL-07-8' => ['Rose Mahkota', 110000, 'artificial'],
    'KTL-07-9' => ['Thumbelina Korean', 100000, 'mixed'],

    // Halaman 8
    'KTL-08-1' => ['Basic Bouquet', 50000, 'artificial'],
    'KTL-08-2' => ['Rose Ucapan 25T', 150000, 'artificial'],
    'KTL-08-3' => ['Kriwil Lily', 250000, 'lily'],
    'KTL-08-4' => ['Thumbelina Jumbo', 320000, 'mixed'],
    'KTL-08-5' => ['Tulip Pipe', 100000, 'pipe'],
    'KTL-08-6' => ['Thumbelina Sunflower', 100000, 'mixed'],
    'KTL-08-7' => ['Pipe Cleaner Pink', 100000, 'pipe'],
    'KTL-08-8' => ['Pipe Korean', 85000, 'pipe'],
    'KTL-08-9' => ['Basic Rose Merah', 55000, 'artificial'],

    // Halaman 9
    'KTL-09-1' => ['Basic Rose Pink', 55000, 'artificial'],
    'KTL-09-2' => ['Rose Round Pink', 60000, 'artificial'],
    'KTL-09-3' => ['Rose Round Merah', 60000, 'artificial'],
    'KTL-09-4' => ['Korean Look Sunflower', 70000, 'mixed'],
    'KTL-09-5' => ['Rose 15T Merah', 100000, 'artificial'],
    'KTL-09-6' => ['Man Flower', 215000, 'artificial'],
    'KTL-09-7' => ['Rose Round Hitam', 60000, 'artificial'],
    'KTL-09-8' => ['Rose Round Pink Wrap Putih', 60000, 'artificial'],
    'KTL-09-9' => ['Basic Rose Hitam Putih', 55000, 'artificial'],

    // Halaman 10
    'KTL-10-1' => ['Thumbelina Wrap Cokelat', 100000, 'mixed'],
    'KTL-10-2' => ['Wisuda Edition', 100000, 'gift'],
    'KTL-10-3' => ['For Man', 50000, 'snack'],
    'KTL-10-4' => ['Basic Rose Ungu', 55000, 'artificial'],
    'KTL-10-5' => ['Snack Random Ungu', 35000, 'snack'],
    'KTL-10-6' => ['Holo Rose', 65000, 'artificial'],
    'KTL-10-7' => ['Birthday Girl Pink', 100000, 'gift'],
    'KTL-10-8' => ['Rose 10T', 100000, 'artificial'],
    'KTL-10-9' => ['Mix Artificial Biru', 70000, 'artificial'],

    // Halaman 11
    'KTL-11-1' => ['Satin Coklat', 150000, 'satin'],
    'KTL-11-2' => ['Satin 10T Mahogany', 120000, 'satin'],
    'KTL-11-3' => ['Satin 6 Tangkai Merah', 100000, 'satin'],
    'KTL-11-4' => ['Satin 10T Mahkota', 130000, 'satin'],
    'KTL-11-5' => ['Satin 12T Kriwil', 185000, 'kriwil'],
    'KTL-11-6' => ['Blue Holo', 160000, 'satin'],
    'KTL-11-7' => ['Satin 15T Ucapan', 190000, 'satin'],
    'KTL-11-8' => ['Satin 7 Tangkai', 110000, 'satin'],
    'KTL-11-9' => ['Satin Hitam 7T Glitter', 110000, 'satin'],

    // Halaman 12
    'KTL-12-1' => ['Lily Jumbo', 435000, 'lily'],
    'KTL-12-2' => ['SilverQueen 10 pcs', 330000, 'snack'],
    'KTL-12-3' => ['Basic', 35000, 'artificial'],
    'KTL-12-4' => ['Rose 50T Merah', 235000, 'artificial'],
    'KTL-12-5' => ['Lily Full', 130000, 'lily'],
    'KTL-12-6' => ['Lily Edition', 85000, 'lily'],
    'KTL-12-7' => ['Birthday Girl Rose Gold', 100000, 'gift'],
    'KTL-12-8' => ['Pink Girl', 70000, 'artificial'],
    'KTL-12-9' => ['Mix Artificial Biru Putih', 80000, 'artificial'],

    // Halaman 13
    'KTL-13-1' => ['Buket Rokok Putih (belum termasuk rokok)', 100000, 'cigarette'],
    'KTL-13-2' => ['Marlboro 3 Bungkus', 200000, 'cigarette'],
    'KTL-13-3' => ['Kapal Api 20 pcs', 135000, 'snack'],
    'KTL-13-4' => ['Magnum Kretek 3 Bungkus', 120000, 'cigarette'],
    'KTL-13-5' => ['Rokok Isi 12 Batang (3 bungkus)', 145000, 'cigarette'],
    'KTL-13-6' => ['Nescafe 10 pcs', 50000, 'snack'],
    'KTL-13-7' => ['Buket Rokok Biru (belum termasuk rokok)', 135000, 'cigarette'],
    'KTL-13-8' => ['Good Day 30 pcs', 150000, 'snack'],
    'KTL-13-9' => ['Good Day 10 pcs', 50000, 'snack'],

    // Halaman 14
    'KTL-14-1' => ['Round 10 Tangkai Ungu', 85000, 'artificial'],
    'KTL-14-2' => ['Basic Holo', 65000, 'artificial'],
    'KTL-14-3' => ['Sampoerna Mild 3 Bungkus', 200000, 'cigarette'],
    'KTL-14-4' => ['Buket Sepatu Pink (belum termasuk sepatu)', 115000, 'gift'],
    'KTL-14-5' => ['Buket Rokok Hitam (belum termasuk rokok)', 70000, 'cigarette'],
    'KTL-14-6' => ['Buket Sepatu Abu (belum termasuk sepatu)', 115000, 'gift'],
    'KTL-14-7' => ['Sunflower', 75000, 'artificial'],
    'KTL-14-8' => ['Buket Sabun', 35000, 'gift'],
    'KTL-14-9' => ['Artificial Tulip', 110000, 'artificial'],

    // Halaman 15
    'KTL-15-1' => ['Round 10 Tangkai Biru', 100000, 'artificial'],
    'KTL-15-2' => ['Jumbo Kriwil', 385000, 'lily'],
    'KTL-15-3' => ['Snack Random Pink', 35000, 'snack'],
    'KTL-15-4' => ['Thumbelina Biru', 150000, 'mixed'],
    'KTL-15-5' => ['Jumbo Biru', 235000, 'artificial'],
    'KTL-15-6' => ['Buket Skincare (belum termasuk skincare)', 115000, 'gift'],
    'KTL-15-7' => ['Simpel', 35000, 'artificial'],
    'KTL-15-8' => ['Boneka Pink', 85000, 'gift'],
    'KTL-15-9' => ['Korean Look Lily', 80000, 'mixed'],

    // Halaman 16
    'KTL-16-1' => ['Thumbelina Wrap Biru', 100000, 'mixed'],
    'KTL-16-2' => ['Matcha Strawberry', 100000, 'pipe'],
    'KTL-16-3' => ['Pipe Peony Biru', 70000, 'pipe'],
    'KTL-16-4' => ['Mini Kriwil', 135000, 'lily'],
    'KTL-16-5' => ['Rose Round Biru', 60000, 'artificial'],
    'KTL-16-6' => ['Boneka Wisuda Hitam Putih', 100000, 'gift'],
    'KTL-16-7' => ['Boneka Wisuda Pink', 100000, 'gift'],
    'KTL-16-8' => ['Boneka Isi Uang 35rb', 115000, 'gift'],
    'KTL-16-9' => ['Boneka Wisuda Biru', 100000, 'gift'],

    // Halaman 17
    'KTL-17-1' => ['Round Premium', 400000, 'artificial'],
    'KTL-17-2' => ['Round 15T', 100000, 'artificial'],
    'KTL-17-3' => ['Pipe Peony Pink', 150000, 'pipe'],
    'KTL-17-4' => ['Mawar Bludru', 200000, 'artificial'],
    'KTL-17-5' => ['Snack Coklat Pink', 75000, 'snack'],
    'KTL-17-6' => ['Snack Random Coklat Biru', 75000, 'snack'],
    'KTL-17-7' => ['Pink Series', 335000, 'lily'],
    'KTL-17-8' => ['Skincare dari Customer', 80000, 'gift'],
    'KTL-17-9' => ['Setengah Lingkaran', 385000, 'lily'],

    // Halaman 18
    'KTL-18-1' => ['Buket Bunga Mix (belum termasuk uang)', 335000, 'mixed'],
    'KTL-18-2' => ['Mini Satin', 35000, 'satin'],
    'KTL-18-3' => ['Pipe Peony Jumbo', 315000, 'pipe'],
    'KTL-18-4' => ['Silver 52 gram', 155000, 'snack'],
    'KTL-18-5' => ['Artificial 50 Tangkai Merah', 235000, 'artificial'],
    'KTL-18-6' => ['Artificial 50T Merah Putih', 250000, 'artificial'],
    'KTL-18-7' => ['Mild 16 Batang 3 Bungkus', 290000, 'cigarette'],
    'KTL-18-8' => ['Good Day Cappuccino', 75000, 'snack'],
    'KTL-18-9' => ['50T Single Rose', 235000, 'artificial'],

    // Tambahan aksesori
    'ADD-MAHKOTA' => ['Tambahan Mahkota', 10000, 'addon'],
    'ADD-PITA' => ['Tambahan Ucapan Pita', 15000, 'addon'],
    'ADD-BONEKA' => ['Tambahan Boneka', 20000, 'addon'],
    'ADD-LAMPU' => ['Tambahan Lampu Tumblr', 5000, 'addon'],
    'ADD-KUPU' => ['Tambahan Kupu-kupu', 10000, 'addon'],
    'ADD-BUNGA3' => ['Tambahan Bunga 3 Tangkai', 10000, 'addon'],
    'ADD-BUNGA5' => ['Tambahan Bunga 4/5 Tangkai', 15000, 'addon'],
];
