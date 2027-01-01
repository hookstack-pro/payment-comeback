import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { __ } from '@wordpress/i18n';
import { App } from './App';
import { ErrorBoundary } from './components/ErrorBoundary';

import './styles/main.css';

const container = document.getElementById('renewsteady-root');

if (container) {
	const root = createRoot(container);

	if (window.RenewSteady) {
		root.render(
			<StrictMode>
				<ErrorBoundary>
					<App />
				</ErrorBoundary>
			</StrictMode>
		);
	} else {
		root.render(
			<div className="rs-app">
				<div className="rs-notice is-error" role="alert">
					{__(
						'RenewSteady could not start. Please reload the page.',
						'renewsteady'
					)}
				</div>
			</div>
		);
	}
}
