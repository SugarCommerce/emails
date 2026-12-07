<?php
/**
 * Downloads List Component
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
 * What there is to collect, as a card for each product.
 *
 * The cover, the name and the tier at the top; a button for each file
 * ("Download · ZIP · 1.2 GB") with the file's name beside it; how many
 * downloads and for how long under them; then anything else the product
 * gives -- a link, a note, an access code -- and its licence keys. A
 * bundle's products are groups inside its card, each with its own files,
 * rather than one long list.
 *
 * Every part is optional, and a part with nothing in it is not drawn: a
 * product with only a licence key is a card with a key in it.
 *
 * @since 1.0.0
 */
class DownloadsList extends Component {

	/**
	 * Draw it.
	 *
	 * @param array<string, mixed> $args {
	 *     @type array<int, array<string, mixed>> $downloads The products. Each:
	 *         `name`, `detail` (the tier), `image` (a URL), `files` (each
	 *         `name`, `url`, `type` such as ZIP, `size` such as 1.2 GB, and
	 *         `label` for the button in place of "Download"), `limits`
	 *         (a line under the files), `message` (said in place of files,
	 *         such as why there are none), `notes` (each `title`, `text`, `html`,
	 *         `url`, `link` (its words), `code`), `keys` (each `code`,
	 *         `label`, `caption`) and `groups` (what a bundle includes,
	 *         each a product of the same shape without groups of its own).
	 *     @type array<string, string> $labels `download`, `code`, `open`.
	 * }
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public static function render( array $args = [] ): string {
		$downloads = $args['downloads'] ?? $args;

		if ( empty( $downloads ) || ! is_array( $downloads ) ) {
			return '';
		}

		$labels = array_merge(
			[
				'download' => __( 'Download', 'sugarcommerce' ),
				'code'     => __( 'Code', 'sugarcommerce' ),
				'open'     => __( 'Open', 'sugarcommerce' ),
			],
			array_filter( (array) ( $args['labels'] ?? [] ), 'is_string' )
		);

		$html = '';

		foreach ( $downloads as $product ) {
			if ( is_array( $product ) ) {
				$html .= self::card( $product, $labels );
			}
		}

		return '' === $html ? '' : '<div class="component component-downloads-list" style="margin: 24px 0;">' . $html . '</div>';
	}

	/**
	 * One product's card.
	 *
	 * @param array<string, mixed>  $product The product.
	 * @param array<string, string> $labels  The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function card( array $product, array $labels ): string {
		// Its own files and notes, then what a bundle includes, then the
		// keys: a key is read once the files are in hand.
		$body = self::contents( array_diff_key( $product, [ 'keys' => true ] ), $labels );

		foreach ( (array) ( $product['groups'] ?? [] ) as $group ) {
			if ( ! is_array( $group ) ) {
				continue;
			}

			$inside = self::contents( $group, $labels );
			$name   = trim( (string) ( $group['name'] ?? '' ) );

			if ( '' === $inside && '' === $name ) {
				continue;
			}

			$detail = trim( (string) ( $group['detail'] ?? '' ) );
			$body  .= sprintf(
				'<tr><td class="download-group sce-line" style="padding: 14px 0 0; border-top: 1px solid %1$s;"><p class="download-group-name sce-heading" style="margin: 0 0 2px; font-size: 14px; font-weight: 600; color: %2$s;">%3$s%4$s</p>%5$s</td></tr>',
				self::color( 'line' ),
				self::color( 'heading' ),
				esc_html( $name ),
				'' === $detail ? '' : ' <span class="sce-muted" style="font-weight: 400; color: ' . self::color( 'muted' ) . ';">· ' . esc_html( $detail ) . '</span>',
				'' === $inside ? '' : '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $inside . '</table>'
			);
		}

		$body .= self::contents( [ 'keys' => (array) ( $product['keys'] ?? [] ) ], $labels );

		return sprintf(
			'<table role="presentation" class="download-item sce-card sce-line" width="100%%" cellpadding="0" cellspacing="0" border="0" style="width: 100%%; margin: 0 0 16px; border: 1px solid %1$s; border-radius: 12px; border-collapse: separate; background: %2$s;"><tr><td style="padding: 20px;"><table role="presentation" width="100%%" cellpadding="0" cellspacing="0" border="0">%3$s%4$s</table></td></tr></table>',
			self::color( 'line' ),
			self::color( 'card' ),
			self::head( $product ),
			$body
		);
	}

	/**
	 * The top of a card: the cover, the name and the tier.
	 *
	 * @param array<string, mixed> $product The product.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function head( array $product ): string {
		$name   = trim( (string) ( $product['name'] ?? '' ) );
		$detail = trim( (string) ( $product['detail'] ?? '' ) );
		$image  = trim( (string) ( $product['image'] ?? '' ) );

		if ( '' === $name && '' === $detail ) {
			return '';
		}

		$words = sprintf(
			'<p class="download-name sce-heading" style="margin: 0; font-size: 16px; line-height: 1.35; font-weight: 600; color: %1$s;">%2$s</p>%3$s',
			self::color( 'heading' ),
			esc_html( $name ),
			'' === $detail ? '' : sprintf(
				'<p class="download-description sce-muted" style="margin: 2px 0 0; font-size: 13px; line-height: 1.4; color: %1$s;">%2$s</p>',
				self::color( 'muted' ),
				esc_html( $detail )
			)
		);

		if ( '' === $image ) {
			return '<tr><td style="padding: 0 0 12px;">' . $words . '</td></tr>';
		}

		return sprintf(
			'<tr><td style="padding: 0 0 12px;"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="56" style="width: 56px; padding: 0 14px 0 0; vertical-align: middle;"><img src="%1$s" alt="" width="56" height="56" style="display: block; width: 56px; height: 56px; border-radius: 8px; object-fit: cover; border: 0;"></td><td style="vertical-align: middle;">%2$s</td></tr></table></td></tr>',
			esc_url( $image ),
			$words
		);
	}

	/**
	 * What a product, or a group inside one, gives: its files, their
	 * limits, its notes and its keys. As table rows.
	 *
	 * @param array<string, mixed>  $product The product or group.
	 * @param array<string, string> $labels  The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function contents( array $product, array $labels ): string {
		$rows  = '';
		$files = array_values( array_filter( (array) ( $product['files'] ?? [] ), 'is_array' ) );

		foreach ( $files as $file ) {
			$rows .= self::file( $file, $labels );
		}

		$message = trim( (string) ( $product['message'] ?? '' ) );

		if ( '' !== $message ) {
			$rows .= self::quiet( $message, '6px 0 0' );
		}

		$limits = trim( (string) ( $product['limits'] ?? '' ) );

		if ( '' !== $limits ) {
			$rows .= self::quiet( $limits, '8px 0 0' );
		}

		foreach ( (array) ( $product['notes'] ?? [] ) as $note ) {
			if ( is_array( $note ) ) {
				$rows .= self::note( $note, $labels );
			}
		}

		foreach ( (array) ( $product['keys'] ?? [] ) as $key ) {
			if ( is_array( $key ) && '' !== trim( (string) ( $key['code'] ?? '' ) ) ) {
				$rows .= '<tr><td style="padding: 12px 0 0;">' . CodeBlock::render( $key + [ 'inline' => true ] ) . '</td></tr>';
			}
		}

		return $rows;
	}

	/**
	 * One file: its name, and the button that downloads it.
	 *
	 * @param array<string, mixed>  $file   The file.
	 * @param array<string, string> $labels The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function file( array $file, array $labels ): string {
		$name  = trim( (string) ( $file['name'] ?? '' ) );
		$label = trim( (string) ( $file['label'] ?? '' ) );
		$words = implode(
			' · ',
			array_filter(
				[
					'' !== $label ? $label : $labels['download'],
					strtoupper( trim( (string) ( $file['type'] ?? '' ) ) ),
					trim( (string) ( $file['size'] ?? '' ) ),
				],
				'strlen'
			)
		);

		$url = trim( (string) ( $file['url'] ?? '' ) );

		// A file that can no longer be had says why, in quiet words, where
		// its button would be.
		$button = '' === $url
			? '<span class="sce-muted" style="font-size: 13px; color: ' . self::color( 'muted' ) . ';">' . esc_html( '' !== $label ? $label : (string) ( $file['note'] ?? '' ) ) . '</span>'
			: Button::render(
				[
					'text'   => $words,
					'url'    => $url,
					'style'  => 'small',
					'inline' => true,
				]
			);

		// A file given no name is its button alone: one file whose name is
		// the product's needs no second saying of it.
		if ( '' === $name ) {
			return '<tr><td class="download-file" style="padding: 6px 0;">' . $button . '</td></tr>';
		}

		return sprintf(
			'<tr><td class="download-file" style="padding: 6px 0;"><table role="presentation" width="100%%" cellpadding="0" cellspacing="0" border="0"><tr><td class="download-file-name sce-text sce-stack" style="padding: 0 12px 0 0; font-size: 14px; line-height: 1.4; color: %1$s; word-break: break-word;">%2$s</td><td class="sce-stack sce-stack-button" align="right" style="text-align: right; white-space: nowrap; vertical-align: middle;">%3$s</td></tr></table></td></tr>',
			self::color( 'text' ),
			esc_html( $name ),
			$button
		);
	}

	/**
	 * A note the product gives: words, a link, a code to type in.
	 *
	 * @param array<string, mixed>  $note   `title`, `text`, `html` (markup), `url`, `link`, `code`.
	 * @param array<string, string> $labels The words.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function note( array $note, array $labels ): string {
		$title = trim( (string) ( $note['title'] ?? '' ) );
		$text  = trim( (string) ( $note['text'] ?? '' ) );
		$url   = trim( (string) ( $note['url'] ?? '' ) );
		$code  = trim( (string) ( $note['code'] ?? '' ) );
		$mark  = trim( (string) ( $note['html'] ?? '' ) );

		if ( '' === $title && '' === $text && '' === $url && '' === $code && '' === $mark ) {
			return '';
		}

		$html = '';

		if ( '' !== $title ) {
			$html .= sprintf( '<p class="sce-heading" style="margin: 0 0 2px; font-size: 14px; font-weight: 600; color: %1$s;">%2$s</p>', self::color( 'heading' ), esc_html( $title ) );
		}

		if ( '' !== $text ) {
			$html .= sprintf( '<p class="sce-text" style="margin: 0 0 6px; font-size: 14px; line-height: 1.5; color: %1$s;">%2$s</p>', self::color( 'text' ), nl2br( esc_html( $text ) ) );
		}

		// A plugin's own markup, kept to what a post may hold.
		if ( '' !== $mark ) {
			$html .= sprintf( '<div class="sce-text" style="margin: 0 0 6px; font-size: 14px; line-height: 1.5; color: %1$s;">%2$s</div>', self::color( 'text' ), wp_kses_post( $mark ) );
		}

		if ( '' !== $url ) {
			$link  = trim( (string) ( $note['link'] ?? '' ) );
			$html .= Button::render(
				[
					'text'   => '' !== $link ? $link : $labels['open'],
					'url'    => $url,
					'style'  => 'small',
					'inline' => true,
				]
			);
		}

		if ( '' !== $code ) {
			$html .= '<div style="margin-top: 8px;">' . CodeBlock::render(
				[
					'code'   => $code,
					'label'  => $labels['code'],
					'inline' => true,
				]
			) . '</div>';
		}

		return sprintf(
			'<tr><td class="download-note sce-surface" style="padding: 12px 14px; background: %1$s; border-radius: 8px;">%2$s</td></tr><tr><td style="height: 4px; font-size: 0; line-height: 0;">&nbsp;</td></tr>',
			self::color( 'surface' ),
			$html
		);
	}

	/**
	 * A line of quiet words, as a row.
	 *
	 * @param string $words   What it says.
	 * @param string $padding Room round it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function quiet( string $words, string $padding ): string {
		return sprintf(
			'<tr><td class="download-limits sce-muted" style="padding: %1$s; font-size: 13px; line-height: 1.5; color: %2$s;">%3$s</td></tr>',
			esc_attr( $padding ),
			self::color( 'muted' ),
			esc_html( $words )
		);
	}
}
