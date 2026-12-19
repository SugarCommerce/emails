# Emails

Named transactional emails with merge tags, HTML that survives Outlook, and a settings screen where the site owner
rewords them.

## What it does

A plugin that sends a receipt needs things nobody enjoys writing: merge tags a shop owner can put in the subject line,
HTML that renders the same in Gmail and Outlook, a way to preview the result without placing a test order, and
somewhere for the owner to change the wording. This registers tags and emails by name, fills the tags in from whatever
the email is about, builds the body from components, and hands the finished email to `wp_mail()` -- or to Postmark,
Resend or any API you give it.

## Features

* Register a merge tag with a sample, so a preview shows something real
* Register an email by name and send it about one order, licence or booking
* Let the owner reword, switch off and redirect each email, and keep one look for all of them
* Preview and send a test of what is on the screen, before anything is saved
* Build the body from buttons, tables and order lines, not a table layout kept by hand
* Send through an API instead of `wp_mail()`, or send everything to one inbox on staging
* Refuse to send an email whose tags could not all be filled in

## Installation

```bash
composer require sugarcommerce/emails
```

## Quick start

```php
use SugarCommerce\Emails\Emails;
use SugarCommerce\Emails\Tags;

Tags::add( 'shop', 'customer_name', [
	'label'    => __( 'Customer name', 'my-plugin' ),
	'callback' => fn( $order ) => $order->billing_name,
	'preview'  => 'Jane Doe',
] );

Emails::add( 'shop', 'receipt', [
	'subject'   => __( 'Your order from {site_name}', 'my-plugin' ),
	'preheader' => __( 'Thanks for your order.', 'my-plugin' ),
	'content'   => __( 'Thanks, {customer_name}.', 'my-plugin' ),
] );

Emails::send( 'shop', 'receipt', [ 'to' => $order->email, 'data' => $order ] );
```

`send()` returns `true` or a `WP_Error`, and refuses an email with a tag that failed: a receipt with a blank where the
total should be is worse than none. `Emails::preview()` draws it with the samples in.

## Tags

A tag's `type` says how what its callback returns goes in. `text`, the default, is escaped -- a billing name with
markup in it reads as the name. `html` goes in as it is. A component's name draws that component from what the
callback returns. Tags work in the subject and the preheader as well as the body, as plain words there. A tag nobody
registered is taken out and listed by `$email->unknown()`. A tag that draws a block -- a table, a list -- alone on its
line is not left in the paragraph the body's lines were made into, which HTML would split round it into two empty
ones. `Tags::for_editor( [ 'shop' ] )` is the list an `email_editor` field's Add Tag button takes.

## Components

Twelve, by type: `button` (`text`, `url`, `style` -- `primary`, `secondary` or `small` -- and `note`), `alert`
(`message`, `type` -- `info`, `success`, `warning` or `error` -- optional bold `title`), `table`, `key_value_list`
(`items`, optional `title` over them and `nowrap` values; a value of several lines is drawn on them), `stat`, `order_items`, `downloads_list`, `code_block`,
`addresses`, `coupon`, `divider` and `spacer`.

```php
Tags::add( 'shop', 'items', [
	'type'     => 'order_items',
	'callback' => fn( $order ) => [ 'items' => $order->lines, 'tax' => $order->tax, 'currency' => $order->currency ],
] );
```

`order_items` is a receipt in hairline rows, not a grid: each line's name with its `detail` (the tier), its quantity
when more than one and any `lines` in quieter words under it, its price at the right; then the sums -- `subtotal`,
`discount`, `shipping`, `tax`, `total`, or `rows` of your own (`label`, `amount`, `strong`; an empty amount is a line
of words) -- and `meta` (paid with, the order, the date) and a `note`, with an optional `title` and `reference` over
it. It takes integer amounts in the smallest unit (written out by your `format` callable, by `sugarcommerce/money`
when installed, or as `EUR 49.99`, `JPY 1,000`, `BHD 1.000` with the currency's own decimals) or strings already
written out, and every word in it can be replaced through `labels`.

`stat` is one headline figure: a `label`, the `value` large, a chip beside it for its `change` in percent (↑ in the
design's `success` tone, ↓ in `danger`, or the `tone` you give; `change_text` writes it out) and a quiet `note` under
it -- "£1,510.00 the week before".

`downloads_list` is a card for each product: `name`, `detail`, `image`, `files` (each a small button, "Download ·
ZIP · 1.2 GB", or with no `url` its `label` in quiet words), `limits`, `notes` (`title`, `text`, `url`, `code`),
`keys` and `groups` -- what a bundle includes, each with its own files. `code_block` is a key or code in a box that
selects whole, with a `label` over it and a `caption` under it. `addresses` is blocks of lines under small headings,
two to a row ("Billed to", "From").

**Each design's colours.** A component writes its colours inline, because Gmail's app for other accounts and Outlook
drop a `<style>` block. An email says which design it is drawn in before its tags are filled in, and every component
asks `Render\Palette` for that design's words, quiet words, hairlines, boxes and buttons -- the dark design's light
words on its dark card, black buttons in Black and white, the email's colour elsewhere. A design a plugin brings gives
its own through the `palette` hook. Four tones -- `info`, `success`, `warning`, `danger`, each a soft box with
`on_info`... for the words on it -- colour alerts and a stat's change: grey in Black and white, dark boxes with light
words in the dark design. Each colour has a class too (`sce-text`, `sce-muted`, `sce-line`, `sce-surface`,
`sce-code`, `sce-warning`...), which the light designs recolour for a mail client in dark mode.

Add your own with the `Runtime::hook( 'components' )` filter (a class implementing `Interfaces\Component`).

## Building one by hand

```php
Email::make()
	->to( $customer->email )
	->subject( __( 'Your sign-in link', 'my-plugin' ) )
	->content( '<p>' . esc_html( $link ) . '</p>' )
	->template( 'plain' )
	->reply_to( 'help@example.com' )
	->send();
```

`->text()` replaces the plain-text part, which is otherwise worked out from the HTML with every link kept. The
document says the site's language and direction (`lang`, `dir="rtl"`) whatever template drew it.

An address may be written the way people write them -- `->to( 'Jane Doe <jane@example.com>' )`,
`->from( '"Acme, Inc." <shop@example.com>' )` -- and the address is taken out of the brackets (handed whole to
`sanitize_email()` it became `Janejane@example.com`). A name with a comma in it is quoted for an API and handed to
`wp_mail()` in the form it can read. A placeholder the template asks for that nothing fills goes, but braces in what
a customer typed -- `{VIP}` in a name, a note, a licence key -- are sent as typed.

```php
use SugarCommerce\Emails\Models\Address;

Address::parse( '"Acme, Inc." <shop@example.com>' );           // ->email, ->name
Address::list( '"Accounts, Ltd" <a@example.com>, b@example.com' ); // two, the quoted comma kept
Address::email_of( 'Jane <jane@example.com>' );                // 'jane@example.com'; '' when none
( new Address( 'shop@example.com', 'Acme, Inc.' ) )->header(); // "Acme, Inc." <shop@example.com>
```

`->meta( 'order_id', $order->id )` and `->tag( 'receipt' )` ride with the email to the provider, which sends them back
with a bounce, a complaint or a delivery webhook -- so one is tied to an order with no lookup by address. Postmark gets
`Metadata` and `Tag` (ten fields, twenty and eighty characters, cut there), Resend gets `tags` (the tag as `category`,
anything but letters, numbers, `_` and `-` written as `_`); `wp_mail()` has nowhere to put them. `tag()` is the
provider's category, not `tags()`, which names the groups of merge tags.

`->unsubscribe( $url )` puts on `List-Unsubscribe: <$url>` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click`
(RFC 8058), which the big mail providers turn into an Unsubscribe button beside the sender. The provider POSTs
`List-Unsubscribe=One-Click` to the address and expects that to be enough, so the address acts on the POST -- and only
shows a page on a GET, which link scanners follow by themselves. An address that is not https is left off;
`->unsubscribe( $url, false )` leaves off the one-click line.

## Templates and theme overrides

Five designs ship: `default` (Banner), `soft`, `mono` (Black and white), `notification` (Compact) and `dark`. Each
is tables underneath, held at 600 pixels for Outlook, with `color-scheme` set: the light ones recolour for a mail
client in dark mode, and the dark one says it is dark so nothing inverts it. A part that is only there for one
value is marked `<!--if:subtitle-->` ... `<!--/if:subtitle-->` and goes when the value is empty, so no empty line is
left under a heading with nothing under it. Each
places its own heading and logo -- centred under a band, or at the left of a note -- so there is no setting for it;
`{header_align}` still works in a theme's copy, and is `center` unless an email built by hand says otherwise. `plain`
and `invoice` are no longer shipped: asked for by name, saved or registered, `plain` is drawn in `notification` and
`invoice` in `default` (`Templates::RETIRED`). A theme overrides a design with a
file of the same name in its own folder -- `sugarcommerce-emails/` unless the plugin names another, child theme first:

```php
\SugarCommerce\Emails\Templates::set_theme_dir( 'my-shop/emails' );
```

Finding the theme's file is core's `locate_template()`; the file is read as markup, not loaded as PHP, and without one
the shipped design is used.

One colour draws the email: `color_primary`. The words on it and the links beside it follow unless given
(`color_on_primary`, `color_link`): whether the colour is light is WCAG's contrast (`SugarCommerce\Display\Color`),
and a light colour takes near-black words (`#111111`) and near-black links (`#1d2327`); a dark one takes white words and
is its own link.

## Editable emails: the Mailer

A `Mailer` is what a plugin puts round its emails so the owner can change them: the wording, a switch, where a note to
the site goes, one look for all of them, and a settings panel per email with Preview and Send a test.

```php
$mailer = Mailer::register( 'myshop', [
	'option_name' => 'myshop_settings',
	'contexts'    => [ 'order' => [ 'load' => 'myshop_get_order', 'latest' => 'myshop_latest_order_id' ] ],
	'tags'        => fn( Mailer $m ) => $m->register_tag( 'customer_name', [ 'callback' => fn( $order ) => $order->name, 'sample' => 'Jane Doe' ] ),
	'emails'      => fn( Mailer $m ) => $m->register_email( 'receipt', [ 'subject' => 'Your order {order_number}', 'body' => "Hello {customer_name},\n\nThanks." ] ),
] );

$mailer->send( 'receipt', $order_id );
```

An email can be registered with a `heading` and a `subtitle` (the line under it); tags work in both, and both are
boxes on its panel, left empty for the registered wording. An SVG logo is warned about on the Look card (Gmail and
Outlook do not draw one); `logo_png_url`, a callable returning an address, adds "Make a PNG copy" where the server's
Imagick can read SVG (`Look::png_copy()` makes it).
`footer_links`, a callable given an email's id and what it is about (the record, or null for a preview of none) that
returns `[ 'words' => 'url' ]`, puts links over the footer of the emails it gives them to -- a way back to the buyer's
account (on the site they bought on), where to write -- and none on one to the site.

Built-in tags and emails are registered on `init` (or by whoever asks first); another plugin adds its own on
`myshop_register_email_tags` and `myshop_register_emails`, or earlier -- an early registration waits and replaces a
built-in of the same name. Every hook is named from the mailer's `prefix`.

**Saved wording and the switch.** Each panel saves `enabled`, `subject`, `heading`, `body` and, for an
email to the site, `recipient` under `{key_prefix}{email}` (`email_receipt`). A blank part is sent as the default; an
email switched off returns `true` without sending. Register the old body under `earlier` and a saved copy nobody
edited is replaced by the new wording.

**Settings of an email's own.** An email that needs more than its wording -- how often a summary goes, on which
day -- registers them as `fields`, field configurations by key. They are drawn on its panel under the switch and saved
in its setting beside the subject; `default` is a value or a callable (asked each time, so a default can follow
something else), and `$mailer->sender()->setting( $id, $key )` reads one back: what was saved, or the default when
nothing was or when a saved value is not among the field's `options`; a `sanitize` callable is applied to the rest. A
key every panel has already (`enabled`, `recipient`, `subject`, `heading`, `body`) is left out.

```php
$mailer->register_email( 'summary', [
	'recipient' => 'admin',
	'context'   => 'period',
	'heading'   => '{summary_title}', // tags work in the heading, as in the subject
	'fields'    => [
		'frequency' => [ 'type' => 'select', 'label' => 'How often', 'options' => [ 'weekly' => 'Weekly', 'monthly' => 'Monthly' ], 'default' => 'weekly' ],
		'day'       => [ 'type' => 'select', 'label' => 'Day', 'options' => $days, 'default' => fn() => (string) get_option( 'start_of_week' ), 'show_when' => [ 'frequency' => 'weekly' ] ],
	],
] );

$mailer->sender()->setting( 'summary', 'frequency' ); // 'weekly' until the panel is saved
```

**Recipients.** `customer` (the record's `email`, then `customer_email`), `admin` (the panel's Send to box, then the
`admin_email` key, then the site's address) or a callable. Everything comes from `from_name` / `from_address`, with a
Reply-To from `reply_to` when it is elsewhere; empty is the site's name at `wordpress@` its domain.

**Files, copies and headers.** An email can carry attachments and copies from three places, added together: its
registration (`attachments`, `cc`, `bcc`, each a list, one value, or a callable given the record and the email's id),
the caller (`$mailer->send( 'receipt', $id, [ 'attachments' => [ $pdf ], 'cc' => 'partner@example.com' ] )`) and the
filters, so one plugin adds a PDF invoice to another's receipt without either knowing of the other:

```php
add_filter( 'myshop_email_attachments', function ( array $paths, string $id, $order ) {
	return 'receipt' === $id ? array_merge( $paths, [ myinvoices_pdf_path( $order ) ] ) : $paths;
}, 10, 3 );

add_filter( 'myshop_email_bcc', fn( array $bcc, string $id ) => 'admin_sale' === $id ? [ ...$bcc, 'books@example.com' ] : $bcc, 10, 2 );
add_filter( 'myshop_email_headers', fn( array $headers, string $id, $order ) => [ 'X-Order-Id' => (string) $order->id ] + $headers, 10, 3 );

// The email itself, last: anything the filters cannot say.
add_action( 'myshop_email_before_send', function ( Email $email, string $id, $order ) {}, 10, 3 );
```

A file that cannot be read is left off. `{prefix}_email_cc` is the same as Bcc. A header named From, Reply-To, To, Cc,
Bcc, Subject or Content-Type, or not one word, is left off: those have their own ways in. These apply wherever a
registered email is built and sent, a test included.

**Contexts.** An email names what it is about, which decides the tags its editor offers and the record they are given.
Add one with `{prefix}_email_contexts`.

**The look.** Design, colour, logo and its size, and footer, saved once and drawn into every send, preview and test.
`$mailer->look()->settings()` gives an email built by hand the same look. `designs` names which designs a plugin offers,
in its order (`[ 'default', 'soft', 'dark' ]`; all five when left out); another plugin adds one through
`{prefix}_email_templates` and changes one email's look through `{prefix}_email_brand`. A saved design that is not
offered is Banner, or the nearest one for a design that has gone. The colour, until a site picks one, is `colour`
when the plugin gives it, or else the active theme's accent -- its theme.json palette colour called `primary` or
`accent` (`accent-1`), or its first that is neither near white nor near black -- and WordPress's admin blue without
one. The footer is what is typed in its box; left empty it is `default_footer` (shown in the box as its placeholder),
and no footer when the plugin gives none. A heading alignment or a footer switch saved before is not read.

**The settings screen.** `$mailer->fields()` is one `email_editor` field per email for sugarcommerce/settings and
sugarcommerce/fields, folded to a header that says whether it is on, when it is sent (its `description`, best begun "When
…") and who it goes to: a `to` pill of a kind the field kit draws by meaning -- `site` ("To you", the label
`to_admin`), `customer` (`to_customer`), and for an email to the site with an address in its Send to box, that address.
`$mailer->panels()->header( $email )` is that header for an email that draws its own panel; `$mailer->look_card()->sections()` and `->fields()` are the Look card: a picture and a name for each design (what it
is like in a tooltip), the colour, the logo with Small / Medium / Large over it (the field kit's image `sizes`, stored
under `logo_height`), the footer, and the email itself -- beside the controls on a wide screen and held in view while
they scroll, under them on a narrow one -- redrawn as the controls change. Call `$mailer->panels()->fill_blanks()` before the screen draws. Every word can be replaced through
`labels`; `labels`, `templates` and `last_tag_group` can be closures, read late enough to translate.

**Keeping a plugin's stored keys.** Name the option (or give `settings`, `option` and `update` callables), the
`key_prefix`, and any key that does not follow it through `keys` -- `reply_to`, `admin_email` and `business_name` have
none until given one. `$mailer->store()->keys()` lists every key read or written.

## Sending through something other than wp_mail()

```php
use SugarCommerce\Emails\Delivery;
use SugarCommerce\Emails\Transports\{Memory, Postmark, Resend};

Delivery::use( new Postmark( $token, 'Shop <shop@example.com>' ) );          // everything this plugin sends
Mailer::register( 'myshop', [ 'transport' => new Resend( $key ) ] );        // one mailer, tests included
Email::make()->via( new Memory() );                                         // one email
Delivery::redirect( 'dev@example.com' );                                    // staging: one inbox, nobody else
```

A transport implements `Transport` (`send( Message ): Result`, `name()`). `WpMail` is the default and adds the
plain-text part through PHPMailer; `Postmark` and `Resend` post through the WordPress HTTP API; `Memory` keeps messages
for tests. A `Result` carries the provider's message id, or why it failed and whether trying again could help --
`$email->result()`, and the `Runtime::hook( 'delivered' )` action. The `{prefix}_email_transport` filter and the build's own
`transport` and `redirect` filters change them from outside.

A Strauss prefix that itself starts `SugarCommerce\` keeps all its segments -- `SugarCommerce\Playground\Vendor\` gives
`sugarcommerce_playground_vendor_emails_template` -- so a plugin of the family is never taken for an unprefixed copy.

## Security

* Merge tags are escaped as text unless registered as `html`, and filled in
  one pass, so a customer who types `{order_total}` into their name gets
  their name back, not somebody's total.
* Every component escapes what it writes; a table's column alignment is one
  of `left`, `center` or `right`, never text that ends its attribute.
* Header injection: a header's name must be a word and its value one line;
  `From`, `To`, `Cc`, `Bcc`, `Subject` and `Content-Type` cannot be set
  through the extra headers at all, and addresses are read as written.
* The admin preview is drawn in a sandboxed frame without scripts or the
  admin's origin, so HTML in an email cannot run as the signed-in user.
* Send a test goes only to the signed-in user's own address, and the
  edited subject, heading and body are sanitised before they are drawn.
* An API transport's answer is checked with `json_validate()` before it is
  decoded.

## Layout

* `src/Email.php`, a single email; `src/Traits/Email/` holds its addresses,
  its rendering and its sending.
* `src/Emails.php`, `Tags.php`, `Tag.php`, `Templates.php`: registered emails
  and merge tags, and the HTML designs with theme overrides.
* `src/Mailer.php`, editable emails for a settings screen; `src/Traits/Mailer/`
  holds its registered emails, its parts and its words, and `src/Mailer/` the
  parts themselves (`src/Traits/Sender/` holds the Sender's addresses and
  settings).
* `src/Components/`, `src/Parts/`, `src/Render/`: what a tag can draw, the
  logo and footer, and the tag processor.
* `src/Delivery.php`, `Transport.php` and `src/Transports/`: how a message is sent.
* `src/Models/`: data shapes and nothing that does work. `Message.php` (a
  finished email, as a transport is handed it), `Result.php` (how handing it
  over went) and `Address.php` (an address and its name).

## Requirements

* PHP 8.3 or later
* WordPress 7.2 or later
* `sugarcommerce/display` (colour), `sugarcommerce/text` (labels) and `sugarcommerce/plugin` (the look card's asset URLs)

## License

GPL-2.0-or-later
