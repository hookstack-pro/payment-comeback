import { useState } from 'react';
import { __ } from '@wordpress/i18n';
import {
	FAILURE_COLUMNS,
	FailureHead,
	FailureRows,
} from '../components/FailureRows';
import { LoadError } from '../components/LoadError';
import { PER_PAGE, Pagination } from '../components/Pagination';
import { SkeletonRows } from '../components/SkeletonRows';
import { statusLabel } from '../components/StatusBadge';
import { useFailures } from '../hooks/useApi';
import type { FailureStatus } from '../types/api';

const FILTERS: Array<FailureStatus | ''> = ['', 'open', 'won_back', 'lost'];

export const FailedPayments = () => {
	const [status, setStatus] = useState<FailureStatus | ''>('');
	const [page, setPage] = useState(1);
	const { data, isPending, isError, refetch } = useFailures(
		status,
		page,
		PER_PAGE
	);

	if (isError) {
		return <LoadError onRetry={() => void refetch()} />;
	}

	return (
		<section className="pc-card">
			<div className="pc-card__head">
				<h2 className="pc-card__title">
					{__('Failed payments', 'payment-comeback')}
				</h2>
				<div
					className="pc-filter"
					role="group"
					aria-label={__('Show', 'payment-comeback')}
				>
					{FILTERS.map((filter) => (
						<button
							key={filter}
							type="button"
							className="pc-filter__item"
							aria-pressed={filter === status}
							onClick={() => {
								setStatus(filter);
								setPage(1);
							}}
						>
							{filter === ''
								? __('All', 'payment-comeback')
								: statusLabel(filter)}
						</button>
					))}
				</div>
			</div>

			{data?.total === 0 ? (
				<div className="pc-empty">
					<p className="pc-empty__title">
						{status === ''
							? __('No failed payments', 'payment-comeback')
							: __('Nothing here', 'payment-comeback')}
					</p>
				</div>
			) : (
				<div className="pc-table-wrap">
					<table className="pc-table is-stacked">
						<FailureHead />
						<tbody>
							{isPending ? (
								<SkeletonRows columns={FAILURE_COLUMNS} />
							) : (
								<FailureRows items={data.items} />
							)}
						</tbody>
					</table>
				</div>
			)}

			<Pagination page={page} total={data?.total ?? 0} onPage={setPage} />
		</section>
	);
};
