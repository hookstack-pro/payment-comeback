import { __, sprintf } from '@wordpress/i18n';
import type { RetryPlan } from '../types/api';

const DAY = 24;

const isDays = (hours: number): boolean => hours >= DAY && hours % DAY === 0;

const Wait = ({
	index,
	hours,
	onChange,
	onRemove,
}: {
	index: number;
	hours: number;
	onChange: (hours: number) => void;
	onRemove: (() => void) | null;
}) => {
	const unit = isDays(hours) ? DAY : 1;
	const name = sprintf(
		/* translators: %d: number of the try. */
		__('Try %d', 'payment-comeback'),
		index + 1
	);

	return (
		<li className="pc-wait">
			<span className="pc-wait__name">{name}</span>
			<input
				type="number"
				className="pc-input is-number"
				min={1}
				value={hours / unit}
				aria-label={sprintf(
					/* translators: %s: name of the try, for example "Try 2". */
					__('%s: how long to wait', 'payment-comeback'),
					name
				)}
				onChange={(event) => {
					onChange(
						Math.max(0, Math.round(Number(event.target.value))) *
							unit
					);
				}}
			/>
			<select
				className="pc-input"
				value={unit}
				aria-label={sprintf(
					/* translators: %s: name of the try, for example "Try 2". */
					__('%s: hours or days', 'payment-comeback'),
					name
				)}
				onChange={(event) => {
					onChange((hours / unit) * Number(event.target.value));
				}}
			>
				<option value={1}>
					{__('hours later', 'payment-comeback')}
				</option>
				<option value={DAY}>
					{__('days later', 'payment-comeback')}
				</option>
			</select>
			{onRemove && (
				<button type="button" className="pc-link" onClick={onRemove}>
					{__('Remove', 'payment-comeback')}
				</button>
			)}
		</li>
	);
};

export const OwnSchedule = ({
	waits,
	limits,
	onChange,
}: {
	waits: number[];
	limits: RetryPlan['limits'];
	onChange: (waits: number[]) => void;
}) => (
	<div className="pc-own">
		<ol className="pc-own__list">
			{waits.map((hours, index) => (
				<Wait
					key={index}
					index={index}
					hours={hours}
					onChange={(next) => {
						onChange(
							waits.map((old, place) =>
								place === index ? next : old
							)
						);
					}}
					onRemove={
						waits.length > 1
							? () => {
									onChange(
										waits.filter(
											(_hours, place) => place !== index
										)
									);
								}
							: null
					}
				/>
			))}
		</ol>
		{waits.length < limits.tries && (
			<button
				type="button"
				className="pc-btn is-ghost is-sm"
				onClick={() => {
					onChange([...waits, waits[waits.length - 1] ?? DAY]);
				}}
			>
				{__('Add a try', 'payment-comeback')}
			</button>
		)}
		<p className="pc-hint">
			{sprintf(
				/* translators: 1: most tries, 2: shortest wait in hours, 3: longest wait in days, 4: days for all tries together. */
				__(
					'Up to %1$d tries, %2$d hours to %3$d days apart, %4$d days in all. More can upset the banks.',
					'payment-comeback'
				),
				limits.tries,
				limits.min_hours,
				limits.max_hours / DAY,
				limits.in_all / DAY
			)}
		</p>
	</div>
);
