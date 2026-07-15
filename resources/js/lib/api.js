import axios from 'axios';

/**
 * Resolve the base URL for the API client.
 * Uses the VITE_API_BASE_URL environment variable when available,
 * otherwise falls back to the current origin (with the /api prefix).
 * @returns {string} The resolved API base URL.
 */
const resolveBaseURL = () => {
  if (import.meta.env && import.meta.env.VITE_API_BASE_URL) {
    return import.meta.env.VITE_API_BASE_URL;
  }
  return `${window.location.origin}/api`;
};

/**
 * Determine whether the app is running in development mode.
 * @returns {boolean} True when running in development.
 */
const isDevelopment = () => {
  return Boolean(import.meta.env && import.meta.env.DEV);
};

/**
 * Read the CSRF token from the document meta tag, if present.
 * @returns {string|null} The CSRF token or null.
 */
const getCsrfToken = () => {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : null;
};

/**
 * Read the auth token from localStorage, if present.
 * @returns {string|null} The bearer token or null.
 */
const getAuthToken = () => {
  try {
    return window.localStorage.getItem('auth_token') || null;
  } catch (e) {
    return null;
  }
};

/**
 * Clear any persisted authentication data from localStorage.
 */
const clearAuthData = () => {
  try {
    window.localStorage.removeItem('auth_token');
    window.localStorage.removeItem('user');
  } catch (e) {
    // Ignore storage access errors
  }
};

/**
 * Dispatch a lightweight global error notification event.
 * The application UI can listen for `api:error` to display messages.
 * @param {string} message - The error message to surface.
 */
const notifyError = (message) => {
  if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function') {
    window.dispatchEvent(new CustomEvent('api:error', { detail: { message } }));
  }
  if (isDevelopment()) {
    console.error('[API]', message);
  }
};

/**
 * Extract a human readable error message from an Axios error response.
 * @param {object} error - The Axios error object.
 * @returns {string} The resolved error message.
 */
const extractErrorMessage = (error) => {
  const response = error.response || {};
  const body = response.data || {};

  if (body.message) {
    return body.message;
  }

  if (body.error) {
    return typeof body.error === 'string' ? body.error : JSON.stringify(body.error);
  }

  if (error.message) {
    return error.message;
  }

  return 'An unexpected error occurred.';
};

/**
 * Extract field-level validation error messages from a 422 response.
 * @param {object} error - The Axios error object.
 * @returns {object} A map of field name to array of messages.
 */
const extractValidationErrors = (error) => {
  const response = error.response || {};
  const body = response.data || {};
  return body.errors || {};
};

/**
 * Build a normalized success payload from an Axios response.
 * @param {object} response - The Axios response object.
 * @returns {object} Normalized { success, data, message, status, raw }.
 */
const normalizeSuccess = (response) => {
  const body = response.data || {};
  const data = body.data !== undefined ? body.data : body;
  const message = body.message || '';

  return {
    success: true,
    data,
    message,
    status: response.status,
    raw: response,
  };
};

/**
 * Build a normalized error payload.
 * @param {string} message - The error message.
 * @param {object} extra - Additional fields (status, errors, raw).
 * @returns {object} Normalized { success, message, ...extra }.
 */
const normalizeError = (message, extra = {}) => {
  return {
    success: false,
    message,
    ...extra,
  };
};

/**
 * Create and configure the centralized Axios instance.
 */
const api = axios.create({
  baseURL: resolveBaseURL(),
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 30000,
});

/**
 * Request interceptor: attach standard headers and auth credentials.
 */
api.interceptors.request.use(
  (config) => {
    config.headers['X-Requested-With'] = 'XMLHttpRequest';

    const csrf = getCsrfToken();
    if (csrf) {
      config.headers['X-CSRF-TOKEN'] = csrf;
    }

    const token = getAuthToken();
    if (token) {
      config.headers['Authorization'] = `Bearer ${token}`;
    }

    if (isDevelopment()) {
      console.log(
        `[API] ${config.method ? config.method.toUpperCase() : 'REQUEST'} ${config.baseURL || ''}${config.url || ''}`,
        config.data !== undefined ? config.data : ''
      );
    }

    return config;
  },
  (error) => Promise.reject(error)
);

/**
 * Response interceptor: normalize payloads and handle global error states.
 */
api.interceptors.response.use(
  (response) => {
    if (isDevelopment()) {
      console.log(
        `[API] ${response.status} ${response.config.url}`,
        response.data !== undefined ? response.data : ''
      );
    }

    return normalizeSuccess(response);
  },
  (error) => {
    const response = error.response || {};
    const status = response.status;

    // 401 Unauthorized: clear auth and redirect to login.
    if (status === 401) {
      clearAuthData();
      notifyError(extractErrorMessage(error) || 'Session expired. Please log in again.');
      if (typeof window !== 'undefined') {
        window.location.href = '/login';
      }
      return Promise.reject(
        normalizeError(extractErrorMessage(error) || 'Unauthorized.', { status })
      );
    }

    // 403 Forbidden: surface the error message.
    if (status === 403) {
      const message = extractErrorMessage(error) || 'You do not have permission to perform this action.';
      notifyError(message);
      return Promise.reject(normalizeError(message, { status }));
    }

    // 419 CSRF token mismatch: reload the page to refresh the token.
    if (status === 419) {
      notifyError('Session expired. Reloading the page.');
      if (typeof window !== 'undefined') {
        window.location.reload();
      }
      return Promise.reject(normalizeError('CSRF token mismatch.', { status }));
    }

    // 422 Validation errors: extract field-level messages.
    if (status === 422) {
      const message = extractErrorMessage(error) || 'Validation failed.';
      const errors = extractValidationErrors(error);
      notifyError(message);
      return Promise.reject(normalizeError(message, { status, errors }));
    }

    // 500+ Server errors: log and surface a generic message.
    if (status >= 500) {
      const message = 'A server error occurred. Please try again later.';
      if (isDevelopment()) {
        console.error('[API] Server error:', error);
      }
      notifyError(message);
      return Promise.reject(normalizeError(message, { status }));
    }

    // Any other error: fall back to extracted message.
    const message = extractErrorMessage(error);
    notifyError(message);
    return Promise.reject(normalizeError(message, { status }));
  }
);

/**
 * Perform a GET request.
 * @param {string} url - The endpoint URL.
 * @param {object} [config] - Optional Axios request config.
 * @returns {Promise<object>} The normalized response.
 */
export const get = (url, config = {}) => api.get(url, config);

/**
 * Perform a POST request.
 * @param {string} url - The endpoint URL.
 * @param {object} [data] - The request body.
 * @param {object} [config] - Optional Axios request config.
 * @returns {Promise<object>} The normalized response.
 */
export const post = (url, data = {}, config = {}) => api.post(url, data, config);

/**
 * Perform a PUT request.
 * @param {string} url - The endpoint URL.
 * @param {object} [data] - The request body.
 * @param {object} [config] - Optional Axios request config.
 * @returns {Promise<object>} The normalized response.
 */
export const put = (url, data = {}, config = {}) => api.put(url, data, config);

/**
 * Perform a PATCH request.
 * @param {string} url - The endpoint URL.
 * @param {object} [data] - The request body.
 * @param {object} [config] - Optional Axios request config.
 * @returns {Promise<object>} The normalized response.
 */
export const patch = (url, data = {}, config = {}) => api.patch(url, data, config);

/**
 * Perform a DELETE request.
 * @param {string} url - The endpoint URL.
 * @param {object} [config] - Optional Axios request config.
 * @returns {Promise<object>} The normalized response.
 */
export const del = (url, config = {}) => api.delete(url, config);

/**
 * Alias for delete (since `delete` is a reserved word).
 */
export const remove = del;

/**
 * Upload files using FormData with multipart encoding.
 * @param {string} url - The endpoint URL.
 * @param {FormData} formData - The FormData payload.
 * @param {object} [config] - Optional Axios request config (onUploadProgress, etc).
 * @returns {Promise<object>} The normalized response.
 */
export const upload = (url, formData, config = {}) => {
  return api.post(url, formData, {
    headers: { 'Content-Type': 'multipart/form-data' },
    ...config,
  });
};

export default api;
