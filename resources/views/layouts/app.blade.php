<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Home' }} · {{ $brand ?? 'Micro, Small, Medium Enterprises' }}</title>
    <script>
        const savedPortalTheme = window.localStorage.getItem('msme-owner-theme');
        if (savedPortalTheme === 'light' || savedPortalTheme === 'dark') {
            document.documentElement.dataset.portalTheme = savedPortalTheme;
        }
    </script>
    <script>
        (() => {
            const root = document.documentElement;
            const loadingClass = 'is-page-loading';
            const finishLoading = () => root.classList.remove(loadingClass);

            root.classList.add(loadingClass);
            window.addEventListener('load', finishLoading, { once: true });
            window.addEventListener('pageshow', finishLoading);
            window.addEventListener('beforeunload', () => root.classList.add(loadingClass));
        })();
    </script>
    <style>
        :root {
            --msme-green: #13620f;
            --msme-green-dark: #053007;
            --msme-green-deep: #022a05;
            --msme-gold: #fdc714;
            --msme-gold-light: #f3d44d;
            --msme-green-soft: #edf6ec;
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #172033;
            background: #f3f6fb;
        }
        * { box-sizing: border-box; }
        @keyframes msme-page-enter {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes msme-reveal-enter {
            from { opacity: 0; transform: translateY(14px) scale(.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes msme-soft-pulse {
            50% { box-shadow: 0 0 0 5px rgb(19 98 15 / 7%); }
        }
        body { margin: 0; min-height: 100vh; }
        main { animation: msme-page-enter .38s cubic-bezier(.2,.7,.2,1) both; }
        .msme-reveal {
            opacity: 0;
            transform: translateY(14px) scale(.985);
            transition: opacity .42s cubic-bezier(.2,.7,.2,1), transform .42s cubic-bezier(.2,.7,.2,1), box-shadow .22s ease;
        }
        .msme-reveal.is-visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
        a, button, .button, input, select, textarea, .card, .admin-nav-link, .portal-tool-button {
            transition: color .18s ease, background-color .18s ease, border-color .18s ease, box-shadow .18s ease, transform .18s ease, opacity .18s ease;
        }
        a:hover { text-decoration-thickness: 2px; }
        button:not(:disabled):hover, .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgb(5 48 7 / 14%);
        }
        button:not(:disabled):active, .button:active {
            transform: translateY(0) scale(.98);
            box-shadow: none;
        }
        input:focus, select:focus, textarea:focus {
            animation: msme-soft-pulse .32s ease-out;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
            .msme-reveal {
                opacity: 1;
                transform: none;
            }
        }
        .page-loading-overlay { position: fixed; z-index: 9999; inset: 0; display: none; place-items: center; background: rgb(5 48 7 / 94%); color: #fff; }
        html.is-page-loading .page-loading-overlay { display: grid; }
        .page-loader-content { display: grid; justify-items: center; gap: 18px; padding: 24px; text-align: center; }
        .page-loader-emblem { position: relative; display: grid; width: 124px; height: 124px; place-items: center; }
        .page-loader-ring { position: absolute; inset: 0; border: 3px solid rgb(255 255 255 / 24%); border-top-color: #f2bf3b; border-right-color: #63bd8d; border-radius: 50%; animation: page-loader-spin 1.6s linear infinite; }
        .page-loader-logo { width: 88px; height: 88px; border-radius: 50%; background: #fff; object-fit: cover; box-shadow: 0 5px 22px rgb(0 0 0 / 25%); animation: page-loader-pulse 1.8s ease-in-out infinite; }
        .page-loader-copy { display: grid; gap: 5px; }
        .page-loader-copy strong { font-size: 15px; }
        .page-loader-copy small { color: #c8d8e9; font-size: 12px; }
        .page-loader-progress { position: relative; width: 148px; height: 4px; overflow: hidden; border-radius: 999px; background: rgb(255 255 255 / 20%); }
        .page-loader-progress::after { position: absolute; inset: 0 auto 0 0; width: 38%; border-radius: inherit; background: #f2bf3b; content: ""; animation: page-loader-progress 1.5s ease-in-out infinite; }
        @keyframes page-loader-spin { to { transform: rotate(360deg); } }
        @keyframes page-loader-pulse { 50% { transform: scale(.94); } }
        @keyframes page-loader-progress { 0% { transform: translateX(-110%); } 100% { transform: translateX(390%); } }
        @media (prefers-reduced-motion: reduce) {
            .page-loader-ring, .page-loader-logo, .page-loader-progress::after { animation: none; }
            .page-loader-progress::after { width: 100%; opacity: .7; }
        }
        header { background: #fff; border-bottom: 1px solid #e3e9f2; }
        .nav, main { width: min(100% - 32px, 1040px); margin: 0 auto; }
        .nav { min-height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .brand { color: #172033; font-weight: 750; text-decoration: none; font-size: 18px; }
        .nav-links { display: flex; align-items: center; gap: 16px; }
        a { color: var(--msme-green); }
        .nav-links a { text-decoration: none; font-weight: 600; }
        body.public-site header { border-bottom-color: rgb(255 255 255 / 12%); background: var(--msme-green-dark); }
        body.public-site .nav { min-height: 78px; }
        body.public-site .brand.public-brand { display: flex; align-items: center; gap: 11px; color: #fff; font-size: 15px; }
        body.public-site .public-brand-emblem { width: 52px; height: 52px; flex: none; border-radius: 50%; background: #fff; object-fit: cover; }
        body.public-site .public-brand-copy { display: grid; gap: 2px; }
        body.public-site .public-brand-copy strong { font-size: 14px; }
        body.public-site .public-brand-copy small { color: #cfe8cc; font-size: 10px; font-weight: 500; }
        body.public-site .nav-links { gap: 12px; }
        body.public-site .nav-links .public-nav-link { padding: 9px 12px; border: 1px solid transparent; border-radius: 8px; color: #e7eef8; font-size: 13px; }
        body.public-site .nav-links .public-nav-link:hover, body.public-site .nav-links .public-nav-link:focus-visible { border-color: rgb(255 255 255 / 24%); background: rgb(255 255 255 / 8%); outline: none; }
        body.public-site .nav-links .public-nav-primary { border-color: var(--msme-gold); background: var(--msme-gold); color: var(--msme-green-dark); }
        body.public-site .nav-links .public-nav-primary:hover, body.public-site .nav-links .public-nav-primary:focus-visible { border-color: var(--msme-gold-light); background: var(--msme-gold-light); }
        body.public-site main .card { border-top: 3px solid var(--msme-gold); }
        body.public-site input:focus, body.public-site select:focus, body.public-site textarea:focus { border-color: var(--msme-green); outline: 3px solid rgb(19 98 15 / 16%); outline-offset: 1px; }
        main { padding: 48px 0; }
        .card { background: #fff; border: 1px solid #e3e9f2; border-radius: 14px; padding: 28px; box-shadow: 0 8px 26px rgb(22 39 74 / 5%); }
        .narrow { max-width: 480px; margin: 24px auto; }
        h1 { margin: 0 0 10px; font-size: clamp(26px, 4vw, 34px); letter-spacing: -.03em; }
        p { color: #5e6b80; line-height: 1.6; }
        label { display: block; margin: 18px 0 7px; font-weight: 650; font-size: 14px; }
        input, select { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; background: white; font: inherit; }
        input[type="password"], input.password-visible { caret-color: transparent; }
        input[type="password"]::-ms-reveal, input[type="password"]::-ms-clear { display: none; }
        input[type="password"]::-webkit-password-reveal-button,
        input[type="password"]::-webkit-credentials-auto-fill-button { display: none !important; }
        .password-field { position: relative; }
        .password-field input { padding-right: 46px; }
        .password-toggle { position: absolute; top: 50%; right: 8px; display: grid; width: 34px; height: 34px; place-items: center; padding: 0; border: 0; border-radius: 7px; background: transparent; color: #738096; transform: translateY(-50%); transition: none; cursor: pointer; }
        button.password-toggle:hover, button.password-toggle:focus-visible { background: var(--msme-green-soft); color: var(--msme-green); outline: none; transform: translateY(-50%); box-shadow: none; }
        button.password-toggle:active { transform: translateY(-50%); box-shadow: none; }
        .password-toggle svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .password-toggle .password-eye-off { display: none; }
        .password-toggle.is-visible .password-eye { display: none; }
        .password-toggle.is-visible .password-eye-off { display: block; }
        button, .button { display: inline-block; border: 0; border-radius: 8px; padding: 11px 16px; background: var(--msme-green); color: #fff; font: inherit; font-weight: 650; text-decoration: none; cursor: pointer; }
        .secondary { background: var(--msme-green-soft); color: var(--msme-green-dark); }
        form.inline { display: flex; gap: 8px; align-items: center; }
        form.inline select { min-width: 100px; }
        form.inline button { white-space: nowrap; }
        .actions { margin-top: 22px; }
        .message { margin: 16px 0; padding: 12px 14px; border-radius: 8px; background: #e9f7ef; color: #17653a; }
        .errors { margin: 16px 0; color: #a32132; }
        .errors ul { margin: 8px 0; padding-left: 20px; }
        .table-wrap { overflow-x: auto; margin-top: 24px; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 13px 10px; border-bottom: 1px solid #e8edf4; }
        th { color: #5e6b80; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; }
        td { vertical-align: middle; }
        .muted { color: #738096; }
        body > header { position: sticky; top: 0; z-index: 100; transition: background-color .2s ease, backdrop-filter .2s ease; }
        body > header.is-scrolled { backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
        .admin-header, .user-header { background: var(--msme-green-dark); border-bottom: 0; color: #fff; }
        body.public-site > header.is-scrolled, .admin-header.is-scrolled, .user-header.is-scrolled { background: rgb(5 48 7 / 78%); }
        body:not(.public-site) > header.is-scrolled:not(.admin-header):not(.user-header) { background: rgb(255 255 255 / 82%); }
        .admin-nav { width: 100%; max-width: none; min-height: 74px; margin: 0; padding: 0 28px; }
        .admin-nav .brand { display: flex; align-items: center; gap: 12px; color: #fff; }
        .admin-brand-logo { width: 52px; height: 52px; flex: none; border-radius: 50%; background: #fff; object-fit: cover; }
        .admin-brand-copy { display: grid; gap: 2px; }
        .admin-brand-copy strong { font-size: 15px; }
        .admin-brand-copy small { color: #cfe8cc; font-size: 11px; font-weight: 500; }
        .admin-identity { display: flex; align-items: center; gap: 10px; }
        .admin-identity-link { color: inherit; text-decoration: none; }
        .admin-identity-link:hover .admin-identity-copy strong { text-decoration: underline; text-underline-offset: 3px; }
        .admin-identity-link:focus-visible { border-radius: 8px; outline: 2px solid #f3dfa2; outline-offset: 4px; }
        .admin-avatar { display: grid; width: 38px; height: 38px; place-items: center; overflow: hidden; border-radius: 50%; background: #e1eddf; color: var(--msme-green-dark); font-weight: 750; }
        .admin-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .admin-identity-copy { display: grid; gap: 2px; }
        .admin-identity-copy strong { font-size: 13px; }
        .admin-identity-copy small { color: #cfe8cc; font-size: 11px; }
        .admin-layout { display: grid; grid-template-columns: 232px minmax(0, 1fr); min-height: calc(100vh - 74px); }
        .user-layout { display: grid; grid-template-columns: 232px minmax(0, 1fr); min-height: calc(100vh - 74px); }
        .admin-sidebar { position: sticky; top: 74px; display: flex; height: calc(100vh - 74px); min-width: 0; min-height: 0; flex-direction: column; gap: 18px; overflow: hidden; padding: 24px 14px 18px; background: var(--msme-green-deep); color: #dbeada; }
        .admin-sidebar-heading { padding: 0 13px; color: #8eabc9; font-size: 10px; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
        .admin-side-nav { display: grid; min-height: 0; flex: 1; gap: 6px; overflow-y: auto; scrollbar-width: none; }
        .admin-side-nav::-webkit-scrollbar { display: none; }
        .admin-nav-link { display: flex; min-height: 44px; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 9px; color: #dce8f8; font-size: 13px; font-weight: 600; text-decoration: none; transition: background-color .15s ease, color .15s ease, transform .15s ease; }
        .admin-nav-link:hover, .admin-nav-link:focus-visible { background: rgb(255 255 255 / 9%); color: #fff; outline: none; transform: translateX(3px); }
        .admin-nav-link.is-active { background: var(--msme-green); color: #fff; box-shadow: 0 4px 12px rgb(3 18 39 / 18%); }
        .admin-nav-count { margin-left: auto; padding: 2px 7px; border-radius: 999px; background: var(--msme-gold); color: var(--msme-green-dark); font-size: 11px; font-weight: 800; }
        .admin-nav-link svg { width: 19px; height: 19px; flex: none; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .admin-sidebar-footer { margin-top: auto; padding-top: 16px; border-top: 1px solid rgb(220 232 248 / 15%); }
        .admin-sidebar-footer form { margin: 0; }
        .admin-logout { display: flex; width: 100%; align-items: center; gap: 12px; padding: 11px 12px; border: 0; border-radius: 9px; background: transparent; color: #dce8f8; font: inherit; font-size: 13px; font-weight: 600; text-align: left; cursor: pointer; }
        .admin-logout:hover, .admin-logout:focus-visible { background: rgb(255 255 255 / 9%); color: #fff; outline: none; }
        .admin-logout svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .admin-layout main.admin-main { width: auto; max-width: none; min-width: 0; margin: 0; padding: 28px 30px 48px; }
        .user-layout main.user-main { width: auto; max-width: none; min-width: 0; margin: 0; padding: 28px 30px 48px; }
        .admin-main > .card { padding: 24px; }
        .admin-main h1 { font-size: clamp(24px, 3vw, 30px); }
        .admin-main .table-wrap { margin-top: 22px; }
        .admin-main table { min-width: 680px; }
        .admin-main th { padding-top: 11px; padding-bottom: 11px; }
        .admin-main td { font-size: 13px; }
        main.dashboard-main { width: min(100% - 40px, 1360px); padding: 30px 0 50px; }
        .dashboard-shell { display: block; }
        .dashboard { min-width: 0; display: grid; align-content: start; gap: 22px; }
        .dashboard-heading { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; }
        .dashboard-heading h1 { margin-bottom: 4px; font-size: 28px; }
        .dashboard-heading p { margin: 0; font-size: 13px; }
        .dashboard-actions { display: flex; align-items: center; gap: 9px; }
        .period-badge, .sample-badge { border: 1px solid #e1e4e9; border-radius: 9px; padding: 9px 12px; color: #515560; background: #fff; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .sample-badge { border-color: #f1dfb5; background: #fffaf0; color: #8a641c; }
        .dashboard .card { min-width: 0; padding: 18px; border: 1px solid #e7e8eb; border-radius: 13px; box-shadow: 0 2px 7px rgb(24 26 32 / 3%); }
        .profile-summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .profile-summary-grid > div { min-width: 0; display: grid; gap: 5px; }
        .profile-summary-grid span { color: #777b85; font-size: 11px; }
        .profile-summary-grid strong { color: #202127; font-size: 13px; overflow-wrap: anywhere; }
        .profile-summary-grid .profile-summary-wide { grid-column: 1 / -1; }
        .metric-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .metric-card { position: relative; min-height: 126px; }
        .metric-label { color: #6d7079; font-size: 12px; font-weight: 600; }
        .metric-value { margin: 13px 0 8px; color: #191a1e; font-size: clamp(22px, 2.7vw, 30px); line-height: 1; font-weight: 750; letter-spacing: -.04em; }
        .metric-foot { display: flex; align-items: center; gap: 6px; color: #848791; font-size: 11px; }
        .metric-trend { color: #16834c; font-weight: 700; }
        .metric-trend.down { color: #c04a51; }
        .metric-spark { position: absolute; top: 16px; right: 15px; width: 46px; height: 22px; }
        .analytics-grid { display: grid; grid-template-columns: minmax(280px, .8fr) minmax(0, 1.7fr); gap: 14px; }
        .card-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 18px; }
        .card-heading h2 { margin: 0; font-size: 14px; letter-spacing: -.01em; }
        .card-heading p { margin: 5px 0 0; font-size: 11px; }
        .chart-total { color: #17181b; font-size: 20px; font-weight: 700; }
        .gauge-card { min-height: 280px; overflow: hidden; border-color: #17181b !important; background: #17181b; color: #fff; }
        .gauge-card .card-heading p, .gauge-card .gauge-month { color: #9c9da4; }
        .gauge-card .card-heading h2 { color: #fff; }
        .gauge { display: block; width: min(100%, 300px); height: auto; margin: 8px auto 0; }
        .gauge-value { fill: #fff; font-size: 29px; font-weight: 700; text-anchor: middle; }
        .gauge-label { fill: #a6a7ad; font-size: 10px; text-anchor: middle; }
        .gauge-month { font-size: 10px; font-weight: 650; }
        .gauge-range { display: flex; justify-content: space-between; margin-top: -1px; color: #9c9da4; font-size: 10px; }
        .bar-chart-wrap { position: relative; height: 208px; margin-top: 4px; padding: 0 8px 25px 34px; background: repeating-linear-gradient(to bottom, transparent 0, transparent 43px, #eceef1 44px, #eceef1 45px); }
        .bar-axis { position: absolute; inset: 0 auto 25px 0; display: flex; flex-direction: column; justify-content: space-between; color: #888b94; font-size: 9px; }
        .bar-chart { position: absolute; inset: 0 8px 25px 34px; display: grid; grid-template-columns: repeat(14, minmax(5px, 1fr)); align-items: end; gap: clamp(4px, 1.2vw, 12px); }
        .bar { min-height: 12px; border-radius: 4px 4px 0 0; background: #d7d9de; }
        .bar:nth-child(3n) { background: #bfc2c9; }
        .bar.highlight { background: #17181b; }
        .bar-labels { position: absolute; right: 8px; bottom: 0; left: 34px; display: flex; justify-content: space-between; color: #888b94; font-size: 9px; }
        @media (max-width: 900px) { .metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .analytics-grid { grid-template-columns: minmax(0, .9fr) minmax(0, 1.3fr); } .profile-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) { main.dashboard-main { width: min(100% - 24px, 1360px); padding-top: 22px; } .dashboard-heading { align-items: flex-start; flex-direction: column; } .dashboard-actions { flex-wrap: wrap; } .analytics-grid { grid-template-columns: 1fr; } .metric-grid { gap: 9px; } .dashboard .card { padding: 14px; } .metric-value { font-size: 23px; } .metric-spark { width: 36px; right: 11px; } .bar-chart { gap: 4px; } .profile-summary-grid { grid-template-columns: 1fr; } }
        @media (max-width: 820px) { .admin-layout, .user-layout { grid-template-columns: minmax(0, 1fr); } .admin-sidebar { position: static; top: auto; height: auto; flex-direction: row; align-items: center; gap: 8px; overflow: visible; padding: 10px 12px; } .admin-sidebar-heading { display: none; } .admin-sidebar-footer { display: block; flex: none; margin: 0; padding: 0; border: 0; } .admin-sidebar-footer form { width: auto; } .admin-side-nav { display: flex; min-width: 0; min-height: auto; flex: 1; gap: 6px; overflow-x: auto; overflow-y: hidden; } .admin-nav-link { min-height: 40px; flex: none; padding: 9px 11px; } .admin-logout { width: auto; padding: 9px; white-space: nowrap; } .admin-layout main.admin-main, .user-layout main.user-main { padding: 24px 20px 40px; } }
        @media (max-width: 560px) { .nav { align-items: flex-start; padding: 18px 0; } .nav-links { gap: 10px; flex-wrap: wrap; justify-content: flex-end; } .card { padding: 20px; } form.inline { align-items: stretch; flex-direction: column; } .admin-nav { align-items: center; min-height: 68px; padding: 0 14px; } .admin-brand-logo { width: 40px; height: 40px; } .admin-brand-copy strong { font-size: 13px; } .admin-identity-copy { display: none; } .admin-layout main.admin-main, .user-layout main.user-main { padding: 18px 12px 32px; } }
        @media (max-width: 560px) { body.public-site .public-brand-emblem { width: 44px; height: 44px; } body.public-site .public-brand-copy strong { font-size: 12px; } body.public-site .public-brand-copy small { font-size: 9px; } body.public-site .nav-links { gap: 5px; } body.public-site .nav-links .public-nav-link { padding: 8px; font-size: 11px; } }
        .user-portal-tools { position: relative; display: flex; align-items: center; gap: 7px; }
        .portal-tool-button { position: relative; display: grid; width: 38px; height: 38px; place-items: center; padding: 0; border: 1px solid rgb(255 255 255 / 24%); border-radius: 50%; background: rgb(255 255 255 / 9%); color: #fff; cursor: pointer; }
        .portal-tool-button:hover, .portal-tool-button:focus-visible { background: rgb(255 255 255 / 18%); outline: 2px solid #f3dfa2; outline-offset: 2px; }
        .portal-tool-button svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .portal-tool-button .theme-moon-icon { display: none; }
        html[data-portal-theme="dark"] .portal-tool-button .theme-sun-icon { display: none; }
        html[data-portal-theme="dark"] .portal-tool-button .theme-moon-icon { display: block; }
        .notification-count { position: absolute; top: -4px; right: -4px; display: grid; min-width: 18px; height: 18px; place-items: center; padding: 0 4px; border: 2px solid var(--msme-green-dark); border-radius: 12px; background: #e64956; color: #fff; font-size: 10px; font-weight: 750; line-height: 1; }
        .notification-popover { position: absolute; z-index: 20; top: calc(100% + 13px); right: 0; width: min(360px, calc(100vw - 24px)); overflow: hidden; border: 1px solid #dfe6f0; border-radius: 12px; background: #fff; color: #172033; box-shadow: 0 16px 42px rgb(3 18 39 / 25%); }
        .notification-popover[hidden] { display: none; }
        .notification-popover-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 15px; border-bottom: 1px solid #e8edf4; }
        .notification-popover-heading strong { font-size: 14px; }
        .notification-popover-heading a, .notification-popover-footer a { color: var(--msme-green); font-size: 12px; font-weight: 700; text-decoration: none; }
        .notification-popover-mark-read { margin: 0; padding: 8px 15px; border-bottom: 1px solid #e8edf4; text-align: right; }
        .notification-popover-mark-read button { padding: 0; border: 0; background: none; color: var(--msme-green); font: inherit; font-size: 11px; font-weight: 650; cursor: pointer; }
        .notification-popover-list { max-height: 360px; overflow-y: auto; }
        .notification-popover-item { display: flex; gap: 10px; padding: 12px 15px; color: inherit; text-decoration: none; }
        .notification-popover-item + .notification-popover-item { border-top: 1px solid #edf0f5; }
        .notification-popover-item:hover, .notification-popover-item:focus-visible { background: #f3f6fb; outline: none; }
        .notification-popover-item.is-unread { background: #f2f6ff; }
        .notification-popover-item-copy { display: grid; gap: 4px; min-width: 0; }
        .notification-popover-item-copy strong { color: #172033; font-size: 12px; }
        .notification-popover-item-copy span { display: -webkit-box; overflow: hidden; color: #5e6b80; font-size: 11px; line-height: 1.45; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
        .notification-popover-item-copy small { color: #738096; font-size: 10px; }
        .notification-popover-dot, .notification-item-indicator { width: 8px; height: 8px; flex: none; margin-top: 4px; border-radius: 50%; background: #aab4c3; }
        .is-unread .notification-popover-dot, .notification-item.is-unread .notification-item-indicator { background: var(--msme-green); }
        .notification-popover-empty { margin: 0; padding: 20px 15px; color: #738096; font-size: 12px; }
        .notification-popover-footer { padding: 12px 15px; border-top: 1px solid #e8edf4; text-align: center; }
        .account-review-actions { display: flex; gap: 7px; }
        .account-review-actions form { margin: 0; }
        .account-review-actions button { padding: 8px 10px; font-size: 12px; }
        .agency-dashboard-card { width: min(100%, 900px); margin: 0 auto; }
        .agency-dashboard-heading, .notification-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; }
        .agency-dashboard-heading p, .notification-page-heading p { margin: 0; }
        .agency-approved-label { flex: none; padding: 7px 10px; border-radius: 20px; background: #e9f7ef; color: #17653a; font-size: 12px; font-weight: 700; }
        .agency-message-panel { max-width: 640px; margin-top: 28px; padding-top: 22px; border-top: 1px solid #e8edf4; }
        .agency-message-panel h2 { margin: 0; font-size: 18px; }
        .agency-message-panel p { margin: 6px 0 18px; }
        textarea { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; background: #fff; color: #172033; font: inherit; resize: vertical; }
        .notification-page { max-width: 900px; margin: 0 auto; }
        .notification-list { margin-top: 22px; border-top: 1px solid #e8edf4; }
        .notification-item { display: flex; gap: 12px; padding: 16px 8px; border-bottom: 1px solid #e8edf4; color: inherit; text-decoration: none; }
        .notification-item:hover, .notification-item:focus-visible { background: #f3f6fb; outline: none; }
        .notification-item.is-unread { background: #f2f6ff; }
        .notification-item-copy { display: grid; gap: 5px; }
        .notification-item-copy strong { color: #172033; }
        .notification-item-copy span { color: #5e6b80; line-height: 1.5; }
        .notification-item-copy small { color: #738096; font-size: 12px; }
        .notification-empty { padding: 14px 0; }
        html[data-portal-theme="dark"] body.business-owner-portal { color-scheme: dark; background: #0c1625; color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-layout, html[data-portal-theme="dark"] body.business-owner-portal .user-main { background: #0c1625; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .card { border-color: #293950; background: #142135; color: #edf2fb; box-shadow: 0 3px 14px rgb(0 0 0 / 16%); }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main p, html[data-portal-theme="dark"] body.business-owner-portal .user-main .muted, html[data-portal-theme="dark"] body.business-owner-portal .user-main label { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main input, html[data-portal-theme="dark"] body.business-owner-portal .user-main select, html[data-portal-theme="dark"] body.business-owner-portal .user-main textarea { border-color: #40516a; background: #0e1a2b; color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main th, html[data-portal-theme="dark"] body.business-owner-portal .user-main td, html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-list, html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item { border-color: #2b3a50; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item, html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item-copy strong { color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item-copy span, html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item-copy small { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item.is-unread, html[data-portal-theme="dark"] body.business-owner-portal .user-main .notification-item:hover { background: #1c2d45; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .agency-message-panel { border-color: #2b3a50; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .user-welcome-banner:not(.has-background-image) { border-color: #293950; background: linear-gradient(112deg, #1a2c43, #142135); }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .welcome-copy p { color: #c1ccdc; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .welcome-icon { background: #233a58; color: #b8d7fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .user-feature-card { border-color: #315172; background: #152a40; color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .user-feature-card.agencies { border-color: #2d6047; background: #17332a; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .user-feature-card.services { border-color: #66502e; background: #342b1e; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .user-feature-card p { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .profile-summary-grid strong, html[data-portal-theme="dark"] body.business-owner-portal .user-main .metric-value { color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .dashboard-notification-link { color: #edf2fb; border-color: #2b3a50; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .dashboard-notification-copy span, html[data-portal-theme="dark"] body.business-owner-portal .user-main .dashboard-notification-copy small { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .dashboard-notification-link.is-unread, html[data-portal-theme="dark"] body.business-owner-portal .user-main .dashboard-notification-link:hover { background: #1c2d45; }
        html[data-portal-theme="dark"] body.business-owner-portal .notification-popover { border-color: #293950; background: #142135; color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-heading, html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-footer, html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-mark-read { border-color: #2b3a50; }
        html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-heading strong, html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-item-copy strong { color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-item-copy span, html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-item-copy small, html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-empty { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-item + .notification-popover-item { border-color: #2b3a50; }
        html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-item.is-unread, html[data-portal-theme="dark"] body.business-owner-portal .notification-popover-item:hover { background: #1c2d45; }
        html[data-portal-theme="dark"] .admin-layout { background: #0c1625; color: #edf2fb; }
        html[data-portal-theme="dark"] .admin-layout main.admin-main { background: #0c1625; color: #edf2fb; }
        html[data-portal-theme="dark"] .admin-main .card { border-color: #293950; background: #142135; color: #edf2fb; box-shadow: 0 3px 14px rgb(0 0 0 / 16%); }
        html[data-portal-theme="dark"] .admin-main p, html[data-portal-theme="dark"] .admin-main .muted, html[data-portal-theme="dark"] .admin-main label,
        html[data-portal-theme="dark"] .admin-main .admin-metric-label, html[data-portal-theme="dark"] .admin-main .admin-report-metric small,
        html[data-portal-theme="dark"] .admin-main .report-list-note, html[data-portal-theme="dark"] .admin-main .municipality-map-source { color: #b6c2d4; }
        html[data-portal-theme="dark"] .admin-main input, html[data-portal-theme="dark"] .admin-main select, html[data-portal-theme="dark"] .admin-main textarea,
        html[data-portal-theme="dark"] .admin-main .fixed-province { border-color: #40516a; background: #0e1a2b; color: #edf2fb; }
        html[data-portal-theme="dark"] .admin-main th, html[data-portal-theme="dark"] .admin-main td,
        html[data-portal-theme="dark"] .admin-main .admin-activity-table th, html[data-portal-theme="dark"] .admin-main .admin-activity-table td { border-color: #2b3a50; color: #c1ccdc; }
        html[data-portal-theme="dark"] .admin-main .admin-report-metric:nth-child(4n+1),
        html[data-portal-theme="dark"] .admin-main .admin-report-metric:nth-child(4n+2),
        html[data-portal-theme="dark"] .admin-main .admin-report-metric:nth-child(4n+3),
        html[data-portal-theme="dark"] .admin-main .admin-report-metric:nth-child(4n+4) { border-color: #293950; background: #142135; }
        html[data-portal-theme="dark"] .admin-main .admin-report-snapshot span { border-color: #35465e; background: #142135; color: #c1ccdc; }
        html[data-portal-theme="dark"] .admin-main .business-types-section { border-color: #35465e; background: linear-gradient(135deg, #17263d, #1a2c46); }
        html[data-portal-theme="dark"] .admin-main .business-types-header { border-color: #35465e; }
        html[data-portal-theme="dark"] .admin-main .business-types-heading-copy h2,
        html[data-portal-theme="dark"] .admin-main .business-type-card-copy strong,
        html[data-portal-theme="dark"] .admin-main .business-type-card-share { color: #e7eef9; }
        html[data-portal-theme="dark"] .admin-main .business-type-card { border-color: #35465e; background: linear-gradient(145deg, #1b2c44, #17263d); }
        html[data-portal-theme="dark"] .admin-main .business-type-card-count { color: #b6c2d4; }
        html[data-portal-theme="dark"] .admin-main .admin-report-snapshot span,
        html[data-portal-theme="dark"] .admin-main .agency-approved-label { color: #c1ccdc; }
        @media (max-width: 560px) { .user-portal-tools { gap: 5px; } .portal-tool-button { width: 34px; height: 34px; } .notification-popover { right: -48px; } .agency-dashboard-heading, .notification-page-heading { flex-direction: column; } .account-review-actions { align-items: flex-start; flex-direction: column; } }
    </style>
    @yield('head')
</head>
<body class="{{ auth()->check() && auth()->user()->role === 'user' ? 'business-owner-portal' : '' }} {{ ! auth()->check() ? 'public-site' : '' }} {{ request()->routeIs('home') ? 'public-home' : '' }}">
    @php
        $adminLayout = auth()->check() && auth()->user()->isAdmin();
        $userLayout = auth()->check() && auth()->user()->role === 'user';
        $agencyAdminLayout = auth()->check() && auth()->user()->isApprovedAgency();
        $agencyLayout = auth()->check() && auth()->user()->isAgency();
        $portalLayout = $adminLayout || $userLayout || $agencyLayout || $agencyAdminLayout;
        $hasBusinessProfile = $userLayout && isset($profile) && $profile !== null;
        $pendingAccountApprovalCount = $adminLayout
            ? \App\Models\User::query()
                ->where('role', 'user')
                ->where('account_approved', false)
                ->whereNull('account_rejected_at')
                ->count()
            : 0;
        $recentNotifications = $userLayout ? auth()->user()->notifications()->latest()->limit(5)->get() : collect();
        $unreadNotificationCount = $userLayout ? auth()->user()->unreadNotifications()->count() : 0;
        $agencyDisplayName = $agencyLayout || $agencyAdminLayout ? (auth()->user()->agency?->name ?? auth()->user()->name) : null;
    @endphp
    <div class="page-loading-overlay" id="page-loading-overlay" role="status" aria-live="polite">
        <div class="page-loader-content">
            <span class="page-loader-emblem" aria-hidden="true">
                <span class="page-loader-ring"></span>
                <img class="page-loader-logo" src="{{ asset('images/province-of-tarlac-msme-emblem.png') }}" alt="" width="88" height="88">
            </span>
            <span class="page-loader-copy"><strong>MSME Development Council</strong><small>Preparing your Tarlac business portal...</small></span>
            <span class="page-loader-progress" aria-hidden="true"></span>
        </div>
    </div>
    <header class="{{ $adminLayout || $agencyLayout || $agencyAdminLayout ? 'admin-header' : ($userLayout ? 'user-header' : '') }}">
        <nav class="nav {{ $portalLayout ? 'admin-nav' : '' }}" aria-label="Main navigation">
            @if ($portalLayout)
                <a class="brand" href="{{ route('dashboard') }}">
                    <img class="admin-brand-logo" src="{{ asset('images/province-of-tarlac-msme-emblem.png') }}" alt="" aria-hidden="true" width="52" height="52">
                    <span class="admin-brand-copy"><strong>MSME Development Council</strong><small>Tarlac</small></span>
                </a>
            @else
                <a class="brand public-brand" href="{{ auth()->check() ? route('dashboard') : route('home') }}">
                    <img class="public-brand-emblem" src="{{ asset('images/province-of-tarlac-msme-emblem.png') }}" alt="" aria-hidden="true" width="52" height="52">
                    <span class="public-brand-copy"><strong>Province of Tarlac</strong><small>MSME Development Council</small></span>
                </a>
            @endif
            <div class="nav-links">
                @auth
                    @if ($portalLayout)
                        @if ($userLayout)
                            <div class="user-portal-tools">
                                <button class="portal-tool-button notification-toggle" type="button" aria-label="Notifications{{ $unreadNotificationCount ? ', '.$unreadNotificationCount.' unread' : '' }}" aria-expanded="false" aria-controls="notification-popover">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                                    @if ($unreadNotificationCount > 0)
                                        <span class="notification-count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                                    @endif
                                </button>
                                <button id="theme-toggle" class="portal-tool-button" type="button" aria-label="Switch to night mode" aria-pressed="false">
                                    <svg class="theme-sun-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                                    <svg class="theme-moon-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
                                </button>
                                <section id="notification-popover" class="notification-popover" aria-label="Recent notifications" hidden>
                                    <div class="notification-popover-heading">
                                        <strong>Notifications</strong>
                                        <a href="{{ route('notifications.index') }}">View all</a>
                                    </div>
                                    @if ($unreadNotificationCount > 0)
                                        <form class="notification-popover-mark-read" method="POST" action="{{ route('notifications.read-all') }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit">Mark all as read</button>
                                        </form>
                                    @endif
                                    <div class="notification-popover-list">
                                        @forelse ($recentNotifications as $notification)
                                            <a class="notification-popover-item {{ $notification->read_at ? 'is-read' : 'is-unread' }}" href="{{ route('notifications.open', $notification->id) }}">
                                                <span class="notification-popover-dot" aria-hidden="true"></span>
                                                <span class="notification-popover-item-copy">
                                                    <strong>{{ $notification->data['title'] ?? 'Portal notification' }}</strong>
                                                    <span>{{ $notification->data['message'] ?? '' }}</span>
                                                    <small>{{ $notification->data['source_name'] ?? 'MSME Portal' }} · {{ $notification->created_at->diffForHumans() }}</small>
                                                </span>
                                            </a>
                                        @empty
                                            <p class="notification-popover-empty">No notifications yet.</p>
                                        @endforelse
                                    </div>
                                    <div class="notification-popover-footer"><a href="{{ route('notifications.index') }}">Open notification center</a></div>
                                </section>
                            </div>
                        @endif
                        @if ($adminLayout || $agencyLayout || $agencyAdminLayout)
                            <button id="theme-toggle" class="portal-tool-button" type="button" aria-label="Switch to night mode" aria-pressed="false">
                                <svg class="theme-sun-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                                <svg class="theme-moon-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
                            </button>
                        @endif
                        @if ($userLayout && $hasBusinessProfile)
                            <a class="admin-identity admin-identity-link" href="{{ route('business-profile.edit') }}" aria-label="Edit your name, profile picture, and dashboard background">
                        @else
                            <div class="admin-identity" aria-label="Signed in as {{ $agencyLayout || $agencyAdminLayout ? $agencyDisplayName : auth()->user()->name }}, {{ $adminLayout ? 'Administrator' : ($agencyAdminLayout ? 'Agency Administrator' : ($agencyLayout ? 'Agency representative' : 'Business Owner')) }}">
                        @endif
                            <span class="admin-avatar" aria-hidden="true">
                                @if ($userLayout && auth()->user()->profile_picture_path)
                                    <img src="{{ route('business-profile.image', ['imageType' => 'profile']) }}" alt="">
                                @else
                                    {{ strtoupper(substr($agencyLayout || $agencyAdminLayout ? $agencyDisplayName : auth()->user()->name, 0, 1)) }}
                                @endif
                            </span>
                            <span class="admin-identity-copy"><strong>{{ $agencyLayout || $agencyAdminLayout ? $agencyDisplayName : auth()->user()->name }}</strong><small>{{ $adminLayout ? 'Administrator' : ($agencyAdminLayout ? 'Agency Administrator' : ($agencyLayout ? 'Agency representative' : 'Business Owner')) }}</small></span>
                        @if ($userLayout && $hasBusinessProfile)
                            </a>
                        @else
                            </div>
                        @endif
                    @else
                        <a href="{{ route('dashboard') }}">Dashboard</a>
                        <span class="muted">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="secondary" type="submit">Log out</button>
                        </form>
                    @endif
                @else
                    <a class="public-nav-link" href="{{ route('login') }}">Log in</a>
                    <a class="public-nav-link public-nav-primary" href="{{ route('register') }}">Create account</a>
                @endauth
            </div>
        </nav>
    </header>
    @if ($portalLayout)
        <div class="{{ $adminLayout || $agencyLayout || $agencyAdminLayout ? 'admin-layout' : 'user-layout' }}">
            <aside class="admin-sidebar" aria-label="{{ $adminLayout ? 'Administrator menu' : ($agencyLayout || $agencyAdminLayout ? 'Agency menu' : 'Business owner menu') }}">
                <div class="admin-sidebar-heading">{{ $adminLayout ? 'Administration' : ($agencyLayout ? 'Agency account' : ($agencyAdminLayout ? 'Agency Administration' : 'My Business')) }}</div>
                <nav class="admin-side-nav" aria-label="{{ $adminLayout ? 'Administrator navigation' : ($agencyLayout || $agencyAdminLayout ? 'Agency navigation' : 'Business owner navigation') }}">
                    @if ($adminLayout)
                        <a class="admin-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
                            <span>Dashboard</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.businesses.*') ? 'is-active' : '' }}" href="{{ route('admin.businesses.index') }}" @if (request()->routeIs('admin.businesses.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/></svg>
                            <span>MSME Management</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.agencies.*') ? 'is-active' : '' }}" href="{{ route('admin.agencies.index') }}" @if (request()->routeIs('admin.agencies.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/></svg>
                            <span>Agency Management</span>
                        </a>
                        <a class="admin-nav-link" href="{{ route('dashboard') }}#admin-report-heading">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5M4 19h17M8 15l4-4 3 2 5-7"/><path d="M17 6h3v3"/></svg>
                            <span>Reports &amp; Analytics</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.users.index') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.index')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"/></svg>
                            <span>User Administration</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.users.approvals') ? 'is-active' : '' }}" href="{{ route('admin.users.approvals') }}" @if (request()->routeIs('admin.users.approvals')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 3 7v5c0 5 3.8 8 9 9 5.2-1 9-4 9-9V7l-9-4Z"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                            <span>Account Approvals</span>
                            @if ($pendingAccountApprovalCount > 0)
                                <span class="admin-nav-count" aria-label="{{ $pendingAccountApprovalCount }} pending accounts">{{ $pendingAccountApprovalCount }}</span>
                            @endif
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.agency-accounts.*') ? 'is-active' : '' }}" href="{{ route('admin.agency-accounts.index') }}" @if (request()->routeIs('admin.agency-accounts.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/></svg>
                            <span>Agency Account Approvals</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('admin.notifications.*') ? 'is-active' : '' }}" href="{{ route('admin.notifications.create') }}" @if (request()->routeIs('admin.notifications.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                            <span>Send Notifications</span>
                        </a>
                    @elseif ($agencyAdminLayout)
                        <a class="admin-nav-link {{ request()->routeIs('agency-admin.dashboard') ? 'is-active' : '' }}" href="{{ route('agency-admin.dashboard') }}">
                            <span>Dashboard</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('agency-admin.services.*') ? 'is-active' : '' }}" href="{{ route('agency-admin.services.index') }}">
                            <span>Services</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('agency-admin.referrals.*') ? 'is-active' : '' }}" href="{{ route('agency-admin.referrals.index') }}">
                            <span>Referrals</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('agency-admin.assistance.*') ? 'is-active' : '' }}" href="{{ route('agency-admin.assistance.index') }}">
                            <span>Assistance Records</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('agency-admin.reports*') ? 'is-active' : '' }}" href="{{ route('agency-admin.reports') }}">
                            <span>Reports</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('agency.dashboard') ? 'is-active' : '' }}" href="{{ route('agency.dashboard') }}">
                            <span>Agency Communications</span>
                        </a>
                    @elseif ($agencyLayout)
                        <a class="admin-nav-link {{ request()->routeIs('agency.dashboard') ? 'is-active' : '' }}" href="{{ route('agency.dashboard') }}" @if (request()->routeIs('agency.dashboard')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
                            <span>Agency Dashboard</span>
                        </a>
                    @else
                        <a class="admin-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
                            <span>Dashboard</span>
                        </a>
                        <a class="admin-nav-link {{ request()->routeIs('business-profile.create', 'business-profile.show', 'business-profile.edit') ? 'is-active' : '' }}" href="{{ $hasBusinessProfile ? route('business-profile.show') : route('business-profile.create') }}" @if (request()->routeIs('business-profile.create', 'business-profile.show', 'business-profile.edit')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/></svg>
                            <span>My Business Profile</span>
                        </a>
                        @if ($hasBusinessProfile)
                            <a class="admin-nav-link {{ request()->routeIs('business-needs.*') ? 'is-active' : '' }}" href="{{ route('business-needs.index') }}" @if (request()->routeIs('business-needs.*')) aria-current="page" @endif>
                                <span>Business Needs</span>
                            </a>
                            <a class="admin-nav-link {{ request()->routeIs('business-support.recommendations', 'business-support.service') ? 'is-active' : '' }}" href="{{ route('business-support.recommendations') }}" @if (request()->routeIs('business-support.recommendations', 'business-support.service')) aria-current="page" @endif>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>
                                <span>Recommended Programs</span>
                            </a>
                            <a class="admin-nav-link {{ request()->routeIs('business-support.referrals.*') ? 'is-active' : '' }}" href="{{ route('business-support.referrals.index') }}" @if (request()->routeIs('business-support.referrals.*')) aria-current="page" @endif>
                                <span>My Referrals</span>
                            </a>
                            <a class="admin-nav-link {{ request()->routeIs('business-support.assistance*') ? 'is-active' : '' }}" href="{{ route('business-support.assistance.index') }}" @if (request()->routeIs('business-support.assistance*')) aria-current="page" @endif>
                                <span>Assistance History</span>
                            </a>
                            <a class="admin-nav-link {{ request()->routeIs('business-support.reports') ? 'is-active' : '' }}" href="{{ route('business-support.reports') }}" @if (request()->routeIs('business-support.reports')) aria-current="page" @endif>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/></svg>
                                <span>Reports &amp; Certifications</span>
                            </a>
                            <a class="admin-nav-link {{ request()->routeIs('business-support.agencies') ? 'is-active' : '' }}" href="{{ route('business-support.agencies') }}" @if (request()->routeIs('business-support.agencies')) aria-current="page" @endif>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/></svg>
                                <span>Agency Support</span>
                            </a>
                        @endif
                    @endif
                </nav>
                <div class="admin-sidebar-footer">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="admin-logout" type="submit">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
                            <span>Log out</span>
                        </button>
                    </form>
                </div>
            </aside>
    @endif
    <main class="{{ $adminLayout || $agencyLayout || $agencyAdminLayout ? 'admin-main' : ($userLayout ? 'user-main' : '') }} {{ $mainClass ?? '' }}">
        @if (session('status'))
            <div class="message" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    @if ($portalLayout)
        </div>
    @endif
    @if ($userLayout)
        <script>
            (() => {
                const root = document.documentElement;
                const button = document.getElementById('theme-toggle');
                const notificationButton = document.querySelector('.notification-toggle');
                const notificationPopover = document.getElementById('notification-popover');
                const themeKey = 'msme-owner-theme';

                const setTheme = (theme) => {
                    root.dataset.portalTheme = theme;
                    window.localStorage.setItem(themeKey, theme);
                    button.setAttribute('aria-pressed', String(theme === 'dark'));
                    button.setAttribute('aria-label', theme === 'dark' ? 'Switch to bright mode' : 'Switch to night mode');
                };

                setTheme(root.dataset.portalTheme === 'dark' ? 'dark' : 'light');

                button.addEventListener('click', () => {
                    setTheme(root.dataset.portalTheme === 'dark' ? 'light' : 'dark');
                });

                notificationButton.addEventListener('click', () => {
                    const isExpanded = notificationButton.getAttribute('aria-expanded') === 'true';
                    notificationButton.setAttribute('aria-expanded', String(! isExpanded));
                    notificationPopover.hidden = isExpanded;
                });

                document.addEventListener('click', (event) => {
                    if (! notificationPopover.contains(event.target) && ! notificationButton.contains(event.target)) {
                        notificationPopover.hidden = true;
                        notificationButton.setAttribute('aria-expanded', 'false');
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && ! notificationPopover.hidden) {
                        notificationPopover.hidden = true;
                        notificationButton.setAttribute('aria-expanded', 'false');
                        notificationButton.focus();
                    }
                });
            })();
        </script>
    @endif
    @if ($adminLayout || $agencyLayout || $agencyAdminLayout)
        <script>
            (() => {
                const root = document.documentElement;
                const button = document.getElementById('theme-toggle');
                const themeKey = 'msme-owner-theme';

                const setTheme = (theme) => {
                    root.dataset.portalTheme = theme;
                    window.localStorage.setItem(themeKey, theme);
                    button.setAttribute('aria-pressed', String(theme === 'dark'));
                    button.setAttribute('aria-label', theme === 'dark' ? 'Switch to bright mode' : 'Switch to night mode');
                };

                setTheme(root.dataset.portalTheme === 'dark' ? 'dark' : 'light');

                button.addEventListener('click', () => {
                    setTheme(root.dataset.portalTheme === 'dark' ? 'light' : 'dark');
                });
            })();
        </script>
    @endif
    <script>
        (() => {
            const header = document.querySelector('body > header');
            if (header) {
                const updateHeaderTransparency = () => {
                    header.classList.toggle('is-scrolled', window.scrollY > 8);
                };

                window.addEventListener('scroll', updateHeaderTransparency, { passive: true });
                updateHeaderTransparency();
            }

            const revealTargets = document.querySelectorAll(
                'main .card, main section, main article, .dashboard-heading, .metric-card, .profile-summary-grid, .analytics-grid, .home-benefit, .home-privacy, .user-welcome-banner, .user-feature-card, .admin-sidebar, .admin-sidebar-heading, .admin-nav-link, .admin-sidebar-footer'
            );
            const chartTargets = document.querySelectorAll(
                '.size-donut, .assistance-status-donut, .assistance-donut, .municipality-map, .municipality-bar, .needs-bar, .report-bar, .business-type-card-bar'
            );

            revealTargets.forEach((element) => element.classList.add('msme-reveal'));
            chartTargets.forEach((element, index) => {
                element.classList.add('msme-chart');
                element.style.setProperty('--chart-delay', `${Math.min(index, 6) * 70}ms`);
                element.querySelectorAll('path').forEach((path, pathIndex) => {
                    path.style.setProperty('--chart-path-delay', `${Math.min(pathIndex, 16) * 22}ms`);
                });
            });

            if (! ('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                revealTargets.forEach((element) => element.classList.add('is-visible'));
                chartTargets.forEach((element) => element.classList.add('is-visible'));
                return;
            }

            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: .08, rootMargin: '0px 0px -24px' });

            revealTargets.forEach((element, index) => {
                element.style.transitionDelay = `${Math.min(index % 6, 5) * 35}ms`;
                revealObserver.observe(element);
            });
            chartTargets.forEach((element) => revealObserver.observe(element));
        })();
    </script>
    <script>
        (() => {
            document.querySelectorAll('.password-toggle').forEach((button) => {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                if (! input) {
                    return;
                }

                button.addEventListener('click', () => {
                    const isVisible = input.type === 'text';
                    input.type = isVisible ? 'password' : 'text';
                    input.classList.toggle('password-visible', ! isVisible);
                    button.classList.toggle('is-visible', ! isVisible);
                    button.setAttribute('aria-pressed', String(! isVisible));
                    button.setAttribute('aria-label', isVisible ? (input.id === 'password_confirmation' ? 'Show confirmed password' : 'Show password') : 'Hide password');
                });
            });
        })();
    </script>
</body>
</html>
