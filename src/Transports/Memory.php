<?php
/**
 * Memory Transport
 *
 * @package     SugarCommerce\Emails
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Emails\Transports;

use SugarCommerce\Emails\Models\Message;
use SugarCommerce\Emails\Models\Result;
use SugarCommerce\Emails\Transport;

/**
 * Keeps every message and sends none.
 *
 * For a test suite, and the reason is not convenience: a suite wired to a
 * real provider emails a real customer sooner or later, usually from a
 * fixture that looked made up. Assert against what was kept instead.
 *
 * @since 1.0.0
 */
final class Memory implements Transport {

	/**
	 * What was handed over, oldest first.
	 *
	 * @var Message[]
	 */
	private array $sent = [];

	/**
	 * Make a transport that keeps messages, and says each send worked or
	 * failed.
	 *
	 * @param bool   $succeed Whether a send reports success. False to try a
	 *                        plugin's handling of a failure.
	 * @param string $error   Why it failed, when it does.
	 *
	 * @since 1.0.0
	 */
	public function __construct( private bool $succeed = true, private string $error = 'Simulated failure' ) {}

	/**
	 * Keep a message.
	 *
	 * @param Message $message The finished email.
	 *
	 * @return Result
	 * @since 1.0.0
	 */
	#[\Override]
	public function send( Message $message ): Result {
		if ( ! $this->succeed ) {
			return Result::failed( $this->error, 500, true );
		}

		$this->sent[] = $message;

		return Result::ok( 'memory-' . count( $this->sent ) );
	}

	/**
	 * Its name.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function name(): string {
		return 'memory';
	}

	/**
	 * Everything kept.
	 *
	 * @return Message[]
	 * @since 1.0.0
	 */
	public function messages(): array {
		return $this->sent;
	}

	/**
	 * The newest, or null.
	 *
	 * @return Message|null
	 * @since 1.0.0
	 */
	public function last(): ?Message {
		return [] === $this->sent ? null : $this->sent[ count( $this->sent ) - 1 ];
	}

	/**
	 * Whether anything went to an address.
	 *
	 * @param string $email The address.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function sent_to( string $email ): bool {
		foreach ( $this->sent as $message ) {
			foreach ( $message->to as $to ) {
				if ( 0 === strcasecmp( $to, $email ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Forget everything.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function clear(): void {
		$this->sent = [];
	}
}
