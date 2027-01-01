const paths = {
	overview: 'M3 13.5V9m3.33 4.5V6m3.34 7.5V8.5M13 13.5V3.5',
	payments:
		'M2.5 4h11a1 1 0 0 1 1 1v6.5a1 1 0 0 1-1 1h-11a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Zm-1 3h13M4 10h2.5',
	retries:
		'M13 5.5A5.5 5.5 0 0 0 3 6m0 4.5a5.5 5.5 0 0 0 10-.5M13 2.5v3h-3M3 13.5v-3h3',
	activity: 'M6 4h7.5M6 8h7.5M6 12h7.5M2.5 4h.01M2.5 8h.01M2.5 12h.01',
};

export const NavIcon = ({ name }: { name: keyof typeof paths }) => (
	<svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
		<path
			d={paths[name]}
			stroke="currentColor"
			strokeWidth="1.4"
			strokeLinecap="round"
			strokeLinejoin="round"
		/>
	</svg>
);
