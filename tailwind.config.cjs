/**
 * Tailwind scans only theme templates and custom scripts; WordPress core and
 * third-party vendor directories are intentionally excluded.
 */
module.exports = {
  content: [
    './*.php',
    './inc/**/*.php',
    './woocommerce/**/*.php',
    './assets/js/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        es: {
          ink: '#101820',
          charcoal: '#17212b',
          muted: '#697681',
          paper: '#f8f8f6',
          line: '#dfe3e5',
          brass: '#b88336',
          'brass-light': '#d6b06d',
        },
      },
      fontFamily: {
        sans: ['Vazirmatn', 'Tahoma', 'Arial', 'sans-serif'],
      },
      boxShadow: {
        luxe: '0 24px 70px rgb(16 24 32 / 18%)',
        card: '0 18px 48px rgb(16 24 32 / 8%)',
      },
    },
  },
  plugins: [],
};
