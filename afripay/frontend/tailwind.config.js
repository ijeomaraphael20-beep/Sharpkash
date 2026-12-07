/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          primary: '#1F2D21',
          secondary: '#344B37',
          accent: '#8FA882',
          'accent-light': '#B5C8AA',
          'accent-dark': '#6D8961',
          light: '#F6F4EC',
          surface: '#FAF8F2',
          border: '#E2DED0',
          text: '#1F2D21',
        },
        navy: {
          50: '#F6F4EC',
          100: '#EBE7DA',
          500: '#344B37',
          600: '#2A3D2C',
          700: '#243526',
          800: '#1F2D21',
          900: '#162118',
        },
        emerald: {
          50: '#F2F6EF',
          100: '#E3ECDE',
          200: '#C8D9BF',
          300: '#A9C19E',
          400: '#8FA882',
          500: '#77936B',
          600: '#5E7A53',
          700: '#48603F',
          800: '#34482E',
          900: '#1F2D21',
        },
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        'card': '0 4px 12px -2px rgba(31, 45, 33, 0.06), 0 2px 6px -1px rgba(31, 45, 33, 0.04)',
        'card-hover': '0 12px 24px -6px rgba(31, 45, 33, 0.10), 0 4px 8px -2px rgba(31, 45, 33, 0.05)',
        'glow': '0 0 20px rgba(143, 168, 130, 0.35)',
      },
      backgroundImage: {
        'gradient-brand': 'linear-gradient(135deg, #94AD87 0%, #86A079 55%, #759068 100%)',
        'gradient-accent': 'linear-gradient(135deg, #8FA882 0%, #B5C8AA 100%)',
      },
      animation: {
        'fade-in': 'fadeIn 0.5s ease-in-out',
        'slide-up': 'slideUp 0.5s ease-out',
        'pulse-glow': 'pulseGlow 2s ease-in-out infinite',
      },
      keyframes: {
        fadeIn: {
          '0%': { opacity: '0' },
          '100%': { opacity: '1' },
        },
        slideUp: {
          '0%': { transform: 'translateY(20px)', opacity: '0' },
          '100%': { transform: 'translateY(0)', opacity: '1' },
        },
        pulseGlow: {
          '0%, 100%': { boxShadow: '0 0 20px rgba(107, 144, 121, 0.3)' },
          '50%': { boxShadow: '0 0 40px rgba(107, 144, 121, 0.55)' },
        },
      },
    },
  },
  plugins: [],
}
