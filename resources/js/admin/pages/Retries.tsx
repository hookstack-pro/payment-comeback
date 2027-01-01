import { useState } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import { FeedbackNotice, useFeedback } from '../components/FeedbackNotice';
import { LoadError } from '../components/LoadError';
import { OwnSchedule } from '../components/OwnSchedule';
import { RetriesExtra } from '../components/RetriesExtra';
import { Switch } from '../components/Switch';
import { useRetries, useUpdateRetries } from '../hooks/useApi';
import { messageOf } from '../lib/errors';
import type { RetryPlan } from '../types/api';

const OWN = 'own';
const DAY = 24;

const sum = (waits: number[]): number =>
	waits.reduce((all, hours) => all + hours, 0);

const presetName = (key: string): string => {
	switch (key) {
		case 'quick':
			return __('Short', 'payment-comeback');
		case 'long':
			return __('Long', 'payment-comeback');
		default:
			return __('Normal', 'payment-comeback');
	}
};

const summary = (waits: number[]): string => {
	const days = Math.round((sum(waits) / DAY) * 10) / 10;

	return sprintf(
		/* translators: 1: number of tries, for example "6 tries", 2: number of days, for example "14 days". */
		__('%1$s in %2$s', 'payment-comeback'),
		sprintf(
			/* translators: %d: number of tries. */
			_n('%d try', '%d tries', waits.length, 'payment-comeback'),
			waits.length
		),
		sprintf(
			/* translators: %s: number of days. */
			_n('%s day', '%s days', days, 'payment-comeback'),
			String(days)
		)
	);
};

const TryLine = ({ waits, scale }: { waits: number[]; scale: number }) => (
	<span className="pc-line" aria-hidden="true">
		{waits.map((_hours, index) => (
			<span
				key={index}
				className="pc-line__dot"
				style={{
					insetInlineStart: `${
						(sum(waits.slice(0, index + 1)) / scale) * 100
					}%`,
				}}
			/>
		))}
	</span>
);

const Plan = ({ plan }: { plan: RetryPlan }) => {
	const save = useUpdateRetries();
	const [feedback, setFeedback] = useFeedback();
	const [preset, setPreset] = useState(plan.preset);
	const [waits, setWaits] = useState(plan.waits);
	const isOwn = preset === OWN;
	const isChanged =
		preset !== plan.preset || (isOwn && waits.join() !== plan.waits.join());

	const send = (
		change: Parameters<typeof save.mutate>[0],
		message: string
	) => {
		save.mutate(change, {
			onSuccess: () => {
				setFeedback({ type: 'success', message });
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
						{__('Try failed payments again', 'payment-comeback')}
					</h2>
					<Switch
						label={__(
							'Try failed payments again',
							'payment-comeback'
						)}
						checked={plan.enabled}
						disabled={save.isPending}
						onChange={(enabled) => {
							send(
								{ enabled },
								enabled
									? __('Retries are on.', 'payment-comeback')
									: __('Retries are off.', 'payment-comeback')
							);
						}}
					/>
				</div>

				{plan.enabled && (
					<form
						className="pc-section"
						onSubmit={(event) => {
							event.preventDefault();
							send(
								isOwn ? { preset, waits } : { preset },
								__('Saved.', 'payment-comeback')
							);
						}}
					>
						<fieldset className="pc-choices">
							<legend className="pc-field__label">
								{__(
									'How long to keep trying',
									'payment-comeback'
								)}
							</legend>
							{plan.presets.map((option) => (
								<label
									key={option.key}
									className="pc-choice"
									htmlFor={`pc-preset-${option.key}`}
								>
									<input
										id={`pc-preset-${option.key}`}
										type="radio"
										name="pc-preset"
										checked={preset === option.key}
										onChange={() => {
											setPreset(option.key);
											setWaits(option.waits);
										}}
									/>
									<span className="pc-choice__name">
										{presetName(option.key)}
										{option.key === plan.recommended && (
											<span className="pc-muted">
												{__(
													'Recommended',
													'payment-comeback'
												)}
											</span>
										)}
									</span>
									<span className="pc-choice__text">
										{summary(option.waits)}
									</span>
									<TryLine
										waits={option.waits}
										scale={plan.limits.in_all}
									/>
								</label>
							))}
						</fieldset>

						{isOwn ? (
							<OwnSchedule
								waits={waits}
								limits={plan.limits}
								onChange={setWaits}
							/>
						) : (
							<button
								type="button"
								className="pc-link pc-advanced"
								onClick={() => {
									setPreset(OWN);
								}}
							>
								{__(
									'Advanced: set each try yourself',
									'payment-comeback'
								)}
							</button>
						)}

						{plan.without.length > 0 && (
							<p className="pc-hint">
								{sprintf(
									/* translators: %s: names of payment methods, for example "PayPal Standard, Check payments". */
									__(
										'Not possible for payments with: %s',
										'payment-comeback'
									),
									plan.without.join(', ')
								)}
							</p>
						)}

						<div className="pc-actions">
							<button
								type="submit"
								className="pc-btn is-primary"
								disabled={!isChanged || save.isPending}
							>
								{__('Save', 'payment-comeback')}
							</button>
							<span className="pc-hint">
								{__(
									'Used for payments that fail from now on.',
									'payment-comeback'
								)}
							</span>
						</div>
					</form>
				)}
			</section>

			{plan.enabled && <RetriesExtra />}
		</>
	);
};

export const Retries = () => {
	const { data, isPending, isError, refetch } = useRetries();

	if (isError) {
		return <LoadError onRetry={() => void refetch()} />;
	}

	if (isPending) {
		return (
			<div className="pc-card pc-section" aria-hidden="true">
				<div className="pc-skeleton is-title" />
			</div>
		);
	}

	return <Plan plan={data} />;
};
