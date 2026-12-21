<?php
/**
 * Contactformulier via Gravity Forms. Het nummer van het formulier staat in de optie soleil_contact_form.
 * Velden, meldingen en inzendingen beheer je in WordPress onder Formulieren; de opmaak staat in style.css (.soleil-form).
 */

defined( 'ABSPATH' ) || exit;

/** Nummer van het contactformulier, of 0 als Gravity Forms uitstaat of het formulier niet (meer) actief is. */
function soleil_contact_form_id() {
	$id = (int) get_option( 'soleil_contact_form' );
	if ( ! $id || ! class_exists( 'GFAPI' ) ) {
		return 0;
	}
	$form = GFAPI::get_form( $id );
	return $form && ! empty( $form['is_active'] ) && empty( $form['is_trash'] ) ? $id : 0;
}

// Geen stijlen van Gravity Forms: style.css doet alles, ook het verbergen van het spamveld.
add_filter( 'gform_disable_css', '__return_true' );

add_filter( 'gform_submit_button', function ( $button, $form ) {
	if ( (int) $form['id'] !== (int) get_option( 'soleil_contact_form' ) ) {
		return $button;
	}
	$tag = new WP_HTML_Tag_Processor( $button );
	if ( $tag->next_tag() ) {
		$tag->add_class( 'btn' );
	}
	return $tag->get_updated_html();
}, 10, 2 );

add_filter( 'gform_validation_message', function ( $html, $form ) {
	return (int) $form['id'] === (int) get_option( 'soleil_contact_form' )
		? '<p class="form-fout" role="alert">Je bericht is nog niet verstuurd. Kijk de velden hieronder na.</p>'
		: $html;
}, 10, 2 );

// Meldingen meteen versturen, niet via een achtergrondtaak: die roept de site zelf op en blijft liggen als dat niet lukt.
add_filter( 'gform_is_asynchronous_notifications_enabled', '__return_false' );
