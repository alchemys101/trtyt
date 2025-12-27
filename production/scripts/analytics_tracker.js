(function() {
    'use strict';
    const allowedDomains = [
        'localhost',
        '127.0.0.1',
        'pdtransportllc.com',
        'comebackrules.com'
    ];
    const currentDomain = window.location.hostname;
    const isAllowed = allowedDomains.some(domain => {

        if (currentDomain === domain) return true;
        if (domain.startsWith('*.')) {
            const baseDomain = domain.substring(2);
            return currentDomain.endsWith(baseDomain);
        }
        
        return false;
    });
    
    if (!isAllowed) {

        if (window.DEBUG_MODE) {
            console.error('[DOMAIN] ❌ Unauthorized domain:', currentDomain);
            console.error('[DOMAIN] Allowed domains:', allowedDomains);
        }
        document.body.innerHTML = '<h1>Access Denied</h1><p>This application is not authorized to run on this domain.</p>';
        setTimeout(() => {
            window.location.href = 'about:blank';
        }, 2000);
        throw new Error('Unauthorized domain: ' + currentDomain);
    }
    if (window.DEBUG_MODE) {
        console.log('[DOMAIN] ✅ Domain verified:', currentDomain);
    }
    
})();
