<?php
/**
 * Failed renewals: read and write.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Data;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Models\Failure;

/**
 * The only class that reads and writes the table of failed renewals.
 *
 * @since 1.0.0
 * @api
 */
final class Failures {

	public const OPEN     = 'open';
	public const WON_BACK = 'won_back';
	public const LOST     = 'lost';

	public const STATUSES = array( self::OPEN, self::WON_BACK, self::LOST );

	/**
	 * Find the failed renewal of an order.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return array{id: int, order_id: int, subscription_id: int, customer_id: int, amount: float, refunded: float, currency: string, gateway: string, reason: string, attempts: int, status: string, source: string, from_history: bool, failed_at: string, resolved_at: string, customer_tried_at: string, saved_card: string}|null
	 */
	public function find( int $order_id ): ?array {
		$row = Failure::where( 'order_id', '=', $order_id )->first();

		return is_array( $row ) ? $this->present( $row ) : null;
	}

	/**
	 * Add a failed renewal. The order id is unique, so a second row is refused by the database.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $values Column => value.
	 * @return bool
	 */
	public function add( array $values ): bool {
		return null !== Failure::create( $values );
	}

	/**
	 * Change a failed renewal.
	 *
	 * @since 1.0.0
	 *
	 * @param int                  $order_id Renewal order.
	 * @param array<string, mixed> $values   Column => value.
	 * @return void
	 */
	public function change( int $order_id, array $values ): void {
		$row = $this->find( $order_id );

		if ( null !== $row ) {
			Failure::update( $row['id'], $values );
		}
	}

	/**
	 * One page, newest first.
	 *
	 * @since 1.0.0
	 *
	 * @param string $status   One of STATUSES, or empty for all.
	 * @param int    $page     Page, from 1.
	 * @param int    $per_page Rows on a page, 100 at most.
	 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
	 */
	public function paginate( string $status, int $page, int $per_page ): array {
		$page     = max( 1, $page );
		$per_page = $per_page > 0 ? min( 100, $per_page ) : 20;

		$query = static function () use ( $status ) {
			return in_array( $status, self::STATUSES, true ) ? Failure::where( 'status', '=', $status ) : Failure::query();
		};

		return array(
			'items'    => array_map( array( $this, 'present' ), $query()->order_by( 'failed_at', 'DESC' )->limit( $per_page )->offset( ( $page - 1 ) * $per_page )->get() ),
			'total'    => $query()->count(),
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * Orders of the open failures, newest first.
	 *
	 * @since 1.0.0
	 *
	 * @param int $subscription_id Only of this subscription, or 0 for all.
	 * @param int $limit           Most rows to return.
	 * @return array<int, int>
	 */
	public function open_orders( int $subscription_id = 0, int $limit = 500 ): array {
		$query = Failure::where( 'status', '=', self::OPEN );

		if ( $subscription_id > 0 ) {
			$query->where( 'subscription_id', '=', $subscription_id );
		}

		return array_map( 'intval', array_column( $query->order_by( 'id', 'DESC' )->limit( $limit )->get(), 'order_id' ) );
	}

	/**
	 * Money of the renewals that failed since a moment, by currency.
	 *
	 * @since 1.0.0
	 *
	 * @param string $since First moment in GMT, `Y-m-d H:i:s`.
	 * @return array<string, array{failed: float, won_back: float, open: float, lost: float, refunded: float, count: int, won_back_count: int, open_count: int, lost_count: int}>
	 */
	public function totals( string $since ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table; the figures must be current.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT currency, status, COUNT(*) AS number, SUM(amount) AS amount, SUM(refunded) AS refunded FROM %i WHERE failed_at >= %s GROUP BY currency, status', ( new Failure() )->get_table(), $since ), ARRAY_A );

		$totals = array();

		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$currency = (string) $row['currency'];
			$status   = (string) $row['status'];

			if ( ! in_array( $status, self::STATUSES, true ) ) {
				continue;
			}

			$totals[ $currency ] = $totals[ $currency ] ?? array(
				'failed'         => 0.0,
				'won_back'       => 0.0,
				'open'           => 0.0,
				'lost'           => 0.0,
				'refunded'       => 0.0,
				'count'          => 0,
				'won_back_count' => 0,
				'open_count'     => 0,
				'lost_count'     => 0,
			);

			$refunded = self::WON_BACK === $status ? (float) $row['refunded'] : 0.0;

			$totals[ $currency ]['failed']             += (float) $row['amount'];
			$totals[ $currency ]['refunded']           += $refunded;
			$totals[ $currency ]['count']              += (int) $row['number'];
			$totals[ $currency ][ $status ]            += (float) $row['amount'] - $refunded;
			$totals[ $currency ][ $status . '_count' ] += (int) $row['number'];
		}

		return $totals;
	}

	/**
	 * Money won back since a moment without what was refunded, by currency and by what brought it in.
	 *
	 * @since 1.0.0
	 *
	 * @param string $since First moment in GMT, `Y-m-d H:i:s`.
	 * @return array<string, array<string, float>>
	 */
	public function won_by_source( string $since ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table; the figures must be current.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT currency, source, SUM(amount - refunded) AS amount FROM %i WHERE status = %s AND failed_at >= %s GROUP BY currency, source', ( new Failure() )->get_table(), self::WON_BACK, $since ), ARRAY_A );

		$money = array();

		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$money[ (string) $row['currency'] ][ (string) $row['source'] ] = (float) $row['amount'];
		}

		return $money;
	}

	/**
	 * Money some orders won back without what was refunded, by currency.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, int> $order_ids Renewal orders.
	 * @return array<string, float>
	 */
	public function net_of( array $order_ids ): array {
		$money = array();

		foreach ( array_chunk( $order_ids, 500 ) as $part ) {
			foreach ( Failure::where_in( 'order_id', $part )->where( 'status', '=', self::WON_BACK )->get() as $row ) {
				$currency           = (string) $row['currency'];
				$money[ $currency ] = ( $money[ $currency ] ?? 0.0 ) + (float) $row['amount'] - (float) $row['refunded'];
			}
		}

		return $money;
	}

	/**
	 * Failed renewals of one customer, for the privacy export.
	 *
	 * @since 1.0.0
	 *
	 * @param int $customer_id User id.
	 * @param int $page        Page, from 1.
	 * @param int $per_page    Rows on a page.
	 * @return array<int, array<string, mixed>>
	 */
	public function of_customer( int $customer_id, int $page, int $per_page ): array {
		return array_map( array( $this, 'present' ), Failure::where( 'customer_id', '=', $customer_id )->order_by( 'id', 'ASC' )->limit( $per_page )->offset( ( max( 1, $page ) - 1 ) * $per_page )->get() );
	}

	/**
	 * Cut the tie between the rows of a customer and the customer. The amounts stay, so the report stays right.
	 *
	 * @since 1.0.0
	 *
	 * @param int $customer_id User id.
	 * @return int Rows changed.
	 */
	public function forget_customer( int $customer_id ): int {
		return $customer_id > 0 ? Failure::where( 'customer_id', '=', $customer_id )->update_where(
			array(
				'customer_id' => 0,
				'saved_card'  => '',
			)
		) : 0;
	}

	/**
	 * Delete won back and lost renewals that failed long ago.
	 *
	 * @since 1.0.0
	 *
	 * @param string $before Moment in GMT, `Y-m-d H:i:s`.
	 * @return void
	 */
	public function delete_closed_before( string $before ): void {
		Failure::where_in( 'status', array( self::WON_BACK, self::LOST ) )->where( 'failed_at', '<', $before )->delete_where();
	}

	/**
	 * Give a row its types.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $row Raw row.
	 * @return array{id: int, order_id: int, subscription_id: int, customer_id: int, amount: float, refunded: float, currency: string, gateway: string, reason: string, attempts: int, status: string, source: string, from_history: bool, failed_at: string, resolved_at: string, customer_tried_at: string, saved_card: string}
	 */
	private function present( array $row ): array {
		return array(
			'id'                => (int) $row['id'],
			'order_id'          => (int) $row['order_id'],
			'subscription_id'   => (int) $row['subscription_id'],
			'customer_id'       => (int) $row['customer_id'],
			'amount'            => (float) $row['amount'],
			'refunded'          => (float) $row['refunded'],
			'currency'          => (string) $row['currency'],
			'gateway'           => (string) $row['gateway'],
			'reason'            => (string) $row['reason'],
			'attempts'          => (int) $row['attempts'],
			'status'            => (string) $row['status'],
			'source'            => (string) $row['source'],
			'from_history'      => (bool) $row['from_history'],
			'failed_at'         => (string) $row['failed_at'],
			'resolved_at'       => (string) ( $row['resolved_at'] ?? '' ),
			'customer_tried_at' => (string) ( $row['customer_tried_at'] ?? '' ),
			'saved_card'        => (string) ( $row['saved_card'] ?? '' ),
		);
	}
}
