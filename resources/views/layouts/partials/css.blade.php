<link rel="icon" type="image/png" href="{{ asset('img/akalp-logo.png') }}?v=2">
<link rel="shortcut icon" type="image/png" href="{{ asset('img/akalp-logo.png') }}?v=2">
<link rel="apple-touch-icon" href="{{ asset('img/akalp-logo.png') }}?v=2">

<link rel="stylesheet" href="{{ asset('css/vendor.css?v='.$asset_v) }}">

@if( in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) )
	<link rel="stylesheet" href="{{ asset('css/rtl.css?v='.$asset_v) }}">
@endif

@yield('css')

<!-- app css -->
<link rel="stylesheet" href="{{ asset('css/app.css?v='.$asset_v) }}">

@if(isset($pos_layout) && $pos_layout)
	<style type="text/css">
		.content{
			padding-bottom: 0px !important;
		}
	</style>
@endif
<style type="text/css">
	/*
	* Pattern lock css
	* Pattern direction
	* http://ignitersworld.com/lab/patternLock.html
	*/
	.patt-wrap {
	  z-index: 10;
	}
	.patt-circ.hovered {
	  background-color: #cde2f2;
	  border: none;
	}
	.patt-circ.hovered .patt-dots {
	  display: none;
	}
	.patt-circ.dir {
	  background-image: url("{{asset('/img/pattern-directionicon-arrow.png')}}");
	  background-position: center;
	  background-repeat: no-repeat;
	}
	.patt-circ.e {
	  -webkit-transform: rotate(0);
	  transform: rotate(0);
	}
	.patt-circ.s-e {
	  -webkit-transform: rotate(45deg);
	  transform: rotate(45deg);
	}
	.patt-circ.s {
	  -webkit-transform: rotate(90deg);
	  transform: rotate(90deg);
	}
	.patt-circ.s-w {
	  -webkit-transform: rotate(135deg);
	  transform: rotate(135deg);
	}
	.patt-circ.w {
	  -webkit-transform: rotate(180deg);
	  transform: rotate(180deg);
	}
	.patt-circ.n-w {
	  -webkit-transform: rotate(225deg);
	   transform: rotate(225deg);
	}
	.patt-circ.n {
	  -webkit-transform: rotate(270deg);
	  transform: rotate(270deg);
	}
	.patt-circ.n-e {
	  -webkit-transform: rotate(315deg);
	  transform: rotate(315deg);
	}
</style>
<style type="text/css">
    :root {
        --akalp-pink: #f5365c;
        --akalp-coral: #f64e70;
        --akalp-blue: #245b80;
        --akalp-navy: #020254;
        --akalp-bg: #eef2f4;
        --akalp-surface: #ffffff;
        --akalp-border: #e2e8f0;
        --akalp-text: #1e293b;
        --akalp-muted: #64748b;
    }

    body, h1, h2, h3, h4, h5, h6, .main-header .logo {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    }

    /* Bitrix24-inspired Workspace Canvas */
    body, .wrapper, .content-wrapper {
        background-color: var(--akalp-bg) !important;
        color: var(--akalp-text);
    }

    /* Top Global Bar (Bitrix24 layout with website #f5365c -> #245b80 palette) */
    .main-header {
        box-shadow: 0 2px 12px rgba(2, 2, 84, 0.12);
        border-bottom: 1px solid rgba(255, 255, 255, 0.14);
    }
    .skin-red-light .main-header .logo {
        background: linear-gradient(135deg, #f5365c 0%, #f64e70 100%) !important;
        font-weight: 700;
        letter-spacing: -0.01em;
    }
    .skin-red-light .main-header .navbar {
        background: linear-gradient(to right, #f64e70 0%, #245b80 100%) !important;
    }
    .main-header .navbar .btn.btn-flat {
        border-radius: 8px !important;
        transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
    }
    .main-header .navbar .btn.btn-flat:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.16);
    }
    .main-header .navbar-custom-menu .navbar-nav > li > a {
        border-radius: 8px;
        margin: 6px 3px;
        padding-top: 9px;
        padding-bottom: 9px;
    }

    /* Bitrix24 Left Navigation Rail */
    .main-sidebar {
        background-color: var(--akalp-surface) !important;
        border-right: 1px solid var(--akalp-border) !important;
        box-shadow: 2px 0 14px rgba(15, 23, 42, 0.03) !important;
    }
    .sidebar {
        padding-top: 8px;
    }
    .sidebar-menu > li {
        margin: 2px 0;
    }
    .sidebar-menu > li > a {
        border-radius: 10px !important;
        margin: 2px 6px !important;
        padding: 9px 12px !important;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.35;
        color: #334155 !important;
        border-left: 3px solid transparent;
        white-space: normal !important;
        display: flex !important;
        align-items: center;
        transition: background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease;
    }
    .sidebar-menu > li.treeview > a {
        padding-right: 26px !important;
    }
    .sidebar-menu > li > a > span:not(.pull-right-container) {
        flex: 1;
        min-width: 0;
        overflow-wrap: break-word;
    }
    .sidebar-menu > li > a > .pull-right-container {
        right: 8px !important;
    }
    @media (min-width: 768px) {
        body.sidebar-collapse .sidebar-menu > li > a {
            display: block !important;
            margin: 0 !important;
            padding: 12px 5px 12px 15px !important;
            white-space: nowrap !important;
        }
    }
    .sidebar-menu > li > a > i,
    .sidebar-menu > li > a > .fa,
    .sidebar-menu > li > a > .fas {
        width: 20px;
        flex-shrink: 0;
        text-align: center;
        margin-right: 6px;
        color: var(--akalp-muted);
        transition: color 0.18s ease;
    }
    .sidebar-menu > li:hover > a,
    .sidebar-menu > li.active > a {
        background: linear-gradient(to right, rgba(245, 54, 92, 0.10), rgba(36, 91, 128, 0.07)) !important;
        color: #245b80 !important;
        font-weight: 600;
        border-left-color: #f5365c;
    }
    .sidebar-menu > li:hover > a > i,
    .sidebar-menu > li.active > a > i,
    .sidebar-menu > li:hover > a > .fa,
    .sidebar-menu > li.active > a > .fa,
    .sidebar-menu > li:hover > a > .fas,
    .sidebar-menu > li.active > a > .fas {
        color: #f5365c !important;
    }
    .sidebar-menu .treeview-menu {
        background: transparent !important;
        margin: 2px 6px 6px 20px !important;
        padding-left: 8px !important;
        border-left: 2px solid #e2e8f0;
    }
    .sidebar-menu .treeview-menu > li > a {
        border-radius: 8px !important;
        padding: 7px 10px !important;
        font-size: 12.5px !important;
        line-height: 1.35;
        white-space: normal !important;
        color: #475569 !important;
    }
    .sidebar-menu .treeview-menu > li.active > a,
    .sidebar-menu .treeview-menu > li > a:hover {
        background: rgba(36, 91, 128, 0.08) !important;
        color: #245b80 !important;
        font-weight: 600;
    }

    /* Page Headers (Bitrix24 clean toolbar + dashboard gradient band) */
    .content-wrapper > .content-header:not(.content-header-custom) {
        background: var(--akalp-surface);
        border-bottom: 1px solid var(--akalp-border);
        padding: 14px 22px;
        margin-bottom: 6px;
    }
    .content-wrapper > .content-header:not(.content-header-custom) > h1 {
        font-size: 20px;
        font-weight: 700;
        color: var(--akalp-text);
        letter-spacing: -0.015em;
    }
    .content-wrapper > .content-header:not(.content-header-custom) > h1 > small {
        color: var(--akalp-muted);
        font-weight: 500;
    }
    .content-wrapper .content-header-custom {
        background: linear-gradient(120deg, #f5365c 0%, #245b80 100%) !important;
    }
    .content {
        padding: 18px 22px 28px;
    }

    /* Bitrix24 CRM Cards (.box, .info-box, .small-box) */
    .box {
        border-radius: 14px !important;
        border: 1px solid var(--akalp-border) !important;
        background: var(--akalp-surface) !important;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04) !important;
        margin-bottom: 20px;
        overflow: hidden;
        transition: box-shadow 0.2s ease;
    }
    .box:hover {
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07) !important;
    }
    .box.box-primary { border-top: 3px solid #245b80 !important; }
    .box.box-info    { border-top: 3px solid #245b80 !important; }
    .box.box-success { border-top: 3px solid #10b981 !important; }
    .box.box-danger  { border-top: 3px solid #f5365c !important; }
    .box.box-warning { border-top: 3px solid #f59e0b !important; }
    .box-header.with-border {
        border-bottom: 1px solid #f1f5f9 !important;
        padding: 14px 18px !important;
        background-color: var(--akalp-surface);
    }
    .box-header .box-title {
        font-size: 15px !important;
        font-weight: 600 !important;
        color: var(--akalp-text);
        letter-spacing: -0.01em;
    }
    .box-body {
        padding: 16px 18px;
    }
    .info-box, .small-box {
        border-radius: 14px !important;
        border: 1px solid var(--akalp-border);
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04) !important;
        overflow: hidden;
    }

    /* Bitrix24 Nav Tabs */
    .nav-tabs-custom {
        border-radius: 14px !important;
        border: 1px solid var(--akalp-border);
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04) !important;
        overflow: hidden;
    }
    .nav-tabs-custom > .nav-tabs {
        background: #f8fafc;
        border-bottom: 1px solid var(--akalp-border);
        padding: 4px 12px 0;
    }
    .nav-tabs-custom > .nav-tabs > li > a {
        color: var(--akalp-muted);
        font-weight: 600;
        font-size: 13px;
        border-radius: 8px 8px 0 0;
        padding: 10px 14px;
    }
    .nav-tabs-custom > .nav-tabs > li.active {
        border-top-color: #f5365c !important;
    }
    .nav-tabs-custom > .nav-tabs > li.active > a {
        color: #245b80 !important;
        background: #ffffff !important;
    }

    /* Modern CRM Inputs, Select2 & Buttons */
    .form-control,
    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
        border-radius: 8px !important;
        border-color: #cbd5e1 !important;
        min-height: 36px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .select2-container--default .select2-results > .select2-results__options {
        max-height: 360px !important;
    }
    .form-control:focus {
        border-color: #245b80 !important;
        box-shadow: 0 0 0 3px rgba(36, 91, 128, 0.14) !important;
    }
    .btn {
        border-radius: 8px;
        font-weight: 600;
        letter-spacing: 0.01em;
        transition: all 0.15s ease;
    }
    .btn-primary {
        background-color: #245b80 !important;
        border-color: #245b80 !important;
    }
    .btn-primary:hover, .btn-primary:focus {
        background-color: #1b4663 !important;
        border-color: #1b4663 !important;
    }
    .btn-danger {
        background-color: #f5365c !important;
        border-color: #f5365c !important;
    }
    .btn-danger:hover, .btn-danger:focus {
        background-color: #e0244a !important;
        border-color: #e0244a !important;
    }
    .btn-info {
        background-color: #245b80 !important;
        border-color: #245b80 !important;
        opacity: 0.92;
    }
    .label, .badge {
        border-radius: 999px;
        padding: 3px 9px;
        font-weight: 600;
        font-size: 11px;
    }

    /* Bitrix24 CRM Tables & DataTables (Website #020254 / #245b80 headers, clean hairline rows) */
    .table,
    table.dataTable {
        border-collapse: separate !important;
        border-spacing: 0;
        border: 1px solid var(--akalp-border) !important;
        border-radius: 10px;
        overflow: hidden;
        background: var(--akalp-surface);
    }
    table thead tr th,
    table.dataTable thead tr th {
        background: linear-gradient(to right, #020254, #245b80) !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 11px 12px !important;
        border: none !important;
        border-bottom: 1px solid #1b4663 !important;
    }
    table tbody tr,
    table.dataTable tbody tr {
        border: none !important;
        transition: background-color 0.12s ease;
    }
    table tbody tr:hover,
    table.dataTable tbody tr:hover {
        background-color: rgba(36, 91, 128, 0.05) !important;
    }
    table tbody tr td,
    table.dataTable tbody tr td {
        border: none !important;
        border-bottom: 1px solid #eef2f7 !important;
        padding: 10px 12px !important;
        vertical-align: middle !important;
        color: #334155;
        font-size: 13px;
    }
    .pagination > li > a,
    .pagination > li > span {
        border-radius: 8px !important;
        margin: 0 2px;
        border-color: var(--akalp-border);
        color: #334155;
    }
    .pagination > .active > a,
    .pagination > .active > a:hover,
    .pagination > .active > span {
        background-color: #245b80 !important;
        border-color: #245b80 !important;
        color: #ffffff !important;
    }

    /* Modals & Footer */
    .modal-content {
        border-radius: 14px !important;
        border: none !important;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22) !important;
        overflow: hidden;
    }
    .modal-header {
        border-bottom: 1px solid #f1f5f9;
        padding: 16px 20px;
    }
    .main-footer {
        background: var(--akalp-surface) !important;
        border-top: 1px solid var(--akalp-border) !important;
        color: var(--akalp-muted) !important;
        font-size: 12.5px;
    }

    /* Modern FullCalendar Styling */
    .fc-toolbar {
        margin-bottom: 14px !important;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fc-toolbar h2 {
        font-size: 16px !important;
        font-weight: 600 !important;
        color: #1e293b;
        margin: 0 !important;
    }
    .fc .fc-button {
        background: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        color: #334155 !important;
        text-shadow: none !important;
        box-shadow: none !important;
        border-radius: 8px !important;
        padding: 4px 10px !important;
        height: auto !important;
        font-size: 12.5px !important;
        font-weight: 500 !important;
        text-transform: capitalize;
        transition: all 0.15s ease;
    }
    .fc .fc-button:hover {
        background: #eef2f7 !important;
        color: #0f172a !important;
    }
    .fc .fc-state-active,
    .fc .fc-button-active {
        background: linear-gradient(to right, #f64e70, #245b80) !important;
        color: #ffffff !important;
        border-color: transparent !important;
    }
    .fc-day-header {
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 8px 4px !important;
        border-color: #e2e8f0 !important;
    }
    .fc td, .fc th {
        border-color: #e2e8f0 !important;
    }
    .fc-day-number {
        font-size: 12.5px;
        font-weight: 500;
        color: #334155;
        padding: 5px 6px !important;
    }
    .fc-today {
        background: rgba(246, 78, 112, 0.07) !important;
    }
    .fc-today .fc-day-number {
        background: #f5365c;
        color: #ffffff !important;
        border-radius: 999px;
        min-width: 22px;
        height: 22px;
        line-height: 22px;
        text-align: center;
        padding: 0 5px !important;
        margin: 3px;
        display: inline-block;
    }
    .fc-event {
        border-radius: 6px !important;
        padding: 2px 5px !important;
        font-size: 11px !important;
        border: none !important;
    }

    /* Subtle Scrollbars */
    ::-webkit-scrollbar {
        width: 7px;
        height: 7px;
    }
    ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }
    ::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    /* =====================================================================
       AKALP GLOBAL DARK THEME (activated via html.akalp-dark; Light default)
       ===================================================================== */
    #akalp_theme_toggle {
        background: linear-gradient(135deg, #1e293b 0%, #312e81 100%) !important;
        color: #c7d2fe !important;
        border: 1px solid rgba(199, 210, 254, 0.35) !important;
        border-radius: 8px !important;
        padding: 5px 10px !important;
        line-height: 1.4;
        box-shadow: 0 2px 10px rgba(30, 41, 59, 0.35);
        transition: background 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
    }
    #akalp_theme_toggle #akalp_theme_icon {
        color: #c7d2fe !important;
        text-shadow: 0 0 8px rgba(147, 197, 253, 0.75);
    }
    #akalp_theme_toggle:hover {
        background: linear-gradient(135deg, #0f172a 0%, #3730a3 100%) !important;
        box-shadow: 0 4px 14px rgba(49, 46, 129, 0.55);
        transform: translateY(-1px);
    }
    html.akalp-dark #akalp_theme_toggle {
        background: rgba(255, 255, 255, 0.09) !important;
        color: #f4f4f5 !important;
        border: 1px solid rgba(255, 255, 255, 0.16) !important;
        border-radius: 10px !important;
        backdrop-filter: blur(12px);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12), 0 4px 12px rgba(0, 0, 0, 0.25);
    }
    html.akalp-dark #akalp_theme_toggle #akalp_theme_icon {
        color: #fde68a !important;
        text-shadow: 0 0 8px rgba(253, 230, 138, 0.75);
    }
    html.akalp-dark #akalp_theme_toggle:hover {
        background: rgba(255, 255, 255, 0.16) !important;
        border-color: rgba(255, 255, 255, 0.28) !important;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
    }
    html.akalp-dark .akalp-header-date-pill {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 10px;
        padding: 5px 12px;
        font-size: 12.5px;
        letter-spacing: 0.02em;
        backdrop-filter: blur(12px);
    }

    html.akalp-dark {
        color-scheme: dark;
        --akalp-bg: #0d0a16;
        --akalp-surface: rgba(20, 15, 34, 0.64);
        --akalp-border: rgba(255, 255, 255, 0.11);
        --akalp-text: #f8f7fc;
        --akalp-muted: #a89ec9;
        --akalp-accent: #f5365c;
        --akalp-violet: #8b5cf6;
    }
    html.akalp-dark body,
    html.akalp-dark .wrapper {
        background-color: #0d0a16 !important;
        background-image:
            radial-gradient(ellipse 58% 48% at 24% 38%, rgba(124, 58, 237, 0.28) 0%, rgba(91, 33, 182, 0.11) 46%, transparent 74%),
            radial-gradient(ellipse 52% 46% at 74% 48%, rgba(245, 54, 92, 0.22) 0%, rgba(190, 24, 93, 0.10) 48%, transparent 76%),
            radial-gradient(ellipse 46% 40% at 86% 18%, rgba(139, 92, 246, 0.18) 0%, transparent 70%),
            radial-gradient(ellipse 44% 38% at 12% 86%, rgba(244, 63, 94, 0.14) 0%, transparent 68%) !important;
        background-attachment: fixed !important;
        color: #f8f7fc !important;
    }
    html.akalp-dark .content-wrapper {
        background: transparent !important;
        color: #f8f7fc !important;
    }
    html.akalp-dark .content-header-custom,
    html.akalp-dark .home-header-custom,
    html.akalp-dark .bg-gradient-primary,
    html.akalp-dark .content-wrapper > .content-header.content-header-custom {
        background: transparent !important;
        background-image: none !important;
        border: none !important;
        box-shadow: none !important;
        height: auto !important;
        min-height: 0 !important;
        padding: 20px 22px 6px !important;
        margin: 0 !important;
        position: static !important;
    }
    html.akalp-dark .content-custom,
    html.akalp-dark .content-wrapper > .content.content-custom {
        margin-top: 0 !important;
        padding: 8px 22px 28px !important;
        position: relative !important;
        clear: both !important;
    }
    html.akalp-dark .content-custom > br:first-child {
        display: none;
    }
    html.akalp-dark .akalp-welcome-sub {
        color: rgba(196, 181, 253, 0.72) !important;
    }
    html.akalp-dark .main-header {
        background: rgba(13, 10, 22, 0.76) !important;
        backdrop-filter: blur(22px) saturate(145%) !important;
        -webkit-backdrop-filter: blur(22px) saturate(145%) !important;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.42);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    html.akalp-dark .skin-red-light .main-header .logo {
        background: transparent !important;
        color: #ffffff !important;
        border-right: 1px solid rgba(255, 255, 255, 0.08);
    }
    html.akalp-dark .skin-red-light .main-header .navbar {
        background: transparent !important;
    }
    html.akalp-dark .main-sidebar,
    html.akalp-dark .left-side {
        background: rgba(13, 10, 22, 0.86) !important;
        backdrop-filter: blur(24px) saturate(145%) !important;
        -webkit-backdrop-filter: blur(24px) saturate(145%) !important;
        border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
        box-shadow: 4px 0 32px rgba(0, 0, 0, 0.45) !important;
    }
    html.akalp-dark .sidebar-menu > li > a {
        color: #b4a7d6 !important;
        border-radius: 999px !important;
        margin: 4px 12px !important;
        padding: 10px 16px !important;
        border-left: none !important;
        transition: all 0.18s ease;
    }
    html.akalp-dark .sidebar-menu > li > a > i,
    html.akalp-dark .sidebar-menu > li > a > .fa,
    html.akalp-dark .sidebar-menu > li > a > .fas {
        color: #9f8fd1;
    }
    html.akalp-dark .sidebar-menu > li:hover > a {
        background: rgba(139, 92, 246, 0.14) !important;
        color: #ffffff !important;
    }
    html.akalp-dark .sidebar-menu > li.active > a {
        background: linear-gradient(90deg, #ff4b6e 0%, #f5365c 100%) !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        box-shadow: 0 8px 26px rgba(245, 54, 92, 0.48) !important;
    }
    html.akalp-dark .sidebar-menu > li.active > a > i,
    html.akalp-dark .sidebar-menu > li.active > a > .fa,
    html.akalp-dark .sidebar-menu > li.active > a > .fas {
        color: #ffffff !important;
    }
    html.akalp-dark .skin-red-light .sidebar-menu > li > .treeview-menu,
    html.akalp-dark .sidebar-menu .treeview-menu {
        background: rgba(20, 15, 34, 0.85) !important;
        border-left: 2px solid rgba(245, 54, 92, 0.42) !important;
        border-radius: 10px;
        margin: 4px 14px 6px 20px;
        padding: 4px 0;
    }
    html.akalp-dark .skin-red-light .sidebar-menu > li > .treeview-menu > li > a,
    html.akalp-dark .sidebar-menu .treeview-menu > li > a {
        color: #c4b5fd !important;
        background: transparent !important;
        border-radius: 8px;
    }
    html.akalp-dark .skin-red-light .sidebar-menu > li > .treeview-menu > li.active > a,
    html.akalp-dark .skin-red-light .sidebar-menu > li > .treeview-menu > li > a:hover,
    html.akalp-dark .sidebar-menu .treeview-menu > li.active > a,
    html.akalp-dark .sidebar-menu .treeview-menu > li > a:hover {
        background: rgba(245, 54, 92, 0.18) !important;
        color: #ffffff !important;
    }

    /* Page headers, boxes, cards, tabs */
    html.akalp-dark .content-wrapper > .content-header:not(.content-header-custom) {
        background: transparent !important;
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
    }
    html.akalp-dark .content-wrapper > .content-header:not(.content-header-custom) > h1,
    html.akalp-dark h1, html.akalp-dark h2, html.akalp-dark h3, html.akalp-dark h4, html.akalp-dark h5 {
        color: #ffffff;
    }
    html.akalp-dark .box,
    html.akalp-dark .info-box,
    html.akalp-dark .nav-tabs-custom,
    html.akalp-dark .well,
    html.akalp-dark .panel,
    html.akalp-dark .bg-white,
    html.akalp-dark .bg-light-gray,
    html.akalp-dark .pos-tab-container,
    html.akalp-dark .pos-tab-content {
        background: rgba(20, 15, 34, 0.64) !important;
        backdrop-filter: blur(20px) saturate(145%) !important;
        -webkit-backdrop-filter: blur(20px) saturate(145%) !important;
        border: 1px solid rgba(255, 255, 255, 0.11) !important;
        border-radius: 16px !important;
        color: #f8f7fc !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08), 0 14px 36px rgba(0, 0, 0, 0.44) !important;
    }
    html.akalp-dark .box-header.with-border,
    html.akalp-dark .modal-header {
        background: rgba(255, 255, 255, 0.025) !important;
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
        border-top-left-radius: 16px;
        border-top-right-radius: 16px;
    }
    html.akalp-dark .btn-primary,
    html.akalp-dark .clock_in_btn {
        background: linear-gradient(135deg, #ff4b6e 0%, #f5365c 100%) !important;
        border: none !important;
        border-radius: 10px !important;
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0 6px 20px rgba(245, 54, 92, 0.40) !important;
    }
    html.akalp-dark .btn-primary:hover,
    html.akalp-dark .clock_in_btn:hover {
        filter: brightness(1.08);
        transform: translateY(-1px);
    }
    html.akalp-dark .box-header .box-title {
        color: #ffffff !important;
    }
    html.akalp-dark .nav-tabs-custom > .nav-tabs {
        background: rgba(13, 10, 22, 0.72) !important;
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
        border-top-left-radius: 16px;
        border-top-right-radius: 16px;
    }
    html.akalp-dark .nav-tabs-custom > .tab-content,
    html.akalp-dark .tab-content,
    html.akalp-dark .tab-pane,
    html.akalp-dark .box-footer,
    html.akalp-dark .panel-default > .panel-heading,
    html.akalp-dark .panel-body,
    html.akalp-dark .panel-footer,
    html.akalp-dark .timeline > li > .timeline-item,
    html.akalp-dark .timeline > li > .timeline-item > .timeline-header,
    html.akalp-dark .bg-gray,
    html.akalp-dark .bg-gray-light,
    html.akalp-dark .bg-lightgray,
    html.akalp-dark .todo-list > li,
    html.akalp-dark .products-list > .item,
    html.akalp-dark .ui-autocomplete {
        background: rgba(17, 13, 29, 0.72) !important;
        background-color: rgba(17, 13, 29, 0.72) !important;
        color: #ede9fe !important;
        border-color: rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .nav-tabs-custom > .nav-tabs > li > a {
        color: #a89ec9 !important;
    }
    html.akalp-dark .nav-tabs-custom > .nav-tabs > li.active {
        border-top-color: #f5365c !important;
    }
    html.akalp-dark .nav-tabs-custom > .nav-tabs > li.active > a {
        background: rgba(245, 54, 92, 0.16) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .navbar-default,
    html.akalp-dark .no-border.navbar {
        background: rgba(20, 15, 34, 0.72) !important;
        backdrop-filter: blur(18px);
        border-color: rgba(255, 255, 255, 0.10) !important;
    }
    html.akalp-dark .navbar-default .navbar-nav > li > a,
    html.akalp-dark .navbar-default .navbar-brand {
        color: #c4b5fd !important;
    }
    html.akalp-dark .navbar-default .navbar-nav > .active > a,
    html.akalp-dark .navbar-default .navbar-nav > li > a:hover {
        background: rgba(245, 54, 92, 0.22) !important;
        color: #ffffff !important;
    }

    /* Tables & DataTables — Midnight Velvet Glass */
    html.akalp-dark .table,
    html.akalp-dark table.dataTable {
        background: rgba(17, 13, 29, 0.52) !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
        color: #f3f0ff !important;
    }
    html.akalp-dark .table > thead > tr > th,
    html.akalp-dark table.dataTable thead th {
        background: rgba(255, 255, 255, 0.04) !important;
        background-image: none !important;
        color: #a89ec9 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.10) !important;
        font-weight: 600;
    }
    html.akalp-dark .table-striped > tbody > tr:nth-of-type(odd),
    html.akalp-dark table.dataTable.stripe tbody tr.odd {
        background-color: rgba(255, 255, 255, 0.025) !important;
    }
    html.akalp-dark .table-striped > tbody > tr:nth-of-type(even),
    html.akalp-dark table.dataTable.stripe tbody tr.even {
        background-color: transparent !important;
    }
    html.akalp-dark table tbody tr:hover,
    html.akalp-dark table.dataTable tbody tr:hover {
        background-color: rgba(245, 54, 92, 0.08) !important;
    }
    html.akalp-dark table tbody tr td,
    html.akalp-dark table.dataTable tbody tr td,
    html.akalp-dark table tfoot tr td,
    html.akalp-dark table.dataTable tfoot tr td {
        border-bottom-color: rgba(255, 255, 255, 0.06) !important;
        color: #ede9fe !important;
    }
    html.akalp-dark .table-bordered,
    html.akalp-dark .table-bordered > thead > tr > th,
    html.akalp-dark .table-bordered > tbody > tr > td,
    html.akalp-dark .table-bordered > tfoot > tr > td {
        border-color: rgba(255, 255, 255, 0.08) !important;
    }
    html.akalp-dark tr.footer-total,
    html.akalp-dark table tfoot tr {
        background-color: rgba(25, 19, 42, 0.85) !important;
        color: #ffffff !important;
    }
    html.akalp-dark .form-control[disabled],
    html.akalp-dark .form-control[readonly],
    html.akalp-dark fieldset[disabled] .form-control {
        background-color: #16161a !important;
        color: #d4d4d8 !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
    }
    html.akalp-dark .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #27272a !important;
        border-color: #3f3f46 !important;
        color: #ffffff !important;
    }
    html.akalp-dark .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #d4d4d8 !important;
    }
    html.akalp-dark .dt-button,
    html.akalp-dark .buttons-collection {
        background: #1c1c21 !important;
        color: #e4e4e7 !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
    }
    html.akalp-dark .dataTables_wrapper .dataTables_length,
    html.akalp-dark .dataTables_wrapper .dataTables_filter,
    html.akalp-dark .dataTables_wrapper .dataTables_info,
    html.akalp-dark .dataTables_wrapper .dataTables_paginate {
        color: #d4d4d8 !important;
    }

    /* Inputs, Selects, Select2, Buttons, Dropdowns */
    html.akalp-dark .form-control,
    html.akalp-dark input[type="text"],
    html.akalp-dark input[type="email"],
    html.akalp-dark input[type="number"],
    html.akalp-dark input[type="date"],
    html.akalp-dark input[type="month"],
    html.akalp-dark input[type="password"],
    html.akalp-dark input[type="url"],
    html.akalp-dark select,
    html.akalp-dark textarea,
    html.akalp-dark .select2-container--default .select2-selection--single,
    html.akalp-dark .select2-container--default .select2-selection--multiple {
        background-color: rgba(10, 10, 13, 0.92) !important;
        color: #f4f4f5 !important;
        border-color: rgba(255, 255, 255, 0.13) !important;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.35);
    }
    html.akalp-dark .form-control:focus,
    html.akalp-dark input:focus,
    html.akalp-dark select:focus,
    html.akalp-dark textarea:focus {
        border-color: rgba(245, 54, 92, 0.65) !important;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.35), 0 0 0 3px rgba(245, 54, 92, 0.16) !important;
    }
    html.akalp-dark .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #f4f4f5 !important;
    }
    html.akalp-dark .select2-dropdown {
        background-color: #121215 !important;
        border-color: rgba(255, 255, 255, 0.15) !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .select2-container--default .select2-results__option[aria-selected=true] {
        background-color: #27272a !important;
        color: #ffffff !important;
    }
    html.akalp-dark .select2-container--default .select2-search--dropdown .select2-search__field {
        background: #09090b !important;
        color: #f4f4f5 !important;
        border-color: rgba(255, 255, 255, 0.15) !important;
    }
    html.akalp-dark .input-group-addon {
        background-color: #18181b !important;
        border-color: rgba(255, 255, 255, 0.15) !important;
        color: #d4d4d8 !important;
    }
    html.akalp-dark .btn-default {
        background-color: #1c1c21 !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #e4e4e7 !important;
    }
    html.akalp-dark .btn-default:hover {
        background-color: #27272a !important;
        color: #ffffff !important;
    }
    html.akalp-dark .dropdown-menu {
        background-color: #141418 !important;
        border-color: rgba(255, 255, 255, 0.12) !important;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.65) !important;
    }
    html.akalp-dark .dropdown-menu > li > a {
        color: #e4e4e7 !important;
    }
    html.akalp-dark .dropdown-menu > li > a:hover {
        background-color: rgba(255, 255, 255, 0.08) !important;
        color: #ffffff !important;
    }
    /* Header Bell Notifications Dropdown in Dark Mode */
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu {
        background-color: #141418 !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li {
        background-color: #141418 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li.unread {
        background-color: #1f1f24 !important;
        border-left: 3px solid #38bdf8 !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li > a {
        background-color: transparent !important;
        color: #f4f4f5 !important;
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li > a:hover {
        background-color: rgba(255, 255, 255, 0.07) !important;
        color: #ffffff !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li .notif-info,
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li .notif-info * {
        color: #f4f4f5 !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li .menu > li.notification-li .time {
        color: #a1a1aa !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li.no-notification {
        color: #a1a1aa !important;
        background-color: #141418 !important;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li.footer,
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li.footer > a {
        background-color: #0e0e11 !important;
        color: #38bdf8 !important;
        border-top: 1px solid rgba(255, 255, 255, 0.12) !important;
        font-weight: 600;
    }
    html.akalp-dark .navbar-nav > .notifications-menu > .dropdown-menu > li.footer > a:hover {
        background-color: #1c1c21 !important;
        color: #ffffff !important;
    }
    html.akalp-dark .pagination > li > a,
    html.akalp-dark .pagination > li > span {
        background-color: #16161a !important;
        border-color: rgba(255, 255, 255, 0.12) !important;
        color: #d4d4d8 !important;
    }

    /* Modals, Footer, FullCalendar, Home Cards, Team Chat */
    html.akalp-dark .modal-content {
        background: linear-gradient(180deg, #1b1b21 0%, #111115 100%) !important;
        color: #f4f4f5 !important;
        border: 1px solid rgba(255, 255, 255, 0.12) !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08), 0 24px 60px rgba(0, 0, 0, 0.72) !important;
    }
    html.akalp-dark .modal-footer {
        background-color: #0e0e11 !important;
        border-top-color: rgba(255, 255, 255, 0.08) !important;
    }
    html.akalp-dark .close {
        color: #f4f4f5;
        opacity: 0.75;
    }
    html.akalp-dark .main-footer {
        background: #0c0c0e !important;
        border-top-color: rgba(255, 255, 255, 0.08) !important;
        color: #a1a1aa !important;
    }
    html.akalp-dark .text-muted { color: #a1a1aa !important; }
    html.akalp-dark .fc-day-header {
        background: #16161a !important;
        color: #d4d4d8 !important;
        border-color: rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .fc td, html.akalp-dark .fc th {
        border-color: rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .fc-day-number, html.akalp-dark .fc-toolbar h2 {
        color: #e4e4e7 !important;
    }
    html.akalp-dark .fc .fc-button {
        background: #18181b !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #e4e4e7 !important;
    }
    html.akalp-dark .calendar-container {
        background: linear-gradient(145deg, #09090b 0%, #141418 100%) !important;
        border: 1px solid rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .calendar-header,
    html.akalp-dark .calendar-main,
    html.akalp-dark .details-panel,
    html.akalp-dark #attendance_calendar,
    html.akalp-dark .calendar-legend {
        background: #121215 !important;
        background-color: #121215 !important;
        color: #f4f4f5 !important;
        border: 1px solid rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .calendar-main h3,
    html.akalp-dark .details-panel h4,
    html.akalp-dark .calendar-header .filter-label {
        color: #fafafa !important;
    }
    html.akalp-dark .legend-item {
        background: #18181b !important;
        color: #e4e4e7 !important;
        border: 1px solid rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .legend-item span {
        color: #e4e4e7 !important;
    }
    html.akalp-dark .fc-view-container,
    html.akalp-dark .fc-view,
    html.akalp-dark .fc-body,
    html.akalp-dark .fc-widget-content,
    html.akalp-dark .fc-day,
    html.akalp-dark .fc-bg td {
        background-color: transparent !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .fc-day.fc-sun,
    html.akalp-dark .fc-bg td.fc-sun {
        background-color: rgba(244, 63, 94, 0.06) !important;
    }
    html.akalp-dark .fc-day.fc-other-month,
    html.akalp-dark .fc-bg td.fc-other-month {
        background-color: rgba(0, 0, 0, 0.15) !important;
        opacity: 0.48;
    }
    html.akalp-dark .fc-unthemed td.fc-today,
    html.akalp-dark .fc-day.fc-today {
        background-color: rgba(244, 63, 94, 0.22) !important;
    }
    html.akalp-dark .fc-day-top .fc-day-number {
        color: #f4f4f5 !important;
    }
    html.akalp-dark .dash-user-search,
    html.akalp-dark .dash-user-item,
    html.akalp-dark .dash-view-more-wrap {
        background: #121215 !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
        color: #e4e4e7 !important;
    }
    html.akalp-dark .dash-user-name { color: #fafafa !important; }
    html.akalp-dark .dash-view-details-btn,
    html.akalp-dark .dash-view-more-btn {
        background: #1c1c21 !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #e4e4e7 !important;
    }
    html.akalp-dark .chat-wrap,
    html.akalp-dark .chat-sidebar,
    html.akalp-dark .chat-main,
    html.akalp-dark .chat-main-header,
    html.akalp-dark .chat-input-wrap,
    html.akalp-dark .chat-search-wrap {
        background: #121215 !important;
        border-color: rgba(255, 255, 255, 0.09) !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .chat-messages {
        background: #09090b !important;
    }
    html.akalp-dark .chat-list-item {
        color: #d4d4d8 !important;
        border-bottom-color: rgba(255, 255, 255, 0.06) !important;
    }
    html.akalp-dark .chat-list-item:hover,
    html.akalp-dark .chat-list-item.active {
        background: rgba(255, 255, 255, 0.08) !important;
        color: #ffffff !important;
    }
    html.akalp-dark .chat-bubble.theirs {
        background: #1c1c21 !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .chat-context-menu {
        background: #16161a !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
    }

    /* Custom Dashboard Sections, TODO Charts, Cards, Alerts, Popovers, Datepickers */
    html.akalp-dark .dashboard-section,
    html.akalp-dark .card,
    html.akalp-dark .card-body,
    html.akalp-dark .card-header,
    html.akalp-dark .card-footer,
    html.akalp-dark .kpi-card,
    html.akalp-dark .metric-card,
    html.akalp-dark .summary-card,
    html.akalp-dark .stat-card,
    html.akalp-dark .chart-card,
    html.akalp-dark .widget-card,
    html.akalp-dark .table-card,
    html.akalp-dark .filter-card,
    html.akalp-dark .section-card,
    html.akalp-dark .pipeline-col,
    html.akalp-dark .kanban-col,
    html.akalp-dark .kanban-card,
    html.akalp-dark .candidate-card,
    html.akalp-dark .project-card,
    html.akalp-dark .task-card,
    html.akalp-dark .info-card,
    html.akalp-dark .profile-card,
    html.akalp-dark .detail-card,
    html.akalp-dark .list-group-item,
    html.akalp-dark .breadcrumb,
    html.akalp-dark .jumbotron,
    html.akalp-dark .popover,
    html.akalp-dark .popover-title,
    html.akalp-dark .popover-content,
    html.akalp-dark .swal-modal,
    html.akalp-dark .daterangepicker,
    html.akalp-dark .daterangepicker .calendar-table,
    html.akalp-dark .bootstrap-datetimepicker-widget,
    html.akalp-dark #bulk_cv_dropzone {
        background: #121215 !important;
        background-color: #121215 !important;
        color: #e4e4e7 !important;
        border-color: rgba(255, 255, 255, 0.09) !important;
    }
    html.akalp-dark .employee-bar {
        background: #18181b !important;
        border: 1px solid rgba(255, 255, 255, 0.06);
    }
    html.akalp-dark .employee-name,
    html.akalp-dark .task-count,
    html.akalp-dark .chart-legend,
    html.akalp-dark .chart-legend span,
    html.akalp-dark .swal-title,
    html.akalp-dark .swal-text,
    html.akalp-dark label,
    html.akalp-dark dt,
    html.akalp-dark dd,
    html.akalp-dark p,
    html.akalp-dark .help-block,
    html.akalp-dark .box-body,
    html.akalp-dark .modal-body {
        color: #e4e4e7 !important;
    }
    html.akalp-dark .task-bars {
        background: #27272a !important;
    }
    html.akalp-dark .clickable-employee {
        color: #7dd3fc !important;
    }
    html.akalp-dark .clickable-employee:hover {
        background-color: #27272a !important;
        color: #ffffff !important;
    }
    html.akalp-dark .current-filters,
    html.akalp-dark .alert-info,
    html.akalp-dark .callout-info {
        background: #141c24 !important;
        border-color: rgba(56, 189, 248, 0.35) !important;
        color: #e0f2fe !important;
    }
    html.akalp-dark .alert-success,
    html.akalp-dark .callout-success {
        background: #0f241c !important;
        border-color: rgba(16, 185, 129, 0.35) !important;
        color: #d1fae5 !important;
    }
    html.akalp-dark .alert-warning,
    html.akalp-dark .callout-warning {
        background: #261c0b !important;
        border-color: rgba(245, 158, 11, 0.38) !important;
        color: #fef3c7 !important;
    }
    html.akalp-dark .alert-danger,
    html.akalp-dark .callout-danger {
        background: #281116 !important;
        border-color: rgba(245, 54, 92, 0.40) !important;
        color: #ffe4e6 !important;
    }
    html.akalp-dark .content-wrapper a:not(.btn):not(.label):not(.badge):not(.chat-list-item) {
        color: #7dd3fc;
    }
    html.akalp-dark .content-wrapper a:not(.btn):not(.label):not(.badge):not(.chat-list-item):hover {
        color: #f64e70;
    }
    html.akalp-dark .content-wrapper [style*="background: #fff" i],
    html.akalp-dark .content-wrapper [style*="background:#fff" i],
    html.akalp-dark .content-wrapper [style*="background: white" i],
    html.akalp-dark .content-wrapper [style*="background:white" i],
    html.akalp-dark .content-wrapper [style*="background-color: #fff" i],
    html.akalp-dark .content-wrapper [style*="background-color:#fff" i],
    html.akalp-dark .content-wrapper [style*="background-color: white" i],
    html.akalp-dark .content-wrapper [style*="background: #f8fafc" i],
    html.akalp-dark .content-wrapper [style*="background-color: #f8fafc" i],
    html.akalp-dark .content-wrapper [style*="background: #f1f5f9" i],
    html.akalp-dark .content-wrapper [style*="background-color: #f1f5f9" i],
    html.akalp-dark .content-wrapper [style*="background: #f9f9f9" i],
    html.akalp-dark .content-wrapper [style*="background-color: #f9f9f9" i],
    html.akalp-dark .content-wrapper [style*="background: #f4f5f7" i],
    html.akalp-dark .content-wrapper [style*="background-color: #f4f5f7" i] {
        background: #121215 !important;
        background-color: #121215 !important;
        color: #e4e4e7 !important;
    }
    /* High-contrast text overrides for Notifications and hardcoded dark inline text */
    html.akalp-dark .notifications-menu .dropdown-menu li.header,
    html.akalp-dark .notifications-menu .dropdown-menu li.footer a,
    html.akalp-dark .notifications-menu .menu > li > a,
    html.akalp-dark .notification-li,
    html.akalp-dark .notification-li *,
    html.akalp-dark #dashboard_notifications_list,
    html.akalp-dark #dashboard_notifications_list li,
    html.akalp-dark #dashboard_notifications_list a,
    html.akalp-dark #dashboard_notifications_list span,
    html.akalp-dark #dashboard_notifications_list div,
    html.akalp-dark .color-555,
    html.akalp-dark .color-555 *,
    html.akalp-dark .text-dark,
    html.akalp-dark .text-black {
        color: #f4f4f5 !important;
    }
    html.akalp-dark #dashboard_notifications_list small,
    html.akalp-dark #dashboard_notifications_list .time,
    html.akalp-dark .notification-li .time {
        color: #a1a1aa !important;
    }
    html.akalp-dark .content-wrapper [style*="color: #000" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color:#000" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #111" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #222" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #333" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color:#333" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #444" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #555" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #666" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #0f172a" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #1e293b" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #334155" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #475569" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #4a5568" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: #020254" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .content-wrapper [style*="color: black" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .modal-content [style*="color: #333" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .modal-content [style*="color: #000" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .modal-content [style*="color: #1e293b" i]:not(.btn):not(.label):not(.badge),
    html.akalp-dark .modal-content [style*="color: #0f172a" i]:not(.btn):not(.label):not(.badge) {
        color: #f4f4f5 !important;
    }
    html.akalp-dark .table-transparent,
    html.akalp-dark .table-transparent th,
    html.akalp-dark .table-transparent td {
        color: #f4f4f5 !important;
    }
    html.akalp-dark .daterangepicker td.off,
    html.akalp-dark .daterangepicker td.off.in-range {
        background-color: #09090b !important;
        color: #52525b !important;
    }
    html.akalp-dark .daterangepicker td.available:hover,
    html.akalp-dark .daterangepicker th.available:hover {
        background-color: #27272a !important;
        color: #ffffff !important;
    }

    /* Global DateTimePicker / DatePicker / Select Dropdown Visibility & Contrast Fix */
    .modal.in .modal-dialog {
        transform: none !important;
        -webkit-transform: none !important;
    }
    .bootstrap-datetimepicker-widget,
    .datepicker,
    .datepicker-dropdown,
    .daterangepicker {
        z-index: 99999 !important;
    }
    .bootstrap-datetimepicker-widget .timepicker-picker table td a {
        padding: 6px 10px !important;
        display: inline-block;
        cursor: pointer !important;
    }
    .bootstrap-datetimepicker-widget .timepicker-hour,
    .bootstrap-datetimepicker-widget .timepicker-minute {
        font-size: 16px !important;
        font-weight: 700 !important;
        cursor: pointer !important;
    }
    .modal-content {
        overflow: visible !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget,
    html.akalp-dark .datepicker,
    html.akalp-dark .datepicker-dropdown,
    html.akalp-dark .daterangepicker,
    html.akalp-dark .daterangepicker .calendar-table {
        background: #161522 !important;
        background-color: #161522 !important;
        color: #f4f4f5 !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
        border-radius: 12px !important;
        box-shadow: 0 18px 44px rgba(0, 0, 0, 0.78) !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget table,
    html.akalp-dark .datepicker table {
        background: transparent !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget table th,
    html.akalp-dark .bootstrap-datetimepicker-widget table td,
    html.akalp-dark .datepicker table th,
    html.akalp-dark .datepicker table td {
        color: #f4f4f5 !important;
        border-color: transparent !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget table td.old,
    html.akalp-dark .bootstrap-datetimepicker-widget table td.new,
    html.akalp-dark .datepicker table td.old,
    html.akalp-dark .datepicker table td.new {
        color: #71717a !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget table td.day:hover,
    html.akalp-dark .bootstrap-datetimepicker-widget table td.hour:hover,
    html.akalp-dark .bootstrap-datetimepicker-widget table td.minute:hover,
    html.akalp-dark .bootstrap-datetimepicker-widget table td.second:hover,
    html.akalp-dark .bootstrap-datetimepicker-widget table td span:hover,
    html.akalp-dark .bootstrap-datetimepicker-widget table thead tr:first-child th:hover,
    html.akalp-dark .datepicker table td.day:hover,
    html.akalp-dark .datepicker table td span:hover,
    html.akalp-dark .datepicker .datepicker-switch:hover,
    html.akalp-dark .datepicker .prev:hover,
    html.akalp-dark .datepicker .next:hover {
        background: rgba(59, 130, 246, 0.28) !important;
        color: #ffffff !important;
        border-radius: 6px;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget table td.active,
    html.akalp-dark .bootstrap-datetimepicker-widget table td.active:hover,
    html.akalp-dark .bootstrap-datetimepicker-widget table td span.active,
    html.akalp-dark .datepicker table td.active,
    html.akalp-dark .datepicker table td.active:hover,
    html.akalp-dark .daterangepicker td.active,
    html.akalp-dark .daterangepicker td.active:hover {
        background: linear-gradient(135deg, #f43f5e 0%, #fb7185 100%) !important;
        color: #ffffff !important;
        border-radius: 6px;
        font-weight: 700;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget table td.today:before {
        border-bottom-color: #38bdf8 !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget .timepicker-picker a,
    html.akalp-dark .bootstrap-datetimepicker-widget a[data-action],
    html.akalp-dark .bootstrap-datetimepicker-widget .btn {
        color: #38bdf8 !important;
    }
    html.akalp-dark .bootstrap-datetimepicker-widget .btn-primary {
        color: #ffffff !important;
    }
    html.akalp-dark select option {
        background-color: #161522 !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .select2-container--open .select2-dropdown {
        z-index: 99999 !important;
        background-color: #161522 !important;
        border-color: rgba(255, 255, 255, 0.18) !important;
    }
    html.akalp-dark ::-webkit-scrollbar-track { background: #09090b; }
    html.akalp-dark ::-webkit-scrollbar-thumb { background: #27272a; }
</style>
@if(!empty($__system_settings['additional_css']))
    {!! $__system_settings['additional_css'] !!}
@endif