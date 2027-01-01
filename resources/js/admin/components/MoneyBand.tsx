import { __, _n, sprintf } from '@wordpress/i18n';
import { formatMoney } from '../lib/format';
import type { MoneyTotal } from '../types/api';

export const MoneyBand = ({
	total,
	days,
}: {
	total: MoneyTotal;
	days: number;
}) => {
	const money = (amount: number) => formatMoney(amount, total.currency);
	const parts = [
		{
			key: 'won-back',
			name: __('Won back', 'payment-comeback'),
			amount: total.won_back,
		},
		{
			key: 'open',
			name: __('Still open', 'payment-comeback'),
			amount: total.open,
		},
		{
			key: 'lost',
			name: __('Lost', 'payment-comeback'),
			amount: total.lost,
		},
		...(total.refunded > 0
			? [
					{
						key: 'refunded',
						name: __('Refunded', 'payment-comeback'),
						amount: total.refunded,
					},
				]
			: []),
	];

	return (
		<section className="pc-section">
			<h2 className="pc-headline">
				{sprintf(
					/* translators: 1: amount of money, 2: number of days. */
					_n(
						'%1$s won back in the last %2$d day',
						'%1$s won back in the last %2$d days',
						days,
						'payment-comeback'
					),
					money(total.won_back),
					days
				)}
			</h2>
			<p className="pc-hint">
				{sprintf(
					/* translators: 1: number of payments, 2: amount of money. */
					_n(
						'%1$d renewal payment failed, worth %2$s.',
						'%1$d renewal payments failed, worth %2$s.',
						total.count,
						'payment-comeback'
					),
					total.count,
					money(total.failed)
				)}
			</p>
			<div className="pc-band" aria-hidden="true">
				{parts
					.filter((part) => part.amount > 0)
					.map((part) => (
						<span
							key={part.key}
							className={`pc-band__part is-${part.key}`}
							style={{ flexGrow: part.amount }}
						/>
					))}
			</div>
			<ul className="pc-legend">
				{parts.map((part) => (
					<li key={part.key}>
						<span
							className={`pc-legend__dot is-${part.key}`}
							aria-hidden="true"
						/>
						{part.name}
						<strong>{money(part.amount)}</strong>
					</li>
				))}
			</ul>
		</section>
	);
};
