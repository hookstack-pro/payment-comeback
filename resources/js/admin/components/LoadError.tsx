import { __ } from '@wordpress/i18n';

export const LoadError = ({ onRetry }: { onRetry: () => void }) => (
	<div className="pc-card pc-empty" role="alert">
		<p className="pc-empty__title">
			{__('This could not be loaded', 'payment-comeback')}
		</p>
		<button type="button" className="pc-btn is-ghost" onClick={onRetry}>
			{__('Try again', 'payment-comeback')}
		</button>
	</div>
);
