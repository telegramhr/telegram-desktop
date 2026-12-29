<?php
/**
 * Sadržaj landinga "Poveži budućnost" (Telegram × HEP, energetski park Korlat).
 *
 * Izrezi (crop): sve fotografije na stranici su izrezi iste ilustracije (assets/korlat.webp).
 *  - 'solar'  sunčana elektrana (dolje lijevo)
 *  - 'wind'   vjetroturbine (gore desno)
 *  - 'grid'   put do mreže (dolje desno)
 *  - 'wide'   cijeli prizor
 * Položaj izreza je u src/styles/base.css (.crop-*).
 *
 * Članci (stories) i video unose se u adminu: Native oprema → tabovi "Članci" i "Video"
 * (inc/acf.php). Kartica članka iz admina prikazuje sliku članka (s portala ili ručno odabranu);
 * izrez ilustracije koristi se samo za ogledne kartice i kad članak nema sliku. Dok u adminu nema nijednog članka, prikazuju se ogledni $hep_stories ispod
 * s privremenim HEP poveznicama; dok nema videa, prikazuje se priloženi video
 * assets/hep.mp4 s posterom assets/hep-poster.webp (postavlja content.php).
 *
 * Interaktivne točke (spots):
 *  - id        stabilni slug; koristi ga gumb na ilustraciji (.spot-<id>) i ogledna priča
 *  - label     tekst gumba; sublabel je drugi red (samo točka parka)
 *  - title     naslov u prozoru
 *  - text      tekst u prozoru
 *  Položaj gumba na ilustraciji je u src/styles/layout.css (.spot-<id>).
 *
 * Video:
 *  - url     URL vertikalnog videa 9:16 iz admina: MP4 datoteka ili YouTube poveznica (watch, shorts, youtu.be).
 *            Dok je prazan, prikazuje se priloženi assets/hep.mp4, a bez njega ogledna priča (slides).
 *  - poster  slika prije pokretanja; samo za priloženi video (inače ilustracija Korlata)
 *  - title   naziv videa za čitače ekrana
 *  - slides  koraci ogledne priče; tekst se uzima iz točke `spot`, `position` je background-position postera
 */

require_once __DIR__ . '/acf.php';

$hep_post_id = (int) get_the_ID();

$hep_stories = [
    [
        'title'   => 'Energija sunca',
        'excerpt' => 'Kako sunčana elektrana u Korlatu pretvara sunčevu svjetlost u električnu energiju.',
        'url'     => 'https://www.hep.hr/projekti/obnovljivi-izvori-energije/suncana-elektrana-korlat/3792',
        'crop'    => 'solar',
    ],
    [
        'title'   => 'Snaga vjetra',
        'excerpt' => 'Saznaj kako vjetroelektrana koristi snagu vjetra za proizvodnju električne energije.',
        'url'     => 'https://www.hep.hr/projekti/obnovljivi-izvori-energije/vjetroelektrana-korlat/3468',
        'crop'    => 'wind',
    ],
    [
        'title'   => 'Korlat izbliza',
        'excerpt' => 'Upoznaj energetski park Korlat i krajolik Ravnih kotara.',
        'url'     => 'https://www.hep.hr/projekti/obnovljivi-izvori-energije/suncana-elektrana-korlat/3792',
        'crop'    => 'wide',
    ],
];

$hep_spots = [
    [
        'id'       => 'wind',
        'label'    => 'Vjetroelektrana',
        'sublabel' => '',
        'title'    => 'Vjetroelektrana',
        'text'     => 'Vjetar okreće lopatice, a generator pretvara njihovo gibanje u električnu energiju. Vjetroelektrana Korlat u redovnom je pogonu od 2021. godine i ima priključnu snagu od 58 MW. Godišnje u prosjeku proizvede oko 161 GWh električne energije, dovoljno za oko 50.000 kućanstava.',
        'crop'     => 'wind',
    ],
    [
        'id'       => 'solar',
        'label'    => 'Sunčana elektrana',
        'sublabel' => '',
        'title'    => 'Sunčana elektrana',
        'text'     => 'Na prostoru vjetroelektrane u Korlatu redovi fotonaponskih panela pretvaraju sunčevu svjetlost u električnu energiju. Pretvarači zatim istosmjernu struju pretvaraju u izmjeničnu. Ukupna instalirana snaga panela iznosi 99 MWp, a očekivana godišnja proizvodnja od 165 GWh odgovara potrošnji oko 50.000 kućanstava.',
        'crop'     => 'solar',
    ],
    [
        'id'       => 'grid',
        'label'    => 'Put do mreže',
        'sublabel' => '',
        'title'    => 'Put do mreže',
        'text'     => 'Struja iz obje elektrane stiže do iste trafostanice u Korlatu. Ondje transformator podiže napon s 33 na 110 kV kako bi električna energija mogla ući u prijenosnu mrežu. Zajednički priključak smanjuje troškove izgradnje i održavanja jer svaka elektrana ne treba zasebnu trafostanicu.',
        'crop'     => 'grid',
    ],
    [
        'id'       => 'park',
        'label'    => 'Energetski park Korlat',
        'sublabel' => 'Ravni kotari',
        'title'    => 'Energetski park Korlat',
        'text'     => 'U Ravnim kotarima kod Benkovca sunčana elektrana i vjetroelektrana dijele prostor, pristupne ceste i priključak na mrežu. Tako se na istom zemljištu za proizvodnju električne energije koriste i sunce i vjetar. Prema procjeni HEP-a, obje bi elektrane zajedno godišnje mogle proizvesti više od 325 GWh električne energije, dovoljno za oko 100.000 kućanstava.',
        'crop'     => 'wide',
    ],
];

$hep_video = [
    'url'    => hep_landing_video_url($hep_post_id),
    'poster' => '',
    'title'  => 'Pogledaj priču',
    'slides' => [
        ['title' => 'Energija sunca', 'spot' => 'solar', 'position' => 'center'],
        ['title' => 'Snaga vjetra',   'spot' => 'wind',  'position' => '70% center'],
        ['title' => 'Put do mreže',   'spot' => 'grid',  'position' => 'right center'],
    ],
];

return [
    'stories' => hep_landing_stories($hep_post_id) ?? $hep_stories,
    'spots'   => $hep_spots,
    'video'   => $hep_video,
];
