<?php
/**
 * Key-Value List Component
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
 * Key-Value List Component
 *
 * Label-and-value rows with a hairline between: a table, which every
 * mail client lays out, where a flex row was one line in Outlook.
 *
 * @since 1.0.0
 */
class KeyValueList extends Component {

	/**
	 * Render key-value list component
	 *
	 * @param array $args   {
	 *
	 * @type array  $items  Key-value pairs (required)
	 * @type string $title  A heading over the pairs, such as "Top products".
	 * @type bool   $nowrap Keep each value on one line, for figures that
	 *                      read wrongly split ("£698.60 · 14 sold").
	 *                      A value of several lines (an address) is
	 *                      drawn on its lines either way.
	 *                      }
	 *
	 * @return string Key-value list HTML
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$items = $args['items'] ?? $args;

		if ( empty( $items ) || ! is_array( $items ) ) {
			return '';
		}

		$title  = isset( $args['items'] ) ? trim( (string) ( $args['title'] ?? '' ) ) : '';
		$nowrap = isset( $args['items'] ) && ! empty( $args['nowrap'] ) ? ' white-space: nowrap;' : '';

		$html = '<table role="presentation" class="component component-key-value-list" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; line-height: 1.5;">';

		// The heading is the table's first row, so nothing comes between it
		// and its list: a heading of its own is pushed away by the list's
		// margin.
		if ( '' !== $title ) {
			$html .= sprintf(
				'<tr class="kv-title-row"><td colspan="2" class="kv-title sce-heading" style="padding: 0 0 4px; font-size: 16px; line-height: 1.4; font-weight: 700; color: %1$s;">%2$s</td></tr>',
				self::color( 'heading' ),
				esc_html( $title )
			);
		}

		foreach ( $items as $key => $value ) {
			$html .= sprintf(
				'<tr class="kv-item"><td class="kv-key sce-muted sce-line" style="padding: 8px 16px 8px 0; color: %1$s; border-bottom: 1px solid %2$s;">%3$s</td><td class="kv-value sce-heading sce-line" style="padding: 8px 0; text-align: right; font-weight: 600; color: %4$s; border-bottom: 1px solid %2$s;%6$s">%5$s</td></tr>',
				self::color( 'muted' ),
				self::color( 'line' ),
				esc_html( (string) $key ),
				self::color( 'heading' ),
				self::lines( (string) $value ),
				$nowrap
			);
		}

		$html .= '</table>';

		return $html;
	}

	/**
	 * A value escaped, each of its lines on a line of its own: an address
	 * typed in a box, read as it was written.
	 *
	 * @param string $value Plain text.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function lines( string $value ): string {
		$lines = preg_split( '/\R/u', trim( $value ) );
		$lines = array_filter( array_map( 'trim', is_array( $lines ) ? $lines : [ $value ] ), 'strlen' );

		return implode( '<br>', array_map( 'esc_html', $lines ) );
	}
}
