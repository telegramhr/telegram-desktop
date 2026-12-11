<?php

/**
 * Sadržaj landinga "Ove godine uživaj u blagdanima" (Telegram × Telemach, Božić 2026).
 * Tekstove, slike i linkove mijenjaj ovdje — predlošci samo iscrtavaju ove podatke.
 */

$utm = 'utm_source=telegram.hr&utm_medium=native&utm_campaign=2026_xmas';

/* Partnerski članci uz scene; utm_term razlikuje iz koje je scene došao klik. */
$article = static fn(string $slug, string $term): string => 'https://www.telegram.hr/partneri/' . $slug . '/?' . $utm . '&utm_term=clanak_' . $term;

return [
    'hero' => [
        'title'    => 'Ove godine uživaj u blagdanima',
        'handline' => 'bez parolala lalalalalala',
    ],

    /* Scene redom kako se prikazuju; 'theme' određuje boju kartice i smjer rasporeda. */
    'stories' => [
        [
            'id'           => 'kolaci',
            'theme'        => 'red',
            'title'        => 'Ove godine ću pojesti samo jedan...',
            'twist'        => 'pladanj kolača',
            'text'         => 'Plan je bio uzeti jedan. A onda je stigao pladanj. Neka za blagdanskim stolom bude mjesta i za ono što nismo planirali.',
            'link'         => $article('ove-godine-necu-pretjerivati-s-hranom-super-kome-onda-ide-treca-zdjela-francuske', 'kolaci'),
            'group_label'  => 'Jedan kolač ili cijeli pladanj',
            'slider_label' => 'Otkrivanje prizora s kolačima',
            'before'       => ['img' => 'kolaci-prije', 'alt' => 'Žena uzima zvjezdasti keks s punog pladnja za božićnim stolom'],
            'after'        => ['img' => 'kolaci-poslije', 'alt' => 'Ista žena drži keks u ustima, a pladanj je poluprazan'],
        ],
        [
            'id'           => 'pokloni',
            'theme'        => 'blue',
            'title'        => 'Lista poklona je spremna...',
            'twist'        => 'za kupovinu u zadnji čas',
            'text'         => 'Sve je zapisano. Samo još treba krenuti. I ove godine potraga za poklonima ima svoj mali zaplet.',
            'link'         => $article('ma-ima-jos-vremena-kratka-povijest-recenice-koja-nas-svake-godine-dovede-u-trgovinu-na-badnjak', 'pokloni'),
            'group_label'  => 'Kupovina poklona u zadnji čas',
            'slider_label' => 'Otkrivanje kupovine u zadnji čas',
            'before'       => ['img' => 'pokloni-prije', 'alt' => 'Veseli muškarac po danu drži papir okrenut prema sebi, a na ploči centra piše Sretni blagdani'],
            'after'        => ['img' => 'pokloni-poslije', 'alt' => 'Isti muškarac drži papir s kiselim osmijehom, a na ploči centra piše 24.12. 13:08'],
        ],
        [
            'id'           => 'bor',
            'theme'        => 'green',
            'title'        => 'Ove godine bez živciranja...',
            'twist'        => 'prva dva dana prosinca',
            'text'         => 'Bor je okićen, gosti stižu, a popis obveza još raste. Blagdani ne moraju biti savršeni da bi nam bilo lijepo.',
            'link'         => $article('ove-godine-necu-se-zivcirati-oko-bozica-evo-kako-da-nam-to-konacno-i-uspije', 'bor'),
            'group_label'  => 'Od kićenja bora do pripreme za goste',
            'slider_label' => 'Otkrivanje blagdanskih priprema',
            'before'       => ['img' => 'bor-prije', 'alt' => 'Par veselo kiti bor po danu'],
            'after'        => ['img' => 'bor-poslije', 'alt' => 'U sumrak žena usisava, a muškarac užurbano pere prozor'],
        ],
    ],

    'offer' => [
        'title'     => "Za blagdane bez parola\ntu je Telemach",
        'lead_link' => [
            'label' => 'Mobilna mreža na koju je prešlo najviše korisnika',
            'url'   => 'https://telemach.hr/mobilna-telefonija/paketi-za-pretplatnike?' . $utm . '&utm_term=najvise_korisnika',
        ],
        'text'      => 'Odabrani Samsung, HONOR i Motorola mobiteli uz popust do 300 € i poklon — za nove i postojeće Telemach korisnike.',
        'cta'       => [
            'label' => 'Otkrij blagdansku ponudu',
            'url'   => 'https://telemach.hr/bozic?' . $utm . '&utm_term=ponuda',
        ],
    ],

    'links' => [
        'telegram' => 'https://www.telegram.hr/',
        'telemach' => 'https://telemach.hr/?' . $utm . '&utm_term=logo',
    ],
];
