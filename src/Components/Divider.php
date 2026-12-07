<?php
/**
 * Divider Component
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
 * Divider Component
 *
 * Simple horizontal rule for content separation.
 *
 * @since 1.0.0
 */
class Divider extends Component {

	/**
	 * Render divider component
	 *
	 * @param array $args Not used, kept for consistency
	 *
	 * @return string Divider HTML
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		return '<table role="presentation" class="component component-divider" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 32px 0;"><tr><td class="sce-line" style="border-top: 1px solid ' . self::color( 'line' ) . '; font-size: 0; line-height: 0; height: 1px;">&nbsp;</td></tr></table>';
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
		return 'style';
	}
}
