import React from 'react';
import Button from '@Components/Button';
import Layout from '@Layouts/home';

type Props = { greeting: string; appName?: string };

export default function Home({ greeting, appName }: Props) {
  return (
    <Layout title="Home" appName={appName}>
      {/* Hero */}
      <div className="mx-auto max-w-3xl text-center">
          <h1 className="text-4xl font-bold tracking-tight text-foreground sm:text-5xl">
            {greeting}
          </h1>
          <p className="mt-4 text-base leading-7 text-muted-foreground">
            A tiny starter that lets you render React pages via Inertia while keeping a clean Slim backend.
          </p>

          <div className="mt-8 flex items-center justify-center gap-3">
            <Button variant="outline" onClick={() => window.location.reload()}>Reload</Button>
          </div>
        </div>

        {/* Quick features */}
        <div className="mx-auto mt-16 grid max-w-4xl grid-cols-1 gap-6 sm:grid-cols-2">
          <div className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <h3 className="text-base font-semibold">Fast dev with Vite</h3>
            <p className="mt-2 text-sm text-muted-foreground">Hot reloading and React refresh preamble are pre-wired.</p>
          </div>
          <div className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <h3 className="text-base font-semibold">Production-ready build</h3>
            <p className="mt-2 text-sm text-muted-foreground">Outputs hashed files and a manifest for cache-busting.</p>
          </div>
          <div className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <h3 className="text-base font-semibold">TypeScript-first</h3>
            <p className="mt-2 text-sm text-muted-foreground">Full TS setup with strict types and path aliases.</p>
          </div>
          <div className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <h3 className="text-base font-semibold">Session + Flash</h3>
            <p className="mt-2 text-sm text-muted-foreground">Share auth/flash via Inertia props from PHP sessions.</p>
          </div>
          <div className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <h3 className="text-base font-semibold">BladeOne or PHP shell</h3>
            <p className="mt-2 text-sm text-muted-foreground">Use BladeOne by default or switch to plain PHP view.</p>
          </div>
          <div className="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            <h3 className="text-base font-semibold">Inertia niceties</h3>
            <p className="mt-2 text-sm text-muted-foreground">Partial reloads, asset versioning, and redirect normalization.</p>
          </div>
        </div>
    </Layout>
  );
}
