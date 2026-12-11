@extends('layouts.app', ['title' => auth()->user()->isAdmin() ? 'Administrator Dashboard' : 'Business dashboard', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .business-dashboard { display: grid; gap: 18px; }
        .business-dashboard .card { padding: clamp(18px, 3vw, 26px); }
        .business-dashboard-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; }
        .business-dashboard-heading h2, .business-dashboard h2 { margin: 0; font-size: 18px; }
        .business-dashboard-heading p, .business-dashboard .section-intro { margin: 7px 0 0; font-size: 13px; }
        .owner-dashboard-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .owner-dashboard-metric { display: grid; align-content: start; gap: 7px; padding: 18px; border: 1px solid #e3e9f2; border-radius: 12px; background: #fff; text-decoration: none; }
        .owner-dashboard-metric span { color: #64738a; font-size: 12px; }
        .owner-dashboard-metric strong { color: #17345e; font-size: 25px; }
        .owner-dashboard-recommendations { display: grid; gap: 12px; }
        .owner-dashboard-recommendations h2 { margin: 0; font-size: 18px; }
        .owner-dashboard-program { display: flex; justify-content: space-between; gap: 14px; padding: 13px 0; border-top: 1px solid #e8edf4; }
        .owner-dashboard-program strong { font-size: 13px; }
        .owner-dashboard-program small { display: block; margin-top: 4px; color: #64738a; font-size: 11px; }
        .owner-dashboard-recommendations .empty-note { margin: 0; color: #64738a; font-size: 13px; }
        .enterprise-tag, .coming-soon-tag, .pathway-tags span, .support-list span { display: inline-flex; align-items: center; border-radius: 999px; padding: 7px 11px; background: #eaf0ff; color: #28479f; font-size: 12px; font-weight: 700; }
        .enterprise-tag { white-space: nowrap; }
        .business-dashboard-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .stage-roadmap { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 18px 0 0; padding: 0; list-style: none; }
        .stage-roadmap li { display: grid; align-content: start; gap: 8px; padding: 14px; border: 1px solid #e3e9f2; border-radius: 11px; }
        .stage-roadmap strong { font-size: 13px; }
        .stage-roadmap small, .business-dashboard .note { color: #6b778b; font-size: 12px; line-height: 1.5; }
        .stage-number { display: grid; width: 25px; height: 25px; place-items: center; border-radius: 50%; background: #eef1f7; color: #46546b; font-size: 12px; font-weight: 700; }
        .self-evaluation-card { display: grid; align-content: start; gap: 12px; }
        .self-evaluation-card .button { justify-self: start; }
        .coming-soon-tag { background: #fff3dc; color: #865a12; }
        .recommendation-next-step { margin: 16px 0; padding: 15px; border-left: 3px solid #6884dc; border-radius: 8px; background: #f5f7fc; }
        .recommendation-next-step strong { display: block; margin-bottom: 5px; font-size: 14px; }
        .pathway-tags, .support-list { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0 0; padding: 0; list-style: none; }
        .support-card-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-top: 16px; }
        .support-card { padding: 16px; border: 1px solid #e3e9f2; border-radius: 11px; }
        .support-card h3 { margin: 0; font-size: 14px; }
        .support-card p { margin: 7px 0 0; font-size: 12px; line-height: 1.5; }
        .support-list span { background: #f0f3f8; color: #4a566a; font-weight: 600; }
        .support-list a { display: inline-flex; align-items: center; gap: 8px; min-height: 48px; padding: 6px 10px; border: 1px solid #e3e9f2; border-radius: 10px; background: #fff; color: #34425a; font-size: 12px; font-weight: 600; text-decoration: none; }
        .support-list a:hover, .support-list a:focus-visible { border-color: #6884dc; color: #28479f; }
        .support-list a img { width: 42px; height: 34px; object-fit: contain; }
        .support-list a span { padding: 0; border-radius: 0; background: transparent; color: inherit; font-size: inherit; font-weight: inherit; }
        .support-list a span small { display: block; max-width: 190px; margin-top: 3px; color: #738096; font-size: 10px; font-weight: 400; line-height: 1.4; }
        .reports-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-top: 16px; }
        .report-action { display: grid; align-content: start; gap: 10px; min-width: 0; padding: 16px; border: 1px solid #e3e9f2; border-radius: 11px; }
        .report-action h3 { margin: 0; font-size: 14px; }
        .report-action p { margin: 0; font-size: 12px; line-height: 1.5; }
        .report-format { display: flex; gap: 14px; align-items: center; margin-top: 2px; }
        .report-format label { display: inline-flex; margin: 0; align-items: center; gap: 6px; color: #34425a; font-size: 12px; }
        .report-format input { width: auto; margin: 0; accent-color: var(--msme-green); }
        .report-action .button { width: fit-content; margin-top: 4px; font-size: 12px; }
        .qualifier-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 14px 0 0; padding: 0; list-style: none; }
        .qualifier-list li { padding: 12px; border: 1px solid #e3e9f2; border-radius: 9px; color: #34425a; font-size: 12px; line-height: 1.45; }
        .admin-report { display: grid; gap: 17px; }
        .admin-report > h2 { margin: 0; font-size: 19px; }
        .admin-report > p { margin: -12px 0 0; font-size: 13px; }
        .admin-report-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .admin-report-metric { display: grid; min-height: 135px; align-content: space-between; gap: 10px; overflow: hidden; }
        .admin-report-metric:nth-child(4n+1) { background: #e8f4ff; }
        .admin-report-metric:nth-child(4n+2) { background: #e8f7ef; }
        .admin-report-metric:nth-child(4n+3) { background: #fff3e0; }
        .admin-report-metric:nth-child(4n+4) { background: #f3edff; }
        .admin-metric-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .admin-metric-icon { display: grid; width: 35px; height: 35px; place-items: center; border-radius: 10px; background: rgb(255 255 255 / 75%); color: #2867a7; }
        .admin-metric-icon svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .admin-report-metric:nth-child(4n+2) .admin-metric-icon { color: #16835d; }
        .admin-report-metric:nth-child(4n+3) .admin-metric-icon { color: #c17a16; }
        .admin-report-metric:nth-child(4n+4) .admin-metric-icon { color: #7950b4; }
        .admin-metric-label, .admin-report-metric small, .report-list-note { color: #68758a; font-size: 11px; }
        .admin-report-metric strong { font-size: clamp(20px, 2.4vw, 27px); line-height: 1.12; overflow-wrap: anywhere; }
        .admin-report-metric small { font-size: 11px; }
        .admin-report-snapshot { display: flex; flex-wrap: wrap; gap: 8px; }
        .admin-report-snapshot span { padding: 7px 10px; border: 1px solid #e1e8f1; border-radius: 999px; background: #fff; color: #64738a; font-size: 11px; font-weight: 600; }
        .admin-highlight-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; }
        .admin-report-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; }
        .admin-report-section { min-height: 100%; }
        .admin-report-section h2 { margin: 0; font-size: 15px; }
        .business-types-section { grid-column: 1 / -1; overflow: hidden; background: linear-gradient(135deg, #f8fbff, #eff5ff); }
        .business-types-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 15px; border-bottom: 1px solid #e0e8f3; }
        .business-types-title { display: flex; min-width: 0; align-items: center; gap: 13px; }
        .business-types-title-icon { display: grid; width: 48px; height: 48px; flex: none; place-items: center; border-radius: 13px; background: #123d79; color: #fff; box-shadow: 0 4px 10px rgb(18 61 121 / 18%); }
        .business-types-title-icon svg { width: 25px; height: 25px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 2; }
        .business-types-heading-copy h2 { margin: 0; color: #17345e; font-size: 20px; font-weight: 800; }
        .business-types-heading-copy p { margin: 4px 0 0; color: #68758a; font-size: 12px; line-height: 1.4; }
        .business-types-total { display: inline-flex; flex: none; align-items: center; gap: 7px; padding: 9px 13px; border-radius: 999px; background: #e2f5ee; color: #16835d; font-size: 12px; font-weight: 750; white-space: nowrap; }
        .business-types-total.is-empty { background: #edf1f7; color: #68758a; }
        .business-types-total svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 2; }
        .business-types-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-top: 17px; }
        .business-type-card { display: grid; min-width: 0; min-height: 225px; align-content: space-between; gap: 19px; padding: 17px; border: 1px solid #e1e8f1; border-radius: 17px; background: linear-gradient(145deg, #fff, #f4f8ff); box-shadow: 0 5px 13px rgb(29 53 89 / 5%); }
        .business-type-card-top { display: flex; min-width: 0; align-items: center; gap: 12px; }
        .business-type-card-icon { display: grid; width: 58px; height: 58px; flex: none; place-items: center; border-radius: 50%; background: #0876d9; color: #fff; box-shadow: 0 5px 12px rgb(8 118 217 / 20%); }
        .business-type-card-icon svg { width: 30px; height: 30px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .business-type-card.type-corporation .business-type-card-icon { background: #20a766; box-shadow: 0 5px 12px rgb(32 167 102 / 20%); }
        .business-type-card.type-partnership .business-type-card-icon { background: #6841d9; box-shadow: 0 5px 12px rgb(104 65 217 / 20%); }
        .business-type-card.type-cooperative .business-type-card-icon { background: #278b91; box-shadow: 0 5px 12px rgb(39 139 145 / 20%); }
        .business-type-card-copy { display: grid; min-width: 0; gap: 4px; }
        .business-type-card-copy strong { color: #17345e; font-size: 14px; line-height: 1.3; overflow-wrap: anywhere; }
        .business-type-card-copy small { color: #68758a; font-size: 11px; line-height: 1.35; }
        .business-type-card-share { color: #17345e; font-size: clamp(42px, 5vw, 61px); font-weight: 850; letter-spacing: -.055em; line-height: 1; text-align: center; }
        .business-type-card-share span { font-size: .58em; letter-spacing: -.03em; }
        .business-type-card-footer { display: grid; gap: 8px; }
        .business-type-card-bar { height: 11px; overflow: hidden; border-radius: 999px; background: #dfe8f7; }
        .business-type-card-bar span { display: block; height: 100%; border-radius: inherit; background: #0876d9; }
        .business-type-card.type-corporation .business-type-card-bar span { background: #20a766; }
        .business-type-card.type-partnership .business-type-card-bar span { background: #6841d9; }
        .business-type-card.type-cooperative .business-type-card-bar span { background: #278b91; }
        .business-type-card-count { color: #68758a; font-size: 10px; text-align: right; }
        @media (max-width: 760px) { .business-types-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) { .business-types-header { align-items: flex-start; flex-direction: column; } .business-types-grid { grid-template-columns: 1fr; } }
        .report-list-note { margin: 6px 0 12px; line-height: 1.5; }
        .municipality-list { display: grid; gap: 9px; margin: 12px 0 0; padding: 0; list-style: none; }
        .municipality-list li { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 3px 12px; font-size: 12px; }
        .municipality-list strong { font-size: 12px; }
        .municipality-list small { color: #68758a; font-size: 10px; }
        .municipality-bar { grid-column: 1 / -1; height: 6px; overflow: hidden; border-radius: 999px; background: #edf1f7; }
        .municipality-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #347bd1, #70afe8); }
        .municipality-map-layout { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(135px, .9fr); align-items: center; gap: 12px; }
        .municipality-map-layout > div:first-child { padding: 8px; border-radius: 12px; background: #f5f9fe; }
        .municipality-map { width: 100%; max-height: 270px; overflow: visible; }
        .municipality-map path { stroke: #fff; stroke-linejoin: round; stroke-width: 1.25; vector-effect: non-scaling-stroke; }
        .municipality-map path:hover, .municipality-map path:focus { filter: brightness(.9); outline: none; }
        .municipality-map-key { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-top: 9px; color: #68758a; font-size: 10px; }
        .municipality-map-key span { display: inline-flex; align-items: center; gap: 4px; }
        .municipality-map-key i { width: 12px; height: 9px; flex: none; border-radius: 2px; }
        .municipality-map-source { display: block; margin-top: 9px; color: #7a8799; font-size: 9px; line-height: 1.4; }
        .assistance-status-layout { display: grid; grid-template-columns: minmax(110px, .75fr) minmax(0, 1.25fr); align-items: center; gap: 18px; min-height: 170px; }
        .assistance-status-donut { position: relative; display: grid; width: min(100%, 150px); aspect-ratio: 1; place-items: center; justify-self: center; border-radius: 50%; background: var(--status-chart); }
        .assistance-status-donut::before { position: absolute; inset: 22%; border-radius: 50%; background: #fff; content: ""; }
        .assistance-status-center { z-index: 1; display: grid; gap: 3px; text-align: center; }
        .assistance-status-center strong { font-size: 22px; }
        .assistance-status-center small { color: #68758a; font-size: 10px; }
        .assistance-status-legend { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
        .assistance-status-legend li { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 5px 9px; font-size: 11px; }
        .assistance-status-label { display: flex; align-items: center; gap: 7px; }
        .assistance-status-swatch { width: 9px; height: 9px; flex: none; border-radius: 50%; background: #347bd1; }
        .assistance-status-swatch.no-report { background: #f2ad32; }
        .assistance-status-legend small { grid-column: 2; color: #68758a; font-size: 10px; text-align: right; }
        .needs-list { display: grid; gap: 12px; margin: 15px 0 0; padding: 0; list-style: none; }
        .needs-list li { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 6px 12px; font-size: 12px; }
        .needs-list strong { font-size: 12px; }
        .needs-bar { grid-column: 1 / -1; height: 7px; overflow: hidden; border-radius: 999px; background: #edf1f7; }
        .needs-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #e6a32b, #f3cb68); }
        .report-list { display: grid; gap: 5px; margin: 0; padding: 0; list-style: none; }
        .report-list li { padding: 7px 0; border-bottom: 1px solid #edf0f5; }
        .report-list li:last-child { border-bottom: 0; }
        .report-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 12px; font-size: 12px; }
        .report-row-copy { display: grid; min-width: 0; gap: 6px; }
        .report-row-copy > span { overflow-wrap: anywhere; }
        .report-row strong { min-width: 24px; text-align: right; }
        .report-bar { height: 7px; overflow: hidden; border-radius: 999px; background: #edf1f7; }
        .report-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #347bd1, #55a3ed); }
        .size-donut, .assistance-status-donut, .assistance-donut {
            opacity: .2;
            transform: scale(.72) rotate(-35deg);
            transition: opacity .45s ease, transform .7s cubic-bezier(.2,.7,.2,1), filter .2s ease;
            transition-delay: var(--chart-delay, 0ms);
        }
        .size-donut.is-visible, .assistance-status-donut.is-visible, .assistance-donut.is-visible {
            opacity: 1;
            transform: scale(1) rotate(0);
        }
        .size-donut.is-visible:hover, .size-donut.is-visible:focus-visible,
        .assistance-status-donut.is-visible:hover, .assistance-status-donut.is-visible:focus-visible,
        .assistance-donut.is-visible:hover, .assistance-donut.is-visible:focus-visible {
            transform: scale(1.06);
            filter: drop-shadow(0 8px 12px rgb(3 32 7 / 22%));
            outline: none;
        }
        .municipality-bar > span, .needs-bar > span, .report-bar > span, .business-type-card-bar > span {
            transform: scaleX(0);
            transform-origin: left center;
            transition: transform .75s cubic-bezier(.2,.7,.2,1), filter .2s ease;
            transition-delay: var(--chart-delay, 0ms);
        }
        .municipality-bar.is-visible > span, .needs-bar.is-visible > span, .report-bar.is-visible > span, .business-type-card-bar.is-visible > span {
            transform: scaleX(1);
        }
        .municipality-list li, .needs-list li, .report-list li, .business-type-card {
            transition: background-color .18s ease, box-shadow .18s ease, transform .18s ease;
        }
        .municipality-list li:hover, .needs-list li:hover, .report-list li:hover {
            position: relative;
            z-index: 1;
            padding: 5px 7px;
            border-radius: 8px;
            background: #fff8e8;
            box-shadow: 0 4px 12px rgb(5 48 7 / 10%);
            transform: translateY(-2px);
        }
        .municipality-list li:hover .municipality-bar > span,
        .needs-list li:hover .needs-bar > span,
        .report-list li:hover .report-bar > span {
            filter: brightness(.92) saturate(1.25);
        }
        .business-type-card:hover, .business-type-card:focus-within {
            box-shadow: 0 11px 24px rgb(29 53 89 / 14%);
            transform: translateY(-3px);
        }
        .business-type-card:hover .business-type-card-bar > span,
        .business-type-card:focus-within .business-type-card-bar > span {
            filter: brightness(.92) saturate(1.2);
        }
        .municipality-map path {
            opacity: 0;
            transform: scale(.94);
            transform-box: fill-box;
            transform-origin: center;
            transition: opacity .35s ease, transform .5s cubic-bezier(.2,.7,.2,1), filter .2s ease;
            transition-delay: var(--chart-path-delay, 0ms);
        }
        .municipality-map.is-visible path {
            opacity: 1;
            transform: scale(1);
        }
        .municipality-map.is-visible path:hover, .municipality-map.is-visible path:focus {
            filter: brightness(.82) saturate(1.3) drop-shadow(0 2px 2px rgb(3 32 7 / 30%));
            transform: scale(1.07);
            outline: none;
        }
        .size-chart-layout { display: grid; grid-template-columns: minmax(130px, .75fr) minmax(0, 1.25fr); align-items: center; gap: 18px; min-height: 185px; }
        .size-donut { position: relative; display: grid; width: min(100%, 170px); aspect-ratio: 1; place-items: center; justify-self: center; border-radius: 50%; background: var(--donut-chart); }
        .size-donut::before { position: absolute; inset: 23%; border-radius: 50%; background: #fff; content: ""; }
        .size-donut-center { z-index: 1; display: grid; gap: 3px; text-align: center; }
        .size-donut-center strong { font-size: 23px; }
        .size-donut-center small { color: #68758a; font-size: 10px; }
        .size-legend { display: grid; gap: 11px; margin: 0; padding: 0; list-style: none; }
        .size-legend li { display: flex; justify-content: space-between; align-items: center; gap: 9px; font-size: 12px; }
        .size-legend-label { display: flex; align-items: center; gap: 8px; }
        .size-legend-dot { width: 10px; height: 10px; flex: none; border-radius: 50%; }
        .admin-bottom-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr); gap: 15px; }
        .admin-activity-section h2, .admin-dashboard-actions h2 { margin: 0; font-size: 15px; }
        .admin-activity-note { margin: 6px 0 0; color: #68758a; font-size: 11px; line-height: 1.5; }
        .admin-activity-table-wrap { overflow-x: auto; margin-top: 12px; }
        .admin-activity-table { width: 100%; min-width: 520px; border-collapse: collapse; text-align: left; }
        .admin-activity-table th { padding: 8px 7px; border-bottom: 1px solid #e8edf4; color: #68758a; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .admin-activity-table td { padding: 9px 7px; border-bottom: 1px solid #edf0f5; color: #34425a; font-size: 11px; vertical-align: top; }
        .admin-activity-table tr:last-child td { border-bottom: 0; }
        .admin-activity-time { display: grid; gap: 3px; white-space: nowrap; }
        .admin-activity-time strong { font-size: 10px; }
        .admin-activity-time small { color: #68758a; font-size: 10px; }
        .admin-activity-record { max-width: 175px; overflow-wrap: anywhere; }
        .admin-activity-empty { padding: 20px 8px !important; color: #68758a !important; text-align: center; }
        .admin-dashboard-action-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-top: 14px; }
        .admin-dashboard-action { display: grid; min-height: 112px; align-content: start; justify-items: center; gap: 8px; padding: 12px 7px; border: 1px solid #dce8f5; border-radius: 11px; background: #eaf4ff; color: #2b5b91; text-align: center; text-decoration: none; transition: transform .15s ease, box-shadow .15s ease; }
        .admin-dashboard-action:hover, .admin-dashboard-action:focus-visible { transform: translateY(-2px); box-shadow: 0 5px 12px rgb(22 39 74 / 8%); outline: 2px solid #8db4df; outline-offset: 1px; }
        .admin-dashboard-action:nth-child(2) { border-color: #c8e5d1; background: #effaf3; color: #1d7c58; }
        .admin-dashboard-action:nth-child(3) { border-color: #f0dfc2; background: #fff8eb; color: #9c6915; }
        .admin-dashboard-action:nth-child(4) { border-color: #e3d8f6; background: #f5f0ff; color: #7453aa; }
        .admin-dashboard-action-icon { display: grid; width: 37px; height: 37px; place-items: center; }
        .admin-dashboard-action-icon svg { width: 27px; height: 27px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .admin-dashboard-action strong { font-size: 11px; line-height: 1.3; }
        .admin-dashboard-action small { color: inherit; font-size: 9px; line-height: 1.3; opacity: .8; }
        .agency-usage-form { display: grid; gap: 14px; }
        .agency-usage-form p { margin: 0; font-size: 13px; }
        .agency-usage-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; }
        .agency-usage-options label { display: flex; align-items: flex-start; gap: 8px; margin: 0; color: #34425a; font-size: 13px; }
        .agency-usage-options input { width: auto; margin: 3px 0 0; }
        .user-welcome-banner { position: relative; display: flex; min-height: 132px; align-items: center; gap: 20px; overflow: hidden; padding: clamp(22px, 4vw, 36px); border: 1px solid #dce8f6; border-radius: 16px; background: linear-gradient(112deg, #dceeff 0%, #f5f9ff 57%, #dceafb 100%); }
        .user-welcome-banner { background-position: center; background-size: cover; }
        .user-welcome-banner::after { position: absolute; top: -90px; right: 3%; width: 250px; height: 250px; border: 24px solid rgb(75 132 195 / 9%); border-radius: 50%; content: ""; }
        .user-welcome-banner.has-background-image { border-color: rgb(255 255 255 / 30%); }
        .user-welcome-banner.has-background-image::after { border-color: rgb(255 255 255 / 20%); }
        .user-welcome-banner.has-background-image .welcome-copy h1,
        .user-welcome-banner.has-background-image .welcome-copy p { color: #fff; text-shadow: 0 1px 5px rgb(0 0 0 / 65%); }
        .welcome-icon { z-index: 1; display: grid; width: 58px; height: 58px; flex: none; place-items: center; border-radius: 15px; background: #eaf3ff; color: #2264a8; }
        .welcome-icon svg { width: 34px; height: 34px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
        .welcome-copy { z-index: 1; }
        .welcome-copy h1 { margin: 0 0 5px; font-size: clamp(24px, 3vw, 31px); }
        .welcome-copy p { margin: 0; color: #526a87; font-size: 13px; }
        .user-feature-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .user-feature-card { display: grid; min-height: 220px; align-content: space-between; gap: 12px; padding: 20px; border: 1px solid #c9ddf1; border-radius: 13px; background: #e5f2ff; color: #172033; text-decoration: none; box-shadow: 0 3px 12px rgb(22 39 74 / 4%); transition: transform .15s ease, box-shadow .15s ease; }
        .user-feature-card:hover, .user-feature-card:focus-visible { transform: translateY(-2px); box-shadow: 0 8px 20px rgb(22 39 74 / 9%); outline: 2px solid #7ba8dc; outline-offset: 2px; }
        .user-feature-card.agencies { border-color: #c8e5d1; background: #e4f6e9; }
        .user-feature-card.services { border-color: #f0dfc2; background: #fff1d9; }
        .user-feature-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .user-feature-icon { display: grid; width: 50px; height: 50px; place-items: center; color: #2874bd; }
        .user-feature-card.agencies .user-feature-icon { color: #1d9665; }
        .user-feature-card.services .user-feature-icon { color: #c78319; }
        .user-feature-icon svg { width: 48px; height: 48px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .user-feature-card h2 { margin: 6px 0 0; font-size: 17px; }
        .user-feature-card p { margin: 5px 0 0; color: #34445b; font-size: 13px; line-height: 1.5; }
        .user-feature-cta { display: inline-flex; width: fit-content; align-items: center; justify-self: end; gap: 7px; padding: 8px 12px; border-radius: 8px; background: #2f70b7; color: #fff; font-size: 12px; font-weight: 700; }
        .user-feature-card.agencies .user-feature-cta { background: #20855d; }
        .user-feature-card.services .user-feature-cta { background: #c27b20; }
        .user-overview-grid { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: 15px; }
        .user-overview-card h2 { margin: 0; font-size: 15px; }
        .user-overview-card > p { margin: 6px 0 0; font-size: 12px; }
        .user-overview-notifications-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .user-overview-notifications-heading a { font-size: 11px; font-weight: 700; text-decoration: none; }
        .notification-panel-title, .quick-actions-heading { display: flex; align-items: center; gap: 8px; }
        .notification-panel-icon { display: grid; width: 25px; height: 25px; flex: none; place-items: center; color: #2874bd; }
        .notification-panel-icon svg { width: 21px; height: 21px; fill: currentColor; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.5; }
        .quick-actions-heading-icon { display: grid; width: 25px; height: 25px; flex: none; place-items: center; color: #e0a51e; }
        .quick-actions-heading-icon svg { width: 21px; height: 21px; fill: currentColor; }
        .assistance-heading { justify-content: flex-start; }
        .assistance-heading-icon { display: grid; width: 30px; height: 30px; flex: none; place-items: center; border-radius: 8px; background: #e9f2ff; color: #387ec5; }
        .assistance-heading-icon svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .assistance-heading-copy p { margin: 4px 0 0; font-size: 11px; }
        .assistance-overview { display: grid; grid-template-columns: minmax(110px, .85fr) minmax(0, 1.15fr); align-items: center; gap: 18px; min-height: 155px; margin-top: 13px; }
        .assistance-donut { position: relative; display: grid; width: min(100%, 150px); aspect-ratio: 1; place-items: center; justify-self: center; border-radius: 50%; background: var(--assistance-chart); }
        .assistance-donut::before { position: absolute; inset: 20%; border-radius: 50%; background: #fff; content: ""; }
        .assistance-donut-center { z-index: 1; display: grid; gap: 2px; text-align: center; }
        .assistance-donut-center strong { font-size: 23px; line-height: 1.1; }
        .assistance-donut-center small { color: #68758a; font-size: 10px; }
        .assistance-legend { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
        .assistance-legend li, .assistance-legend-label { display: flex; align-items: center; }
        .assistance-legend li { justify-content: space-between; gap: 10px; font-size: 11px; }
        .assistance-legend-label { min-width: 0; gap: 7px; }
        .assistance-legend li strong { font-size: 11px; }
        .assistance-legend-swatch { width: 9px; height: 9px; flex: none; border-radius: 50%; background: #4387d1; }
        .assistance-legend-swatch.financing { background: #e8a52a; }
        .assistance-legend-swatch.training { background: #4387d1; }
        .assistance-legend-swatch.market-access { background: #28a36e; }
        .support-option-list { display: grid; gap: 0; margin: 10px 0 0; padding: 0; list-style: none; }
        .support-option-row { display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; align-items: center; gap: 10px; padding: 10px 0; border-top: 1px solid #edf0f5; }
        .support-option-icon { display: grid; width: 32px; height: 32px; place-items: center; border-radius: 9px; background: #fff5dc; color: #d99a1b; }
        .support-option-icon svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .support-option-icon.training { background: #eaf2ff; color: #3478c8; }
        .support-option-icon.market-access { background: #e9f7ef; color: #18875b; }
        .support-option-copy { display: grid; min-width: 0; gap: 3px; }
        .support-option-copy strong { font-size: 11px; }
        .support-option-copy small { color: #6b778b; font-size: 10px; line-height: 1.35; }
        .support-option-count { padding: 5px 7px; border-radius: 8px; background: #e8f7ef; color: #16835d; font-size: 10px; font-weight: 750; white-space: nowrap; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .assistance-heading-icon { background: #233a58; color: #b8d7fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .assistance-donut::before { background: #142135; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .assistance-donut-center small,
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .support-option-copy small { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .support-option-row { border-color: #2b3a50; }
        html[data-portal-theme="dark"] body.business-owner-portal .user-main .support-option-count { background: #1c3a31; color: #8de0b7; }
        .dashboard-notification-list { display: grid; margin-top: 8px; }
        .dashboard-notification-link { display: grid; grid-template-columns: 9px minmax(0, 1fr); align-items: start; gap: 9px; padding: 10px 4px; border-bottom: 1px solid #edf0f5; color: #172033; text-decoration: none; }
        .dashboard-notification-link:hover, .dashboard-notification-link:focus-visible { background: #f7f9fc; outline: none; }
        .dashboard-notification-indicator { width: 8px; height: 8px; margin-top: 5px; border-radius: 50%; background: #24a36b; }
        .dashboard-notification-link.is-unread .dashboard-notification-indicator { background: #347fd1; }
        .dashboard-notification-copy { display: grid; min-width: 0; gap: 4px; }
        .dashboard-notification-copy strong { font-size: 12px; }
        .dashboard-notification-copy span { color: #5e6b80; font-size: 11px; line-height: 1.45; }
        .dashboard-notification-copy small { color: #738096; font-size: 10px; }
        .overview-link { display: inline-flex; margin-top: 12px; font-size: 12px; font-weight: 700; text-decoration: none; }
        .overview-empty { display: grid; min-height: 126px; align-content: center; justify-items: start; gap: 8px; margin-top: 12px; padding: 16px; border-radius: 10px; background: #f7f9fc; }
        .overview-empty strong { font-size: 13px; }
        .overview-empty p { margin: 0; font-size: 12px; }
        .user-quick-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; margin-top: 14px; }
        .user-quick-link { display: grid; min-height: 92px; align-content: center; justify-items: center; gap: 7px; padding: 11px; border: 1px solid #dce8f5; border-radius: 11px; background: #eaf4ff; color: #2b5b91; font-size: 12px; font-weight: 700; text-align: center; text-decoration: none; transition: transform .15s ease, box-shadow .15s ease; }
        .user-quick-link:nth-child(2) { background: #effaf3; color: #1d7c58; }
        .user-quick-link:nth-child(3) { background: #fff8eb; color: #9c6915; }
        .user-quick-link:nth-child(4) { background: #f5f0ff; color: #7453aa; }
        .user-quick-link:hover, .user-quick-link:focus-visible { transform: translateY(-2px); border-color: #8db4df; box-shadow: 0 5px 12px rgb(22 39 74 / 8%); outline: 2px solid #8db4df; outline-offset: 1px; }
        .user-quick-link svg { width: 27px; height: 27px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .dashboard [id] { scroll-margin-top: 20px; }
        @media (max-width: 760px) { .business-dashboard-grid, .support-card-grid { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .reports-grid, .qualifier-list { grid-template-columns: 1fr; } }
        @media (max-width: 950px) { .admin-report-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 900px) { .admin-bottom-grid { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .admin-report-metrics, .admin-highlight-grid, .admin-report-grid { grid-template-columns: 1fr; } .size-chart-layout, .municipality-map-layout { grid-template-columns: 1fr; } .size-legend { width: 100%; } .assistance-status-layout { grid-template-columns: 1fr; } }
        @media (max-width: 420px) { .admin-dashboard-action-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        html[data-portal-theme="dark"] .admin-report .size-donut::before,
        html[data-portal-theme="dark"] .admin-report .assistance-status-donut::before { background: #142135; }
        html[data-portal-theme="dark"] .admin-report .size-donut-center small,
        html[data-portal-theme="dark"] .admin-report .assistance-status-center small,
        html[data-portal-theme="dark"] .admin-report .municipality-list small,
        html[data-portal-theme="dark"] .admin-report .assistance-status-legend small { color: #b6c2d4; }
        html[data-portal-theme="dark"] .admin-report .municipality-map-layout > div:first-child { background: #182941; }
        html[data-portal-theme="dark"] .admin-report .municipality-map-key { color: #b6c2d4; }
        html[data-portal-theme="dark"] .admin-report .business-types-section { background: linear-gradient(135deg, #17263d, #1a2c46); }
        html[data-portal-theme="dark"] .admin-report .business-types-header { border-color: #35465e; }
        html[data-portal-theme="dark"] .admin-report .business-types-heading-copy h2,
        html[data-portal-theme="dark"] .admin-report .business-type-card-copy strong,
        html[data-portal-theme="dark"] .admin-report .business-type-card-share { color: #e7eef9; }
        html[data-portal-theme="dark"] .admin-report .business-type-card { border-color: #35465e; background: linear-gradient(145deg, #1b2c44, #17263d); }
        html[data-portal-theme="dark"] .admin-report .business-type-card-count { color: #b6c2d4; }
        @media (max-width: 760px) { .user-feature-grid, .user-overview-grid, .owner-dashboard-metrics { grid-template-columns: 1fr; } .user-feature-card { min-height: 150px; } .owner-dashboard-program { align-items: flex-start; flex-direction: column; } }
        @media (max-width: 520px) { .user-welcome-banner { align-items: flex-start; gap: 13px; padding: 20px; } .welcome-icon { width: 44px; height: 44px; border-radius: 12px; } .welcome-icon svg { width: 26px; height: 26px; } .welcome-copy h1 { font-size: 23px; } }
        @media (max-width: 520px) { .stage-roadmap { grid-template-columns: 1fr; } .business-dashboard-heading { flex-direction: column; } }
    </style>
@endsection

@section('content')
    <div class="dashboard-shell">
        <div class="dashboard">
            @if ($adminReport)
                <div class="dashboard-heading">
                    <div>
                        <h1>Administrator Dashboard</h1>
                        <p>Overview of registered MSMEs, reported needs, and agency use.</p>
                    </div>
                </div>
            @else
                <section class="user-welcome-banner {{ auth()->user()->profile_background_path ? 'has-background-image' : '' }}" aria-labelledby="user-welcome-heading" @if (auth()->user()->profile_background_path) style="background-image: linear-gradient(90deg, rgb(10 27 48 / 58%) 0%, rgb(10 27 48 / 38%) 45%, rgb(10 27 48 / 12%) 100%), url('{{ route('business-profile.image', ['imageType' => 'background']) }}');" @endif>
                    <span class="welcome-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m2 12 4-4 5 1 3-2a2 2 0 0 1 3 2l-3 3-4 1M2 12l4 5h4l3-2 4-1 5-5M7 17l-2 3M10 17l-1 3M17 14l2 2"/></svg></span>
                    <div class="welcome-copy">
                        <h1 id="user-welcome-heading">Welcome, {{ auth()->user()->given_name ?: auth()->user()->name }}!</h1>
                        <p>Your MSME development partner in Tarlac.</p>
                    </div>
                </section>

                @if ($businessOverview)
                    <section class="owner-dashboard-metrics" aria-label="Business account overview">
                        <a class="owner-dashboard-metric" href="{{ route('business-profile.edit') }}">
                            <span>Profile completeness</span><strong>{{ $businessOverview['profileCompleteness'] }}%</strong>
                            <small>Update your details</small>
                        </a>
                        <a class="owner-dashboard-metric" href="{{ route('business-needs.index') }}">
                            <span>Open business needs</span><strong>{{ $businessOverview['openNeeds'] }}</strong>
                            <small>View your support requests</small>
                        </a>
                        <a class="owner-dashboard-metric" href="{{ route('business-support.referrals.index') }}">
                            <span>Active referrals</span><strong>{{ $businessOverview['activeReferrals'] }}</strong>
                            <small>Check referral progress</small>
                        </a>
                    </section>
                @endif

                <div class="user-feature-grid" aria-label="Business owner quick links">
                    <a class="user-feature-card profile" href="{{ route('business-profile.show') }}">
                        <div>
                            <div class="user-feature-top"><span class="user-feature-icon" aria-hidden="true"><svg viewBox="0 0 48 48"><path d="M5 19 10 7h28l5 12v4a4 4 0 0 1-7 2 4 4 0 0 1-7 0 4 4 0 0 1-7 0 4 4 0 0 1-7 0 4 4 0 0 1-10-2z" fill="currentColor" stroke="none"/><path d="M10 24v17h28V24M17 41V29h9v12" fill="currentColor" stroke="none"/><path d="M14 30h2v2h-2zM30 30h2v2h-2z" fill="#fff" stroke="none"/></svg></span></div>
                            <h2>My Business Profile</h2>
                            <p>View and update your business information.</p>
                        </div>
                        <span class="user-feature-cta">View Profile <span aria-hidden="true">→</span></span>
                    </a>
                    <a class="user-feature-card agencies" href="{{ route('business-support.assistance.index') }}">
                        <div>
                            <div class="user-feature-top"><span class="user-feature-icon" aria-hidden="true"><svg viewBox="0 0 48 48"><path d="M13 8h22a4 4 0 0 1 4 4v29H9V12a4 4 0 0 1 4-4z" fill="currentColor" stroke="none"/><path d="M18 8a6 6 0 0 1 12 0v4H18z" fill="currentColor" stroke="none"/><path d="m16 25 5 5 11-11" fill="none" stroke="#fff" stroke-width="4"/></svg></span></div>
                            <h2>Assistance History</h2>
                            <p>Review support recorded by partner agencies.</p>
                        </div>
                        <span class="user-feature-cta">View Records <span aria-hidden="true">→</span></span>
                    </a>
                    <a class="user-feature-card services" href="{{ route('business-support.recommendations') }}">
                        <div>
                            <div class="user-feature-top"><span class="user-feature-icon" aria-hidden="true"><svg viewBox="0 0 48 48"><path d="m24 4 6.2 12.6 13.9 2-10.1 9.8 2.4 13.8L24 35.7l-12.4 6.5L14 28.4 3.9 18.6l13.9-2z" fill="currentColor" stroke="none"/></svg></span></div>
                            <h2>Recommended Programs</h2>
                            <p>Find programs that fit your needs.</p>
                        </div>
                        <span class="user-feature-cta">View Recommendations <span aria-hidden="true">→</span></span>
                    </a>
                    <a class="user-feature-card needs" href="{{ route('business-needs.index') }}">
                        <div><h2>Business Needs</h2><p>Tell agencies what support your business needs.</p></div>
                        <span class="user-feature-cta">Manage Needs <span aria-hidden="true">→</span></span>
                    </a>
                    <a class="user-feature-card referrals" href="{{ route('business-support.referrals.index') }}">
                        <div><h2>My Referrals</h2><p>Follow requests and status updates.</p></div>
                        <span class="user-feature-cta">View Referrals <span aria-hidden="true">→</span></span>
                    </a>
                </div>

                @if ($businessOverview)
                    <section class="card owner-dashboard-recommendations">
                        <h2>Latest recommendations</h2>
                        @forelse ($businessOverview['recommendations'] as $recommendation)
                            <div class="owner-dashboard-program">
                                <span><strong>{{ $recommendation['service']->name }}</strong><small>{{ $recommendation['service']->agency->name }} · {{ $recommendation['reasons'][0] }}</small></span>
                                <a href="{{ route('business-support.service', $recommendation['service']) }}">View program</a>
                            </div>
                        @empty
                            <p class="empty-note">Add an open business need or update your profile to find programs that may fit.</p>
                        @endforelse
                        <a href="{{ route('business-support.recommendations') }}">View all recommendations</a>
                    </section>
                @endif
            @endif

            @if ($adminReport)
                @php
                    $topBusinessType = $adminReport['businessTypes']->first();
                    $topMarket = $adminReport['markets']->first();
                    $sizeTotal = $adminReport['enterpriseSizes']->sum('count');
                    $sizeColors = [
                        'Micro Enterprise' => '#347bd1',
                        'Small Enterprise' => '#23a376',
                        'Medium Enterprise' => '#f2ad32',
                        'Large Enterprise' => '#8b64c9',
                    ];
                    $sizeStops = [];
                    $sizeStop = 0;
                    foreach ($adminReport['enterpriseSizes'] as $size) {
                        $sizeEnd = $sizeTotal > 0 ? $sizeStop + ($size['count'] / $sizeTotal * 100) : 0;
                        $sizeColor = $sizeColors[$size['label']] ?? '#8b99aa';
                        $sizeStops[] = "{$sizeColor} {$sizeStop}% {$sizeEnd}%";
                        $sizeStop = $sizeEnd;
                    }
                    $sizeDonut = $sizeStops ? 'conic-gradient('.implode(', ', $sizeStops).')' : 'conic-gradient(#e8edf4 0 100%)';
                    $municipalityItems = $adminReport['municipalities']
                        ->reject(static fn (array $municipality): bool => $municipality['label'] === 'Not specified')
                        ->take(4)
                        ->values();
                    $otherMunicipalityCount = $adminReport['municipalities']
                        ->reject(static fn (array $municipality): bool => $municipality['label'] === 'Not specified')
                        ->skip(4)
                        ->sum('count');
                    if ($otherMunicipalityCount > 0) {
                        $municipalityItems->push(['label' => 'Others', 'count' => $otherMunicipalityCount]);
                    }
                    $municipalityMapColors = [
                        'Anao' => '#4e79a7',
                        'Bamban' => '#f28e2b',
                        'Camiling' => '#e15759',
                        'Capas' => '#76b7b2',
                        'City of Tarlac' => '#59a14f',
                        'Concepcion' => '#edc948',
                        'Gerona' => '#b07aa1',
                        'La Paz' => '#ff9da7',
                        'Mayantoc' => '#9c755f',
                        'Moncada' => '#1f4e79',
                        'Paniqui' => '#b85c00',
                        'Pura' => '#a33e3f',
                        'Ramos' => '#2e7d7a',
                        'San Clemente' => '#2f6b2f',
                        'San Jose' => '#b08d00',
                        'San Manuel' => '#6f4a8e',
                        'Santa Ignacia' => '#c45a75',
                        'Victoria' => '#499894',
                    ];
                    $assistedCount = $adminReport['reportedAssistanceCount'];
                    $notReportedCount = $adminReport['noReportedAssistanceCount'];
                    $assistancePercent = $adminReport['businessCount'] > 0
                        ? round($assistedCount / $adminReport['businessCount'] * 100)
                        : 0;
                    $statusDonut = $adminReport['businessCount'] > 0
                        ? "conic-gradient(#347bd1 0 {$assistancePercent}%, #f2ad32 {$assistancePercent}% 100%)"
                        : 'conic-gradient(#e8edf4 0 100%)';
                    $topNeeds = $adminReport['challenges']->take(5);
                    $businessTypes = $adminReport['businessTypes'];
                    $businessTypeTotal = $businessTypes->sum('count');
                    $reportSections = [
                        ['title' => 'Most common production inputs', 'items' => $adminReport['productionInputs'], 'note' => 'Businesses reporting each input. Businesses may select more than one.'],
                        ['title' => 'Main markets', 'items' => $adminReport['markets'], 'note' => 'Registered businesses by reported primary market.'],
                    ];
                @endphp
                <section class="admin-report" aria-labelledby="admin-report-heading">
                    <h2 id="admin-report-heading">Business registration report</h2>
                    <p>Counts use current registered profiles and reported agency use. Multi-select totals can exceed the number of businesses.</p>

                    <div class="admin-report-metrics">
                        <article class="card admin-report-metric">
                            <div class="admin-metric-top">
                                <span class="admin-metric-label">Total registered businesses</span>
                                <span class="admin-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/></svg></span>
                            </div>
                            <strong>{{ number_format($adminReport['businessCount']) }}</strong>
                            <small>Registered MSME profiles</small>
                        </article>
                        <article class="card admin-report-metric">
                            <div class="admin-metric-top">
                                <span class="admin-metric-label">Active agencies</span>
                                <span class="admin-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/></svg></span>
                            </div>
                            <strong>{{ number_format($adminReport['activeAgencyCount']) }}</strong>
                            <small>Available support agencies</small>
                        </article>
                        <article class="card admin-report-metric">
                            <div class="admin-metric-top">
                                <span class="admin-metric-label">Most common business type</span>
                                <span class="admin-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18"/></svg></span>
                            </div>
                            <strong>{{ $topBusinessType['label'] ?? 'No data yet' }}</strong>
                            <small>@if ($topBusinessType){{ number_format($topBusinessType['count']) }} businesses@else No registered profiles yet @endif</small>
                        </article>
                        <article class="card admin-report-metric">
                            <div class="admin-metric-top">
                                <span class="admin-metric-label">Most common main market</span>
                                <span class="admin-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20h18M5 20V9l7-6 7 6v11M9 12h.01M15 12h.01"/></svg></span>
                            </div>
                            <strong>{{ $topMarket['label'] ?? 'No data yet' }}</strong>
                            <small>@if ($topMarket){{ number_format($topMarket['count']) }} businesses@else No registered profiles yet @endif</small>
                        </article>
                    </div>

                    <div class="admin-report-snapshot" aria-label="Additional report coverage">
                        <span>{{ number_format($adminReport['municipalityCount']) }} municipalities represented</span>
                        <span>{{ number_format($adminReport['reportedAgencyUses']) }} business-agency use reports</span>
                    </div>

                    <div class="admin-highlight-grid">
                        <section class="card admin-report-section">
                            <h2>MSME Distribution by Size</h2>
                            <p class="report-list-note">Based on the registered business asset brackets.</p>
                            <div class="size-chart-layout">
                                <div class="size-donut" role="img" tabindex="0" aria-label="Enterprise size distribution for {{ number_format($sizeTotal) }} registered businesses" style="--donut-chart: {{ $sizeDonut }}">
                                    <span class="size-donut-center"><strong>{{ number_format($sizeTotal) }}</strong><small>Total</small></span>
                                </div>
                                <ul class="size-legend">
                                    @forelse ($adminReport['enterpriseSizes'] as $size)
                                        <li><span class="size-legend-label"><span class="size-legend-dot" style="background: {{ $sizeColors[$size['label']] ?? '#8b99aa' }}"></span>{{ str_replace(' Enterprise', '', $size['label']) }}</span><strong>{{ $sizeTotal > 0 ? round($size['count'] / $sizeTotal * 100) : 0 }}%</strong></li>
                                    @empty
                                        <li class="muted">No registered profiles yet.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </section>
                        <section class="card admin-report-section" aria-labelledby="municipality-report-heading">
                            <h2 id="municipality-report-heading">MSME by Municipality</h2>
                            <p class="report-list-note">Registered businesses by municipality ({{ number_format($adminReport['locatedBusinessCount']) }} with a reported location).</p>
                            <div class="municipality-map-layout">
                                <div>
                                    <svg class="municipality-map" viewBox="{{ $adminReport['municipalityMap']['viewBox'] }}" role="group" aria-labelledby="tarlac-map-title tarlac-map-description">
                                        <title id="tarlac-map-title">Tarlac Province municipality map</title>
                                        <desc id="tarlac-map-description">Each municipality has its own color. Focus or hover over an area for its name and registered business count.</desc>
                                        @foreach ($adminReport['municipalityMap']['municipalities'] as $mapMunicipality)
                                            @php
                                                $mapBusinessCount = $adminReport['municipalityCounts'][$mapMunicipality['name']] ?? 0;
                                                $mapColor = $municipalityMapColors[$mapMunicipality['name']] ?? '#8b99aa';
                                            @endphp
                                            <path d="{{ $mapMunicipality['path'] }}" fill="{{ $mapColor }}" tabindex="0" role="img" aria-label="{{ $mapMunicipality['name'] }}: {{ number_format($mapBusinessCount) }} businesses">
                                                <title>{{ $mapMunicipality['name'] }}: {{ number_format($mapBusinessCount) }} businesses</title>
                                            </path>
                                        @endforeach
                                    </svg>
                                    <div class="municipality-map-key" aria-label="Map color key">
                                        @foreach ($adminReport['municipalityMap']['municipalities'] as $mapMunicipality)
                                            <span><i style="background: {{ $municipalityMapColors[$mapMunicipality['name']] ?? '#8b99aa' }}"></i>{{ $mapMunicipality['name'] }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                @if ($municipalityItems->isNotEmpty())
                                    <ol class="municipality-list">
                                        @foreach ($municipalityItems as $municipality)
                                            @php
                                                $municipalityPercent = $adminReport['locatedBusinessCount'] > 0
                                                    ? round($municipality['count'] / $adminReport['locatedBusinessCount'] * 100)
                                                    : 0;
                                                $municipalityBarWidth = $municipalityItems->max('count') > 0
                                                    ? round($municipality['count'] / $municipalityItems->max('count') * 100)
                                                    : 0;
                                                $municipalityColor = $municipalityMapColors[$municipality['label']] ?? '#8b99aa';
                                            @endphp
                                            <li>
                                                <span>{{ $municipality['label'] }}</span>
                                                <strong>{{ $municipalityPercent }}%</strong>
                                                <div class="municipality-bar" aria-hidden="true"><span style="width: {{ $municipalityBarWidth }}%; background: {{ $municipalityColor }}"></span></div>
                                                <small>{{ number_format($municipality['count']) }} businesses</small>
                                            </li>
                                        @endforeach
                                    </ol>
                                @else
                                    <p class="report-list-note">No business locations recorded yet.</p>
                                @endif
                            </div>
                            <small class="municipality-map-source">Municipal boundaries adapted from <a href="{{ $adminReport['municipalityMap']['sourceUrl'] }}" target="_blank" rel="noopener noreferrer">geoBoundaries</a>, based on NAMRIA, PSA and OCHA Philippines (2020), CC BY 3.0 IGO.</small>
                        </section>
                    </div>

                    <div class="admin-highlight-grid">
                        <section class="card admin-report-section" aria-labelledby="assistance-status-heading">
                            <h2 id="assistance-status-heading">Assistance Status</h2>
                            <p class="report-list-note">Based on businesses reporting that they have received support from an agency.</p>
                            <div class="assistance-status-layout">
                                <div class="assistance-status-donut" role="img" tabindex="0" aria-label="{{ $assistedCount }} businesses reported agency support; {{ $notReportedCount }} have no agency use reported" style="--status-chart: {{ $statusDonut }}">
                                    <span class="assistance-status-center"><strong>{{ number_format($adminReport['businessCount']) }}</strong><small>Businesses</small></span>
                                </div>
                                <ul class="assistance-status-legend">
                                    <li>
                                        <span class="assistance-status-label"><span class="assistance-status-swatch"></span>Reported agency support</span>
                                        <strong>{{ number_format($assistedCount) }}</strong>
                                        <small>{{ $adminReport['businessCount'] > 0 ? round($assistedCount / $adminReport['businessCount'] * 100) : 0 }}%</small>
                                    </li>
                                    <li>
                                        <span class="assistance-status-label"><span class="assistance-status-swatch no-report"></span>No agency use reported</span>
                                        <strong>{{ number_format($notReportedCount) }}</strong>
                                        <small>{{ $adminReport['businessCount'] > 0 ? round($notReportedCount / $adminReport['businessCount'] * 100) : 0 }}%</small>
                                    </li>
                                </ul>
                            </div>
                        </section>
                        <section class="card admin-report-section" aria-labelledby="top-needs-heading">
                            <h2 id="top-needs-heading">Top MSME Needs</h2>
                            <p class="report-list-note">Most common challenges selected by registered businesses; businesses can select more than one.</p>
                            @if ($topNeeds->isNotEmpty())
                                @php
                                    $maxNeedCount = max(1, $topNeeds->max('count'));
                                @endphp
                                <ol class="needs-list">
                                    @foreach ($topNeeds as $need)
                                        <li>
                                            <span>{{ $need['label'] }}</span>
                                            <strong>{{ number_format($need['count']) }}</strong>
                                            <div class="needs-bar" aria-hidden="true"><span style="width: {{ round($need['count'] / $maxNeedCount * 100) }}%"></span></div>
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p class="report-list-note">No business needs recorded yet.</p>
                            @endif
                        </section>
                    </div>

                    <div class="admin-report-grid">
                        @foreach ($reportSections as $section)
                            @php
                                $sectionItems = $section['items'];
                            @endphp
                            <section class="card admin-report-section" aria-label="{{ $section['title'] }}">
                                <h2>{{ $section['title'] }}</h2>
                                <p class="report-list-note">{{ $section['note'] }}</p>
                                @if ($sectionItems->isNotEmpty())
                                    @php
                                        $maxCount = max(1, $sectionItems->max('count'));
                                    @endphp
                                    <ol class="report-list">
                                        @foreach ($sectionItems as $item)
                                            <li>
                                                <div class="report-row">
                                                    <div class="report-row-copy">
                                                        <span>{{ $item['label'] }}</span>
                                                        <div class="report-bar" aria-hidden="true"><span style="width: {{ round($item['count'] / $maxCount * 100) }}%"></span></div>
                                                    </div>
                                                    <strong>{{ number_format($item['count']) }}</strong>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                                @else
                                    <p class="report-list-note">No data recorded yet.</p>
                                @endif
                            </section>
                        @endforeach
                        <section class="card admin-report-section business-types-section" aria-labelledby="business-types-heading">
                            <div class="business-types-header">
                                <div class="business-types-title">
                                    <span class="business-types-title-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24"><path d="M4 20V12M10 20V7M16 20V4M22 20H2"/></svg>
                                    </span>
                                    <div class="business-types-heading-copy">
                                        <h2 id="business-types-heading">Business Types</h2>
                                        <p>Share of businesses with a reported legal form</p>
                                    </div>
                                </div>
                                @if ($businessTypeTotal > 0)
                                    <span class="business-types-total">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor" stroke="none"/><path d="m7.5 12.5 3 3 6-7" stroke="#fff"/></svg>
                                        100% Total
                                    </span>
                                @else
                                    <span class="business-types-total is-empty">No data</span>
                                @endif
                            </div>
                            @if ($businessTypes->isNotEmpty())
                                <div class="business-types-grid">
                                    @foreach ($businessTypes as $businessType)
                                        @php
                                            $businessTypeLabel = strtolower($businessType['label']);
                                            $businessTypeClass = 'other';
                                            $businessTypeDescription = 'Reported legal form';
                                            if (str_contains($businessTypeLabel, 'sole') || str_contains($businessTypeLabel, 'propriet')) {
                                                $businessTypeClass = 'sole';
                                                $businessTypeDescription = 'Individually owned business';
                                            } elseif (str_contains($businessTypeLabel, 'corporat')) {
                                                $businessTypeClass = 'corporation';
                                                $businessTypeDescription = 'Corporate business';
                                            } elseif (str_contains($businessTypeLabel, 'partner')) {
                                                $businessTypeClass = 'partnership';
                                                $businessTypeDescription = 'Business owned by partners';
                                            } elseif (str_contains($businessTypeLabel, 'cooper')) {
                                                $businessTypeClass = 'cooperative';
                                                $businessTypeDescription = 'Member-owned business';
                                            }
                                            $businessTypeShare = $businessTypeTotal > 0
                                                ? round($businessType['count'] / $businessTypeTotal * 100)
                                                : 0;
                                        @endphp
                                        <article class="business-type-card type-{{ $businessTypeClass }}">
                                            <div class="business-type-card-top">
                                                <span class="business-type-card-icon" aria-hidden="true">
                                                    @if ($businessTypeClass === 'sole')
                                                        <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M15 15a4.5 4.5 0 0 1 6 4v1"/></svg>
                                                    @elseif ($businessTypeClass === 'partnership')
                                                        <svg viewBox="0 0 24 24"><path d="m3 12 4-4 4 1 3-2a2 2 0 0 1 3 2l-4 4-4 1M3 12l5 6h4l3-2 3-1 3-4M7 17l-2 3M10 18l-1 3M17 15l2 2"/></svg>
                                                    @else
                                                        <svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 12h.01M15 12h.01M9 16h.01M15 16h.01M10 21v-3h4v3"/></svg>
                                                    @endif
                                                </span>
                                                <span class="business-type-card-copy">
                                                    <strong>{{ $businessType['label'] }}</strong>
                                                    <small>{{ $businessTypeDescription }}</small>
                                                </span>
                                            </div>
                                            <strong class="business-type-card-share">{{ $businessTypeShare }}<span>%</span></strong>
                                            <div class="business-type-card-footer">
                                                <div class="business-type-card-bar" role="progressbar" aria-label="{{ $businessType['label'] }}: {{ $businessTypeShare }}% of reported business types" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $businessTypeShare }}"><span style="width: {{ $businessTypeShare }}%"></span></div>
                                                <small class="business-type-card-count">{{ number_format($businessType['count']) }} {{ \Illuminate\Support\Str::plural('business', $businessType['count']) }}</small>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @else
                                <p class="report-list-note">No business types recorded yet.</p>
                            @endif
                        </section>
                        <section class="card admin-report-section" aria-labelledby="agency-usage-heading">
                            <h2 id="agency-usage-heading">Agencies used by businesses</h2>
                            <p class="report-list-note">Counts businesses that reported receiving support from each agency. Existing records are included if an agency is now inactive.</p>
                            @if ($adminReport['agencies']->isNotEmpty())
                                @php
                                    $maxAgencyUses = max(1, $adminReport['agencies']->max('business_profiles_count'));
                                @endphp
                                <ol class="report-list">
                                    @foreach ($adminReport['agencies'] as $agency)
                                        <li>
                                            <div class="report-row">
                                                <div class="report-row-copy">
                                                    <span>{{ $agency->name }} <span class="muted">({{ str_replace('_', ' ', $agency->category) }})</span></span>
                                                    <div class="report-bar" aria-hidden="true"><span style="width: {{ round($agency->business_profiles_count / $maxAgencyUses * 100) }}%"></span></div>
                                                </div>
                                                <strong>{{ number_format($agency->business_profiles_count) }}</strong>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p class="report-list-note">No agency use has been reported yet.</p>
                            @endif
                        </section>
                    </div>

                    <div class="admin-bottom-grid">
                        <section class="card admin-activity-section" aria-labelledby="admin-activity-heading">
                            <h2 id="admin-activity-heading">Recent System Activities</h2>
                            <p class="admin-activity-note">Recent business, agency and assistance records. The system does not record which administrator made each change.</p>
                            <div class="admin-activity-table-wrap">
                                <table class="admin-activity-table">
                                    <thead>
                                        <tr><th>Date &amp; Time</th><th>Activity</th><th>User / Record</th></tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($adminActivities as $activity)
                                            <tr>
                                                <td><span class="admin-activity-time"><strong>{{ $activity['date'] }}</strong><small>{{ $activity['time'] }}</small></span></td>
                                                <td>{{ $activity['activity'] }}</td>
                                                <td class="admin-activity-record">{{ $activity['record'] }}</td>
                                            </tr>
                                        @empty
                                            <tr><td class="admin-activity-empty" colspan="3">No recent business or service activity recorded yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                        <section class="card admin-dashboard-actions" aria-labelledby="admin-quick-actions-heading">
                            <h2 id="admin-quick-actions-heading">Quick Actions</h2>
                            <p class="admin-activity-note">Shortcuts to common administration tasks.</p>
                            <nav class="admin-dashboard-action-grid" aria-label="Dashboard quick actions">
                                <a class="admin-dashboard-action" href="{{ route('admin.businesses.create') }}">
                                    <span class="admin-dashboard-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 11a3 3 0 1 0-1-5.8M18 14a5 5 0 0 1 3 4.6V20"/></svg></span>
                                    <strong>Add MSME</strong><small>Business profile</small>
                                </a>
                                <a class="admin-dashboard-action" href="{{ route('admin.agencies.create') }}">
                                    <span class="admin-dashboard-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/></svg></span>
                                    <strong>Add Agency</strong><small>Support provider</small>
                                </a>
                                <a class="admin-dashboard-action" href="{{ route('admin.agencies.index') }}">
                                    <span class="admin-dashboard-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h6M7 16h10"/></svg></span>
                                    <strong>Manage Services</strong><small>Agency listings</small>
                                </a>
                                <a class="admin-dashboard-action" href="#admin-report-heading">
                                    <span class="admin-dashboard-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h17M8 15l4-4 3 2 5-7"/></svg></span>
                                    <strong>View Report</strong><small>Dashboard summary</small>
                                </a>
                            </nav>
                        </section>
                    </div>
                </section>
            @endif

            @if ($profile && ! $adminReport)
                @php
                    $usedAgencies = $profile->usedAgencies;
                    $supportCategoryLabels = [
                        'financing' => [
                            'label' => 'Financing options',
                            'service' => 'SME financing programs',
                            'description' => 'Explore active lenders and financing programs.',
                            'class' => 'financing',
                            'color' => '#e8a52a',
                        ],
                        'training' => [
                            'label' => 'Training & capability',
                            'service' => 'Entrepreneurship training',
                            'description' => 'Build practical skills with training providers.',
                            'class' => 'training',
                            'color' => '#4387d1',
                        ],
                        'market_access' => [
                            'label' => 'Market access',
                            'service' => 'Market access assistance',
                            'description' => 'Explore trade fairs, export coaching, and e-commerce.',
                            'class' => 'market-access',
                            'color' => '#28a36e',
                        ],
                    ];
                    $usedAgencyTotal = $usedAgencies->count();
                    $donutStops = [];
                    $donutOffset = 0;
                    foreach ($supportCategoryLabels as $category => $details) {
                        $reportedCount = $usedAgencies->where('category', $category)->count();
                        $providerCount = $agencies->get($category, collect())->count();
                        $supportCategoryLabels[$category]['reportedCount'] = $reportedCount;
                        $supportCategoryLabels[$category]['providerCount'] = $providerCount;
                        if ($reportedCount > 0) {
                            $donutEnd = $donutOffset + ($reportedCount / $usedAgencyTotal * 100);
                            $donutStops[] = "{$details['color']} {$donutOffset}% {$donutEnd}%";
                            $donutOffset = $donutEnd;
                        }
                    }
                    $donutBackground = $donutStops
                        ? 'conic-gradient('.implode(', ', $donutStops).')'
                        : '#e8edf4';
                @endphp
                <div class="user-overview-grid">
                    <section class="card user-overview-card">
                        <div class="user-overview-notifications-heading assistance-heading">
                            <span class="assistance-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg></span>
                            <div class="assistance-heading-copy">
                                <h2>My Assistance Overview</h2>
                                <p>Reported agency use by category. Request statuses are not tracked.</p>
                            </div>
                        </div>
                        <div class="assistance-overview">
                            <div class="assistance-donut" style="--assistance-chart: {{ $donutBackground }};" role="img" tabindex="0" aria-label="{{ $usedAgencyTotal }} reported agencies by support category">
                                <span class="assistance-donut-center"><strong>{{ number_format($usedAgencyTotal) }}</strong><small>Reported</small></span>
                            </div>
                            <ul class="assistance-legend" aria-label="Reported agencies by category">
                                @foreach ($supportCategoryLabels as $details)
                                    <li>
                                        <span class="assistance-legend-label"><span class="assistance-legend-swatch {{ $details['class'] }}" aria-hidden="true"></span>{{ $details['label'] }}</span>
                                        <strong>{{ number_format($details['reportedCount']) }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <a class="overview-link" href="{{ route('business-support.agencies') }}">Manage records →</a>
                    </section>

                    <section class="card user-overview-card">
                        <div class="user-overview-notifications-heading">
                            <h2>Support options to explore</h2>
                            <a href="{{ route('business-support.agencies') }}">View all →</a>
                        </div>
                        <p>General categories, not personalized recommendations.</p>
                        <ul class="support-option-list">
                            @foreach ($supportCategoryLabels as $details)
                                <li class="support-option-row">
                                    <span class="support-option-icon {{ $details['class'] }}" aria-hidden="true">
                                        <svg viewBox="0 0 24 24">
                                            @if ($details['class'] === 'financing')
                                                <path d="M12 3v18m4-14.5c-.7-.9-1.8-1.5-3.5-1.5-2 0-3.5 1-3.5 2.7 0 4.1 7 1.8 7 6 0 1.7-1.5 2.8-3.8 2.8-1.7 0-3-.6-4-1.7"/>
                                            @elseif ($details['class'] === 'training')
                                                <path d="m2 9 10-5 10 5-10 5L2 9Zm4 2v5c3.5 3 8.5 3 12 0v-5M22 9v6"/>
                                            @else
                                                <path d="M3 10h18l-2-5H5l-2 5Zm1 0v9h16v-9M8 19v-5h5v5M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
                                            @endif
                                        </svg>
                                    </span>
                                    <span class="support-option-copy">
                                        <strong>{{ $details['service'] }}</strong>
                                        <small>{{ $details['description'] }}</small>
                                    </span>
                                    <span class="support-option-count">{{ number_format($details['providerCount']) }} {{ $details['providerCount'] === 1 ? 'provider' : 'providers' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    <section class="card user-overview-card">
                        <div class="user-overview-notifications-heading">
                            <span class="notification-panel-title">
                                <span class="notification-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4z"/></svg></span>
                                <h2>Recent Notifications</h2>
                            </span>
                            <a href="{{ route('notifications.index') }}">View All <span aria-hidden="true">→</span></a>
                        </div>
                        <div class="dashboard-notification-list">
                            @forelse ($recentNotifications as $notification)
                                <a class="dashboard-notification-link {{ $notification->read_at ? 'is-read' : 'is-unread' }}" href="{{ route('notifications.open', $notification->id) }}">
                                    <span class="dashboard-notification-indicator" aria-hidden="true"></span>
                                    <span class="dashboard-notification-copy">
                                        <strong>{{ $notification->data['title'] ?? 'Portal notification' }}</strong>
                                        <span>{{ $notification->data['message'] ?? '' }}</span>
                                        <small>{{ $notification->created_at->format('M d, Y · h:i A') }}</small>
                                    </span>
                                </a>
                            @empty
                                <div class="overview-empty">
                                    <strong>No notifications yet</strong>
                                    <p>Announcements from the portal and partner agencies will show here.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <section class="card user-overview-card">
                        <div class="quick-actions-heading">
                            <span class="quick-actions-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13.2 2 4.5 13h6.2L9.8 22l9-12h-6.1z"/></svg></span>
                            <h2>Quick Actions</h2>
                        </div>
                        <div class="user-quick-grid">
                            <a class="user-quick-link" href="{{ route('business-profile.show') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg><span>View business profile</span></a>
                            <a class="user-quick-link" href="{{ route('business-support.agencies') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14"/></svg><span>Record agency support</span></a>
                            <a class="user-quick-link" href="{{ route('business-support.recommendations') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg><span>Get recommendations</span></a>
                            <a class="user-quick-link" href="{{ route('business-support.reports') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/></svg><span>View reports</span></a>
                        </div>
                    </section>
                </div>
            @endif

        </div>
    </div>
@endsection
