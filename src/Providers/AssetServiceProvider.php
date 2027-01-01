<?php
/**
 * Asset service provider.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Providers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Admin\Menu;
use PaymentComeback\Core\ServiceProvider;
use PaymentComeback\Subscriptions\Subscriptions;
use PaymentComeback\Support\ExtensionPoints;

/**
 * Enqueues the compiled admin assets resolved through Vite's manifest.
 *
 * @since 1.0.0
 */
final class AssetServiceProvider extends ServiceProvider {

	/**
	 * Script/style handle; other code may attach translations or inline data to it.
	 *
	 * @since 1.0.0
	 * @api
	 * @var string
	 */
	public const HANDLE = 'payment-comeback-admin';

	/**
	 * Boot the provider.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue the admin bundle, but only on the plugin's own page.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		$menu = $this->app->make( Menu::class );

		if ( ! in_array( $hook_suffix, $menu->get_page_hooks(), true ) ) {
			return;
		}

		$route = $menu->route_for_hook( $hook_suffix );

		$version   = $this->app->version();
		$base_file = $this->app->base_path( 'payment-comeback.php' );
		$boot_data = $this->boot_data( $route, $menu->route_pages() );

		/**
		 * Filter whether the compiled admin assets should be loaded.
		 *
		 * Development tooling can enqueue its own local assets and return false.
		 *
		 * @since 1.0.0
		 *
		 * @param bool   $use_compiled_assets Whether to enqueue compiled assets.
		 * @param string $base_path           Plugin base path.
		 * @param string $boot_data           Sanitized JavaScript bootstrap data.
		 */
		$use_compiled_assets = (bool) apply_filters(
			'payment_comeback_use_compiled_admin_assets',
			true,
			$this->app->base_path(),
			$boot_data
		);

		if ( ! $use_compiled_assets ) {
			return;
		}

		$own_bundle = array(
			'url'      => plugins_url( 'public/build/', $base_file ),
			'manifest' => $this->app->base_path( 'public/build/.vite/manifest.json' ),
		);
		$bundle     = ExtensionPoints::admin_asset_bundle( $own_bundle );
		$entry      = $this->entry( $bundle['manifest'] );

		// A replacement build with an unusable manifest must not leave the admin blank.
		if ( null === $entry && $bundle !== $own_bundle ) {
			$bundle = $own_bundle;
			$entry  = $this->entry( $bundle['manifest'] );
		}

		if ( null === $entry ) {
			return;
		}

		if ( isset( $entry['file'] ) && is_string( $entry['file'] ) ) {
			wp_enqueue_script(
				self::HANDLE,
				$bundle['url'] . $entry['file'],
				array( 'react', 'react-dom', 'wp-i18n' ),
				$version,
				true
			);

			wp_add_inline_script( self::HANDLE, $boot_data, 'before' );
			wp_set_script_translations( self::HANDLE, 'payment-comeback' );
		}

		if ( isset( $entry['css'] ) && is_array( $entry['css'] ) ) {
			foreach ( $entry['css'] as $index => $css ) {
				if ( ! is_string( $css ) ) {
					continue;
				}

				wp_enqueue_style(
					self::HANDLE . '-' . $index,
					$bundle['url'] . $css,
					array(),
					$version
				);
			}
		}
	}

	/**
	 * Locate the entry chunk in the Vite manifest.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path Path of the Vite manifest.
	 * @return array<string, mixed>|null
	 */
	private function entry( string $path ): ?array {
		if ( ! is_readable( $path ) ) {
			return null;
		}

		$manifest = wp_json_file_decode( $path, array( 'associative' => true ) );

		if ( ! is_array( $manifest ) ) {
			return null;
		}

		$entry = null;

		foreach ( $manifest as $item ) {
			if ( is_array( $item ) && isset( $item['isEntry'] ) && true === $item['isEntry'] ) {
				$entry = $item;
				break;
			}
		}

		if ( null === $entry ) {
			return null;
		}

		$css = ( isset( $entry['css'] ) && is_array( $entry['css'] ) ) ? $entry['css'] : array();

		// With cssCodeSplit disabled, Vite emits the stylesheet as its own manifest entry, not under the JS entry.
		foreach ( $manifest as $item ) {
			$file = is_array( $item ) && isset( $item['file'] ) && is_string( $item['file'] )
				? $item['file']
				: '';

			if ( '.css' === substr( $file, -4 ) ) {
				$css[] = $file;
			}
		}

		$entry['css'] = array_values( array_unique( $css ) );

		return $entry;
	}

	/**
	 * Build the `window.PaymentComeback` bootstrap script.
	 *
	 * @since 1.0.0
	 *
	 * @param string                                           $route The SPA route this page should open on.
	 * @param array<string, array{url: string, title: string}> $pages Admin URL and title of each route's submenu page.
	 * @return string
	 */
	private function boot_data( string $route, array $pages ): string {
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';

		$data = array(
			'apiUrl'        => esc_url_raw( rest_url( 'payment-comeback/v1' ) ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'initialRoute'  => $route,
			'subscriptions' => $this->app->make( Subscriptions::class )->status(),
			'pages'         => $pages,
			'timezone'      => wp_timezone_string(),
			'currency'      => array(
				'code'              => $currency,
				'symbol'            => function_exists( 'get_woocommerce_currency_symbol' )
					? html_entity_decode( get_woocommerce_currency_symbol( $currency ), ENT_QUOTES | ENT_HTML5, 'UTF-8' )
					: $currency,
				'position'          => (string) get_option( 'woocommerce_currency_pos', 'left' ),
				'decimalSeparator'  => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
				'thousandSeparator' => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
				'decimals'          => function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2,
			),
		);

		$json = wp_json_encode( ExtensionPoints::admin_boot_data( $data ) );

		// Data added by a listener that cannot be encoded must not cost the admin its API URL and nonce.
		if ( false === $json ) {
			$json = wp_json_encode( $data );
		}

		return 'window.PaymentComeback = ' . ( false === $json ? '{}' : $json ) . ';';
	}
}
