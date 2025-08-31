import React from 'react';
import { Head } from '@inertiajs/react';
import ThemeToggle from '@Components/ThemeToggle';

type Props = {
  title?: string;
  appName?: string;
  rightNav?: React.ReactNode;
  children: React.ReactNode;
};

export default function Layout({ title, appName = 'Inertia App', rightNav, children }: Props) {
  return (
    <div className="min-h-screen bg-background">
      <Head title={title ?? appName} />

      <header className="border-b border-border bg-background/60 backdrop-blur supports-[backdrop-filter]:bg-background/50">
        <div className="mx-auto max-w-6xl px-6 py-4 flex items-center justify-between">
          <div className="text-sm font-semibold text-foreground">{appName}</div>
          <nav className="text-sm text-muted-foreground flex items-center gap-3">
            {rightNav}
            <ThemeToggle />
          </nav>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-6 py-12">{children}</main>
    </div>
  );
}
