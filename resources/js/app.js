import { initSiteUi } from './site-ui';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSiteUi);
} else {
    initSiteUi();
}
