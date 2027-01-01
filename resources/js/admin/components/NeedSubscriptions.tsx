import { __ } from '@wordpress/i18n';

export const NeedSubscriptions = ({ isOld }: { isOld: boolean }) => (
	<div className="pc-card pc-empty">
		<h2 className="pc-empty__title">
			{isOld
				? __(
						'Please update WooCommerce Subscriptions',
						'payment-comeback'
					)
				: __('Turn on WooCommerce Subscriptions', 'payment-comeback')}
		</h2>
		<p>
			{isOld
				? __(
						'Payment Comeback needs version 7.0 or newer.',
						'payment-comeback'
					)
				: __(
						'Payment Comeback wins back the failed renewals of that plugin.',
						'payment-comeback'
					)}
		</p>
		<a className="pc-btn is-primary" href="plugins.php">
			{__('Go to Plugins', 'payment-comeback')}
		</a>
	</div>
);
