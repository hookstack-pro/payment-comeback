import type { ReactNode } from 'react';
import { __ } from '@wordpress/i18n';
import { NavIcon } from './components/NavIcon';
import { Activity } from './pages/Activity';
import { FailedPayments } from './pages/FailedPayments';
import { Overview } from './pages/Overview';
import { Retries } from './pages/Retries';

export interface AppRoute {
	path: `/${string}`;
	label: string;
	icon: ReactNode;
	element: ReactNode;
	// Also opens without WooCommerce Subscriptions.
	worksAlone?: boolean;
}

export const routes: AppRoute[] = [
	{
		path: '/',
		label: __('Overview', 'payment-comeback'),
		icon: <NavIcon name="overview" />,
		element: <Overview />,
	},
	{
		path: '/payments',
		label: __('Failed payments', 'payment-comeback'),
		icon: <NavIcon name="payments" />,
		element: <FailedPayments />,
	},
	{
		path: '/retries',
		label: __('Retries', 'payment-comeback'),
		icon: <NavIcon name="retries" />,
		element: <Retries />,
	},
	{
		path: '/activity',
		label: __('Activity', 'payment-comeback'),
		icon: <NavIcon name="activity" />,
		element: <Activity />,
	},
];
