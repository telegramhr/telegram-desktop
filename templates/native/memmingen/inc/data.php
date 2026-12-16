<?php

/**
 * Sadržaj nativnog landinga "Memmingen" (Telegram × Presshaus).
 * Tekstove, slike, videe i oznake mijenjaj ovdje — predlošci samo iscrtavaju ove podatke.
 * Slike su u assets/img kao {ime}-{širina}.webp (popis u assets/img/manifest.json).
 */

return [
    /* GA4 event_category za sve interakcije na ovoj stranici (dimenzija "Widget category"). */
    'tracking_category' => 'memmingen',

    /*
     * Videi se poslužuju iz DO Spaces bucketa (CDN), ne iz teme. H.264 + faststart.
     * 'src' je desktop verzija (1080p), 'src_mobile' manja verzija za ekrane do 900 px (720p, opcionalno).
     * Prazan 'src' = poster s neaktivnim play gumbom.
     */
    'videos' => [
        'video-1' => [
            'src'        => 'https://telegramhr.fra1.cdn.digitaloceanspaces.com/wp-content/uploads/2026/12/memmingen.mp4',
            'src_mobile' => 'https://telegramhr.fra1.cdn.digitaloceanspaces.com/wp-content/uploads/2026/12/memmingen-mob.mp4',
            'poster'     => 'video-poster',
            'label'      => 'Video: Memmingen',
        ],
        'video-2' => [
            'src'        => 'https://telegramhr.fra1.cdn.digitaloceanspaces.com/wp-content/uploads/2026/12/memmingen-tourismus.mp4',
            'src_mobile' => 'https://telegramhr.fra1.cdn.digitaloceanspaces.com/wp-content/uploads/2026/12/memmingen-tourismus-mob.mp4',
            'poster'     => 'video-poster',
            'label'      => 'Video: Memmingen Tourismus',
            /* Naslov i podnaslov iz dizajna su placeholderi — zamijeniti pravim tekstom. */
            'title'    => 'Još jedan video ide ovdje',
            'subtitle' => 'Lorem ipsum dolor sit amet',
        ],
    ],

    'hero' => [
        'title'    => 'Memmingen',
        'subtitle' => 'Otkrijte vrata Bavarske, ovdje počinju neočekivane priče',
        'strips'   => [
            ['img' => 'kolaz-a45', 'alt' => 'Šarene kuće povijesne jezgre Memmingena'],
            ['img' => 'kolaz-a42', 'alt' => 'Gotički toranj crkve u Memmingenu'],
            ['img' => 'kolaz-a33', 'alt' => 'Pročelje kuće s drvenim gredama'],
            ['img' => 'kolaz-a57', 'alt' => 'Sudionik Fischertaga skače u gradski potok'],
        ],
    ],

    'intro' => [
        /* Dopušten je samo <em>; ostalo se escapea. */
        'text'    => 'U jednom njemačkom gradu 1200 ljudi jednom godišnje skače u potok da ulovi pastrvu, a gradska vijećnica inspirirala je Marvelov <em>Doomstadt</em>. U istom je tom gradu 1525. napisano „Dvanaest članaka”, jedan od ranih europskih dokumenata o ljudskim pravima. U njemu se nalazi i kuća sa sedam krovova, a u istom gradu nalazi se i djelo lokalnog slikara koje je navodno nadahnulo J. R. R. Tolkiena za jednog od najpoznatijih čarobnjaka književnosti, Gandalfa.',
        'gallery' => [
            ['img' => 'uvod-genuss', 'alt' => 'Bavarski käsespätzle na stolu restorana'],
            ['img' => 'uvod-christkindlesmarkt', 'alt' => 'Božićni sajam ispred gradske vijećnice'],
            ['img' => 'uvod-stadtbach', 'alt' => 'Obitelj sjedi uz gradski potok Stadtbach'],
        ],
        'title' => 'Riječ je o Memmingenu',
        'lead'  => 'Postoje gradovi u koje putujemo zbog znamenitosti, oni u koje odlazimo zbog hrane i oni koje biramo zbog atmosfere. A postoje i oni nerazvikani za koje uopće nemamo očekivanja i onda nas obore s nogu. Ako ste među onima koji su Memmingen dosad povezivali samo s aerodromom i povoljnim avionskim kartama, vrijeme je da promijenite perspektivu.',
    ],

    'location' => [
        'title' => ['Od aviona do', 'bavarske razglednice', 'za samo deset minuta'],
        'lead'  => 'Bavarska avantura ne mora početi tek kada stignete do Münchena, Alpa ili nekog od slavnih dvoraca. Može početi odmah nakon slijetanja u Memmingen.',
        'polaroid' => ['img' => 'polaroid-zracna-luka', 'alt' => 'Zračna luka Memmingen iz zraka', 'caption' => 'Zračna luka Memmingen – 6 km do centra'],
        'stops' => [
            ['name' => 'Zračna luka Memmingen', 'note' => 'Slijetanje'],
            ['name' => 'Glavni kolodvor', 'note' => 'Hauptbahnhof'],
            ['name' => 'Povijesna jezgra', 'note' => 'Weinmarkt · Marktplatz'],
        ],
        'legs' => ['≈ 6 KM  ·  SHUTTLE  ·  10 MIN', 'KRATKA ŠETNJA'],
        'routes_intro' => 'Nekoliko sati sasvim je dovoljno za prvu šetnju povijesnom jezgrom, a ako imate cijeli dan, možete detaljnije istražiti gradske znamenitosti, male trgove i slikovite uličice. Za lakše snalaženje možete odabrati jednu od označenih gradskih pješačkih ruta – Crvenu ili Zelenu rutu – i upoznati Memmingen vlastitim tempom.',
        'routes' => [
            [
                'color' => 'green',
                'title' => 'Zelena ruta',
                'text'  => 'Zelena ruta vodi uzduž gradskih zidina, kroz različite parkove i zelene površine, otkrivajući vam zeleniju stranu Memmingena. Duž ove dobro označene rute saznat ćete mnogo zanimljivosti o očuvanim gradskim vratima i kulama. Budući da prolazi kroz prekrasne zelene predjele, daleko od pješačke zone, idealna je i za obitelji s djecom te vožnju dječjim romobilima.',
                'start' => 'Marktplatz (glavni gradski trg)',
                'duration' => 'približno 1 do 1,5 sat',
            ],
            [
                'color' => 'red',
                'title' => 'Crvena ruta',
                'text'  => 'Crvena ruta vodi kroz samo središte grada, pokraj šarenih pročelja kuća i raskošnih patricijskih zgrada, otkrivajući bogatu povijest Memmingena. Zahvaljujući jasno postavljenim informativnim oznakama, upoznat ćete zanimljive priče o nekadašnjim gradskim obrtnicima i trgovcima. Pratite rutu uz prekrasan gradski potok Stadtbach, a putem se možete zabaviti i sudjelovanjem u dječjem kvizu na informativnim pločama.',
                'start' => 'Marktplatz (glavni gradski trg), Memmingen',
                'duration' => 'približno 1 sat',
            ],
        ],
    ],

    /* Foto traka koja kliže; redoslijed kao u dizajnu. */
    'marquee' => [
        ['img' => 'marquee-a41', 'alt' => ''],
        ['img' => 'marquee-a34', 'alt' => ''],
        ['img' => 'kolaz-a45', 'alt' => ''],
        ['img' => 'marquee-a68', 'alt' => ''],
        ['img' => 'marquee-a44', 'alt' => ''],
    ],

    /* Cik-cak blokovi; 'flip' => true stavlja fotografiju lijevo na desktopu. */
    'fischertag' => [
        [
            'title' => 'Grad u kojem 1200 ljudi skače u potok. Da, dobro ste pročitali',
            'paragraphs' => [
                'Ako postoji lokalni običaj koji najbolje pokazuje koliko je Memmingen neobičan, onda je to Fischertag. Zaboravite klasične gradske festivale na kojima se uglavnom jede, pije i sluša glazba. Ovdje se ljudi doslovno bacaju u potok.',
                'Svakog ljeta oko 1200 sudionika ulazi u gradski potok Stadtbach i mrežama lovi pastrve. Uz topovski pucanj u osam ujutro počinje tradicionalni ribarski dan, a onaj tko ulovi najtežu ribu postaje Ribarski kralj, odnosno Fischer-König.',
                'Ovaj stoljetni običaj potječe iz vremena kada je potok bio važan za gradske mlinove i obrte, a danas je jedan od najoriginalnijih događaja u Memmingenu.',
            ],
            'img' => 'kolaz-a57', 'alt' => 'Sudionici Fischertaga s mrežama u potoku Stadtbach',
            'flip' => false,
        ],
        [
            'title' => 'Povijest slobode koja je počela upravo ovdje',
            'paragraphs' => [
                'Memmingen krije i važnu priču iz europske povijesti. Upravo je ovdje 1525. godine formulirano Dvanaest članaka (Zwölf Artikel), jedan od najranijih važnih pisanih izraza zahtjeva za slobodu i ljudska prava u Europi.',
                'Predstavnici pobunjenih seljaka tim su dokumentom tražili pravednije postupanje, ukidanje samovolje i pravo na slobodno odlučivanje o vlastitom životu. Tekst je sastavljen u zgradi Kramerzunft, a njegove su ideje nadživjele vrijeme u kojem su nastale.',
            ],
            'img' => 'povijest-slobode', 'alt' => 'Sudionici povijesne svečanosti u tradicionalnim nošnjama',
            'flip' => true,
        ],
    ],

    'traditions_photo' => ['img' => 'traditionen', 'alt' => 'Tradicionalna svečanost na ulicama Memmingena'],

    'stories' => [
        'title' => 'Kuća sa sedam krovova, Kula vještica i druge gradske priče',
        'lead'  => 'U Memmingenu gotovo svaka uličica skriva neku priču, a neke od njih toliko su neobične da bi se lako mogle naći u kakvoj povijesnoj seriji.',
        'polaroid' => ['img' => 'polaroid-marktplatz', 'alt' => 'Marktplatz s pogledom na Martinsturm', 'caption' => 'Marktplatz', 'pos' => '80% 50%'],
        'rows' => [
            [
                'title' => 'Siebendächerhaus – Kuća sa sedam krovova',
                'paragraphs' => ['Sagrađena je 1601. godine, a njezin neobičan izgled nije rezultat arhitektonske ekstravagancije. Sedam krovova imalo je vrlo praktičnu namjenu, prostor je služio za sušenje kože i krzna, što je nekada bilo važno za lokalne obrtnike.'],
                'img' => 'siebendacherhaus', 'alt' => 'Siebendächerhaus, kuća sa sedam krovova',
                'flip' => true,
            ],
            [
                'title' => 'Hexenturm – Kula vještica',
                'paragraphs' => [
                    'Ova srednjovjekovna građevina ima pomalo mračnu povijest. Nekoć se zvala Kula preljubnika, a kasnije je dobila ime povezano s vještičjim procesima.',
                    'Ipak, zanimljivo je da nije dokazano kako su žene optužene za vještičarenje zaista bile zatvarane upravo u toj kuli. Dakle, riječ je o kombinaciji povijesnih činjenica i lokalnih legendi.',
                ],
                'img' => 'hexenturm', 'alt' => 'Hexenturm, Kula vještica',
                'flip' => false,
            ],
            [
                'title' => 'Bavarska mediteranskog šarma',
                'paragraphs' => [
                    'Bavarsku možda povezujete s pivom, kobasicama, planinskim pejzažima i tradicionalnim nošnjama. I sve ćete to pronaći u široj regiji. No Memmingen ima i jednu pomalo neočekivanu stranu. Šarene fasade, terase kafića i živahni gradski prostori stvaraju opuštenu atmosferu, posebno oko Weinmarkta.',
                    'Dio te južnjačke atmosfere ima i povijesnu podlogu. Naime, Memmingen je kroz stoljeća bio povezan s trgovačkim putevima prema Italiji, a danas njeguje i prijateljsku vezu s talijanskim gradom Teramom. Rezultat je zanimljivi spoj njemačke urednosti i južnjačkog načina uživanja u životu.',
                ],
                'img' => 'mediteranski-sarm', 'alt' => 'Par nazdravlja na terasi kafića na trgu',
                'flip' => true,
            ],
        ],
    ],

    'popculture' => [
        'title' => 'Grad koji je inspirirao Marvelov svijet',
        'marvel' => [
            'title' => 'Memmingen ima prilično neočekivanu poveznicu s jednim od najvećih filmskih svjetova današnjice',
            'paragraphs' => [
                'Njegova povijesna gradska vijećnica, Rathaus, povezuje se s vizualnom inspiracijom za Doomstadt, izmišljeni glavni grad Latverije, dom slavnog Marvelova negativca Doktora Dooma.',
                'Da, dobro ste pročitali: renesansna arhitektura Memmingena našla se u priči koja vodi sve do Marvelova svemira i filma Avengers: Doomsday. To je još jedan od razloga zašto se u ovom gradu vrijedi malo bolje zagledati u detalje. Nikad ne znate hoće li vam neka građevina izgledati poznato iz potpuno neočekivanog razloga.',
            ],
            'img' => 'rathaus', 'alt' => 'Renesansna gradska vijećnica (Rathaus) u Memmingenu',
        ],
        'gandalf' => [
            'title' => 'A ako ste ljubitelj Gospodara prstenova, Memmingen ima zanimljivu poveznicu sa svijetom J. R. R. Tolkiena',
            /* Dopušten je samo <em>. */
            'paragraphs' => [
                'Lokalni slikar Josef Madlener autor je slike <em>Der Berggeist</em>, čija je reprodukcija na razglednici bila u Tolkienovu vlasništvu. Na njoj je Tolkien vlastoručno napisao „Origin of Gandalf”, zbog čega se upravo ovo djelo često povezuje s nastankom jednog od najpoznatijih čarobnjaka književnosti.',
                'Memmingen očito ima više popkulturnih poveznica nego što biste očekivali od grada ove veličine.',
            ],
            'polaroid' => ['img' => 'berggeist', 'alt' => 'Slika Der Berggeist Josefa Madlenera', 'caption' => '© Stadt Memmingen/MEWO Kunsthalle', 'pos' => '50% 56%'],
        ],
    ],

    'events' => [
        'title' => 'Od dječje parade do festivala elektroničke glazbe',
        'lead'  => 'Memmingen nije grad koji živi samo u prošlosti. Njegov kalendar događanja pokazuje da se tradicija i suvremena kultura ovdje vrlo dobro nadopunjuju.',
        'autoplay_ms' => 10000,
        'slides' => [
            [
                'id' => 'kinderfest',
                'title' => 'Kinderfest',
                'text'  => 'Jedan od najstarijih i najomiljenijih događaja je Kinderfest, dječji festival koji se održava već više od 440 godina. Djeca pjevaju, plešu i prolaze ulicama povijesne jezgre, a cijeli grad pretvara se u pozornicu na kojoj se susreću generacije. Roditelji i bake i djedovi pritom često ponovno proživljavaju uspomene iz vlastitog djetinjstva.',
                'img' => 'event-kinderfest', 'alt' => 'Djeca u kostimima plešu na Kinderfestu',
            ],
            [
                'id' => 'ikarus',
                'title' => 'Ikarus Festival',
                'text'  => 'Ljubitelji suvremene glazbe mogu pronaći nešto sasvim drugačije na festivalu Ikarus, velikom festivalu elektronske glazbe koji se održava u blizini zračne luke Memmingen. Nekoliko festivalskih pozornica, međunarodni izvođači i tisuće posjetitelja stvaraju atmosferu koja je prilično daleko od mirnih srednjovjekovnih uličica u centru.',
                'img' => 'event-ikarus', 'alt' => 'Publika na festivalu Ikarus',
            ],
            [
                'id' => 'wallenstein',
                'title' => 'Wallenstein-festspiele',
                'text'  => 'A za one koji vole povijest u velikom formatu tu su Wallensteinfestspiele, spektakularne povijesne svečanosti koje se održavaju svake četiri godine. Grad se tada vraća u 1630. godinu, u vrijeme posjeta grofa Wallensteina, a povijesne rekonstrukcije, kostimi i brojni sudionici pretvaraju Memmingen u veliku živu pozornicu.',
                'img' => 'event-wallenstein', 'alt' => 'Povijesna rekonstrukcija na Wallensteinfestspiele',
            ],
        ],
    ],

    'seasons' => [
        'title' => ['Memmingen u četiri godišnja doba:', 'uvijek postoji dobar razlog za dolazak'],
        'lead'  => 'Neki su gradovi najljepši samo u jednoj sezoni. Atmosfera Memmingena mijenja se tijekom godine, a svako godišnje doba donosi novi razlog za posjet.',
        'hint'  => '← POVUCI ZA PROMJENU GODIŠNJEG DOBA →',
        'items' => [
            [
                'id' => 'proljece', 'name' => 'Proljeće', 'range' => 'OŽUJAK – SVIBANJ', 'months' => ['OŽU', 'TRA', 'SVI'],
                'text' => 'U svibnju se održava Memmingen blüht, događanje koje gradske ulice i trgove ispunjava cvijećem, bojama i proljetnim ugođajem.',
                'tags' => ['Memmingen blüht', 'Cvijeće i boje'],
                'img' => 'season-proljece', 'alt' => 'Kostimirani sudionici događanja Memmingen blüht',
                'small' => 'season-proljece-mala', 'small_alt' => 'Par na pozornici događanja Memmingen blüht', 'caption' => 'Memmingen blüht',
            ],
            [
                'id' => 'ljeto', 'name' => 'Ljeto', 'range' => 'LIPANJ – KOLOVOZ', 'months' => ['LIP', 'SRP', 'KOL'],
                'text' => 'Vrijeme je za Fischertag, Kinderfest, kulturno ljeto i koncerte na različitim gradskim lokacijama.',
                'tags' => ['Fischertag', 'Kinderfest', 'Kulturno ljeto', 'Koncerti'],
                'img' => 'season-ljeto', 'alt' => 'Ljetno događanje u Memmingenu',
                'small' => 'season-ljeto-mala', 'small_alt' => 'Fischertag i Kinderfest', 'caption' => 'Fischertag i Kinderfest',
            ],
            [
                'id' => 'jesen', 'name' => 'Jesen', 'range' => 'RUJAN – STUDENI', 'months' => ['RUJ', 'LIS', 'STU'],
                'text' => 'Tradicionalni gradski sajam, regionalni specijaliteti i festival vina na Weinmarktu donose živahnu atmosferu u povijesnu jezgru.',
                'tags' => ['Gradski sajam', 'Regionalni specijaliteti', 'Festival vina'],
                'img' => 'season-jesen', 'alt' => 'Jesenski sajam u povijesnoj jezgri',
                'small' => 'marquee-a68', 'small_alt' => 'Weinmarkt', 'caption' => 'Weinmarkt',
            ],
            [
                'id' => 'zima', 'name' => 'Zima', 'range' => 'PROSINAC – VELJAČA', 'months' => ['PRO', 'SIJ', 'VEL'],
                'text' => 'Advent je možda i najromantičnije vrijeme za posjet. Božićni sajam na Marktplatzu, miris kuhanog vina i osvijetljene povijesne kuće pretvaraju grad u pravu zimsku razglednicu.',
                'tags' => ['Advent', 'Božićni sajam', 'Kuhano vino'],
                'img' => 'video-poster', 'alt' => 'Božićni sajam ispred gradske vijećnice',
                'small' => 'season-zima-mala', 'small_alt' => 'Božićni sajam na Marktplatzu', 'caption' => 'Božićni sajam na Marktplatzu',
            ],
        ],
    ],

    /*
     * Karta je statična slika (OSM, © OpenStreetMap contributors) — nema vanjskih tile servera.
     * x/y su vrh markera u postocima podloge (1536 × 1024 px).
     */
    'trips' => [
        'title' => 'A ako poželite istražiti i okolicu…',
        'lead'  => 'Memmingen je sjajno odredište za city break, ali i odlična baza za istraživanje jednog od najljepših dijelova Njemačke. Njegova lokacija u srcu regije Allgäu omogućuje vam da u nekoliko dana kombinirate gradske šetnje, prirodu, jezera i neke od najpoznatijih bavarskih atrakcija. Upravo je ta kombinacija možda i najveća prednost Memmingena: možete ga odabrati kao glavno odredište za vikend, ali i kao polaznu točku za višednevno istraživanje Bavarske i Allgäua.',
        'home' => ['name' => 'Memmingen', 'x' => 41.34, 'y' => 50.20],
        'places' => [
            ['id' => 'neuschwanstein', 'name' => 'Dvorac Neuschwanstein', 'kicker' => 'DVORAC · IZLET IZ MEMMINGENA', 'text' => 'Bajkoviti dvorac koji izgleda kao da je upravo izašao iz Disneyjeva filma.', 'credit' => '', 'img' => 'popup-neuschwanstein', 'x' => 54.82, 'y' => 72.95],
            ['id' => 'alpe', 'name' => 'Allgäu Alpe', 'kicker' => 'PRIRODA · IZLET IZ MEMMINGENA', 'text' => 'Planinski pejzaži, pješačke staze i priroda koja oduzima dah.', 'credit' => '', 'img' => 'popup-alpe', 'x' => 43.68, 'y' => 80.66],
            ['id' => 'bodensko-jezero', 'name' => 'Bodensko jezero', 'kicker' => 'JEZERO · IZLET IZ MEMMINGENA', 'text' => 'Savršeno za opušten izlet uz vodu i posjet slikovitim gradićima.', 'credit' => 'Foto: JoachimKohler-HB, CC BY-SA 4.0, Wikimedia Commons', 'img' => 'popup-bodensko', 'x' => 24.48, 'y' => 70.61],
            ['id' => 'ulm', 'name' => 'Ulm', 'kicker' => 'GRAD · IZLET IZ MEMMINGENA', 'text' => 'Grad poznat po impozantnoj gotičkoj katedrali i povijesnoj jezgri.', 'credit' => 'Foto: Franzfoto, CC BY-SA 3.0, Wikimedia Commons', 'img' => 'popup-ulm', 'x' => 36.85, 'y' => 28.22],
            ['id' => 'munchen', 'name' => 'München', 'kicker' => 'METROPOLA · IZLET IZ MEMMINGENA', 'text' => 'Za one koji žele doživjeti veliku bavarsku metropolu.', 'credit' => 'Foto: Strubbl, CC BY-SA 4.0, Wikimedia Commons', 'img' => 'popup-munchen', 'x' => 74.35, 'y' => 42.19],
            ['id' => 'legoland', 'name' => 'LEGOLAND Deutschland', 'kicker' => 'ZA OBITELJ · IZLET IZ MEMMINGENA', 'text' => 'Odlična ideja za obiteljski izlet.', 'credit' => 'Foto: GT1976, CC BY-SA 4.0, Wikimedia Commons', 'img' => 'popup-legoland', 'x' => 44.14, 'y' => 26.76],
        ],
    ],

    'closing' => [
        'text'      => 'Za upoznavanje ovog dijela Bavarske neće trebati ni veliki planovi ni duga putovanja. Ponekad je dovoljno ostati u gradu u koji ste upravo sletjeli, prošetati njegovim slikovitim ulicama, otkriti priče skrivene iza starih pročelja i zastati uz gradski potok. Memmingen je upravo takvo mjesto, dovoljno malen da ga upoznate laganom šetnjom, a dovoljno poseban da vas iznenadi na svakom koraku. I zato ga sljedeći put nemojte samo odabrati kao mjesto slijetanja.',
        'highlight' => 'Odaberite ga kao odredište.',
        'photo'     => ['img' => 'marktplatz', 'alt' => 'Pun Marktplatz za vrijeme ljetnog festivala'],
    ],

    'footer' => [
        'copyright' => '© 2026 Presshaus',
        'top'       => '↑  NATRAG NA VRH',
    ],
];
