<?php
/**
 * Table Component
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
 * Table Component
 *
 * Flexible data table with optional header and alignment control.
 *
 * @since 1.0.0
 */
class Table extends Component {

	/**
	 * Render table component
	 *
	 * @param array $args {
	 *     @type array  $data        Table data array (required)
	 *     @type bool   $has_header  First row is header
	 *     @type array  $alignments  Column alignments: 'left', 'center', 'right'
	 *     @type bool   $striped     Alternate row backgrounds
	 *     @type bool   $bordered    Add borders between cells
	 * }
	 *
	 * @return string Table HTML
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$data       = $args['data'] ?? [];
		$has_header = $args['has_header'] ?? true;
		$alignments = $args['alignments'] ?? [];
		$striped    = $args['striped'] ?? false;
		$bordered   = $args['bordered'] ?? true;

		if ( empty( $data ) ) {
			return '';
		}

		$table_classes = 'component component-table';
		if ( $striped ) {
			$table_classes .= ' table-striped';
		}
		if ( $bordered ) {
			$table_classes .= ' table-bordered';
		}

		$html = sprintf( '<table role="presentation" class="%s" width="100%%" style="width: 100%%; border-collapse: collapse; margin: 24px 0;">', esc_attr( $table_classes ) );

		$row_index = 0;
		foreach ( $data as $row ) {
			$is_header = $has_header && $row_index === 0;

			// Determine row classes and background
			$row_classes = $is_header ? 'table-header-row' : 'table-body-row';
			$row_bg = '';

			if ( $striped && ! $is_header && $row_index % 2 === 0 ) {
				$row_bg = 'background: ' . self::color( 'surface' ) . ';';
				$row_classes .= ' row-striped sce-surface';
			}

			$html .= sprintf( '<tr class="%s" style="%s">', esc_attr( $row_classes ), $row_bg );

			$col_index = 0;
			foreach ( $row as $cell ) {
				$tag = $is_header ? 'th' : 'td';

				$cell_classes = $is_header ? 'table-header-cell sce-heading' : 'table-body-cell sce-text';

				if ( $is_header && $striped ) {
					$cell_classes .= ' sce-surface';
				}

				// Base styles
				$style = 'padding: 12px;';

				// Alignment
				// One of three words: it is written into the style attribute.
				$align = $alignments[ $col_index ] ?? 'left';
				$align = in_array( $align, [ 'left', 'center', 'right' ], true ) ? $align : 'left';
				$style .= ' text-align: ' . $align . ';';
				$cell_classes .= ' align-' . $align;

				// Borders
				if ( $bordered ) {
					$cell_classes .= ' sce-line';

					if ( $is_header ) {
						$style .= ' border-bottom: 2px solid ' . self::color( 'line' ) . ';';
					} else {
						$style .= ' border-bottom: 1px solid ' . self::color( 'line' ) . ';';
					}
				}

				// Header specific styles
				if ( $is_header ) {
					$style .= ' font-weight: 600; color: ' . self::color( 'heading' ) . ';';
					if ( $striped ) {
						$style .= ' background: ' . self::color( 'surface' ) . ';';
					}
				} else {
					$style .= ' color: ' . self::color( 'text' ) . ';';
				}

				$html .= sprintf(
					'<%s class="%s" style="%s">%s</%s>',
					$tag,
					esc_attr( $cell_classes ),
					$style,
					wp_kses_post( (string) $cell ),
					$tag
				);

				++$col_index;
			}

			$html .= '</tr>';
			++$row_index;
		}

		$html .= '</table>';

		return $html;
	}
}
