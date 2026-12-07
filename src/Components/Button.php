<?php
/**
 * Button Component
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
 * A button that is a button in every inbox.
 *
 * A table cell with the colour as its `bgcolor` and the link inside it,
 * which is the one shape Outlook on Windows draws as a filled box: a link
 * with a background and padding of its own comes out there as a coloured
 * word with no box round it. The padding is said twice, on the link for
 * everybody and as `mso-padding-alt` on the cell for Outlook, so the whole
 * box is the link everywhere it can be.
 *
 * Three looks. `primary`, the default, is the design's colour -- the
 * shop's, or black in Black and white -- with words that can be read on
 * it. `secondary` is an outline in the design's hairline colour, for the
 * second thing an email offers. `small` is a quieter outlined button for a
 * row of several, such as one per file.
 *
 * @since 1.0.0
 */
class Button extends Component {

	/**
	 * Draw it.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $text       The words on it. Nothing is drawn without them.
	 *     @type string $url        Where it goes.
	 *     @type string $align      `left` (the default), `center` or `right`.
	 *     @type string $style      `primary`, `secondary` or `small`.
	 *     @type string $background A colour in place of the design's.
	 *     @type string $color      The words' colour in place of the design's.
	 *     @type string $note       A line of quiet words under it, such as
	 *                              what it opens.
	 *     @type bool   $inline     Drawn without the space round it, for a
	 *                              button inside something else.
	 * }
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$text = trim( (string) ( $args['text'] ?? '' ) );

		if ( '' === $text ) {
			return '';
		}

		$button = self::button( $args, $text );
		$align  = (string) ( $args['align'] ?? 'left' );
		$align  = in_array( $align, [ 'left', 'center', 'right' ], true ) ? $align : 'left';
		$note   = trim( (string) ( $args['note'] ?? '' ) );

		if ( ! empty( $args['inline'] ) ) {
			return $button;
		}

		return sprintf(
			'<table role="presentation" class="component component-button-wrapper" width="100%%" cellpadding="0" cellspacing="0" border="0" style="margin: 24px 0;"><tr><td align="%1$s" style="text-align: %1$s;">%2$s%3$s</td></tr></table>',
			$align,
			$button,
			'' === $note ? '' : sprintf(
				'<p class="sce-muted" style="margin: 8px 0 0; font-size: 13px; line-height: 1.5; color: %1$s;">%2$s</p>',
				self::color( 'muted' ),
				esc_html( $note )
			)
		);
	}

	/**
	 * The button itself: a one-cell table.
	 *
	 * @param array<string, mixed> $args What render() was given.
	 * @param string               $text The words on it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function button( array $args, string $text ): string {
		$style = (string) ( $args['style'] ?? 'primary' );
		$small = 'small' === $style;

		if ( 'primary' === $style || ! in_array( $style, [ 'secondary', 'small' ], true ) ) {
			$background = esc_attr( (string) ( $args['background'] ?? '' ) ) ?: self::color( 'accent' );
			$color      = esc_attr( (string) ( $args['color'] ?? '' ) ) ?: self::color( 'on_accent' );
			$border     = $background;
			$class      = 'component-button button-primary';
			$cell       = 'sce-button';
		} else {
			$background = esc_attr( (string) ( $args['background'] ?? '' ) ) ?: self::color( 'card' );
			$color      = esc_attr( (string) ( $args['color'] ?? '' ) ) ?: self::color( 'heading' );
			$border     = self::color( 'line' );
			$class      = 'component-button button-secondary sce-heading';
			$cell       = 'sce-button-outline';
		}

		$padding = $small ? '8px 14px' : '13px 26px';
		$size    = $small ? '14px' : '16px';

		return sprintf(
			'<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="display: inline-table; border-collapse: separate;"><tr><td class="%10$s" bgcolor="%2$s" style="background: %2$s; border: 1px solid %3$s; border-radius: 8px; mso-padding-alt: %4$s;"><a href="%5$s" class="%1$s" target="_blank" style="display: inline-block; padding: %4$s; font-family: %6$s; font-size: %7$s; line-height: 1.25; font-weight: 600; color: %8$s; text-decoration: none; border-radius: 8px;">%9$s</a></td></tr></table>',
			esc_attr( $class ),
			$background,
			$border,
			$padding,
			esc_url( (string) ( $args['url'] ?? '#' ) ),
			self::font(),
			$size,
			$color,
			esc_html( $text ),
			$cell
		);
	}

	/**
	 * What a tag's callback is understood to be giving when it returns a
	 * string rather than an array: the words on it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function primary_key(): string {
		return 'text';
	}
}
