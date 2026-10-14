/**
 * Tailwind CSS configuration for the erfansanat-pro classic theme.
 *
 * Design language: luxury industrial / corporate lighting — B2B catalogue
 * precision (dense specs, clean grids, technical typography) combined with
 * B2C showroom warmth (deep graphite, warm amber accent, generous whitespace).
 *
 * @package ErfanSanatPro
 */

/** @type {import('tailwindcss').Config} */
module.exports = {
	content: [
		'./*.php',
		'./inc/**/*.php',
		'./template-parts/**/*.php',
		'./woocommerce/**/*.php',
		'./assets/js/**/*.js',
		'!./node_modules/**',
	],
	theme: {
		container: {
			center: true,
			padding: {
				DEFAULT: '1rem',
				sm: '1.25rem',
				lg: '2rem',
				xl: '2.5rem',
			},
		},
		extend: {
			colors: {
				// Core industrial neutrals.
				graphite: {
					50: '#f6f7f8',
					100: '#eceef1',
					200: '#d5dae0',
					300: '#b0bac5',
					400: '#8494a5',
					500: '#647689',
					600: '#4f5f70',
					700: '#414d5b',
					800: '#38424d',
					900: '#1f262e',
					950: '#12171c',
				},
				// Signature lighting accent (warm amber / brass).
				brass: {
					50: '#fdf8ed',
					100: '#f9edcc',
					200: '#f2d894',
					300: '#eabe5c',
					400: '#e3a634',
					500: '#d78a1c',
					600: '#bd6a15',
					700: '#9d4d15',
					800: '#803d18',
					900: '#6a3317',
					950: '#3d1a08',
				},
				// Corporate trust blue, used for B2B technical UI.
				steel: {
					50: '#eff6fb',
					100: '#dcebf5',
					200: '#c2dcee',
					300: '#99c5e2',
					400: '#68a6d2',
					500: '#4688bd',
					600: '#346da0',
					700: '#2c5882',
					800: '#294b6c',
					900: '#26405b',
					950: '#19293c',
				},
			},
			fontFamily: {
				sans: [
					'Vazirmatn',
					'IRANSansX',
					'IRANSans',
					'Vazir',
					'Segoe UI',
					'Tahoma',
					'system-ui',
					'sans-serif',
				],
				display: [
					'Vazirmatn',
					'IRANSansX',
					'IRANSans',
					'Vazir',
					'Segoe UI',
					'Tahoma',
					'system-ui',
					'sans-serif',
				],
				mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace'],
			},
			fontSize: {
				'2xs': ['0.6875rem', { lineHeight: '1.1rem' }],
			},
			spacing: {
				18: '4.5rem',
				22: '5.5rem',
				30: '7.5rem',
			},
			borderRadius: {
				card: '1rem',
				pill: '9999px',
			},
			boxShadow: {
				card: '0 1px 2px rgba(18, 23, 28, 0.04), 0 12px 32px -18px rgba(18, 23, 28, 0.35)',
				'card-hover': '0 2px 4px rgba(18, 23, 28, 0.06), 0 24px 48px -24px rgba(18, 23, 28, 0.45)',
				header: '0 1px 0 rgba(18, 23, 28, 0.06), 0 12px 28px -24px rgba(18, 23, 28, 0.4)',
			},
			maxWidth: {
				prose: '70ch',
			},
			keyframes: {
				'es-fade-up': {
					'0%': { opacity: '0', transform: 'translateY(12px)' },
					'100%': { opacity: '1', transform: 'translateY(0)' },
				},
				'es-fade-in': {
					'0%': { opacity: '0' },
					'100%': { opacity: '1' },
				},
			},
			animation: {
				'es-fade-up': 'es-fade-up 0.5s ease-out both',
				'es-fade-in': 'es-fade-in 0.4s ease-out both',
			},
			transitionTimingFunction: {
				'luxury': 'cubic-bezier(0.22, 0.61, 0.36, 1)',
			},
		},
	},
	corePlugins: {
		// RTL-first build: logical properties are used everywhere, so the
		// left/right float helpers stay disabled to prevent accidental LTR code.
		float: false,
	},
	plugins: [],
};
