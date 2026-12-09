// Konfigurasi Tailwind v3 (SAMA dengan versi CDN yang dipakai sebelumnya) untuk membuat public/css/tw.css.
module.exports = {
  content: [
    './resources/views/**/*.blade.php',
    '!./resources/views/welcome.blade.php',
    './app/**/*.php',
    './public/js/**/*.js',
  ],
  safelist: [
    { pattern: /^(bg|text|border)-(red|green|yellow|blue|orange|amber|emerald|gray|sky|purple|stone)-(50|100|200|300|600|700|800|900)$/ },
  ],
  theme: {
    extend: {
      fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
      colors: { espresso: '#4B2E20', deep: '#2A1810', cream: '#F5EBDD', caramel: '#C68E3F', warm: '#FFFBF5' },
    },
  },
  plugins: [],
};
