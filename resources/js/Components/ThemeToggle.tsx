import React from 'react';

function getPref(): 'light' | 'dark' {
  try {
    const t = localStorage.getItem('theme');
    if (t === 'light' || t === 'dark') return t as 'light' | 'dark';
  } catch {}
  return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
    ? 'dark'
    : 'light';
}

export default function ThemeToggle() {
  const [theme, setTheme] = React.useState<'light' | 'dark'>(() => getPref());

  React.useEffect(() => {
    const root = document.documentElement;
    root.classList.toggle('dark', theme === 'dark');
    try { localStorage.setItem('theme', theme); } catch {}
  }, [theme]);

  return (
    <button
      type="button"
      aria-label="Toggle theme"
      onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
      className="inline-flex items-center rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-sm transition hover:bg-accent hover:text-accent-foreground"
    >
      {theme === 'dark' ? 'Dark' : 'Light'}
    </button>
  );
}

