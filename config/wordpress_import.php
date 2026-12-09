<?php

/*
|--------------------------------------------------------------------------
| WordPress site migration map (app:import-wordpress-site)
|--------------------------------------------------------------------------
|
| Structure only: which WordPress page/post becomes which CMS record. Every text, image and date is read
| from the downloaded snapshot of the public WordPress REST API, never written here. Titles below are the
| WordPress titles, headings, figure captions or menu labels of the same content (see "source" notes).
|
| Image references are WordPress upload file names (sizes/suffixes are resolved to the original upload).
| Text matches ("match") select the paragraph or list item of the source page that starts the item.
|
*/

return [

    'source_url' => 'https://intansejati.co.id',

    'snapshot_path' => storage_path('app/private/wordpress-import/snapshot'),

    'work_path' => storage_path('app/private/wordpress-import'),

    'user_agent' => 'Mozilla/5.0 (compatible; content-migration)',

    /*
     * Light typo corrections applied to imported text (meaning unchanged). Each correction is logged.
     */
    'typo_fixes' => [
        'Laminanting' => 'Laminating',
        'Betanggung jawab' => 'Bertanggung jawab',
        'meberikan' => 'memberikan',
        'di dukung' => 'didukung',
        'fl eksib' => 'fleksib',
        'Leafl et' => 'Leaflet',
        'Expedisi' => 'Ekspedisi',
        'mendisdrupsi' => 'mendisrupsi',
        'mengahadapi' => 'menghadapi',
        'Komputer PC  dengan' => 'Komputer PC dengan',
    ],

    'settings' => [
        // Only filled when the setting is still empty; values come from the site title/tagline and the footer.
        'site_name' => ['from' => 'site_name'],
        'site_tagline' => ['from' => 'site_description'],
        'company_legal_name' => ['value_from_text' => 'PT Intan Sejati Klaten'],
        'company_address' => ['from' => 'footer_address'],
        'company_phone' => ['from' => 'footer_phone'],
        'company_email' => ['from' => 'footer_email'],
    ],

    'pages' => [
        307 => ['slug' => 'tentang-pt-intan-sejati-klaten', 'menu_label' => 'Tentang PT Intan Sejati Klaten'],
        // WordPress title is "PT. INTAN SEJATI KLATEN"; the site menu links it as "Komitmen".
        717 => ['slug' => 'komitmen', 'title' => 'Komitmen', 'menu_label' => 'Komitmen'],
        309 => ['slug' => 'sebuah-keinginan', 'menu_label' => 'Sebuah Keinginan'],
        325 => ['slug' => 'lima-alasan', 'menu_label' => 'Lima Alasan'],
    ],

    'product_category' => [
        'wp_ids' => [313, 1006],
        'name' => 'Ragam Produk',
        'slug' => 'ragam-produk',
        // Plain-text lead: the product list paragraph of the current home page (page 832).
        'description' => ['page' => 832, 'match' => 'Segala macam jenis buku dan majalah'],
    ],

    'products' => [
        579 => ['slug' => 'buku-majalah'],
        636 => ['slug' => 'hardcover-boardbook', 'description_match' => 'Berbagai Jenis Hardcover dan Boardbook'],
        616 => ['slug' => 'berbagai-jenis-paperbag-dan-kemasan', 'description_match' => 'Berbagai Jenis Kemasan'],
        648 => ['slug' => 'berbagai-agenda'],
    ],

    // Order follows the "Produksi" menu of the WordPress site.
    'manufacturing' => [
        315 => [
            'slug' => 'proses-pra-cetak',
            'items' => [
                ['title' => 'Komputer PC', 'match' => ['Komputer PC']],
                ['title' => 'Mesin CTP Agfa Avalon', 'match' => ['Mesin CTP Agfa Avalon']],
                ['title' => 'Imagesetter Heidelberg Primesetter 102', 'match' => ['Imagesetter Heidelberg Primesetter 102']],
                ['title' => 'Plate Maker dan Processor Plate', 'match' => ['Plate Maker dan Processor Plate']],
            ],
        ],
        317 => [
            'slug' => 'mesin-cetak-tercanggih',
            'items' => [
                ['title' => 'Heidelberg Speedmaster XL 105-4P Perfecting (4 warna)', 'match' => ['Speedmaster XL 105 menawarkan'], 'images' => ['mesin_cetak_tercanggih_isk.jpg', 'heidelberg_xl_105.jpg']],
                ['title' => 'Heidelberg Speedmaster CD 102 (4 Warna)', 'match' => ['Speedmaster CD 102 merupakan'], 'images' => ['CD_102_isk.jpg', 'CD_102.jpg']],
                ['title' => 'Heidelberg Speedmaster 102 (2 warna)', 'match' => ['Speedmaster 102 merupakan'], 'images' => ['SM_102_isk.jpg', 'mesin_SM_102A.jpg']],
                ['title' => 'Heidelberg Speedmaster 52 (1 warna)', 'match' => [], 'images' => ['speedmaster-52_1warna_isk.jpg']],
                ['title' => 'Heidelberg Speedmaster 52 (4 warna)', 'match' => ['Speedmaster 52 adalah'], 'images' => ['mesin_52A_4warna_isk.jpg']],
            ],
        ],
        323 => [
            'slug' => 'finishing',
            'items' => [
                ['title' => 'Finishing', 'match' => ['*list'], 'as_list' => true, 'images' => ['laminating1.jpg', 'mesin_finishing_isk.jpg', 'mesin_finishing_3.jpg']],
            ],
        ],
        321 => [
            'slug' => 'ketersediaan-bahan-baku',
            'image' => 'ketersediaan-bahan-baku_isk.jpg',
            'items' => [
                ['title' => 'Gudang Kertas', 'match' => ['Gudang Kertas'], 'images' => ['Gudang03.jpg', 'ketersediaan-bahan-baku_isk.jpg']],
            ],
        ],
        305 => [
            'slug' => 'siap-sampai-tujuan',
            'image' => 'siap-ke-tujuan.jpg',
            'items' => [
                ['title' => 'Sistem Pengepakan', 'match' => ['Sistem pengepakan'], 'images' => ['siap-ke-tujuan.jpg']],
            ],
        ],
        311 => [
            'slug' => 'sarana-pendukung',
            'image' => 'armada_isk.jpg',
            'items' => [
                ['title' => 'Genset', 'match' => ['Genset berkekuatan']],
                ['title' => 'Armada Ekspedisi', 'match' => ['Armada Expedisi', 'Armada Ekspedisi'], 'images' => ['armada_isk.jpg']],
            ],
        ],
    ],

    'article_category' => ['wp_slug' => 'news', 'slug' => 'news', 'name' => 'Berita'],

    // Posts whose WordPress slug is not meaningful get a slug from their title; the old URL is redirected.
    'posts' => [
        974 => ['slug' => 'wakili-solo-raya-untuk-keg-lomba-saptam'],
        952 => ['slug' => 'dirgahayu-indonesia-ku'],
        948 => ['slug' => 'halal-bi-halal-keluarga-besar-pt-intan-sejati-klaten'],
    ],

    /*
     * WordPress pages that are not migrated as their own record, with the reason (report) and where their
     * old URL should point. A null target means no redirect (owner decides: keep 404 or create a 410).
     */
    'skipped_pages' => [
        562 => ['reason' => 'Beranda WordPress; isinya sama dengan halaman Tentang (307). Beranda Laravel dibangun dari konten CMS.', 'redirect_to' => null],
        832 => ['reason' => 'Draf beranda Elementor; isinya sudah tercakup di Tentang, Lima Alasan, Ragam Produk, dan Manufaktur.', 'redirect_to' => '/'],
        248 => ['reason' => 'Beranda lama (2014); duplikat halaman Tentang.', 'redirect_to' => '/'],
        327 => ['reason' => 'Halaman formulir kontak (isi kosong); digantikan halaman Kontak Laravel. Komentar spam tidak dimigrasikan.', 'redirect_to' => '/kontak'],
        11 => ['reason' => 'Halaman kontak lama berisi shortcode Contact Form 7; digantikan halaman Kontak Laravel.', 'redirect_to' => '/kontak'],
        249 => ['reason' => 'Halaman arsip berita (isi kosong); digantikan daftar Berita Laravel.', 'redirect_to' => '/berita'],
        2 => ['reason' => 'Halaman contoh bawaan WordPress.', 'redirect_to' => null],
        247 => ['reason' => 'Halaman contoh bawaan WordPress.', 'redirect_to' => null],
        13 => ['reason' => 'Halaman demo tema (Shortcodes).', 'redirect_to' => null],
        15 => ['reason' => 'Halaman demo tema (Full Width).', 'redirect_to' => null],
        70 => ['reason' => 'Halaman demo tema (Home Version 2).', 'redirect_to' => null],
        206 => ['reason' => 'Halaman demo tema (Creating Websites).', 'redirect_to' => null],
        211 => ['reason' => 'Halaman demo tema (Online Hosting).', 'redirect_to' => null],
        213 => ['reason' => 'Halaman demo tema (We Produce Ads).', 'redirect_to' => null],
        252 => ['reason' => 'Halaman demo tema (Frequently Asked Questions).', 'redirect_to' => null],
        253 => ['reason' => 'Halaman demo tema (Pricing Tables).', 'redirect_to' => null],
        275 => ['reason' => 'Halaman demo tema (Maps and Videos).', 'redirect_to' => null],
    ],

    /*
     * Header menu of the WordPress site ("Perusahaan" and "Produksi" groups), completed with the Laravel
     * product, news, gallery, contact and RFQ pages. Entries: ['label', target] where target is
     * route:<name>, page:<wp id>, section:<wp id>, category:products.
     */
    'menus' => [
        'header' => [
            ['label' => 'Beranda', 'target' => 'route:home'],
            ['label' => 'Perusahaan', 'target' => 'page:307', 'children' => [
                ['label' => null, 'target' => 'page:307'],
                ['label' => null, 'target' => 'page:717'],
                ['label' => null, 'target' => 'page:309'],
                ['label' => null, 'target' => 'page:325'],
            ]],
            ['label' => 'Produk', 'target' => 'route:products.index'],
            ['label' => 'Produksi', 'target' => 'route:manufacturing.index', 'children' => [
                ['label' => null, 'target' => 'section:315'],
                ['label' => null, 'target' => 'section:317'],
                ['label' => null, 'target' => 'section:323'],
                ['label' => null, 'target' => 'section:321'],
                ['label' => null, 'target' => 'section:305'],
                ['label' => null, 'target' => 'section:311'],
            ]],
            ['label' => 'Berita', 'target' => 'route:news.index'],
            ['label' => 'Galeri', 'target' => 'route:gallery.index'],
            ['label' => 'Hubungi Kami', 'target' => 'route:contact'],
        ],
        'footer' => [
            ['label' => null, 'target' => 'page:307'],
            ['label' => 'Ragam Produk', 'target' => 'route:products.index'],
            ['label' => 'Minta Penawaran', 'target' => 'route:rfq.create'],
            ['label' => 'Hubungi Kami', 'target' => 'route:contact'],
        ],
    ],

];
