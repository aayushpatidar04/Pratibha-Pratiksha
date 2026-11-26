import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.{vue,js,ts,jsx,tsx,blade.php}',
        './storage/framework/views/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                // Claymorphism base colors
                clay: {
                    50: '#f8fafc',
                    100: '#f1f5f9',
                    200: '#e2e8f0',
                    300: '#cbd5e1',
                    400: '#94a3b8',
                    500: '#64748b',
                    600: '#475569',
                    700: '#334155',
                    800: '#1e293b',
                    900: '#0f172a',
                },
                // Logo colors
                brand: {
                    blue: {
                        50: '#eef2ff',
                        100: '#e0e7ff',
                        200: '#c7d2fe',
                        300: '#a5b4fc',
                        400: '#818cf8',
                        500: '#6366f1',
                        600: '#4f46e5',
                        700: '#4338ca',
                        800: '#3730a3',
                        900: '#002375', // Logo dark blue
                        950: '#00184d',
                    },
                    green: {
                        50: '#f0fdf4',
                        100: '#dcfce7',
                        200: '#bbf7d0',
                        300: '#86efac',
                        400: '#4ade80',
                        500: '#22c55e',
                        600: '#16a34a',
                        700: '#15803d',
                        800: '#166534',
                        900: '#045B29', // Logo dark green
                        950: '#033d1c',
                    },
                },
                // Semantic colors for status
                status: {
                    success: '#045B29',
                    warning: '#f59e0b',
                    danger: '#dc2626',
                    info: '#002375',
                },
            },
            fontFamily: {
                sans: ['Instrument Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            boxShadow: {
                // Claymorphism shadows - raised (convex)
                'clay-raised': '8px 8px 16px #cbd5e1, -8px -8px 16px #ffffff',
                'clay-raised-sm': '4px 4px 8px #cbd5e1, -4px -4px 8px #ffffff',
                'clay-raised-lg': '12px 12px 24px #cbd5e1, -12px -12px 24px #ffffff',
                'clay-raised-xl': '20px 20px 40px #cbd5e1, -20px -20px 40px #ffffff',

                // Claymorphism shadows - pressed (concave)
                'clay-pressed': 'inset 8px 8px 16px #cbd5e1, inset -8px -8px 16px #ffffff',
                'clay-pressed-sm': 'inset 4px 4px 8px #cbd5e1, inset -4px -4px 8px #ffffff',
                'clay-pressed-lg': 'inset 12px 12px 24px #cbd5e1, inset -12px -12px 24px #ffffff',

                // Claymorphism shadows with brand colors
                'clay-brand-blue': '8px 8px 16px rgba(0, 35, 117, 0.15), -8px -8px 16px #ffffff',
                'clay-brand-green': '8px 8px 16px rgba(4, 91, 41, 0.15), -8px -8px 16px #ffffff',
                'clay-brand-blue-pressed': 'inset 8px 8px 16px rgba(0, 35, 117, 0.15), inset -8px -8px 16px #ffffff',
                'clay-brand-green-pressed': 'inset 8px 8px 16px rgba(4, 91, 41, 0.15), inset -8px -8px 16px #ffffff',
            },
            backgroundImage: {
                // Border gradients using brand colors
                'gradient-border-blue': 'linear-gradient(135deg, #002375, #4338ca)',
                'gradient-border-green': 'linear-gradient(135deg, #045B29, #16a34a)',
                'gradient-border-brand': 'linear-gradient(135deg, #002375, #045B29)',
                'gradient-border-brand-reverse': 'linear-gradient(315deg, #002375, #045B29)',
                // Subtle clay backgrounds
                'clay-subtle': 'linear-gradient(145deg, #f1f5f9, #ffffff)',
                'clay-subtle-reverse': 'linear-gradient(325deg, #f1f5f9, #ffffff)',
            },
            borderRadius: {
                'clay': '1rem',      // 16px
                'clay-sm': '0.75rem', // 12px
                'clay-lg': '1.5rem',  // 24px
                'clay-xl': '2rem',    // 32px
                'clay-2xl': '3rem',   // 48px
            },
            transitionTimingFunction: {
                'clay': 'cubic-bezier(0.4, 0, 0.2, 1)',
            },
        },
    },
    plugins: [forms],
};