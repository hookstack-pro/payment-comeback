<?php
/**
 * Privacy tools of WordPress.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Privacy;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Recovery\DeclineReason;
use WP_User;

/**
 * Exports and erases what the plugin knows about a customer.
 *
 * @since 1.0.0
 */
final class PersonalData {

	private const PER_PAGE = 100;

	/**
	 * Failed renewals.
	 *
	 * @var Failures
	 */
	private $failures;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Failures $failures Failed renewals.
	 */
	public function __construct( Failures $failures ) {
		$this->failures = $failures;
	}

	/**
	 * Add the exporter, the eraser and the text for the privacy policy.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_text' ) );
	}

	/**
	 * Add the exporter.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $exporters Exporters.
	 * @return array<string, mixed>
	 */
	public function add_exporter( array $exporters ): array {
		$exporters['payment-comeback'] = array(
			'exporter_friendly_name' => __( 'Payment Comeback', 'payment-comeback' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Add the eraser.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $erasers Erasers.
	 * @return array<string, mixed>
	 */
	public function add_eraser( array $erasers ): array {
		$erasers['payment-comeback'] = array(
			'eraser_friendly_name' => __( 'Payment Comeback', 'payment-comeback' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Export the failed payments of a customer.
	 *
	 * @since 1.0.0
	 *
	 * @param string $email Address of the customer.
	 * @param int    $page  Page, from 1.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export( $email, $page = 1 ): array {
		$customer_id = $this->customer_id( (string) $email );
		$rows        = $customer_id > 0 ? $this->failures->of_customer( $customer_id, (int) $page, self::PER_PAGE ) : array();
		$data        = array();

		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => 'payment-comeback',
				'group_label' => __( 'Failed renewal payments', 'payment-comeback' ),
				'item_id'     => 'payment-comeback-' . $row['order_id'],
				'data'        => array(
					array(
						'name'  => __( 'Order', 'payment-comeback' ),
						'value' => (string) $row['order_id'],
					),
					array(
						'name'  => __( 'Amount', 'payment-comeback' ),
						'value' => $row['amount'] . ' ' . $row['currency'],
					),
					array(
						'name'  => __( 'Failed on', 'payment-comeback' ),
						'value' => $row['failed_at'] . ' UTC',
					),
					array(
						'name'  => __( 'Reason', 'payment-comeback' ),
						'value' => DeclineReason::label( (string) $row['reason'] ),
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	/**
	 * Cut the tie between the failed payments and the customer.
	 *
	 * @since 1.0.0
	 *
	 * @param string $email Address of the customer.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase( $email ): array {
		return array(
			'items_removed'  => $this->failures->forget_customer( $this->customer_id( (string) $email ) ) > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggest a text for the privacy policy.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function add_policy_text(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				__( 'Payment Comeback', 'payment-comeback' ),
				wp_kses_post( wpautop( __( 'When the payment of a subscription renewal fails, we save the order number, the amount, the date and the reason the bank gave. We use this to try the payment again and to see how many payments fail.', 'payment-comeback' ) ) )
			);
		}
	}

	/**
	 * The user of an email address.
	 *
	 * @since 1.0.0
	 *
	 * @param string $email Address.
	 * @return int 0 when there is none.
	 */
	private function customer_id( string $email ): int {
		$user = get_user_by( 'email', $email );

		return $user instanceof WP_User ? $user->ID : 0;
	}
}
