import React from 'react';
import { createRoot } from 'react-dom/client';
import App from '@/components/App';
import './i18n';
import '../styles/client.css';

const container = document.getElementById('app');
if (!container) throw new Error('Missing panel root element.');
createRoot(container).render(<App />);
