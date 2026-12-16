@once
<style>
    .rq-card { margin-top: 16px; padding: 16px; background: #fff; border: 1px solid #E4DFD3; border-radius: 14px; }
    .rq-card h3 { margin: 0; font-size: 18px; font-weight: 700; color: #1B2B27; }
    .rq-muted { margin: 6px 0 0; font-size: 14px; line-height: 1.45; color: #4F5F5A; }
    .rq-form { display: grid; gap: 12px; margin-top: 14px; }
    .rq-label { display: block; margin-bottom: 4px; font-size: 14px; font-weight: 600; color: #1B2B27; }
    .rq-input {
        box-sizing: border-box; width: 100%; height: 44px; padding: 0 12px;
        background: #fff; color: #1B2B27; font: inherit; font-size: 16px;
        border: 1px solid #CFC8B8; border-radius: 10px;
    }
    .rq-input:focus { outline: 2px solid #0F6B54; outline-offset: 1px; }
    .rq-check { display: flex; align-items: center; gap: 8px; min-height: 44px; font-size: 16px; color: #1B2B27; }
    .rq-check input { width: 20px; height: 20px; accent-color: #0F6B54; }
    .rq-btn {
        display: inline-flex; align-items: center; justify-content: center;
        box-sizing: border-box; width: 100%; height: 44px; padding: 0 20px;
        background: #0F6B54; color: #fff; font: inherit; font-weight: 600;
        border: 0; border-radius: 14px; cursor: pointer; text-decoration: none;
    }
    .rq-btn:hover { background: #0B5240; }
    .rq-error { padding: 10px 12px; background: #FFF4DC; color: #4A3A12; font-size: 14px; border-radius: 10px; }
    .rq-note { margin: 0; text-align: center; font-size: 13px; color: #4F5F5A; }
    .rq-page { max-width: 480px; margin: 0 auto; padding: 24px 16px; }
    .rq-page h1 { margin: 0; font-size: 26px; line-height: 1.2; color: #1B2B27; }
    .rq-center { text-align: center; }
    .rq-link-btn { width: auto; margin-top: 20px; }
    .ts-control { min-height: 44px; border-color: #CFC8B8; border-radius: 10px; font-size: 16px; }
</style>
@endonce