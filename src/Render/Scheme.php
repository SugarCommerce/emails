<?php
/**
 * Scheme
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Render;

/**
 * An email as a light or a dark mail app shows it, for a preview.
 *
 * The designs say how they look in a mail app set to dark mode, with
 * `@media (prefers-color-scheme: dark)`. A preview in the admin is a frame
 * of the admin's own page, and a browser follows the computer's setting
 * there too: on a Mac in dark mode every light design was previewed as its
 * dark-mode version, which is not what most of its readers will see.
 *
 * So a preview chooses: light, the default, with those rules switched
 * off; or dark, with them switched on whatever the computer says. What is
 * sent is never changed by this.
 *
 * @since 1.0.0
 */
final class Scheme {

	/**
	 * The schemes a preview can be drawn in.
	 *
	 * @var string[]
	 */
	public const array SCHEMES = [ 'light', 'dark' ];

	/**
	 * An email's markup, held to one scheme.
	 *
	 * @param string $html   The email.
	 * @param string $scheme `light` or `dark`; anything else is light.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function force( string $html, string $scheme = 'light' ): string {
		$dark = 'dark' === $scheme;

		// The dark-mode rules: always, or never.
		$html = (string) preg_replace( '/@media\s*\(\s*prefers-color-scheme\s*:\s*dark\s*\)/i', $dark ? '@media all' : '@media not all', $html );

		// And what the document says it supports, so a browser does not
		// darken what is left on its own.
		$html = (string) preg_replace(
			'/(<meta\s+name="(?:color-scheme|supported-color-schemes)"\s+content=")[^"]*(")/i',
			'${1}' . ( $dark ? 'dark' : 'light' ) . '${2}',
			$html
		);

		return (string) preg_replace(
			'/((?:supported-)?color-schemes?\s*:\s*)light\s+dark/i',
			'${1}' . ( $dark ? 'dark' : 'light' ),
			$html
		);
	}

	/**
	 * The scheme a request asked for.
	 *
	 * @param mixed $asked What was sent.
	 *
	 * @return string `light` or `dark`.
	 * @since 1.0.0
	 */
	public static function of( mixed $asked ): string {
		return in_array( $asked, self::SCHEMES, true ) ? (string) $asked : 'light';
	}
}
