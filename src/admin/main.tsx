import '../index.css';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';

async function boot() {
  await import('../firebaseService');
  const { default: AdminApp } = await import('./AdminApp');
  const rootEl = document.getElementById('admin-root');
  if (rootEl) {
    createRoot(rootEl).render(
      <StrictMode>
        <AdminApp />
      </StrictMode>,
    );
  }
}

void boot();
