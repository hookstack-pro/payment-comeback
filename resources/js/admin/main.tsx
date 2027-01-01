import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { __ } from '@wordpress/i18n';
import { App } from './App';
import { ErrorBoundary } from './components/ErrorBoundary';

import './styles/main.css';

const container = document.getElementById('payment-comeback-root');

if (container) {
	const root = createRoot(container);

	if (window.PaymentComeback) {
		root.render(
			<StrictMode>
				<ErrorBoundary>
					<App />
				</ErrorBoundary>
			</StrictMode>
		);
	} else {
		root.render(
			<div className="pc-app">
				<div className="pc-notice is-error" role="alert">
					{__(
						'Payment Comeback could not start. Please reload the page.',
						'payment-comeback'
					)}
				</div>
			</div>
		);
	}
}
