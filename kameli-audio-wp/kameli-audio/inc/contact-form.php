<?php
/**
 * Yhteydenottolomake: lyhytkoodi [kameli_yhteydenotto], lähetyksen käsittely,
 * viestien tallennus hallintapaneeliin (Yhteydenotot) ja sähköposti-ilmoitus.
 *
 * Viestit tallennetaan aina WordPressiin, joten ne eivät katoa, vaikka
 * palvelimen sähköpostin lähetys ei toimisi.
 *
 * @package kameli-audio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KAMELI_AUDIO_MESSAGE_TYPE = 'kameli_viesti';

/**
 * Viestien tallennus omana sisältötyyppinään (näkyy vain hallinnassa).
 */
function kameli_audio_register_message_type() {
	register_post_type(
		KAMELI_AUDIO_MESSAGE_TYPE,
		array(
			'labels'          => array(
				'name'          => 'Yhteydenotot',
				'singular_name' => 'Yhteydenotto',
				'all_items'     => 'Kaikki yhteydenotot',
				'edit_item'     => 'Yhteydenotto',
				'search_items'  => 'Hae yhteydenotoista',
				'not_found'     => 'Ei yhteydenottoja.',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_position'   => 25,
			'menu_icon'       => 'dashicons-email-alt',
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'kameli_audio_register_message_type' );

/**
 * Sähköpostiosoite, johon ilmoitukset lähetetään.
 */
function kameli_audio_contact_recipient() {
	$email = get_option( 'kameli_audio_contact_email' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

/**
 * Asetus kohdassa Asetukset → Yleiset: yhteydenottojen vastaanottaja.
 */
function kameli_audio_register_settings() {
	register_setting(
		'general',
		'kameli_audio_contact_email',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_email',
			'default'           => '',
		)
	);
	add_settings_field(
		'kameli_audio_contact_email',
		'<label for="kameli_audio_contact_email">Yhteydenottojen vastaanottaja</label>',
		function () {
			printf(
				'<input type="email" id="kameli_audio_contact_email" name="kameli_audio_contact_email" value="%s" class="regular-text" placeholder="%s" /><p class="description">Yhteydenottolomakkeen viestit lähetetään tähän osoitteeseen. Jos kenttä on tyhjä, käytetään ylläpitäjän sähköpostia.</p>',
				esc_attr( get_option( 'kameli_audio_contact_email' ) ),
				esc_attr( get_option( 'admin_email' ) )
			);
		},
		'general'
	);
}
add_action( 'admin_init', 'kameli_audio_register_settings' );

/**
 * Nykyisen sivun osoite (myös blogin listaus- ja kategoriasivuilla), johon lomakkeen jälkeen palataan.
 */
function kameli_audio_current_url() {
	global $wp;
	if ( is_singular() ) {
		return get_permalink();
	}
	return home_url( $wp && $wp->request ? trailingslashit( $wp->request ) : '/' );
}

/**
 * Lomakkeen HTML.
 */
function kameli_audio_contact_form_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'lang' => 'fi' ), $atts, 'kameli_yhteydenotto' );
	$en   = 'en' === $atts['lang'];
	$t    = $en ? array(
		'ok'      => '<strong>Thank you for your message!</strong> We will get back to you as soon as possible.',
		'error'   => 'Sending failed. Please check that your name, email and message are filled in and try again – or call <a href="tel:+358405727838">+358 40 572 7838</a> or email <a href="mailto:juha@kameliaudio.fi">juha@kameliaudio.fi</a>.',
		'name'    => 'Name',
		'name_ph' => 'Your name',
		'email'   => 'Email',
		'email_ph'=> 'name@example.com',
		'phone'   => 'Phone',
		'msg'     => 'Message',
		'msg_ph'  => 'Tell us about your event or project: date, venue, number of guests…',
		'trap'    => 'Leave this field empty',
		'privacy' => 'We use your details only to reply to your enquiry.',
		'policy'  => 'Privacy policy',
		'send'    => 'Send message',
	) : array(
		'ok'      => '<strong>Kiitos viestistäsi!</strong> Palaamme asiaan mahdollisimman pian.',
		'error'   => 'Viestin lähetys ei onnistunut. Tarkista, että nimi, sähköposti ja viesti on täytetty, ja yritä uudelleen – tai soita <a href="tel:+358405727838">040 572 7838</a> tai lähetä sähköpostia <a href="mailto:juha@kameliaudio.fi">juha@kameliaudio.fi</a>.',
		'name'    => 'Nimi',
		'name_ph' => 'Nimesi',
		'email'   => 'Sähköposti',
		'email_ph'=> 'nimi@esimerkki.fi',
		'phone'   => 'Puhelinnumero',
		'msg'     => 'Viesti',
		'msg_ph'  => 'Kerro projektistasi tai tapahtumastasi…',
		'trap'    => 'Jätä tämä kenttä tyhjäksi',
		'privacy' => 'Käytämme tietojasi vain yhteydenottoosi vastaamiseen.',
		'policy'  => 'Tietosuojaseloste',
		'send'    => 'Lähetä viesti',
	);
	$status = isset( $_GET['yhteydenotto'] ) ? sanitize_key( wp_unslash( $_GET['yhteydenotto'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	ob_start();

	if ( 'kiitos' === $status ) {
		echo '<div class="kameli-lomake-ilmoitus kameli-lomake-ilmoitus--ok" role="status">' . $t['ok'] . '</div>';
		// Analytics: lomakkeen lähetys tavoitteeksi (Site Kit / GA4), jos seuranta on sivulla.
		echo '<script>if(typeof gtag==="function"){gtag("event","generate_lead",{form_name:"yhteydenotto"});}</script>';
	} elseif ( 'virhe' === $status ) {
		echo '<div class="kameli-lomake-ilmoitus kameli-lomake-ilmoitus--virhe" role="alert">' . $t['error'] . '</div>';
	}

	$privacy_url = get_privacy_policy_url();
	?>
	<form class="kameli-lomake" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="kameli_yhteydenotto" />
		<input type="hidden" name="kameli_paluu" value="<?php echo esc_url( kameli_audio_current_url() ); ?>" />

		<p class="kameli-lomake__kentta">
			<label for="kameli-nimi"><?php echo esc_html( $t['name'] ); ?> <span aria-hidden="true">*</span></label>
			<input id="kameli-nimi" type="text" name="kameli_nimi" placeholder="<?php echo esc_attr( $t['name_ph'] ); ?>" autocomplete="name" required maxlength="200" />
		</p>
		<p class="kameli-lomake__kentta">
			<label for="kameli-sahkoposti"><?php echo esc_html( $t['email'] ); ?> <span aria-hidden="true">*</span></label>
			<input id="kameli-sahkoposti" type="email" name="kameli_sahkoposti" placeholder="<?php echo esc_attr( $t['email_ph'] ); ?>" autocomplete="email" required maxlength="200" />
		</p>
		<p class="kameli-lomake__kentta">
			<label for="kameli-puhelin"><?php echo esc_html( $t['phone'] ); ?></label>
			<input id="kameli-puhelin" type="tel" name="kameli_puhelin" placeholder="+358 40 123 4567" autocomplete="tel" maxlength="50" />
		</p>
		<p class="kameli-lomake__kentta">
			<label for="kameli-viesti"><?php echo esc_html( $t['msg'] ); ?> <span aria-hidden="true">*</span></label>
			<textarea id="kameli-viesti" name="kameli_viesti" rows="6" placeholder="<?php echo esc_attr( $t['msg_ph'] ); ?>" required maxlength="5000"></textarea>
		</p>
		<p class="kameli-lomake__ansa" aria-hidden="true">
			<label for="kameli-verkkosivu"><?php echo esc_html( $t['trap'] ); ?></label>
			<input id="kameli-verkkosivu" type="text" name="kameli_verkkosivu" tabindex="-1" autocomplete="off" />
		</p>
		<p class="kameli-lomake__huomautus">
			<?php echo esc_html( $t['privacy'] ); ?>
			<?php if ( $privacy_url ) : ?>
				<a href="<?php echo esc_url( $privacy_url ); ?>"><?php echo esc_html( $t['policy'] ); ?></a>
			<?php endif; ?>
		</p>
		<p>
			<button type="submit" class="wp-element-button kameli-lomake__laheta"><?php echo esc_html( $t['send'] ); ?></button>
		</p>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'kameli_yhteydenotto', 'kameli_audio_contact_form_shortcode' );

/**
 * Lomakkeen lähetyksen käsittely.
 */
function kameli_audio_handle_contact() {
	$back = isset( $_POST['kameli_paluu'] ) ? esc_url_raw( wp_unslash( $_POST['kameli_paluu'] ) ) : '';
	$back = wp_validate_redirect( $back, home_url( '/' ) );

	$redirect = function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'yhteydenotto', $status, $back ) . '#yhteydenotto' );
		exit;
	};

	// Ei nonce-tarkistusta: sivut ovat välimuistissa (LiteSpeed), jolloin lomakkeen tunniste
	// vanhenee ja kaikki viestit hylättäisiin. Julkisessa lomakkeessa ei ole kirjautumista,
	// jota suojata; roskapostia torjuvat ansakenttä ja linkkitarkistus alla.
	// phpcs:disable WordPress.Security.NonceVerification.Missing

	// Roskapostiansa: ihminen ei näe kenttää, botti täyttää sen.
	if ( ! empty( $_POST['kameli_verkkosivu'] ) ) {
		$redirect( 'kiitos' );
	}

	$name    = isset( $_POST['kameli_nimi'] ) ? sanitize_text_field( wp_unslash( $_POST['kameli_nimi'] ) ) : '';
	$email   = isset( $_POST['kameli_sahkoposti'] ) ? sanitize_email( wp_unslash( $_POST['kameli_sahkoposti'] ) ) : '';
	$phone   = isset( $_POST['kameli_puhelin'] ) ? sanitize_text_field( wp_unslash( $_POST['kameli_puhelin'] ) ) : '';
	$message = isset( $_POST['kameli_viesti'] ) ? sanitize_textarea_field( wp_unslash( $_POST['kameli_viesti'] ) ) : '';

	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		$redirect( 'virhe' );
	}

	$name    = mb_substr( $name, 0, 200 );
	$phone   = mb_substr( $phone, 0, 50 );
	$message = mb_substr( $message, 0, 5000 );

	$body = sprintf(
		"Nimi: %s\nSähköposti: %s\nPuhelin: %s\n\n%s",
		$name,
		$email,
		'' !== $phone ? $phone : '–',
		$message
	);

	// Paljon linkkejä = todennäköisesti roskapostia: tallennetaan merkittynä, ei sähköpostia.
	$spam = preg_match_all( '#https?://|www\.#i', $message ) > 2;

	wp_insert_post(
		array(
			'post_type'    => KAMELI_AUDIO_MESSAGE_TYPE,
			'post_status'  => 'private',
			'post_title'   => ( $spam ? '[Roskaposti?] ' : '' ) . $name . ' (' . $email . ')',
			'post_content' => $body,
		)
	);

	if ( $spam ) {
		$redirect( 'kiitos' );
	}

	wp_mail(
		kameli_audio_contact_recipient(),
		'Uusi yhteydenotto: ' . $name,
		$body . "\n\n—\nLähetetty sivulta " . $back,
		array( 'Reply-To: ' . $email )
	);

	$redirect( 'kiitos' );
	// phpcs:enable
}
add_action( 'admin_post_nopriv_kameli_yhteydenotto', 'kameli_audio_handle_contact' );
add_action( 'admin_post_kameli_yhteydenotto', 'kameli_audio_handle_contact' );

/**
 * Lyhytkoodilohko sivupohjissa (esim. blogin yhteydenotto-osio): WordPress ajaa lyhytkoodit
 * automaattisesti vain sivun sisällössä, joten ajetaan ne myös tässä.
 *
 * @param string $content Lohkon HTML.
 */
function kameli_audio_render_shortcode_block( $content ) {
	return false !== strpos( $content, '[kameli_yhteydenotto' ) ? do_shortcode( $content ) : $content;
}
add_filter( 'render_block_core/shortcode', 'kameli_audio_render_shortcode_block' );

/**
 * Analytics: puhelin- ja sähköpostilinkkien klikkaukset tapahtumiksi (Site Kit / GA4).
 */
function kameli_audio_contact_click_tracking() {
	echo "<script>document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href^=\"tel:\"],a[href^=\"mailto:\"]');if(!a||typeof gtag!=='function')return;var t=a.getAttribute('href').indexOf('tel:')===0?'click_phone':'click_email';gtag('event',t,{link_url:a.getAttribute('href')});});</script>\n";
}
add_action( 'wp_footer', 'kameli_audio_contact_click_tracking' );
