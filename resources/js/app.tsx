import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';
import '@fontsource-variable/inter';
import '@fontsource-variable/manrope';
import '../css/app.css';

const pages = import.meta.glob<{default: ComponentType}>('./pages/*.tsx');

void createInertiaApp({
  title: (title) => title ? title + ' · Retecho' : 'Retecho — Refurbished electronics',
  resolve: (name) => pages['./pages/' + name + '.tsx'](),
  setup({el, App, props}) { createRoot(el).render(<App {...props}/>); },
  progress: {color: '#2563eb', showSpinner: false},
});
