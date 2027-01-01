<?php
/**
 * Why a bank refused a payment.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

/**
 * Sorts decline codes into groups and gives them short names. An unknown code stays unknown.
 *
 * @since 1.0.0
 * @api
 */
final class DeclineReason {

	/** The card can never be charged again. */
	public const FINAL_DECLINE = 'final';

	/** The customer has to do something. */
	public const CUSTOMER = 'customer';

	/** There was not enough money on that day. */
	public const MONEY = 'money';

	/** The bank or the network had a short problem. */
	public const TROUBLE = 'trouble';

	public const UNKNOWN = 'unknown';

	private const GROUPS = array(
		'stolen_card'                      => self::FINAL_DECLINE,
		'lost_card'                        => self::FINAL_DECLINE,
		'pickup_card'                      => self::FINAL_DECLINE,
		'restricted_card'                  => self::FINAL_DECLINE,
		'fraudulent'                       => self::FINAL_DECLINE,
		'merchant_blacklist'               => self::FINAL_DECLINE,
		'blocked_by_radar'                 => self::FINAL_DECLINE,
		'invalid_account'                  => self::FINAL_DECLINE,
		'revocation_of_authorization'      => self::FINAL_DECLINE,
		'revocation_of_all_authorizations' => self::FINAL_DECLINE,
		'stop_payment_order'               => self::FINAL_DECLINE,
		'do_not_try_again'                 => self::FINAL_DECLINE,
		'incorrect_number'                 => self::FINAL_DECLINE,
		'invalid_number'                   => self::FINAL_DECLINE,
		'payment_intent_mandate_invalid'   => self::FINAL_DECLINE,
		'expired_card'                     => self::CUSTOMER,
		'invalid_expiry_month'             => self::CUSTOMER,
		'invalid_expiry_year'              => self::CUSTOMER,
		'incorrect_cvc'                    => self::CUSTOMER,
		'invalid_cvc'                      => self::CUSTOMER,
		'authentication_required'          => self::CUSTOMER,
		'authentication_not_handled'       => self::CUSTOMER,
		'insufficient_funds'               => self::MONEY,
		'card_velocity_exceeded'           => self::MONEY,
		'withdrawal_count_limit_exceeded'  => self::MONEY,
		'processing_error'                 => self::TROUBLE,
		'issuer_not_available'             => self::TROUBLE,
		'reenter_transaction'              => self::TROUBLE,
		'try_again_later'                  => self::TROUBLE,
		'generic_decline'                  => self::UNKNOWN,
		'do_not_honor'                     => self::UNKNOWN,
		'call_issuer'                      => self::UNKNOWN,
		'card_not_supported'               => self::UNKNOWN,
		'transaction_not_allowed'          => self::UNKNOWN,
	);

	/**
	 * The group of a decline code.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code Decline code.
	 * @return string One of the constants of this class.
	 */
	public static function group( string $code ): string {
		return self::GROUPS[ $code ] ?? self::UNKNOWN;
	}

	/**
	 * Whether the card can never be charged again, so another try only costs trust with the banks.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code Decline code.
	 * @return bool
	 */
	public static function is_final( string $code ): bool {
		return self::FINAL_DECLINE === self::group( $code );
	}

	/**
	 * A short name for the store owner.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code Decline code.
	 * @return string
	 */
	public static function label( string $code ): string {
		switch ( $code ) {
			case 'expired_card':
			case 'invalid_expiry_month':
			case 'invalid_expiry_year':
				return __( 'Card expired', 'payment-comeback' );
			case 'insufficient_funds':
				return __( 'Not enough money', 'payment-comeback' );
			case 'card_velocity_exceeded':
			case 'withdrawal_count_limit_exceeded':
				return __( 'Card limit reached', 'payment-comeback' );
			case 'stolen_card':
			case 'lost_card':
			case 'pickup_card':
				return __( 'Card lost or stolen', 'payment-comeback' );
			case 'authentication_required':
			case 'authentication_not_handled':
				return __( 'Bank wants the customer to confirm', 'payment-comeback' );
			case 'incorrect_cvc':
			case 'invalid_cvc':
			case 'incorrect_number':
			case 'invalid_number':
				return __( 'Card details are wrong', 'payment-comeback' );
			case 'card_not_supported':
			case 'transaction_not_allowed':
				return __( 'Card does not allow this payment', 'payment-comeback' );
			case 'generic_decline':
			case 'do_not_honor':
			case 'call_issuer':
				return __( 'Bank refused without a reason', 'payment-comeback' );
		}

		switch ( self::group( $code ) ) {
			case self::FINAL_DECLINE:
				return __( 'Card can no longer be charged', 'payment-comeback' );
			case self::TROUBLE:
				return __( 'Bank was not available', 'payment-comeback' );
			default:
				return __( 'Reason not known', 'payment-comeback' );
		}
	}
}
