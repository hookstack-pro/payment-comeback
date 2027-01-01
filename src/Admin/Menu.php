<?php
/**
 * Admin menu registration.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Admin;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Admin\Pages\DashboardPage;
use PaymentComeback\Support\ExtensionPoints;

/**
 * Registers the plugin's top-level admin menu page.
 *
 * @since 1.0.0
 */
final class Menu {

	/**
	 * Admin page slug.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	public const SLUG = 'payment-comeback';

	/**
	 * Menu icon as an SVG data URI. WordPress paints it in the colour of the admin scheme.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private const ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgdmlld0JveD0iMCAwIDIwIDIwIj48cGF0aCBmaWxsPSIjYTdhYWFkIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiIGQ9Ik00IDJoMTJhMiAyIDAgMCAxIDIgMnY5YTMgMyAwIDAgMS0zIDNINy4zbDEuMjAwIDEuMjAwLTEuMjAwIDEuMjAwTDQgMTUuMjAwbDMuMzAwLTMuMjAwIDEuMjAwIDEuMjAwLTEuMjAwIDEuMjAwSDE1QTEuNCAxLjQgMCAwIDAgMTYuNDAwIDEzdi0xLjkwMEg0YTIgMiAwIDAgMS0yLTJWNGEyIDIgMCAwIDEgMi0yWk0yIDQuNzAwdjEuNzAwaDE2VjQuNzAwWiIvPjwvc3ZnPg==';

	/**
	 * The dashboard page renderer.
	 *
	 * @since 1.0.0
	 * @var DashboardPage
	 */
	private $dashboard;

	/**
	 * Captured top-level page hook suffix.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Map of every registered page hook suffix → the SPA route it opens.
	 *
	 * @since 1.0.0
	 * @var array<string, string>
	 */
	private $page_hooks = array();

	/**
	 * Map of every SPA route → its submenu slug and title.
	 *
	 * @since 1.0.0
	 * @var array<string, array{slug: string, title: string}>
	 */
	private $routes = array();

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param DashboardPage $dashboard The dashboard page renderer.
	 */
	public function __construct( DashboardPage $dashboard ) {
		$this->dashboard = $dashboard;
	}

	/**
	 * Register the admin menu page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		$capability = 'manage_woocommerce';

		$hook = add_menu_page(
			__( 'Payment Comeback', 'payment-comeback' ),
			__( 'Payment Comeback', 'payment-comeback' ),
			$capability,
			self::SLUG,
			array( $this->dashboard, 'render' ),
			self::ICON,
			58
		);

		$this->page_hook  = is_string( $hook ) ? $hook : '';
		$this->page_hooks = array();
		$this->routes     = array();

		if ( '' !== $this->page_hook ) {
			$this->page_hooks[ $this->page_hook ] = '/';
		}

		$submenus = ExtensionPoints::admin_pages(
			array(
				self::SLUG               => array( __( 'Overview', 'payment-comeback' ), '/' ),
				self::SLUG . '-payments' => array( __( 'Failed payments', 'payment-comeback' ), '/payments' ),
				self::SLUG . '-retries'  => array( __( 'Retries', 'payment-comeback' ), '/retries' ),
				self::SLUG . '-activity' => array( __( 'Activity', 'payment-comeback' ), '/activity' ),
			)
		);

		foreach ( $submenus as $slug => $meta ) {
			$this->routes[ $meta[1] ] = array(
				'slug'  => $slug,
				'title' => $meta[0],
			);

			$sub_hook = add_submenu_page(
				self::SLUG,
				$meta[0],
				$meta[0],
				$capability,
				$slug,
				array( $this->dashboard, 'render' )
			);

			if ( is_string( $sub_hook ) && '' !== $sub_hook ) {
				$this->page_hooks[ $sub_hook ] = $meta[1];
			}
		}

		// WooCommerce's menu_order filter pins Products after WooCommerce, so run later to take that slot.
		add_filter( 'menu_order', array( $this, 'place_after_woocommerce' ), 20 );
	}

	/**
	 * Place Payment Comeback immediately below WooCommerce in the admin menu.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string> $menu_order Current top-level menu slug order.
	 * @return array<int, string>
	 */
	public function place_after_woocommerce( array $menu_order ): array {
		$own_index         = array_search( self::SLUG, $menu_order, true );
		$woocommerce_index = array_search( 'woocommerce', $menu_order, true );

		if ( false === $own_index || false === $woocommerce_index ) {
			return $menu_order;
		}

		unset( $menu_order[ $own_index ] );
		$menu_order = array_values( $menu_order );

		if ( $own_index < $woocommerce_index ) {
			--$woocommerce_index;
		}

		array_splice( $menu_order, $woocommerce_index + 1, 0, array( self::SLUG ) );

		return $menu_order;
	}

	/**
	 * Get the captured top-level page hook suffix.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_page_hook(): string {
		return $this->page_hook;
	}

	/**
	 * Get every page hook suffix the plugin owns (top level + submenus).
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, string>
	 */
	public function get_page_hooks(): array {
		return array_keys( $this->page_hooks );
	}

	/**
	 * Resolve the SPA route a given page hook should open on.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook Page hook suffix.
	 * @return string The route (defaults to the overview).
	 */
	public function route_for_hook( string $hook ): string {
		return $this->page_hooks[ $hook ] ?? '/';
	}

	/**
	 * Get the admin URL and title of every SPA route's submenu page.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, array{url: string, title: string}>
	 */
	public function route_pages(): array {
		$pages = array();

		foreach ( $this->routes as $route => $page ) {
			$pages[ $route ] = array(
				'url'   => admin_url( 'admin.php?page=' . $page['slug'] ),
				'title' => $page['title'],
			);
		}

		return $pages;
	}
}
