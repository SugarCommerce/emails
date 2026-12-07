<?php
/**
 * Alert Component
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Components;

use SugarCommerce\Emails\Abstracts\Component;

/**
 * Alert Component
 *
 * A soft box in one of the design's tones, its words in that tone's
 * colour: `info`, `success`, `warning` or `error`. The colours are the
 * design's (Render\Palette), so the dark design's alert is a dark box with
 * light words, Black and white's is grey, and a light design's goes dark
 * with the mail client (`sce-warning`...).
 *
 * @since 1.0.0
 */
class Alert extends Component {

	/**
	 * Each type's tone in the palette.
	 *
	 * @since 1.0.0
	 * @var array<string, string>
	 */
	private const array TONES = [
		'info'    => 'info',
		'success' => 'success',
		'warning' => 'warning',
		'error'   => 'danger',
		'danger'  => 'danger',
	];

	/**
	 * Render alert component
	 *
	 * @param array $args    {
	 *
	 * @type string $message Alert message (required)
	 * @type string $type    Type (info|success|warning|error)
	 * @type string $title   A few words in bold before the message, such as "Test mode."
	 *                       }
	 *
	 * @return string Alert HTML
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$message = $args['message'] ?? '';
		$type    = (string) ( $args['type'] ?? 'info' );

		if ( empty( $message ) ) {
			return '';
		}

		$type  = isset( self::TONES[ $type ] ) ? $type : 'info';
		$tone  = self::TONES[ $type ];
		$title = trim( (string) ( $args['title'] ?? '' ) );

		// A title leads the message, in bold: "Test mode. Nothing was charged."
		if ( '' !== $title ) {
			$message = '<strong>' . esc_html( $title ) . '</strong> ' . $message;
		}

		return sprintf(
			'<div class="component component-alert alert-%1$s sce-%2$s" style="background: %3$s; color: %4$s; padding: 12px 16px; margin: 24px 0; border-radius: 8px; font-size: 15px; line-height: 1.5;">%5$s</div>',
			esc_attr( $type ),
			esc_attr( $tone ),
			self::color( $tone ),
			self::color( 'on_' . $tone ),
			wp_kses_post( (string) $message )
		);
	}

	/**
	 * What a tag's callback is understood to be giving when it returns a
	 * string rather than an array.
	 *
	 * Declared here rather than in a table somewhere else: this class is the
	 * only thing that knows, and a table of these elsewhere is one more place
	 * to add a component and forget it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function primary_key(): string {
		return 'message';
	}
}
