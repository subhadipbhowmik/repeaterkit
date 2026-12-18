const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

(async () => {
    const svnDir = path.resolve(__dirname, '../../svn-assets');
    const browser = await chromium.launch({ headless: true });

    // 1. Generate Icon PNGs from icon.svg
    const iconSvgContent = fs.readFileSync(path.join(svnDir, 'icon.svg'), 'utf8');
    const pageIcon = await browser.newPage();
    await pageIcon.setContent(`<!DOCTYPE html><html><body style="margin:0;padding:0;background:transparent;overflow:hidden;">${iconSvgContent}</body></html>`);

    // 256x256
    await pageIcon.setViewportSize({ width: 256, height: 256 });
    await pageIcon.screenshot({ path: path.join(svnDir, 'icon-256x256.png'), omitBackground: true });

    // 128x128
    const pageIcon128 = await browser.newPage();
    await pageIcon128.setViewportSize({ width: 128, height: 128 });
    await pageIcon128.setContent(`<!DOCTYPE html><html><body style="margin:0;padding:0;background:transparent;overflow:hidden;"><svg width="128" height="128" viewBox="0 0 256 256">${iconSvgContent.replace(/^<svg[^>]*>|<\/svg>$/gi, '')}</svg></body></html>`);
    await pageIcon128.screenshot({ path: path.join(svnDir, 'icon-128x128.png'), omitBackground: true });

    // 2. Generate Light, Modern WordPress-Style Banner (1544x500 and 772x250)
    const bannerInnerHtml = `
      <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; }
        .banner-canvas {
          width: 1544px;
          height: 500px;
          background: linear-gradient(125deg, #ffffff 0%, #f1f7fe 55%, #eaf7f4 100%);
          color: #0f172a;
          display: flex;
          align-items: center;
          justify-content: space-between;
          padding: 52px 84px;
          position: relative;
          overflow: hidden;
        }
        .bg-dots {
          position: absolute;
          inset: 0;
          background-image: radial-gradient(#cbd5e1 1.25px, transparent 1.25px);
          background-size: 26px 26px;
          opacity: 0.45;
          z-index: 0;
        }
        .bg-glow-blue {
          position: absolute;
          width: 680px;
          height: 680px;
          border-radius: 50%;
          background: radial-gradient(circle, rgba(34, 113, 177, 0.12) 0%, rgba(34, 113, 177, 0) 70%);
          top: -220px;
          right: -80px;
          z-index: 0;
        }
        .bg-glow-teal {
          position: absolute;
          width: 520px;
          height: 520px;
          border-radius: 50%;
          background: radial-gradient(circle, rgba(16, 185, 129, 0.10) 0%, rgba(16, 185, 129, 0) 70%);
          bottom: -200px;
          left: 80px;
          z-index: 0;
        }
        .content {
          max-width: 710px;
          z-index: 2;
        }
        .eyebrow {
          display: inline-flex;
          align-items: center;
          gap: 10px;
          background: #ffffff;
          border: 1px solid #cbd5e1;
          box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
          color: #135e96;
          font-size: 16px;
          font-weight: 700;
          letter-spacing: 0.8px;
          text-transform: uppercase;
          padding: 8px 18px;
          border-radius: 999px;
          margin-bottom: 22px;
        }
        .eyebrow-dot {
          width: 10px;
          height: 10px;
          border-radius: 50%;
          background: #10b981;
        }
        h1 {
          font-size: 62px;
          font-weight: 800;
          line-height: 1.1;
          margin-bottom: 18px;
          letter-spacing: -1.2px;
          color: #0f172a;
        }
        h1 span {
          color: #2271b1;
        }
        p {
          font-size: 23px;
          color: #475569;
          line-height: 1.48;
          font-weight: 400;
          max-width: 650px;
        }
        .pills {
          display: flex;
          flex-wrap: wrap;
          gap: 12px;
          margin-top: 28px;
        }
        .pill {
          background: #ffffff;
          border: 1px solid #dbe4ee;
          box-shadow: 0 2px 4px rgba(15, 23, 42, 0.04);
          padding: 10px 18px;
          border-radius: 10px;
          font-size: 16px;
          font-weight: 600;
          color: #1e293b;
          display: inline-flex;
          align-items: center;
          gap: 8px;
        }
        .pill-check {
          width: 20px;
          height: 20px;
          border-radius: 50%;
          background: #dcfce7;
          color: #15803d;
          font-size: 12px;
          font-weight: 800;
          display: inline-flex;
          align-items: center;
          justify-content: center;
        }
        .mockup-wrap {
          position: relative;
          z-index: 2;
        }
        .preview-card {
          width: 600px;
          background: #ffffff;
          border-radius: 16px;
          box-shadow: 0 22px 45px -10px rgba(15, 23, 42, 0.14), 0 0 0 1px rgba(15, 23, 42, 0.07);
          overflow: hidden;
        }
        .card-topbar {
          display: flex;
          justify-content: space-between;
          align-items: center;
          padding: 14px 20px;
          background: #f8fafc;
          border-bottom: 1px solid #e2e8f0;
        }
        .card-title-group {
          display: flex;
          align-items: center;
          gap: 10px;
        }
        .card-title {
          font-size: 16px;
          font-weight: 700;
          color: #0f172a;
        }
        .card-badge {
          background: #e0f2fe;
          color: #0369a1;
          font-size: 12px;
          padding: 3px 10px;
          border-radius: 999px;
          font-weight: 700;
        }
        .card-toolbar {
          font-size: 12px;
          font-weight: 600;
          color: #2271b1;
        }
        .table-head {
          display: grid;
          grid-template-columns: 36px 1.4fr 1fr 86px 74px;
          gap: 10px;
          padding: 10px 20px;
          background: #f1f5f9;
          border-bottom: 1px solid #e2e8f0;
          font-size: 12px;
          font-weight: 700;
          color: #475569;
        }
        .table-row {
          display: grid;
          grid-template-columns: 36px 1.4fr 1fr 86px 74px;
          gap: 10px;
          align-items: center;
          padding: 12px 20px;
          border-bottom: 1px solid #f1f5f9;
          background: #ffffff;
        }
        .table-row.highlight {
          background: #f8fbff;
        }
        .row-num {
          font-size: 12px;
          font-weight: 700;
          color: #64748b;
          display: flex;
          align-items: center;
          gap: 4px;
        }
        .cell-box {
          height: 34px;
          border: 1px solid #cbd5e1;
          border-radius: 6px;
          background: #ffffff;
          padding: 0 10px;
          display: flex;
          align-items: center;
          justify-content: space-between;
          font-size: 13px;
          color: #1e293b;
          font-weight: 500;
        }
        .table-row.highlight .cell-box.focus {
          border-color: #2271b1;
          box-shadow: 0 0 0 1px #2271b1;
        }
        .color-chip {
          display: inline-flex;
          align-items: center;
          gap: 6px;
          font-size: 12px;
          font-weight: 600;
          color: #334155;
        }
        .swatch {
          width: 16px;
          height: 16px;
          border-radius: 4px;
          border: 1px solid rgba(0,0,0,0.1);
        }
        .row-actions {
          display: flex;
          align-items: center;
          justify-content: flex-end;
          gap: 6px;
          color: #64748b;
          font-size: 13px;
        }
        .row-del {
          color: #dc2626;
          font-weight: 700;
        }
        .card-footer {
          display: flex;
          justify-content: space-between;
          align-items: center;
          padding: 14px 20px;
          background: #f8fafc;
        }
        .add-btn {
          background: #2271b1;
          color: #ffffff;
          padding: 8px 18px;
          border-radius: 6px;
          font-size: 14px;
          font-weight: 600;
          display: inline-flex;
          align-items: center;
          gap: 6px;
        }
        .row-count {
          font-size: 13px;
          color: #64748b;
          font-weight: 600;
        }
        .floating-badge {
          position: absolute;
          top: -16px;
          right: 20px;
          background: #0f766e;
          color: #ffffff;
          font-size: 13px;
          font-weight: 700;
          padding: 6px 14px;
          border-radius: 999px;
          box-shadow: 0 8px 16px rgba(15, 118, 110, 0.25);
        }
      </style>
      <div class="banner-canvas">
        <div class="bg-dots"></div>
        <div class="bg-glow-blue"></div>
        <div class="bg-glow-teal"></div>
        <div class="content">
          <div class="eyebrow"><span class="eyebrow-dot"></span> Free &amp; Open Source for ACF &amp; SCF</div>
          <h1>RepeaterKit <span>for ACF</span></h1>
          <p>Create repeatable rows of structured content in ACF Free and Secure Custom Fields - fast, accessible, and zero bloat.</p>
          <div class="pills">
            <div class="pill"><span class="pill-check">&#10003;</span> Table, Block &amp; Row Layouts</div>
            <div class="pill"><span class="pill-check">&#10003;</span> 19+ Subfield Types</div>
            <div class="pill"><span class="pill-check">&#10003;</span> Single-Meta Speed</div>
          </div>
        </div>
        <div class="mockup-wrap">
          <div class="floating-badge">100% Free &bull; WCAG 2.2 AA</div>
          <div class="preview-card">
            <div class="card-topbar">
              <div class="card-title-group">
                <span class="card-title">FAQ Items</span>
                <span class="card-badge">Repeater Field</span>
              </div>
              <span class="card-toolbar">Export JSON &middot; Import JSON</span>
            </div>
            <div class="table-head">
              <div>#</div>
              <div>Question</div>
              <div>Category</div>
              <div>Accent</div>
              <div style="text-align:right;">Actions</div>
            </div>
            <div class="table-row">
              <div class="row-num">&#9776; 1</div>
              <div class="cell-box">How does storage work?</div>
              <div class="cell-box"><span>Technical</span><span>&#9662;</span></div>
              <div class="color-chip"><span class="swatch" style="background:#2271b1;"></span> #2271b1</div>
              <div class="row-actions"><span>&#8593;</span><span>&#8595;</span><span class="row-del">&times;</span></div>
            </div>
            <div class="table-row highlight">
              <div class="row-num">&#9776; 2</div>
              <div class="cell-box focus">Is ACF Pro required?</div>
              <div class="cell-box"><span>General</span><span>&#9662;</span></div>
              <div class="color-chip"><span class="swatch" style="background:#10b981;"></span> #10b981</div>
              <div class="row-actions"><span>&#8593;</span><span>&#8595;</span><span class="row-del">&times;</span></div>
            </div>
            <div class="card-footer">
              <div class="add-btn">+ Add Row</div>
              <div class="row-count">2 rows</div>
            </div>
          </div>
        </div>
      </div>
    `;

    const pageBanner = await browser.newPage();
    await pageBanner.setViewportSize({ width: 1544, height: 500 });
    await pageBanner.setContent(`<!DOCTYPE html><html><body style="margin:0;padding:0;overflow:hidden;">${bannerInnerHtml}</body></html>`);
    await pageBanner.screenshot({ path: path.join(svnDir, 'banner-1544x500.png') });

    // 772x250
    const pageBanner772 = await browser.newPage();
    await pageBanner772.setViewportSize({ width: 772, height: 250 });
    await pageBanner772.setContent(`
      <!DOCTYPE html><html><body style="margin:0;padding:0;overflow:hidden;"><div style="transform-origin:top left;transform:scale(0.5);width:1544px;height:500px;">${bannerInnerHtml}</div></body></html>
    `);
    await pageBanner772.screenshot({ path: path.join(svnDir, 'banner-772x250.png') });

    await browser.close();
    console.log('SVN assets generated successfully.');
})();
