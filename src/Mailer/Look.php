<?php
/**
 * Look
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Mailer;

use SugarCommerce\Text\Display\Color;
use SugarCommerce\Text\Text;
use SugarCommerce\Emails\Mailer;
use SugarCommerce\Emails\Parts\Logo;
use SugarCommerce\Emails\Templates;
use SugarCommerce\Support\Site;

/**
 * The design, the colour, the logo and the footer of every email.
 *
 * One answer for all of them, read where an email is built: a send, a
 * preview and a test are drawn from the same things, so what the Look card's
 * preview shows is what is sent.
 *
 * The designs are the library's templates. Which of them a site is offered,
 * and any another plugin brings with a file of its own, is templates(). The
 * words drawn on the colour and the links beside it are worked out from the
 * colour, so a pale brand colour gets dark words on it and nobody has to be
 * told about contrast.
 *
 * @since 1.0.0
 */
final class Look {

	/**
	 * The colour of a site whose theme gives none: WordPress's admin blue.
	 *
	 * @var string
	 */
	public const string ADMIN_BLUE = '#2271b1';

	/**
	 * A look that has not been saved, while something is being drawn in it.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $trying = null;

	/**
	 * The design of the email that is being built now.
	 *
	 * @var string
	 */
	private string $drawing = '';

	/**
	 * Give the look its mailer.
	 *
	 * @param Mailer $mailer The mailer.
	 *
	 * @since 1.0.0
	 */
	public function __construct( private Mailer $mailer ) {}

	/**
	 * The designs an email can be drawn in.
	 *
	 * @return array<string, array{label: string, description: string, file: string}>
	 *         By name. `file` is empty for one of the library's own.
	 * @since 1.0.0
	 */
	public function templates(): array {
		$templates = $this->mailer->config( 'templates' );
		$templates = is_array( $templates ) ? $templates : self::library_templates();

		// The designs a plugin offers, by name and in its order, out of the
		// library's or its own list. Another plugin's, from the filter
		// below, are offered as well.
		$designs = $this->mailer->config( 'designs' );

		if ( is_array( $designs ) ) {
			$templates = array_replace(
				array_intersect_key( array_flip( array_map( 'strval', $designs ) ), $templates ),
				array_intersect_key( $templates, array_flip( array_map( 'strval', $designs ) ) )
			);
		}

		/**
		 * Filter the designs an email can be drawn in.
		 *
		 * Another plugin adds its own with the path of an .html file. The
		 * file is a whole email with `{content}` where the wording goes; it
		 * can also use `{title}`, `{logo}`, `{footer}`, `{color_primary}`,
		 * `{color_on_primary}` and `{color_link}`. Where the heading and the
		 * logo sit is the design's own.
		 *
		 *     $templates['letterhead'] = [
		 *         'label'       => 'Letterhead',
		 *         'description' => 'Our headed paper.',
		 *         'file'        => __DIR__ . '/letterhead.html',
		 *     ];
		 *
		 * @param array<string, array<string, string>> $templates By name.
		 */
		$templates = (array) apply_filters( $this->mailer->hook( 'email_templates' ), $templates );
		$clean     = [];

		foreach ( $templates as $name => $template ) {
			$name = sanitize_key( (string) $name );

			if ( '' === $name || ! is_array( $template ) ) {
				continue;
			}

			$clean[ $name ] = [
				'label'       => (string) ( $template['label'] ?? Text::humanize( $name ) ),
				'description' => (string) ( $template['description'] ?? '' ),
				'file'        => (string) ( $template['file'] ?? '' ),
			];
		}

		return $clean;
	}

	/**
	 * Draw something in a look that has not been saved.
	 *
	 * For a preview: the look on the screen is used while `$draw` runs and
	 * is forgotten when it returns. Nothing is written anywhere.
	 *
	 * @param array<string, mixed> $look Any of `template`, `color`, `logo`
	 *                                   (an attachment id), `logo_height`
	 *                                   and `footer`; and for one email's
	 *                                   card, `no_heading`.
	 * @param callable             $draw What to run.
	 *
	 * @return mixed Whatever `$draw` returned.
	 * @since 1.0.0
	 */
	public function trying( array $look, callable $draw ): mixed {
		$before       = $this->trying;
		$this->trying = $look;

		try {
			return $draw();
		} finally {
			$this->trying = $before;
		}
	}

	/**
	 * One thing about the look being tried, or null when nothing is.
	 *
	 * @param string $key Which.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public function tried( string $key ): mixed {
		return $this->trying[ $key ] ?? null;
	}

	/**
	 * What the site chose on the Look card, or would have by default.
	 *
	 * Where the heading and the logo sit is each design's own, and a footer
	 * box left empty is the default footer -- none, unless the plugin gives
	 * one. What a site saved for either before (`header_align`,
	 * `footer_enabled`) is not read.
	 *
	 * @return array{template: string, color: string, logo: int, logo_height: string, footer: string}
	 * @since 1.0.0
	 */
	public function chosen(): array {
		$store = $this->mailer->store();
		$saved = $store->all();
		$read  = static fn( string $part, mixed $fallback ): mixed => $saved[ $store->key( $part ) ] ?? $fallback;

		$look = [
			'template'    => $read( 'template', '' ),
			'color'       => $read( 'color', '' ),
			'logo'        => $read( 'logo', 0 ),
			'logo_height' => $read( 'logo_height', '' ),
			'footer'      => $read( 'footer', '' ),
		];

		if ( null !== $this->trying ) {
			$look = array_merge( $look, array_intersect_key( $this->trying, $look ) );
		}

		$color   = strtolower( trim( (string) $look['color'] ) );
		$heights = $this->heights();
		$height  = is_scalar( $look['logo_height'] ) ? (string) $look['logo_height'] : '';
		$logo    = is_numeric( $look['logo'] ) ? max( 0, (int) $look['logo'] ) : 0;

		return [
			'template'    => $this->design( (string) $look['template'] ),

			// Six hex digits or it is not a colour: it goes into a style
			// attribute as it is.
			'color'       => 1 === preg_match( '/^#[0-9a-f]{6}$/', $color ) ? $color : $this->colour(),
			'logo'        => $logo,
			'logo_height' => isset( $heights[ $height ] ) ? $height : 'medium',
			'footer'      => trim( (string) $look['footer'] ),
		];
	}

	/**
	 * A design that is offered, from a name that may not be one.
	 *
	 * A design the library no longer ships is drawn in the one nearest it
	 * (Templates::RETIRED): a site that chose Plain has Compact, one that
	 * chose Invoice has Banner. Anything else not offered is Banner.
	 *
	 * @param string $name A design's name, as saved or asked for.
	 * @param string $none What to answer for a name that is no design:
	 *                     `default`, or empty for "none of its own".
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function design( string $name, string $none = 'default' ): string {
		$name    = sanitize_key( $name );
		$offered = $this->templates();

		if ( isset( $offered[ $name ] ) ) {
			return $name;
		}

		$nearest = Templates::RETIRED[ $name ] ?? '';

		if ( '' !== $nearest && isset( $offered[ $nearest ] ) ) {
			return $nearest;
		}

		return isset( Templates::RETIRED[ $name ] ) ? 'default' : $none;
	}

	/**
	 * The look of one email, as it is about to be drawn.
	 *
	 * @param string $id The email, or empty for the look on its own.
	 *
	 * @return array{template: string, color: string, logo_url: string, logo_height: int, footer: string}
	 *         `footer` is plain text, a line to a line.
	 * @since 1.0.0
	 */
	public function brand( string $id = '' ): array {
		$chosen = $this->chosen();
		$email  = '' === $id ? null : $this->mailer->registry()->get( $id );

		// One design for every email, chosen on the Look card. Only an
		// email registered with a design of its own in code is drawn in
		// another -- and one registered with a design that has since gone
		// in the one nearest it.
		$own = $this->design( (string) ( $email['template'] ?? '' ), '' );

		$heights = $this->heights();
		$brand   = [
			'template'    => '' !== $own ? $own : $chosen['template'],
			'color'       => $chosen['color'],
			'logo_url'    => $chosen['logo'] > 0 ? (string) wp_get_attachment_image_url( $chosen['logo'], 'medium' ) : '',
			'logo_height' => (int) ( $heights[ $chosen['logo_height'] ] ?? 48 ),
			'footer'      => $this->footer( $chosen ),
		];

		/**
		 * Filter the look of an email as it is about to be drawn.
		 *
		 * @param array<string, mixed> $brand `template`, `color` (six-digit
		 *                                    hex), `logo_url`, `logo_height`
		 *                                    (pixels) and `footer` (plain
		 *                                    text, a line to a line).
		 * @param string               $id    The email, or empty for the
		 *                                    look on its own.
		 */
		$filtered = (array) apply_filters( $this->mailer->hook( 'email_brand' ), $brand, $id );

		// A filter that drops a key gets the site's own back for it.
		return $filtered + $brand;
	}

	/**
	 * What an email is handed: its design, and what the design is filled
	 * in with.
	 *
	 * Also for an email built by hand -- a sign-in link, a note written to
	 * one customer -- so it looks like the others:
	 *
	 *     $look = $mailer->look()->settings();
	 *     Email::make()->template( $look['template'] )->context( $look['context'] );
	 *
	 * @param string $id    The email, or empty for the look on its own.
	 * @param mixed  $about What the email is about, handed to the footer's
	 *                      links; null for none.
	 *
	 * @return array{template: string, context: array<string, string>}
	 * @since 1.0.0
	 */
	public function settings( string $id = '', mixed $about = null ): array {
		$brand = $this->brand( $id );
		$lines = array_filter( array_map( 'trim', explode( "\n", (string) $brand['footer'] ) ), 'strlen' );
		$file  = $this->templates()[ (string) $brand['template'] ]['file'] ?? '';

		// A design another plugin brought with a file of its own: the
		// library reads designs from its own folder and the theme's, and
		// this is neither.
		if ( '' !== $file ) {
			Templates::register_file( (string) $brand['template'], $file );
		}

		// Every email is built by asking this first -- a send, a preview, a
		// test -- so this is where the design of the one being built is
		// noted. See self::drawing().
		$this->drawing = (string) $brand['template'];

		// The logo is the business's, named as it is; a site that has not
		// said one is its title.
		$store = $this->mailer->store();
		$alt   = trim( (string) $store->get( $store->key( 'business_name' ), '' ) );

		return [
			'template' => (string) $brand['template'],
			'context'  => [
				'color_primary' => (string) $brand['color'],
				'logo'          => Logo::render(
					[
						'url'    => (string) $brand['logo_url'],
						'alt'    => '' !== $alt ? $alt : Site::name(),
						'height' => (int) $brand['logo_height'],
					]
				),

				// Text, a line to a line. What a site types here is not
				// markup and is not treated as any.
				'footer'        => implode( '<br />', array_map( 'esc_html', $lines ) ),

				// The plugin's own links above it -- a way back to the
				// buyer's account, where to write for help -- for this
				// email (`footer_links`).
				'footer_links'  => $this->links( $id, $about ),
			],
		];
	}

	/**
	 * The links a plugin puts in the footer of one email, drawn.
	 *
	 * Given by the mailer's `footer_links`, a callable handed the email's
	 * id and what it is about (null for a preview of nothing, or the look
	 * on its own) that returns `[ 'words' => 'url' ]` -- `mailto:` and
	 * `https:` both -- or nothing for an email that should have none, such
	 * as one to the site itself.
	 *
	 * @param string $id    The email; empty for the look on its own.
	 * @param mixed  $about What it is about: a record, an id, or null.
	 *
	 * @return string Markup; empty for none.
	 * @since 1.0.0
	 */
	private function links( string $id, mixed $about = null ): string {
		$given = $this->mailer->config( 'footer_links' );
		$links = is_callable( $given ) ? (array) $given( $id, $about ) : [];
		$drawn = [];

		foreach ( $links as $words => $url ) {
			$words = trim( (string) $words );
			$url   = trim( (string) $url );

			if ( '' === $words || '' === $url ) {
				continue;
			}

			$drawn[] = sprintf(
				'<a href="%1$s" class="sce-footer-link" style="color: inherit; font-weight: 600; text-decoration: none;">%2$s</a>',
				esc_url( $url, [ 'https', 'http', 'mailto' ] ),
				esc_html( $words )
			);
		}

		return implode( '<br />', $drawn );
	}

	/**
	 * The design of the email that is being built now.
	 *
	 * A merge tag is handed the record and nothing else, and one may need
	 * to know more: a list of what was bought can be a short list in every
	 * design but an invoice, where it is the invoice. An email asks
	 * self::settings() for its look immediately before its tags are filled
	 * in, so the design asked for last is the design of the email a tag is
	 * being filled in for.
	 *
	 * @return string A design's name, or empty before any email is built.
	 * @since 1.0.0
	 */
	public function drawing(): string {
		return $this->drawing;
	}

	/**
	 * The footer of a site that has not written one.
	 *
	 * @return string Plain text, a line to a line.
	 * @since 1.0.0
	 */
	public function default_footer(): string {
		$given = $this->mailer->config( 'default_footer' );

		return is_callable( $given ) ? (string) call_user_func( $given ) : '';
	}

	/**
	 * The colour emails go out in until the site picks one.
	 *
	 * The plugin's `colour` when it gives one; otherwise the site's own
	 * accent -- the active theme's colour called `primary` or `accent` in
	 * its theme.json palette, or its first that is neither near white nor
	 * near black (those are its page and its words) -- and WordPress's admin
	 * blue for a theme with no palette.
	 *
	 * @return string Six hex digits.
	 * @since 1.0.0
	 */
	public function colour(): string {
		$given = strtolower( trim( (string) $this->mailer->config( 'colour', '' ) ) );

		if ( 1 === preg_match( '/^#[0-9a-f]{6}$/', $given ) ) {
			return $given;
		}

		return self::theme_colour() ?? self::ADMIN_BLUE;
	}

	/**
	 * The active theme's accent, from its palette.
	 *
	 * @return string|null Six hex digits, or null when the theme has none
	 *                     to give.
	 * @since 1.0.0
	 */
	public static function theme_colour(): ?string {
		$palette = wp_get_global_settings( [ 'color', 'palette', 'theme' ] );
		$colours = [];

		foreach ( is_array( $palette ) ? $palette : [] as $entry ) {
			$hex = Color::hex( (string) ( $entry['color'] ?? '' ), '' );

			if ( '' !== $hex && is_array( $entry ) ) {
				$colours[ sanitize_key( (string) ( $entry['slug'] ?? '' ) ) ] = $hex;
			}
		}

		foreach ( [ 'primary', 'accent', 'accent-1' ] as $slug ) {
			if ( isset( $colours[ $slug ] ) ) {
				return $colours[ $slug ];
			}
		}

		// A theme's first colours are often its page and its words: white
		// and black are no colour to put an email in.
		foreach ( $colours as $hex ) {
			if ( (float) Color::ratio( $hex, '#ffffff' ) > 1.2 && (float) Color::ratio( $hex, '#000000' ) > 1.4 ) {
				return $hex;
			}
		}

		return null;
	}

	/**
	 * Whether the chosen logo is an SVG, which Gmail and Outlook do not
	 * draw: the email goes with an empty space where the logo should be.
	 *
	 * @param int|null $logo An attachment id; the chosen one when null.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function logo_is_svg( ?int $logo = null ): bool {
		$logo ??= (int) $this->chosen()['logo'];

		if ( $logo < 1 ) {
			return false;
		}

		$type = function_exists( 'get_post_mime_type' ) ? (string) get_post_mime_type( $logo ) : '';
		$file = function_exists( 'get_attached_file' ) ? (string) get_attached_file( $logo ) : '';

		return 'image/svg+xml' === $type || str_ends_with( strtolower( $file ), '.svg' );
	}

	/**
	 * Whether this server can draw an SVG as a PNG: Imagick, with its SVG
	 * reader. GD cannot read SVG at all.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function can_rasterise(): bool {
		if ( ! class_exists( 'Imagick' ) ) {
			return false;
		}

		try {
			return [] !== \Imagick::queryFormats( 'SVG' );
		} catch ( \Throwable $error ) {
			return false;
		}
	}

	/**
	 * A PNG copy of an SVG logo, added to the media library beside it.
	 *
	 * Drawn at three times the tallest size a logo is shown, so it is sharp
	 * on a high-density screen. The original is left as it is.
	 *
	 * @param int $logo The SVG's attachment id.
	 *
	 * @return int|\WP_Error The new attachment's id.
	 * @since 1.0.0
	 */
	public function png_copy( int $logo ): int|\WP_Error {
		$file = (string) get_attached_file( $logo );

		if ( ! $this->logo_is_svg( $logo ) || ! is_readable( $file ) ) {
			return new \WP_Error( $this->mailer->hook( 'logo_not_svg' ), $this->mailer->label( 'logo_png_failed' ) );
		}

		if ( ! self::can_rasterise() ) {
			return new \WP_Error( $this->mailer->hook( 'logo_cannot_convert' ), $this->mailer->label( 'logo_png_failed' ) );
		}

		$height = 3 * max( 72, ...array_values( $this->heights() ) );
		$target = preg_replace( '/\.svg$/i', '', $file ) . '-email.png';

		try {
			$image = new \Imagick();
			$image->setBackgroundColor( new \ImagickPixel( 'transparent' ) );
			$image->setResolution( 288, 288 );
			$image->readImage( $file );
			$image->setImageFormat( 'png32' );
			$image->thumbnailImage( 0, $height );
			$image->writeImage( $target );
			$image->clear();
		} catch ( \Throwable $error ) {
			return new \WP_Error( $this->mailer->hook( 'logo_cannot_convert' ), $this->mailer->label( 'logo_png_failed' ) );
		}

		$id = wp_insert_attachment(
			[
				'post_mime_type' => 'image/png',
				'post_title'     => get_the_title( $logo ) . ' (PNG)',
				'post_status'    => 'inherit',
			],
			$target,
			0,
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( function_exists( 'wp_generate_attachment_metadata' ) ) {
			wp_update_attachment_metadata( (int) $id, wp_generate_attachment_metadata( (int) $id, $target ) );
		}

		return (int) $id;
	}

	/**
	 * How tall a logo is drawn: the names on the card, and the pixels.
	 *
	 * @return array<string, int>
	 * @since 1.0.0
	 */
	public function heights(): array {
		return array_map( 'intval', (array) $this->mailer->config( 'logo_heights', [] ) );
	}

	/**
	 * What goes at the bottom, from what the site chose.
	 *
	 * What was typed, with its tags filled in. While the box is empty, the
	 * plugin's default footer, which is no footer when it gives none.
	 *
	 * @param array<string, mixed> $chosen From self::chosen().
	 *
	 * @return string Plain text, a line to a line.
	 * @since 1.0.0
	 */
	private function footer( array $chosen ): string {
		if ( '' === (string) $chosen['footer'] ) {
			return $this->default_footer();
		}

		$fill = $this->mailer->config( 'fill_footer' );

		if ( is_callable( $fill ) ) {
			return (string) call_user_func( $fill, (string) $chosen['footer'] );
		}

		// One pass, so a site name with `{braces}` in it goes in as it is,
		// and a tag the footer names that nothing fills in goes.
		$footer = (string) $chosen['footer'];
		$fill   = [];

		if ( preg_match_all( '/\{[a-z0-9_]+\}/i', $footer, $asked ) ) {
			$fill = array_fill_keys( $asked[0], '' );
		}

		return strtr(
			$footer,
			array_merge(
				$fill,
				[
					'{year}'      => (string) current_time( 'Y' ),
					'{site_name}' => Site::name(),
				]
			)
		);
	}

	/**
	 * The library's own designs, as a site is offered them.
	 *
	 * @return array<string, array{label: string, description: string}>
	 * @since 1.0.0
	 */
	private static function library_templates(): array {
		return [
			'default'      => [
				'label'       => __( 'Banner', 'sugarcommerce' ),
				'description' => __( 'A band of your colour across the top.', 'sugarcommerce' ),
			],
			'soft'         => [
				'label'       => __( 'Soft', 'sugarcommerce' ),
				'description' => __( 'A gentle tinted card with rounded corners.', 'sugarcommerce' ),
			],
			'mono'         => [
				'label'       => __( 'Black and white', 'sugarcommerce' ),
				'description' => __( 'A black heading and nothing else.', 'sugarcommerce' ),
			],
			'notification' => [
				'label'       => __( 'Compact', 'sugarcommerce' ),
				'description' => __( 'A small framed note. Good for short emails.', 'sugarcommerce' ),
			],
			'dark'         => [
				'label'       => __( 'Dark', 'sugarcommerce' ),
				'description' => __( 'Light words on a dark card.', 'sugarcommerce' ),
			],
		];
	}
}
