declare global {
	interface RenewSteadyBootData {
		apiUrl: string;
		nonce: string;
		initialRoute?: string;
		subscriptions?: 'ready' | 'missing' | 'old';
		pages?: Record<string, { url: string; title: string }>;
		timezone?: string;
		currency: {
			code: string;
			symbol: string;
			position: 'left' | 'right' | 'left_space' | 'right_space';
			decimalSeparator: string;
			thousandSeparator: string;
			decimals: number;
		};
	}

	interface Window {
		RenewSteady?: RenewSteadyBootData;
		jQuery?: (target: Document) => { trigger: (event: string) => void };
	}
}

export {};
