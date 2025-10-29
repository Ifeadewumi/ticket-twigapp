// tailwind.config.js
module.exports = {
  content: ["./public/**/*.html", "./src/**/*.{js,jsx,ts,tsx,twig}"],
  theme: {
    extend: {
      maxWidth: {
        '8xl': '1440px',
      }
    },
  },
  plugins: [],
};
