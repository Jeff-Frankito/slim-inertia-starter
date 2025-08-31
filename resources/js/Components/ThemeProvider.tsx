import React from 'react';

type Theme = 'light' | 'dark' | 'system';

function getSystem(): 'light' | 'dark' {
  return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

const ThemeContext = React.createContext<{
  theme: Theme;
  setTheme: (t: Theme) => void;
}>({ theme: 'system', setTheme: () => {} });

export default function ThemeProvider({
  children,
  storageKey = 'theme',
  defaultTheme = 'system',
}: {
  children: React.ReactNode;
  storageKey?: string;
  defaultTheme?: Theme;
}) {
  const [theme, setTheme] = React.useState<Theme>(() => {
    try {
      const t = localStorage.getItem(storageKey) as Theme | null;
      return t ?? defaultTheme;
    } catch {
      return defaultTheme;
    }
  });

  React.useEffect(() => {
    const root = document.documentElement;
    const resolved = theme === 'system' ? getSystem() : theme;
    root.classList.toggle('dark', resolved === 'dark');
    try { localStorage.setItem(storageKey, theme); } catch {}
  }, [theme, storageKey]);

  React.useEffect(() => {
    if (theme !== 'system') return;
    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    const handler = () => setTheme('system');
    mq.addEventListener?.('change', handler);
    return () => mq.removeEventListener?.('change', handler);
  }, [theme]);

  return (
    <ThemeContext.Provider value={{ theme, setTheme }}>
      {children}
    </ThemeContext.Provider>
  );
}

export function useTheme() {
  return React.useContext(ThemeContext);
}
