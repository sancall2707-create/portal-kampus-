<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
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
    }
</script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
    :root { --grad-brand: linear-gradient(135deg, #16316e 0%, #1f4aa8 55%, #3b72cf 100%); }
    html { -webkit-text-size-adjust: 100%; }
    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        -webkit-font-smoothing: antialiased;
        -webkit-tap-highlight-color: transparent;
    }

    code, pre, kbd { font-family: 'JetBrains Mono', monospace; }
    .font-mono { font-family: 'Plus Jakarta Sans', sans-serif; font-variant-numeric: tabular-nums; letter-spacing: 0; }
    .fade-x { -webkit-mask-image: linear-gradient(to right, #000 calc(100% - 28px), transparent); mask-image: linear-gradient(to right, #000 calc(100% - 28px), transparent); }
    @media (min-width: 640px) { .fade-x { -webkit-mask-image: none; mask-image: none; } }

    .font-display {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 700;
        letter-spacing: -0.02em;
    }

    /* Gradasi merek: navy ke biru kerajaan, tanpa neon */
    .bg-brand { background-image: var(--grad-brand); color: #fff; }
    .shadow-brand { box-shadow: 0 18px 36px -18px rgba(22,49,110,0.55); }

    /* Label kategori */
    .label-caps {
        text-transform: uppercase;
        letter-spacing: 0.12em;
        font-size: 10.5px;
        font-weight: 700;
        color: #5a6a85;
    }
    .dark .label-caps { color: #93a3bf; }
    aside .label-caps, #navDrawer .label-caps { color: #93a3bf; }

    /* Kartu konten */
    .portal-card {
        border-radius: 1.375rem;
        border: 1px solid #e1e7f0;
        background-color: #ffffff;
        box-shadow: 0 1px 2px rgba(15,27,51,0.04), 0 8px 24px -12px rgba(15,27,51,0.14);
    }
    .dark .portal-card {
        border-color: rgba(255,255,255,0.07);
        background-color: #111b2f;
        box-shadow: 0 1px 0 rgba(255,255,255,0.03) inset, 0 10px 28px -14px rgba(0,0,0,0.6);
    }

    .feed-divide > * + * { border-top: 1px solid #e1e7f0; }
    .dark .feed-divide > * + * { border-top-color: rgba(255,255,255,0.07); }

    /* Input seragam, area sentuh nyaman */
    input[type=text], input[type=email], input[type=password], input[type=date], input[type=time],
    input[type=datetime-local], input[type=number], input[type=search], select, textarea {
        border-radius: 0.875rem;
    }

    button.rounded-xl, a.rounded-xl:not(.block) { border-radius: 999px; }
    div.rounded-xl, section.rounded-xl { border-radius: 1rem; }
    input.rounded-xl, select.rounded-xl, textarea.rounded-xl { border-radius: 0.875rem; }

    /* Area sentuh minimum 44px untuk tombol & tautan utama di layar kecil */
    @media (max-width: 1023px) {
        button, [role=button], .touch-44 { min-height: 40px; }
    }

    /* Animasi masuk halaman: blur-in halus */
    @keyframes pageIn { from { opacity: 0; filter: blur(6px); transform: translateY(6px); } to { opacity: 1; filter: blur(0); transform: none; } }
    main { animation: pageIn .4s cubic-bezier(.2,.7,.2,1); }
    @media (prefers-reduced-motion: reduce) { main { animation: none; } * { transition: none !important; } }

    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    .portal-scroll::-webkit-scrollbar { width: 8px; }
    .portal-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.18); border-radius: 99px; }

    /* Aman area (notch / home indicator) */
    .safe-bottom { padding-bottom: max(0.5rem, env(safe-area-inset-bottom)); }
</style>
<script>
    if (localStorage.theme === 'light' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: light)').matches)) {
        document.documentElement.classList.remove('dark');
    } else {
        document.documentElement.classList.add('dark');
    }
</script>
