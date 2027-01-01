import { useEffect, useRef } from 'react';
import { Outlet, useLocation } from 'react-router-dom';
import { __ } from '@wordpress/i18n';
import { AdminLink } from './AdminLink';
import { NeedSubscriptions } from './NeedSubscriptions';
import { routes } from '../routes';

const navClass = ({ isActive }: { isActive: boolean }): string =>
	isActive ? 'rs-nav__link is-active' : 'rs-nav__link';

// WordPress sizes its sticky admin menu from a page height it measures only on load
// and resize, so re-pin it whenever the app's own height changes.
const useRepinAdminMenu = () => {
	const ref = useRef<HTMLDivElement>(null);

	useEffect(() => {
		const node = ref.current;

		if (!node || !window.jQuery || !('ResizeObserver' in window)) {
			return;
		}

		let frame = 0;
		const observer = new ResizeObserver(() => {
			window.cancelAnimationFrame(frame);
			frame = window.requestAnimationFrame(() => {
				window.jQuery?.(document).trigger('wp-pin-menu');
			});
		});

		observer.observe(node);

		return () => {
			observer.disconnect();
			window.cancelAnimationFrame(frame);
		};
	}, []);

	return ref;
};

const useActiveNavInView = (pathname: string) => {
	const ref = useRef<HTMLElement>(null);

	useEffect(() => {
		const nav = ref.current;
		const active = nav?.querySelector<HTMLElement>('.is-active');

		if (!nav || !active || nav.scrollWidth <= nav.clientWidth) {
			return;
		}

		active.scrollIntoView({ block: 'nearest', inline: 'nearest' });
	}, [pathname]);

	return ref;
};

export const Layout = () => {
	const { pathname } = useLocation();
	const appRef = useRepinAdminMenu();
	const navRef = useActiveNavInView(pathname);
	const subscriptions = window.RenewSteady?.subscriptions ?? 'ready';
	const worksAlone =
		routes.find((route) => route.path === pathname)?.worksAlone === true;

	return (
		<div ref={appRef} className="rs-app">
			<h1 className="rs-header__title">
				{__('RenewSteady', 'renewsteady')}
			</h1>

			<div className="rs-shell">
				<nav
					ref={navRef}
					className="rs-nav"
					aria-label={__('RenewSteady', 'renewsteady')}
				>
					<ul className="rs-nav__list">
						{routes.map((route) => (
							<li key={route.path}>
								<AdminLink
									to={route.path}
									end={route.path === '/'}
									className={navClass}
								>
									{route.icon}
									{route.label}
								</AdminLink>
							</li>
						))}
					</ul>
				</nav>

				<main className="rs-page">
					{subscriptions === 'ready' || worksAlone ? (
						<Outlet />
					) : (
						<NeedSubscriptions isOld={subscriptions === 'old'} />
					)}
				</main>
			</div>
		</div>
	);
};
