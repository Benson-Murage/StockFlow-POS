import { useCallback, useRef, useState } from 'react';
import api from './api';

/**
 * @typedef {Object} ApiState
 * @property {boolean} loading - Whether a request is in flight.
 * @property {object|null} error - The normalized error payload, if any.
 * @property {*} data - The response data, if the request succeeded.
 */

/**
 * React hook wrapping the centralized Axios API client.
 *
 * Tracks loading, error, and data state for each call and supports
 * request cancellation via AbortController. The generic `call` method
 * accepts a method and URL, while convenience methods (get, post, ...)
 * are also exposed.
 *
 * @returns {{
 *   call: Function,
 *   get: Function,
 *   post: Function,
 *   put: Function,
 *   patch: Function,
 *   delete: Function,
 *   upload: Function,
 *   loading: boolean,
 *   error: object|null,
 *   data: *,
 *   reset: Function
 * }} The API hook interface.
 *
 * @example
 *   const { post, loading, data, error, reset } = useApi();
 *   const onSubmit = async () => {
 *     const res = await post('/auth/login', credentials);
 *     if (res.success) console.log(res.data);
 *   };
 */
export const useApi = () => {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [data, setData] = useState(null);
  const abortRef = useRef(null);

  /**
   * Reset the hook state (loading, error, data) to initial values.
   */
  const reset = useCallback(() => {
    setLoading(false);
    setError(null);
    setData(null);
    if (abortRef.current) {
      abortRef.current.abort();
      abortRef.current = null;
    }
  }, []);

  /**
   * Execute a request with the given HTTP method.
   * @param {string} method - The HTTP method (get, post, put, patch, delete).
   * @param {string} url - The endpoint URL.
   * @param {*} [payload] - The request body (for post/put/patch) or FormData (upload).
   * @param {object} [config] - Optional Axios request config.
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const call = useCallback(async (method, url, payload, config = {}) => {
    const controller = new AbortController();
    abortRef.current = controller;

    setLoading(true);
    setError(null);

    const requestConfig = { ...config, signal: controller.signal };

    try {
      let response;
      const m = method.toLowerCase();

      if (m === 'get' || m === 'delete') {
        response = await api.request({ method: m, url, ...requestConfig });
      } else {
        response = await api.request({ method: m, url, data: payload, ...requestConfig });
      }

      setData(response.data);
      setLoading(false);
      abortRef.current = null;
      return response;
    } catch (err) {
      setError(err);
      setLoading(false);
      abortRef.current = null;
      return err;
    }
  }, []);

  /**
   * Perform a GET request.
   * @param {string} url - The endpoint URL.
   * @param {object} [config] - Optional Axios request config.
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const get = useCallback(
    (url, config = {}) => call('get', url, undefined, config),
    [call]
  );

  /**
   * Perform a POST request.
   * @param {string} url - The endpoint URL.
   * @param {object} [data] - The request body.
   * @param {object} [config] - Optional Axios request config.
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const post = useCallback(
    (url, data = {}, config = {}) => call('post', url, data, config),
    [call]
  );

  /**
   * Perform a PUT request.
   * @param {string} url - The endpoint URL.
   * @param {object} [data] - The request body.
   * @param {object} [config] - Optional Axios request config.
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const put = useCallback(
    (url, data = {}, config = {}) => call('put', url, data, config),
    [call]
  );

  /**
   * Perform a PATCH request.
   * @param {string} url - The endpoint URL.
   * @param {object} [data] - The request body.
   * @param {object} [config] - Optional Axios request config.
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const patch = useCallback(
    (url, data = {}, config = {}) => call('patch', url, data, config),
    [call]
  );

  /**
   * Perform a DELETE request.
   * @param {string} url - The endpoint URL.
   * @param {object} [config] - Optional Axios request config.
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const del = useCallback(
    (url, config = {}) => call('delete', url, undefined, config),
    [call]
  );

  /**
   * Upload files using FormData with multipart encoding.
   * @param {string} url - The endpoint URL.
   * @param {FormData} formData - The FormData payload.
   * @param {object} [config] - Optional Axios request config (onUploadProgress, etc).
   * @returns {Promise<object>} The normalized response or error payload.
   */
  const upload = useCallback(
    (url, formData, config = {}) => call('post', url, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      ...config,
    }),
    [call]
  );

  return {
    call,
    get,
    post,
    put,
    patch,
    delete: del,
    upload,
    loading,
    error,
    data,
    reset,
  };
};

export default useApi;
