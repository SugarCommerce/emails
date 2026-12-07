<?php
/**
 * Palette
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Render;

use SugarCommerce\Text\Display\Color;
use SugarCommerce\Emails\Utils\Runtime;

/**
 * The colours of the design an email is being drawn in, for its components.
 *
 * A component is drawn while its tag is filled in, before the design wraps
 * it, and it writes its colours inline: Gmail's app for other accounts and
 * Outlook drop a `<style>` block, so a button coloured by the design's CSS
 * alone came out as the browser's blue link on half the inboxes. So the
 * email says which design it is being drawn in before its tags are filled
 * in (self::begin()), and every component asks here for the words, the
 * quiet words, the hairlines, the boxes and the buttons of that design --
 * the dark one's light words on its dark card, Black and white's black
 * buttons, the shop's colour on everybody else's.
 *
 * Outside an email -- a component drawn on its own, a test -- the colours
 * are Banner's, with WordPress's admin blue.
 *
 * Each colour also has a class (`sce-text`, `sce-muted`...), which the
 * light designs recolour for a mail client in dark mode.
 *
 * @since 1.0.0
 */
final class Palette {

	/**
	 * Each design's colours, by role.
	 *
	 * `accent` and `on_accent` are filled from the email's own colour unless
	 * the design has its own (Black and white). `link` likewise.
	 *
	 * The tones -- `info`, `success`, `warning`, `danger` -- are a soft box,
	 * each with the words that go on it (`on_success`...): an alert, a
	 * figure that went up or down. Black and white keeps them grey; the
	 * dark design has dark boxes with light words.
	 *
	 * @var array<string, array<string, string>>
	 */
	private const array DESIGNS = [
		'default'      => [
			'page'      => '#f4f5f7',
			'card'      => '#ffffff',
			'heading'   => '#111827',
			'text'      => '#1f2937',
			'muted'     => '#6b7280',
			'line'      => '#e5e7eb',
			'surface'   => '#f9fafb',
			'code_bg'   => '#f3f4f6',
			'code_text' => '#111827',
			'info'      => '#e8f1fb',
			'on_info'   => '#0b4f8a',
			'success'   => '#e6f4ea',
			'on_success' => '#0a6b2d',
			'warning'   => '#fff8e5',
			'on_warning' => '#7a5a00',
			'danger'    => '#fde8e8',
			'on_danger' => '#a61b1b',
		],
		'soft'         => [
			'page'      => '#fafbfc',
			'card'      => '#ffffff',
			'heading'   => '#2d3748',
			'text'      => '#4a5568',
			'muted'     => '#5f6b7a',
			'line'      => '#e8edf3',
			'surface'   => '#f7fafc',
			'code_bg'   => '#f7fafc',
			'code_text' => '#2d3748',
			'info'      => '#eef5fc',
			'on_info'   => '#1e5a8c',
			'success'   => '#ebf7ef',
			'on_success' => '#17643a',
			'warning'   => '#fff9e8',
			'on_warning' => '#7a5a00',
			'danger'    => '#fdecec',
			'on_danger' => '#9b2c2c',
		],
		'mono'         => [
			'page'      => '#ffffff',
			'card'      => '#ffffff',
			'heading'   => '#000000',
			'text'      => '#111111',
			'muted'     => '#555555',
			'line'      => '#d4d4d4',
			'surface'   => '#f5f5f5',
			'code_bg'   => '#f5f5f5',
			'code_text' => '#000000',
			'info'      => '#f5f5f5',
			'on_info'   => '#000000',
			'success'   => '#f5f5f5',
			'on_success' => '#000000',
			'warning'   => '#f5f5f5',
			'on_warning' => '#000000',
			'danger'    => '#f5f5f5',
			'on_danger' => '#000000',
			'accent'    => '#000000',
			'on_accent' => '#ffffff',
			'link'      => '#000000',
		],
		'notification' => [
			'page'      => '#ffffff',
			'card'      => '#ffffff',
			'heading'   => '#111827',
			'text'      => '#374151',
			'muted'     => '#6b7280',
			'line'      => '#e5e7eb',
			'surface'   => '#f9fafb',
			'code_bg'   => '#f3f4f6',
			'code_text' => '#111827',
			'info'      => '#e8f1fb',
			'on_info'   => '#0b4f8a',
			'success'   => '#e6f4ea',
			'on_success' => '#0a6b2d',
			'warning'   => '#fff8e5',
			'on_warning' => '#7a5a00',
			'danger'    => '#fde8e8',
			'on_danger' => '#a61b1b',
		],
		'dark'         => [
			'page'      => '#111111',
			'card'      => '#1a1a1a',
			'heading'   => '#f3f4f6',
			'text'      => '#e5e5e5',
			'muted'     => '#a1a1aa',
			'line'      => '#333333',
			'surface'   => '#232323',
			'code_bg'   => '#262626',
			'code_text' => '#f3f4f6',
			'info'      => '#13263b',
			'on_info'   => '#93c5fd',
			'success'   => '#10291a',
			'on_success' => '#6ee7a0',
			'warning'   => '#2e2508',
			'on_warning' => '#fcd34d',
			'danger'    => '#3a1515',
			'on_danger' => '#fca5a5',
			'link'      => '#9ec5fe',
			'dark'      => '1',
		],
	];

	/**
	 * The palettes in use, the newest last: an email can be drawn while
	 * another is (a preview inside a send), and each gets its own back.
	 *
	 * @var array<int, array<string, string>>
	 */
	private static array $stack = [];

	/**
	 * Start drawing in a design.
	 *
	 * @param string               $design  The design's name.
	 * @param array<string, mixed> $context The email's look: `color_primary`,
	 *                                      and `color_on_primary` and
	 *                                      `color_link` when it gives them.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function begin( string $design, array $context = [] ): void {
		self::$stack[] = self::for( $design, $context );
	}

	/**
	 * Stop drawing in the design begun last.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function end(): void {
		array_pop( self::$stack );
	}

	/**
	 * One colour of the design being drawn in.
	 *
	 * @param string $role `text`, `muted`, `line`, `accent` and the rest.
	 *
	 * @return string A hex colour.
	 * @since 1.0.0
	 */
	public static function get( string $role ): string {
		$palette = self::current();

		// A palette a plugin gave without a role has Banner's for it: a
		// tone fallen back to the words' colour is a box the words vanish in.
		return (string) ( $palette[ $role ] ?? self::DESIGNS['default'][ $role ] ?? $palette['text'] );
	}

	/**
	 * Whether the design is a dark one.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is_dark(): bool {
		return '1' === ( self::current()['dark'] ?? '' );
	}

	/**
	 * Every colour of the design being drawn in.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	public static function current(): array {
		$last = end( self::$stack );

		return false !== $last ? $last : self::for( 'default' );
	}

	/**
	 * A design's colours, with the email's own colour put in.
	 *
	 * A design a theme or a plugin brought is drawn with Banner's, as near
	 * as there is.
	 *
	 * @param string               $design  The design's name.
	 * @param array<string, mixed> $context The email's look.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	public static function for( string $design, array $context = [] ): array {
		$base    = self::DESIGNS[ $design ] ?? self::DESIGNS['default'];
		$primary = Color::hex( (string) ( $context['color_primary'] ?? '' ), '#2271b1' );
		$light   = Color::is_light( $primary );

		$palette = $base + [
			'accent'    => $primary,
			'on_accent' => Color::hex( (string) ( $context['color_on_primary'] ?? '' ), $light ? '#111111' : '#ffffff' ),
			'link'      => Color::hex( (string) ( $context['color_link'] ?? '' ), $light ? '#1d2327' : $primary ),
		];

		/**
		 * Filter the colours components are drawn in, for one design.
		 *
		 * A design a plugin brings can give its own here: `page`, `card`,
		 * `heading`, `text`, `muted`, `line`, `surface`, `code_bg`,
		 * `code_text`, `info`, `success`, `warning`, `danger` and the
		 * words on each (`on_info`...), `accent`, `on_accent`, `link`, and
		 * `dark` ('1').
		 *
		 * @param array<string, string> $palette The colours, by role.
		 * @param string                $design  The design.
		 * @param array<string, mixed>  $context The email's look.
		 */
		return (array) apply_filters( Runtime::hook( 'palette' ), $palette, $design, $context );
	}

	/**
	 * Forget every palette begun. For tests.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function reset(): void {
		self::$stack = [];
	}
}
