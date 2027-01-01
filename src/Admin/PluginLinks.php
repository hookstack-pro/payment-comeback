<?php
/**
 * Links on the Plugins screen.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a link to the overview and one to support.
 *
 * @since 1.0.0
 */
final class PluginLinks {

	/**
	 * Contact form for help and requests.
	 *
	 * @var string
	 */
	public const CONTACT_URL = 'https://hookstack.pro/contact';

	/**
	 * Hook the Plugins screen filters.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'plugin_action_links_' . $this->basename(), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * Put a link to the overview before Deactivate.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int|string, string> $links Existing action links.
	 * @return array<int|string, string>
	 */
	public function action_links( array $links ): array {
		$overview = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . Menu::SLUG ) ),
			esc_html__( 'Open', 'payment-comeback' )
		);

		return array_merge( array( 'overview' => $overview ), $links );
	}

	/**
	 * Add a support link under the plugin description.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int|string, string> $links Existing row meta links.
	 * @param string                    $file  Plugin basename of the current row.
	 * @return array<int|string, string>
	 */
	public function row_meta( array $links, string $file ): array {
		if ( $this->basename() !== $file ) {
			return $links;
		}

		$links['support'] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( self::CONTACT_URL ),
			esc_html__( 'Get help', 'payment-comeback' )
		);

		return $links;
	}

	/**
	 * The plugin's basename, as WordPress keys the Plugins screen rows.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private function basename(): string {
		return defined( 'PAYMENT_COMEBACK_FILE' ) ? plugin_basename( PAYMENT_COMEBACK_FILE ) : 'payment-comeback/payment-comeback.php';
	}
}
