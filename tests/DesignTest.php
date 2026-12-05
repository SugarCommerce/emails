<?php
/**
 * Design tests: the components in each design's colours, the designs as
 * mail clients need them, and the plain-text part.
 *
 * @package SugarCommerce\Emails
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\Emails\Email;
use SugarCommerce\Emails\Models\Message;
use SugarCommerce\Emails\Render\Components;
use SugarCommerce\Emails\Render\Palette;
use SugarCommerce\Emails\Tags;

/**
 * How an email looks, wherever it is read.
 */
final class DesignTest extends TestCase {

	/**
	 * Reset the stubbed globals and the registries.
	 */
	protected function setUp(): void {
		re_reset_globals();
		Palette::reset();
		Tags::forget();
	}

	/**
	 * A button is drawn in the colours of the design its email is in,
	 * inline, because the design's CSS does not reach every inbox: the
	 * shop's colour in Banner, black in Black and white, and words that can
	 * be read on either.
	 */
	public function test_a_component_takes_the_colours_of_its_design(): void {
		Tags::add(
			'shop',
			'go',
			[
				'type'     => 'button',
				'callback' => static fn(): array => [
					'text' => 'Get your downloads',
					'url'  => 'https://example.org/d',
				],
			]
		);

		$banner = Email::make()->subject( 'Hi' )->content( '{go}' )->tags( [ 'shop' ] )->template( 'default' )->context( [ 'color_primary' => '#ffe066' ] )->html();
		$mono   = Email::make()->subject( 'Hi' )->content( '{go}' )->tags( [ 'shop' ] )->template( 'mono' )->context( [ 'color_primary' => '#ffe066' ] )->html();
		$dark   = Email::make()->subject( 'Hi' )->content( '{go}' )->tags( [ 'shop' ] )->template( 'dark' )->context( [ 'color_primary' => '#6d28d9' ] )->html();

		$this->assertStringContainsString( 'bgcolor="#ffe066"', $banner );
		$this->assertMatchesRegularExpression( '/color: #111111; text-decoration: none; border-radius: 8px;">Get your downloads/', $banner );
		$this->assertStringContainsString( 'bgcolor="#000000"', $mono );
		$this->assertStringNotContainsString( 'bgcolor="#ffe066"', $mono );
		$this->assertStringContainsString( 'bgcolor="#6d28d9"', $dark );

		// Outside an email it is Banner's, with WordPress's blue, and the
		// palette is left as it was found.
		$this->assertStringContainsString( 'bgcolor="#2271b1"', Components::render( 'button', [ 'text' => 'Go' ] ) );
		$this->assertSame( '#1f2937', Palette::get( 'text' ) );
	}

	/**
	 * The dark design's components are light words on its dark card, not
	 * the near-black of the light designs.
	 */
	public function test_the_dark_design_draws_light_words(): void {
		Tags::add(
			'shop',
			'items',
			[
				'type'     => 'order_items',
				'callback' => static fn(): array => [
					'items' => [
						[
							'name' => 'Kit',
							'price' => 900,
						],
					],
				],
			]
		);

		$dark  = Email::make()->subject( 'Hi' )->content( '{items}' )->tags( [ 'shop' ] )->template( 'dark' )->html();
		$light = Email::make()->subject( 'Hi' )->content( '{items}' )->tags( [ 'shop' ] )->template( 'soft' )->html();

		$this->assertStringContainsString( 'color: #f3f4f6;">Kit</span>', $dark );
		$this->assertStringContainsString( 'border-bottom: 1px solid #333333', $dark );
		$this->assertStringContainsString( 'color: #2d3748;">Kit</span>', $light );
	}

	/**
	 * A button is a table cell Outlook fills, with its padding said for
	 * Outlook too; the outlined one has a hairline round it.
	 */
	public function test_a_button_is_a_filled_cell(): void {
		$primary = Components::render( 'button', [
			'text' => 'Go',
			'url' => 'https://example.org',
		] );
		$outline = Components::render( 'button', [
			'text' => 'Orders',
			'url' => 'https://example.org',
			'style' => 'secondary',
		] );

		$this->assertMatchesRegularExpression( '/<td class="sce-button" bgcolor="#[0-9a-f]{6}" style="[^"]*mso-padding-alt: 13px 26px;/', $primary );
		$this->assertStringContainsString( '<a href="https://example.org"', $primary );
		$this->assertStringContainsString( 'sce-button-outline', $outline );
		$this->assertStringContainsString( 'border: 1px solid #e5e7eb', $outline );
		$this->assertSame( '', Components::render( 'button', [ 'text' => ' ' ] ) );
	}

	/**
	 * A card for each product: its files as buttons that say what they
	 * are, its limits, a bundle's products as groups, a link with its code,
	 * its key; a file that can no longer be had says why instead.
	 */
	public function test_downloads_are_a_card_for_each_product(): void {
		$html = Components::render(
			'downloads_list',
			[
				'downloads' => [
					[
						'name'   => 'Drum <Kits> Bundle',
						'detail' => 'Studio',
						'image'  => 'https://example.org/cover.jpg',
						'limits' => '5 downloads, until 3 January',
						'groups' => [
							[
								'name'  => 'Outrun One-Shots',
								'files' => [
									[
										'name' => 'Outrun.zip',
										'url'  => 'https://example.org/f/1',
										'type' => 'zip',
										'size' => '1.2 GB',
									],
								],
							],
							[ 'name' => '' ],
						],
						'notes'  => [
							[
								'html'  => '<a href="https://discord.example/x">Join</a><script>x</script>',
								'title' => 'Splice',
								'url'   => 'https://example.org/l/1',
								'code'  => 'SPLICE-42',
							],
						],
						'keys'   => [
							[
								'code' => 'ABCD-1234',
								'label' => 'Licence key',
								'caption' => 'Works with: Outrun',
							],
						],
					],
					[
						'name'  => 'Old Pack',
						'files' => [
							[
								'name' => 'Old.zip',
								'url' => '',
								'label' => 'Expired',
							],
						],
					],
				],
			]
		);

		$this->assertSame( 2, substr_count( $html, 'class="download-item ' ) );
		$this->assertStringContainsString( 'Drum &lt;Kits&gt; Bundle', $html );
		$this->assertStringContainsString( '>Download · ZIP · 1.2 GB</a>', $html );
		$this->assertStringContainsString( 'Outrun One-Shots', $html );
		$this->assertStringContainsString( '5 downloads, until 3 January', $html );
		$this->assertStringContainsString( 'src="https://example.org/cover.jpg"', $html );
		$this->assertStringContainsString( '>SPLICE-42</div>', $html );
		$this->assertStringContainsString( '<a href="https://discord.example/x">Join</a>', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '>ABCD-1234</div>', $html );
		$this->assertStringContainsString( 'Works with: Outrun', $html );
		$this->assertStringContainsString( '>Expired</span>', $html );
		$this->assertStringNotContainsString( 'href="#"', $html );

		// Nothing to collect, nothing drawn.
		$this->assertSame( '', Components::render( 'downloads_list', [ 'downloads' => [] ] ) );
	}

	/**
	 * A key to copy: named over it, in a box that selects whole, broken
	 * inside the box rather than widening the email.
	 */
	public function test_a_code_is_a_box_to_copy(): void {
		$html = Components::render( 'code_block', [
			'code' => 'KEY<1>',
			'label' => 'Deep House Kit',
			'caption' => 'Works with: Kit',
		] );

		$this->assertStringContainsString( '>Deep House Kit</p>', $html );
		$this->assertStringContainsString( 'user-select: all', $html );
		$this->assertStringContainsString( 'word-break: break-all', $html );
		$this->assertStringContainsString( '>KEY&lt;1&gt;</div>', $html );
		$this->assertStringContainsString( '>Works with: Kit</p>', $html );
	}

	/**
	 * Who an invoice is to and from: a block each, a block with no lines
	 * left out, and nothing at all with none.
	 */
	public function test_addresses_leave_out_what_is_empty(): void {
		$html = Components::render(
			'addresses',
			[
				'columns' => [
					[
						'title' => 'Billed to',
						'lines' => [ 'Pat', '', 'United Kingdom' ],
					],
					[
						'title' => 'From',
						'lines' => [ '' ],
					],
				],
			]
		);

		$this->assertStringContainsString( '>Billed to</p>', $html );
		$this->assertStringContainsString( 'Pat<br />United Kingdom', $html );
		$this->assertStringNotContainsString( '>From<', $html );
		$this->assertSame( '', Components::render( 'addresses', [
			'columns' => [
				[
					'title' => 'X',
					'lines' => [],
				],
			],
		] ) );
	}

	/**
	 * The receipt's sums can be given as rows: a line of words with no
	 * amount, the total in bold; and the facts and small print under them.
	 */
	public function test_a_receipt_takes_its_own_rows_meta_and_note(): void {
		$html = Components::render(
			'order_items',
			[
				'title'     => 'VAT invoice',
				'reference' => 'INV-0001',
				'items'     => [
					[
						'name' => 'Kit',
						'detail' => 'Studio',
						'price' => 1200,
						'lines' => [ '£10.00 excl. VAT · VAT 20%' ],
						'html'  => [ '<a href="https://example.org/discord">Join the Discord</a><script>x</script>' ],
					],
				],
				'rows'      => [
					[
						'label' => 'Total excl. VAT',
						'amount' => 1000,
					],
					[
						'label' => 'Total (GBP)',
						'amount' => 1200,
						'strong' => true,
					],
					[
						'label' => 'Includes VAT 20%: £2.00',
						'amount' => '',
					],
				],
				'meta'      => [
					'Paid with' => 'Visa ···· 4242',
					'Invoice' => '',
				],
				'note'      => [ 'Reverse charge: VAT to be accounted for by the customer.' ],
				'format'    => static fn( int $amount ): string => '£' . number_format( $amount / 100, 2 ),
			]
		);

		$this->assertStringContainsString( '>VAT invoice</td>', $html );
		$this->assertStringContainsString( '>INV-0001</td>', $html );
		$this->assertStringContainsString( 'Studio</span>', $html );
		$this->assertStringContainsString( '£10.00 excl. VAT · VAT 20%', $html );
		$this->assertStringContainsString( '<br /><a href="https://example.org/discord">Join the Discord</a>', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertMatchesRegularExpression( '/font-weight: 700;[^>]*>Total \(GBP\)<\/td><td[^>]*>£12.00</', $html );
		$this->assertMatchesRegularExpression( '/<td colspan="2"[^>]*>Includes VAT 20%: £2.00<\/td>/', $html );
		$this->assertStringContainsString( '>Visa ···· 4242</td>', $html );
		$this->assertStringNotContainsString( '>Invoice<', $html );
		$this->assertStringContainsString( 'Reverse charge: VAT to be accounted for by the customer.</p>', $html );
	}

	/**
	 * Every design has the four tones, each a box with words of their own
	 * on it; a light design darkens them for a mail client in dark mode,
	 * and a palette a plugin gave without them falls back to Banner's,
	 * not to the words' colour.
	 */
	public function test_every_design_has_the_tones(): void {
		foreach ( [ 'default', 'soft', 'mono', 'notification', 'dark' ] as $design ) {
			$palette = Palette::for( $design );

			foreach ( [ 'info', 'success', 'warning', 'danger' ] as $tone ) {
				$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $palette[ $tone ] ?? '', "$design $tone" );
				$this->assertNotSame( $palette[ $tone ], $palette[ 'on_' . $tone ] ?? '', "$design $tone" );
			}

			if ( 'dark' !== $design ) {
				$html = Email::make()->subject( 'Hi' )->content( '<p>Thanks.</p>' )->template( $design )->html();

				$this->assertMatchesRegularExpression( '/\.sce-warning[ ,][^}]*background: #[0-9a-f]{6} !important; color: #[0-9a-f]{6} !important;/', $html, $design );
			}
		}

		$this->assertSame( '#fff8e5', Palette::get( 'warning' ) );

		Palette::begin( 'dark' );
		$this->assertSame( '#10291a', Palette::get( 'success' ) );
		Palette::end();

		add_filter(
			\SugarCommerce\Emails\Utils\Runtime::hook( 'palette' ),
			static fn( array $palette ): array => [ 'text' => '#222222' ] + array_diff_key( $palette, [ 'warning' => 1 ] )
		);
		Palette::begin( 'mine' );
		$this->assertSame( '#fff8e5', Palette::get( 'warning' ) );
		$this->assertSame( '#222222', Palette::get( 'no_such_role' ) );
		Palette::end();
	}

	/**
	 * Every design is tables underneath, says which colour schemes it
	 * supports, and is held at 600 pixels in Outlook; the light ones
	 * recolour for a mail client in dark mode, the dark one says it is
	 * dark so nothing inverts it.
	 */
	public function test_every_design_is_built_for_mail_clients(): void {
		foreach ( [ 'default', 'soft', 'mono', 'notification', 'dark' ] as $design ) {
			$html = Email::make()->subject( 'Hi' )->content( '<p>Thanks.</p>' )->template( $design )->html();

			$this->assertStringNotContainsString( '<div class="container"', $html, $design );
			$this->assertStringNotContainsString( 'display: flex', $html, $design );
			$this->assertStringContainsString( 'role="presentation"', $html, $design );
			$this->assertStringContainsString( '<!--[if mso]><table role="presentation" width="600"', $html, $design );
			$this->assertStringContainsString( 'name="x-apple-disable-message-reformatting"', $html, $design );

			if ( 'dark' === $design ) {
				$this->assertStringContainsString( '<meta name="color-scheme" content="dark">', $html );
				$this->assertStringNotContainsString( 'prefers-color-scheme', $html );
			} else {
				$this->assertStringContainsString( '<meta name="color-scheme" content="light dark">', $html, $design );
				$this->assertStringContainsString( '@media (prefers-color-scheme: dark)', $html, $design );

				// The card the words are on goes dark with them, or light
				// words are left on white.
				$this->assertMatchesRegularExpression( '/<td class="[^"]*sce-content[^"]*sce-card[^"]*"/', $html, $design );
			}
		}
	}

	/**
	 * The plain-text part reads as the email does: the button's words
	 * with where it goes, the receipt's lines, and none of the markup,
	 * the styles or Outlook's own comments.
	 */
	public function test_the_plain_text_part_reads_well(): void {
		Tags::add(
			'shop',
			'go',
			[
				'type'     => 'button',
				'callback' => static fn(): array => [
					'text' => 'Get your downloads',
					'url' => 'https://example.org/d',
				],
			]
		);
		Tags::add(
			'shop',
			'items',
			[
				'type'     => 'order_items',
				'callback' => static fn(): array => [
					'items' => [
						[
							'name' => 'Kit',
							'price' => 900,
						],
					],
					'format' => static fn( int $a ): string => '£' . number_format( $a / 100, 2 ),
				],
			]
		);

		$html = Email::make()->subject( 'Hi' )->content( '<p>Thanks.</p>{go}{items}' )->tags( [ 'shop' ] )->context( [ 'footer_links' => '<a href="https://example.org/account">Sign in</a>' ] )->html();
		$text = Message::text_of( $html );

		$this->assertStringContainsString( 'Get your downloads (https://example.org/d)', $text );
		$this->assertMatchesRegularExpression( '/Kit\s+£9.00/', $text );
		$this->assertStringContainsString( 'Sign in (https://example.org/account)', $text );
		$this->assertStringNotContainsString( 'mso', $text );
		$this->assertStringNotContainsString( '{', $text );
		$this->assertStringNotContainsString( '<', $text );
	}

	/**
	 * A preview is the light mail app's unless the dark one is asked for,
	 * whatever the computer is set to; what is sent keeps both.
	 */
	public function test_a_preview_is_light_unless_dark_is_asked_for(): void {
		$sent = Email::make()->subject( 'Hi' )->content( '<p>Thanks.</p>' )->template( 'notification' )->html();

		$this->assertStringContainsString( '@media (prefers-color-scheme: dark)', $sent );

		$light = \SugarCommerce\Emails\Render\Scheme::force( $sent );
		$dark  = \SugarCommerce\Emails\Render\Scheme::force( $sent, 'dark' );

		$this->assertStringNotContainsString( 'prefers-color-scheme', $light );
		$this->assertStringContainsString( '@media not all', $light );
		$this->assertStringContainsString( '<meta name="color-scheme" content="light">', $light );
		$this->assertStringNotContainsString( 'light dark', $light );
		$this->assertStringContainsString( '@media all', $dark );
		$this->assertStringContainsString( '<meta name="color-scheme" content="dark">', $dark );
		$this->assertSame( 'light', \SugarCommerce\Emails\Render\Scheme::of( 'sepia' ) );
	}
}
