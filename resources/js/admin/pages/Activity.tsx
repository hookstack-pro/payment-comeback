import { useState } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import { LoadError } from '../components/LoadError';
import { FeedbackNotice, useFeedback } from '../components/FeedbackNotice';
import { PER_PAGE, Pagination } from '../components/Pagination';
import { SkeletonRows } from '../components/SkeletonRows';
import {
	useClearLog,
	useLogs,
	useSettings,
	useUpdateSettings,
} from '../hooks/useApi';
import { messageOf } from '../lib/errors';
import { orderUrl } from '../lib/orders';
import { formatDateTime } from '../lib/time';

const KEEP_DAYS = [30, 90, 365, 0];

const keepLabel = (days: number): string =>
	days === 0
		? __('Keep everything', 'renewsteady')
		: sprintf(
				/* translators: %d: number of days. */
				_n('Keep %d day', 'Keep %d days', days, 'renewsteady'),
				days
			);

export const Activity = () => {
	const [page, setPage] = useState(1);
	const { data, isPending, isError, refetch } = useLogs(page, PER_PAGE);
	const { data: settings } = useSettings();
	const saveSettings = useUpdateSettings();
	const clear = useClearLog();
	const [feedback, setFeedback] = useFeedback();

	if (isError) {
		return <LoadError onRetry={() => void refetch()} />;
	}

	const onKeep = (days: number) => {
		saveSettings.mutate(
			{ log_days: days },
			{
				onSuccess: () => {
					setFeedback({
						type: 'success',
						message: __('Saved.', 'renewsteady'),
					});
				},
				onError: (error) => {
					setFeedback({ type: 'error', message: messageOf(error) });
				},
			}
		);
	};

	const onClear = () => {
		// eslint-disable-next-line no-alert
		if (!window.confirm(__('Delete all activity?', 'renewsteady'))) {
			return;
		}

		clear.mutate(undefined, {
			onSuccess: () => {
				setPage(1);
			},
			onError: (error) => {
				setFeedback({ type: 'error', message: messageOf(error) });
			},
		});
	};

	return (
		<>
			<FeedbackNotice
				feedback={feedback}
				onDismiss={() => {
					setFeedback(null);
				}}
			/>
			<section className="rs-card">
				<div className="rs-card__head">
					<h2 className="rs-card__title">
						{__('Activity', 'renewsteady')}
					</h2>
					{settings && (
						<select
							className="rs-input"
							aria-label={__(
								'How long to keep activity',
								'renewsteady'
							)}
							value={settings.log_days}
							disabled={saveSettings.isPending}
							onChange={(event) => {
								onKeep(Number(event.target.value));
							}}
						>
							{KEEP_DAYS.map((days) => (
								<option key={days} value={days}>
									{keepLabel(days)}
								</option>
							))}
						</select>
					)}
				</div>

				{data?.total === 0 ? (
					<div className="rs-empty">
						<p className="rs-empty__title">
							{__('Nothing happened yet', 'renewsteady')}
						</p>
						<p>
							{__(
								'Failed and paid renewals show up here.',
								'renewsteady'
							)}
						</p>
					</div>
				) : (
					<div className="rs-table-wrap">
						<table className="rs-table">
							<thead>
								<tr>
									<th scope="col">
										{__('When', 'renewsteady')}
									</th>
									<th scope="col">
										{__('What happened', 'renewsteady')}
									</th>
									<th scope="col">
										{__('Order', 'renewsteady')}
									</th>
								</tr>
							</thead>
							<tbody>
								{isPending ? (
									<SkeletonRows columns={3} />
								) : (
									data.items.map((entry) => (
										<tr key={entry.id}>
											<td className="rs-muted rs-nowrap">
												{formatDateTime(
													entry.created_at
												)}
											</td>
											<td>{entry.message}</td>
											<td className="rs-nowrap">
												{entry.order_id > 0 && (
													<a
														className="rs-link"
														href={orderUrl(
															entry.order_id
														)}
													>
														{`#${entry.order_id}`}
													</a>
												)}
											</td>
										</tr>
									))
								)}
							</tbody>
						</table>
					</div>
				)}

				<Pagination
					page={page}
					total={data?.total ?? 0}
					onPage={setPage}
				/>
			</section>

			{data !== undefined && data.total > 0 && (
				<div>
					<button
						type="button"
						className="rs-link"
						disabled={clear.isPending}
						onClick={onClear}
					>
						{__('Delete all activity', 'renewsteady')}
					</button>
				</div>
			)}
		</>
	);
};
