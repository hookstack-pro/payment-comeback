import { fileURLToPath, URL } from 'node:url';
import react from '@vitejs/plugin-react';
import autoprefixer from 'autoprefixer';
import { defineConfig } from 'vite';

const resolvePath = (path) => fileURLToPath(new URL(path, import.meta.url));

export default defineConfig({
	root: resolvePath('./resources/js'),
	base: './',
	plugins: [
		react({
			babel: {
				shouldPrintComment: (comment) =>
					comment.includes('translators:'),
			},
		}),
	],
	css: { postcss: { plugins: [autoprefixer()] } },
	esbuild: {
		// Keep translator comments after minification so POT generation can audit the build.
		legalComments: 'inline',
		tsconfigRaw: {
			compilerOptions: {
				target: 'ES2020',
				useDefineForClassFields: true,
			},
		},
	},
	resolve: {
		alias: [
			{
				find: /^react\/jsx(?:-dev)?-runtime$/,
				replacement: resolvePath(
					'./resources/js/admin/compat/react-jsx-runtime.ts'
				),
			},
			{ find: '@', replacement: resolvePath('./resources/js/admin') },
		],
	},
	build: {
		outDir: resolvePath('./public/build'),
		emptyOutDir: true,
		manifest: true,
		minify: 'terser',
		terserOptions: {
			format: {
				comments: /translators:|@license|@preserve|^!/i,
			},
		},
		cssCodeSplit: false,
		rollupOptions: {
			external: [
				'@wordpress/i18n',
				'react',
				'react-dom',
				'react-dom/client',
			],
			input: {
				admin: resolvePath('./resources/js/admin/main.tsx'),
			},
			output: {
				format: 'iife',
				name: 'PaymentComebackAdmin',
				inlineDynamicImports: true,
				globals: {
					'@wordpress/i18n': 'wp.i18n',
					react: 'React',
					'react-dom': 'ReactDOM',
					'react-dom/client': 'ReactDOM',
				},
			},
		},
	},
});
