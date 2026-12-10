@extends('layouts.app', ['title' => 'Home', 'brand' => 'Micro, Small, Medium Enterprises'])

@section('content')
    <style>
        body.public-home .nav { min-height: 78px; }
        .home-page { width: min(100% - 32px, 1040px); margin: 0 auto; padding: 48px 0 56px; }
        .home-hero { position: relative; display: grid; grid-template-columns: 1.08fr .92fr; align-items: center; gap: 48px; min-height: 490px; padding: 48px; overflow: hidden; border: 1px solid #d5e0ef; border-radius: 24px; background: linear-gradient(130deg, #fff 45%, #edf4ff); box-shadow: 0 20px 60px rgb(22 39 74 / 8%); }
        .home-copy { position: relative; z-index: 1; }
        .home-eyebrow { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; color: var(--msme-green); font-size: 12px; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
        .home-eyebrow::before { width: 22px; height: 2px; background: var(--msme-gold); content: ""; }
        .home-copy h1 { max-width: 520px; margin: 0; color: #172033; font-size: clamp(38px, 5vw, 58px); line-height: 1.06; letter-spacing: -.055em; }
        .home-copy p { max-width: 440px; margin: 22px 0 28px; color: #5e6b80; font-size: 17px; line-height: 1.65; }
        .home-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .home-actions .button { padding: 14px 20px; border-radius: 10px; }
        .home-actions .button:not(.secondary) { background: var(--msme-green); }
        .home-actions .secondary { border: 1px solid var(--msme-gold); background: #fff; color: var(--msme-green-dark); }
        .home-note { display: flex; align-items: center; gap: 9px; margin-top: 24px; color: #738096; font-size: 12px; }
        .home-note svg { width: 17px; height: 17px; color: #16834c; }
        .home-art { position: relative; display: grid; min-height: 355px; place-items: center; }
        .home-orbit { position: absolute; width: 330px; height: 330px; border: 1px solid #dbe5f6; border-radius: 50%; }
        .home-orbit::before, .home-orbit::after { position: absolute; border: 1px solid #dbe5f6; border-radius: 50%; content: ""; }
        .home-orbit::before { inset: 28px; }
        .home-orbit::after { inset: 58px; }
        .growth-card { position: relative; z-index: 1; width: min(100%, 310px); padding: 22px; border: 1px solid #e5eaf2; border-radius: 18px; background: #fff; box-shadow: 0 18px 45px rgb(35 58 100 / 14%); transform: rotate(-2deg); }
        .growth-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .growth-card-label { color: #738096; font-size: 11px; font-weight: 650; }
        .growth-chip { padding: 6px 9px; border-radius: 20px; background: #fff6df; color: #71571b; font-size: 10px; font-weight: 700; }
        .growth-value { margin: 17px 0 3px; color: #172033; font-size: 34px; font-weight: 750; letter-spacing: -.05em; }
        .growth-caption { color: #738096; font-size: 11px; }
        .growth-chart { display: block; width: 100%; height: 100px; margin: 18px 0 8px; overflow: visible; }
        .growth-months { display: flex; justify-content: space-between; color: #98a2b2; font-size: 9px; }
        .home-float { position: absolute; z-index: 2; display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1px solid #e8edf4; border-radius: 12px; background: #fff; box-shadow: 0 12px 30px rgb(35 58 100 / 10%); }
        .home-float-icon { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 10px; background: #edf6ec; color: var(--msme-green); }
        .home-float-icon svg { width: 18px; height: 18px; }
        .home-float strong, .home-float span { display: block; }
        .home-float strong { color: #263248; font-size: 11px; }
        .home-float span { margin-top: 3px; color: #8792a3; font-size: 9px; }
        .home-float-top { top: 28px; right: 0; }
        .home-float-bottom { bottom: 25px; left: 0; }
        .home-benefits { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; padding: 34px 8px 0; }
        .home-benefit { display: flex; align-items: flex-start; gap: 13px; }
        .home-benefit-icon { flex: 0 0 38px; display: grid; width: 38px; height: 38px; place-items: center; border-radius: 11px; background: #edf6ec; color: var(--msme-green); }
        .home-benefit-icon svg { width: 19px; height: 19px; }
        .home-benefit h2 { margin: 1px 0 5px; color: #263248; font-size: 13px; }
        .home-benefit p { margin: 0; color: #738096; font-size: 11px; line-height: 1.55; }
        .home-privacy { display: flex; align-items: flex-start; gap: 14px; margin: 28px 8px 0; padding: 18px 20px; border: 1px solid #d5e0ef; border-radius: 14px; background: #f3f7fd; }
        .home-privacy-icon { flex: 0 0 40px; display: grid; width: 40px; height: 40px; place-items: center; border-radius: 11px; background: #edf6ec; color: var(--msme-green); }
        .home-privacy-icon svg { width: 21px; height: 21px; }
        .home-privacy h2 { margin: 1px 0 4px; color: #263248; font-size: 13px; }
        .home-privacy p { margin: 0; color: #738096; font-size: 12px; line-height: 1.55; }
        .home-privacy strong { color: var(--msme-green); }
        @media (max-width: 760px) { .home-page { padding-top: 28px; } .home-hero { grid-template-columns: 1fr; gap: 18px; padding: 36px 30px 28px; } .home-art { min-height: 330px; } .home-benefits { gap: 18px; } }
        @media (max-width: 560px) { body.public-home .nav { align-items: center; min-height: 68px; padding: 12px 0; } .home-page { width: min(100% - 24px, 1040px); padding: 20px 0 36px; } .home-hero { gap: 8px; padding: 30px 22px 22px; border-radius: 18px; } .home-copy h1 { font-size: 41px; } .home-copy p { font-size: 15px; } .home-actions { align-items: stretch; flex-direction: column; } .home-actions .button { text-align: center; } .home-art { min-height: 300px; } .home-orbit { width: 275px; height: 275px; } .growth-card { width: min(100%, 280px); padding: 18px; } .home-float-top { right: -4px; } .home-float-bottom { left: -4px; } .home-benefits { grid-template-columns: 1fr; padding: 28px 8px 0; } .home-privacy { margin-inline: 8px; } }
    </style>

    <div class="home-page">
        <section class="home-hero" aria-labelledby="home-title">
            <div class="home-copy">
                <div class="home-eyebrow">Built for your business</div>
                <h1 id="home-title">Micro, Small and Medium Enterprises</h1>
                <p>We are here to help and monitor the improvement of your business.</p>
                <div class="home-actions">
                    <a class="button" href="{{ route('register') }}">Register your business</a>
                    <a class="button secondary" href="{{ route('login') }}">Log in</a>
                </div>
                <p><a href="{{ route('agency.register') }}">Agency representative? Request an account</a></p>
                <div class="home-note">
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.4"/></svg>
                    A simple place to track your business progress
                </div>
            </div>

            <div class="home-art" aria-hidden="true">
                <div class="home-orbit"></div>
                <div class="home-float home-float-top">
                    <div class="home-float-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M4 17.5 9 12l3.5 3.5L20 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M15.5 7H20v4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                    <div><strong>Keep growing</strong><span>Every step counts</span></div>
                </div>
                <div class="growth-card">
                    <div class="growth-card-head">
                        <span class="growth-card-label">Business overview</span>
                        <span class="growth-chip">On track</span>
                    </div>
                    <div class="growth-value">Your progress</div>
                    <div class="growth-caption">A clearer view of your business journey</div>
                    <svg class="growth-chart" viewBox="0 0 270 100" fill="none">
                        <path d="M1 82C24 78 30 63 53 67s29 17 51 3 34-31 56-23 32 7 49-9 37-8 60-27" stroke="#13620f" stroke-width="3" stroke-linecap="round"/>
                        <path d="M1 82C24 78 30 63 53 67s29 17 51 3 34-31 56-23 32 7 49-9 37-8 60-27v89H1V82Z" fill="url(#growth-fill)"/>
                        <defs><linearGradient id="growth-fill" x1="135" y1="10" x2="135" y2="100" gradientUnits="userSpaceOnUse"><stop stop-color="#dce6ff"/><stop offset="1" stop-color="#fff"/></linearGradient></defs>
                        <circle cx="269" cy="11" r="5" fill="#fdc714" stroke="white" stroke-width="3"/>
                    </svg>
                    <div class="growth-months"><span>START</span><span>GROW</span><span>THRIVE</span></div>
                </div>
                <div class="home-float home-float-bottom">
                    <div class="home-float-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M5 19V9m7 10V5m7 14v-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M3 19.5h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></div>
                    <div><strong>Your business, at a glance</strong><span>Progress you can follow</span></div>
                </div>
            </div>
        </section>

        <section class="home-benefits" aria-label="How we help">
            <article class="home-benefit">
                <div class="home-benefit-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 19V5m0 14h16M7 15l4-4 3 2 5-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                <div><h2>Monitor your progress</h2><p>Keep an eye on how your business is doing over time.</p></div>
            </article>
            <article class="home-benefit">
                <div class="home-benefit-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4.5 6v5.2c0 4.5 3.2 7.7 7.5 9.8 4.3-2.1 7.5-5.3 7.5-9.8V6L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                <div><h2>Keep your information together</h2><p>Access your business account whenever you need it.</p></div>
            </article>
            <article class="home-benefit">
                <div class="home-benefit-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 19v-1.5A3.5 3.5 0 0 1 8.5 14h7a3.5 3.5 0 0 1 3.5 3.5V19M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></div>
                <div><h2>Made for MSMEs</h2><p>A helpful starting point for businesses of every size.</p></div>
            </article>
        </section>

        <aside class="home-privacy" aria-label="Data privacy notice">
            <div class="home-privacy-icon">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4.5 6v5.2c0 4.5 3.2 7.7 7.5 9.8 4.3-2.1 7.5-5.3 7.5-9.8V6L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div>
                <h2>Your data is safe and secure</h2>
                <p><strong>Data Privacy Act of 2012</strong> — Your personal information is handled in accordance with Republic Act No. 10173.</p>
            </div>
        </aside>
    </div>
@endsection
