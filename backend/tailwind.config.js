/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
  ],
  theme: {
    extend: {
      colors: {
        accent: {
          DEFAULT: '#e0813a',
          50:  '#fdf3ea',
          100: '#fbe4cc',
          500: '#e0813a',
          600: '#c96b28',
          700: '#a8551f',
        },
        note: {
          yellow: '#FFF9C4',
          green:  '#CCFF90',
          pink:   '#F48FB1',
          blue:   '#81D4FA',
          purple: '#CE93D8',
          white:  '#FFFFFF',
          grey:   '#CFD8DC',
        },
      },
      fontFamily: {
        sans:   ['Inter', 'sans-serif'],
        script: ['Caveat', 'cursive'],
      },
    },
  },
  plugins: [],
}