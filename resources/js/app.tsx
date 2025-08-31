import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import '../css/app.css';
import ThemeProvider from '@Components/ThemeProvider';

createInertiaApp({
  resolve: (name) => import(`./Pages/${name}.tsx`).then((m) => m.default),
  setup({ el, App, props }) {
    createRoot(el).render(
      <ThemeProvider>
        <App {...props} />
      </ThemeProvider>
    );
  },
  progress: { showSpinner: true },
});
