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
	 * @param array $args  {
	 *
	 * @type array  $items Key-value pairs (required)
	 *                     }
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

		$html = '<table role="presentation" class="component component-key-value-list" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 24px 0; font-size: 14px; line-height: 1.5;">';

		foreach ( $items as $key => $value ) {
			$html .= sprintf(
				'<tr class="kv-item"><td class="kv-key sce-muted sce-line" style="padding: 8px 16px 8px 0; color: %1$s; border-bottom: 1px solid %2$s;">%3$s</td><td class="kv-value sce-heading sce-line" style="padding: 8px 0; text-align: right; font-weight: 600; color: %4$s; border-bottom: 1px solid %2$s;">%5$s</td></tr>',
				self::color( 'muted' ),
				self::color( 'line' ),
				esc_html( (string) $key ),
				self::color( 'heading' ),
				esc_html( (string) $value )
			);
		}

		$html .= '</table>';

		return $html;
	}
}
