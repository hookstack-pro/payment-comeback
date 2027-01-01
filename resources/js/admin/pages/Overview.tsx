import { __, sprintf } from '@wordpress/i18n';
import { AdminLink } from '../components/AdminLink';
import { FailureHead, FailureRows } from '../components/FailureRows';
import { FeedbackNotice, useFeedback } from '../components/FeedbackNotice';
import { LoadError } from '../components/LoadError';
import { MoneyBand } from '../components/MoneyBand';
import { OverviewExtra } from '../components/OverviewExtra';
import { useOverview, useUpdateRetries } from '../hooks/useApi';
import { messageOf } from '../lib/errors';
import { formatDay } from '../lib/time';

export const Overview = () => {
	const { data, isPending, isError, refetch } = useOverview();
	const retries = useUpdateRetries();
	const [feedback, setFeedback] = useFeedback();

	if (isError) {
		return <LoadError onRetry={() => void refetch()} />;
	}

	if (isPending) {
		return (
			<div className="pc-card pc-section" aria-hidden="true">
				<div className="pc-skeleton is-title" />
				<div className="pc-skeleton is-band" />
			</div>
		);
	}

	const turnOn = () => {
		retries.mutate(
			{ enabled: true },
			{
				onSuccess: () => {
					setFeedback({
						type: 'success',
						message: __('Retries are on.', 'payment-comeback'),
					});
				},
				onError: (error) => {
					setFeedback({ type: 'error', message: messageOf(error) });
				},
			}
		);
	};

	return (
		<>
			<FeedbackNotice
				feedback={feedback}
				onDismiss={() => {
					setFeedback(null);
				}}
			/>

			{data.is_copy && (
				<div className="pc-notice is-warning">
					{__(
						'This is a copy of your store, so no card is charged here.',
						'payment-comeback'
					)}
				</div>
			)}

			{!data.retries_on && (
				<section className="pc-card pc-section pc-start">
					<div>
						<h2 className="pc-headline">
							{__(
								'Failed payments are not tried again',
								'payment-comeback'
							)}
						</h2>
						<p className="pc-hint">
							{__(
								'Turn on retries, and your store tries each card again by itself.',
								'payment-comeback'
							)}
						</p>
					</div>
					<button
						type="button"
						className="pc-btn is-primary"
						disabled={retries.isPending}
						onClick={turnOn}
					>
						{__('Turn on retries', 'payment-comeback')}
					</button>
				</section>
			)}

			<div className="pc-card">
				{data.totals.length === 0 ? (
					<div className="pc-empty">
						<h2 className="pc-empty__title">
							{data.is_reading
								? __(
										'Reading your last 90 days…',
										'payment-comeback'
									)
								: __(
										'No failed payments in the last 90 days',
										'payment-comeback'
									)}
						</h2>
						{!data.is_reading && (
							<p>
								{__(
									'If a renewal payment fails, you see it here.',
									'payment-comeback'
								)}
							</p>
						)}
					</div>
				) : (
					data.totals.map((total) => (
						<MoneyBand
							key={total.currency}
							total={total}
							days={data.days}
						/>
					))
				)}
				{data.totals.length > 0 && data.complete_since !== '' && (
					<p className="pc-card__foot">
						{sprintf(
							/* translators: %s: date. */
							__(
								'Complete since %s. Payments won back earlier can be missing.',
								'payment-comeback'
							),
							formatDay(data.complete_since.slice(0, 10))
						)}
					</p>
				)}
			</div>

			<OverviewExtra />

			{data.latest.length > 0 && (
				<section className="pc-card">
					<div className="pc-card__head">
						<h2 className="pc-card__title">
							{__('Latest failed payments', 'payment-comeback')}
						</h2>
						<AdminLink to="/payments" className="pc-link">
							{__('See all', 'payment-comeback')}
						</AdminLink>
					</div>
					<div className="pc-table-wrap">
						<table className="pc-table is-stacked">
							<FailureHead />
							<tbody>
								<FailureRows items={data.latest} />
							</tbody>
						</table>
					</div>
				</section>
			)}
		</>
	);
};
