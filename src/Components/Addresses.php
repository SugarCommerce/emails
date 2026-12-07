<?php
/**
 * Addresses Component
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
 * Who is who on an invoice: a block of lines under a small heading, two
 * side by side -- "Billed to" and "From".
 *
 * A block with no lines is left out, and with none at all nothing is
 * drawn. Each line is text.
 *
 * @since 1.0.0
 */
class Addresses extends Component {

	/**
	 * Draw it.
	 *
	 * @param array<string, mixed> $args {
	 *     @type array<int, array{title?: string, lines?: string[]}> $columns The blocks, two to a row.
	 * }
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$columns = [];

		foreach ( (array) ( $args['columns'] ?? [] ) as $column ) {
			if ( ! is_array( $column ) ) {
				continue;
			}

			$lines = array_values( array_filter( array_map( static fn( $line ): string => is_scalar( $line ) ? trim( (string) $line ) : '', (array) ( $column['lines'] ?? [] ) ), 'strlen' ) );

			if ( [] !== $lines ) {
				$columns[] = [
					'title' => trim( (string) ( $column['title'] ?? '' ) ),
					'lines' => $lines,
				];
			}
		}

		if ( [] === $columns ) {
			return '';
		}

		$rows = '';

		foreach ( array_chunk( $columns, 2 ) as $pair ) {
			$cells = '';

			foreach ( $pair as $index => $column ) {
				$cells .= sprintf(
					'<td width="50%%" class="address-block" style="width: 50%%; padding: 0 %1$s 16px 0; vertical-align: top;">%2$s<p class="sce-text" style="margin: 0; font-size: 14px; line-height: 1.55; color: %3$s;">%4$s</p></td>',
					0 === $index ? '16px' : '0',
					'' === $column['title'] ? '' : sprintf(
						'<p class="sce-muted" style="margin: 0 0 4px; font-size: 12px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; color: %1$s;">%2$s</p>',
						self::color( 'muted' ),
						esc_html( $column['title'] )
					),
					self::color( 'text' ),
					implode( '<br />', array_map( 'esc_html', $column['lines'] ) )
				);
			}

			if ( 1 === count( $pair ) ) {
				$cells .= '<td width="50%" style="width: 50%;">&nbsp;</td>';
			}

			$rows .= '<tr>' . $cells . '</tr>';
		}

		return '<table role="presentation" class="component component-addresses" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 24px 0 8px;">' . $rows . '</table>';
	}
}
