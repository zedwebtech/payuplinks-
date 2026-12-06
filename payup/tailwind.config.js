/** Static Tailwind build for PAYUP LINKS: white, cool gray and rich navy. */
const navy = {
  50: '#f2f5fb', 100: '#e3e9f5', 200: '#c6d2ea', 300: '#9cb0d9', 400: '#5f7fc1',
  500: '#1e3a8a', 600: '#1a3278', 700: '#162a64', 800: '#12224f', 900: '#0e1a3d', 950: '#09112a',
};
module.exports = {
  content: [
    './router.php',
    './controllers/**/*.php',
    './views/**/*.php',
    './lib/**/*.php',
  ],
  safelist: [
    'bottom-[-18px]', 'left-0', 'left-[13px]', 'resize-y', 'ring-4', 'ring-white', 'top-7', 'w-px',
    'text-rose-600', 'text-amber-500', 'text-emerald-600', 'text-amber-400',
    { pattern: /^h-(6|8|10|12|14|16|20|24)$/ },
    { pattern: /^w-(6|8|10|12|14|16|20|24|auto)$/ },
  ],
  theme: {
    extend: {
      colors: {
        brand: navy,
        indigo: navy,
        sky: navy,
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        fun: ['Outfit', '"Plus Jakarta Sans"', 'sans-serif'],
        display: ['Outfit', '"Plus Jakarta Sans"', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
