<?php
/**
 * Coupon Component
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Components;

use SugarCommerce\Emails\Abstracts\Component;
use SugarCommerce\Emails\Render\Palette;

/**
 * Coupon Component
 *
 * Simple coupon display block.
 *
 * @since 1.0.0
 */
class Coupon extends Component {

	/**
	 * Render coupon component
	 *
	 * @param array $args        {
	 *
	 * @type string $code        Coupon code (required)
	 * @type string $description Discount description
	 * @type string $expiry      Expiry date/text
	 * @type string $background  Background color (optional)
	 * @type string $border      Border color (optional)
	 * @type string $color       Text color (optional)
	 *                           }
	 *
	 * @return string Coupon HTML
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$code        = $args['code'] ?? '';
		$description = $args['description'] ?? '';
		$expiry      = $args['expiry'] ?? '';
		$background  = $args['background'] ?? Palette::get( 'surface' );
		$border      = $args['border'] ?? Palette::get( 'accent' );
		$color       = $args['color'] ?? Palette::get( 'heading' );

		if ( empty( $code ) ) {
			return '';
		}

		// The classes a mail app in dark mode recolours, but for a colour
		// that was asked for.
		$box  = isset( $args['background'] ) ? '' : ' sce-surface';
		$word = isset( $args['color'] ) ? '' : ' sce-heading';

		$html = sprintf(
			'<div class="component component-coupon' . $box . '" style="background: %s; border: 2px dashed %s; border-radius: 8px; padding: 24px; margin: 20px 0; text-align: center;">',
			esc_attr( $background ),
			esc_attr( $border )
		);

		if ( ! empty( $description ) ) {
			$html .= sprintf(
				'<div class="coupon-description sce-text" style="font-size: 16px; color: %s; margin-bottom: 16px;">%s</div>',
				self::color( 'text' ),
				esc_html( $description )
			);
		}

		$html .= sprintf(
			'<div class="coupon-code sce-card' . $word . '" style="background: ' . self::color( 'card' ) . '; display: inline-block; padding: 12px 24px; border-radius: 6px; font-family: monospace; font-size: 20px; font-weight: bold; letter-spacing: 2px; color: %s;">%s</div>',
			esc_attr( $color ),
			esc_html( $code )
		);

		if ( ! empty( $expiry ) ) {
			$html .= sprintf(
				'<div class="coupon-expiry sce-muted" style="font-size: 14px; color: %s; margin-top: 12px;">%s</div>',
				self::color( 'muted' ),
				esc_html( $expiry )
			);
		}

		$html .= '</div>';

		return $html;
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
		return 'code';
	}
}
