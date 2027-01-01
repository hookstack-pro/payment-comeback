import {
	keepPreviousData,
	useMutation,
	useQuery,
	useQueryClient,
} from '@tanstack/react-query';
import {
	clearLogs,
	fetchFailures,
	fetchLogs,
	fetchOverview,
	fetchRetries,
	fetchSettings,
	updateRetries,
	updateSettings,
} from '../api/endpoints';

const READING_POLL = 3000;

export const useOverview = () =>
	useQuery({
		queryKey: ['overview'],
		queryFn: fetchOverview,
		refetchInterval: ({ state }) =>
			state.data?.is_reading ? READING_POLL : false,
	});

export const useFailures = (status: string, page: number, perPage: number) =>
	useQuery({
		queryKey: ['failures', status, page, perPage],
		queryFn: () => fetchFailures(status, page, perPage),
		placeholderData: keepPreviousData,
	});

export const useRetries = () =>
	useQuery({ queryKey: ['retries'], queryFn: fetchRetries });

export const useUpdateRetries = () => {
	const queryClient = useQueryClient();

	return useMutation({
		mutationFn: updateRetries,
		onSuccess: (data) => {
			queryClient.setQueryData(['retries'], data);
			void queryClient.invalidateQueries({ queryKey: ['overview'] });
			void queryClient.invalidateQueries({ queryKey: ['logs'] });
		},
	});
};

export const useLogs = (page: number, perPage: number) =>
	useQuery({
		queryKey: ['logs', page, perPage],
		queryFn: () => fetchLogs(page, perPage),
		placeholderData: keepPreviousData,
	});

export const useClearLog = () => {
	const queryClient = useQueryClient();

	return useMutation({
		mutationFn: clearLogs,
		onSuccess: () => queryClient.invalidateQueries({ queryKey: ['logs'] }),
	});
};

export const useSettings = () =>
	useQuery({ queryKey: ['settings'], queryFn: fetchSettings });

export const useUpdateSettings = () => {
	const queryClient = useQueryClient();

	return useMutation({
		mutationFn: updateSettings,
		onSuccess: (data) => {
			queryClient.setQueryData(['settings'], data);
		},
	});
};
