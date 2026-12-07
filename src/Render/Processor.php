<?php
/**
 * Processor
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Render;

use SugarCommerce\Emails\Tag;
use SugarCommerce\Emails\Tags;
use SugarCommerce\Emails\Utils\Runtime;
use WP_Error;

/**
 * Filling an email's tags in.
 *
 * Two rules, and the second one is the reason this class was rewritten.
 *
 * **A tag that fails is not a blank.** It used to be caught, logged and
 * replaced with an empty string, in two places, so an email went out with
 * nothing where the order total should have been and the only record was a
 * line in a file nobody reads. Failures are collected and handed back, and
 * the caller decides — Email refuses to send.
 *
 * **A tag nobody registered does not go out as itself.** `{customer_name}`
 * left in the body reached the customer looking exactly like that. A tag the
 * registry does not know is removed, and named in the same report.
 *
 * @since 1.0.0
 */
final class Processor {

	/**
	 * The groups whose tags apply.
	 *
	 * @var string[]
	 */
	private array $groups;

	/**
	 * What went wrong, by tag.
	 *
	 * @var array<string, string>
	 */
	private array $problems = [];

	/**
	 * Tags that were used and are not registered.
	 *
	 * @var string[]
	 */
	private array $unknown = [];

	/**
	 * Start a fill-in over the tags of the given groups.
	 *
	 * @param string[] $groups The groups whose tags apply.
	 *
	 * @since 1.0.0
	 */
	public function __construct( array $groups ) {
		$this->groups = array_values( array_filter( array_map( 'strval', $groups ) ) );
	}

	/**
	 * Fill in what the content asks for.
	 *
	 * @param string $content The email, with tags in it.
	 * @param mixed  $data    Whatever the email is about.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function process( string $content, mixed $data ): string {
		/**
		 * Change an email before its tags are filled in.
		 *
		 * @param string   $content The email.
		 * @param string[] $groups  The groups whose tags apply.
		 * @param mixed    $data    Whatever the email is about.
		 *
		 * @since 1.0.0
		 */
		$content = (string) apply_filters( Runtime::hook( 'before_tags' ), $content, $this->groups, $data );

		$content = $this->fill( $content, $data, false );

		/**
		 * Change an email after its tags are filled in.
		 *
		 * @param string   $content The email.
		 * @param string[] $groups  The groups whose tags apply.
		 * @param mixed    $data    Whatever the email is about.
		 *
		 * @since 1.0.0
		 */
		return (string) apply_filters( Runtime::hook( 'after_tags' ), $content, $this->groups, $data );
	}

	/**
	 * Fill in what a line of plain text asks for.
	 *
	 * For the subject, which is a header and not markup. Every tag goes in
	 * as words: the escaping a word was given for the body is undone, and a
	 * component is reduced to what it says. `Smith &amp; Sons` in a subject
	 * line is exactly what the customer would see.
	 *
	 * @param string $content The line, with tags in it.
	 * @param mixed  $data    Whatever the email is about.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function plain( string $content, mixed $data ): string {
		return $this->fill( $content, $data, true );
	}

	/**
	 * Fill the tags in, for markup or for a line of text.
	 *
	 * Starts a fresh report each time, so the problems and unknowns are
	 * those of the content just filled in and not of everything this
	 * processor has ever been handed.
	 *
	 * @param string $content The content, with tags in it.
	 * @param mixed  $data    Whatever the email is about.
	 * @param bool   $plain   Whether the result is text rather than markup.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function fill( string $content, mixed $data, bool $plain ): string {
		$this->problems = [];
		$this->unknown  = [];

		$tags         = Tags::groups( $this->groups );
		$replacements = [];

		foreach ( $this->used_in( $content ) as $name ) {
			$tag = $tags[ $name ] ?? null;

			if ( null === $tag ) {
				$this->unknown[]                   = $name;
				$replacements[ '{' . $name . '}' ] = '';

				continue;
			}

			$rendered = $this->one( $tag, $data );

			$replacements[ $tag->placeholder() ] = $plain ? self::text_of( $rendered ) : $rendered;
		}

		return [] === $replacements ? $content : strtr( $content, $plain ? $replacements : self::unwrapped( $replacements ) );
	}

	/**
	 * What a filled-in tag says, with its markup taken out.
	 *
	 * @param string $rendered The tag, as it would go into the body.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function text_of( string $rendered ): string {
		return wp_specialchars_decode( wp_strip_all_tags( $rendered ), ENT_QUOTES );
	}

	/**
	 * Fill the tags in with samples, for a preview.
	 *
	 * @param string $content The email, with tags in it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function preview( string $content ): string {
		$tags         = Tags::groups( $this->groups );
		$replacements = [];

		foreach ( $this->used_in( $content ) as $name ) {
			$tag = $tags[ $name ] ?? null;

			$replacements[ '{' . $name . '}' ] = null === $tag ? '' : $tag->preview();
		}

		return [] === $replacements ? $content : strtr( $content, self::unwrapped( $replacements ) );
	}

	/**
	 * The replacements, with a block taken out of the paragraph it was put in.
	 *
	 * A body is written as lines and made into paragraphs before its tags are
	 * filled in, so a tag on a line of its own arrives as `<p>{tag}</p>`. A
	 * tag that draws a table or a list then sits in a paragraph, which HTML
	 * does not allow: the paragraph is closed before the table and an empty
	 * one is opened after it, and the email has two gaps round every table.
	 * So for a tag whose value is a block, the paragraph round it alone goes
	 * as well. strtr() tries the longer key first; a tag in the middle of a
	 * sentence is left where it is.
	 *
	 * @param array<string, string> $replacements Placeholder to value.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function unwrapped( array $replacements ): array {
		foreach ( $replacements as $placeholder => $value ) {
			// A block, out of its paragraph; and a tag with nothing to say
			// on a line of its own takes its empty paragraph with it, so a
			// receipt with no downloads has no gap where the button was.
			if ( '' === trim( (string) $value ) || 1 === preg_match( '/^\s*<(?:table|div|ul|ol|dl|h[1-6]|hr|blockquote|pre|p)\b/i', (string) $value ) ) {
				$replacements[ '<p>' . $placeholder . '</p>' ] = (string) $value;
			}
		}

		return $replacements;
	}

	/**
	 * Whether everything went in.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function is_complete(): bool {
		return [] === $this->problems;
	}

	/**
	 * What went wrong, by tag.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	public function problems(): array {
		return $this->problems;
	}

	/**
	 * Tags the content used that nobody registered.
	 *
	 * Not a failure — an email may legitimately mention a tag from a group it
	 * did not name — but worth being able to see, because the usual cause is
	 * a typo and the usual symptom is a gap in the sentence.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public function unknown(): array {
		return $this->unknown;
	}

	/**
	 * Fill in one tag.
	 *
	 * @param Tag   $tag  The tag.
	 * @param mixed $data Whatever the email is about.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function one( Tag $tag, mixed $data ): string {
		$rendered = $tag->render( $data );

		if ( $rendered instanceof WP_Error ) {
			$this->problems[ $tag->name() ] = $rendered->get_error_message();

			return '';
		}

		/**
		 * Change what one tag was filled in with.
		 *
		 * The hook name carries this build's prefix, so two plugins each
		 * bundling a prefixed copy do not filter each other's emails — the
		 * name used to be `email_template_tag_{name}` for everybody.
		 *
		 * @param string   $rendered What it came out as.
		 * @param mixed    $data     Whatever the email is about.
		 * @param string[] $groups   The groups whose tags apply.
		 *
		 * @since 1.0.0
		 */
		return (string) apply_filters(
			Runtime::hook( 'tag_' . $tag->name() ),
			$rendered,
			$data,
			$this->groups
		);
	}

	/**
	 * The tag names a piece of content actually uses.
	 *
	 * Read out of the content rather than looped over the registry: a site
	 * with four hundred registered tags used to run four hundred
	 * str_contains() over every email, and an email that used a tag nobody
	 * registered was never noticed at all.
	 *
	 * @param string $content The email.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private function used_in( string $content ): array {
		if ( ! preg_match_all( '/\{([a-z0-9_]+)\}/i', $content, $found ) ) {
			return [];
		}

		return array_values( array_unique( $found[1] ) );
	}
}
