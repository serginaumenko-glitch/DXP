/**
 * Tailwind v3 config, matching the prototype's compiled CSS.
 *
 * Colours are RGB triplets in CSS variables (src/css/tokens.css), so opacity
 * modifiers work (bg-primary/10) and the 5 palettes switch at runtime via
 * <html data-palette="...">.
 *
 * @type {import('tailwindcss').Config}
 */
const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

module.exports = {
  content: [
    './templates/**/*.twig',
    './components/**/*.{twig,yml,js}',
    './js/**/*.js',
    './*.theme',
    './*.php',
    '../../../modules/custom/**/*.{twig,php,module}',
  ],
  theme: {
    extend: {
      colors: {
        bg: token('bg'),
        surface: token('surface'),
        surface2: token('surface-2'),
        ink: token('ink'),
        muted: token('muted'),
        line: token('line'),
        primary: token('primary'),
        'primary-ink': token('primary-ink'),
        accent: token('accent'),
        'accent-ink': token('accent-ink'),
        'accent-on-hero': 'rgb(var(--accent-on-hero) / <alpha-value>)',
        hero: token('hero'),
        'hero-ink': token('hero-ink'),
        plate: token('photo-plate'),
      },
      fontFamily: {
        sans: ['Onest', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
        display: ['Geologica', 'Onest', 'system-ui', 'sans-serif'],
        mono: ['IBM Plex Mono', 'ui-monospace', 'Menlo', 'monospace'],
      },
      borderRadius: {
        card: 'var(--radius)',
      },
    },
  },
  plugins: [],
};
