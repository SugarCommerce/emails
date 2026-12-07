<?php
/**
 * Order Items Component
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Components;

use SugarCommerce\Emails\Abstracts\Component;
use SugarCommerce\Plugin\Build;

/**
 * What was bought, as a receipt: a hairline row for each line and the sums
 * under them.
 *
 * Not a grid. Each line is its name, with what it is -- the tier, how many
 * when more than one, anything else worth a word -- in quieter words under
 * it, and its price at the right. The sums follow, the total in bold, and
 * then the facts of the payment (paid with, the order number, the date) as
 * quiet label-and-value rows. Two columns that fold into a phone's width
 * without a header row to explain them.
 *
 * An amount is either an integer in the currency's smallest unit -- cents,
 * pence -- or a string that is already written out. An integer is written
 * out by `format` when one is given, by sugarcommerce/money when it is
 * installed, and as the currency code and its own decimals (two for most,
 * none for JPY, three for BHD) when neither is: a list of order lines
 * should not need an opinion about currency, and a plugin that has already
 * formatted its amounts should not have them formatted again.
 *
 * Every word in it can be replaced through `labels`, so a receipt in German
 * has no English left in it. Its colours are the design's (Palette).
 *
 * @since 1.0.0
 */
class OrderItems extends Component {

	/**
	 * Currencies with no minor unit: an amount is a whole number of yen,
	 * won, francs.
	 *
	 * @var string[]
	 */
	private const array ZERO_DECIMAL = [ 'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'vnd', 'vuv', 'xaf', 'xof', 'xpf' ];

	/**
	 * Currencies with three digits after the point.
	 *
	 * @var string[]
	 */
	private const array THREE_DECIMAL = [ 'bhd', 'jod', 'kwd', 'omr', 'tnd' ];

	/**
	 * Draw it.
	 *
	 * @param array<string, mixed> $args {
	 *     @type array<int, array<string, mixed>> $items     Lines: `name`, `quantity`, `price` (each),
	 *                                                       optionally `total` (the line), `detail`
	 *                                                       (the tier, in quieter words) and `lines`
	 *                                                       (more quiet lines under it), `html`
	 *                                                       (lines of markup, kept to a post's) and
	 *                                                       `image` (a picture's URL).
	 *     @type array<int, array<string, mixed>> $rows      The sums under the lines, each `label`,
	 *                                                       `amount` and optionally `key` and
	 *                                                       `strong`. Given, these are the sums, and
	 *                                                       the five below are not read.
	 *     @type int|string                       $subtotal  Worked out from the lines when left out and
	 *                                                       they are integers.
	 *     @type int|string                       $discount  Taken off. Left out, or 0, for none.
	 *     @type int|string                       $shipping  Added on.
	 *     @type int|string                       $tax       Added on.
	 *     @type int|string                       $total     Worked out when left out and the rest are
	 *                                                       integers.
	 *     @type string                           $title     A heading above it: "Receipt".
	 *     @type string                           $reference Beside the heading, at the right: a number.
	 *     @type array<int|string, mixed>         $meta      Facts under the sums, `label => value` or
	 *                                                       a list of `[ 'label' =>, 'value' => ]`.
	 *     @type string|string[]                  $note      Small print at the foot.
	 *     @type string                           $currency  A currency code, for an integer amount.
	 *     @type callable                         $format    Given an integer amount and the currency,
	 *                                                       returns it written out.
	 *     @type array<string, string>            $labels    `quantity` (with %d), `subtotal`,
	 *                                                       `discount`, `shipping`, `tax`, `total`.
	 * }
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$items = $args['items'] ?? [];

		if ( ! is_array( $items ) || [] === $items ) {
			return '';
		}

		$currency = (string) ( $args['currency'] ?? 'USD' );
		$format   = $args['format'] ?? null;
		$label    = array_merge( self::labels(), array_filter( (array) ( $args['labels'] ?? [] ), 'is_string' ) );
		$money    = static fn( mixed $amount ): string => esc_html( self::amount( $amount, $currency, $format ) );

		$note  = self::note( $args );
		$html  = '<table role="presentation" class="component component-order-items" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 24px 0 ' . ( '' === $note ? '24px' : '12px' ) . '; font-size: 15px; line-height: 1.5;">';
		$html .= self::heading( $args );

		// Summed only while every amount is a number: a sum of strings
		// somebody already wrote out is not one.
		$sum = 0;

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$quantity = max( 0, (int) ( $item['quantity'] ?? 1 ) );
			$price    = $item['price'] ?? 0;
			$line     = $item['total'] ?? ( is_int( $price ) ? $price * $quantity : $price );

			$sum = null !== $sum && is_int( $line ) ? $sum + $line : null;

			$html .= self::item( $item, $quantity, $money( $line ), $label );
		}

		$html .= self::sums( $args, $sum, $money, $label );
		$html .= self::meta( $args );

		return $html . '</table>' . $note;
	}

	/**
	 * The heading row, when there is one: "VAT invoice" and its number.
	 *
	 * @param array<string, mixed> $args What render() was given.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function heading( array $args ): string {
		$title     = trim( (string) ( $args['title'] ?? '' ) );
		$reference = trim( (string) ( $args['reference'] ?? '' ) );

		if ( '' === $title && '' === $reference ) {
			return '';
		}

		return sprintf(
			'<tr class="order-heading-row"><td class="order-heading sce-heading" style="padding: 0 0 10px; font-size: 13px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: %1$s; border-bottom: 1px solid %2$s;">%3$s</td><td class="order-reference sce-muted" style="padding: 0 0 10px; font-size: 13px; text-align: right; color: %4$s; border-bottom: 1px solid %2$s; white-space: nowrap;">%5$s</td></tr>',
			self::color( 'heading' ),
			self::color( 'line' ),
			esc_html( $title ),
			self::color( 'muted' ),
			esc_html( $reference )
		);
	}

	/**
	 * One line of the order.
	 *
	 * @param array<string, mixed>  $item     The line.
	 * @param int                   $quantity How many.
	 * @param string                $amount   What it cost, escaped.
	 * @param array<string, string> $label    The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function item( array $item, int $quantity, string $amount, array $label ): string {
		$under = array_filter(
			[
				trim( (string) ( $item['detail'] ?? '' ) ),
				$quantity > 1 ? sprintf( $label['quantity'], $quantity ) : '',
			],
			'strlen'
		);

		$quiet = '' === implode( '', $under ) ? '' : '<br /><span class="order-item-detail sce-muted" style="font-size: 13px; color: ' . self::color( 'muted' ) . ';">' . esc_html( implode( ' · ', $under ) ) . '</span>';

		foreach ( (array) ( $item['lines'] ?? [] ) as $more ) {
			if ( is_scalar( $more ) && '' !== trim( (string) $more ) ) {
				$quiet .= '<br /><span class="order-item-detail sce-muted" style="font-size: 13px; color: ' . self::color( 'muted' ) . ';">' . esc_html( (string) $more ) . '</span>';
			}
		}

		// Markup of the plugin's own under it -- a note with a link in it --
		// each on a line of its own, as given and kept to what a post may
		// hold.
		foreach ( (array) ( $item['html'] ?? [] ) as $more ) {
			if ( is_string( $more ) && '' !== trim( $more ) ) {
				$quiet .= '<span class="order-item-detail sce-muted" style="font-size: 13px; color: ' . self::color( 'muted' ) . ';"><br />' . wp_kses_post( $more ) . '</span>';
			}
		}

		$words = '<span class="sce-heading" style="font-weight: 600; color: ' . self::color( 'heading' ) . ';">' . esc_html( (string) ( $item['name'] ?? '' ) ) . '</span>' . $quiet;
		$image = trim( (string) ( $item['image'] ?? '' ) );

		// A picture beside the name, where the line has one: a small table
		// inside the cell, so the price column stays where it is.
		if ( '' !== $image ) {
			$words = sprintf(
				'<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="48" style="width: 48px; padding: 0 12px 0 0; vertical-align: top;"><img src="%1$s" alt="" width="48" height="48" style="display: block; width: 48px; height: 48px; border-radius: 6px; object-fit: cover; border: 0;"></td><td style="vertical-align: top;">%2$s</td></tr></table>',
				esc_url( $image ),
				$words
			);
		}

		return sprintf(
			'<tr class="order-item-row"><td class="order-item-name sce-text sce-line" style="padding: 12px 16px 12px 0; vertical-align: top; color: %1$s; border-bottom: 1px solid %2$s;">%3$s</td><td class="order-item-total sce-text sce-line" style="padding: 12px 0; vertical-align: top; text-align: right; white-space: nowrap; color: %1$s; border-bottom: 1px solid %2$s;">%4$s</td></tr>',
			self::color( 'text' ),
			self::color( 'line' ),
			$words,
			$amount
		);
	}

	/**
	 * The sums under the lines.
	 *
	 * @param array<string, mixed>  $args  What render() was given.
	 * @param int|null              $sum   The lines added up, when they could be.
	 * @param callable              $money Writes an amount out.
	 * @param array<string, string> $label The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function sums( array $args, ?int $sum, callable $money, array $label ): string {
		$rows = $args['rows'] ?? null;

		if ( is_array( $rows ) ) {
			$html  = '';
			$first = true;

			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) || '' === trim( (string) ( $row['label'] ?? '' ) ) ) {
					continue;
				}

				$amount = $row['amount'] ?? '';
				$html  .= self::row( (string) ( $row['key'] ?? '' ), (string) $row['label'], '' === $amount ? '' : $money( $amount ), ! empty( $row['strong'] ), $first );
				$first  = false;
			}

			return $html;
		}

		$html     = '';
		$subtotal = $args['subtotal'] ?? $sum;
		$running  = is_int( $subtotal ) ? $subtotal : null;
		$first    = true;

		if ( null !== $subtotal ) {
			$html .= self::row( 'subtotal', $label['subtotal'], $money( $subtotal ), false, $first );
			$first = false;
		}

		foreach ( [
			'discount' => -1,
			'shipping' => 1,
			'tax'      => 1,
		] as $part => $sign ) {
			$value = $args[ $part ] ?? null;

			if ( null === $value || 0 === $value || '' === $value ) {
				continue;
			}

			$running = null !== $running && is_int( $value ) ? $running + $sign * $value : null;
			$html   .= self::row( $part, $label[ $part ], ( $sign < 0 ? '−' : '' ) . $money( $value ), false, $first );
			$first   = false;
		}

		$total = $args['total'] ?? $running;

		if ( null !== $total ) {
			$html .= self::row( 'total', $label['total'], $money( $total ), true, $first );
		}

		return $html;
	}

	/**
	 * The facts under the sums: paid with, the order, the date.
	 *
	 * @param array<string, mixed> $args What render() was given.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function meta( array $args ): string {
		$html  = '';
		$first = true;

		foreach ( (array) ( $args['meta'] ?? [] ) as $key => $value ) {
			$name = is_array( $value ) ? (string) ( $value['label'] ?? '' ) : (string) $key;
			$said = is_array( $value ) ? (string) ( $value['value'] ?? '' ) : ( is_scalar( $value ) ? (string) $value : '' );

			if ( '' === trim( $name ) || '' === trim( $said ) ) {
				continue;
			}

			$html .= sprintf(
				'<tr class="order-meta-row"><td class="order-meta-label sce-muted" style="padding: %1$s 16px 2px 0; font-size: 13px; color: %2$s;">%3$s</td><td class="order-meta-value sce-text" style="padding: %1$s 0 2px; font-size: 13px; text-align: right; white-space: nowrap; color: %4$s;">%5$s</td></tr>',
				$first ? '18px' : '2px',
				self::color( 'muted' ),
				esc_html( $name ),
				self::color( 'text' ),
				esc_html( $said )
			);

			$first = false;
		}

		return $html;
	}

	/**
	 * The small print at the foot, a paragraph a line.
	 *
	 * @param array<string, mixed> $args What render() was given.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function note( array $args ): string {
		$lines = array_filter( array_map( 'trim', array_map( 'strval', array_filter( (array) ( $args['note'] ?? [] ), 'is_scalar' ) ) ), 'strlen' );
		$html  = '';

		foreach ( $lines as $line ) {
			$html .= sprintf(
				'<p class="order-note sce-muted" style="margin: 0 0 8px; font-size: 13px; line-height: 1.5; color: %1$s;">%2$s</p>',
				self::color( 'muted' ),
				esc_html( $line )
			);
		}

		return $html;
	}

	/**
	 * An amount, written out.
	 *
	 * @param mixed $amount   An integer in the smallest unit, or a string
	 *                        already written out.
	 * @param string $currency The currency code.
	 * @param mixed  $format   The plugin's own formatter, if it has one.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function amount( mixed $amount, string $currency, mixed $format = null ): string {
		if ( ! is_int( $amount ) ) {
			return is_scalar( $amount ) ? (string) $amount : '';
		}

		if ( is_callable( $format ) ) {
			return (string) call_user_func( $format, $amount, $currency );
		}

		// sugarcommerce/money in this build, which this package can do
		// without: asked by name, never imported, so a plugin that left it
		// out never formats with SugarCart's unprefixed copy.
		$money = Build::sibling( __NAMESPACE__, 3, 'Money\\Money' );

		if ( class_exists( $money ) ) {
			return $money::format( $amount, [ 'currency' => $currency ] );
		}

		$decimals = self::decimals( $currency );

		return strtoupper( $currency ) . ' ' . number_format( $amount / ( 10 ** $decimals ), $decimals );
	}

	/**
	 * How many digits a currency has after the point, for the fallback.
	 *
	 * Two for nearly all of them, but dividing by 100 is wrong for twenty:
	 * none for JPY, KRW, VND, the CFA francs and the rest of the fifteen
	 * Stripe calls zero-decimal, and three for the five dinars and rials,
	 * the same list sugarcommerce/money keeps. Without it ¥1,000 is written
	 * as "JPY 10.00".
	 *
	 * @param string $currency The currency code.
	 *
	 * @return int
	 * @since 1.0.0
	 */
	private static function decimals( string $currency ): int {
		$code = strtolower( trim( $currency ) );

		if ( in_array( $code, self::ZERO_DECIMAL, true ) ) {
			return 0;
		}

		return in_array( $code, self::THREE_DECIMAL, true ) ? 3 : 2;
	}

	/**
	 * One line of the sums: a quiet label at the left, the amount at the
	 * right; the total in bold with a line over it.
	 *
	 * Classed `order-{key}-row`, `order-label` and `order-value`, for a
	 * design or a theme's copy of one that colours them.
	 *
	 * @param string $part   Which: `subtotal`, `discount`, `tax`, `total`...
	 * @param string $label  What it is called.
	 * @param string $value  The amount, already escaped; empty for a line
	 *                       that is all words ("Includes £2.00 VAT").
	 * @param bool   $strong Whether it is the total.
	 * @param bool   $first  Whether it is the first, with room above it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function row( string $part, string $label, string $value, bool $strong, bool $first ): string {
		$top    = $strong ? 'padding-top: 10px; border-top: 1px solid ' . self::color( 'line' ) . ';' : 'padding-top: ' . ( $first ? '14px' : '3px' ) . ';';
		$weight = $strong ? 'font-weight: 700; font-size: 16px; color: ' . self::color( 'heading' ) . ';' : 'font-size: 14px; color: ' . self::color( 'muted' ) . ';';
		$class  = $strong ? 'sce-heading' : 'sce-muted';
		$part   = sanitize_html_class( $part );

		if ( '' === $value ) {
			return sprintf(
				'<tr class="order-%1$s-row"><td colspan="2" class="order-label %2$s" style="%3$s padding-bottom: 3px; text-align: right; %4$s">%5$s</td></tr>',
				esc_attr( $part ),
				$class,
				$top,
				$weight,
				esc_html( $label )
			);
		}

		return sprintf(
			'<tr class="order-%1$s-row"><td class="order-label %2$s" style="%3$s padding-bottom: 3px; padding-right: 16px; %4$s">%5$s</td><td class="order-value%6$s %2$s" style="%3$s padding-bottom: 3px; text-align: right; white-space: nowrap; %4$s">%7$s</td></tr>',
			esc_attr( $part ),
			$class,
			$top,
			$weight,
			esc_html( $label ),
			'discount' === $part ? ' order-discount' : ( $strong ? ' order-total-value' : '' ),
			$value
		);
	}

	/**
	 * The words in the table.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function labels(): array {
		return [
			/* translators: %d: how many of a line were bought. */
			'quantity' => __( 'Qty %d', 'sugarcommerce' ),
			'total'    => __( 'Total', 'sugarcommerce' ),
			'subtotal' => __( 'Subtotal', 'sugarcommerce' ),
			'discount' => __( 'Discount', 'sugarcommerce' ),
			'shipping' => __( 'Shipping', 'sugarcommerce' ),
			'tax'      => __( 'Tax', 'sugarcommerce' ),
		];
	}
}
