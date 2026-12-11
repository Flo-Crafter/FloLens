<?php
namespace UserFlo\Tracking;

defined( 'ABSPATH' ) || exit;

/**
 * [userflo_form name="Quote request"] … any form or form shortcode … [/userflo_form]
 *
 * Names a form manually, for any form plugin or hand-written form. The wrapper adds `data-userflo-form` to a `display: contents`
 * element, so it does not change the layout; the tracker then records a submit of the form inside it under that name. It collects
 * nothing itself and never reads field values. FloLens Pro adds automatic detection of the common form builders on top of this.
 */
final class FormShortcode {

	const TAG = 'userflo_form';

	public static function register() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
	}

	/** What may sit inside the wrapper: everything a post may hold, plus the elements a hand-written form needs. */
	private static function allowed_html() {
		$common = array( 'id' => true, 'class' => true, 'name' => true, 'value' => true, 'type' => true, 'for' => true, 'title' => true, 'placeholder' => true, 'required' => true, 'disabled' => true, 'checked' => true, 'selected' => true, 'readonly' => true, 'multiple' => true, 'rows' => true, 'cols' => true, 'min' => true, 'max' => true, 'step' => true, 'maxlength' => true, 'pattern' => true, 'autocomplete' => true, 'action' => true, 'method' => true, 'enctype' => true, 'target' => true, 'novalidate' => true, 'role' => true, 'tabindex' => true, 'style' => true, 'aria-label' => true, 'aria-describedby' => true, 'aria-required' => true );
		$tags   = wp_kses_allowed_html( 'post' );
		foreach ( array( 'form', 'input', 'select', 'option', 'optgroup', 'textarea', 'button', 'label', 'fieldset', 'legend', 'datalist', 'output' ) as $t ) {
			$tags[ $t ] = isset( $tags[ $t ] ) ? array_merge( (array) $tags[ $t ], $common ) : $common;
		}
		return $tags;
	}

	public static function render( $atts, $content = '' ) {
		$a    = shortcode_atts( array( 'name' => '' ), (array) $atts, self::TAG );
		$name = \UserFlo\Core\Text::substr( trim( sanitize_text_field( (string) $a['name'] ) ), 80 );
		$inner = do_shortcode( wp_kses( (string) $content, self::allowed_html() ) ); // The authored content is filtered; nested shortcodes render their own output.
		if ( '' === $name ) {
			return $inner; // Nothing to name: render the form untouched.
		}
		/** Extra data attributes for the wrapper (Pro adds the success selector). Keys must be `data-userflo-…`. */
		$extra = (array) apply_filters( 'userflo_form_shortcode_attributes', array(), (array) $atts );
		$attrs = ' data-userflo-form="' . esc_attr( $name ) . '"';
		foreach ( $extra as $k => $v ) {
			if ( 0 === strpos( (string) $k, 'data-userflo-' ) && preg_match( '/^[a-z-]+$/', $k ) ) {
				$attrs .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
			}
		}
		return '<div class="userflo-form"' . $attrs . ' style="display:contents">' . $inner . '</div>';
	}
}
