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
			<div className="rs-card rs-section" aria-hidden="true">
				<div className="rs-skeleton is-title" />
				<div className="rs-skeleton is-band" />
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
						message: __('Retries are on.', 'renewsteady'),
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
				<div className="rs-notice is-warning">
					{__(
						'This is a copy of your store, so no card is charged here.',
						'renewsteady'
					)}
				</div>
			)}

			{!data.retries_on && (
				<section className="rs-card rs-section rs-start">
					<div>
						<h2 className="rs-headline">
							{__(
								'Failed payments are not tried again',
								'renewsteady'
							)}
						</h2>
						<p className="rs-hint">
							{__(
								'Turn on retries, and your store tries each card again by itself.',
								'renewsteady'
							)}
						</p>
					</div>
					<button
						type="button"
						className="rs-btn is-primary"
						disabled={retries.isPending}
						onClick={turnOn}
					>
						{__('Turn on retries', 'renewsteady')}
					</button>
				</section>
			)}

			<div className="rs-card">
				{data.totals.length === 0 ? (
					<div className="rs-empty">
						<h2 className="rs-empty__title">
							{data.is_reading
								? __(
										'Reading your last 90 days…',
										'renewsteady'
									)
								: __(
										'No failed payments in the last 90 days',
										'renewsteady'
									)}
						</h2>
						{!data.is_reading && (
							<p>
								{__(
									'If a renewal payment fails, you see it here.',
									'renewsteady'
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
					<p className="rs-card__foot">
						{sprintf(
							/* translators: %s: date. */
							__(
								'Complete since %s. Payments won back earlier can be missing.',
								'renewsteady'
							),
							formatDay(data.complete_since.slice(0, 10))
						)}
					</p>
				)}
			</div>

			<OverviewExtra />

			{data.latest.length > 0 && (
				<section className="rs-card">
					<div className="rs-card__head">
						<h2 className="rs-card__title">
							{__('Latest failed payments', 'renewsteady')}
						</h2>
						<AdminLink to="/payments" className="rs-link">
							{__('See all', 'renewsteady')}
						</AdminLink>
					</div>
					<div className="rs-table-wrap">
						<table className="rs-table is-stacked">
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
