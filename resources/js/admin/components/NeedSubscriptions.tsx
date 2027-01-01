import { __ } from '@wordpress/i18n';

export const NeedSubscriptions = ({ isOld }: { isOld: boolean }) => (
	<div className="rs-card rs-empty">
		<h2 className="rs-empty__title">
			{isOld
				? __('Please update WooCommerce Subscriptions', 'renewsteady')
				: __('Turn on WooCommerce Subscriptions', 'renewsteady')}
		</h2>
		<p>
			{isOld
				? __('RenewSteady needs version 7.0 or newer.', 'renewsteady')
				: __(
						'RenewSteady wins back the failed renewals of that plugin.',
						'renewsteady'
					)}
		</p>
		<a className="rs-btn is-primary" href="plugins.php">
			{__('Go to Plugins', 'renewsteady')}
		</a>
	</div>
);
