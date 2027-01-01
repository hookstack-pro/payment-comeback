import { useId } from 'react';

export const Switch = ({
	checked,
	disabled = false,
	label,
	onChange,
}: {
	checked: boolean;
	disabled?: boolean;
	label: string;
	onChange: (next: boolean) => void;
}) => {
	const id = useId();

	return (
		<label className="rs-switch" htmlFor={id}>
			<input
				id={id}
				type="checkbox"
				role="switch"
				aria-label={label}
				checked={checked}
				disabled={disabled}
				onChange={(event) => {
					onChange(event.target.checked);
				}}
			/>
			<span className="rs-switch__track">
				<span className="rs-switch__thumb" />
			</span>
		</label>
	);
};
