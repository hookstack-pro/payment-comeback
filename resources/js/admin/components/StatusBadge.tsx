import { __ } from '@wordpress/i18n';
import type { FailureStatus } from '../types/api';

export const statusLabel = (status: FailureStatus): string => {
	switch (status) {
		case 'won_back':
			return __('Won back', 'renewsteady');
		case 'lost':
			return __('Lost', 'renewsteady');
		case 'open':
		default:
			return __('Still open', 'renewsteady');
	}
};

export const StatusBadge = ({ status }: { status: FailureStatus }) => (
	<span className={`rs-badge is-${status.replace('_', '-')}`}>
		{statusLabel(status)}
	</span>
);
