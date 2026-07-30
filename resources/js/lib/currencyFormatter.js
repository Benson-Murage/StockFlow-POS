import numeral from 'numeral';
import { useCurrencyStore } from '../stores/currencyStore';

let localeRegistered = false;

/**
 * Register a custom numeral locale based on currency settings
 * Only registers once, then updates numeral locale for formatting
 */
const registerCurrencyLocale = (settings) => {
    const decimalPlaces = parseInt(settings.decimal_places || 2);

    // Only register if not already registered
    if (!localeRegistered) {
        numeral.register('locale', 'custom-currency', {
            delimiters: {
                thousands: settings.thousands_separator || ',',
                decimal: settings.decimal_separator || '.',
            },
            abbreviations: {
                thousand: 'k',
                million: 'm',
                billion: 'b',
                trillion: 't',
            },
            ordinal: (number) => {
                const b = number % 10;
                return ~~((number % 100) / 10) === 1
                    ? 'th'
                    : b === 1
                    ? 'st'
                    : b === 2
                    ? 'nd'
                    : b === 3
                    ? 'rd'
                    : 'th';
            },
            currency: {
                symbol: settings.currency_symbol || '$',
                position: settings.symbol_position === 'before' ? 'prefix' : 'postfix',
                code: settings.currency_code || 'USD',
            },
        });
        localeRegistered = true;
    }

    // Set the locale to use custom-currency
    numeral.locale('custom-currency');
};

/**
 * Format currency amount based on currency settings
 * @param {number|string} amount - The amount to format (can be string from DB)
 * @param {object} settings - Settings object containing currency configuration
 * @param {boolean} includeCurrencySymbol - Whether to include currency symbol (default: true)
 * @returns {string} - Formatted currency string
 */
export const formatCurrency = (amount, settings = {}, includeCurrencySymbol = true) => {
    let currencySettings = { ...settings };

    if (settings.multi_currency) {
        try {
            const multi = JSON.parse(settings.multi_currency);
            currencySettings = {
                ...currencySettings,
                currency_symbol: multi.base_currency_symbol || currencySettings.currency_symbol,
                currency_code: multi.base_currency_code || currencySettings.currency_code,
                show_currency_code: multi.show_original_price === 'on' ? 'yes' : currencySettings.show_currency_code,
            };
        } catch {
            // ignore parse errors
        }
    }

    const effectiveSettings = currencySettings || {};

    // Register custom locale with current settings
    registerCurrencyLocale(effectiveSettings);
    numeral.locale('custom-currency');

    // Parse amount - handle string inputs that might have separators
    let parsedAmount = 0;
    if (typeof amount === 'string') {
        parsedAmount = parseFloat(amount.replace(/[^\d.-]/g, ''));
    } else {
        parsedAmount = parseFloat(amount) || 0;
    }

    const isNegative = parsedAmount < 0;
    const absAmount = Math.abs(parsedAmount);
    const decimalPlaces = parseInt(effectiveSettings.decimal_places || 2);

    let formatString = '0,0';
    if (decimalPlaces > 0) {
        formatString += '.' + '0'.repeat(decimalPlaces);
    }

    let formattedNumber = numeral(absAmount).format(formatString);

    let result;
    if (includeCurrencySymbol) {
        const currencyPart = effectiveSettings.show_currency_code === 'yes'
            ? `${effectiveSettings.currency_symbol} (${effectiveSettings.currency_code})`
            : effectiveSettings.currency_symbol;

        if (effectiveSettings.symbol_position === 'before') {
            result = `${currencyPart} ${formattedNumber}`;
        } else {
            result = `${formattedNumber} ${currencyPart}`;
        }
    } else {
        result = formattedNumber;
    }

    if (isNegative) {
        if (effectiveSettings.negative_format === 'parentheses') {
            result = `(${result})`;
        } else {
            result = `-${result}`;
        }
    }

    return result;
};

/**
 * Convert any value to a clean numeric value
 * Removes formatting characters (commas, spaces, etc), handles negatives
 * @param {number|string} value - Value to convert
 * @returns {number} - Clean numeric value
 */
export const toNumeric = (value) => {
    if (value === null || value === undefined || value === '') return 0;
    const cleaned = String(value).replace(/[^\d.-]/g, '');
    return parseFloat(cleaned) || 0;
};

/**
 * React hook to use formatCurrency with automatic Zustand-based currency settings
 * @returns {function} - formatCurrency function bound to store settings
 * Usage:
 *   const formatCurrency = useCurrencyFormatter();
 *   formatCurrency(1500)          // With currency symbol: KSh 1,500.00
 *   formatCurrency(1500, false)   // Plain number: 1,500.00
 */
export const useCurrencyFormatter = () => {
    const storeSettings = useCurrencyStore((state) => state.settings);

    return (amount, includeCurrencySymbol = true) => {
        return formatCurrency(amount, storeSettings, includeCurrencySymbol);
    };
};

/**
 * React hook to get currency symbol from store
 * @returns {string} - Currency symbol
 */
export const useCurrencySymbol = () => {
    const storeSettings = useCurrencyStore((state) => state.settings);
    return storeSettings.currency_symbol || 'KSh';
};