@extends('layouts.app')

@section('title', __('essentials::lang.messages'))

@section('css')
<style>
    .chat-header-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 14px 20px 4px;
    }
    .chat-header-bar h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .chat-header-bar h1 small {
        font-size: 13px;
        font-weight: 500;
        color: #64748b;
    }
    .chat-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .chat-header-actions .btn {
        border-radius: 9px;
        font-weight: 600;
        padding: 6px 12px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        transition: all 0.18s ease;
    }
    .chat-header-actions .btn:hover {
        border-color: #245b80;
        color: #245b80;
        background: #f8fafc;
    }

    .chat-wrap {
        height: calc(100vh - 135px);
        min-height: 540px;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07);
    }

    /* Sidebar */
    .chat-sidebar {
        border-right: 1px solid #e2e8f0;
        height: 100%;
        display: flex;
        flex-direction: column;
        background: #ffffff;
    }
    .chat-sidebar-tabs {
        padding: 12px 12px 8px;
        background: #ffffff;
    }
    .chat-tabs-track {
        display: flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 11px;
        gap: 4px;
    }
    .chat-tab-pill {
        flex: 1;
        text-align: center;
        padding: 8px 10px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        color: #64748b;
        text-decoration: none !important;
        transition: all 0.18s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .chat-tab-pill:hover {
        color: #0f172a;
    }
    .chat-tab-pill.active {
        background: #ffffff;
        color: #245b80;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    /* Search */
    .chat-search-wrap {
        padding: 4px 12px 10px;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
    }
    .chat-search-box {
        position: relative;
        display: flex;
        align-items: center;
    }
    .chat-search-box .chat-search-icon {
        position: absolute;
        left: 12px;
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    #chat_search_input {
        width: 100%;
        height: 38px;
        padding: 6px 34px 6px 34px;
        border-radius: 10px !important;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        font-size: 13px;
        color: #0f172a;
        box-shadow: none;
        transition: border-color 0.18s ease, background 0.18s ease;
    }
    #chat_search_input:focus {
        border-color: #245b80;
        background: #ffffff;
        outline: none;
    }
    #chat_search_clear {
        position: absolute;
        right: 6px;
        width: 24px;
        height: 24px;
        border: none;
        border-radius: 50%;
        background: transparent;
        color: #94a3b8;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 0;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }
    #chat_search_clear.visible {
        display: inline-flex;
    }
    #chat_search_clear:hover {
        background: #e2e8f0;
        color: #334155;
    }

    /* Contact / Group List */
    .chat-list {
        overflow-y: auto;
        flex: 1;
        padding: 6px 8px;
    }
    .chat-list::-webkit-scrollbar,
    .chat-messages::-webkit-scrollbar {
        width: 6px;
    }
    .chat-list::-webkit-scrollbar-thumb,
    .chat-messages::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.45);
        border-radius: 999px;
    }
    .chat-list-item {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 10px 12px;
        margin-bottom: 3px;
        border-radius: 11px;
        color: #1e293b;
        text-decoration: none !important;
        transition: background 0.15s ease, transform 0.12s ease;
        position: relative;
    }
    .chat-list-item.chat-hidden {
        display: none !important;
    }
    .chat-list-item:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .chat-list-item.active {
        background: linear-gradient(90deg, rgba(36, 91, 128, 0.12) 0%, rgba(36, 91, 128, 0.05) 100%);
        color: #0f172a;
        font-weight: 600;
    }
    .chat-list-item.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 8px;
        bottom: 8px;
        width: 3.5px;
        border-radius: 0 4px 4px 0;
        background: #f5365c;
    }
    .chat-avatar {
        width: 38px;
        height: 38px;
        min-width: 38px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
        letter-spacing: 0.3px;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.12);
    }
    .chat-avatar.av-0 { background: linear-gradient(135deg, #245b80, #3b82f6); }
    .chat-avatar.av-1 { background: linear-gradient(135deg, #f5365c, #fb7185); }
    .chat-avatar.av-2 { background: linear-gradient(135deg, #0d9488, #14b8a6); }
    .chat-avatar.av-3 { background: linear-gradient(135deg, #7c3aed, #a78bfa); }
    .chat-avatar.av-4 { background: linear-gradient(135deg, #ea580c, #f97316); }
    .chat-avatar.av-5 { background: linear-gradient(135deg, #0284c7, #38bdf8); }

    .chat-item-body {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
    }
    .chat-item-name {
        font-size: 13.5px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.3;
    }
    .chat-item-sub {
        font-size: 11.5px;
        color: #94a3b8;
        font-weight: 400;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .chat-unread-badge {
        background: linear-gradient(135deg, #f5365c, #e11d48) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 999px;
        padding: 3px 8px;
        font-size: 11px;
        margin-left: auto;
        box-shadow: 0 2px 6px rgba(245, 54, 92, 0.35);
    }

    /* Main Chat Area */
    .chat-main {
        height: 100%;
        display: flex;
        flex-direction: column;
        background: #f8fafc;
    }
    .chat-main-header {
        padding: 12px 18px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 64px;
    }
    .chat-header-meta {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .chat-main-title {
        font-weight: 700;
        font-size: 15px;
        color: #0f172a;
        line-height: 1.25;
    }
    .chat-main-subtitle {
        font-size: 11.5px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .chat-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #10b981;
        display: inline-block;
    }
    .chat-header-right {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .chat-clear-conv-btn {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .chat-clear-conv-btn:hover {
        background: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;
    }

    /* Messages Stream */
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px 22px;
        background-color: #f1f5f9;
        background-image: radial-gradient(rgba(148, 163, 184, 0.22) 1px, transparent 1px);
        background-size: 18px 18px;
        display: flex;
        flex-direction: column;
    }
    .chat-bubble {
        max-width: 72%;
        padding: 10px 32px 8px 14px !important;
        border-radius: 16px;
        margin-bottom: 10px;
        word-wrap: break-word;
        position: relative;
        font-size: 13.5px;
        line-height: 1.48;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        white-space: pre-wrap;
    }
    .chat-bubble.mine {
        margin-left: auto;
        background: linear-gradient(135deg, #245b80 0%, #1b4968 100%);
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }
    .chat-bubble.theirs {
        margin-right: auto;
        background: #ffffff;
        color: #1e293b;
        border: 1px solid #e2e8f0;
        border-bottom-left-radius: 4px;
    }
    .chat-bubble .chat-sender-label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #f5365c;
        margin-bottom: 3px;
    }
    .chat-bubble small {
        display: block;
        margin-top: 5px;
        font-size: 10.5px;
        opacity: 0.85;
    }
    .chat-bubble.mine small {
        color: rgba(255, 255, 255, 0.82);
    }
    .chat-bubble.theirs small {
        color: #94a3b8;
    }

    .chat-msg-more-btn {
        position: absolute;
        top: 6px;
        right: 6px;
        width: 22px;
        height: 22px;
        border: none;
        background: transparent;
        color: currentColor;
        opacity: 0.45;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        font-size: 12px;
        transition: opacity 0.15s ease, background 0.15s ease;
    }
    .chat-bubble:hover .chat-msg-more-btn {
        opacity: 0.9;
    }
    .chat-msg-more-btn:hover {
        background: rgba(255, 255, 255, 0.18);
        opacity: 1 !important;
    }
    .chat-bubble.theirs .chat-msg-more-btn:hover {
        background: rgba(15, 23, 42, 0.08);
    }

    /* Media inside Bubbles */
    .chat-bubble .chat-media {
        margin-top: 8px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .chat-bubble .chat-media img {
        max-width: 240px;
        max-height: 240px;
        border-radius: 10px;
        display: block;
        cursor: pointer;
        border: 1px solid rgba(255, 255, 255, 0.15);
    }
    .chat-bubble .chat-media a.file-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 8px;
        background: rgba(15, 23, 42, 0.06);
        color: inherit;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 500;
    }
    .chat-bubble.mine .chat-media a.file-link {
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
    }
    .chat-bubble .chat-media audio {
        max-width: 250px;
        height: 36px;
        display: block;
        margin-top: 4px;
    }

    /* Composer Area */
    .chat-input-wrap {
        border-top: 1px solid #e2e8f0;
        padding: 12px 16px;
        background: #ffffff;
        position: relative;
    }
    .chat-composer-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        padding: 5px 6px 5px 8px;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .chat-composer-bar:focus-within {
        border-color: #245b80;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(36, 91, 128, 0.12);
    }
    .chat-tool-btn {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border: none;
        border-radius: 10px;
        background: transparent;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .chat-tool-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    #chat_voice_btn.recording {
        background: #ef4444 !important;
        color: #ffffff !important;
        animation: chat-voice-pulse 1s infinite;
    }
    @keyframes chat-voice-pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.65; }
    }
    #chat_message_input {
        flex: 1;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        height: 36px;
        padding: 6px 8px;
        font-size: 13.5px;
        color: #0f172a;
    }
    #chat_message_input:focus {
        outline: none;
    }
    #chat_send_btn {
        border: none;
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 13px;
        font-weight: 600;
        background: linear-gradient(135deg, #245b80 0%, #f5365c 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: transform 0.12s ease, opacity 0.15s ease;
    }
    #chat_send_btn:hover:not(:disabled) {
        transform: translateY(-1px);
    }
    #chat_send_btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    /* Emoji Popover */
    .chat-emoji-popover {
        display: none;
        position: absolute;
        bottom: 68px;
        left: 16px;
        z-index: 1050;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 8px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
        width: 268px;
    }
    .chat-emoji-popover.open {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 4px;
    }
    .chat-emoji-item {
        border: none;
        background: transparent;
        font-size: 18px;
        padding: 5px 0;
        border-radius: 7px;
        cursor: pointer;
        line-height: 1.2;
        transition: background 0.12s ease, transform 0.12s ease;
    }
    .chat-emoji-item:hover {
        background: #f1f5f9;
        transform: scale(1.15);
    }

    .chat-composer-hint {
        display: block;
        margin-top: 6px;
        font-size: 11px;
        color: #94a3b8;
        padding-left: 4px;
    }

    .chat-empty {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        padding: 24px;
    }
    .chat-empty-card {
        text-align: center;
        max-width: 300px;
    }
    .chat-empty-icon {
        width: 68px;
        height: 68px;
        border-radius: 20px;
        margin: 0 auto 14px;
        background: linear-gradient(135deg, rgba(36, 91, 128, 0.12), rgba(245, 54, 92, 0.12));
        color: #245b80;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
    }

    .chat-file-preview {
        display: none;
        padding: 8px 4px 2px;
        font-size: 12px;
        color: #475569;
    }
    .chat-file-preview.active {
        display: flex;
    }
    .chat-file-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #e2e8f0;
        color: #1e293b;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 500;
    }
    .chat-file-preview .remove-file,
    .chat-voice-preview .remove-file {
        color: #ef4444;
        cursor: pointer;
        margin-left: 8px;
        font-weight: 600;
        font-size: 12px;
    }
    .chat-media-file-input {
        position: absolute;
        left: -9999px;
        width: 1px;
        height: 1px;
        opacity: 0;
    }
    .chat-main {
        position: relative;
    }
    .chat-drop-overlay {
        position: absolute;
        inset: 0;
        background: rgba(37, 99, 235, 0.10);
        border: 2px dashed #2563eb;
        border-radius: 12px;
        z-index: 40;
        display: none;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }
    .chat-drop-overlay.active {
        display: flex;
    }
    .chat-drop-overlay-box {
        background: #ffffff;
        color: #1e40af;
        padding: 16px 28px;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(37, 99, 235, 0.18);
        font-weight: 600;
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    html.akalp-dark .chat-drop-overlay-box {
        background: #1e293b;
        color: #93c5fd;
    }
    .chat-voice-preview {
        display: none;
        padding: 8px 4px 2px;
        align-items: center;
        gap: 8px;
    }
    .chat-voice-preview.active {
        display: flex;
    }
    .chat-voice-preview audio {
        max-width: 260px;
        height: 36px;
    }
    .chat-recording-status {
        display: none;
        padding: 6px 4px 0;
        font-size: 12px;
        color: #ef4444;
        font-weight: 600;
    }
    .chat-recording-status.active {
        display: block;
    }

    .chat-back-btn {
        display: none;
        border-radius: 8px;
    }

    .chat-context-menu {
        position: fixed;
        z-index: 99999;
        display: none;
        min-width: 175px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.22);
        padding: 5px;
    }
    .chat-context-menu button {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #dc2626;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .chat-context-menu button:hover {
        background: #fef2f2;
    }

    /* Dark Mode Overrides */
    html.akalp-dark .chat-header-bar h1 {
        color: #f8fafc;
    }
    html.akalp-dark .chat-header-bar h1 small {
        color: #94a3b8;
    }
    html.akalp-dark .chat-header-actions .btn {
        background: #1e293b;
        border-color: #334155;
        color: #e2e8f0;
    }
    html.akalp-dark .chat-header-actions .btn:hover {
        background: #334155;
        border-color: #475569;
        color: #ffffff;
    }
    html.akalp-dark .chat-wrap {
        background: #0f172a;
        border-color: #1e293b;
        box-shadow: 0 12px 34px rgba(0, 0, 0, 0.45);
    }
    html.akalp-dark .chat-sidebar,
    html.akalp-dark .chat-sidebar-tabs,
    html.akalp-dark .chat-search-wrap,
    html.akalp-dark .chat-main-header,
    html.akalp-dark .chat-input-wrap {
        background: #0f172a !important;
        border-color: #1e293b !important;
    }
    html.akalp-dark .chat-tabs-track {
        background: #1e293b;
    }
    html.akalp-dark .chat-tab-pill {
        color: #94a3b8;
    }
    html.akalp-dark .chat-tab-pill:hover {
        color: #f1f5f9;
    }
    html.akalp-dark .chat-tab-pill.active {
        background: #334155;
        color: #ffffff;
    }
    html.akalp-dark #chat_search_input {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
    }
    html.akalp-dark #chat_search_input:focus {
        border-color: #38bdf8 !important;
    }
    html.akalp-dark #chat_search_clear:hover {
        background: #334155;
        color: #f8fafc;
    }
    html.akalp-dark .chat-list-item {
        color: #e2e8f0;
    }
    html.akalp-dark .chat-list-item:hover {
        background: #1e293b;
        color: #ffffff;
    }
    html.akalp-dark .chat-list-item.active {
        background: linear-gradient(90deg, rgba(56, 189, 248, 0.16) 0%, rgba(56, 189, 248, 0.04) 100%);
        color: #ffffff;
    }
    html.akalp-dark .chat-item-sub {
        color: #64748b;
    }
    html.akalp-dark .chat-main {
        background: #0b1120;
    }
    html.akalp-dark .chat-main-title {
        color: #f8fafc;
    }
    html.akalp-dark .chat-main-subtitle {
        color: #94a3b8;
    }
    html.akalp-dark .chat-clear-conv-btn {
        background: #1e293b;
        border-color: #334155;
        color: #cbd5e1;
    }
    html.akalp-dark .chat-clear-conv-btn:hover {
        background: rgba(239, 68, 68, 0.16);
        border-color: rgba(239, 68, 68, 0.4);
        color: #fca5a5;
    }
    html.akalp-dark .chat-messages {
        background-color: #0b1120;
        background-image: radial-gradient(rgba(51, 65, 85, 0.45) 1px, transparent 1px);
    }
    html.akalp-dark .chat-bubble.theirs {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9;
    }
    html.akalp-dark .chat-bubble.theirs .chat-media a.file-link {
        background: rgba(255, 255, 255, 0.08);
        color: #f1f5f9;
    }
    html.akalp-dark .chat-composer-bar {
        background: #1e293b;
        border-color: #334155;
    }
    html.akalp-dark .chat-composer-bar:focus-within {
        background: #1e293b;
        border-color: #38bdf8;
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.14);
    }
    html.akalp-dark .chat-tool-btn {
        color: #94a3b8;
    }
    html.akalp-dark .chat-tool-btn:hover {
        background: #334155;
        color: #f8fafc;
    }
    html.akalp-dark #chat_message_input {
        color: #f8fafc !important;
    }
    html.akalp-dark .chat-emoji-popover,
    html.akalp-dark .chat-context-menu {
        background: #1e293b;
        border-color: #334155;
    }
    html.akalp-dark .chat-emoji-item:hover {
        background: #334155;
    }
    html.akalp-dark .chat-context-menu button {
        color: #f87171;
    }
    html.akalp-dark .chat-context-menu button:hover {
        background: rgba(239, 68, 68, 0.15);
    }
    html.akalp-dark .chat-file-chip {
        background: #334155;
        color: #f1f5f9;
    }
    html.akalp-dark .chat-empty-icon {
        background: rgba(56, 189, 248, 0.12);
        color: #38bdf8;
    }

    /* Live Attendance Presence Dots (Green = Clocked In, Yellow = On Break/Away, Red = Clocked Out/Absent) */
    .chat-avatar-wrap {
        position: relative;
        display: inline-flex;
        flex-shrink: 0;
    }
    .chat-presence-dot {
        position: absolute;
        right: -1px;
        bottom: -1px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        background: #ef4444;
    }
    html.akalp-dark .chat-presence-dot {
        border-color: #0f172a;
    }
    .chat-presence-dot.status-online,
    .chat-status-dot.status-online {
        background: #22c55e !important;
        box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.25);
    }
    .chat-presence-dot.status-break,
    .chat-status-dot.status-break {
        background: #eab308 !important;
        box-shadow: 0 0 0 2px rgba(234, 179, 8, 0.28);
    }
    .chat-presence-dot.status-clocked_out,
    .chat-presence-dot.status-absent,
    .chat-status-dot.status-clocked_out,
    .chat-status-dot.status-absent {
        background: #ef4444 !important;
        box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.22);
    }

    /* Mobile UI fixes */
    @media (max-width: 768px) {
        .chat-wrap {
            height: calc(100vh - 200px);
            min-height: 430px;
            border-radius: 12px;
        }
        .chat-page.chat-details .chat-sidebar {
            display: none;
        }
        .chat-page.chat-details .chat-main {
            width: 100%;
        }
        .chat-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .chat-bubble {
            max-width: 88%;
        }
    }
</style>
@endsection

@section('content')
@if(!empty($__is_essentials_enabled))
    @include('essentials::layouts.nav_essentials')
@endif
<div class="chat-header-bar">
    <h1>
        <span>@lang('essentials::lang.messages')</span>
        <small>@lang('essentials::lang.direct_message') &amp; @lang('essentials::lang.group_message')</small>
    </h1>
    <div class="chat-header-actions">
        <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsMessageController::class, 'index'], ['type' => 'location']) }}" class="btn btn-default btn-sm">
            <i class="fa fa-map-marker"></i> @lang('essentials::lang.location_message')
        </a>
        @can('essentials.create_message')
            <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsMessageGroupController::class, 'index']) }}" class="btn btn-default btn-sm">
                <i class="fa fa-cog"></i> @lang('essentials::lang.manage_groups')
            </a>
        @endcan
    </div>
</div>

<section class="content chat-page {{ $target_id > 0 ? 'chat-details' : 'chat-list' }}" style="padding-top: 10px;">
    <div class="chat-wrap">
        <div class="row no-margin" style="height:100%;">
            <div class="col-md-4 no-padding chat-sidebar">
                <div class="chat-sidebar-tabs">
                    <div class="chat-tabs-track">
                        <a href="{{ route('chat.index', ['type' => 'user']) }}"
                           class="chat-tab-pill {{ $chat_type === 'user' ? 'active' : '' }}">
                            <i class="fa fa-user"></i> @lang('essentials::lang.direct_message')
                        </a>
                        <a href="{{ route('chat.index', ['type' => 'group']) }}"
                           class="chat-tab-pill {{ $chat_type === 'group' ? 'active' : '' }}">
                            <i class="fa fa-users"></i> @lang('essentials::lang.group_message')
                        </a>
                    </div>
                </div>

                <!-- Search Box -->
                <div class="chat-search-wrap">
                    <div class="chat-search-box">
                        <i class="fa fa-search chat-search-icon"></i>
                        <input type="text" id="chat_search_input" class="form-control" placeholder="Search conversations...">
                        <button type="button" id="chat_search_clear" title="Clear search">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                </div>

                <div class="chat-list">
                    @if($chat_type === 'user')
                        @forelse($users as $user)
                            @php
                                $unread_count = $unread_user_counts[$user->id] ?? 0;
                                $u_name = trim($user->user_full_name ?: $user->username ?: 'User');
                                $u_parts = preg_split('/\s+/', preg_replace('/^(mr|mrs|miss|ms|dr)\.?\s+/i', '', $u_name));
                                $u_initials = strtoupper(substr($u_parts[0] ?? 'U', 0, 1) . substr($u_parts[1] ?? '', 0, 1));
                                $av_cls = 'av-' . (((int) $user->id) % 6);
                                $u_pres = $user_presence_map[$user->id] ?? ['status' => 'absent', 'label' => 'Absent / Offline'];
                                $u_pres_status = $u_pres['status'] ?? 'absent';
                                $u_pres_label = $u_pres['label'] ?? 'Absent / Offline';
                            @endphp
                            <a href="{{ route('chat.index', ['type' => 'user', 'id' => $user->id]) }}"
                               class="chat-list-item {{ $target_id == $user->id ? 'active' : '' }}"
                               data-type="user"
                               data-id="{{ $user->id }}"
                               data-name="{{ $u_name }}">
                                <span class="chat-avatar-wrap">
                                    <span class="chat-avatar {{ $av_cls }}">{{ $u_initials ?: 'U' }}</span>
                                    <span class="chat-presence-dot status-{{ $u_pres_status }}" title="{{ $u_pres_label }}"></span>
                                </span>
                                <span class="chat-item-body">
                                    <span class="chat-item-name">{{ $u_name }}</span>
                                    <span class="chat-item-sub chat-presence-label">{{ $u_pres_label }}</span>
                                </span>
                                @if($unread_count > 0 && $target_id != $user->id)
                                    <span class="badge badge-danger chat-unread-badge" data-count="{{ $unread_count }}">{{ $unread_count }}</span>
                                @endif
                            </a>
                        @empty
                            <div class="text-muted text-center" style="padding:24px;">No users found</div>
                        @endforelse
                    @else
                        @forelse($groups as $group)
                            @php
                                $unread_count = $unread_group_counts[$group->id] ?? 0;
                                $g_name = trim($group->group_name ?: 'Group');
                                $g_parts = preg_split('/\s+/', $g_name);
                                $g_initials = strtoupper(substr($g_parts[0] ?? 'G', 0, 1) . substr($g_parts[1] ?? '', 0, 1));
                                $av_cls = 'av-' . (((int) $group->id) % 6);
                            @endphp
                            <a href="{{ route('chat.index', ['type' => 'group', 'id' => $group->id]) }}"
                               class="chat-list-item {{ $target_id == $group->id ? 'active' : '' }}"
                               data-type="group"
                               data-id="{{ $group->id }}"
                               data-name="{{ $g_name }}">
                                <span class="chat-avatar {{ $av_cls }}">{{ $g_initials ?: 'G' }}</span>
                                <span class="chat-item-body">
                                    <span class="chat-item-name">{{ $g_name }}</span>
                                    <span class="chat-item-sub">Group Channel</span>
                                </span>
                                @if($unread_count > 0 && $target_id != $group->id)
                                    <span class="badge badge-danger chat-unread-badge" data-count="{{ $unread_count }}">{{ $unread_count }}</span>
                                @endif
                            </a>
                        @empty
                            <div class="text-muted text-center" style="padding:24px;">
                                @lang('essentials::lang.create_your_first_group')
                                @can('essentials.create_message')
                                    <br><a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsMessageGroupController::class, 'create']) }}">@lang('essentials::lang.manage_groups')</a>
                                @endcan
                            </div>
                        @endforelse
                    @endif
                </div>
            </div>

            <div class="col-md-8 no-padding chat-main">
                @php
                    $active_chat_title = '';
                    $active_initials = 'C';
                    $active_av_cls = 'av-' . (((int) $target_id) % 6);
                    if ($target_id > 0) {
                        if ($chat_type === 'user') {
                            $active_chat_title = trim(optional($users->firstWhere('id', $target_id))->user_full_name ?? '');
                            $clean_title = preg_replace('/^(mr|mrs|miss|ms|dr)\.?\s+/i', '', $active_chat_title);
                            $t_parts = preg_split('/\s+/', $clean_title);
                            $active_initials = strtoupper(substr($t_parts[0] ?? 'U', 0, 1) . substr($t_parts[1] ?? '', 0, 1));
                        } else {
                            $active_chat_title = trim(optional($groups->firstWhere('id', $target_id))->group_name ?? '');
                            $t_parts = preg_split('/\s+/', $active_chat_title);
                            $active_initials = strtoupper(substr($t_parts[0] ?? 'G', 0, 1) . substr($t_parts[1] ?? '', 0, 1));
                        }
                    }
                @endphp
                <div class="chat-main-header" id="chat_header">
                    @if($target_id > 0)
                        <a href="{{ route('chat.index', ['type' => $chat_type]) }}" class="btn btn-default btn-sm chat-back-btn">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>
                        @php
                            $active_pres = ($chat_type === 'user')
                                ? ($user_presence_map[$target_id] ?? ['status' => 'absent', 'label' => 'Absent / Offline'])
                                : ['status' => 'online', 'label' => 'Team Group Channel'];
                        @endphp
                        <span class="chat-avatar-wrap">
                            <span class="chat-avatar {{ $active_av_cls }}">{{ $active_initials ?: 'C' }}</span>
                            @if($chat_type === 'user')
                                <span id="chat_header_avatar_dot" class="chat-presence-dot status-{{ $active_pres['status'] }}" title="{{ $active_pres['label'] }}"></span>
                            @endif
                        </span>
                        <div class="chat-header-meta">
                            <span class="chat-main-title">{{ $active_chat_title }}</span>
                            <span class="chat-main-subtitle">
                                <span id="chat_header_status_dot" class="chat-status-dot status-{{ $active_pres['status'] }}"></span>
                                <span id="chat_header_status_text">{{ $active_pres['label'] }}</span>
                            </span>
                        </div>
                        <div class="chat-header-right">
                            <button type="button" class="chat-clear-conv-btn" id="chat_header_delete_btn" data-name="{{ $active_chat_title }}" title="Delete all messages in this conversation">
                                <i class="fa fa-trash"></i> Clear Chat
                            </button>
                        </div>
                    @else
                        <span class="chat-main-title" style="font-weight: 600; color: #64748b;">
                            Select a {{ $chat_type === 'user' ? 'teammate' : 'group' }} to start chatting
                        </span>
                    @endif
                </div>

                @if($target_id > 0)
                    <div class="chat-drop-overlay" id="chat_drop_overlay">
                        <div class="chat-drop-overlay-box">
                            <i class="fa fa-cloud-upload"></i> Drop files here to attach
                        </div>
                    </div>
                    <div class="chat-messages" id="chat_messages"></div>
                    @can('essentials.create_message')
                    <div class="chat-input-wrap">
                        <form id="chat_send_form" enctype="multipart/form-data" onsubmit="return false;">
                            <input type="file" id="chat_media_input" class="chat-media-file-input" multiple>
                            <div class="chat-composer-bar">
                                <button type="button" class="chat-tool-btn" id="chat_voice_btn" title="Record voice note">
                                    <i class="fa fa-microphone"></i>
                                </button>
                                <button type="button" class="chat-tool-btn" id="chat_attach_btn" title="Attach one or more files (any format)">
                                    <i class="fa fa-paperclip"></i>
                                </button>
                                <input type="text" id="chat_message_input" class="form-control" placeholder="@lang('essentials::lang.type_message')" autocomplete="off">
                                <button type="button" id="chat_send_btn" disabled>
                                    <i class="fa fa-paper-plane"></i> Send
                                </button>
                            </div>
                            <div class="chat-recording-status" id="chat_recording_status">
                                <i class="fa fa-circle text-danger"></i> Recording... <span id="chat_record_timer">0:00</span>
                                <span class="text-muted"> — click mic again to stop</span>
                            </div>
                            <div class="chat-voice-preview" id="chat_voice_preview">
                                <audio id="chat_voice_player" controls></audio>
                                <span class="remove-file" id="chat_remove_voice"><i class="fa fa-times"></i> Remove voice note</span>
                            </div>
                            <div class="chat-file-preview" id="chat_file_preview" style="flex-wrap:wrap; gap:6px; align-items:center;">
                                <div id="chat_file_list" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;"></div>
                                <span class="remove-file" id="chat_remove_file" style="margin-left:auto;"><i class="fa fa-times"></i> Clear all</span>
                            </div>
                            <small class="chat-composer-hint">Max File size: 100MB &middot; Drag &amp; drop, multiple files &amp; voice notes supported</small>
                        </form>
                    </div>
                    @else
                    <div class="chat-empty">@lang('essentials::lang.view_message') — send permission required</div>
                    @endcan
                @else
                    <div class="chat-empty">
                        <div class="chat-empty-card">
                            <div class="chat-empty-icon">
                                <i class="fa fa-comments"></i>
                            </div>
                            <h4 style="margin: 0 0 6px; font-weight: 700;">Team Chat</h4>
                            <p style="margin: 0; font-size: 13px;">Choose a colleague or group channel on the left to start messaging, share files, or send voice notes.</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
<div id="chat_context_menu" class="chat-context-menu">
    <button type="button" id="chat_ctx_delete_btn">
        <i class="fa fa-trash"></i> <span id="chat_ctx_delete_label">Delete</span>
    </button>
</div>
@endsection

@section('javascript')
<script>
    $(function () {
        var chatType = @json($chat_type);
        var targetId = @json($target_id);
        var lastMessageAt = null;
        var pollTimer = null;
        var mediaRecorder = null;
        var recordedChunks = [];
        var voiceBlob = null;
        var voiceObjectUrl = null;
        var recordTimerInterval = null;
        var recordSeconds = 0;
        var MAX_RECORD_SECONDS = 120;
        var pendingSendAfterRecord = false;

        function scrollChatBottom() {
            var box = $('#chat_messages');
            if (box.length) {
                box.scrollTop(box[0].scrollHeight);
            }
        }

        function escapeHtml(text) {
            return $('<div>').text(text || '').html();
        }

        function renderMedia(mediaList) {
            if (!mediaList || !mediaList.length) {
                return '';
            }
            var html = '<div class="chat-media">';
            mediaList.forEach(function (media) {
                if (media.is_image) {
                    html += '<a href="' + media.url + '" target="_blank"><img src="' + media.url + '" alt="' + escapeHtml(media.name) + '"></a>';
                } else if (media.is_audio) {
                    html += '<audio controls preload="none" src="' + media.url + '"></audio>';
                } else {
                    html += '<a class="file-link" href="' + media.download_url + '" target="_blank"><i class="fa fa-download"></i> ' + escapeHtml(media.name) + '</a>';
                }
            });
            html += '</div>';
            return html;
        }

        function renderMessage(msg) {
            var cls = msg.is_mine ? 'mine' : 'theirs';
            var sender = (!msg.is_mine && chatType === 'group')
                ? '<span class="chat-sender-label">' + escapeHtml(msg.sender_name) + '</span>'
                : '';
            var body = msg.message ? escapeHtml(msg.message) : '';

            var readIndicator = '';
            if (msg.is_mine) {
                if (msg.is_read) {
                    readIndicator = '<span class="read-status" style="margin-left: 5px; display: inline-flex;"><i class="fa fa-check" style="color:#7dd3fc; font-size: 11px;"></i><i class="fa fa-check" style="color:#7dd3fc; font-size: 11px; margin-left:-5px;"></i></span>';
                } else {
                    readIndicator = '<span class="read-status" style="margin-left: 5px; display: inline-flex;"><i class="fa fa-check" style="color:rgba(255,255,255,0.65); font-size: 11px;"></i></span>';
                }
            }

            return '<div class="chat-bubble ' + cls + '" data-id="' + msg.id + '" data-at="' + msg.created_at + '">' +
                '<button type="button" class="chat-msg-more-btn" title="Message options" aria-label="Message options"><i class="fa fa-ellipsis-v"></i></button>' +
                sender + body + renderMedia(msg.media) +
                '<small style="' + (msg.is_mine ? 'display: flex; align-items: center; justify-content: flex-end; gap: 2px;' : '') + '">' +
                msg.time_label + readIndicator + '</small></div>';
        }

        var selectedChatFiles = [];
        @php
            $jsChatUploadLimits = $chat_upload_limits ?? [
                'max_file_bytes' => 5000000,
                'max_file_mb' => 4.8,
                'max_post_bytes' => 41943040,
                'max_post_mb' => 40,
                'max_file_uploads' => 20,
            ];
        @endphp
        var chatUploadLimits = @json($jsChatUploadLimits);
        chatUploadLimits.max_file_bytes = 100 * 1024 * 1024;
        chatUploadLimits.max_file_mb = 100;

        function formatChatBytes(bytes) {
            bytes = Number(bytes || 0);
            if (bytes >= 1024 * 1024) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }
            if (bytes >= 1024) {
                return (bytes / 1024).toFixed(1) + ' KB';
            }
            return bytes + ' B';
        }

        function hasVoiceNote() {
            return voiceBlob !== null;
        }

        function hasSelectedFile() {
            return selectedChatFiles.length > 0 || hasVoiceNote();
        }

        function formatRecordTime(seconds) {
            var mins = Math.floor(seconds / 60);
            var secs = seconds % 60;
            return mins + ':' + (secs < 10 ? '0' : '') + secs;
        }

        function clearVoiceNote() {
            if (voiceObjectUrl) {
                URL.revokeObjectURL(voiceObjectUrl);
                voiceObjectUrl = null;
            }
            voiceBlob = null;
            recordedChunks = [];
            $('#chat_voice_player').attr('src', '');
            $('#chat_voice_preview').removeClass('active');
            updateSendButton();
        }

        function renderSelectedFilesPreview() {
            var $list = $('#chat_file_list');
            $list.empty();
            if (!selectedChatFiles.length) {
                $('#chat_file_preview').removeClass('active');
                updateSendButton();
                return;
            }
            selectedChatFiles.forEach(function (f, idx) {
                var isTooBig = f.size > chatUploadLimits.max_file_bytes;
                var chipStyle = isTooBig
                    ? 'border-color:rgba(239,68,68,0.65); background:rgba(239,68,68,0.14); color:#fca5a5;'
                    : '';
                var sizeTag = '<span style="font-size:11px; opacity:0.8; margin-left:4px;">(' + formatChatBytes(f.size) + (isTooBig ? ' — too large' : '') + ')</span>';
                $list.append(
                    '<span class="chat-file-chip" style="' + chipStyle + '">' +
                        '<i class="fa ' + (isTooBig ? 'fa-exclamation-triangle' : 'fa-file') + '"></i> ' + escapeHtml(f.name) + sizeTag +
                        ' <a href="#" class="chat-remove-single-file" data-idx="' + idx + '" style="color:#ef4444; font-weight:700; text-decoration:none; margin-left:4px;">&times;</a>' +
                    '</span>'
                );
            });
            $('#chat_file_preview').addClass('active');
            updateSendButton();
        }

        function clearFilePreview() {
            selectedChatFiles = [];
            $('#chat_media_input').val('');
            $('#chat_file_list').empty();
            $('#chat_file_preview').removeClass('active');
            updateSendButton();
        }

        function stopRecordingTimer() {
            if (recordTimerInterval) {
                clearInterval(recordTimerInterval);
                recordTimerInterval = null;
            }
            recordSeconds = 0;
            $('#chat_record_timer').text('0:00');
            $('#chat_recording_status').removeClass('active');
        }

        function stopRecording() {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
            $('#chat_voice_btn').removeClass('recording');
            stopRecordingTimer();
        }

        function startRecording() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                toastr.error('Voice notes are not supported in this browser.');
                return;
            }

            clearFilePreview();
            clearVoiceNote();

            navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
                recordedChunks = [];
                var mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                    ? 'audio/webm;codecs=opus'
                    : (MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : '');

                try {
                    mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType: mimeType }) : new MediaRecorder(stream);
                } catch (err) {
                    mediaRecorder = new MediaRecorder(stream);
                }

                mediaRecorder.ondataavailable = function (e) {
                    if (e.data && e.data.size > 0) {
                        recordedChunks.push(e.data);
                    }
                };

                mediaRecorder.onstop = function () {
                    stream.getTracks().forEach(function (track) { track.stop(); });

                    if (!recordedChunks.length) {
                        return;
                    }

                    var type = mediaRecorder.mimeType || 'audio/webm';
                    voiceBlob = new Blob(recordedChunks, { type: type });
                    voiceObjectUrl = URL.createObjectURL(voiceBlob);
                    $('#chat_voice_player').attr('src', voiceObjectUrl);
                    $('#chat_voice_preview').addClass('active');
                    updateSendButton();

                    if (pendingSendAfterRecord) {
                        pendingSendAfterRecord = false;
                        sendChatMessage();
                    }
                };

                mediaRecorder.start();
                $('#chat_voice_btn').addClass('recording');
                recordSeconds = 0;
                $('#chat_record_timer').text('0:00');
                $('#chat_recording_status').addClass('active');

                recordTimerInterval = setInterval(function () {
                    recordSeconds++;
                    $('#chat_record_timer').text(formatRecordTime(recordSeconds));
                    if (recordSeconds >= MAX_RECORD_SECONDS) {
                        stopRecording();
                        toastr.warning('Maximum voice note length is 2 minutes.');
                    }
                }, 1000);
            }).catch(function () {
                toastr.error('Microphone access denied. Please allow microphone permission.');
            });
        }

        function updateSendButton() {
            var text = ($('#chat_message_input').val() || '').trim();
            $('#chat_send_btn').prop('disabled', !text && !hasSelectedFile());
        }

        $('#chat_voice_btn').on('click', function () {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                stopRecording();
            } else {
                startRecording();
            }
        });

        $('#chat_attach_btn').on('click', function () {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                stopRecording();
            }
            clearVoiceNote();
            $('#chat_media_input').click();
        });

        function addChatFiles(files) {
            if (!files || !files.length) {
                return;
            }
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                stopRecording();
            }
            clearVoiceNote();
            var maxBytes = 100 * 1024 * 1024;
            var rejected = [];
            files.forEach(function (f) {
                if (f.size > maxBytes) {
                    rejected.push(f.name);
                } else {
                    selectedChatFiles.push(f);
                }
            });
            if (rejected.length) {
                toastr.error('File size limit is 100 MB per file. Skipped: ' + rejected.join(', '));
            }
            renderSelectedFilesPreview();
        }

        $('#chat_media_input').on('change', function () {
            var files = this.files ? Array.from(this.files) : [];
            addChatFiles(files);
            $(this).val('');
        });

        var $chatMain = $('.chat-main');
        var $dropOverlay = $('#chat_drop_overlay');
        var dragCounter = 0;

        if ($chatMain.length && $dropOverlay.length) {
            $chatMain.on('dragenter', function (e) {
                if (!e.originalEvent || !e.originalEvent.dataTransfer || !e.originalEvent.dataTransfer.types || e.originalEvent.dataTransfer.types.indexOf('Files') === -1) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                dragCounter++;
                $dropOverlay.addClass('active');
            });

            $chatMain.on('dragover', function (e) {
                if (!e.originalEvent || !e.originalEvent.dataTransfer || !e.originalEvent.dataTransfer.types || e.originalEvent.dataTransfer.types.indexOf('Files') === -1) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                e.originalEvent.dataTransfer.dropEffect = 'copy';
            });

            $chatMain.on('dragleave', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dragCounter = Math.max(0, dragCounter - 1);
                if (dragCounter === 0) {
                    $dropOverlay.removeClass('active');
                }
            });

            $chatMain.on('drop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dragCounter = 0;
                $dropOverlay.removeClass('active');

                var dt = e.originalEvent && e.originalEvent.dataTransfer;
                var files = dt && dt.files ? Array.from(dt.files) : [];
                addChatFiles(files);
            });
        }

        $(document).on('click', '.chat-remove-single-file', function (e) {
            e.preventDefault();
            var idx = parseInt($(this).data('idx'), 10);
            if (!isNaN(idx) && idx >= 0 && idx < selectedChatFiles.length) {
                selectedChatFiles.splice(idx, 1);
                renderSelectedFilesPreview();
            }
        });

        $('#chat_remove_file').on('click', function () {
            clearFilePreview();
        });

        $('#chat_remove_voice').on('click', function () {
            clearVoiceNote();
        });

        $('#chat_message_input').on('input', updateSendButton);

        function updateReadStatuses(readIds) {
            if (!readIds || !readIds.length) {
                return;
            }
            readIds.forEach(function (id) {
                var bubble = $('#chat_messages [data-id="' + id + '"]');
                if (bubble.length) {
                    var statusSpan = bubble.find('.read-status');
                    if (statusSpan.length && statusSpan.find('.fa-check').length < 2) {
                        statusSpan.html('<i class="fa fa-check" style="color:#7dd3fc; font-size: 11px;"></i><i class="fa fa-check" style="color:#7dd3fc; font-size: 11px; margin-left:-5px;"></i>');
                    }
                }
            });
        }

        function appendMessages(messages, replace) {
            if (!messages || !messages.length) {
                return;
            }
            var html = '';
            messages.forEach(function (msg) {
                if ($('#chat_messages [data-id="' + msg.id + '"]').length) {
                    return;
                }
                html += renderMessage(msg);
                lastMessageAt = msg.created_at;
            });
            if (replace) {
                $('#chat_messages').html(html);
            } else if (html) {
                $('#chat_messages').append(html);
            }
            scrollChatBottom();
        }

        function loadMessages() {
            if (!targetId) {
                return;
            }
            $.get("{{ route('chat.messages') }}", {
                type: chatType,
                target_id: targetId
            }, function (res) {
                if (res.success) {
                    appendMessages(res.messages, true);
                    if (res.messages.length) {
                        lastMessageAt = res.messages[res.messages.length - 1].created_at;
                    }
                    if (res.read_message_ids) {
                        updateReadStatuses(res.read_message_ids);
                    }
                }
            });
        }

        function pollMessages() {
            if (!targetId || !lastMessageAt) {
                return;
            }
            $.get("{{ route('chat.poll') }}", {
                type: chatType,
                target_id: targetId,
                since: lastMessageAt
            }, function (res) {
                if (res.success) {
                    appendMessages(res.messages, false);
                    if (res.read_message_ids) {
                        updateReadStatuses(res.read_message_ids);
                    }
                }
            });
        }

        function sendChatMessage() {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                pendingSendAfterRecord = true;
                stopRecording();
                return;
            }

            var text = ($('#chat_message_input').val() || '').trim();
            var hasFile = selectedChatFiles.length > 0;
            var hasVoice = hasVoiceNote();
            if (!text && !hasFile && !hasVoice) {
                return;
            }

            // Client-side pre-validation so users immediately see the exact reason before uploading
            if (hasFile) {
                if (selectedChatFiles.length > chatUploadLimits.max_file_uploads) {
                    toastr.error('Too many files selected (' + selectedChatFiles.length + '). Maximum ' + chatUploadLimits.max_file_uploads + ' files can be sent in one message.');
                    return;
                }

                var oversized = selectedChatFiles.filter(function (f) {
                    return f.size > chatUploadLimits.max_file_bytes;
                });
                if (oversized.length > 0) {
                    var names = oversized.slice(0, 3).map(function (f) {
                        return f.name + ' (' + formatChatBytes(f.size) + ')';
                    }).join(', ');
                    var extra = oversized.length > 3 ? ' and ' + (oversized.length - 3) + ' more' : '';
                    toastr.error('File size limit exceeded (max ' + chatUploadLimits.max_file_mb + ' MB per file): ' + names + extra + '. Please remove oversized files.');
                    return;
                }

                var totalBytes = selectedChatFiles.reduce(function (sum, f) {
                    return sum + (f.size || 0);
                }, 0);
                if (totalBytes > chatUploadLimits.max_post_bytes) {
                    toastr.error('Total attachment size (' + formatChatBytes(totalBytes) + ') exceeds the server limit (' + chatUploadLimits.max_post_mb + ' MB). Please send fewer files at a time.');
                    return;
                }
            } else if (hasVoice && voiceBlob && voiceBlob.size > chatUploadLimits.max_file_bytes) {
                toastr.error('Voice note (' + formatChatBytes(voiceBlob.size) + ') exceeds the ' + chatUploadLimits.max_file_mb + ' MB limit.');
                return;
            }

            $('#chat_emoji_popover').removeClass('open');
            $('#chat_send_btn').prop('disabled', true);

            var formData = new FormData();
            formData.append('_token', "{{ csrf_token() }}");
            formData.append('type', chatType);
            formData.append('target_id', targetId);
            formData.append('message', text);
            if (hasFile) {
                selectedChatFiles.forEach(function (file) {
                    formData.append('media[]', file);
                });
            } else if (hasVoice) {
                var ext = voiceBlob.type.indexOf('webm') !== -1 ? 'webm' : 'ogg';
                formData.append('media', voiceBlob, 'voice_note_' + Date.now() + '.' + ext);
            }

            $.ajax({
                url: "{{ route('chat.send') }}",
                method: 'POST',
                data: formData,
                dataType: 'json',
                headers: {
                    'Accept': 'application/json'
                },
                processData: false,
                contentType: false,
                success: function (res) {
                    if (res.success) {
                        appendMessages([res.message], false);
                        $('#chat_message_input').val('').focus();
                        clearFilePreview();
                        clearVoiceNote();
                    } else {
                        toastr.error(res.msg || 'Failed to send message');
                    }
                },
                error: function (xhr, textStatus, errorThrown) {
                    var msg = '';
                    var json = xhr.responseJSON;
                    if (!json && xhr.responseText) {
                        try { json = JSON.parse(xhr.responseText); } catch (e) {}
                    }

                    if (json && json.msg) {
                        msg = json.msg;
                    } else if (json && json.errors) {
                        msg = Object.values(json.errors).flat().join(' ');
                    } else if (json && json.message && json.message !== 'The given data was invalid.') {
                        msg = json.message;
                    }

                    if (!msg) {
                        if (xhr.status === 413) {
                            msg = 'Total upload size is too large (exceeds server limit of ' + chatUploadLimits.max_post_mb + ' MB). Please send fewer or smaller files.';
                        } else if (xhr.status === 419) {
                            msg = 'Your session expired. Please refresh the page and try again.';
                        } else if (xhr.status === 401) {
                            msg = 'You are logged out. Please sign in again.';
                        } else if (xhr.status === 403) {
                            msg = 'You do not have permission to send messages.';
                        } else if (xhr.status === 0 || textStatus === 'timeout') {
                            msg = 'Network error or upload timed out. Please check your connection and try again.';
                        } else if (xhr.status >= 500) {
                            msg = 'Server error (' + xhr.status + ') while sending message. Please try again.';
                        } else {
                            msg = 'Failed to send message' + (xhr.status ? ' (HTTP ' + xhr.status + ')' : '') + '.';
                        }
                    }

                    toastr.error(msg);
                },
                complete: function () {
                    updateSendButton();
                }
            });
        }

        $('#chat_send_btn').on('click', sendChatMessage);

        // Context menu & Clear Chat button
        var ctxAction = null;
        var $ctxMenu = $('#chat_context_menu');
        var deleteMessageUrlTemplate = @json(route('chat.message.delete', 999999));

        function hideChatContextMenu() {
            $ctxMenu.hide();
            ctxAction = null;
        }

        function showChatContextMenu(e, label, actionObj) {
            e.preventDefault();
            ctxAction = actionObj;
            $('#chat_ctx_delete_label').text(label);
            var x = e.clientX;
            var y = e.clientY;
            $ctxMenu.css({ left: x + 'px', top: y + 'px' }).show();
            var rect = $ctxMenu[0].getBoundingClientRect();
            if (rect.right > window.innerWidth) {
                $ctxMenu.css('left', Math.max(8, window.innerWidth - rect.width - 8) + 'px');
            }
            if (rect.bottom > window.innerHeight) {
                $ctxMenu.css('top', Math.max(8, window.innerHeight - rect.height - 8) + 'px');
            }
        }

        function deleteConversationByParams(type, id, name, $itemEl) {
            if (!confirm('Delete all messages in chat with "' + name + '"?')) return;
            $.ajax({
                url: "{{ route('chat.conversation.delete') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    type: type,
                    target_id: id
                },
                success: function (res) {
                    if (res && res.success) {
                        if ($itemEl && $itemEl.length) {
                            $itemEl.find('.chat-unread-badge').remove();
                        }
                        if (String(type) === String(chatType) && String(id) === String(targetId)) {
                            $('#chat_messages').empty();
                            lastMessageAt = null;
                        }
                        toastr.success(res.msg || 'Chat deleted successfully.');
                    } else {
                        toastr.error((res && res.msg) ? res.msg : 'Could not delete chat.');
                    }
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Could not delete chat.';
                    toastr.error(msg);
                }
            });
        }

        $('#chat_header_delete_btn').on('click', function () {
            if (!targetId) return;
            var cName = $(this).data('name') || 'this conversation';
            var $sideItem = $('.chat-list-item[data-type="' + chatType + '"][data-id="' + targetId + '"]');
            deleteConversationByParams(chatType, targetId, cName, $sideItem);
        });

        $(document).on('contextmenu', '#chat_messages .chat-bubble', function (e) {
            var msgId = $(this).data('id');
            if (!msgId) return;
            showChatContextMenu(e, 'Delete Message', { kind: 'message', id: msgId, $el: $(this) });
        });

        $(document).on('click', '#chat_messages .chat-msg-more-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $bubble = $(this).closest('.chat-bubble');
            var msgId = $bubble.data('id');
            if (!msgId) return;
            var btnRect = this.getBoundingClientRect();
            showChatContextMenu(
                { preventDefault: function () {}, clientX: btnRect.right - 165, clientY: btnRect.bottom + 4 },
                'Delete Message',
                { kind: 'message', id: msgId, $el: $bubble }
            );
        });

        $(document).on('contextmenu', '.chat-list .chat-list-item', function (e) {
            var cType = $(this).data('type');
            var cId = $(this).data('id');
            var cName = $(this).data('name') || 'this chat';
            if (!cType || !cId) return;
            showChatContextMenu(e, 'Delete Chat', { kind: 'conversation', type: cType, id: cId, name: cName, $el: $(this) });
        });

        $(document).on('click scroll', function (e) {
            if (!$(e.target).closest('#chat_context_menu').length) {
                hideChatContextMenu();
            }
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                hideChatContextMenu();
                $('#chat_emoji_popover').removeClass('open');
            }
        });

        $('#chat_ctx_delete_btn').on('click', function () {
            if (!ctxAction) return;
            var action = ctxAction;
            hideChatContextMenu();

            if (action.kind === 'message') {
                if (!confirm('Delete this message?')) return;
                $.ajax({
                    url: deleteMessageUrlTemplate.replace('999999', action.id),
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                    success: function (res) {
                        if (res && res.success) {
                            action.$el.fadeOut(180, function () { $(this).remove(); });
                            toastr.success(res.msg || 'Message deleted.');
                        } else {
                            toastr.error((res && res.msg) ? res.msg : 'Could not delete message.');
                        }
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Could not delete message.';
                        toastr.error(msg);
                    }
                });
            } else if (action.kind === 'conversation') {
                deleteConversationByParams(action.type, action.id, action.name, action.$el);
            }
        });

        $('#chat_message_input').on('keypress', function (e) {
            if (e.which === 13 && !$('#chat_send_btn').prop('disabled')) {
                e.preventDefault();
                sendChatMessage();
            }
        });

        if (targetId) {
            loadMessages();
            pollTimer = setInterval(pollMessages, {{ (int) config('essentials::config.chat_refresh_interval', 15) * 1000 }});
            $('#chat_message_input').focus();
            updateSendButton();
        }

        // Search filter logic
        $('#chat_search_input').on('input keyup', function () {
            var val = ($(this).val() || '').toLowerCase().trim();
            $('#chat_search_clear').toggleClass('visible', val.length > 0);
            $('.chat-list-item').each(function () {
                var name = ($(this).data('name') || '').toString().toLowerCase();
                $(this).toggleClass('chat-hidden', name.indexOf(val) === -1);
            });
        });

        $('#chat_search_clear').on('click', function () {
            $('#chat_search_input').val('').trigger('input').focus();
        });

        // Sidebar unread badge polling
        function updateBadge(item, count) {
            var badge = item.find('.chat-unread-badge');
            if (item.hasClass('active')) {
                count = 0;
            }
            if (count > 0) {
                if (badge.length) {
                    badge.text(count).show();
                } else {
                    item.append('<span class="badge badge-danger chat-unread-badge" data-count="' + count + '">' + count + '</span>');
                }
            } else if (badge.length) {
                badge.hide();
            }
        }

        function pollSidebarUnread() {
            $.get("{{ route('chat.unread') }}", function (res) {
                if (res.success) {
                    var unreadUsers = res.users || {};
                    var presenceMap = res.presence || {};
                    $('.chat-list-item[data-type="user"]').each(function () {
                        var id = $(this).data('id');
                        updateBadge($(this), unreadUsers[id] || 0);
                        if (presenceMap[id]) {
                            var st = presenceMap[id].status || 'absent';
                            var lbl = presenceMap[id].label || 'Absent / Offline';
                            $(this).find('.chat-presence-dot')
                                .removeClass('status-online status-break status-clocked_out status-absent')
                                .addClass('status-' + st)
                                .attr('title', lbl);
                            $(this).find('.chat-presence-label').text(lbl);
                        }
                    });
                    if (chatType === 'user' && targetId && presenceMap[targetId]) {
                        var hSt = presenceMap[targetId].status || 'absent';
                        var hLbl = presenceMap[targetId].label || 'Absent / Offline';
                        $('#chat_header_avatar_dot, #chat_header_status_dot')
                            .removeClass('status-online status-break status-clocked_out status-absent')
                            .addClass('status-' + hSt);
                        $('#chat_header_status_text').text(hLbl);
                    }

                    var unreadGroups = res.groups || {};
                    $('.chat-list-item[data-type="group"]').each(function () {
                        var id = $(this).data('id');
                        updateBadge($(this), unreadGroups[id] || 0);
                    });
                }
            });
        }

        pollSidebarUnread();
        setInterval(pollSidebarUnread, {{ (int) config('essentials::config.chat_refresh_interval', 15) * 1000 }});
    });
</script>
@endsection
