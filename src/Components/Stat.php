<?php
/**
 * Stat Component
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
 * One headline figure: what it is, the figure large, how it has changed in
 * a small chip beside it, and a quiet line under it.
 *
 *     Net revenue
 *     £1,842.50 (↑ 22%)
 *     £1,510.00 the week before
 *
 * The chip is the design's `success` tone for a rise and `danger` for a
 * fall (Render\Palette), unless a `tone` says otherwise -- a rise in
 * refunds is not good news.
 *
 * @since 1.0.0
 */
class Stat extends Component {

	/**
	 * Render a stat.
	 *
	 * @param array $args        {
	 *
	 * @type string         $label       What the figure is (required with value).
	 * @type string         $value       The figure, written out (required).
	 * @type int|float|null $change      How it changed, in percent; its sign
	 *                                   says up or down. None, no chip.
	 * @type string         $change_text The change written out, such as
	 *                                   "22%". Default: the number to one
	 *                                   place, unsigned, with a % sign.
	 * @type string         $tone        `success`, `danger` or another tone,
	 *                                   in place of the one the sign gives.
	 * @type string         $note        A quiet line under the figure.
	 *                                   }
	 *
	 * @return string Stat HTML
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$value = trim( (string) ( $args['value'] ?? '' ) );

		if ( '' === $value ) {
			return '';
		}

		$label = trim( (string) ( $args['label'] ?? '' ) );
		$note  = trim( (string) ( $args['note'] ?? '' ) );
		$rows  = '';

		if ( '' !== $label ) {
			$rows .= self::quiet( 'stat-label', $label );
		}

		$rows .= sprintf(
			'<tr><td class="stat-value sce-heading" style="padding: 2px 0; font-size: 34px; line-height: 1.2; font-weight: 700; color: %1$s;">%2$s%3$s</td></tr>',
			self::color( 'heading' ),
			esc_html( $value ),
			self::chip( $args )
		);

		if ( '' !== $note ) {
			$rows .= self::quiet( 'stat-note', $note );
		}

		return '<table role="presentation" class="component component-stat" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin: 24px 0;">' . $rows . '</table>';
	}

	/**
	 * The figure's main argument, for a tag that returns only a string.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function primary_key(): string {
		return 'value';
	}

	/**
	 * How the figure changed, as a chip in the tone of the change.
	 *
	 * @param array $args The stat's arguments.
	 *
	 * @return string Empty for no change to give.
	 * @since 1.0.0
	 */
	private static function chip( array $args ): string {
		$change = $args['change'] ?? null;

		if ( ! is_numeric( $change ) ) {
			return '';
		}

		$change = (float) $change;
		$up     = $change >= 0;
		$text   = trim( (string) ( $args['change_text'] ?? '' ) );
		$text   = '' !== $text ? $text : number_format( abs( $change ), 1 ) . '%';
		$tone   = preg_replace( '/[^a-z]/', '', (string) ( $args['tone'] ?? '' ) );
		$tone   = '' !== $tone ? $tone : ( $up ? 'success' : 'danger' );

		return sprintf(
			' <span class="stat-change stat-change-%1$s sce-%2$s" style="display: inline-block; vertical-align: middle; padding: 3px 10px; border-radius: 999px; font-size: 13px; line-height: 1.5; font-weight: 600; background: %3$s; color: %4$s;">%5$s %6$s</span>',
			$up ? 'up' : 'down',
			esc_attr( $tone ),
			self::color( $tone ),
			self::color( 'on_' . $tone ),
			$up ? '&uarr;' : '&darr;',
			esc_html( $text )
		);
	}

	/**
	 * A row of quiet words: the label over the figure, the note under it.
	 *
	 * @param string $css  The row's class.
	 * @param string $text The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function quiet( string $css, string $text ): string {
		return sprintf(
			'<tr><td class="%1$s sce-muted" style="font-size: 14px; color: %2$s;">%3$s</td></tr>',
			esc_attr( $css ),
			self::color( 'muted' ),
			esc_html( $text )
		);
	}
}
