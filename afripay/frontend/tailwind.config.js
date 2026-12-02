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
          primary: '#1E3228',
          secondary: '#365445',
          accent: '#6B9079',
          'accent-light': '#97B8A3',
          'accent-dark': '#4E725C',
          light: '#F7F5EF',
          text: '#1F2D25',
        },
        navy: {
          50: '#F7F5EF',
          100: '#ECE8DD',
          500: '#365445',
          600: '#2B4437',
          700: '#23382D',
          800: '#1E3228',
          900: '#15241C',
        },
        emerald: {
          50: '#F2F6F3',
          100: '#DFEAE3',
          200: '#C2D8CA',
          300: '#9FC2AD',
          400: '#97B8A3',
          500: '#6B9079',
          600: '#4E725C',
          700: '#3A5846',
          800: '#2A4234',
          900: '#1E3228',
        },
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        'card': '0 4px 12px -2px rgba(30, 50, 40, 0.07), 0 2px 6px -1px rgba(30, 50, 40, 0.04)',
        'card-hover': '0 12px 20px -4px rgba(30, 50, 40, 0.10), 0 4px 8px -2px rgba(30, 50, 40, 0.05)',
        'glow': '0 0 20px rgba(107, 144, 121, 0.35)',
      },
      backgroundImage: {
        'gradient-brand': 'linear-gradient(135deg, #1E3228 0%, #365445 52%, #243A2F 100%)',
        'gradient-accent': 'linear-gradient(135deg, #6B9079 0%, #97B8A3 100%)',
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
