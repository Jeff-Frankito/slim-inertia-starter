<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $isProd ? 'Inertia App' : 'Inertia App (Dev)' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <script>
      (function() {
        try {
          var t = localStorage.getItem('theme');
          var dark = t ? t === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
          document.documentElement.classList.toggle('dark', dark);
        } catch (e) {}
      })();
    </script>
    <script>window.__INERTIA_PAGE__ = {!! $pageJson !!};</script>
    <link rel="icon" href="data:," />
    @if ($isProd)
      @if (!empty($css))
        @foreach ($css as $href)
          <link rel="stylesheet" href="/build/{{ $href }}" />
        @endforeach
      @endif
    @else
      <script type="module">
        // Ensure React Fast Refresh preamble is installed before any React modules
        window.$RefreshReg$ = () => {};
        window.$RefreshSig$ = () => (type) => type;
        window.__vite_plugin_react_preamble_installed__ = true;
        // Load React Refresh runtime from Vite
        try {
          const m = await import("{{ $vite }}/@react-refresh");
          m.default.injectIntoGlobalHook(window);
        } catch (e) {
          console.warn('React refresh runtime load failed:', e);
        }
      </script>
      <script type="module" src="{{ $vite }}/@vite/client"></script>
      <script type="module" src="{{ $vite }}/resources/js/app.tsx"></script>
      <link rel="stylesheet" href="{{ $vite }}/resources/css/app.css" />
    @endif
  </head>
  <body class="min-h-screen">
    <div id="app" data-page='{!! $pageAttr !!}'></div>
    @if ($isProd)
      <script type="module" src="{{ $js }}"></script>
    @endif
  </body>
</html>
