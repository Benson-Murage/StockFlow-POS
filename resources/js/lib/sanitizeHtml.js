import DOMPurify from 'dompurify';

/**
 * Sanitize an untrusted HTML string before it is injected via
 * dangerouslySetInnerHTML. Removes scripts, event handlers, and other
 * XSS vectors while keeping normal formatting/markup used by receipt,
 * quote, and barcode templates.
 *
 * @param {string} dirty - Raw HTML (e.g. stored settings or rendered template).
 * @returns {string} Sanitized HTML safe for rendering.
 */
export function sanitizeHtml(dirty) {
    if (dirty == null) {
        return '';
    }

    return DOMPurify.sanitize(String(dirty), {
        USE_PROFILES: { html: true, svg: true },
    });
}

export default sanitizeHtml;
