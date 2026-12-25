<?php
/**
 * Component tests.
 *
 * @package SugarCommerce\Emails
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\Emails\Components\Alert;
use SugarCommerce\Emails\Components\Coupon;
use SugarCommerce\Emails\Components\KeyValueList;
use SugarCommerce\Emails\Components\OrderItems;
use SugarCommerce\Emails\Components\Stat;
use SugarCommerce\Emails\Components\Table;
use SugarCommerce\Emails\Render\Components;
use SugarCommerce\Emails\Render\Palette;

/**
 * The blocks an email is built from, where they changed on the move.
 */
final class ComponentsTest extends TestCase {

	/**
	 * An alert is a box in its tone of the design, its words in that
	 * tone's colour, with the class a mail client in dark mode recolours.
	 */
	public function test_an_alert_is_in_its_tone_of_the_design(): void {
		$html = Alert::render( [
			'message' => 'Paid.',
			'type' => 'success',
		] );

		$this->assertStringContainsString( 'alert-success sce-success" style="background: #e6f4ea; color: #0a6b2d;', $html );

		// An error is the danger tone, and a type nobody knows is info.
		$this->assertStringContainsString( 'alert-error sce-danger" style="background: #fde8e8; color: #a61b1b;', Alert::render( [
			'message' => 'No.',
			'type' => 'error',
		] ) );
		$this->assertStringContainsString( 'alert-info sce-info"', Alert::render( [
			'message' => 'Hm.',
			'type' => '" onclick="x',
		] ) );

		// The dark design's is a dark box with light words.
		Palette::begin( 'dark' );
		$dark = Alert::render( [
			'message' => 'Careful.',
			'type' => 'warning',
		] );
		Palette::end();

		$this->assertStringContainsString( 'background: #2e2508; color: #fcd34d;', $dark );
	}

	/**
	 * A stat: its label, the figure large with its change in a chip, and
	 * the quiet line under it; up in the success tone, down in danger.
	 */
	public function test_a_stat_is_a_figure_with_its_change(): void {
		$up = Stat::render(
			[
				'label'  => 'Net <revenue>',
				'value'  => '£1,842.50',
				'change' => 22,
				'note'   => '£1,510.00 the week before',
			]
		);

		$this->assertStringContainsString( '>Net &lt;revenue&gt;</td>', $up );
		$this->assertMatchesRegularExpression( '/font-size: 34px;[^>]*>£1,842.50 <span class="stat-change stat-change-up sce-success"[^>]*background: #e6f4ea; color: #0a6b2d;">&uarr; 22.0%<\/span>/', $up );
		$this->assertStringContainsString( 'sce-muted" style="font-size: 14px; color: #6b7280;">£1,510.00 the week before</td>', $up );

		$down = Stat::render( [
			'value' => '£5',
			'change' => -14.5,
			'change_text' => '14,5 %',
		] );

		$this->assertStringContainsString( 'stat-change-down sce-danger', $down );
		$this->assertStringContainsString( '&darr; 14,5 %</span>', $down );
		$this->assertStringNotContainsString( 'stat-label', $down );
		$this->assertStringNotContainsString( 'stat-note', $down );

		// A rise that is bad news says so with its tone.
		$this->assertStringContainsString( 'stat-change-up sce-danger', Stat::render( [
			'value' => '9',
			'change' => 3,
			'tone' => 'danger',
		] ) );

		// No change, no chip; no figure, nothing.
		$this->assertStringNotContainsString( 'stat-change', Stat::render( [
			'value' => '£0.00',
			'change' => null,
		] ) );
		$this->assertSame( '', Stat::render( [ 'label' => 'Net revenue' ] ) );
		$this->assertStringContainsString( '>£9<', Components::render( 'stat', [ 'value' => '£9' ] ) );
	}

	/**
	 * A key-value list can have a heading in its first row, and values
	 * kept on one line.
	 */
	public function test_a_key_value_list_can_have_a_title_and_unbroken_values(): void {
		$html = KeyValueList::render(
			[
				'title'  => 'Top <products>',
				'items'  => [ 'Deep House Kit' => '£698.60 · 14 sold' ],
				'nowrap' => true,
			]
		);

		$this->assertStringContainsString( '<tr class="kv-title-row"><td colspan="2" class="kv-title sce-heading"', $html );
		$this->assertStringContainsString( '>Top &lt;products&gt;</td></tr><tr class="kv-item">', $html );
		$this->assertStringContainsString( 'white-space: nowrap;">£698.60 · 14 sold</td>', $html );

		// Neither unless asked for, and a bare list is all pairs.
		$plain = KeyValueList::render( [ 'items' => [ 'Orders' => '3' ] ] );

		$this->assertStringNotContainsString( 'kv-title', $plain );
		$this->assertStringNotContainsString( 'nowrap', $plain );
		$this->assertStringContainsString( '>title</td>', KeyValueList::render( [
			'title' => 'x',
			'Orders' => '3',
		] ) );
	}

	/**
	 * A value of several lines -- a bank's address -- is drawn on its
	 * lines, each escaped, blank ones dropped, nowrap or not.
	 */
	public function test_a_key_value_list_draws_a_value_on_its_lines(): void {
		$html = KeyValueList::render(
			[
				'items'  => [ 'Bank address' => "1 Churchill Place\r\n\nLondon <E14 5HP>\n" ],
				'nowrap' => true,
			]
		);

		$this->assertStringContainsString( 'white-space: nowrap;">1 Churchill Place<br>London &lt;E14 5HP&gt;</td>', $html );
	}

	/**
	 * Reset the stubbed globals and the registries.
	 */
	protected function setUp(): void {
		re_reset_globals();
		Palette::reset();
	}

	public function test_order_items_sums_whole_amounts_and_writes_them_out(): void {
		$html = OrderItems::render(
			[
				'items'    => [
					[
						'name' => 'Pro <b>licence</b>',
						'quantity' => 2,
						'price' => 1500,
					],
					[
						'name' => 'Pack',
						'price' => 499,
					],
				],
				'discount' => 500,
				'tax'      => 100,
				'currency' => 'eur',
				'format'   => static fn( int $amount, string $currency ): string => $currency . ':' . $amount,
			]
		);

		$this->assertStringContainsString( 'Pro &lt;b&gt;licence&lt;/b&gt;', $html );

		// The names a design or a theme's copy colours it by.
		foreach ( [ 'order-item-row', 'order-item-name', 'order-tax-row', 'order-label', 'order-value order-discount', 'order-total-row', 'order-total-value' ] as $class ) {
			$this->assertStringContainsString( $class, $html );
		}

		// Hairline rows, not a grid: no header row, and the quantity said
		// under the name only where it is more than one.
		$this->assertStringNotContainsString( '<th', $html );
		$this->assertStringContainsString( '>Qty 2<', $html );
		$this->assertSame( 1, substr_count( $html, 'Qty ' ) );
		$this->assertStringContainsString( '>eur:3000<', $html );
		$this->assertStringContainsString( '>eur:3499<', $html );
		$this->assertStringContainsString( '>−eur:500<', $html );

		// 3499 - 500 + 100.
		$this->assertMatchesRegularExpression( '/Total<\/td><td[^>]*>eur:3099</', $html );
	}

	public function test_order_items_takes_amounts_already_written_out_and_does_not_sum_them(): void {
		$html = OrderItems::render(
			[
				'items' => [
					[
						'name' => 'Pack',
						'price' => '€4.99',
						'total' => '€4.99',
					],
				],
				'total' => '€4.99',
			]
		);

		$this->assertStringContainsString( '€4.99', $html );
		$this->assertStringNotContainsString( 'Subtotal', $html );
		$this->assertSame( 1, substr_count( $html, '>Total</td>' ) );
	}

	public function test_order_items_words_can_be_replaced(): void {
		$html = OrderItems::render(
			[
				'items'  => [
					[
						'name' => 'Paket',
						'price' => 100,
						'quantity' => 3,
					],
				],
				'labels' => [
					'quantity' => '%d Stück',
					'total' => 'Gesamt',
					'subtotal' => 'Zwischensumme',
				],
			]
		);

		$this->assertStringContainsString( '>3 Stück<', $html );
		$this->assertStringContainsString( '>Zwischensumme</td>', $html );
		$this->assertStringContainsString( '>Gesamt</td>', $html );
		$this->assertStringNotContainsString( '>Item<', $html );
	}

	public function test_an_amount_with_no_formatter_is_the_code_and_two_decimals(): void {
		$this->assertSame( 'USD 12.50', OrderItems::amount( 1250, 'usd' ) );
		$this->assertSame( 'Free', OrderItems::amount( 'Free', 'usd' ) );
		$this->assertSame( '', OrderItems::amount( [ 1 ], 'usd' ) );
		$this->assertSame( '', OrderItems::render( [ 'items' => [] ] ) );
	}

	public function test_an_amount_with_no_formatter_uses_the_currencys_own_decimals(): void {
		$this->assertSame( 'JPY 1,000', OrderItems::amount( 1000, 'jpy' ) );
		$this->assertSame( 'KRW 5,000', OrderItems::amount( 5000, 'KRW' ) );
		$this->assertSame( 'XOF 250', OrderItems::amount( 250, 'xof' ) );
		$this->assertSame( 'BHD 1.000', OrderItems::amount( 1000, 'bhd' ) );
		$this->assertSame( 'KWD 12.345', OrderItems::amount( 12345, 'kwd' ) );
		$this->assertSame( 'GBP 1,234.56', OrderItems::amount( 123456, 'gbp' ) );
		$this->assertSame( 'XYZ 1.00', OrderItems::amount( 100, 'xyz' ) );
	}

	/**
	 * A coupon's box, words and code each have the class a mail app in dark
	 * mode recolours, so the code is not dark on dark; a colour asked for
	 * is left alone.
	 */
	public function test_a_coupon_can_be_read_in_dark_mode(): void {
		$drawn = Coupon::render(
			[
				'code'        => 'SAVE20',
				'description' => '20% off',
				'expiry'      => 'Until Friday',
			]
		);

		$this->assertStringContainsString( 'class="component component-coupon sce-surface"', $drawn );
		$this->assertStringContainsString( 'class="coupon-description sce-text"', $drawn );
		$this->assertStringContainsString( 'class="coupon-code sce-card sce-heading"', $drawn );
		$this->assertStringContainsString( 'class="coupon-expiry sce-muted"', $drawn );

		$own = Coupon::render(
			[
				'code'       => 'SAVE20',
				'background' => '#fff8e1',
				'color'      => '#7c4a03',
			]
		);

		$this->assertStringNotContainsString( 'sce-surface', $own );
		$this->assertStringNotContainsString( 'sce-heading', $own );
	}

	/**
	 * A mail app in dark mode has a class to turn on everything drawn in a
	 * colour of the light design: the words, the lines and the stripes.
	 */
	public function test_a_table_can_be_read_in_dark_mode(): void {
		$html = Table::render(
			[
				'data'    => [ [ 'Product' ], [ 'Sampler Kit' ], [ 'Drum Machine' ] ],
				'striped' => true,
			]
		);

		$this->assertStringContainsString( '<th class="table-header-cell sce-heading sce-surface align-left sce-line"', $html );
		$this->assertStringContainsString( '<td class="table-body-cell sce-text align-left sce-line"', $html );
		$this->assertStringContainsString( '<tr class="table-body-row row-striped sce-surface"', $html );

		$plain = Table::render(
			[
				'data'     => [ [ 'Product' ], [ 'Sampler Kit' ] ],
				'bordered' => false,
			]
		);

		$this->assertStringNotContainsString( 'sce-line', $plain );
		$this->assertStringNotContainsString( 'sce-surface', $plain );
	}

	/**
	 * A table's column alignment is one of three words, never something
	 * that ends the style attribute it is written into.
	 *
	 * @return void
	 */
	public function test_a_table_alignment_cannot_leave_its_attribute(): void {
		$html = Components::render(
			'table',
			[
				'data'       => [ [ 'Item', 'Total' ], [ 'Mug', '£8' ] ],
				'alignments' => [ 'right', 'left;" onmouseover="alert(1)' ],
			]
		);

		$this->assertStringNotContainsString( 'onmouseover', $html );
		$this->assertStringContainsString( 'text-align: right;', $html );
		$this->assertStringContainsString( 'align-left', $html );
	}

	public function test_an_alert_can_lead_with_a_title(): void {
		$html = Components::render( 'alert', [
			'title' => 'Test <mode>.',
			'message' => 'Nothing was charged.',
			'type' => 'warning',
		] );

		$this->assertStringContainsString( '<strong>Test &lt;mode&gt;.</strong> Nothing was charged.', $html );
		$this->assertStringNotContainsString( '<strong>', Alert::render( [ 'message' => 'Plain.' ] ) );
	}
}
