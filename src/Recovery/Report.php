<?php
/**
 * Failed renewals in the shape the screens need.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Subscriptions\Subscriptions;
use PaymentComeback\Support\ExtensionPoints;
use WC_Order;

/**
 * Adds what only the order knows: number, customer and link.
 *
 * @since 1.0.0
 */
final class Report {

	/**
	 * Failed renewals.
	 *
	 * @var Failures
	 */
	private $failures;

	/**
	 * WooCommerce Subscriptions.
	 *
	 * @var Subscriptions
	 */
	private $subscriptions;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Failures      $failures      Failed renewals.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 */
	public function __construct( Failures $failures, Subscriptions $subscriptions ) {
		$this->failures      = $failures;
		$this->subscriptions = $subscriptions;
	}

	/**
	 * Money by currency, the currency of the store first.
	 *
	 * @since 1.0.0
	 *
	 * @param int $days Days to look back.
	 * @return array<int, array<string, float|int|string>>
	 */
	public function totals( int $days ): array {
		$totals = $this->failures->totals( gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) );
		$own    = get_woocommerce_currency();

		uksort(
			$totals,
			static function ( $first, $second ) use ( $own, $totals ): int {
				return array( $second === $own, $totals[ $second ]['count'] ) <=> array( $first === $own, $totals[ $first ]['count'] );
			}
		);

		$list = array();

		foreach ( $totals as $currency => $total ) {
			$list[] = array( 'currency' => (string) $currency ) + $total;
		}

		return $list;
	}

	/**
	 * One page of the list.
	 *
	 * @since 1.0.0
	 *
	 * @param string $status   Status, or empty for all.
	 * @param int    $page     Page, from 1.
	 * @param int    $per_page Rows on a page.
	 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
	 */
	public function page( string $status, int $page, int $per_page ): array {
		$found          = $this->failures->paginate( $status, $page, $per_page );
		$found['items'] = array_map( array( $this, 'present' ), $found['items'] );

		return $found;
	}

	/**
	 * One row of the list.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $row Row of Failures.
	 * @return array<string, mixed>
	 */
	private function present( array $row ): array {
		$order_id = (int) $row['order_id'];
		$order    = wc_get_order( $order_id );
		$order    = $order instanceof WC_Order ? $order : null;

		return array(
			'order_id'     => $order_id,
			'order_number' => $order instanceof \WC_Order ? (string) $order->get_order_number() : (string) $order_id,
			'order_url'    => ! $order instanceof \WC_Order || $order->has_status( 'trash' ) ? '' : $order->get_edit_order_url(),
			'customer'     => $order instanceof \WC_Order ? trim( $order->get_formatted_billing_full_name() ) : '',
			'amount'       => $row['amount'],
			'refunded'     => $row['refunded'],
			'currency'     => $row['currency'],
			'reason'       => DeclineReason::label( (string) $row['reason'] ),
			'status'       => $row['status'],
			'source'       => ExtensionPoints::source_label( (string) $row['source'] ),
			'failed_at'    => $row['failed_at'],
			'next_try'     => Failures::OPEN === $row['status'] ? $this->subscriptions->next_try( $order_id ) : '',
		);
	}
}
