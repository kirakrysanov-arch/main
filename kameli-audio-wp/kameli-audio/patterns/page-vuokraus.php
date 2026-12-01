<?php
/**
 * Title: Sivu: Laitevuokraus
 * Slug: kameli-audio/page-vuokraus
 * Categories: kameli-audio
 * Post Types: page
 * Block Types: core/post-content
 * Viewport Width: 1280
 *
 * @package kameli-audio
 */

echo kameli_audio_hero( 'Laitevuokraus', 'Äänentoiston vuokraus', 'Vuokraa PA-järjestelmä, mikseri ja mikrofonit tapahtumaan – toimitettuna ja asennettuna, ja tarvittaessa ääniteknikon kanssa.', true );

echo kameli_audio_service_rows(
	'Vuokrattava kalusto',
	array(
		array(
			'PA-järjestelmät ja kaiuttimet',
			'Pienestä puhejärjestelmästä isompaan konsertti- ja juhlaäänentoistoon. Esimerkkejä kalustostamme:',
			array(
				'dB Technologies DVA Mini -linjaryhmä ja DVA KS10 -subwooferit',
				'Yamaha DXR8 -aktiivikaiuttimet',
				'dB Technologies ES503 -pilarikaiutin ja Bose S1 Pro -kaiuttimet pienempiin tilaisuuksiin',
				'dB Technologies LVX XM15 -lavamonitorit',
			)
		),
		array(
			'Mikserit',
			'Digitaalimikserit puheisiin, bändeille ja isompiin tuotantoihin.',
			array(
				'Allen & Heath SQ6 -digitaalimikseri ja DX168-lavarasiat',
				'Allen & Heath QU-PAC -räkkimikseri iPad-ohjauksella',
			)
		),
		array(
			'Mikrofonit ja korvamonitorit',
			'Langattomat ja langalliset mikrofonit puheisiin, juontoon, lauluun ja soittimille.',
			array(
				'Langattomat Beyerdynamic TG500 -käsimikrofonit',
				'Laaja valikoima Shure-, Sennheiser-, Beyerdynamic- ja sE Electronics -mikrofoneja',
				'Sennheiser EW G4- ja dB Technologies DEM 30 -korvamonitorit',
			),
			'Kalusto kehittyy jatkuvasti – kysy myös laajemmasta kokonaisuudesta.'
		),
		array(
			'Näin vuokraus toimii',
			'Saat tilaisuuteen sopivan kaluston ja selkeän hinnan etukäteen.',
			array(
				'Kerro tapahtuman päivä, paikka, yleisömäärä ja ohjelma',
				'Suosittelemme tilaan ja tilaisuuteen sopivan kaluston ja teemme tarjouksen',
				'Toimitamme ja asennamme kaluston – tai sovitaan noudosta',
				'Halutessasi ääniteknikko hoitaa äänen koko tilaisuuden ajan',
			)
		),
	)
);

echo kameli_audio_section_open( 'vaalea' )
	. kameli_audio_section_head( 'Usein kysyttyä', 'Äänentoiston vuokraus – usein kysyttyä' )
	. kameli_audio_heading( 'Voiko kaluston vuokrata ilman ääniteknikkoa?', 3 )
	. kameli_audio_paragraph( 'Kyllä. Käymme kaluston käytön läpi luovutuksen yhteydessä. Isompiin tilaisuuksiin suosittelemme ääniteknikkoa, jotta ääni toimii koko tilaisuuden ajan.' )
	. kameli_audio_heading( 'Toimitatteko kaluston paikalle?', 3 )
	. kameli_audio_paragraph( 'Kyllä. Toimitamme ja asennamme kaluston Uudellamaalla ja sen ulkopuolella, ja haemme sen tilaisuuden jälkeen.' )
	. kameli_audio_heading( 'Paljonko äänentoiston vuokraus maksaa?', 3 )
	. kameli_audio_paragraph( 'Hinta riippuu kalustosta, vuokra-ajasta sekä siitä, tarvitaanko toimitus, asennus ja teknikko. Pyydä tarjous, niin saat hinnan etukäteen.' )
	. kameli_audio_section_close();

echo kameli_audio_why_us();
echo kameli_audio_cta( 'Tarvitsetko äänentoistolaitteet tapahtumaan?', 'Kerro päivä, paikka ja yleisömäärä, niin teemme tarjouksen.' );
echo kameli_audio_contact_section();
