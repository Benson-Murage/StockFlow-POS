/**
 * Centralized API endpoint constants for StockFlow-POS.
 * Each value is a relative path appended to the Axios baseURL (origin + /api).
 */

/** Authentication endpoints. */
export const AUTH = {
  LOGIN: '/auth/login',
  LOGOUT: '/auth/logout',
  REGISTER: '/auth/register',
  USER: '/user',
};

/** Offline-first sync endpoints. */
export const SYNC = {
  SYNC_FETCH: '/sync',
  SYNC_PUSH: '/sync',
  SYNC_HEALTH: '/sync/health',
};

/** Sales endpoints. */
export const SALES = {
  SALES_LIST: '/sales',
  SALES_STORE: '/sales',
  SALES_SHOW: (id) => `/sales/${id}`,
  SALES_UPDATE: (id) => `/sales/${id}`,
  SALES_DELETE: (id) => `/sales/${id}`,
  SALES_EXCLUDE: (id) => `/sales/${id}/exclude`,
  SALES_STATUS: (id) => `/sales/${id}/status`,
  SALES_RECEIPT: (id) => `/sales/${id}/receipt`,
  SALES_RECEIPT_RAW: (id) => `/sales/${id}/receipt/raw`,
  PENDING_SALES_RECEIPT: (id) => `/sales/${id}/receipt/pending`,
};

/** Product and batch endpoints. */
export const PRODUCTS = {
  PRODUCTS_LIST: '/products',
  PRODUCTS_SEARCH: '/products/search',
  PRODUCTS_STORE: '/products',
  PRODUCTS_UPDATE: (id) => `/products/${id}`,
  PRODUCTS_SHOW: (id) => `/products/${id}`,
  BATCHES_LIST: '/batches',
  BATCHES_STORE: '/batches',
  BATCHES_UPDATE: (id) => `/batches/${id}`,
  BATCHES_DELETE: (id) => `/batches/${id}`,
  BARCODE: (id) => `/products/${id}/barcode`,
  BARCODE_V2: (id) => `/products/${id}/barcode/v2`,
};

/** Purchase endpoints. */
export const PURCHASES = {
  PURCHASES_LIST: '/purchases',
  PURCHASES_STORE: '/purchases',
  PURCHASES_SHOW: (id) => `/purchases/${id}`,
};

/** Inventory endpoints. */
export const INVENTORY = {
  INVENTORY_LIST: '/inventory',
  INVENTORY_STORE: '/inventory',
  INVENTORY_UPDATE: (id) => `/inventory/${id}`,
  INVENTORY_DELETE: (id) => `/inventory/${id}`,
  INVENTORY_TRANSACTION: '/inventory/transaction',
  INVENTORY_PURCHASE: '/inventory/purchase',
  INVENTORY_TRANSFER: '/inventory/transfer',
  INVENTORY_LOGS: '/inventory/logs',
};

/** Contacts (customers / vendors) endpoints. */
export const CONTACTS = {
  CONTACTS_LIST: '/contacts',
  CONTACTS_STORE: '/contacts',
  CONTACTS_UPDATE: (id) => `/contacts/${id}`,
};

/** Reports endpoints. */
export const REPORTS = {
  REPORTS_DAILY_CASH: '/reports/daily-cash',
  REPORTS_SALES: '/reports/sales',
  REPORTS_CUSTOMER: '/reports/customer',
  REPORTS_VENDOR: '/reports/vendor',
  REPORTS_SUMMARY: '/reports/summary',
};

/** Settings and template endpoints. */
export const SETTINGS = {
  SETTINGS_LIST: '/settings',
  SETTINGS_UPDATE: '/settings',
  TEMPLATE_GET: '/settings/template',
  TEMPLATE_SAVE: '/settings/template',
  TEMPLATE_UPDATE: '/settings/template',
  CUSTOM_CSS_GET: '/settings/custom-css',
  CUSTOM_CSS_UPDATE: '/settings/custom-css',
  BARCODE_TEMPLATE_GET: '/settings/barcode-template',
  BARCODE_TEMPLATE_SAVE: '/settings/barcode-template',
  BARCODE_TEMPLATE_PREVIEW: '/settings/barcode-template/preview',
};

/** Charges endpoints. */
export const CHARGES = {
  CHARGES_LIST: '/charges',
  CHARGES_STORE: '/charges',
  CHARGES_UPDATE: (id) => `/charges/${id}`,
  CHARGES_DELETE: (id) => `/charges/${id}`,
  CHARGES_ACTIVE: '/charges/active',
  CHARGES_DEFAULT: '/charges/default',
};

/** Backup endpoints. */
export const BACKUPS = {
  BACKUPS_LIST: '/backups',
  BACKUPS_DELETE: (id) => `/backups/${id}`,
  BACKUP_DOWNLOAD: (id) => `/backups/${id}/download`,
  BACKUP_NOW: '/backups/now',
};

/** M-Pesa endpoints. */
export const MPESA = {
  MPESA_CALLBACK: '/payments/mpesa/callback',
};

/** Miscellaneous endpoints. */
export const OTHER = {
  HEALTH: '/health',
  VERSION: '/version',
};

/**
 * Aggregated endpoints object for convenient default import.
 */
const endpoints = {
  AUTH,
  SYNC,
  SALES,
  PRODUCTS,
  PURCHASES,
  INVENTORY,
  CONTACTS,
  REPORTS,
  SETTINGS,
  CHARGES,
  BACKUPS,
  MPESA,
  OTHER,
};

export default endpoints;
