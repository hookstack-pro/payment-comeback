import { __ } from '@wordpress/i18n';

export const LoadError = ({ onRetry }: { onRetry: () => void }) => (
	<div className="rs-card rs-empty" role="alert">
		<p className="rs-empty__title">
			{__('This could not be loaded', 'renewsteady')}
		</p>
		<button type="button" className="rs-btn is-ghost" onClick={onRetry}>
			{__('Try again', 'renewsteady')}
		</button>
	</div>
);
