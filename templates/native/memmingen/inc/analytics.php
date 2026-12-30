<?php

/**
 * GTM + GA4 za Memmingen landing. Ide u <head>, prije ostalih skripti.
 *
 * - Consent Mode kreće s "denied" i ažurira se iz Google Funding Choices CMP-a (isto kao PWA, plugins/gtm.client.js).
 * - GTM-TF4XJXD je kontejner telegram.hr; njegov GA4 tag (G-9WS0P831P6) okida se samo na PWA eventu
 *   `nuxtRoute`, koji ova WP stranica nema. Zato GA4 ovdje šaljemo izravno preko gtag.js s istim
 *   measurement ID-jem — nema duplih pageviewova jer GTM-ov GA4 tag ovdje ne okida.
 * - Interakcije (src/modules/track.js) idu kao GA4 event `native_interaction` s event_category/event_label
 *   (već registrirane custom dimenzije "Widget category" / "Widget label").
 */

$mm_gtm_id = 'GTM-TF4XJXD';
$mm_ga4_id = 'G-9WS0P831P6';
?>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('consent', 'default', {
        ad_storage: 'denied',
        analytics_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        wait_for_update: 500
    });
    window.googlefc = window.googlefc || {};
    window.googlefc.callbackQueue = window.googlefc.callbackQueue || [];
    window.googlefc.callbackQueue.push({
        CONSENT_API_READY: function () {
            if (typeof window.__tcfapi !== 'function') return;
            __tcfapi('addEventListener', 2.2, function (data) {
                if (!data || !data.purpose) return;
                var c = data.purpose.consents || {};
                gtag('consent', 'update', {
                    ad_storage: c[1] ? 'granted' : 'denied',
                    analytics_storage: c[3] ? 'granted' : 'denied',
                    ad_user_data: c[2] ? 'granted' : 'denied',
                    ad_personalization: c[4] ? 'granted' : 'denied'
                });
            });
        }
    });
    gtag('js', new Date());
    gtag('config', '<?php echo esc_js($mm_ga4_id); ?>');
    (function (w, d, s, l, i) {
        w[l] = w[l] || []; w[l].push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
        var f = d.getElementsByTagName(s)[0], j = d.createElement(s);
        j.async = true; j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i;
        f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', '<?php echo esc_js($mm_gtm_id); ?>');
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($mm_ga4_id); ?>"></script>
<script async src="https://fundingchoicesmessages.google.com/i/pub-2317149376955370?ers=1"></script>
