// Builds public/assets/app.css for the pages. After changing classes in a page, run: npm run css
export default {
    content: ['./resources/views/**/*.php', './app/**/*.php'],
    // Status badges put these names together while the page is drawn.
    safelist: [{ pattern: /^(bg|text)-(gray|red|yellow|green|blue|indigo|purple|orange)-(100|300|600|800|900)$/, variants: ['dark', 'hover'] }],
};
