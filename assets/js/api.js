/**
 * SDBANK Centralized API Service Client
 * Handles HTTP requests, CSRF token attachment, session expiration, and error formatting.
 */

const API = (() => {
    let csrfToken = null;

    const getCsrfToken = () => {
        if (csrfToken) return csrfToken;
        const metaTag = document.querySelector('meta[name="csrf-token"]');
        if (metaTag) {
            csrfToken = metaTag.getAttribute('content');
        }
        return csrfToken;
    };

    const setCsrfToken = (token) => {
        csrfToken = token;
        const metaTag = document.querySelector('meta[name="csrf-token"]');
        if (metaTag) {
            metaTag.setAttribute('content', token);
        }
    };

    const request = async (url, options = {}) => {
        const config = {
            headers: {
                'Accept': 'application/json',
                ...options.headers
            },
            ...options
        };

        const method = (config.method || 'GET').toUpperCase();
        if (method !== 'GET' && method !== 'HEAD') {
            const token = getCsrfToken();
            if (token) {
                config.headers['X-CSRF-Token'] = token;
            }
        }

        try {
            const response = await fetch(url, config);
            
            // Check for unauthorized / expired session
            if (response.status === 401) {
                if (typeof UI !== 'undefined' && UI.showToast) {
                    UI.showToast('Your session has expired. Redirecting to login...', 'error', 'Session Expired');
                }
                setTimeout(() => {
                    window.location.href = '/login.php?error=expired';
                }, 1500);
                throw new Error('Session expired');
            }

            const data = await response.json().catch(() => {
                throw new Error('Invalid JSON response from banking server');
            });

            // Update CSRF token if server refreshed it in response
            if (data.data && data.data.csrf_token) {
                setCsrfToken(data.data.csrf_token);
            }

            if (!response.ok || !data.success) {
                const error = new Error(data.message || 'Operation failed');
                error.data = data;
                error.status = response.status;
                throw error;
            }

            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    };

    return {
        get: (url, params = {}) => {
            const urlObj = new URL(url, window.location.origin);
            Object.keys(params).forEach(key => {
                if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
                    urlObj.searchParams.append(key, params[key]);
                }
            });
            return request(urlObj.toString(), { method: 'GET' });
        },

        post: (url, bodyData = {}) => {
            const formData = new FormData();
            Object.keys(bodyData).forEach(key => {
                if (bodyData[key] !== null && bodyData[key] !== undefined) {
                    formData.append(key, bodyData[key]);
                }
            });
            return request(url, {
                method: 'POST',
                body: formData
            });
        },

        postForm: (url, formElement) => {
            const formData = new FormData(formElement);
            return request(url, {
                method: 'POST',
                body: formData
            });
        },

        setCsrfToken,
        getCsrfToken
    };
})();
