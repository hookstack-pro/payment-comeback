import { __, sprintf } from '@wordpress/i18n';
import { StatusBadge } from './StatusBadge';
import { formatMoney } from '../lib/format';
import { formatDateTime } from '../lib/time';
import type { Failure } from '../types/api';

export const FAILURE_COLUMNS = 5;

const detail = (failure: Failure): string => {
	if (failure.status === 'won_back') {
		return failure.source;
	}

	if (failure.status === 'lost') {
		return '';
	}

	return failure.next_try === ''
		? __('No more tries', 'payment-comeback')
		: sprintf(
				/* translators: %s: date and time. */
				__('Next try %s', 'payment-comeback'),
				formatDateTime(failure.next_try)
			);
};

export const FailureHead = () => (
	<thead>
		<tr>
			<th scope="col">{__('Customer', 'payment-comeback')}</th>
			<th scope="col" className="is-amount">
				{__('Amount', 'payment-comeback')}
			</th>
			<th scope="col">{__('Why it failed', 'payment-comeback')}</th>
			<th scope="col">{__('Now', 'payment-comeback')}</th>
			<th scope="col">{__('Failed on', 'payment-comeback')}</th>
		</tr>
	</thead>
);

export const FailureRows = ({ items }: { items: Failure[] }) => (
	<>
		{items.map((failure) => {
			const order = `#${failure.order_number}`;

			return (
				<tr key={failure.order_id}>
					<td>
						{failure.customer !== '' && (
							<span className="pc-cell-main">
								{failure.customer}
							</span>
						)}
						{failure.order_url === '' ? (
							<span className="pc-muted">{order}</span>
						) : (
							<a className="pc-link" href={failure.order_url}>
								{sprintf(
									/* translators: %s: order number with "#". */
									__('Order %s', 'payment-comeback'),
									order
								)}
							</a>
						)}
					</td>
					<td className="is-amount">
						{formatMoney(failure.amount, failure.currency)}
					</td>
					<td>{failure.reason}</td>
					<td>
						<StatusBadge status={failure.status} />
						{detail(failure) !== '' && (
							<span className="pc-cell-note">
								{detail(failure)}
							</span>
						)}
					</td>
					<td className="pc-muted">
						{formatDateTime(failure.failed_at)}
					</td>
				</tr>
			);
		})}
	</>
);
