import './bootstrap';
import '../css/app.css';

import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { PurchaseProvider } from './Context/PurchaseContext';
import { SharedProvider } from './Context/SharedContext';
import { ThemeProvider } from './Context/ThemeContext';
import { useCurrencyStore } from './stores/currencyStore';
import ErrorBoundary from './Components/ErrorBoundary';
import OfflineIndicator from './Components/OfflineIndicator';
import MuiTheme from './Components/MuiTheme';

const appName = import.meta.env.VITE_APP_NAME || 'StockFlowPOS';

import { InertiaProgress } from '@inertiajs/progress';

InertiaProgress.init({
  color:'#0a0a0a',
  includeCSS: true,
  showSpinner: true,
})

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        // Hide splash screen
        const splash = document.getElementById('splash');
        if (splash) {
            splash.style.display = 'none';
        }

        // Initialize currency store from Inertia props
        let currencySettingsFromServer = props.initialPage?.props?.settings?.currency_settings || {};

        // Parse if it's a JSON string
        if (typeof currencySettingsFromServer === 'string') {
            try {
                currencySettingsFromServer = JSON.parse(currencySettingsFromServer);
            } catch (e) {
                currencySettingsFromServer = {};
            }
        }

        useCurrencyStore.setState({
            settings: {
                currency_symbol: 'KSh',
                currency_code: 'KES',
                symbol_position: 'before',
                decimal_separator: '.',
                thousands_separator: ',',
                decimal_places: '2',
                negative_format: 'minus',
                show_currency_code: 'no',
                ...currencySettingsFromServer,
            },
        });

        root.render(
            <ErrorBoundary>
                <OfflineIndicator />
                <PurchaseProvider>
                    <SharedProvider>
                        <ThemeProvider>
                            <MuiTheme>
                                <App {...props} />
                            </MuiTheme>
                        </ThemeProvider>
                    </SharedProvider>
                </PurchaseProvider>
            </ErrorBoundary>
        );
    },
    // progress: {
    //     color: '#00c455',
    //     showSpinner: true,
    // },
    progress: false,
});
