<style>
    /* Unified Ecommerce Sales CRM Dashboard Theme — Light & Aurora Dark Mode */
    .ecrm-page {
        padding: 8px 14px 32px;
    }
    .ecrm-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 14px;
    }
    .ecrm-title {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: #143322;
        letter-spacing: -0.02em;
    }
    .ecrm-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ecrm-btn-primary {
        background: #1a472a;
        color: #ffffff !important;
        border: none;
        border-radius: 8px;
        padding: 9px 16px;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .ecrm-btn-primary:hover {
        background: #143821;
        transform: translateY(-1px);
    }
    .ecrm-btn-warm {
        background: #b8532a;
        color: #ffffff !important;
        border: none;
        border-radius: 8px;
        padding: 9px 16px;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .ecrm-btn-warm:hover {
        background: #9a4220;
        transform: translateY(-1px);
    }
    .ecrm-btn-outline {
        background: transparent;
        color: #b8532a !important;
        border: 1px solid #d99b82;
        border-radius: 7px;
        padding: 5px 12px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none !important;
    }
    .ecrm-btn-outline:hover {
        background: rgba(184, 83, 42, 0.1);
    }

    /* Filter Bar */
    .ecrm-filter-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }
    .ecrm-search-wrap {
        flex: 1 1 280px;
        position: relative;
    }
    .ecrm-search-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 13px;
    }
    .ecrm-search-wrap input {
        width: 100%;
        padding: 8px 12px 8px 34px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
    }
    .ecrm-filter-select {
        min-width: 150px;
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
    }

    /* 4-column KPI Cards with Colored Left Accent Strip */
    .ecrm-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 1199px) { .ecrm-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 600px) { .ecrm-kpi-grid { grid-template-columns: 1fr; } }
    .ecrm-kpi-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-left: 4px solid #1a472a;
        border-radius: 12px;
        padding: 15px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .ecrm-kpi-card.accent-green { border-left-color: #1a5d34; }
    .ecrm-kpi-card.accent-red { border-left-color: #c2410c; }
    .ecrm-kpi-card.accent-olive { border-left-color: #65a30d; }
    .ecrm-kpi-card.accent-amber { border-left-color: #d97706; }

    .ecrm-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .ecrm-kpi-icon.ic-green { background: #e8f3ea; color: #1a5d34; }
    .ecrm-kpi-icon.ic-red { background: #fdece6; color: #c2410c; }
    .ecrm-kpi-icon.ic-olive { background: #eef6df; color: #4d7c0f; }
    .ecrm-kpi-icon.ic-amber { background: #fef3c7; color: #b45309; }

    .ecrm-kpi-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 2px;
    }
    .ecrm-kpi-value {
        font-size: 26px;
        font-weight: 800;
        color: #143322;
        line-height: 1.15;
    }

    /* Main Register Card & Bottom Split Panels */
    .ecrm-panel {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 16px 18px;
        margin-bottom: 18px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .ecrm-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }
    .ecrm-panel-title {
        margin: 0;
        font-size: 16px;
        font-weight: 800;
        color: #143322;
    }
    .ecrm-table {
        width: 100%;
        border-collapse: collapse;
    }
    .ecrm-table thead th {
        background: #f3efe6;
        color: #1f2937;
        font-size: 12.5px;
        font-weight: 700;
        padding: 10px 12px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }
    .ecrm-table tbody td {
        padding: 11px 12px;
        font-size: 13px;
        color: #1e293b;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .ecrm-table tbody tr:last-child td { border-bottom: none; }
    .ecrm-table tbody tr:hover { background: rgba(148, 163, 184, 0.06); }

    .ecrm-bottom-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 991px) { .ecrm-bottom-grid { grid-template-columns: 1fr; } }

    /* Pills & Badges */
    .ecrm-pill {
        display: inline-block;
        padding: 4px 11px;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.25;
        white-space: nowrap;
    }
    .pill-green { background: #e2efd9; color: #1e5631; }
    .pill-amber { background: #fdecc8; color: #92400e; }
    .pill-red { background: #f8d7da; color: #991b1b; }
    .pill-blue { background: #dbeafe; color: #1e40af; }
    .pill-gray { background: #e2e8f0; color: #334155; }

    .ecrm-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #eef2f7;
        border-radius: 9px;
        margin-bottom: 8px;
    }
    .ecrm-list-row:last-child { margin-bottom: 0; }

    /* Midnight Velvet & Coral Aurora Dark Mode Overrides */
    html.akalp-dark .ecrm-title,
    html.akalp-dark .ecrm-panel-title,
    html.akalp-dark .ecrm-kpi-value {
        color: #ffffff !important;
    }
    html.akalp-dark .ecrm-kpi-label {
        color: #a89ec9 !important;
    }
    html.akalp-dark .ecrm-kpi-card,
    html.akalp-dark .ecrm-panel {
        background: rgba(20, 15, 34, 0.64) !important;
        border-color: rgba(255, 255, 255, 0.11) !important;
        backdrop-filter: blur(20px) saturate(145%);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08), 0 12px 32px rgba(0, 0, 0, 0.42);
    }
    html.akalp-dark .ecrm-kpi-card.accent-green { border-left-color: #10b981 !important; }
    html.akalp-dark .ecrm-kpi-card.accent-red { border-left-color: #f5365c !important; }
    html.akalp-dark .ecrm-kpi-card.accent-olive { border-left-color: #a78bfa !important; }
    html.akalp-dark .ecrm-kpi-card.accent-amber { border-left-color: #fb7185 !important; }

    html.akalp-dark .ecrm-kpi-icon.ic-green { background: rgba(16, 185, 129, 0.18) !important; color: #34d399 !important; }
    html.akalp-dark .ecrm-kpi-icon.ic-red { background: rgba(245, 54, 92, 0.20) !important; color: #ff6b8b !important; }
    html.akalp-dark .ecrm-kpi-icon.ic-olive { background: rgba(139, 92, 246, 0.20) !important; color: #c4b5fd !important; }
    html.akalp-dark .ecrm-kpi-icon.ic-amber { background: rgba(245, 158, 11, 0.20) !important; color: #fbbf24 !important; }

    html.akalp-dark .ecrm-search-wrap input,
    html.akalp-dark .ecrm-filter-select {
        background: rgba(13, 10, 22, 0.78) !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #f8f7fc !important;
    }
    html.akalp-dark .ecrm-table thead th {
        background: rgba(255, 255, 255, 0.04) !important;
        color: #a89ec9 !important;
        border-bottom-color: rgba(255, 255, 255, 0.10) !important;
    }
    html.akalp-dark .ecrm-table tbody td {
        color: #ede9fe !important;
        border-bottom-color: rgba(255, 255, 255, 0.06) !important;
    }
    html.akalp-dark .ecrm-list-row {
        background: rgba(255, 255, 255, 0.03) !important;
        border-color: rgba(255, 255, 255, 0.09) !important;
        color: #ede9fe !important;
    }
    html.akalp-dark .pill-green { background: rgba(16, 185, 129, 0.20) !important; color: #6ee7b7 !important; }
    html.akalp-dark .pill-amber { background: rgba(245, 158, 11, 0.20) !important; color: #fcd34d !important; }
    html.akalp-dark .pill-red { background: rgba(245, 54, 92, 0.22) !important; color: #fda4af !important; }
    html.akalp-dark .pill-blue { background: rgba(139, 92, 246, 0.22) !important; color: #c4b5fd !important; }
    html.akalp-dark .pill-gray { background: rgba(148, 163, 184, 0.18) !important; color: #cbd5e1 !important; }
    html.akalp-dark .ecrm-btn-primary,
    html.akalp-dark .ecrm-btn-warm {
        background: linear-gradient(135deg, #ff4b6e 0%, #f5365c 100%) !important;
        box-shadow: 0 6px 20px rgba(245, 54, 92, 0.38);
    }
    html.akalp-dark .ecrm-btn-outline {
        border-color: rgba(245, 54, 92, 0.45) !important;
        color: #fda4af !important;
    }
</style>
