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
		? __('Keep everything', 'payment-comeback')
		: sprintf(
				/* translators: %d: number of days. */
				_n('Keep %d day', 'Keep %d days', days, 'payment-comeback'),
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
						message: __('Saved.', 'payment-comeback'),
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
		if (!window.confirm(__('Delete all activity?', 'payment-comeback'))) {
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
			<section className="pc-card">
				<div className="pc-card__head">
					<h2 className="pc-card__title">
						{__('Activity', 'payment-comeback')}
					</h2>
					{settings && (
						<select
							className="pc-input"
							aria-label={__(
								'How long to keep activity',
								'payment-comeback'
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
					<div className="pc-empty">
						<p className="pc-empty__title">
							{__('Nothing happened yet', 'payment-comeback')}
						</p>
						<p>
							{__(
								'Failed and paid renewals show up here.',
								'payment-comeback'
							)}
						</p>
					</div>
				) : (
					<div className="pc-table-wrap">
						<table className="pc-table">
							<thead>
								<tr>
									<th scope="col">
										{__('When', 'payment-comeback')}
									</th>
									<th scope="col">
										{__(
											'What happened',
											'payment-comeback'
										)}
									</th>
									<th scope="col">
										{__('Order', 'payment-comeback')}
									</th>
								</tr>
							</thead>
							<tbody>
								{isPending ? (
									<SkeletonRows columns={3} />
								) : (
									data.items.map((entry) => (
										<tr key={entry.id}>
											<td className="pc-muted pc-nowrap">
												{formatDateTime(
													entry.created_at
												)}
											</td>
											<td>{entry.message}</td>
											<td className="pc-nowrap">
												{entry.order_id > 0 && (
													<a
														className="pc-link"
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
						className="pc-link"
						disabled={clear.isPending}
						onClick={onClear}
					>
						{__('Delete all activity', 'payment-comeback')}
					</button>
				</div>
			)}
		</>
	);
};
