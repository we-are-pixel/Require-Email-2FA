<?php
/**
 * Passkey plugin (Two Factor Provider: WebAuthn) stub for PHPStan.
 */

namespace WildWolf\WordPress\TwoFactorWebAuthn;

final class Admin {
	public static function instance(): self {}

	public function admin_enqueue_scripts( string $hook ): void {}
}
