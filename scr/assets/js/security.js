/* Same-origin CSRF support and explicit POST actions for the legacy UI. */
(() => {
    'use strict';
    const token = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const showRequestError = data => {
        const render = () => {
            let notice = document.getElementById('request-error-notice');
            if (!notice) {
                notice = document.createElement('div'); notice.id = 'request-error-notice';
                notice.className = 'alert alert-danger alert-permanent'; notice.setAttribute('role', 'alert');
                Object.assign(notice.style, {position:'fixed',top:'12px',left:'50%',transform:'translateX(-50%)',zIndex:'2000',width:'min(92vw,720px)',boxShadow:'0 4px 16px #0003'});
                document.body.append(notice);
            }
            notice.replaceChildren(document.createTextNode(data.message || 'Không thể lưu thay đổi. Vui lòng thử lại.'));
            if (data.redirect) {
                const target = new URL(data.redirect, location.href);
                if (target.origin === location.origin && /\/(?:auth\/login|change_password)\.php$/.test(target.pathname)) {
                    const link = document.createElement('a'); link.href = target.href;
                    link.className = 'alert-link ms-2'; link.textContent = data.code === 'password_change_required' ? 'Đổi mật khẩu' : 'Đăng nhập lại';
                    notice.append(link);
                }
            }
            const close = document.createElement('button'); close.type = 'button'; close.className = 'btn-close ms-3';
            close.setAttribute('aria-label','Đóng thông báo'); close.onclick = () => notice.remove(); notice.append(close);
        };
        if (document.body) render(); else document.addEventListener('DOMContentLoaded', render, {once:true});
    };
    window.readJsonResponse = async response => {
        let data;
        try {
            if (!(response.headers.get('content-type') || '').includes('application/json')) {
                if (new URL(response.url, location.href).pathname.endsWith('/auth/login.php')) {
                    data = {success:false,code:'authentication_required',message:'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại; thay đổi chưa được lưu.',redirect:response.url};
                } else { data = {success:false,code:'invalid_response',message:'Không xác nhận được kết quả lưu. Vui lòng tải lại trang và kiểm tra dữ liệu.'}; }
            } else { data = await response.json(); }
            if (!data || typeof data !== 'object' || Array.isArray(data) || typeof data.success !== 'boolean') throw new Error('Invalid response');
        } catch {
            data = {success:false,code:'invalid_response',message:'Không đọc được phản hồi của hệ thống. Vui lòng thử lại hoặc tải lại trang.'};
        }
        if (!response.ok) { data.success = false; if (!data.message) data.message = 'Không thể hoàn tất yêu cầu. Vui lòng thử lại.'; }
        if (!data.success && (['authentication_required','csrf_invalid','password_change_required','invalid_response'].includes(data.code) || !response.ok)) showRequestError(data);
        return data;
    };
    window.escapeText = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[character]));
    window.safeLink = value => {
        try { const url = new URL(value || '#', location.href); return ['http:', 'https:'].includes(url.protocol) ? url.href : '#'; }
        catch { return '#'; }
    };
    const actionPaths = /\/(?:giang_vien\/(?:xoa_de_tai|gui_duyet|xu_ly_duyet|xu_ly_xoa_dang_ky|xoa_dang_ky_gv)|lanh_dao\/xu_ly_duyet|sinh_vien\/dang_ky_de_tai|auth\/logout)\.php$/;
    const isAction = url => actionPaths.test(url.pathname) ||
        (/\/thong_bao\.php$/.test(url.pathname) && ['mark_read', 'mark_all_read'].includes(url.searchParams.get('action')));
    window.secureNavigate = function (target) {
        const url = new URL(target, location.href);
        if (url.origin !== location.origin || !isAction(url)) { location.href = url.href; return; }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url.pathname;
        for (const [name, value] of [...url.searchParams, ['csrf_token', token()]]) {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = name; input.value = value;
            form.append(input);
        }
        document.body.append(form);
        form.submit();
    };
    document.addEventListener('click', event => {
        const anchor = event.target.closest('a[href]');
        if (!anchor || event.defaultPrevented || event.button !== 0) return;
        const url = new URL(anchor.href, location.href);
        if (url.origin === location.origin && isAction(url)) {
            event.preventDefault(); window.secureNavigate(url.href);
        }
    });
    const originalFetch = window.fetch.bind(window);
    window.fetch = (input, options = {}) => {
        const url = new URL(input instanceof Request ? input.url : input, location.href);
        if (url.origin !== location.origin) return originalFetch(input, options);
        const next = { ...options, headers: new Headers(options.headers || (input instanceof Request ? input.headers : {})) };
        next.headers.set('X-Requested-With', 'XMLHttpRequest');
        if (!next.headers.has('Accept')) next.headers.set('Accept', 'application/json');
        let method = (next.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        if (method === 'GET' && isAction(url)) {
            next.method = method = 'POST';
            next.body = new URLSearchParams(url.searchParams);
            url.search = '';
            input = url.href;
        }
        if (!['GET', 'HEAD'].includes(method)) next.headers.set('X-CSRF-Token', token());
        return originalFetch(input, next);
    };
    const open = XMLHttpRequest.prototype.open;
    const send = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url, ...args) {
        this.securityUrl = new URL(url, location.href);
        this.securityMethod = method.toUpperCase();
        return open.call(this, method, url, ...args);
    };
    XMLHttpRequest.prototype.send = function (body) {
        if (this.securityUrl?.origin === location.origin) {
            this.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            if (!['GET', 'HEAD'].includes(this.securityMethod)) this.setRequestHeader('X-CSRF-Token', token());
        }
        return send.call(this, body);
    };
})();
