import { __, sprintf } from '@wordpress/i18n';

export const PER_PAGE = 20;

export const Pagination = ({
	page,
	total,
	onPage,
}: {
	page: number;
	total: number;
	onPage: (next: number) => void;
}) => {
	const pages = Math.max(1, Math.ceil(total / PER_PAGE));

	if (pages === 1) {
		return null;
	}

	return (
		<nav
			className="pc-pagination"
			aria-label={__('Pages', 'payment-comeback')}
		>
			<button
				type="button"
				className="pc-btn is-ghost is-sm"
				disabled={page <= 1}
				onClick={() => {
					onPage(page - 1);
				}}
			>
				{__('Previous', 'payment-comeback')}
			</button>
			<span className="pc-nowrap">
				{sprintf(
					/* translators: 1: current page, 2: number of pages. */
					__('%1$d of %2$d', 'payment-comeback'),
					page,
					pages
				)}
			</span>
			<button
				type="button"
				className="pc-btn is-ghost is-sm"
				disabled={page >= pages}
				onClick={() => {
					onPage(page + 1);
				}}
			>
				{__('Next', 'payment-comeback')}
			</button>
		</nav>
	);
};
