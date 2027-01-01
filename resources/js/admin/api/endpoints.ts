import { apiClient } from './client';
import type {
	FailureList,
	LogList,
	OverviewData,
	RetryChange,
	RetryPlan,
	Settings,
} from '../types/api';

export const fetchOverview = async (): Promise<OverviewData> => {
	const { data } = await apiClient.get<OverviewData>('overview');

	return data;
};

export const fetchFailures = async (
	status: string,
	page: number,
	perPage: number
): Promise<FailureList> => {
	const { data } = await apiClient.get<FailureList>('failures', {
		params: { status, page, per_page: perPage },
	});

	return data;
};

export const fetchRetries = async (): Promise<RetryPlan> => {
	const { data } = await apiClient.get<RetryPlan>('retries');

	return data;
};

export const updateRetries = async (
	payload: RetryChange
): Promise<RetryPlan> => {
	const { data } = await apiClient.put<RetryPlan>('retries', payload);

	return data;
};

export const fetchLogs = async (
	page: number,
	perPage: number
): Promise<LogList> => {
	const { data } = await apiClient.get<LogList>('logs', {
		params: { page, per_page: perPage },
	});

	return data;
};

export const clearLogs = async (): Promise<void> => {
	await apiClient.delete('logs');
};

export const fetchSettings = async (): Promise<Settings> => {
	const { data } = await apiClient.get<Settings>('settings');

	return data;
};

export const updateSettings = async (
	payload: Partial<Settings>
): Promise<Settings> => {
	const { data } = await apiClient.put<Settings>('settings', payload);

	return data;
};
