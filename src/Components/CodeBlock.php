<?php
/**
 * Code Block Component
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
 * Something to copy: a licence key, an access code.
 *
 * What it is for above it, in quieter words; the code in a box in a fixed
 * width, which a tap or a double-click selects whole (`user-select: all`,
 * where the mail client allows it); and a line under it, such as what else
 * the key works for. A long key breaks inside the box rather than pushing
 * the email wider than a phone.
 *
 * @since 1.0.0
 */
class CodeBlock extends Component {

	/**
	 * Draw it.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $code       What to copy. Nothing is drawn without it.
	 *     @type string $label      What it is for, above it.
	 *     @type string $caption    A line under it.
	 *     @type string $background The box's colour in place of the design's.
	 *     @type string $color      The code's colour in place of the design's.
	 *     @type bool   $inline     Drawn without the space round it, inside
	 *                              something else.
	 * }
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$code = trim( (string) ( $args['code'] ?? '' ) );

		if ( '' === $code ) {
			return '';
		}

		$label   = trim( (string) ( $args['label'] ?? '' ) );
		$caption = trim( (string) ( $args['caption'] ?? '' ) );
		$back    = esc_attr( (string) ( $args['background'] ?? '' ) ) ?: self::color( 'code_bg' );
		$color   = esc_attr( (string) ( $args['color'] ?? '' ) ) ?: self::color( 'code_text' );
		$quiet   = 'margin: %1$s; font-size: 13px; line-height: 1.4; color: ' . self::color( 'muted' ) . ';';

		return sprintf(
			'<div class="component component-code-block" style="margin: %1$s;">%2$s<div class="code-content sce-code" style="background: %3$s; color: %4$s; border: 1px solid %5$s; border-radius: 8px; padding: 12px 14px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, \'Courier New\', monospace; font-size: 15px; line-height: 1.4; letter-spacing: 0.5px; word-break: break-all; -webkit-user-select: all; user-select: all;">%6$s</div>%7$s</div>',
			empty( $args['inline'] ) ? '20px 0' : '0',
			'' === $label ? '' : '<p class="code-label sce-muted" style="' . sprintf( $quiet, '0 0 6px' ) . '">' . esc_html( $label ) . '</p>',
			$back,
			$color,
			self::color( 'line' ),
			esc_html( $code ),
			'' === $caption ? '' : '<p class="code-caption sce-muted" style="' . sprintf( $quiet, '6px 0 0' ) . '">' . esc_html( $caption ) . '</p>'
		);
	}

	/**
	 * What a tag's callback is understood to be giving when it returns a
	 * string rather than an array: the code.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function primary_key(): string {
		return 'code';
	}
}
