<style>
    .md-page {
        --md-bg: #eef2f4;
        --md-card: #ffffff;
        --md-line: #e2e8f0;
        --md-text: #1e293b;
        --md-muted: #64748b;
        background: var(--md-bg);
        padding: 4px 2px 28px;
        color: var(--md-text);
    }
    .md-page * { box-sizing: border-box; }
    .md-page a { color: #245b80; font-weight: 600; text-decoration: none; }
    .md-page a:hover { color: #f5365c; }
    .md-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
        background: #ffffff;
        border: 1px solid var(--md-line);
        border-left: 4px solid #f5365c;
        border-radius: 14px;
        padding: 16px 20px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .md-top h1 { margin: 0; font-size: 22px; font-weight: 700; color: #1e293b; letter-spacing: -0.015em; }
    .md-top p { margin: 4px 0 0; color: var(--md-muted); font-size: 13px; }
    .md-filters { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .md-filters .form-control,
    .md-page .form-control {
        background: #ffffff;
        color: #1e293b;
        border: 1px solid #cbd5e1;
        height: 36px;
        border-radius: 8px;
        font-size: 13px;
    }
    .md-page .form-control:focus {
        border-color: #245b80;
        box-shadow: 0 0 0 3px rgba(36, 91, 128, 0.14);
    }
    .md-page label { color: #334155; font-weight: 600; font-size: 13px; }
    .md-page textarea.form-control { height: auto !important; min-height: 90px; padding: 8px 12px; }
    .md-filters #md_date_range { min-width: 240px; cursor: pointer; background: #f8fafc; font-weight: 500; }
    .md-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        color: #245b80 !important;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .md-btn:hover {
        background: #f1f5f9;
        border-color: #245b80;
        color: #245b80 !important;
    }
    .md-btn.primary {
        background: linear-gradient(135deg, #f5365c 0%, #245b80 100%);
        border-color: transparent;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(36, 91, 128, 0.2);
    }
    .md-btn.primary:hover {
        filter: brightness(1.06);
        color: #ffffff !important;
    }
    .md-btn.success { background: #10b981; border-color: #10b981; color: #ffffff !important; }
    .md-btn.success:hover { background: #059669; color: #ffffff !important; }
    .md-btn.danger { background: #f5365c; border-color: #f5365c; color: #ffffff !important; }
    .md-btn.danger:hover { background: #e0244a; color: #ffffff !important; }
    .md-card {
        background: var(--md-card);
        border: 1px solid var(--md-line);
        border-top: 3px solid #245b80;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .md-card h3 { margin: 0 0 12px; font-size: 15px; font-weight: 700; color: #1e293b; }
    .md-card-h { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 8px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; }
    .md-card-h h3 { margin: 0; }
    .md-table {
        width: 100%;
        font-size: 12.5px;
        color: #334155;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid var(--md-line);
        border-radius: 10px;
        overflow: hidden;
    }
    .md-table thead tr th {
        background: linear-gradient(to right, #020254, #245b80) !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 10px 10px;
        border: none !important;
    }
    .md-table tbody tr td {
        border-bottom: 1px solid #eef2f7;
        padding: 9px 10px;
        color: #334155;
    }
    .md-table tbody tr:last-child td { border-bottom: none; }
    .md-table tbody tr:hover td { background: rgba(36, 91, 128, 0.04); }
    .md-empty { color: var(--md-muted); padding: 18px 8px; text-align: center; }
    .md-badge { display: inline-block; border-radius: 999px; padding: 3px 10px; font-size: 11px; font-weight: 700; }
    .md-badge.pending, .md-badge.under_discussion { background: #fef3c7; color: #b45309; }
    .md-badge.approved, .md-badge.completed { background: #dcfce7; color: #15803d; }
    .md-badge.rejected, .md-badge.overdue { background: #ffe4e6; color: #be123c; }
    .md-badge.action_assigned, .md-badge.in_progress { background: #e0f2fe; color: #0369a1; }
    .md-badge.closed { background: #f1f5f9; color: #475569; }
    .md-badge.Critical, .md-badge.High { background: #ffe4e6; color: #be123c; }
    .md-badge.Medium { background: #ffedd5; color: #c2410c; }
    .md-badge.Low { background: #e0f2fe; color: #0369a1; }
    .md-stat-lbl { color: #64748b; font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
    .md-stat-val { font-size: 24px; font-weight: 800; color: #1e293b; margin-top: 4px; }
    .md-stat-val.danger { color: #f5365c; }
    .md-pre { white-space: pre-wrap; color: #334155; }
    .md-note-item { border-bottom: 1px solid #eef2f7; padding: 8px 0; }
    .md-note-meta { font-size: 11px; color: #64748b; margin-bottom: 2px; }
    .md-progress-item { display: block; margin-bottom: 12px; color: inherit; text-decoration: none; }
    .md-progress-item .row-l { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px; font-weight: 600; color: #334155; }
    .md-progress-track { height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
    .md-progress-track i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(to right, #f5365c, #245b80); }
    .md-btn.active {
        background: linear-gradient(135deg, #f5365c 0%, #245b80 100%);
        border-color: transparent;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(36, 91, 128, 0.2);
    }

    /* ============================================================
       DARK MODE — Concept 4: Midnight Velvet & Coral Aurora
       ============================================================ */
    html.akalp-dark .md-page {
        --md-bg: transparent;
        --md-card: rgba(20, 15, 34, 0.64);
        --md-line: rgba(255, 255, 255, 0.11);
        --md-text: #f8f7fc;
        --md-muted: #a89ec9;
        background: transparent !important;
        color: #f8f7fc;
    }
    html.akalp-dark .md-page a { color: #c4b5fd; }
    html.akalp-dark .md-page a:hover { color: #ff6b8a; }

    html.akalp-dark .md-top {
        background: rgba(20, 15, 34, 0.68) !important;
        backdrop-filter: blur(20px) saturate(145%);
        -webkit-backdrop-filter: blur(20px) saturate(145%);
        border: 1px solid rgba(255, 255, 255, 0.11) !important;
        border-left: 4px solid #ff4b6e !important;
        box-shadow: 0 12px 32px rgba(4, 2, 12, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.06) !important;
    }
    html.akalp-dark .md-top h1 { color: #ffffff !important; }
    html.akalp-dark .md-top p { color: #a89ec9 !important; }

    html.akalp-dark .md-card {
        background: rgba(20, 15, 34, 0.64) !important;
        backdrop-filter: blur(20px) saturate(145%);
        -webkit-backdrop-filter: blur(20px) saturate(145%);
        border: 1px solid rgba(255, 255, 255, 0.11) !important;
        border-top: 2px solid rgba(255, 75, 110, 0.55) !important;
        box-shadow: 0 12px 30px rgba(4, 2, 12, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.06) !important;
        color: #f8f7fc !important;
    }
    html.akalp-dark .md-card h3 { color: #ffffff !important; }
    html.akalp-dark .md-card-h { border-bottom-color: rgba(255, 255, 255, 0.09) !important; }
    html.akalp-dark .md-card p,
    html.akalp-dark .md-card strong { color: #e9e4ff; }

    html.akalp-dark .md-filters .form-control,
    html.akalp-dark .md-page .form-control,
    html.akalp-dark .md-filters #md_date_range {
        background: rgba(15, 11, 26, 0.82) !important;
        color: #f8f7fc !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
    }
    html.akalp-dark .md-page .form-control::placeholder { color: #8c82b0 !important; }
    html.akalp-dark .md-page .form-control:focus {
        border-color: #ff4b6e !important;
        box-shadow: 0 0 0 3px rgba(255, 75, 110, 0.22) !important;
    }
    html.akalp-dark .md-page label { color: #c4b5fd !important; }

    html.akalp-dark .md-btn {
        background: rgba(255, 255, 255, 0.06) !important;
        color: #e9e4ff !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
    }
    html.akalp-dark .md-btn:hover {
        background: rgba(255, 75, 110, 0.16) !important;
        border-color: rgba(255, 75, 110, 0.45) !important;
        color: #ffffff !important;
    }
    html.akalp-dark .md-btn.primary,
    html.akalp-dark .md-btn.active {
        background: linear-gradient(135deg, #ff4b6e 0%, #f5365c 100%) !important;
        border-color: transparent !important;
        color: #ffffff !important;
        box-shadow: 0 6px 18px rgba(255, 75, 110, 0.35) !important;
    }
    html.akalp-dark .md-btn.primary:hover,
    html.akalp-dark .md-btn.active:hover {
        filter: brightness(1.08);
        color: #ffffff !important;
    }
    html.akalp-dark .md-btn.success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        border-color: transparent !important;
        color: #ffffff !important;
    }
    html.akalp-dark .md-btn.danger {
        background: linear-gradient(135deg, #ff4b6e 0%, #e11d48 100%) !important;
        border-color: transparent !important;
        color: #ffffff !important;
    }

    html.akalp-dark .md-table {
        background: rgba(15, 11, 26, 0.62) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        color: #e9e4ff !important;
    }
    html.akalp-dark .md-table thead tr th {
        background: rgba(255, 255, 255, 0.05) !important;
        background-image: none !important;
        color: #c4b5fd !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    }
    html.akalp-dark .md-table tbody tr td {
        background: transparent !important;
        color: #e9e4ff !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07) !important;
    }
    html.akalp-dark .md-table tbody tr:hover td,
    html.akalp-dark .md-table tr.md-click:hover td {
        background: rgba(255, 75, 110, 0.09) !important;
    }
    html.akalp-dark .md-empty {
        color: #9b91be !important;
        background: transparent !important;
    }

    html.akalp-dark .md-badge.pending,
    html.akalp-dark .md-badge.under_discussion {
        background: rgba(245, 158, 11, 0.2) !important;
        color: #fcd34d !important;
        border: 1px solid rgba(245, 158, 11, 0.35);
    }
    html.akalp-dark .md-badge.approved,
    html.akalp-dark .md-badge.completed {
        background: rgba(16, 185, 129, 0.2) !important;
        color: #6ee7b7 !important;
        border: 1px solid rgba(16, 185, 129, 0.35);
    }
    html.akalp-dark .md-badge.rejected,
    html.akalp-dark .md-badge.overdue,
    html.akalp-dark .md-badge.Critical,
    html.akalp-dark .md-badge.High {
        background: rgba(255, 75, 110, 0.22) !important;
        color: #fda4af !important;
        border: 1px solid rgba(255, 75, 110, 0.4);
    }
    html.akalp-dark .md-badge.action_assigned,
    html.akalp-dark .md-badge.in_progress,
    html.akalp-dark .md-badge.Low {
        background: rgba(56, 189, 248, 0.2) !important;
        color: #7dd3fc !important;
        border: 1px solid rgba(56, 189, 248, 0.35);
    }
    html.akalp-dark .md-badge.Medium {
        background: rgba(249, 115, 22, 0.22) !important;
        color: #fdba74 !important;
        border: 1px solid rgba(249, 115, 22, 0.38);
    }
    html.akalp-dark .md-badge.closed {
        background: rgba(148, 163, 184, 0.18) !important;
        color: #cbd5e1 !important;
        border: 1px solid rgba(148, 163, 184, 0.3);
    }

    html.akalp-dark .md-stat-lbl { color: #a89ec9 !important; }
    html.akalp-dark .md-stat-val { color: #ffffff !important; }
    html.akalp-dark .md-stat-val.danger { color: #ff6b8a !important; }
    html.akalp-dark .md-pre { color: #e9e4ff !important; }
    html.akalp-dark .md-note-item { border-bottom-color: rgba(255, 255, 255, 0.09) !important; color: #e9e4ff; }
    html.akalp-dark .md-note-meta { color: #a89ec9 !important; }
    html.akalp-dark .md-progress-item .row-l { color: #e9e4ff !important; }
    html.akalp-dark .md-progress-track { background: rgba(255, 255, 255, 0.1) !important; }
    html.akalp-dark .md-progress-track i { background: linear-gradient(90deg, #ff4b6e, #8b5cf6) !important; }

    html.akalp-dark .md-page .pagination > li > a,
    html.akalp-dark .md-page .pagination > li > span {
        background: rgba(255, 255, 255, 0.06) !important;
        border-color: rgba(255, 255, 255, 0.12) !important;
        color: #e9e4ff !important;
    }
    html.akalp-dark .md-page .pagination > li > a:hover {
        background: rgba(255, 75, 110, 0.2) !important;
        border-color: rgba(255, 75, 110, 0.45) !important;
        color: #ffffff !important;
    }
    html.akalp-dark .md-page .pagination > .active > a,
    html.akalp-dark .md-page .pagination > .active > span {
        background: linear-gradient(135deg, #ff4b6e, #f5365c) !important;
        border-color: transparent !important;
        color: #ffffff !important;
    }
    html.akalp-dark .md-page .pagination > .disabled > span,
    html.akalp-dark .md-page .pagination > .disabled > a {
        background: rgba(255, 255, 255, 0.03) !important;
        color: #6b6387 !important;
    }
</style>
