/** Konfigurasi Tailwind v3 (dipindah dari design-head; build lokal, bukan CDN). */
module.exports = Object.assign({
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js'],
}, {
        darkMode: 'class',
        theme: {
            extend: {
                fontFamily: {
                    sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    display: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                },
                borderRadius: {
                    xl: '1rem',
                    '2xl': '1.375rem',
                    '3xl': '1.75rem',
                },
                boxShadow: {
                    card: '0 1px 2px rgba(15,27,51,0.04), 0 8px 24px -12px rgba(15,27,51,0.14)',
                    'card-hover': '0 12px 28px -12px rgba(31,74,168,0.28)',
                },
                colors: {
                    // 'gold' dipertahankan sebagai nama kelas lama; nilainya kini biru aksen
                    gold: {
                        200: '#c9daf7',
                        300: '#9dbbee',
                        400: '#76a0e8',
                        500: '#3b72cf',
                        600: '#2f5fb3',
                        700: '#1f4aa8',
                    },
                    ink: {
                        700: '#1f4aa8',
                        800: '#1a3b86',
                        900: '#16316e',
                        950: '#0b1530',
                    },
                    blue: {
                        50: '#f1f5fd',
                        100: '#e4ecfa',
                        200: '#c9daf7',
                        300: '#9dbbee',
                        400: '#6a97e6',
                        500: '#3b72cf',
                        600: '#2f5fb3',
                        700: '#1f4aa8',
                        800: '#1a3b86',
                        900: '#16316e',
                        950: '#0b1530',
                    },
                    purple: {
                        50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe', 300: '#a5b4fc', 400: '#7f95f0',
                        500: '#5b73d9', 600: '#3f58c4', 700: '#2f48a8', 800: '#263b87', 900: '#1e2f6b', 950: '#121c45',
                    },
                    rose: {
                        50: '#fdeeee',
                        100: '#fde8e8',
                        200: '#fbcaca',
                        300: '#f7a1a1',
                        400: '#f26b6b',
                        500: '#e5383b',
                        600: '#dc2626',
                        700: '#c81e1e',
                        800: '#a21a1a',
                        900: '#7f1d1d',
                    },
                    slate: {
                        50: '#edf1f7',
                        100: '#e4e9f2',
                        200: '#e1e7f0',
                        300: '#c7d0de',
                        400: '#93a3bf',
                        500: '#6b7a94',
                        600: '#5a6a85',
                        700: '#3d4a62',
                        800: '#1b2740',
                        900: '#111b2f',
                        950: '#080e1b',
                    },
                },
            }
        }
    });
