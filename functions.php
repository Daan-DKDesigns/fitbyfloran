<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'FBF_VERSION', '1.4.2' );

/**
 * Onderhoudsmodus: bezoekers zien "Binnenkort live", ingelogde beheerders de echte site.
 * Aan/uit via Fit by Floran → Site-instellingen → "Onderhoudsmodus" (standaard aan).
 * FBF_MAINTENANCE in wp-config.php gaat altijd voor, mocht het admin onbereikbaar zijn.
 */
function fbf_onderhoud_aan() {
	if ( defined( 'FBF_MAINTENANCE' ) ) {
		return (bool) FBF_MAINTENANCE;
	}
	$waarde = get_option( 'options_onderhoudsmodus', null ); // Zo slaat ACF een veld op een opties-pagina op.
	return null === $waarde ? true : (bool) $waarde;
}

/** Theme setup */
function fbf_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 86, 'width' => 300, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array( 'primary' => __( 'Hoofdmenu', 'fitbyfloran' ) ) );
}
add_action( 'after_setup_theme', 'fbf_setup' );

/** Enqueue styles/scripts */
function fbf_assets() {
	wp_enqueue_style( 'fbf-style', get_stylesheet_uri(), array(), FBF_VERSION );
	wp_enqueue_script( 'fbf-main', get_template_directory_uri() . '/assets/js/main.js', array(), FBF_VERSION, true );
	wp_enqueue_script( 'fbf-motion', get_template_directory_uri() . '/assets/js/motion.js', array(), FBF_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'fbf_assets' );

/**
 * Micro-animaties alleen aanzetten als JavaScript werkt en de bezoeker geen "beweging beperken"
 * heeft ingesteld. Staat vroeg in de <head>, zodat de hero-animatie meteen goed start.
 */
add_action( 'wp_head', function () {
	echo "<script>if(!window.matchMedia||!matchMedia('(prefers-reduced-motion: reduce)').matches){document.documentElement.classList.add('fbf-anim')}</script>\n";
}, 1 );

/** Favicon uit het thema, zolang er geen site-icoon is ingesteld via Aanpassen → Site-identiteit. */
function fbf_favicon_fallback() {
	if ( has_site_icon() ) {
		return;
	}
	$dir = get_template_directory_uri() . '/assets/images/';
	echo '<link rel="icon" href="' . esc_url( $dir . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $dir . 'favicon.png' ) . '" type="image/png" sizes="512x512">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $dir . 'favicon.png' ) . '">' . "\n";
}
add_action( 'wp_head', 'fbf_favicon_fallback' );
add_action( 'login_head', 'fbf_favicon_fallback' );

/**
 * Kleine helper: haalt een ACF-veld op met fallback-tekst, zodat de site
 * er ook goed uitziet voordat iemand de velden heeft ingevuld.
 */
function fbf_field( $selector, $default = '', $post_id = false ) {
	// Site-instellingen (menu-item "Fit by Floran") staan als gewone opties, ook zonder ACF Pro.
	if ( 'option' === $post_id ) {
		$value = get_option( 'options_' . $selector, '' );
		return ( $value !== null && $value !== '' ) ? $value : $default;
	}
	if ( function_exists( 'get_field' ) ) {
		$value = get_field( $selector, $post_id );
		if ( $value !== null && $value !== '' ) {
			return $value;
		}
	}
	return $default;
}

require_once get_template_directory() . '/inc/instellingen.php';
require_once get_template_directory() . '/inc/blokken.php';
require_once get_template_directory() . '/inc/content.php';
require_once get_template_directory() . '/inc/mail.php';
require_once get_template_directory() . '/inc/aanvragen.php';
require_once get_template_directory() . '/inc/security.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/llms.php';

/**
 * Prijsopgaves: eigen menu-item in het WP-admin. Elk pakket (traject/membership) is
 * een los item met titel, prijs en inhoud, en verschijnt als prijskaart in de sectie
 * "Diensten" op de voorpagina. De volgorde stel je in via "Volgorde" bij het item.
 */
function fbf_register_prijsopgave_cpt() {
	register_post_type( 'prijsopgave', array(
		'labels'              => array(
			'name'               => 'Prijsopgaves',
			'singular_name'      => 'Prijsopgave',
			'menu_name'          => 'Prijsopgaves',
			'add_new'            => 'Nieuwe prijsopgave',
			'add_new_item'       => 'Nieuwe prijsopgave toevoegen',
			'edit_item'          => 'Prijsopgave bewerken',
			'new_item'           => 'Nieuwe prijsopgave',
			'all_items'          => 'Alle prijsopgaves',
			'search_items'       => 'Prijsopgaves zoeken',
			'not_found'          => 'Geen prijsopgaves gevonden',
			'not_found_in_trash' => 'Geen prijsopgaves in de prullenbak',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'has_archive'         => false,
		'rewrite'             => false,
		'menu_icon'           => 'dashicons-money-alt',
		'menu_position'       => 21,
		'supports'            => array( 'title', 'page-attributes' ),
		'capability_type'     => 'page',
	) );
}
add_action( 'init', 'fbf_register_prijsopgave_cpt' );

/** Titelveld in het admin: "Naam van het pakket". */
function fbf_prijsopgave_title_placeholder( $title, $post ) {
	return 'prijsopgave' === $post->post_type ? 'Naam van het pakket, bijv. Recovery Program' : $title;
}
add_filter( 'enter_title_here', 'fbf_prijsopgave_title_placeholder', 10, 2 );

/** Overzicht in het admin: prijs en uitgelicht naast de titel, gesorteerd op volgorde. */
function fbf_prijsopgave_columns( $columns ) {
	return array(
		'cb'               => $columns['cb'],
		'title'            => 'Pakket',
		'fbf_prijs'        => 'Prijs',
		'fbf_uitgelicht'   => 'Uitgelicht',
		'fbf_volgorde'     => 'Volgorde',
	);
}
add_filter( 'manage_prijsopgave_posts_columns', 'fbf_prijsopgave_columns' );

function fbf_prijsopgave_column_content( $column, $post_id ) {
	if ( 'fbf_prijs' === $column ) {
		echo esc_html( trim( get_post_meta( $post_id, 'prijs', true ) . ' ' . get_post_meta( $post_id, 'prijs_periode', true ) ) );
	} elseif ( 'fbf_uitgelicht' === $column ) {
		echo get_post_meta( $post_id, 'uitgelicht', true ) ? '&#9733;' : '&ndash;';
	} elseif ( 'fbf_volgorde' === $column ) {
		echo esc_html( (string) get_post_field( 'menu_order', $post_id ) );
	}
}
add_action( 'manage_prijsopgave_posts_custom_column', 'fbf_prijsopgave_column_content', 10, 2 );

function fbf_prijsopgave_admin_order( $query ) {
	if ( is_admin() && $query->is_main_query() && 'prijsopgave' === $query->get( 'post_type' ) && ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
	}
}
add_action( 'pre_get_posts', 'fbf_prijsopgave_admin_order' );

/**
 * Alle gepubliceerde prijsopgaves, klaar voor de voorpagina.
 * Leest gewone post-meta, dus werkt ook als ACF (tijdelijk) niet actief is.
 */
function fbf_get_prijsopgaves() {
	$posts = get_posts( array(
		'post_type'      => 'prijsopgave',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );

	$items = array();
	foreach ( $posts as $post ) {
		$kenmerken = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $post->ID, 'kenmerken', true ) );
		$items[]   = array(
			'titel'         => $post->post_title,
			'beschrijving'  => (string) get_post_meta( $post->ID, 'beschrijving', true ),
			'vanaf_label'   => (string) get_post_meta( $post->ID, 'vanaf_label', true ),
			'prijs'         => (string) get_post_meta( $post->ID, 'prijs', true ),
			'prijs_periode' => (string) get_post_meta( $post->ID, 'prijs_periode', true ),
			'kenmerken'     => array_values( array_filter( array_map( 'trim', $kenmerken ), 'strlen' ) ),
			'uitgelicht'    => (bool) get_post_meta( $post->ID, 'uitgelicht', true ),
			'badge_tekst'   => (string) get_post_meta( $post->ID, 'badge_tekst', true ),
			'knop_tekst'    => (string) get_post_meta( $post->ID, 'knop_tekst', true ),
			'knop_link'     => (string) get_post_meta( $post->ID, 'knop_link', true ),
		);
	}
	return $items;
}

/** De vier pakketten uit de goedgekeurde demo, als startinhoud voor het admin. */
function fbf_default_prijsopgaves() {
	return array(
		array(
			'titel' => 'Recovery Program', 'beschrijving' => 'Voor sporters die willen herstellen én sterker terug willen keren.',
			'prijs' => '€495', 'prijs_periode' => '', 'uitgelicht' => 0, 'badge_tekst' => '', 'knop_tekst' => 'Meer informatie',
			'kenmerken' => array( 'Uitgebreide intake & fysieke screening', 'Persoonlijk behandelplan', 'Individueel oefenprogramma', 'Hands-on behandelingen', 'Wekelijkse evaluaties', 'WhatsApp-ondersteuning', 'Return-to-Performance Assessment', 'Eindrapport met advies' ),
		),
		array(
			'titel' => 'Basic Performance Membership', 'beschrijving' => 'Structurele begeleiding voor ambitieuze sporters die continu willen blijven ontwikkelen.',
			'prijs' => '€149', 'prijs_periode' => 'p.m.', 'uitgelicht' => 0, 'badge_tekst' => '', 'knop_tekst' => 'Meer informatie',
			'kenmerken' => array( '1 fysieke sessie per maand', 'Persoonlijk trainingsprogramma', 'Online check-in 1u per week', 'Chatondersteuning 1u per week', 'Belastingmanagement basis' ),
		),
		array(
			'titel' => 'Plus Performance Membership', 'beschrijving' => 'Meer begeleiding, meer inzicht en meer ruimte voor structurele ontwikkeling.',
			'prijs' => '€349', 'prijs_periode' => 'p.m.', 'uitgelicht' => 0, 'badge_tekst' => '', 'knop_tekst' => 'Meer informatie',
			'kenmerken' => array( '1 fysieke sessie per maand', 'Trainingsprogramma maandelijks aanpasbaar', 'Online check-in op werkdagen', 'Chatondersteuning op werkdagen', 'Belastingmanagement plus', 'Voortgangsrapportages', 'Toegang tot de community' ),
		),
		array(
			'titel' => 'Premium High Performance Membership', 'beschrijving' => 'Exclusieve één-op-één begeleiding voor topsporters en atleten die niets aan het toeval overlaten.',
			'prijs' => '€449', 'prijs_periode' => 'p.m.', 'uitgelicht' => 1, 'badge_tekst' => 'HIGH PERFORMANCE', 'knop_tekst' => 'Plan je intake',
			'kenmerken' => array( '2 fysieke sessies per maand', 'Prioriteit bij afspraken', 'Persoonlijk trainingsprogramma onbeperkt', 'Personal Performance Decision System', 'Onbeperkte WhatsApp-support', "Analyse van trainings- en wedstrijdvideo's", 'Wedstrijd- en weekplanning', 'Toegang tot de community', 'Uitgebreide eindrapportages' ),
		),
	);
}

/** Voegt de ACF-veldverwijzingen toe (_veldnaam => veldsleutel), zoals ACF zelf ook opslaat. */
function fbf_prijsopgave_meta( $values ) {
	$keys = array(
		'beschrijving'  => 'field_fbf_prijs_beschrijving',
		'vanaf_label'   => 'field_fbf_prijs_vanaf_label',
		'prijs'         => 'field_fbf_prijs_prijs',
		'prijs_periode' => 'field_fbf_prijs_periode',
		'kenmerken'     => 'field_fbf_prijs_kenmerken',
		'uitgelicht'    => 'field_fbf_prijs_uitgelicht',
		'badge_tekst'   => 'field_fbf_prijs_badge_tekst',
		'knop_tekst'    => 'field_fbf_prijs_knop_tekst',
		'knop_link'     => 'field_fbf_prijs_knop_link',
	);
	foreach ( $keys as $name => $key ) {
		if ( array_key_exists( $name, $values ) ) {
			$values[ '_' . $name ] = $key;
		}
	}
	return $values;
}

/**
 * Eenmalig: maak de vier demo-pakketten aan als prijsopgave-items, zodat de klant ze
 * direct kan aanpassen. Gebeurt alleen als er nog geen enkele prijsopgave bestaat.
 */
function fbf_seed_prijsopgaves() {
	if ( get_option( 'fbf_prijsopgaves_seeded' ) || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	update_option( 'fbf_prijsopgaves_seeded', 1, false );

	$bestaand = get_posts( array( 'post_type' => 'prijsopgave', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( $bestaand ) {
		return;
	}

	foreach ( fbf_default_prijsopgaves() as $volgorde => $pakket ) {
		wp_insert_post( array(
			'post_type'   => 'prijsopgave',
			'post_status' => 'publish',
			'post_title'  => $pakket['titel'],
			'menu_order'  => $volgorde + 1,
			'meta_input'  => fbf_prijsopgave_meta( array(
				'beschrijving'  => $pakket['beschrijving'],
				'vanaf_label'   => 'Vanaf',
				'prijs'         => $pakket['prijs'],
				'prijs_periode' => $pakket['prijs_periode'],
				'kenmerken'     => implode( "\n", $pakket['kenmerken'] ),
				'uitgelicht'    => $pakket['uitgelicht'],
				'badge_tekst'   => $pakket['badge_tekst'],
				'knop_tekst'    => $pakket['knop_tekst'],
				'knop_link'     => '#contact',
			) ),
		) );
	}
}
add_action( 'admin_init', 'fbf_seed_prijsopgaves' );

/**
 * ACF-veldgroepen automatisch registreren via code ("Local JSON"-methode).
 * Bewust niet via de handmatige import-knop: die is in recentere ACF-versies
 * (6.1+) kwetsbaar voor een fatale fout bij handmatig samengestelde JSON-bestanden.
 * Deze route leest hetzelfde JSON-bestand in en werkt stabiel op elke ACF-versie.
 * De velden verschijnen automatisch zodra ACF actief is, zonder handmatige import.
 */
function fbf_register_acf_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$json_path = get_template_directory() . '/acf-fields-fitbyfloran.json';
	if ( ! file_exists( $json_path ) ) {
		return;
	}
	$groups = json_decode( file_get_contents( $json_path ), true );
	if ( ! is_array( $groups ) ) {
		return;
	}
	foreach ( $groups as $group ) {
		acf_add_local_field_group( $group );
	}
}
add_action( 'acf/init', 'fbf_register_acf_fields', 20 );

/**
 * Bij een foto-veld met al een foto toont ACF het potloodje (andere foto kiezen) en het kruisje
 * (weghalen) pas als je met de muis over de foto gaat. Altijd tonen, zodat het te vinden is.
 */
add_action( 'acf/input/admin_head', function () {
	echo '<style>.acf-image-uploader .image-wrap .acf-actions.-hover{display:block;opacity:1;visibility:visible}</style>';
} );

/**
 * Voorpagina bewerken: geen blokeditor en geen leeg tekstvak, want alle inhoud komt uit de
 * velden (in tabbladen per sectie). Zo ziet Floran direct alles wat hij kan aanpassen,
 * in plaats van een lege editor met de velden helemaal onderaan.
 */
function fbf_is_voorpagina_bewerken( $post_id ) {
	$front = (int) get_option( 'page_on_front' );
	return $front && (int) $post_id === $front;
}

add_filter( 'use_block_editor_for_post', function ( $use, $post ) {
	return ( $post && fbf_is_voorpagina_bewerken( $post->ID ) ) ? false : $use;
}, 10, 2 );

add_action( 'add_meta_boxes_page', function ( $post ) {
	if ( fbf_is_voorpagina_bewerken( $post->ID ) ) {
		remove_post_type_support( 'page', 'editor' );
	}
} );

add_action( 'edit_form_after_title', function ( $post ) {
	if ( ! fbf_is_voorpagina_bewerken( $post->ID ) ) {
		return;
	}
	echo '<div class="notice notice-info inline" style="margin:12px 0"><p><strong>Dit is de voorpagina.</strong> Kies hieronder links een onderdeel (bijv. <em>Over Floran</em>) en pas de teksten en foto\'s aan. Klik daarna rechts op <strong>Bijwerken</strong>. De kaarten van Aanpak, Specialisaties, Samenwerkingen en de prijzen beheer je via hun eigen menu-items links in het admin.</p></div>';
} );

/**
 * Melding in het admin zolang ACF niet actief is: de site werkt ook zonder,
 * met de ingebouwde voorbeeldteksten, maar zonder ACF kan Floran niets aanpassen.
 */
function fbf_admin_notice_acf() {
	if ( ! current_user_can( 'activate_plugins' ) || function_exists( 'get_field' ) ) {
		return;
	}
	$install_url = admin_url( 'plugin-install.php?s=Advanced+Custom+Fields&tab=search&type=term' );
	?>
	<div class="notice notice-warning is-dismissible">
		<p><strong>Fit by Floran-thema:</strong> Aanbevolen plugin <strong>Advanced Custom Fields (ACF)</strong> is nog niet actief. Nodig om de hero, de teksten en de prijsopgaves te beheren via het WP-admin.</p>
		<p><a href="<?php echo esc_url( $install_url ); ?>">Plugin installeren / activeren</a></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'fbf_admin_notice_acf' );

/**
 * Ankerlinks (/#aanpak, /#diensten, ...) wijzen allemaal naar de voorpagina, waardoor
 * WordPress ze allemaal als "huidige pagina" markeert en het hele menu goud kleurt.
 */
function fbf_nav_anchor_classes( $classes, $item ) {
	if ( false !== strpos( (string) $item->url, '#' ) ) {
		$classes = array_diff( $classes, array( 'current-menu-item', 'current_page_item' ) );
	}
	return $classes;
}
add_filter( 'nav_menu_css_class', 'fbf_nav_anchor_classes', 10, 2 );

function fbf_nav_anchor_atts( $atts, $item ) {
	if ( false !== strpos( (string) $item->url, '#' ) ) {
		unset( $atts['aria-current'] );
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'fbf_nav_anchor_atts', 10, 2 );

/** Fallback hoofdmenu zolang er nog geen WP-menu is aangemaakt. */
function fbf_default_menu( $args = array() ) {
	$class = ! empty( $args['menu_class'] ) ? $args['menu_class'] : '';
	$home  = esc_url( home_url( '/' ) );
	echo '<ul' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>
		<li><a href="' . $home . '#aanpak">Aanpak</a></li>
		<li><a href="' . $home . '#diensten">Diensten</a></li>
		<li><a href="' . $home . '#resultaten">Resultaten</a></li>
		<li><a href="' . $home . '#contact">Contact</a></li>
		<li><a href="' . $home . '#contact" class="nav-cta">Plan je intake</a></li>
	</ul>';
}

function fbf_contact_email() {
	return fbf_field( 'contact_email', 'info@fitbyfloran.nl', 'option' );
}

/**
 * Eenmalig: een oud adres in Site-instellingen vervangen door info@fitbyfloran.nl.
 * Alleen als daar nog precies een van de oude adressen staat; een zelf ingevuld ander adres blijft staan.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'fbf_email_bijgewerkt_nl' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	update_option( 'fbf_email_bijgewerkt_nl', 1, false );
	$oude_adressen = array( 'fitbyfloran@hotmail.com', 'info@fitbyfloran.com' );
	if ( in_array( strtolower( trim( (string) get_option( 'options_contact_email' ) ) ), $oude_adressen, true ) ) {
		update_option( 'options_contact_email', 'info@fitbyfloran.nl' );
	}
} );

/** Altijd zichtbaar in de adminbalk of de onderhoudsmodus aan staat, met een link naar de schakelaar. */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$aan = fbf_onderhoud_aan();
	$bar->add_node( array(
		'id'    => 'fbf-onderhoud',
		'title' => $aan ? '&#9679; Onderhoudsmodus AAN' : '&#9679; Site is live',
		'href'  => admin_url( 'admin.php?page=fbf-options' ),
		'meta'  => array(
			'title' => $aan ? 'Bezoekers zien "Binnenkort live". Klik om dit te wijzigen.' : 'Bezoekers zien de echte site. Klik om de onderhoudsmodus aan te zetten.',
			'html'  => '<style>#wp-admin-bar-fbf-onderhoud>.ab-item{color:' . ( $aan ? '#f0b849' : '#7ad03a' ) . '!important}</style>',
		),
	) );
}, 100 );

function fbf_contact_phone() {
	return fbf_field( 'contact_telefoon', '06 3428 0140', 'option' );
}

function fbf_tel_href( $display ) {
	$digits = preg_replace( '/[^0-9+]/', '', (string) $display );
	if ( $digits === '' ) {
		return '';
	}
	if ( strpos( $digits, '+' ) === 0 ) {
		return 'tel:' . $digits;
	}
	if ( strpos( $digits, '00' ) === 0 ) {
		return 'tel:+' . substr( $digits, 2 );
	}
	if ( strpos( $digits, '0' ) === 0 ) {
		return 'tel:+31' . substr( $digits, 1 );
	}
	return 'tel:+' . $digits;
}

function fbf_whatsapp_url() {
	$number  = preg_replace( '/[^0-9]/', '', (string) fbf_field( 'whatsapp_nummer', '31634280140', 'option' ) );
	$message = fbf_field( 'whatsapp_bericht', 'Hallo, ik wil graag een gratis intake plannen', 'option' );
	return 'https://wa.me/' . $number . '?text=' . rawurlencode( $message );
}

/** Eenvoudige lijn-iconen (SVG) voor contact en socials, in de kleur van de tekst. */
function fbf_icoon( $naam, $maat = 18 ) {
	$paden = array(
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'telefoon'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'whatsapp'  => '<path d="M3.5 20.5 5 16a8.5 8.5 0 1 1 3 3z"/><path d="M9 9.5c.3 2.4 2.1 4.2 4.5 4.5l1-1.3 2 .8-.3 1.6c-.2.6-.8 1-1.4.9-3.6-.5-6.3-3.2-6.8-6.8-.1-.6.3-1.2.9-1.4l1.6-.3.8 2z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6" fill="currentColor"/>',
		'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4M12 10v7"/>',
	);
	if ( ! isset( $paden[ $naam ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="icoon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		(int) $maat,
		$paden[ $naam ]
	);
}

/**
 * Het intakeformulier afronden. Verstuurd via JavaScript (fbf_ajax=1): een kort JSON-antwoord,
 * zodat de pagina niet herlaadt en niet opnieuw scrolt. Zonder JavaScript: terug naar de pagina
 * met de melding, zoals voorheen.
 */
function fbf_contact_afronden( $status ) {
	if ( ! empty( $_POST['fbf_ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_send_json( array( 'status' => $status ) );
	}
	wp_safe_redirect( home_url( '/?contact=' . $status . '#contact' ) );
	exit;
}

function fbf_process_contact_form() {

	if ( ! isset( $_POST['fbf_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fbf_contact_nonce'] ) ), 'fbf_contact' ) ) {
		fbf_contact_afronden( 'fout' );
	}

	// Spam krijgt dezelfde "verzonden"-melding, zodat een robot niet leert wat er misging.
	if ( fbf_is_spam() ) {
		fbf_contact_afronden( 'verzonden' );
	}

	$naam      = isset( $_POST['fbf_naam'] ) ? sanitize_text_field( wp_unslash( $_POST['fbf_naam'] ) ) : '';
	$email     = isset( $_POST['fbf_email'] ) ? sanitize_email( wp_unslash( $_POST['fbf_email'] ) ) : '';
	$telefoon  = isset( $_POST['fbf_telefoon'] ) ? sanitize_text_field( wp_unslash( $_POST['fbf_telefoon'] ) ) : '';
	$bericht   = isset( $_POST['fbf_bericht'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fbf_bericht'] ) ) : '';
	$hulpvraag = isset( $_POST['fbf_hulpvraag'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['fbf_hulpvraag'] ) ), 0, 100 ) : '';
	$naam      = str_replace( array( "\r", "\n" ), '', $naam );

	// Naam en e-mail zijn verplicht, en óf een keuze óf een toelichting.
	if ( $naam === '' || ! is_email( $email ) || ( $hulpvraag === '' && $bericht === '' ) ) {
		fbf_contact_afronden( 'fout' );
	}

	// Een naam met een link erin is reclame: stil weigeren, net als andere spam.
	if ( preg_match( '#https?://|www\.#i', $naam ) ) {
		fbf_contact_afronden( 'verzonden' );
	}
	$naam = mb_substr( $naam, 0, 80 );

	// Alleen keuzes uit de vaste lijst tellen als hulpvraag.
	$toegestaan = array();
	foreach ( fbf_hulpvragen() as $opties ) {
		$toegestaan = array_merge( $toegestaan, $opties );
	}
	if ( $hulpvraag !== '' && ! in_array( $hulpvraag, $toegestaan, true ) ) {
		$hulpvraag = '';
		if ( $bericht === '' ) {
			fbf_contact_afronden( 'fout' );
		}
	}

	$gegevens = array(
		'naam'      => $naam,
		'email'     => $email,
		'telefoon'  => $telefoon,
		'hulpvraag' => $hulpvraag,
		'bericht'   => $bericht,
	);

	// 0. Altijd eerst bewaren in het admin (Intake-aanvragen): zo gaat er nooit een aanvraag verloren.
	$bewaard = fbf_aanvraag_bewaren( $gegevens );

	// 1. De aanvraag naar Floran (adres uit Site-instellingen). "Beantwoorden" gaat naar de bezoeker.
	list( $onderwerp, $html, $tekst ) = fbf_mail_aanvraag( $gegevens );
	$sent = fbf_mail_versturen( fbf_contact_email(), $onderwerp, $html, $tekst, $naam . ' <' . $email . '>' );
	if ( $sent ) {
		delete_option( 'fbf_mail_fout' ); // Mail werkt (weer): de foutmelding in het admin mag weg.
		if ( $bewaard ) {
			update_post_meta( $bewaard, 'fbf_mail_ok', '1' );
		}
	}

	// 2. Bevestiging naar de bezoeker: alleen als de aanvraag goed is verstuurd,
	//    en hooguit één keer per 10 minuten per e-mailadres.
	if ( $sent ) {
		$slot = 'fbf_bevestigd_' . md5( strtolower( $email ) );
		if ( ! get_transient( $slot ) ) {
			set_transient( $slot, 1, 10 * MINUTE_IN_SECONDS );
			list( $onderwerp, $html, $tekst ) = fbf_mail_bevestiging( $gegevens );
			fbf_mail_versturen( $email, $onderwerp, $html, $tekst, 'Fit by Floran <' . fbf_contact_email() . '>' );
		}
	}

	// Alleen "verzonden" als de e-mail echt is verstuurd. Mislukt de mail, dan krijgt de bezoeker
	// een foutmelding (met WhatsApp als alternatief); de aanvraag staat wel als back-up in het admin.
	fbf_contact_afronden( $sent ? 'verzonden' : 'fout' );
}
add_action( 'admin_post_fbf_contact', 'fbf_process_contact_form' );
add_action( 'admin_post_nopriv_fbf_contact', 'fbf_process_contact_form' );

function fitbyfloran_maintenance_mode() {
	// robots.txt en favicon.ico blijven bereikbaar, ook voor zoekmachines tijdens het onderhoud.
	if ( ! fbf_onderhoud_aan() || is_admin() || is_robots() || is_favicon() || current_user_can( 'manage_options' ) ) {
		return;
	}

	// 503 + Retry-After: zoekmachines weten zo dat de site tijdelijk niet beschikbaar is.
	status_header( 503 );
	header( 'Retry-After: 3600' );
	nocache_headers();

	include get_template_directory() . '/maintenance.php';
	exit;
}
add_action( 'template_redirect', 'fitbyfloran_maintenance_mode' );

/**
 * Fit by Floran - Custom WordPress Login
 */

function fitbyfloran_get_login_logo() {
	return get_template_directory_uri() . '/assets/images/logo.svg';
}

function fitbyfloran_custom_login_styles() {

    $logo_url = fitbyfloran_get_login_logo();
    ?>

    <style>

        /* ==================================================
           BASIS
        ================================================== */

        html,
        body.login {
            background: #FCF9EA !important;
        }

        body.login {
            min-height: 100vh;
        }


        /* ==================================================
           LOGIN CONTAINER
        ================================================== */

        #login {
            width: 100% !important;
            max-width: 400px !important;

            padding: 45px 20px 25px !important;

            margin: 0 auto !important;
        }


        /* ==================================================
           LOGO
        ================================================== */

        .login h1 {
            margin: 0 0 30px !important;
            padding: 0 !important;
        }

        .login h1 a {

            background-image: url('<?php echo esc_url( $logo_url ); ?>') !important;

            background-size: contain !important;
            background-repeat: no-repeat !important;
            background-position: center !important;

            width: 100% !important;
            height: 130px !important;

            margin: 0 auto !important;
            padding: 0 !important;

            display: block !important;

            text-indent: -9999px !important;
            overflow: hidden !important;

            box-shadow: none !important;
        }


        /* ==================================================
           LOGIN FORMULIER
        ================================================== */

        .login form {

            background: #111111 !important;

            border: none !important;
            border-radius: 8px !important;

            padding: 30px !important;

            margin-top: 0 !important;

            box-shadow:
                0 12px 35px rgba(0, 0, 0, 0.15) !important;
        }


        /* ==================================================
           LABELS
        ================================================== */

        .login form label {

            color: #ffffff !important;

            font-size: 13px !important;
            font-weight: 500 !important;
        }


        /* ==================================================
           INPUTS
        ================================================== */

        .login form input[type="text"],
        .login form input[type="password"] {

            background: #1c1c1c !important;

            border: 1px solid #444444 !important;

            color: #ffffff !important;

            border-radius: 4px !important;

            box-shadow: none !important;

            min-height: 42px !important;
        }


        .login form input[type="text"]:focus,
        .login form input[type="password"]:focus {

            background: #1c1c1c !important;

            border-color: #C9A15B !important;

            box-shadow:
                0 0 0 1px #C9A15B !important;

            outline: none !important;
        }


        /* ==================================================
           WACHTWOORD OOG
        ================================================== */

        .login .button.wp-hide-pw {

            color: #C9A15B !important;

            background: transparent !important;

            border: none !important;

            box-shadow: none !important;
        }


        /* ==================================================
           ONTHOUD MIJ
        ================================================== */

        .login .forgetmenot label {

            color: #cccccc !important;
        }

        .login input[type="checkbox"] {

            accent-color: #C9A15B !important;
        }


        /* ==================================================
           LOGIN KNOP
        ================================================== */

        .login .button-primary {

            background: #C9A15B !important;

            border: 1px solid #C9A15B !important;

            color: #000000 !important;

            text-shadow: none !important;

            box-shadow: none !important;

            border-radius: 4px !important;

            min-height: 40px !important;

            padding: 0 20px !important;

            transition:
                background 0.2s ease,
                border-color 0.2s ease !important;
        }


        .login .button-primary:hover,
        .login .button-primary:focus {

            background: #D8B875 !important;

            border-color: #D8B875 !important;

            color: #000000 !important;
        }


        /* ==================================================
           LINKS ONDER FORMULIER
        ================================================== */

        .login #nav,
        .login #backtoblog {

            text-align: center !important;

            padding: 0 !important;

            margin-left: 0 !important;
            margin-right: 0 !important;
        }


        .login #nav {

            margin-top: 20px !important;
        }


        .login #backtoblog {

            margin-top: 8px !important;
        }


        .login #nav a,
        .login #backtoblog a {

            color: #8C6B32 !important;

            text-decoration: none !important;

            font-size: 13px !important;
        }


        .login #nav a:hover,
        .login #backtoblog a:hover {

            color: #000000 !important;
        }


        /* ==================================================
           TAALKEUZE
        ================================================== */

        body.login .language-switcher {

            width: auto !important;

            max-width: 400px !important;

            margin: 22px auto 0 !important;

            padding: 0 !important;

            background: transparent !important;

            border: none !important;

            box-shadow: none !important;

            text-align: center !important;
        }


        body.login .language-switcher label {

            display: inline-flex !important;

            align-items: center !important;

            gap: 8px !important;

            color: #555555 !important;

            font-size: 13px !important;
        }


        body.login .language-switcher select {

            height: 36px !important;

            min-width: 130px !important;

            padding: 0 10px !important;

            background: #ffffff !important;

            border: 1px solid #D8D2BC !important;

            border-radius: 4px !important;

            color: #333333 !important;
        }


        body.login .language-switcher .button {

            height: 36px !important;

            margin-left: 5px !important;

            padding: 0 13px !important;

            background: #111111 !important;

            border: 1px solid #111111 !important;

            border-radius: 4px !important;

            color: #ffffff !important;

            box-shadow: none !important;
        }


        body.login .language-switcher .button:hover {

            background: #C9A15B !important;

            border-color: #C9A15B !important;

            color: #000000 !important;
        }


        /* ==================================================
           MELDINGEN
        ================================================== */

        .login .message,
        .login #login_error {

            background: #ffffff !important;

            border-left: 4px solid #C9A15B !important;

            color: #333333 !important;

            border-radius: 3px !important;

            box-shadow: none !important;
        }


        /* ==================================================
           MOBIEL
        ================================================== */

        @media screen and (max-width: 480px) {

            #login {

                padding: 30px 20px 20px !important;
            }

            .login h1 a {

                height: 105px !important;
            }

            .login form {

                padding: 25px !important;
            }

            body.login .language-switcher {

                margin-top: 20px !important;
            }
        }

    </style>

    <?php
}

add_action(
    'login_enqueue_scripts',
    'fitbyfloran_custom_login_styles'
);


/**
 * Logo link naar website
 */
function fitbyfloran_login_logo_url() {

    return home_url('/');
}

add_filter(
    'login_headerurl',
    'fitbyfloran_login_logo_url'
);


/**
 * Titel van het logo
 */
function fitbyfloran_login_logo_title() {

    return 'Fit by Floran';
}

add_filter(
    'login_headertext',
    'fitbyfloran_login_logo_title'
);
