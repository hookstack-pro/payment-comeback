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
		__('Try %d', 'renewsteady'),
		index + 1
	);

	return (
		<li className="rs-wait">
			<span className="rs-wait__name">{name}</span>
			<input
				type="number"
				className="rs-input is-number"
				min={1}
				value={hours / unit}
				aria-label={sprintf(
					/* translators: %s: name of the try, for example "Try 2". */
					__('%s: how long to wait', 'renewsteady'),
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
				className="rs-input"
				value={unit}
				aria-label={sprintf(
					/* translators: %s: name of the try, for example "Try 2". */
					__('%s: hours or days', 'renewsteady'),
					name
				)}
				onChange={(event) => {
					onChange((hours / unit) * Number(event.target.value));
				}}
			>
				<option value={1}>{__('hours later', 'renewsteady')}</option>
				<option value={DAY}>{__('days later', 'renewsteady')}</option>
			</select>
			{onRemove && (
				<button type="button" className="rs-link" onClick={onRemove}>
					{__('Remove', 'renewsteady')}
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
	<div className="rs-own">
		<ol className="rs-own__list">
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
				className="rs-btn is-ghost is-sm"
				onClick={() => {
					onChange([...waits, waits[waits.length - 1] ?? DAY]);
				}}
			>
				{__('Add a try', 'renewsteady')}
			</button>
		)}
		<p className="rs-hint">
			{sprintf(
				/* translators: 1: most tries, 2: shortest wait in hours, 3: longest wait in days, 4: days for all tries together. */
				__(
					'Up to %1$d tries, %2$d hours to %3$d days apart, %4$d days in all. More can upset the banks.',
					'renewsteady'
				),
				limits.tries,
				limits.min_hours,
				limits.max_hours / DAY,
				limits.in_all / DAY
			)}
		</p>
	</div>
);
