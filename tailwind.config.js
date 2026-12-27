// Builds public/assets/app.css for the pages. After changing classes in a page, run: npm run css
const names = '(gray|red|yellow|green|blue|brand|indigo|purple|orange)';

export default {
    darkMode: 'class',
    content: ['./resources/views/**/*.php', './app/**/*.php'],
    // Status badges put these names together while the page is drawn.
    safelist: [{ pattern: new RegExp(`^(bg|text)-${names}-(100|300|600|800|900)$`), variants: ['dark', 'hover'] }],
    theme: {
        extend: {
            fontFamily: { sans: ['"Segoe UI"', 'system-ui', '-apple-system', 'Roboto', '"Helvetica Neue"', 'Arial', 'sans-serif'] },
            colors: {
                brand: { 50: '#fdf2f8', 100: '#fce7f3', 200: '#fbcfe8', 300: '#f9a8d4', 400: '#e879a9', 500: '#c0397a', 600: '#a21f63', 700: '#831850', 800: '#5f1239', 900: '#3d0c26', 950: '#24071a' },
                gold: { 300: '#fcd98a', 400: '#f8c14a', 500: '#e9a21b', 600: '#c47f0d' },
            },
        },
    },
};
