import { __ } from '@wordpress/i18n';
import type { FailureStatus } from '../types/api';

export const statusLabel = (status: FailureStatus): string => {
	switch (status) {
		case 'won_back':
			return __('Won back', 'payment-comeback');
		case 'lost':
			return __('Lost', 'payment-comeback');
		case 'open':
		default:
			return __('Still open', 'payment-comeback');
	}
};

export const StatusBadge = ({ status }: { status: FailureStatus }) => (
	<span className={`pc-badge is-${status.replace('_', '-')}`}>
		{statusLabel(status)}
	</span>
);
