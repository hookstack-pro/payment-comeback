export interface Settings {
	log_days: number;
}

export interface LogEntry {
	id: number;
	created_at: string;
	level: string;
	event: string;
	message: string;
	order_id: number;
}

export interface LogList {
	items: LogEntry[];
	total: number;
	page: number;
	per_page: number;
}

export type FailureStatus = 'open' | 'won_back' | 'lost';

export interface Failure {
	order_id: number;
	order_number: string;
	order_url: string;
	customer: string;
	amount: number;
	refunded: number;
	currency: string;
	reason: string;
	status: FailureStatus;
	source: string;
	failed_at: string;
	next_try: string;
}

export interface FailureList {
	items: Failure[];
	total: number;
	page: number;
	per_page: number;
}

export interface MoneyTotal {
	currency: string;
	failed: number;
	won_back: number;
	open: number;
	lost: number;
	refunded: number;
	count: number;
	won_back_count: number;
	open_count: number;
	lost_count: number;
}

export interface OverviewData {
	days: number;
	retries_on: boolean;
	is_copy: boolean;
	totals: MoneyTotal[];
	latest: Failure[];
	is_reading: boolean;
	complete_since: string;
}

export interface RetryPlan {
	without: string[];
	enabled: boolean;
	preset: string;
	waits: number[];
	presets: Array<{ key: string; waits: number[] }>;
	recommended: string;
	limits: {
		tries: number;
		min_hours: number;
		max_hours: number;
		in_all: number;
	};
}

export interface RetryChange {
	enabled?: boolean;
	preset?: string;
	waits?: number[];
}
