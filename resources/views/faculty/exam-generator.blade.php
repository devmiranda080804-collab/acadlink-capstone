<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Assessment Generator – CBMA System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* ═══════════════════ SIDEBAR ═══════════════════ */
        .sidebar {
            width: 210px;
            background-color: #0f2557;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            overflow-y: auto;
        }

        .sidebar-logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 22px 16px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-logo img {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: contain;
            background: #1b3d7a;
        }

        .sidebar-logo .brand { color: #fff; font-size: 15px; font-weight: 700; margin-top: 8px; }
        .sidebar-logo .brand-sub { color: #a0b4d6; font-size: 10px; margin-top: 2px; }

        .nav-list { list-style: none; padding: 10px 0; flex: 1; }

        .nav-list li a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 20px;
            color: #c8d6ec;
            text-decoration: none;
            font-size: 13px;
            transition: background 0.15s, color 0.15s;
        }

        .nav-list li a:hover { background-color: rgba(255,255,255,0.08); color: #fff; }

        .nav-list li.active a {
            background-color: rgba(255,255,255,0.08);
            color: #fff;
            border-left: 3px solid #fff;
        }

        .nav-list li a svg { width: 18px; height: 18px; flex-shrink: 0; opacity: 0.85; }
        .nav-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 16px; height: 16px; padding: 0 4px; margin-left: auto; background: #ef4444; color: #fff; font-size: 10px; font-weight: 700; border-radius: 999px; }

        .sidebar-logout {
            padding: 12px 0;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-logout a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 20px;
            color: #c8d6ec;
            text-decoration: none;
            font-size: 13px;
            transition: background 0.15s;
        }

        .sidebar-logout a:hover { background-color: rgba(255,255,255,0.08); color: #fff; }

        /* ═══════════════════ MAIN ═══════════════════ */
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background-color: #f5f6fa;
        }

        .topnav {
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            padding: 0 24px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .topnav .label { font-size: 12px; color: #666; }
        .topnav-right { display: flex; align-items: center; gap: 12px; }

        .role-badge {
            background-color: #0f2557;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 16px;
            border-radius: 20px;
        }

        .user-info { display: flex; align-items: center; gap: 8px; }
        .user-text { text-align: right; }
        .user-name { font-size: 12px; font-weight: 600; color: #222; }
        .user-email { font-size: 10px; color: #888; }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: #0f2557;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ═══════════════════ CONTENT ═══════════════════ */
        .content { flex: 1; overflow-y: auto; padding: 24px 28px; }

        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .page-title { font-size: 20px; font-weight: 700; color: #1a1a2e; margin-bottom: 3px; }
        .page-sub { font-size: 11.5px; color: #888; }

        .page-header-right { display: flex; gap: 8px; }

        .btn-item-bank {
            background: #fff;
            border: 1px solid #ccc;
            color: #333;
            font-size: 12.5px;
            padding: 7px 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-item-bank:hover { background: #f0f0f0; }

        .btn-new-exam {
            background: #0f2557;
            color: #fff;
            border: none;
            font-size: 12.5px;
            font-weight: 600;
            padding: 7px 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-new-exam:hover { background: #1a3a7a; }

        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 20px;
        }

        .tab-item {
            padding: 8px 18px;
            font-size: 13px;
            color: #666;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: color 0.15s;
            user-select: none;
        }

        .tab-item:hover { color: #0f2557; }

        .tab-item.active {
            color: #0f2557;
            font-weight: 700;
            border-bottom: 2px solid #0f2557;
        }

        /* Tab content panels */
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* Two-column layout (TOS Generator tab) */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }

        .panel {
            background: #fff;
            border: 1px solid #e4e4e4;
            border-radius: 8px;
            padding: 18px 20px;
        }

        .panel-title { font-size: 13px; font-weight: 700; color: #1a1a2e; margin-bottom: 16px; }

        .form-group { margin-bottom: 14px; }

        .form-group label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            height: 34px;
            padding: 0 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 12px;
            color: #333;
            background: #fff;
            outline: none;
            appearance: none;
            -webkit-appearance: none;
            transition: border-color 0.15s;
        }

        .form-group select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='%23666' d='M5 7L0 2h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            cursor: pointer;
        }

        .form-group select:focus,
        .form-group input:focus { border-color: #0f2557; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
        .form-row .form-group { margin-bottom: 0; }

        /* Exam parts (tests) in TOS Configuration */
        .tos-stale { background: #fff7e6; border: 1px solid #f59e0b; color: #92400e; font-size: 11.5px; padding: 8px 10px; border-radius: 5px; margin-bottom: 10px; }
        .tos-action-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .q-dup-badge span { display: inline-block; margin-left: 6px; font-size: 10.5px; font-weight: 600; padding: 2px 8px; border-radius: 10px; vertical-align: middle; }
        .q-dup-badge .dup-exact { background: #fee2e2; color: #b91c1c; }
        .q-dup-badge .dup-similar { background: #fef3c7; color: #92400e; }

        .btn-generate {
            width: 100%;
            height: 36px;
            background: #0f2557;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 4px;
            transition: background 0.15s;
        }

        .btn-generate:hover { background: #1a3a7a; }

        .tos-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 18px;
            background: #0f2557;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            transition: background 0.15s;
        }
        .tos-action-btn:hover { background: #1a3a7a; }

        /* OBE Data */
        .obe-section {
            background: #fff;
            border: 1px solid #e4e4e4;
            border-radius: 8px;
            padding: 16px 20px;
            margin-top: 14px;
        }

        .obe-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
        .obe-title { font-size: 13px; font-weight: 700; color: #1a1a2e; }

        .btn-sync {
            display: flex;
            align-items: center;
            gap: 5px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 5px 12px;
            font-size: 12px;
            color: #444;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-sync:hover { background: #ebebeb; }

        .obe-field-label { font-size: 11.5px; color: #888; margin-bottom: 6px; }

        .obe-value-row { display: flex; align-items: center; gap: 10px; }

        .obe-value-box {
            width: 90px;
            height: 34px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background: #f9f9f9;
            display: flex;
            align-items: center;
            padding: 0 10px;
            font-size: 13px;
            font-weight: 600;
            color: #333;
        }

        .obe-auto-label { font-size: 11px; color: #aaa; }
        .obe-hint { font-size: 10.5px; color: #aaa; margin-top: 8px; line-height: 1.5; }

        /* Right panel: Generated TOS */
        .tos-panel-title { font-size: 13px; font-weight: 700; color: #1a1a2e; margin-bottom: 14px; }

        .tos-empty {
            text-align: center;
            padding: 50px 10px;
            color: #bbb;
            font-size: 12.5px;
        }

        .tos-empty .empty-icon { font-size: 32px; opacity: 0.3; margin-bottom: 8px; }

        /* Generic empty for other tabs */
        .tab-empty {
            text-align: center;
            padding: 60px 10px;
            color: #bbb;
            font-size: 13px;
            background: #fff;
            border: 1px solid #e4e4e4;
            border-radius: 8px;
        }

        .tab-empty .empty-icon { font-size: 34px; opacity: 0.3; margin-bottom: 10px; }

        /* ═══════════════════ EXAM BUILDER ═══════════════════ */
        .shared-exams { background: #fff; border: 1px solid #e1e5ee; border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; }
        .shared-exams-title { font-size: 13.5px; font-weight: 700; color: #0f2557; margin-bottom: 8px; }
        .shared-exams-title span { display: block; font-size: 11.5px; font-weight: 500; color: #6b7287; margin-top: 2px; }
        .shared-exam { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; border-top: 1px solid #f0f2f6; }
        .shared-exam-info { min-width: 0; }
        .shared-exam-info strong { display: block; font-size: 13px; color: #1a1a2e; }
        .shared-exam-info small { font-size: 11.5px; color: #6b7287; }
        .btn-shared-tos { flex-shrink: 0; background: #fff; border: 1px solid #c9d1e2; color: #0f2557; font: 700 12px inherit; font-family: inherit; padding: 7px 12px; border-radius: 8px; cursor: pointer; }
        .btn-shared-tos:hover { background: #f1f4fa; }
        .shared-tos-note { margin-top: 12px; display: flex; flex-direction: column; gap: 8px; }
        .shared-tos-row { display: flex; align-items: center; gap: 10px; background: #eef2ff; border: 1px solid #c7d2fe; color: #3730a3; border-radius: 10px; padding: 10px 12px; font-size: 12px; line-height: 1.5; }
        .shared-tos-row span { flex: 1; min-width: 0; }
        .eb-form-bar {
            background: #fff; border: 1px solid #e4e4e4; border-radius: 8px;
            padding: 14px 18px; display: flex; align-items: flex-end; gap: 12px;
            flex-wrap: wrap; margin-bottom: 12px;
        }

        .eb-form-group { display: flex; flex-direction: column; gap: 4px; }
        .eb-form-group label { font-size: 11px; font-weight: 700; color: #555; }
        .eb-form-group label.eb-check { display: flex; align-items: center; gap: 7px; height: 32px; font-size: 12.5px; font-weight: 600; color: #333; cursor: pointer; white-space: nowrap; }
        .eb-check input { width: auto; margin: 0; accent-color: #0f2557; }
        .eb-check:has(input:disabled) { color: #aaa; cursor: default; }
        .eb-form-group select {
            height: 32px; padding: 0 28px 0 8px; border: 1px solid #ccc;
            border-radius: 5px; font-size: 12px; color: #333; background: #fff;
            outline: none; appearance: none; -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='%23666' d='M5 7L0 2h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 8px center;
            cursor: pointer; min-width: 160px;
        }

        .eb-form-group input[type="text"] {
            height: 32px; padding: 0 8px; border: 1px solid #ccc;
            border-radius: 5px; font-size: 12px; color: #333; background: #fff;
            outline: none; min-width: 160px;
        }
        .eb-form-group input[type="text"]:disabled { background: #f5f5f5; color: #999; }
        .eb-readonly {
            height: 32px; padding: 0 8px; border: 1px solid #eee; border-radius: 5px;
            font-size: 12px; color: #666; background: #f9f9f9; min-width: 160px;
            display: flex; align-items: center;
        }
        .eb-btn-group button:disabled, .btn-add-section:disabled { opacity: 0.5; cursor: not-allowed; }

        .eb-btn-group { display: flex; gap: 8px; align-items: flex-end; margin-left: auto; }

        .btn-eb-save {
            background: #0f2557; color: #fff; border: none; border-radius: 5px;
            font-size: 12px; font-weight: 600; padding: 7px 16px; cursor: pointer;
            transition: background 0.15s;
        }
        .btn-eb-save:hover { background: #1a3a7a; }

        .btn-eb-preview {
            background: #fff; color: #333; border: 1px solid #ccc; border-radius: 5px;
            font-size: 12px; font-weight: 600; padding: 7px 16px; cursor: pointer;
            transition: background 0.15s;
        }
        .btn-eb-preview:hover { background: #f5f5f5; }

        /* Sections bar */
        .eb-sections-bar {
            background: #fff; border: 1px solid #e4e4e4; border-radius: 8px;
            padding: 10px 18px; display: flex; align-items: center; gap: 16px;
            margin-bottom: 12px; flex-wrap: wrap;
        }

        .eb-sections-label { font-size: 11.5px; font-weight: 700; color: #555; white-space: nowrap; }

        #eb-section-links { display: flex; flex-wrap: wrap; gap: 8px; }
        .eb-section-link {
            font-size: 12px; font-weight: 600; color: #0f2557; cursor: pointer; white-space: nowrap;
            background: #f0f4ff; border: 1px solid #d6def0; border-radius: 999px; padding: 4px 12px;
            transition: background 0.15s, border-color 0.15s;
        }
        .eb-section-link:hover { background: #e2e9fb; border-color: #0f2557; }

        /* Section panel */
        .section-panel {
            background: #fff; border: 1px solid #e4e4e4; border-radius: 8px;
            padding: 18px 20px; margin-bottom: 12px;
        }

        .section-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 6px;
        }

        .section-title-input {
            font-size: 14px; font-weight: 700; color: #1a1a2e;
            border: none; outline: none; background: transparent;
            border-bottom: 1px dashed #ccc; min-width: 200px;
        }

        .section-inst {
            font-size: 11.5px; color: #888; margin-bottom: 14px;
        }

        .btn-del-section {
            background: none; border: none; color: #ddd; font-size: 14px;
            cursor: pointer; padding: 2px 6px; border-radius: 4px;
            transition: color 0.15s, background 0.15s;
        }
        .btn-del-section:hover { color: #ef4444; background: #fee2e2; }

        /* Question card */
        .question-card {
            border: 1px solid #e8e8e8; border-radius: 6px;
            padding: 14px 16px; margin-bottom: 10px; background: #fafafa;
        }

        .q-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 10px; }
        .q-select { width: 15px; height: 15px; margin: 1px 8px 0 0; cursor: pointer; accent-color: #0f2557; flex-shrink: 0; }
        .question-card.is-selected { border-color: #93a5d6; background: #f5f7fd; }
        .sec-select { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; color: #555; white-space: nowrap; margin-right: 8px; cursor: pointer; }
        .sec-select input { width: 14px; height: 14px; accent-color: #0f2557; cursor: pointer; }
        .bulk-bar { display: none; align-items: center; gap: 10px; flex-wrap: wrap; background: #0f2557; color: #fff; border-radius: 8px; padding: 9px 14px; margin-bottom: 12px; font-size: 12.5px; position: sticky; top: 8px; z-index: 5; }
        .bulk-bar.show { display: flex; }
        .eb-archived { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 16px; margin-top: 14px; }
        .eb-archived summary { cursor: pointer; font-weight: 700; font-size: 13px; color: #0f2557; }
        .eb-archived-hint { font-size: 11.5px; color: #777; margin: 6px 0 10px; }
        .eb-archived-item { border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 12px; margin-bottom: 8px; }
        .eb-archived-text { font-size: 12.5px; color: #222; white-space: pre-wrap; }
        .eb-archived-meta { font-size: 11px; color: #888; margin-top: 4px; }
        .eb-archived-actions { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-top: 8px; }
        .eb-archived-actions select { font-size: 12px; padding: 4px 6px; border: 1px solid #ccc; border-radius: 5px; }
        .eb-archived-actions button { font-size: 12px; padding: 4px 10px; border-radius: 5px; border: 1px solid #0f2557; background: #fff; color: #0f2557; cursor: pointer; font-weight: 600; }
        .eb-archived-actions button.danger { border-color: #fca5a5; color: #ef4444; }
        .bulk-bar .bulk-count { font-weight: 700; margin-right: auto; }
        .bulk-bar button { border: 1px solid rgba(255,255,255,.45); background: transparent; color: #fff; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 5px; cursor: pointer; }
        .bulk-bar button:hover { background: rgba(255,255,255,.12); }
        .bulk-bar button.bulk-danger { background: #ef4444; border-color: #ef4444; }
        .bulk-bar button.bulk-danger:hover { background: #dc2626; }
        .bank-toolbar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; font-size: 12px; color: #444; }
        .bank-toolbar label { display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .bank-toolbar input { accent-color: #0f2557; }
        .bank-archived-tag { background: #eef0f4; color: #666; font-size: 10.5px; font-weight: 600; padding: 2px 8px; border-radius: 10px; }
        .q-num { font-size: 12.5px; font-weight: 600; color: #333; flex: 1; }
        .q-actions { display: flex; gap: 6px; }

        .btn-q-action {
            background: none; border: none; color: #aaa; font-size: 14px;
            cursor: pointer; padding: 2px 5px; border-radius: 3px;
            transition: color 0.15s, background 0.15s;
        }
        .btn-q-action:hover { color: #0f2557; background: #f0f4ff; }
        .btn-q-action.del:hover { color: #ef4444; background: #fee2e2; }

        .q-option {
            display: flex; align-items: center; gap: 8px;
            margin-bottom: 6px; font-size: 12.5px; color: #333;
        }

        .q-option input[type="radio"],
        .q-option input[type="checkbox"] { flex-shrink: 0; }

        .q-footer {
            display: flex; align-items: center; gap: 12px;
            margin-top: 10px; font-size: 11.5px; color: #888;
        }

        .q-type-label {
            font-size: 11px; color: #555; background: #e8f0fe;
            padding: 2px 10px; border-radius: 12px; font-weight: 600;
        }

        .q-blooms-badge {
            font-size: 11px; color: #0f2557; background: #dbeafe;
            padding: 2px 10px; border-radius: 12px; font-weight: 600;
        }

        .q-pts {
            margin-left: auto; display: flex; align-items: center; gap: 5px;
            font-size: 11.5px; color: #555;
        }

        .q-pts input {
            width: 40px; height: 24px; text-align: center;
            border: 1px solid #ccc; border-radius: 4px; font-size: 12px;
        }

        /* Add Section / Add Question buttons */
        .btn-add-section {
            background: #fff; border: 1.5px dashed #ccc; color: #888;
            font-size: 12.5px; padding: 8px 24px; border-radius: 6px;
            cursor: pointer; transition: border-color 0.15s, color 0.15s;
        }
        .btn-add-section:hover { border-color: #0f2557; color: #0f2557; }

        .btn-add-question {
            width: 100%; background: #fff; border: 1.5px dashed #ccc; color: #888;
            font-size: 12px; padding: 8px; border-radius: 6px; margin-top: 8px;
            cursor: pointer; transition: border-color 0.15s, color 0.15s;
        }
        .btn-add-question:hover { border-color: #0f2557; color: #0f2557; }

        /* ═══════════════════ GENERIC MODAL (New Exam) ═══════════════════ */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 999; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; }
        .modal { background: #fff; border-radius: 10px; padding: 24px 26px; width: 420px; max-width: 95vw; box-shadow: 0 8px 32px rgba(0,0,0,0.25); }
        /* Exam Preview: the real .docx (same file as the download) drawn as pages. */
        .pv-modal.pv-wide { width: 1180px; }
        .pv-modal { width: 920px; max-height: 92vh; display: flex; flex-direction: column; padding: 18px 20px; }
        .pv-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
        .pv-note { font-size: 12px; color: #777; margin-top: 3px; }
        .pv-switch { display: inline-flex; border: 1px solid #ddd; border-radius: 7px; overflow: hidden; }
        .pv-switch button { border: 0; background: #fff; padding: 7px 12px; font-size: 12.5px; cursor: pointer; color: #555; font-family: inherit; }
        .pv-switch button + button { border-left: 1px solid #ddd; }
        .pv-switch button.on { background: var(--navy, #1e2a5a); color: #fff; font-weight: 600; }
        .pv-body { overflow: auto; flex: 1; min-height: 240px; background: #e9ebf0; border-radius: 8px; padding: 16px; }
        .pv-body .docx-wrapper { background: transparent !important; padding: 0 !important; align-items: center; }
        .pv-body .docx-wrapper > section.docx { box-shadow: 0 2px 10px rgba(0,0,0,.18); margin: 0 auto 16px !important; }
        .pv-pdf { display: flex; flex-direction: column; align-items: center; gap: 16px; }
        .pv-pdf canvas { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.18); max-width: 100%; height: auto; }
        .pv-loading { text-align: center; padding: 60px 20px; color: #888; font-size: 13px; }
        .pv-loading .spin { width: 26px; height: 26px; border: 3px solid #cfd3dc; border-top-color: var(--navy, #1e2a5a); border-radius: 50%; margin: 0 auto 10px; animation: pv-spin .8s linear infinite; }
        @keyframes pv-spin { to { transform: rotate(360deg); } }
        .pv-plain { background: #fff; padding: 24px; border-radius: 6px; }
        .pv-warn { background: #fff7e6; border: 1px solid #f3d08a; color: #8a5a00; font-size: 12.5px; padding: 8px 12px; border-radius: 6px; margin-bottom: 10px; }
        .modal-title { font-size: 15px; font-weight: 700; color: #1a1a2e; margin-bottom: 16px; }
        .modal-row { display: flex; gap: 10px; }
        .modal-row .modal-field { flex: 1; }
        .modal-field { margin-bottom: 13px; }
        .modal-field label { display: block; font-size: 11.5px; font-weight: 700; color: #333; margin-bottom: 4px; }
        .modal-field select, .modal-field input {
            width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 5px;
            font-size: 12.5px; color: #333; outline: none;
        }
        .modal-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 18px; }
        .btn-cancel { background: #fff; border: 1px solid #ccc; color: #444; font-size: 12.5px; font-weight: 600; padding: 8px 18px; border-radius: 5px; cursor: pointer; }
        .btn-cancel:hover { background: #f5f5f5; }
        .btn-save { background: #0f2557; color: #fff; border: none; font-size: 12.5px; font-weight: 600; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-save:hover { background: #1a3a7a; }
        .btn-danger { background: #ef4444; color: #fff; border: none; font-size: 12.5px; font-weight: 600; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-danger:hover { background: #dc2626; }
        .modal-error { display: none; background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; font-size: 11.5px; padding: 9px 11px; border-radius: 5px; margin-bottom: 14px; line-height: 1.4; }
        .modal-warning { display: none; background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; font-size: 11.5px; padding: 9px 11px; border-radius: 5px; margin-bottom: 14px; line-height: 1.4; }
        .tos-view-value {
            width: 100%; padding: 8px 10px; border: 1px solid #e4e4e4; border-radius: 5px;
            font-size: 12.5px; color: #333; background: #f7f7f8;
        }

        /* ═══════════════════ QUESTION TYPE MODAL ═══════════════════ */
        .qtype-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.5); z-index: 999;
            align-items: center; justify-content: center;
        }
        .qtype-overlay.open { display: flex; }

        .qtype-modal {
            background: #fff; border-radius: 12px;
            padding: 22px 22px 16px; width: 340px; max-width: 96vw;
            box-shadow: 0 10px 40px rgba(0,0,0,0.25);
        }

        .qtype-title { font-size: 16px; font-weight: 700; color: #1a1a2e; margin-bottom: 14px; }

        .qtype-list {
            display: flex; flex-direction: column;
            border: 1px solid #e4e4e4; border-radius: 8px; overflow: hidden;
            margin-bottom: 18px;
        }

        .qtype-btn {
            display: block; width: 100%;
            border: none; border-bottom: 1px solid #eee;
            padding: 11px 14px; cursor: pointer; background: #fff;
            transition: background 0.15s, color 0.15s;
            text-align: left; font-size: 12.5px; font-weight: 600; color: #1a1a2e;
        }
        .qtype-list .qtype-btn:last-child { border-bottom: none; }

        .qtype-btn:hover { background: #f0f4ff; }
        .qtype-btn:first-child { background: #0f2557; color: #fff; }
        .qtype-btn:first-child:hover { background: #1a3a7a; }

        .btn-qtype-cancel {
            width: 100%; background: #fff; border: 1px solid #ccc; color: #444;
            font-size: 13px; font-weight: 600; padding: 10px; border-radius: 6px;
            cursor: pointer; transition: background 0.15s;
        }
        .btn-qtype-cancel:hover { background: #f5f5f5; }

        svg { display: inline-block; vertical-align: middle; }
        .eg-eyebrow { font-family: 'Plus Jakarta Sans', Arial, sans-serif; font-size: 12px; font-weight: 800; letter-spacing: 2px; color: #1b3d7a; text-transform: uppercase; }
        .eg-title { font-family: 'Plus Jakarta Sans', Arial, sans-serif; font-size: 28px; font-weight: 800; letter-spacing: -.4px; margin: 4px 0 6px; color: #14213d; }
        .eg-sub { font-size: 14px; color: #475467; }
        .eg-layout { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 24px; align-items: start; }
        .eg-ic { width: 19px; height: 19px; flex-shrink: 0; }
        .eg-nav.tabs { display: flex; flex-direction: column; gap: 4px; border: 0 !important; margin: 0 !important; padding: 0 !important; position: sticky; top: 0; background: none !important; }
        .eg-nav .tab-item { display: flex !important; align-items: center; gap: 12px; padding: 12px 14px !important; border: 1px solid transparent !important; border-radius: 12px !important;
            background: none !important; color: #344054 !important; cursor: pointer; margin: 0 !important; transition: background-color .18s ease, border-color .18s ease, box-shadow .18s ease; }
        .eg-nav .tab-item:hover { background: #fff !important; border-color: #e7eaf1 !important; }
        .eg-nav .tab-item.active { background: #fff !important; border-color: #e7eaf1 !important; color: #0f2557 !important; box-shadow: 0 4px 14px rgba(15, 37, 87, .07); }
        .eg-nav .tab-item > span { flex: 1; min-width: 0; }
        .eg-nav .tab-item strong { display: block; font-size: 14.5px; font-weight: 700; }
        .eg-nav .tab-item small { display: block; font-size: 12px; color: #667085; font-weight: 500; margin-top: 2px; }
        .eg-nav .tab-item em { font-style: normal; min-width: 24px; height: 22px; padding: 0 7px; border-radius: 11px; background: #eef2fa; color: #0f2557; font-size: 11.5px; font-weight: 800;
            display: inline-flex; align-items: center; justify-content: center; }
        .eg-nav .tab-item:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
        .eg-main .tab-content.active { animation: eg-in .25s ease-out; }
        @keyframes eg-in { from { opacity: 0; } to { opacity: 1; } }
        .eg-status { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; background: #fff; border: 1px solid #e7eaf1; border-radius: 16px; padding: 18px 22px; margin-bottom: 16px;
            box-shadow: 0 1px 2px rgba(15, 37, 87, .04), 0 6px 18px rgba(15, 37, 87, .05); }
        .eg-status-icon { width: 46px; height: 46px; border-radius: 12px; background: #eef2fa; color: #0f2557; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .eg-status-icon .eg-ic { width: 23px; height: 23px; }
        .eg-status-title { font-size: 17px; font-weight: 800; color: #14213d; }
        .eg-status-sub { font-size: 13px; color: #667085; margin-top: 2px; }
        .eg-facts { display: flex; flex-wrap: wrap; gap: 6px 22px; width: 100%; padding-top: 12px; border-top: 1px dashed #e7eaf1; font-size: 12.5px; color: #667085; }
        .eg-facts strong { color: #14213d; }
        /* The TOS gets the room it needs beside the menu: the settings stay narrow, the table takes the rest. */
        .eg-main .two-col { grid-template-columns: minmax(280px, 340px) minmax(0, 1fr); }
        #tos-result-panel { overflow-x: auto; }
        @media (max-width: 1280px) { .eg-main .two-col { grid-template-columns: 1fr; } }
        @media (max-width: 900px) { .eg-layout { grid-template-columns: 1fr; } .eg-nav.tabs { position: static; flex-direction: row; flex-wrap: wrap; } }
    </style>
</head>
<body>

    {{-- ════════════ SIDEBAR ════════════ --}}
    @include('partials.sidebar')

    {{-- ════════════ MAIN ════════════ --}}
    <div class="main">

        <div class="topnav">
            <div class="topnav-right" style="margin-left:auto;">
                @include('partials.topnav-user')
            </div>
        </div>

        <div class="content">

            <div class="page-header">
                <div>
                    <div class="eg-eyebrow">Teaching</div>
                    <div class="eg-title">Assessment Generator</div>
                    <div class="eg-sub">Build the Table of Specifications, write the exam and reuse questions from your item bank.</div>
                </div>
                <div class="page-header-right">
                    <button class="btn-item-bank" type="button" onclick="switchTab('item-bank')">Item Bank</button>
                    <button class="btn-new-exam" type="button" onclick="openNewExamModal()">+ New Exam</button>
                </div>
            </div>

            @php
                $egFinal = $exams->where('status', 'finalized')->count();
            @endphp
            <div class="eg-layout">
            {{-- Tabs --}}
            <nav class="eg-nav tabs" aria-label="Assessment tools">
                <div class="tab-item active" data-tab="tos" role="button" tabindex="0" onclick="switchTab('tos')">{!! \App\Support\SidebarMenu::icon('layout', 'eg-ic') !!}<span><strong>TOS Generator</strong><small>Table of Specifications</small></span></div>
                <div class="tab-item" data-tab="exam-builder" role="button" tabindex="0" onclick="switchTab('exam-builder')">{!! \App\Support\SidebarMenu::icon('pen', 'eg-ic') !!}<span><strong>Exam Builder</strong><small>Sections and questions</small></span><em>{{ $exams->count() }}</em></div>
                <div class="tab-item" data-tab="item-bank" role="button" tabindex="0" onclick="switchTab('item-bank')">{!! \App\Support\SidebarMenu::icon('archive', 'eg-ic') !!}<span><strong>Item Bank</strong><small>Reusable questions</small></span></div>
            </nav>

            <div class="eg-main">
                <div class="eg-status">
                    <span class="eg-status-icon">{!! \App\Support\SidebarMenu::icon('clipboard', 'eg-ic') !!}</span>
                    <div>
                        <div class="eg-status-title">{{ $exams->count() }} {{ \Illuminate\Support\Str::plural('exam', $exams->count()) }} in your list</div>
                        <div class="eg-status-sub">Generate a TOS first, then build the exam from it. Finalized exams can be downloaded with their answer key.</div>
                    </div>
                    <div class="eg-facts">
                        <span>Subjects this term: <strong>{{ $assignments->unique('course_id')->count() }}</strong></span>
                        <span>Exams: <strong>{{ $exams->count() }}</strong></span>
                        <span>Finalized: <strong>{{ $egFinal }}</strong></span>
                        <span>Drafts: <strong>{{ $exams->count() - $egFinal }}</strong></span>
                    </div>
                </div>

            {{-- TOS Generator Tab --}}
            <div class="tab-content active" id="tab-tos">
                <div class="two-col">

                    {{-- Left: Config + OBE --}}
                    <div>
                        <div class="panel">
                            <div class="panel-title">TOS Configuration</div>

                            <div class="form-group">
                                <label>Subject</label>
                                <select id="tos-subject" onchange="onTosSubjectChange()">
                                    <option value="" disabled selected>Select subject</option>
                                    @foreach($assignments as $a)
                                        <option value="{{ $a->id }}">{{ $a->course->code }} — {{ $a->course->title }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Examination Type</label>
                                <select id="tos-period" onchange="updateSharedTosNotice()">
                                    <option value="" disabled selected>Select type</option>
                                    <option value="Prelim">Prelim Examination</option>
                                    <option value="Midterm">Midterm Examination</option>
                                    <option value="Final">Final Examination</option>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Total Items</label>
                                    <input type="number" id="tos-total-items" min="1" step="1" inputmode="numeric">
                                </div>
                                <div class="form-group">
                                    <label>Exam Duration (mins)</label>
                                    <input type="number" id="tos-duration" min="1" step="1" inputmode="numeric">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="tos-test-count">Number of Tests</label>
                                <input type="number" id="tos-test-count" min="1" max="{{ \App\Support\TestParts::MAX }}" step="1" value="1" oninput="setTosTestCount(this.value)">
                            </div>

                            <button class="btn-generate" type="button" onclick="generateTOS()">Generate TOS</button>
                            <div class="shared-tos-note" id="shared-tos-note" role="status" hidden></div>
                        </div>

                        <div class="obe-section">
                            <div class="obe-header">
                                <span class="obe-title">OBE Data</span>
                            </div>
                            <div class="obe-field-label">Total Hours (from OBE)</div>
                            <div class="obe-value-row">
                                <div class="obe-value-box" id="tos-total-hours">—</div>
                                <span class="obe-auto-label">Auto-synced</span>
                            </div>
                            <p class="obe-hint">This value is automatically fetched from your OBTL topics & hours and cannot be manually edited.</p>
                        </div>
                    </div>

                    {{-- Right: Generated TOS Table --}}
                    <div class="panel" id="tos-result-panel">
                        <div class="tos-panel-title">Generated Table of Specifications</div>
                        <div class="tos-empty" id="tos-empty">
                            <div class="empty-icon">📋</div>
                            No TOS generated yet.<br>Fill in the configuration and click <strong>Generate TOS</strong>.
                        </div>
                    </div>

                </div>
            </div>

            {{-- Exam Builder Tab --}}
            <div class="tab-content" id="tab-exam-builder">

                @if($sharedExams->isNotEmpty())
                    <div class="shared-exams">
                        <div class="shared-exams-title">👥 From your co-instructors <span>Same course, this term. Their TOS also lists you as an instructor, so you don't need to make your own.</span></div>
                        @foreach($sharedExams as $sx)
                            <div class="shared-exam">
                                <div class="shared-exam-info">
                                    <strong>{{ $sx->programAssignment->course->code }} — {{ $sx->title }}</strong>
                                    <small>{{ $sx->grading_period }} · by {{ $sx->faculty->name ?? 'a co-instructor' }} · {{ $sx->isFinalized() ? 'Finalized' : 'Draft' }}</small>
                                </div>
                                <button type="button" class="btn-shared-tos" onclick="openSharedTos({{ $sx->id }})">📋 View TOS</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Top form bar --}}
                <div class="eb-form-bar">
                    <div class="eb-form-group">
                        <label>Exam</label>
                        <select id="eb-exam-select" onchange="onExamSelectChange()">
                            <option value="" selected>Select exam...</option>
                            @foreach($exams as $ex)
                                <option value="{{ $ex->id }}">{{ $ex->programAssignment->course->code }} — {{ $ex->title }} ({{ $ex->grading_period }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="eb-form-group">
                        <label>Title</label>
                        <input type="text" id="eb-title-input" placeholder="e.g. Midterm Examination" disabled>
                    </div>
                    <div class="eb-form-group">
                        <label>Subject</label>
                        <div class="eb-readonly" id="eb-subject-label">—</div>
                    </div>
                    <div class="eb-form-group">
                        <label>Exam Type</label>
                        <div class="eb-readonly" id="eb-type-label">—</div>
                    </div>
                    <div class="eb-form-group">
                        <label>Numbering</label>
                        <label class="eb-check" title="Off: numbers run on across the tests (Test II continues after Test I). On: each test starts again at 1.">
                            <input type="checkbox" id="eb-restart-numbering" disabled onchange="setRestartNumbering(this.checked)">
                            Start each test at number 1
                        </label>
                    </div>
                    <div class="eb-btn-group">
                        <button class="btn-eb-save" onclick="saveExam()" id="btn-save-exam" disabled>💾 Save</button>
                        <button class="btn-eb-preview" onclick="previewExam()" id="btn-preview-exam" disabled>👁 Preview</button>
                        <button class="btn-eb-preview" onclick="openDownloadOptions('settings')" id="btn-print-settings" disabled>🖨 Print Settings</button>
                        <button class="btn-eb-preview" onclick="openExamTos()" id="btn-view-tos" disabled>📋 TOS</button>
                        <button class="btn-eb-preview" onclick="finalizeExam()" id="btn-finalize-exam" disabled>🔒 Finalize</button>
                        <a class="btn-eb-preview" href="#" id="btn-download-exam" onclick="openDownloadOptions('exam'); return false;" disabled style="display:none;pointer-events:none;opacity:0.5;">⬇ Download</a>
                        <a class="btn-eb-preview" href="#" id="btn-download-answer-key" onclick="openDownloadOptions('answer-key'); return false;" disabled style="display:none;pointer-events:none;opacity:0.5;">🔑 Answer Key</a>
                        <button class="btn-eb-preview" onclick="openDeleteExamModal()" id="btn-delete-exam" disabled style="color:#ef4444;border-color:#fca5a5;">🗑 Delete</button>
                    </div>
                </div>

                {{-- Live TOS progress: actual items added vs. the TOS Generator target --}}
                <div id="eb-tos-progress"></div>

                {{-- Sections list + Add Section --}}
                <div class="eb-sections-bar" id="eb-sections-bar">
                    <span class="eb-sections-label">Sections</span>
                    <div id="eb-section-links"></div>
                </div>

                {{-- Sections content --}}
                <div class="bulk-bar" id="eb-bulk-bar" role="region" aria-label="Selected questions">
                    <span class="bulk-count" id="eb-bulk-count">0 selected</span>
                    <button type="button" id="eb-select-toggle" onclick="toggleSelectAllQuestions()">Select all</button>
                    <button type="button" onclick="archiveSelectedQuestions()">📦 Archive selected</button>
                    <button type="button" class="bulk-danger" onclick="deleteSelectedQuestions()">🗑 Delete selected</button>
                </div>
                <div id="eb-sections-content"></div>
                <div id="eb-archived"></div>
                <div class="tab-empty" id="eb-no-exam-notice">
                    <div class="empty-icon">📝</div>
                    Select an exam above, or use <strong>+ New Exam</strong> to start one.
                </div>

                {{-- Add Section button --}}
                <div style="text-align:center;margin-top:10px;">
                    <button class="btn-add-section" onclick="addSection()" id="btn-add-section" disabled>+ Add Section</button>
                </div>

            </div>

            {{-- Item Bank Tab --}}
            <div class="tab-content" id="tab-item-bank">
                <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;">
                    <div class="form-group" style="max-width:360px;">
                        <label>Filter by Subject</label>
                        <select id="bank-course-select" onchange="loadItemBank()">
                            <option value="" disabled selected>Select subject</option>
                            @foreach($assignments->unique('course_id') as $a)
                                <option value="{{ $a->course_id }}">{{ $a->course->code }} — {{ $a->course->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="max-width:260px;">
                        <label>Filter by Topic</label>
                        <select id="bank-topic-select" onchange="renderBankItems()" disabled>
                            <option value="">All Topics</option>
                        </select>
                    </div>
                    <div class="form-group" style="max-width:220px;">
                        <label>Filter by Cognitive Level</label>
                        <select id="bank-bloom-select" onchange="renderBankItems()" disabled>
                            <option value="">All Levels</option>
                            @foreach(\App\Support\BloomLevels::LEVELS as $level)
                                <option value="{{ $level }}">{{ $level }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="bank-toolbar" id="bank-toolbar" style="display:none;">
                    <label><input type="checkbox" id="bank-select-all" onchange="selectAllBankItems(this.checked)"> Select all shown</label>
                    <span id="bank-selected-count" style="color:#888;">0 selected</span>
                    <button type="button" class="tos-action-btn" id="bank-archive-btn" onclick="archiveSelectedBankItems()" disabled>📦 Archive selected</button>
                    <label style="margin-left:auto;"><input type="checkbox" id="bank-show-archived" onchange="loadItemBank()"> Show archived</label>
                </div>
                <div id="bank-items-container">
                    <div class="tab-empty">
                        <div class="empty-icon">🗃️</div>
                        Select a subject above to see its reusable items.
                    </div>
                </div>
            </div>
            </div>{{-- .eg-main --}}
            </div>{{-- .eg-layout --}}

        </div>
    </div>

    {{-- ════════════ NEW EXAM MODAL ════════════ --}}
    <div class="modal-overlay" id="new-exam-overlay">
        <div class="modal">
            <div class="modal-title">New Exam</div>
            <div class="modal-error" id="new-exam-error"></div>
            <div class="modal-warning" id="new-exam-tos-warning">⚠ No TOS generated yet for this subject and grading period. Go to the <strong>TOS Generator</strong> tab and generate it first — the exam is built from it.</div>
            <div class="modal-field">
                <label>Subject <span style="color:#ef4444">*</span></label>
                <select id="ne-subject" onchange="checkTosRequirement()">
                    <option value="" disabled selected>Select subject</option>
                    @foreach($assignments as $a)
                        <option value="{{ $a->id }}">{{ $a->course->code }} — {{ $a->course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-row">
                <div class="modal-field">
                    <label>Grading Period <span style="color:#ef4444">*</span></label>
                    <select id="ne-period" onchange="checkTosRequirement()">
                        <option value="Prelim">Prelim</option>
                        <option value="Midterm">Midterm</option>
                        <option value="Final">Final</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Duration (mins)</label>
                    <input type="number" id="ne-duration" min="1" step="1" inputmode="numeric" placeholder="e.g. 120">
                </div>
            </div>
            <div class="modal-field">
                <label>Title <span style="color:#ef4444">*</span></label>
                <input type="text" id="ne-title" placeholder="e.g. Midterm Examination" required>
            </div>
            <div class="modal-field">
                <label>Target Items <span style="font-size:10px;color:#999;">(optional — leave blank to use the TOS total)</span></label>
                <input type="number" id="ne-target-items" min="1" step="1" inputmode="numeric" placeholder="e.g. 50">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeNewExamModal()">Cancel</button>
                <button type="button" class="btn-save" id="ne-create-btn" onclick="createExam()">Create</button>
            </div>
        </div>
    </div>

    {{-- ════════════ START EXAM FROM TOS — VIEW-ONLY CONFIRM MODAL ════════════ --}}
    <div class="modal-overlay" id="start-exam-view-overlay">
        <div class="modal">
            <div class="modal-title">Start Exam from TOS</div>
            <div class="modal-error" id="start-exam-error"></div>
            <div class="modal-field">
                <label>Subject</label>
                <div class="tos-view-value" id="sev-subject">—</div>
            </div>
            <div class="modal-row">
                <div class="modal-field">
                    <label>Grading Period</label>
                    <div class="tos-view-value" id="sev-period">—</div>
                </div>
                <div class="modal-field">
                    <label>Duration (mins)</label>
                    <div class="tos-view-value" id="sev-duration">—</div>
                </div>
            </div>
            <div class="modal-field">
                <label>Title</label>
                <div class="tos-view-value" id="sev-title">—</div>
            </div>
            <div class="modal-field">
                <label>Target Items</label>
                <div class="tos-view-value" id="sev-target-items">—</div>
            </div>
            <div class="modal-field">
                <label>Exam Parts</label>
                <div class="tos-view-value" id="sev-parts">—</div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeStartExamView()">Cancel</button>
                <button type="button" class="btn-save" onclick="confirmStartExamFromTOS()">Start Exam →</button>
            </div>
        </div>
    </div>

    {{-- A new TOS that no longer matches the draft for the same subject + grading period --}}
    <div class="modal-overlay" id="draft-conflict-overlay">
        <div class="modal" style="width:480px;">
            <div class="modal-title">You already have a draft</div>
            <div style="font-size:12.5px;color:#444;line-height:1.55;">
                <strong id="draft-conflict-title"></strong> is still a draft for this subject and grading period, and it doesn't match your new TOS.
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:14px 0;font-size:12px;">
                <div style="border:1px solid #e0e0e0;border-radius:6px;padding:10px 12px;">
                    <div style="font-weight:700;color:#1a1a2e;margin-bottom:4px;">Your draft</div>
                    <div id="draft-conflict-old" style="color:#555;line-height:1.5;"></div>
                </div>
                <div style="border:1px solid #e0e0e0;border-radius:6px;padding:10px 12px;">
                    <div style="font-weight:700;color:#1a1a2e;margin-bottom:4px;">Your new TOS</div>
                    <div id="draft-conflict-new" style="color:#555;line-height:1.5;"></div>
                </div>
            </div>
            <div id="draft-conflict-warning" style="font-size:11.5px;color:#b91c1c;line-height:1.5;"></div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDraftConflict()">Cancel</button>
                <button type="button" class="btn-danger" onclick="chooseDraftConflict('replace')">Delete Draft &amp; Start New</button>
                <button type="button" class="btn-save" onclick="chooseDraftConflict('continue')">Continue Draft</button>
            </div>
        </div>
    </div>

    {{-- ════════════ AI GENERATE QUESTIONS MODAL ════════════ --}}
    <div class="modal-overlay" id="ai-gen-overlay">
        <div class="modal">
            <div class="modal-title">🤖 Generate Questions with AI</div>
            <div class="modal-field">
                <label>Topic <span style="color:#ef4444">*</span></label>
                <select id="ai-gen-topic" onchange="onAiGenTopicChange()">
                    <option value="" disabled selected>Select topic</option>
                </select>
            </div>
            <div id="ai-gen-remaining" style="display:none;font-size:11.5px;padding:8px 10px;border-radius:6px;margin-bottom:12px;"></div>
            <div id="ai-gen-no-content-warning" style="display:none;background:#fff7ed;border:1px solid #fdba74;color:#9a3412;font-size:11.5px;padding:8px 10px;border-radius:6px;margin-bottom:12px;">
                ⚠️ This topic has no uploaded module yet — the AI has nothing to base questions on. Upload one first under Course Coordination → Topics & Hours.
            </div>
            <div class="modal-row">
                <div class="modal-field">
                    <label>Question Type <span style="color:#ef4444">*</span></label>
                    <select id="ai-gen-type">
                        @foreach(\App\Services\QuestionGeneratorService::SUPPORTED_TYPES as $typeKey)
                            <option value="{{ $typeKey }}">{{ \App\Support\BloomLevels::TYPES[$typeKey]['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-field">
                    <label>How many items?</label>
                    <input type="number" id="ai-gen-count" min="1" max="10" step="1" inputmode="numeric" value="1">
                </div>
            </div>
            <div style="font-size:10.5px;color:#888;margin:-4px 0 10px;">
                Bloom's Taxonomy level is set automatically, based on where these questions fall in this topic's TOS.
            </div>
            <div id="ai-gen-error" style="display:none;color:#ef4444;font-size:11.5px;margin-bottom:10px;"></div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeAiGenModal()">Cancel</button>
                <button type="button" class="btn-save" id="ai-gen-submit" onclick="submitAiGen()">Generate</button>
            </div>
        </div>
    </div>

    {{-- ════════════ SAVE RESULT MODAL ════════════ --}}
    <div class="modal-overlay" id="save-result-overlay">
        <div class="modal" style="width:360px;">
            <div class="modal-title" id="save-result-title">Exam saved</div>
            <div id="save-result-message" style="font-size:12.5px;color:#444;margin-bottom:18px;white-space:pre-line;"></div>
            <div class="modal-actions">
                <button type="button" class="btn-save" onclick="closeSaveResult()">OK</button>
            </div>
        </div>
    </div>

    {{-- ════════════ DOWNLOAD OPTIONS MODAL ════════════ --}}
    <div class="modal-overlay" id="download-options-overlay">
        <div class="modal" style="width:440px;">
            <div class="modal-title" id="download-options-title">Download Options</div>
            <div style="font-size:12px;color:#666;margin-bottom:14px;" id="download-options-sub">The file comes with the CBMA header and footer. Your choice is saved for this exam, so the exam and its answer key match.</div>
            <div class="modal-row">
                <div class="modal-field">
                    <label for="dl-font">Font style</label>
                    <select id="dl-font" onchange="updateDownloadPreview()">
                        @foreach(\App\Support\ExamPrintOptions::FONTS as $font)
                            <option value="{{ $font }}" style="font-family:'{{ $font }}'">{{ $font }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-field">
                    <label for="dl-size">Font size</label>
                    <select id="dl-size" onchange="updateDownloadPreview()">
                        @foreach(\App\Support\ExamPrintOptions::SIZES as $size)
                            <option value="{{ $size }}">{{ $size }} pt</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-field">
                <label for="dl-paper">Paper size</label>
                <select id="dl-paper">
                    @foreach(\App\Support\ExamPrintOptions::PAPERS as $key => $paper)
                        <option value="{{ $key }}">{{ $paper['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-field" id="dl-layout-field">
                <label for="dl-layout">Layout</label>
                <select id="dl-layout" onchange="updateDownloadPreview()">
                    @foreach(\App\Support\ExamPrintOptions::LAYOUTS as $key => $layout)
                        <option value="{{ $key }}" data-hint="{{ $layout['hint'] }}">{{ $layout['label'] }}</option>
                    @endforeach
                </select>
                <div id="dl-layout-hint" style="font-size:11px;color:#888;margin-top:4px;"></div>
            </div>
            <div style="background:#f7f8fb;border:1px dashed #cfd5e3;border-radius:8px;padding:12px 14px;margin-bottom:14px;">
                <div style="font-size:10.5px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;">Preview</div>
                <div id="dl-preview" style="color:#222;line-height:1.35;">
                    <div style="font-weight:700;">TEST I – MULTIPLE CHOICE</div>
                    <div style="font-style:italic;">Directions: Choose the letter of the best answer.</div>
                    <div style="margin-top:4px;">1. Which of the following is an asset? (1 pt)</div>
                    <div style="padding-left:20px;">a. Cash</div>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDownloadOptions()">Cancel</button>
                <button type="button" class="btn-save" id="download-options-submit" onclick="confirmDownload()">⬇ Download</button>
            </div>
        </div>
    </div>

    {{-- ════════════ FINALIZE CONFIRM MODAL ════════════ --}}
    <div class="modal-overlay" id="exam-tos-overlay">
        <div class="modal pv-modal pv-wide">
            <div class="pv-head">
                <div>
                    <div class="modal-title" style="margin:0;">Table of Specifications</div>
                    <div class="pv-note" id="exam-tos-note">Shown exactly as it downloads, with the header and footer from System CMS → Document Layouts.</div>
                </div>
            </div>
            <div class="modal-error" id="exam-tos-issues" style="white-space:pre-line;"></div>
            <div id="exam-tos-table" class="pv-body"></div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeExamTos()">Close</button>
                <a class="btn-save" id="exam-tos-download" href="#" style="display:none;text-decoration:none;">⬇ Download TOS</a>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="finalize-confirm-overlay">
        <div class="modal" style="width:420px;">
            <div class="modal-title">Finalize this exam?</div>
            <div style="font-size:12.5px;color:#444;margin-bottom:18px;">
                This marks the exam as finalized for printing/export. You can still edit it afterward if needed.
            </div>
            <div class="modal-error" id="finalize-error" style="white-space:pre-line;"></div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeFinalizeConfirm()">Cancel</button>
                <button type="button" class="btn-save" id="finalize-confirm-btn" onclick="confirmFinalize()">Finalize</button>
            </div>
        </div>
    </div>

    {{-- ════════════ DELETE SECTION CONFIRM MODAL ════════════ --}}
    <div class="modal-overlay" id="delete-section-overlay">
        <div class="modal" style="width:380px;">
            <div class="modal-title">Delete Section</div>
            <div style="font-size:12.5px;color:#444;margin-bottom:18px;">
                Delete <strong id="delete-section-title"></strong>? Its questions will be removed too. This only takes effect once you Save.
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDeleteSectionModal()">Cancel</button>
                <button type="button" class="btn-danger" onclick="confirmDeleteSection()">Delete Section</button>
            </div>
        </div>
    </div>

    {{-- ════════════ DELETE EXAM MODAL ════════════ --}}
    <div class="modal-overlay" id="delete-exam-overlay">
        <div class="modal" style="width:400px;">
            <div class="modal-title">Delete Exam</div>
            <div style="font-size:12.5px;color:#444;margin-bottom:18px;">
                Delete <strong id="delete-exam-title"></strong> and all its sections/questions? Its questions are also removed from your Item Bank. This cannot be undone.
            </div>
            <div id="delete-exam-finalized-note" style="display:none;font-size:12.5px;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:8px 10px;margin:-8px 0 16px;">
                This exam is already finalized. Download a copy first if you still need it.
            </div>
            <div class="modal-error" id="delete-exam-error"></div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDeleteExamModal()">Cancel</button>
                <button type="button" class="btn-danger" onclick="confirmDeleteExam()">Delete Exam</button>
            </div>
        </div>
    </div>

    {{-- ════════════ ITEM BANK: ADD TO EXAM MODAL ════════════ --}}
    <div class="modal-overlay" id="bank-add-overlay">
        <div class="modal" style="width:460px;">
            <div class="modal-title">Add Question to Exam</div>
            <div style="font-size:12.5px;color:#444;background:#f7f8fb;border:1px solid #e4e6ee;border-radius:6px;padding:10px 12px;margin-bottom:14px;line-height:1.5;" id="bank-add-question"></div>
            <div class="modal-field">
                <label>Add to section</label>
                <select id="bank-add-section"></select>
            </div>
            <div class="modal-error" id="bank-add-error"></div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeBankAddModal()">Cancel</button>
                <button type="button" class="btn-save" id="bank-add-confirm" onclick="confirmBankAdd()">Add Question</button>
            </div>
        </div>
    </div>

    {{-- ════════════ EXAM PREVIEW MODAL ════════════ --}}
    <div class="modal-overlay" id="preview-overlay">
        <div class="modal pv-modal">
            <div class="pv-head">
                <div>
                    <div class="modal-title" style="margin:0;">Exam Preview</div>
                    <div class="pv-note">Shown exactly as it downloads, with the header and footer from System CMS → Document Layouts.</div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
                    <div class="pv-switch" role="tablist" aria-label="Document">
                        <button type="button" role="tab" id="pv-kind-exam" class="on" aria-selected="true" onclick="previewExam('exam')">📄 Exam</button>
                        <button type="button" role="tab" id="pv-kind-answer-key" aria-selected="false" onclick="previewExam('answer-key')">🔑 Answer Key</button>
                    </div>
                    <button type="button" class="btn-cancel" onclick="openPrintPreview(previewKind)" title="Open this preview as a full page">⤢ Full page</button>
                    <button type="button" class="btn-cancel" onclick="closePreview()">Close</button>
                </div>
            </div>
            <div id="preview-body" class="pv-body"></div>
        </div>
    </div>

    {{-- ════════════ QUESTION TYPE MODAL ════════════ --}}
    <div class="qtype-overlay" id="qtype-overlay">
        <div class="qtype-modal">
            <div class="qtype-title" id="qtype-title">Choose Question Type</div>
            <div class="qtype-list">
                @foreach(\App\Support\BloomLevels::TYPES as $typeKey => $t)
                    <button class="qtype-btn" onclick="addQuestion('{{ $typeKey }}')">{{ $t['label'] }}</button>
                @endforeach
            </div>
            <button class="btn-qtype-cancel" onclick="closeQTypeModal()">Cancel</button>
        </div>
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const QUESTION_TYPES = @json(\App\Support\BloomLevels::TYPES);
        const EXAM_PRINT_DEFAULTS = @json(\App\Support\ExamPrintOptions::defaults());
        const TOPICS_BY_ASSIGNMENT = @json($topicsByAssignment);
        const TOS_BY_ASSIGNMENT = @json($tosByAssignment);
        const ASSIGNMENTS = @json($assignments->map(fn($a) => ['id' => $a->id, 'label' => $a->course->code . ' — ' . $a->course->title]));

        let currentExam = null;
        let tosTargetCache = null;
        let qtypeTarget = { secId: null, qi: null };
        // TOS breakdown for the currently-loaded exam's target_items (per-topic, per-Bloom's-
        // level counts) — fetched once per loadExam(), used to resolve each question's
        // displayed Bloom's Level from its position (see assignDisplayBloomLevels()).
        let examTosTargetCache = null;

        // ── fetch helper ──
        async function api(url, opts) {
            opts = opts || {};
            opts.headers = Object.assign({ 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, opts.headers || {});
            if (opts.body) {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(opts.body);
            }
            const res = await fetch(url, opts);
            if (!res.ok) {
                const err = await res.json().catch(function () { return {}; });
                var error = new Error(err.message || ('Request failed (' + res.status + ')'));
                error.data = err;
                throw error;
            }
            return res.status === 204 ? null : res.json();
        }

        function escapeHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }
        function escapeAttr(s) { return escapeHtml(s).replace(/"/g, '&quot;'); }

        // ── Tab switching ──
        document.querySelectorAll('.eg-nav .tab-item').forEach(function (tab) {
            tab.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tab.click(); } });
        });
        function switchTab(tabName) {
            document.querySelectorAll('.tab-item').forEach(function(t) {
                t.classList.toggle('active', t.dataset.tab === tabName);
            });
            document.querySelectorAll('.tab-content').forEach(function(c) {
                c.classList.remove('active');
            });
            var target = document.getElementById('tab-' + tabName);
            if (target) target.classList.add('active');
        }

        // ══════════════════════════════
        // TOS GENERATOR
        // ══════════════════════════════
        function onTosSubjectChange() { updateSharedTosNotice(); /* topics are fetched fresh on Generate */ }

        // Co-instructors' exams (same course, this term). Picking that subject and exam
        // type here points to the TOS they already made, so it isn't made twice.
        var SHARED_TOS = @json($sharedExamsData);
        var ASSIGNMENT_COURSE = @json($assignments->pluck('course_id', 'id'));
        function updateSharedTosNotice() {
            var note = document.getElementById('shared-tos-note');
            var course = ASSIGNMENT_COURSE[document.getElementById('tos-subject').value];
            var period = document.getElementById('tos-period').value;
            var found = SHARED_TOS.filter(function (e) { return e.course_id === course && (!period || e.period === period); });
            if (!course || !found.length) { note.hidden = true; note.innerHTML = ''; return; }
            note.innerHTML = found.map(function (e) {
                return '<div class="shared-tos-row"><span>👥 <strong>' + escapeHtml(e.by) + '</strong> already made the ' + escapeHtml(e.period) + ' exam for this subject'
                    + (e.finalized ? '' : ' (still a draft)') + '. You can use their TOS instead of making another one.</span>'
                    + '<button type="button" class="btn-shared-tos" onclick="openSharedTos(' + e.id + ')">📋 View TOS</button></div>';
            }).join('');
            note.hidden = false;
        }

        var TOS_BLOOM_LEVELS = ['Remembering', 'Understanding', 'Applying', 'Analyzing', 'Evaluating', 'Creating'];
        // How many tests the exam starts with. The instructor chooses their question types
        // in the Exam Builder. Waits for a valid number, so clearing the field to retype
        // doesn't change anything.
        var TOS_MAX_TESTS = {{ \App\Support\TestParts::MAX }};
        var tosTestCount = 1;
        var tosPartsStale = false;

        // A whole number from min to max ("3"), or null for anything else ("2.5", "1e2", "-1", "").
        // parseInt would quietly turn "2.5" into 2, so every count goes through this instead.
        function wholeNumber(value, min, max) {
            var text = String(value == null ? '' : value).trim();
            if (!/^\d+$/.test(text)) return null;
            var n = parseInt(text, 10);
            if (n < (min == null ? 1 : min) || (max != null && n > max)) return null;
            return n;
        }
        function wholeNumberMessage(label, min, max) {
            return label + ' must be a whole number' + (max != null ? ' from ' + min + ' to ' + max : ' (' + min + ' or more)') + ', with no decimals.';
        }

        function setTosTestCount(value) {
            var count = Number(value);
            if (!Number.isInteger(count) || count < 1 || count > TOS_MAX_TESTS || count === tosTestCount) return;
            tosTestCount = count;
            if (tosTargetCache && tosTargetCache.result && tosTargetCache.result.topics && tosTargetCache.result.topics.length) {
                tosPartsStale = count !== tosTargetCache.testCount;
                renderTosResult();
            }
        }

        var TOS_CELL_STYLE = 'padding:6px 4px;border:1px solid #e0e0e0;text-align:center;vertical-align:top;font-size:10.5px;line-height:1.4;';

        async function generateTOS() {
            var assignmentId = document.getElementById('tos-subject').value;
            var period       = document.getElementById('tos-period').value;
            var totalItemsRaw = document.getElementById('tos-total-items').value;
            var totalItems   = wholeNumber(totalItemsRaw, 1);
            var durationRaw  = document.getElementById('tos-duration').value;
            var testCount    = document.getElementById('tos-test-count');
            var panel        = document.getElementById('tos-result-panel');
            var showTosError = function (message) {
                panel.innerHTML =
                    '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                    '<div class="tos-empty" style="color:#ef4444;"><div class="empty-icon">⚠️</div>' + escapeHtml(message) + '</div>';
            };

            if (String(totalItemsRaw).trim() !== '' && totalItems === null) {
                showTosError(wholeNumberMessage('Total Items', 1));
                return;
            }
            if (String(durationRaw).trim() !== '' && wholeNumber(durationRaw, 1) === null) {
                showTosError(wholeNumberMessage('Exam Duration (mins)', 1));
                return;
            }

            if (wholeNumber(testCount.value, 1, Number(testCount.max)) === null) {
                panel.innerHTML =
                    '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                    '<div class="tos-empty" style="color:#ef4444;"><div class="empty-icon">⚠️</div>Number of Tests must be a whole number from 1 to ' + testCount.max + '.</div>';
                return;
            }

            if (!assignmentId || !period || !totalItems) {
                panel.innerHTML =
                    '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                    '<div class="tos-empty" style="color:#ef4444;"><div class="empty-icon">⚠️</div>Please fill in all fields before generating the TOS.</div>';
                return;
            }

            var result;
            try {
                result = await api('/faculty/exam-generator/tos-target', {
                    method: 'POST',
                    body: { program_assignment_id: assignmentId, grading_period: period, total_items: totalItems, test_count: tosTestCount }
                });
            } catch (e) {
                panel.innerHTML =
                    '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                    '<div class="tos-empty" style="color:#ef4444;"><div class="empty-icon">⚠️</div>' + escapeHtml(e.message) + '</div>';
                return;
            }

            tosTargetCache = { assignmentId: assignmentId, period: period, totalItems: totalItems, testCount: tosTestCount, result: result };
            tosPartsStale = false;
            document.getElementById('tos-total-hours').textContent = result.total_hours + ' hrs';

            if (!result.topics || result.topics.length === 0) {
                panel.innerHTML =
                    '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                    '<div class="tos-empty"><div class="empty-icon">⚠️</div>No OBTL topics have been added yet for this subject\'s ' + period + ' period. Ask your Program Head to add them under Course Oversight → Topics & Hours.</div>';
                return;
            }

            renderTosResult();
        }

        // Topics, hours, % and items. With withLevels, the Bloom's level columns the exam
        // filled in as well (see Exam::finalTos()).
        function tosTableHtml(tos, withLevels) {
            var totalsByLevel = {};
            TOS_BLOOM_LEVELS.forEach(function(l) { totalsByLevel[l] = 0; });
            var box = 'padding:8px;border:1px solid #e0e0e0;';
            var center = box + 'text-align:center;';

            var rows = tos.topics.map(function(t) {
                var levelCells = !withLevels ? '' : TOS_BLOOM_LEVELS.map(function(l) {
                    var cell = t.levels[l];
                    totalsByLevel[l] += cell.count;
                    return '<td style="' + TOS_CELL_STYLE + '">' + (cell.count ? '<div>' + escapeHtml(cell.range) + '</div><div>(' + cell.count + ')</div>' : '') + '</td>';
                }).join('');

                return '<tr>' +
                    '<td style="' + box + '">' + escapeHtml(t.topic) + '</td>' +
                    levelCells +
                    '<td style="' + center + '">' + t.hours + '</td>' +
                    '<td style="' + center + '">' + t.weight_percent + '%</td>' +
                    '<td style="' + center + 'font-weight:700;">' + t.target_items + '</td>' +
                '</tr>';
            }).join('');

            var levelHeaders = !withLevels ? '' : TOS_BLOOM_LEVELS.map(function(l) {
                return '<th style="' + box + 'font-size:10.5px;">' + l + '</th>';
            }).join('');
            var levelTotals = !withLevels ? '' : TOS_BLOOM_LEVELS.map(function(l) {
                return '<td style="' + center + '">' + totalsByLevel[l] + '</td>';
            }).join('');

            return '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:11.5px;">' +
                '<thead><tr style="background:#f5f5f5;">' +
                '<th style="' + box + 'text-align:left;">Topics</th>' +
                levelHeaders +
                '<th style="' + box + '">No. of<br>Hours</th>' +
                '<th style="' + box + '">%</th>' +
                '<th style="' + box + '">No. of<br>Items</th>' +
                '</tr></thead><tbody>' + rows + '</tbody>' +
                '<tfoot><tr style="background:#f5f5f5;font-weight:700;">' +
                '<td style="' + box + '">TOTAL</td>' +
                levelTotals +
                '<td style="' + center + '">' + tos.total_hours + '</td>' +
                '<td style="' + center + '">100%</td>' +
                '<td style="' + center + '">' + tos.total_items + '</td>' +
                '</tr></tfoot></table></div>';
        }

        function renderTosResult() {
            document.getElementById('tos-result-panel').innerHTML =
                '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                (tosPartsStale ? '<div class="tos-stale">The number of tests changed. Click <strong>Generate TOS</strong> again to apply it before starting the exam.</div>' : '') +
                tosTableHtml(tosTargetCache.result, false) +
                '<div style="font-size:11px;color:#666;margin-top:8px;">The Bloom\'s levels are added from your exam. You can download the complete TOS from the Exam Builder when the exam is done.</div>' +
                '<div style="margin-top:14px;display:flex;gap:8px;justify-content:flex-end;">' +
                '<button class="tos-action-btn" type="button" onclick="startExamFromTOS()"' + (tosPartsStale ? ' disabled' : '') + '>Start Exam from this TOS →</button>' +
                '</div>';
        }

        // Faculty already filled in Subject/Period/Duration/Target Items back in the TOS
        // Configuration panel — re-asking for them here (and losing Duration, which this
        // modal never pre-filled) was the reported bug. This is now a view-only recap of
        // what was already entered, with a single confirm action.
        var startExamViewData = null;

        function startExamFromTOS() {
            if (!tosTargetCache || tosPartsStale) return;
            var a = ASSIGNMENTS.find(function(x) { return String(x.id) === String(tosTargetCache.assignmentId); });
            var duration = document.getElementById('tos-duration').value || null;
            var targetItems = tosTargetCache.result.total_items;
            var title = tosTargetCache.period + ' Examination' + (a ? ' — ' + a.label : '');

            startExamViewData = {
                program_assignment_id: tosTargetCache.assignmentId,
                grading_period: tosTargetCache.period,
                title: title,
                duration_minutes: duration,
                target_items: targetItems
            };

            document.getElementById('sev-subject').textContent = a ? a.label : '—';
            document.getElementById('sev-period').textContent = tosTargetCache.period;
            document.getElementById('sev-duration').textContent = duration ? (duration + ' mins') : '— (not set in TOS Configuration)';
            document.getElementById('sev-title').textContent = title;
            document.getElementById('sev-target-items').textContent = targetItems;
            document.getElementById('sev-parts').textContent = (tosTargetCache.result.parts || []).map(function(p) {
                return 'Test ' + p.roman;
            }).join(', ') || '—';

            openStartExamView();
        }

        function openStartExamView() {
            document.getElementById('start-exam-error').style.display = 'none';
            document.getElementById('start-exam-view-overlay').classList.add('open');
        }
        function closeStartExamView() { document.getElementById('start-exam-view-overlay').classList.remove('open'); }
        document.getElementById('start-exam-view-overlay').addEventListener('click', function(e) { if (e.target === this) closeStartExamView(); });

        function confirmStartExamFromTOS() {
            if (!startExamViewData) return;
            submitCreateExam(startExamViewData, closeStartExamView, 'start-exam-error');
        }

        // ══════════════════════════════
        // NEW EXAM MODAL
        // ══════════════════════════════
        function openNewExamModal() {
            document.getElementById('new-exam-error').style.display = 'none';
            document.getElementById('new-exam-overlay').classList.add('open');
            checkTosRequirement();
        }
        function closeNewExamModal() { document.getElementById('new-exam-overlay').classList.remove('open'); }
        document.getElementById('new-exam-overlay').addEventListener('click', function(e) { if (e.target === this) closeNewExamModal(); });

        // Warns upfront, before submit, when the selected subject + grading period
        // combo has no TOS generated yet — mirrors the server-side guard in store()
        // so the faculty member isn't surprised by an error only after clicking Create.
        function checkTosRequirement() {
            var subjectId = document.getElementById('ne-subject').value;
            var period = document.getElementById('ne-period').value;
            var warning = document.getElementById('new-exam-tos-warning');
            var createBtn = document.getElementById('ne-create-btn');

            var periodsWithTos = subjectId ? (TOS_BY_ASSIGNMENT[subjectId] || []) : null;
            var hasTos = !subjectId || periodsWithTos.includes(period);

            warning.style.display = hasTos ? 'none' : 'block';
            createBtn.disabled = !hasTos;
            createBtn.style.opacity = hasTos ? '1' : '0.5';
            createBtn.style.cursor = hasTos ? 'pointer' : 'not-allowed';
        }

        async function createExam() {
            var errorEl = document.getElementById('new-exam-error');
            var checks = [['ne-duration', 'Duration'], ['ne-target-items', 'Target items']];
            for (var i = 0; i < checks.length; i++) {
                var raw = document.getElementById(checks[i][0]).value;
                if (String(raw).trim() !== '' && wholeNumber(raw, 1) === null) {
                    if (errorEl) { errorEl.textContent = wholeNumberMessage(checks[i][1], 1); errorEl.style.display = 'block'; }
                    document.getElementById(checks[i][0]).focus();
                    return;
                }
            }
            var body = {
                program_assignment_id: document.getElementById('ne-subject').value,
                grading_period: document.getElementById('ne-period').value,
                title: document.getElementById('ne-title').value,
                duration_minutes: document.getElementById('ne-duration').value || null,
                target_items: document.getElementById('ne-target-items').value || null
            };
            await submitCreateExam(body, closeNewExamModal, 'new-exam-error');
        }

        async function submitCreateExam(body, closeFn, errorElId) {
            var errorEl = errorElId ? document.getElementById(errorElId) : null;
            if (errorEl) errorEl.style.display = 'none';

            if (!body.program_assignment_id || !body.title) {
                if (errorEl) { errorEl.textContent = 'Subject and Title are required.'; errorEl.style.display = 'block'; }
                else showToast('Choose a subject and enter a title.', 'error');
                return;
            }

            try {
                var exam = await api('/faculty/exam-generator', { method: 'POST', body: body });
                if (closeFn) closeFn();
                // Keeping the draft put the saved TOS back to the draft's, so the one on
                // screen no longer applies.
                if (body.on_existing_draft === 'continue') clearGeneratedTos();
                // Starting over deleted the draft, so it leaves the exam list too.
                if (body.on_existing_draft === 'replace' && body.replaced_draft_id) {
                    var oldOption = document.querySelector('#eb-exam-select option[value="' + body.replaced_draft_id + '"]');
                    if (oldOption) oldOption.remove();
                }
                // The server may return an already-existing draft instead of
                // creating a new one (same subject + grading period) — only
                // add a dropdown option if one for this exam isn't there yet.
                var select = document.getElementById('eb-exam-select');
                if (!select.querySelector('option[value="' + exam.id + '"]')) {
                    var opt = document.createElement('option');
                    opt.value = exam.id;
                    opt.textContent = exam.program_assignment.course.code + ' — ' + exam.title + ' (' + exam.grading_period + ')';
                    select.appendChild(opt);
                }
                select.value = exam.id;
                switchTab('exam-builder');
                await loadExam(exam.id);
            } catch (e) {
                if (e.data && e.data.draft_conflict) {
                    openDraftConflict(e.data.draft_conflict, body, closeFn, errorElId);
                    return;
                }
                if (errorEl) { errorEl.textContent = window.humanizeMessage(e.message); errorEl.style.display = 'block'; }
                else showToast(e.message, 'error');
            }
        }

        var draftConflictRequest = null;

        function openDraftConflict(conflict, body, closeFn, errorElId) {
            var plural = function(n, word) { return n + ' ' + word + (n === 1 ? '' : 's'); };
            draftConflictRequest = { body: body, closeFn: closeFn, errorElId: errorElId, draftId: conflict.id };
            document.getElementById('draft-conflict-title').textContent = conflict.title;
            document.getElementById('draft-conflict-old').innerHTML =
                escapeHtml(plural(conflict.items, 'item')) + '<br>' + escapeHtml(plural(conflict.tests, 'test')) + '<br>' + escapeHtml(plural(conflict.questions, 'question') + ' added');
            document.getElementById('draft-conflict-new').innerHTML =
                escapeHtml(plural(conflict.new_items, 'item')) + '<br>' + escapeHtml(plural(conflict.new_tests, 'test'));
            document.getElementById('draft-conflict-warning').textContent = conflict.questions > 0
                ? 'Delete Draft & Start New permanently deletes the ' + plural(conflict.questions, 'question') + ' in this draft. They also leave your Item Bank.'
                : 'Delete Draft & Start New permanently deletes this draft.';
            document.getElementById('draft-conflict-overlay').classList.add('open');
        }
        function closeDraftConflict() {
            document.getElementById('draft-conflict-overlay').classList.remove('open');
            draftConflictRequest = null;
        }
        document.getElementById('draft-conflict-overlay').addEventListener('click', function(e) { if (e.target === this) closeDraftConflict(); });

        function chooseDraftConflict(choice) {
            var request = draftConflictRequest;
            if (!request) return;
            closeDraftConflict();
            submitCreateExam(Object.assign({}, request.body, { on_existing_draft: choice, replaced_draft_id: request.draftId }), request.closeFn, request.errorElId);
        }

        function clearGeneratedTos() {
            tosTargetCache = null;
            tosPartsStale = false;
            document.getElementById('tos-result-panel').innerHTML =
                '<div class="tos-panel-title">Generated Table of Specifications</div>' +
                '<div class="tos-empty"><div class="empty-icon">📋</div>No TOS generated yet.<br>Fill in the configuration and click <strong>Generate TOS</strong>.</div>';
        }

        // ══════════════════════════════
        // EXAM BUILDER — load / state
        // ══════════════════════════════
        async function onExamSelectChange() {
            var id = document.getElementById('eb-exam-select').value;
            if (!id) { clearExamBuilder(); return; }
            await loadExam(id);
        }

        async function loadExam(id) {
            try {
                currentExam = await api('/faculty/exam-generator/' + id);
            } catch (e) {
                showToast(e.message, 'error');
                return;
            }
            currentExam.sections.forEach(function(sec) {
                (sec.questions || []).forEach(function(q) { if (!q.children) q.children = []; });
            });

            document.getElementById('eb-exam-select').value = currentExam.id;
            document.getElementById('eb-title-input').value = currentExam.title;
            document.getElementById('eb-title-input').disabled = false;
            document.getElementById('eb-restart-numbering').checked = !!currentExam.restart_numbering;
            document.getElementById('eb-restart-numbering').disabled = false;
            document.getElementById('eb-subject-label').textContent = currentExam.program_assignment.course.code + ' — ' + currentExam.program_assignment.course.title;
            var finalized = currentExam.status === 'finalized';
            document.getElementById('eb-type-label').textContent = currentExam.grading_period + (finalized ? ' 🔒 Finalized' : '');
            // Finalizing marks the exam as ready for printing/export — it no longer locks
            // out editing, so faculty can still fix a typo or add a question afterward.
            document.getElementById('btn-save-exam').disabled = false;
            document.getElementById('btn-preview-exam').disabled = false;
            document.getElementById('btn-print-settings').disabled = false;
            document.getElementById('btn-view-tos').disabled = false;
            document.getElementById('btn-finalize-exam').disabled = finalized;
            document.getElementById('btn-add-section').disabled = false;
            document.getElementById('eb-no-exam-notice').style.display = 'none';

            var downloadBtn = document.getElementById('btn-download-exam');
            downloadBtn.style.display = finalized ? '' : 'none';
            downloadBtn.style.pointerEvents = finalized ? 'auto' : 'none';
            downloadBtn.style.opacity = finalized ? '1' : '0.5';
            downloadBtn.href = finalized ? '/faculty/exam-generator/' + currentExam.id + '/download' : '#';

            var answerKeyBtn = document.getElementById('btn-download-answer-key');
            answerKeyBtn.style.display = finalized ? '' : 'none';
            answerKeyBtn.style.pointerEvents = finalized ? 'auto' : 'none';
            answerKeyBtn.style.opacity = finalized ? '1' : '0.5';
            answerKeyBtn.href = finalized ? '/faculty/exam-generator/' + currentExam.id + '/answer-key' : '#';

            var deleteBtn = document.getElementById('btn-delete-exam');
            deleteBtn.disabled = false; // drafts and finalized exams can both be deleted

            await loadExamTosTarget();
            renderEB();
            await refreshTosProgress();
        }

        // Fetches the TOS breakdown for this exam's target_items once per load — reused by
        // both assignDisplayBloomLevels() (question badges) and refreshTosProgress() (the
        // sidebar panel), instead of each fetching it separately.
        async function loadExamTosTarget() {
            examTosTargetCache = null;
            if (!currentExam || !currentExam.target_items) return;
            try {
                examTosTargetCache = await api('/faculty/exam-generator/tos-target', {
                    method: 'POST',
                    body: {
                        program_assignment_id: currentExam.program_assignment_id,
                        grading_period: currentExam.grading_period,
                        total_items: currentExam.target_items
                    }
                });
            } catch (e) {
                examTosTargetCache = null;
            }
        }

        function clearExamBuilder() {
            currentExam = null;
            document.getElementById('eb-title-input').value = '';
            document.getElementById('eb-title-input').disabled = true;
            document.getElementById('eb-restart-numbering').checked = false;
            document.getElementById('eb-restart-numbering').disabled = true;
            document.getElementById('eb-subject-label').textContent = '—';
            document.getElementById('eb-type-label').textContent = '—';
            document.getElementById('btn-save-exam').disabled = true;
            document.getElementById('btn-preview-exam').disabled = true;
            document.getElementById('btn-print-settings').disabled = true;
            document.getElementById('btn-view-tos').disabled = true;
            document.getElementById('btn-finalize-exam').disabled = true;
            document.getElementById('btn-add-section').disabled = true;
            document.getElementById('eb-no-exam-notice').style.display = '';
            var downloadBtn = document.getElementById('btn-download-exam');
            downloadBtn.style.display = 'none';
            downloadBtn.style.pointerEvents = 'none';
            var answerKeyBtn = document.getElementById('btn-download-answer-key');
            answerKeyBtn.style.display = 'none';
            answerKeyBtn.style.pointerEvents = 'none';
            document.getElementById('btn-delete-exam').disabled = true;
            document.getElementById('eb-sections-content').innerHTML = ''; document.getElementById('eb-archived').innerHTML = '';
            document.getElementById('eb-section-links').innerHTML = '';
            document.getElementById('eb-tos-progress').innerHTML = '';
        }

        function openDeleteExamModal() {
            if (!currentExam) return;
            document.getElementById('delete-exam-error').style.display = 'none';
            document.getElementById('delete-exam-title').textContent = currentExam.title;
            document.getElementById('delete-exam-finalized-note').style.display = currentExam.status === 'finalized' ? 'block' : 'none';
            document.getElementById('delete-exam-overlay').classList.add('open');
        }
        function closeDeleteExamModal() {
            document.getElementById('delete-exam-overlay').classList.remove('open');
        }
        document.getElementById('delete-exam-overlay').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteExamModal();
        });

        async function confirmDeleteExam() {
            if (!currentExam) return;
            var errorEl = document.getElementById('delete-exam-error');
            errorEl.style.display = 'none';
            var examId = currentExam.id;

            try {
                var res = await fetch('/faculty/exam-generator/' + examId, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    var err = await res.json().catch(function () { return {}; });
                    throw new Error(err.message || ('Request failed (' + res.status + ')'));
                }
            } catch (e) {
                errorEl.textContent = window.humanizeMessage(e.message);
                errorEl.style.display = 'block';
                return;
            }

            closeDeleteExamModal();
            var select = document.getElementById('eb-exam-select');
            var opt = select.querySelector('option[value="' + examId + '"]');
            if (opt) opt.remove();
            select.value = '';
            clearExamBuilder();
            showToast('Exam deleted.', 'success');
        }

        function findSection(secId) {
            return currentExam.sections.find(function(s) { return String(s.id) === String(secId); });
        }
        function findQuestion(secId, qi, ci) {
            var sec = findSection(secId);
            if (!sec) return null;
            var q = sec.questions[qi];
            if (ci === null || ci === undefined) return q;
            return q.children[ci];
        }

        // ══════════════════════════════
        // SECTIONS
        // ══════════════════════════════
        function addSection() {
            if (!currentExam) return;
            var id = 'new-' + Date.now();
            var num = currentExam.sections.length + 1;
            currentExam.sections.push({ id: id, title: 'Test ' + num, instructions: '', questions: [] });
            renderEB();
        }
        var pendingDeleteSectionId = null;
        function deleteSection(secId) {
            var sec = findSection(secId);
            pendingDeleteSectionId = secId;
            document.getElementById('delete-section-title').textContent = sec ? sec.title : 'this section';
            document.getElementById('delete-section-overlay').classList.add('open');
        }
        function closeDeleteSectionModal() {
            pendingDeleteSectionId = null;
            document.getElementById('delete-section-overlay').classList.remove('open');
        }
        function confirmDeleteSection() {
            if (!pendingDeleteSectionId) return;
            currentExam.sections = currentExam.sections.filter(function(s) { return String(s.id) !== String(pendingDeleteSectionId); });
            closeDeleteSectionModal();
            renderEB();
        }
        document.getElementById('delete-section-overlay').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteSectionModal();
        });
        function updateSectionTitle(secId, val) {
            var sec = findSection(secId);
            if (sec) { sec.title = val; renderSectionsBar(); }
        }
        function updateSectionInstructions(secId, val) {
            var sec = findSection(secId);
            if (sec) sec.instructions = val;
        }

        function renderEB(opts) {
            if (!currentExam) return;
            renderSectionsBar();
            renderSectionsContent(opts);
            renderTosProgress();
            refreshDuplicateBadges();
            refreshBulkBar();
            renderArchived();
        }

        function renderSectionsBar() {
            var bar = document.getElementById('eb-section-links');
            bar.innerHTML = '';
            currentExam.sections.forEach(function(sec) {
                var span = document.createElement('span');
                span.className = 'eb-section-link';
                span.textContent = sec.title;
                span.onclick = function() {
                    document.getElementById('sec-' + sec.id).scrollIntoView({ behavior: 'smooth' });
                };
                bar.appendChild(span);
            });
        }

        // Groups & orders each section's questions by Topic (OBTL order for this grading
        // period), then by Bloom's Taxonomy level (Remembering → Creating) within each
        // topic — so the displayed/saved item numbers (1, 2, 3...) line up with the TOS's
        // own "I.1-5 Remembering, I.6-10 Understanding, ..." ranges, per the instructor's
        // requirement that the exam itself stay aligned to the TOS and to Bloom's levels.
        // A question's best-known Bloom's Level before this render's position-resolution
        // runs: a manual override (this session) beats the level persisted from the last
        // save, which beats the type's own natural default. Used only to decide sort order
        // — assignDisplayBloomLevels() below still does the actual, authoritative
        // position-based resolution afterward, so an override "sticks" only if the topic's
        // quota for that level actually has room for it.
        function effectiveBloomHint(q) {
            return q.bloom_level || (QUESTION_TYPES[q.type] || {}).bloom || null;
        }

        function tosAlignQuestions(sec) {
            if (!currentExam) return;
            var byAssignment = TOPICS_BY_ASSIGNMENT[currentExam.program_assignment_id] || {};
            var topics = byAssignment[currentExam.grading_period] || [];
            var topicOrder = {};
            topics.forEach(function(t, i) { topicOrder[t.topic] = i; });

            function sortKey(q) {
                var bloom = effectiveBloomHint(q);
                var topic = q.topic;
                // Case Analysis carries no topic/bloom of its own — inherit from its
                // children so the container sorts near the level range it belongs to.
                if (q.type === 'case-analysis' && q.children && q.children.length) {
                    if (!topic) topic = q.children[0].topic;
                    var levels = q.children
                        .map(function(c) { return TOS_BLOOM_LEVELS.indexOf(effectiveBloomHint(c)); })
                        .filter(function(i) { return i !== -1; });
                    bloom = levels.length ? TOS_BLOOM_LEVELS[Math.min.apply(null, levels)] : null;
                }
                return {
                    topicIdx: (topic && topicOrder.hasOwnProperty(topic)) ? topicOrder[topic] : topics.length,
                    levelIdx: bloom ? TOS_BLOOM_LEVELS.indexOf(bloom) : TOS_BLOOM_LEVELS.length
                };
            }

            sec.questions = sec.questions
                .map(function(q, i) { return { q: q, i: i, key: sortKey(q) }; })
                .sort(function(a, b) {
                    if (a.key.topicIdx !== b.key.topicIdx) return a.key.topicIdx - b.key.topicIdx;
                    if (a.key.levelIdx !== b.key.levelIdx) return a.key.levelIdx - b.key.levelIdx;
                    return a.i - b.i;
                })
                .map(function(x) { return x.q; });
        }

        // Resolves each question's displayed Bloom's Level. If the question already has a
        // known bloom_level — because the faculty picked one via the dropdown, it came
        // back already-classified from AI generation, or it was loaded from a previous
        // save — that value wins and stays put (a manual pick must never silently revert,
        // it's what makes the dropdown actually usable). Only a genuinely fresh question
        // (never classified, no override) falls back to the TOS's own position-based
        // default. resolveLevel() below is still called for every question regardless, to
        // keep its per-topic position counter in sync with the server's — see
        // CourseTopic::resolveBloomLevelForPosition(), which does the same thing on save.
        function assignDisplayBloomLevels() {
            var levelsByTopic = {};
            if (examTosTargetCache && examTosTargetCache.topics) {
                examTosTargetCache.topics.forEach(function(t) { levelsByTopic[t.topic] = t.levels; });
            }
            var topicPositions = {};
            var partLevels = sectionPartLevels();

            // Within a TOS test (one section per test), positions count only that test's
            // questions and resolve within that test's levels — same as the server.
            function resolveLevel(topic, si) {
                var levels = levelsByTopic[topic];
                if (!levels) return null;
                var only = partLevels ? partLevels[si] : TOS_BLOOM_LEVELS;
                var key = partLevels ? topic + '|' + si : topic;
                topicPositions[key] = (topicPositions[key] || 0) + 1;
                var position = topicPositions[key];
                var cursor = 0, lastLevel = null;
                for (var i = 0; i < only.length; i++) {
                    var l = only[i];
                    var count = levels[l].count;
                    if (count > 0) lastLevel = l;
                    if (position <= cursor + count) return l;
                    cursor += count;
                }
                // A topic with no items in this test's levels still belongs to the test.
                return lastLevel || (partLevels ? only[only.length - 1] : null);
            }

            function walk(q, si) {
                if (q.type === 'case-analysis') {
                    q._displayBloom = null;
                    (q.children || []).forEach(function(c) { walk(c, si); });
                    return;
                }
                var positional = q.topic ? resolveLevel(q.topic, si) : null;
                q._displayBloom = q.bloom_level || positional || (QUESTION_TYPES[q.type] || {}).bloom || null;
            }

            currentExam.sections.forEach(function(sec, si) {
                (sec.questions || []).forEach(function(q) { walk(q, si); });
            });
        }

        function renderSectionsContent(opts) {
            opts = opts || {};
            var container = document.getElementById('eb-sections-content');
            container.innerHTML = '';
            // Finalized exams stay fully editable (see loadExam()) — this is kept as an
            // empty string, not removed outright, so every '+ disabled' concatenation below
            // still resolves cleanly without touching each call site individually.
            var disabled = '';

            // Skipped right after a manual Bloom's Level pick (see
            // setQuestionBloomOverride()) — re-sorting immediately would relocate the very
            // question the faculty just edited, making it look like a DIFFERENT (whichever
            // one slides into its old slot) question changed instead. The edited question
            // still gets swept into its TOS-aligned position the next time something
            // structural happens (add/delete/copy a question, change a topic, generate more,
            // or reload).
            if (!opts.skipSort) {
                currentExam.sections.forEach(function(sec) { tosAlignQuestions(sec); });
            }
            assignDisplayBloomLevels();

            // Item numbers run continuously across the whole exam (Test 1 ending at
            // 30 means Test 2 starts at 31), not restarting per section — this
            // counter is declared outside the sections loop so it never resets.
            // Unless "Start each test at number 1" is ticked: then it resets per test.
            var globalNum = 1;

            currentExam.sections.forEach(function(sec) {
                if (currentExam.restart_numbering) globalNum = 1;
                var div = document.createElement('div');
                div.className = 'section-panel';
                div.id = 'sec-' + sec.id;

                var qHTML = '';
                (sec.questions || []).forEach(function(q, qi) { qHTML += buildQuestionHTML(sec.id, qi, q, null, globalNum++); });

                div.innerHTML =
                    '<div class="section-header">' +
                        ((sec.questions || []).length ? '<label class="sec-select" title="Select every question in this test"><input type="checkbox" onchange="selectSectionQuestions(\'' + sec.id + '\', this.checked)"' +
                            ((sec.questions || []).every(function(q) { return q._selected; }) ? ' checked' : '') + '> All</label>' : '') +
                        '<input class="section-title-input" value="' + escapeAttr(sec.title) + '" ' + disabled +
                            ' onchange="updateSectionTitle(\'' + sec.id + '\', this.value)">' +
                        '<button class="btn-del-section" onclick="deleteSection(\'' + sec.id + '\')" title="Delete section" ' + disabled + '>🗑</button>' +
                    '</div>' +
                    '<textarea class="section-inst" oninput="updateSectionInstructions(\'' + sec.id + '\', this.value)" ' + disabled +
                        ' placeholder="Instructions for this section..." style="width:100%;border:1px solid #eee;border-radius:4px;padding:6px 8px;font-size:12px;color:#666;min-height:30px;margin:6px 0;">' + escapeHtml(sec.instructions || '') + '</textarea>' +
                    '<div id="questions-' + sec.id + '">' + qHTML + '</div>' +
                    '<button class="btn-add-question" onclick="openQTypeModal(\'' + sec.id + '\')" ' + disabled + '>+ Add Question</button>' +
                    ' <button class="btn-add-question" onclick="openAiGenModal(\'' + sec.id + '\')" ' + disabled + '>🤖 Generate with AI</button>';

                container.appendChild(div);
            });
        }

        // ══════════════════════════════
        // QUESTIONS
        // ══════════════════════════════
        function defaultOptionsFor(type) {
            switch (type) {
                case 'mc-single': return { choices: ['', '', '', ''], correct: 0 };
                case 'true-false': return { answer: true };
                case 'modified-true-false': return { answer: true, correction: '' };
                case 'identification': return { answer: '' };
                case 'enumeration': return { answers: [''] };
                case 'fill-blank': return { answers: [''] };
                case 'matching': return { left: [''], right: [''] };
                case 'ordering': return { items: [''] };
                case 'diagram': return { image_note: '', labels: [''] };
                case 'problem-solving': return { answer: '', solution_steps: '' };
                case 'short-answer': return { rubric: '' };
                default: return null;
            }
        }

        function topicOptionsHtml(selected) {
            var byAssignment = (currentExam && TOPICS_BY_ASSIGNMENT[currentExam.program_assignment_id]) || {};
            var topics = byAssignment[currentExam.grading_period] || [];
            var targets = topicTargetMap();
            var counts = targets ? liveTopicCounts().counts : {};
            var html = '<option value="">— No topic —</option>';
            topics.forEach(function(t) {
                var isSelected = selected === t.topic;
                var label = escapeHtml(t.topic) + ' (' + t.hours + ' hrs)';
                var full = false;
                if (targets && targets.hasOwnProperty(t.topic)) {
                    var have = counts[t.topic] || 0;
                    full = have >= targets[t.topic];
                    label += ' — ' + have + '/' + targets[t.topic] + (full ? ' full' : '');
                }
                html += '<option value="' + escapeAttr(t.topic) + '"' + (isSelected ? ' selected' : '') + (full && !isSelected ? ' disabled' : '') + '>' + label + '</option>';
            });
            return html;
        }

        function listTextarea(secId, qi, ci, field, arr, placeholder) {
            var value = (arr || []).join('\n');
            return '<textarea placeholder="' + placeholder + '" ' +
                'oninput="setOptionListField(\'' + secId + '\',' + qi + ',' + (ci === null ? 'null' : ci) + ',\'' + field + '\',this.value)" ' +
                'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:6px 8px;font-size:12px;min-height:60px;">' + escapeHtml(value) + '</textarea>';
        }

        function renderOptionsEditor(secId, qi, ci, q) {
            var o = q.options || {};
            var ciArg = ci === null ? 'null' : ci;
            var idPrefix = secId + '-' + qi + (ci !== null ? '-' + ci : '');

            if (q.type === 'mc-single') {
                var choices = o.choices || [];
                var html = choices.map(function(c, i) {
                    return '<div class="q-option">' +
                        '<input type="radio" name="mc-' + idPrefix + '" ' + (o.correct === i ? 'checked' : '') +
                            ' onchange="setMcCorrect(\'' + secId + '\',' + qi + ',' + ciArg + ',' + i + ')">' +
                        '<input type="text" value="' + escapeAttr(c) + '" placeholder="Choice ' + (i + 1) + '" ' +
                            'oninput="setMcChoice(\'' + secId + '\',' + qi + ',' + ciArg + ',' + i + ',this.value)" ' +
                            'style="flex:1;border:1px solid #ddd;border-radius:4px;padding:4px 8px;font-size:12px;">' +
                        (choices.length > 2 ? '<button type="button" onclick="removeMcChoice(\'' + secId + '\',' + qi + ',' + ciArg + ',' + i + ')" style="border:none;background:none;color:#ef4444;cursor:pointer;">✕</button>' : '') +
                    '</div>';
                }).join('');
                html += '<button type="button" class="btn-add-question" style="margin-top:6px;padding:4px 10px;font-size:11px;" onclick="addMcChoice(\'' + secId + '\',' + qi + ',' + ciArg + ')">+ Add choice</button>';
                return html;
            }
            if (q.type === 'true-false' || q.type === 'modified-true-false') {
                var extra = q.type === 'modified-true-false'
                    ? '<input type="text" value="' + escapeAttr(o.correction || '') + '" placeholder="Correct term if False" ' +
                        'oninput="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'correction\',this.value)" ' +
                        'style="margin-top:6px;width:100%;border:1px solid #ddd;border-radius:4px;padding:5px 8px;font-size:12px;">'
                    : '';
                return '<div class="q-option"><input type="radio" name="tf-' + idPrefix + '" ' + (o.answer === true ? 'checked' : '') +
                        ' onchange="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'answer\',true)"><span>True</span></div>' +
                    '<div class="q-option"><input type="radio" name="tf-' + idPrefix + '" ' + (o.answer === false ? 'checked' : '') +
                        ' onchange="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'answer\',false)"><span>False</span></div>' + extra;
            }
            if (q.type === 'identification') {
                return '<input type="text" value="' + escapeAttr(o.answer || '') + '" placeholder="Correct answer" ' +
                    'oninput="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'answer\',this.value)" ' +
                    'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:6px 8px;font-size:12px;">';
            }
            if (q.type === 'enumeration') return listTextarea(secId, qi, ci, 'answers', o.answers, 'One answer per line');
            if (q.type === 'fill-blank') return listTextarea(secId, qi, ci, 'answers', o.answers, "One blank's answer per line, in order");
            if (q.type === 'ordering') return listTextarea(secId, qi, ci, 'items', o.items, 'Items in the correct order, one per line');
            if (q.type === 'matching') {
                return '<div style="display:flex;gap:10px;">' +
                    '<div style="flex:1;"><div style="font-size:10.5px;color:#888;margin-bottom:3px;">Column A</div>' + listTextarea(secId, qi, ci, 'left', o.left, 'One per line') + '</div>' +
                    '<div style="flex:1;"><div style="font-size:10.5px;color:#888;margin-bottom:3px;">Column B (matched by line)</div>' + listTextarea(secId, qi, ci, 'right', o.right, 'One per line') + '</div>' +
                '</div>';
            }
            if (q.type === 'diagram') {
                return '<input type="text" value="' + escapeAttr(o.image_note || '') + '" placeholder="Diagram reference / description" ' +
                        'oninput="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'image_note\',this.value)" ' +
                        'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:6px 8px;font-size:12px;margin-bottom:6px;">' +
                    listTextarea(secId, qi, ci, 'labels', o.labels, 'Labels, one per line');
            }
            if (q.type === 'problem-solving') {
                return '<input type="text" value="' + escapeAttr(o.answer || '') + '" placeholder="Final answer" ' +
                        'oninput="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'answer\',this.value)" ' +
                        'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:6px 8px;font-size:12px;margin-bottom:6px;">' +
                    '<textarea placeholder="Solution steps" oninput="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'solution_steps\',this.value)" ' +
                        'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:6px 8px;font-size:12px;min-height:50px;">' + escapeHtml(o.solution_steps || '') + '</textarea>';
            }
            if (q.type === 'short-answer') {
                return '<textarea placeholder="Rubric / expected answer notes (optional)" ' +
                    'oninput="setOptionField(\'' + secId + '\',' + qi + ',' + ciArg + ',\'rubric\',this.value)" ' +
                    'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:6px 8px;font-size:12px;min-height:50px;">' + escapeHtml(o.rubric || '') + '</textarea>';
            }
            return '';
        }

        function buildQuestionHTML(secId, qi, q, ci, displayNum) {
            ci = (ci === undefined) ? null : ci;
            var ct = QUESTION_TYPES[q.type] || {};
            var num = ci === null ? displayNum : displayNum + String.fromCharCode(97 + ci);
            var idAttr = 'q-' + secId + '-' + qi + (ci !== null ? '-' + ci : '');
            var indent = ci !== null ? 'margin-left:24px;border-left:3px solid #e0e7ff;' : '';
            var ciArg = ci === null ? 'null' : ci;

            // Bloom's Level defaults to whatever this question's position within its topic
            // resolves to against the TOS breakdown (assignDisplayBloomLevels()) until the
            // faculty picks one here — a pick sticks permanently (saved as-is, never
            // silently recomputed) and also moves the question to sort among its topic's
            // other questions at that level.
            var displayBloom = q.type === 'case-analysis' ? null : (q._displayBloom || ct.bloom || null);
            var bloomBadge = displayBloom
                ? '<select onchange="setQuestionBloomOverride(\'' + secId + '\',' + qi + ',' + ciArg + ',this.value)" ' +
                    'title="Auto-assigned from the TOS by default — override if needed" ' +
                    'style="font-size:11px;padding:3px 6px;border:1px solid #ccc;border-radius:4px;font-weight:600;color:#0f2557;">' +
                    TOS_BLOOM_LEVELS.map(function(l) {
                        return '<option value="' + l + '"' + (l === displayBloom ? ' selected' : '') + '>' + l + '</option>';
                    }).join('') +
                  '</select>'
                : '<span class="q-blooms-badge" style="background:#eee;color:#888;">Container</span>';

            var body = '<div class="question-card' + (ci === null && q._selected ? ' is-selected' : '') + '" id="' + idAttr + '" style="' + indent + '">' +
                '<div class="q-header">' +
                    (ci === null ? '<input type="checkbox" class="q-select" aria-label="Select question ' + num + '"' + (q._selected ? ' checked' : '') + ' onchange="toggleQuestionSelect(\'' + secId + '\',' + qi + ',this.checked)">' : '') +
                    '<div class="q-num" style="flex:1;">' + num + '. <span class="q-dup-badge" id="dup-' + idAttr + '"></span></div>' +
                    '<div class="q-actions">' +
                        (ci === null ? '<button class="btn-q-action" onclick="copyQuestion(\'' + secId + '\',' + qi + ')" title="Copy">⧉</button>' : '') +
                        '<button class="btn-q-action del" onclick="deleteQuestion(\'' + secId + '\',' + qi + ',' + ciArg + ')" title="Delete">🗑</button>' +
                    '</div>' +
                '</div>' +
                '<textarea class="q-text-input" oninput="setQuestionText(\'' + secId + '\',' + qi + ',' + ciArg + ',this.value)" ' +
                    'placeholder="' + (q.type === 'case-analysis' ? 'Scenario text...' : 'Question text...') + '" ' +
                    'style="width:100%;border:1px solid #ddd;border-radius:4px;padding:8px;font-size:12.5px;min-height:44px;margin:6px 0;">' + escapeHtml(q.question_text || '') + '</textarea>';

            if (q.type !== 'case-analysis') {
                body += '<div style="margin:8px 0;">' + renderOptionsEditor(secId, qi, ci, q) + '</div>';
            }

            body += '<div class="q-footer">' +
                    '<span class="q-type-label">' + (ct.label || q.type) + '</span>' +
                    bloomBadge +
                    (q.type !== 'case-analysis' ?
                        '<select onchange="setQuestionTopic(\'' + secId + '\',' + qi + ',' + ciArg + ',this.value)" style="font-size:11px;padding:3px 6px;border:1px solid #ccc;border-radius:4px;">' + topicOptionsHtml(q.topic) + '</select>'
                        : '') +
                    (q.type !== 'case-analysis' ?
                        '<div class="q-pts"><input type="number" value="' + (q.points || 1) + '" min="1" step="1" inputmode="numeric" aria-label="Points" ' +
                            'onchange="updatePts(\'' + secId + '\',' + qi + ',' + ciArg + ',this.value,this)" style="width:40px;height:24px;text-align:center;border:1px solid #ccc;border-radius:4px;font-size:12px;"> pts</div>'
                        : '') +
                '</div>';

            if (q.type === 'case-analysis') {
                body += '<div style="margin-top:8px;">';
                (q.children || []).forEach(function(child, cidx) { body += buildQuestionHTML(secId, qi, child, cidx, displayNum); });
                body += '</div>';
                body += '<button class="btn-add-question" style="margin-top:6px;" onclick="openQTypeModal(\'' + secId + '\',' + qi + ')">+ Add Sub-question</button>';
            }

            body += '</div>';
            return body;
        }

        // ── field mutators (all mutate currentExam in place) ──
        function setQuestionText(secId, qi, ci, value) { var q = findQuestion(secId, qi, ci); if (q) { q.question_text = value; scheduleDuplicateBadges(); } }
        function setQuestionTopic(secId, qi, ci, value) {
            var q = findQuestion(secId, qi, ci);
            if (!q) return;
            if (value && value !== q.topic && topicRemaining(value) === 0) {
                showToast('"' + value + '" already has all ' + topicTargetMap()[value] + ' questions set in the TOS.', 'error');
                renderEB();
                return;
            }
            q.topic = value || null;
            renderEB();
        }
        // Manually setting a question's Bloom's Level pins it — it's saved as-is (see
        // serializeQuestion()) and won't be silently recomputed on later renders/saves,
        // though it still shifts where the question sorts among its topic's others.
        function setQuestionBloomOverride(secId, qi, ci, value) { var q = findQuestion(secId, qi, ci); if (q) { q.bloom_level = value || null; renderEB({ skipSort: true }); } }
        function updatePts(secId, qi, ci, val, input) {
            var q = findQuestion(secId, qi, ci);
            if (!q) return;
            var points = wholeNumber(val, 1);
            if (points === null) {
                // Keep the last good value instead of quietly rounding "1.5" down.
                if (input) input.value = q.points || 1;
                showToast(wholeNumberMessage('Points', 1), 'warning');
                return;
            }
            q.points = points;
        }
        function setOptionField(secId, qi, ci, field, value) { var q = findQuestion(secId, qi, ci); if (q) { if (!q.options) q.options = {}; q.options[field] = value; } }
        function setOptionListField(secId, qi, ci, field, text) { var q = findQuestion(secId, qi, ci); if (q) { if (!q.options) q.options = {}; q.options[field] = text.split('\n'); } }
        function setMcChoice(secId, qi, ci, idx, value) { var q = findQuestion(secId, qi, ci); if (q) q.options.choices[idx] = value; }
        function setMcCorrect(secId, qi, ci, idx) { var q = findQuestion(secId, qi, ci); if (q) q.options.correct = idx; }
        function addMcChoice(secId, qi, ci) { var q = findQuestion(secId, qi, ci); if (q) { q.options.choices.push(''); renderEB(); } }
        function removeMcChoice(secId, qi, ci, idx) {
            var q = findQuestion(secId, qi, ci);
            if (!q) return;
            q.options.choices.splice(idx, 1);
            if (q.options.correct >= q.options.choices.length) q.options.correct = 0;
            renderEB();
        }

        // ── Bulk select / delete (questions carry a _selected flag that survives re-renders) ──
        function selectedQuestionCount() {
            var n = 0;
            if (currentExam) currentExam.sections.forEach(function(sec) { (sec.questions || []).forEach(function(q) { if (q._selected) n++; }); });
            return n;
        }
        function refreshBulkBar() {
            var n = selectedQuestionCount();
            document.getElementById('eb-bulk-bar').classList.toggle('show', n > 0);
            document.getElementById('eb-bulk-count').textContent = n + (n === 1 ? ' question selected' : ' questions selected');
            document.getElementById('eb-select-toggle').textContent = n > 0 && n === totalQuestionCount() ? 'Unselect all' : 'Select all';
        }
        function totalQuestionCount() {
            var n = 0;
            if (currentExam) currentExam.sections.forEach(function(sec) { n += (sec.questions || []).length; });
            return n;
        }
        // Selects every question; when all are already selected, unselects them all.
        function toggleSelectAllQuestions() {
            selectAllQuestions(selectedQuestionCount() !== totalQuestionCount());
        }

        // ── Archive: questions leave the exam (no TOS count, not printed) but are kept ──
        function plainQuestion(q) {
            var copy = serializeQuestion(q);
            delete copy.bank_archived_at;
            return copy;
        }
        function snapshotExam() {
            return JSON.stringify({ sections: currentExam.sections, archived: currentExam.archived_questions || [] });
        }
        function restoreSnapshot(snap) {
            var data = JSON.parse(snap);
            currentExam.sections = data.sections;
            currentExam.archived_questions = data.archived;
            renderEB({ skipSort: true });
        }
        function archiveSelectedQuestions() {
            var n = selectedQuestionCount();
            if (!n) return;
            var noun = n === 1 ? ' question' : ' questions';
            confirmAction('Move ' + n + noun + ' out of this exam? They stop counting toward the TOS and won\'t print, but you can restore them anytime from "Archived questions" below.', async function() {
                var before = snapshotExam();
                var stamp = new Date().toISOString();
                currentExam.archived_questions = currentExam.archived_questions || [];
                currentExam.sections.forEach(function(sec) {
                    (sec.questions || []).forEach(function(q) {
                        if (!q._selected) return;
                        var item = plainQuestion(q);
                        item.from_section = sec.title || null;
                        item.archived_at = stamp;
                        currentExam.archived_questions.unshift(item);
                    });
                    sec.questions = (sec.questions || []).filter(function(q) { return !q._selected; });
                });
                renderEB();
                if (await saveExam(true)) {
                    showToast(n + noun + ' archived.', 'success');
                } else {
                    restoreSnapshot(before);
                }
            }, { title: 'Archive selected questions?', confirmText: 'Archive' });
        }
        async function restoreArchivedQuestion(index) {
            var list = currentExam.archived_questions || [];
            var item = list[index];
            var select = document.getElementById('eb-archived-target-' + index);
            var sec = select ? findSection(select.value) : null;
            if (!item || !sec) return;
            var before = snapshotExam();
            var q = JSON.parse(JSON.stringify(item));
            delete q.from_section;
            delete q.archived_at;
            q.children = q.children || [];
            sec.questions = sec.questions || [];
            sec.questions.push(q);
            list.splice(index, 1);
            var over = tosCountIssues(false).concat(exactDuplicateIssues());
            if (over.length) {
                restoreSnapshot(before);
                openSaveResult(false, "This question can't go back into the exam yet:\n" + over.join('\n') + '\nRemove or archive another question first.');
                return;
            }
            renderEB();
            if (await saveExam(true)) {
                showToast('Question restored to ' + (sec.title || 'the test') + '.', 'success');
            } else {
                restoreSnapshot(before);
            }
        }
        function deleteArchivedQuestion(index) {
            confirmAction('Delete this archived question for good? This cannot be undone.', async function() {
                var before = snapshotExam();
                currentExam.archived_questions.splice(index, 1);
                renderArchived();
                if (await saveExam(true)) {
                    showToast('Archived question deleted.', 'success');
                } else {
                    restoreSnapshot(before);
                }
            }, { title: 'Delete archived question?', confirmText: 'Delete' });
        }
        function renderArchived() {
            var box = document.getElementById('eb-archived');
            var list = (currentExam && currentExam.archived_questions) || [];
            if (!list.length) { box.innerHTML = ''; return; }
            var wasOpen = !!box.querySelector('details[open]');
            var options = currentExam.sections.map(function(sec, i) {
                var name = 'Test ' + toRoman(i + 1);
                var title = (sec.title || '').trim();
                return '<option value="' + escapeHtml(String(sec.id)) + '">' + escapeHtml(title && title !== name ? name + ' — ' + title : name) + '</option>';
            }).join('');
            box.innerHTML = '<details class="eb-archived"' + (wasOpen ? ' open' : '') + '>' +
                '<summary>📦 Archived questions (' + list.length + ')</summary>' +
                '<div class="eb-archived-hint">These are out of the exam: they don\'t count toward the TOS and won\'t print. Restore one to put it back into a test.</div>' +
                list.map(function(item, i) {
                    var type = (QUESTION_TYPES[item.type] || {}).label || item.type;
                    var when = item.archived_at ? new Date(item.archived_at).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }) : '';
                    var meta = [type, item.topic ? 'Topic: ' + item.topic : null, item.from_section ? 'From ' + item.from_section : null, when ? 'Archived ' + when : null]
                        .filter(Boolean).map(escapeHtml).join(' · ');
                    return '<div class="eb-archived-item">' +
                        '<div class="eb-archived-text">' + escapeHtml(item.question_text || '(no question text)') + '</div>' +
                        '<div class="eb-archived-meta">' + meta + '</div>' +
                        '<div class="eb-archived-actions">' +
                            (options
                                ? '<label for="eb-archived-target-' + i + '" style="font-size:11.5px;color:#555;">Restore to</label>' +
                                  '<select id="eb-archived-target-' + i + '">' + options + '</select>' +
                                  '<button type="button" onclick="restoreArchivedQuestion(' + i + ')">↩ Restore</button>'
                                : '<span style="font-size:11.5px;color:#888;">Add a test first to restore it.</span>') +
                            '<button type="button" class="danger" onclick="deleteArchivedQuestion(' + i + ')">🗑 Delete forever</button>' +
                        '</div>' +
                    '</div>';
                }).join('') +
            '</details>';
        }
        function toggleQuestionSelect(secId, qi, checked) {
            var sec = findSection(secId);
            if (!sec || !sec.questions[qi]) return;
            sec.questions[qi]._selected = checked;
            renderEB({ skipSort: true });
        }
        function selectSectionQuestions(secId, checked) {
            var sec = findSection(secId);
            if (!sec) return;
            (sec.questions || []).forEach(function(q) { q._selected = checked; });
            renderEB({ skipSort: true });
        }
        function selectAllQuestions(checked) {
            currentExam.sections.forEach(function(sec) { (sec.questions || []).forEach(function(q) { q._selected = checked; }); });
            renderEB({ skipSort: true });
        }
        function deleteSelectedQuestions() {
            var n = selectedQuestionCount();
            if (!n) return;
            confirmAction('Delete ' + n + (n === 1 ? ' question' : ' questions') + ' from this exam? Click Save afterwards to keep the change.', function() {
                currentExam.sections.forEach(function(sec) {
                    sec.questions = (sec.questions || []).filter(function(q) { return !q._selected; });
                });
                renderEB();
                showToast(n + (n === 1 ? ' question' : ' questions') + ' deleted. Save the exam to keep the change.', 'success');
            }, { title: 'Delete selected questions?', confirmText: 'Delete' });
        }

        function deleteQuestion(secId, qi, ci) {
            var sec = findSection(secId);
            if (!sec) return;
            if (ci === null || ci === undefined) {
                sec.questions.splice(qi, 1);
            } else {
                sec.questions[qi].children.splice(ci, 1);
            }
            renderEB();
        }
        function copyQuestion(secId, qi) {
            var sec = findSection(secId);
            if (!sec) return;
            var copy = JSON.parse(JSON.stringify(sec.questions[qi]));
            sec.questions.splice(qi + 1, 0, copy);
            renderEB();
        }

        // Question Type Modal
        function openQTypeModal(secId, qi) {
            qtypeTarget = { secId: secId, qi: (qi === undefined ? null : qi) };
            document.getElementById('qtype-title').textContent = qtypeTarget.qi === null ? 'Choose Question Type' : 'Choose Sub-question Type';
            document.getElementById('qtype-overlay').classList.add('open');
        }
        function closeQTypeModal() { document.getElementById('qtype-overlay').classList.remove('open'); }
        document.getElementById('qtype-overlay').addEventListener('click', function(e) { if (e.target === this) closeQTypeModal(); });

        // ══════════════════════════════
        // AI-ASSISTED QUESTION GENERATION
        // ══════════════════════════════
        let aiGenTarget = null; // section id to insert generated questions into

        function aiGenTopicOptionsHtml() {
            var byAssignment = (currentExam && TOPICS_BY_ASSIGNMENT[currentExam.program_assignment_id]) || {};
            var topics = byAssignment[currentExam.grading_period] || [];
            return topics.map(function(t) {
                return '<option value="' + t.id + '" data-has-content="' + (t.has_content ? '1' : '0') + '">' +
                    escapeHtml(t.topic) + ' (' + t.hours + ' hrs)' + (t.has_content ? '' : ' — no notes/module yet') +
                '</option>';
            }).join('');
        }

        // Warns immediately (instead of only after a failed submit) when the selected
        // topic has no Teaching Notes or Module — the AI would have nothing to read.
        function onAiGenTopicChange() {
            var select = document.getElementById('ai-gen-topic');
            var opt = select.options[select.selectedIndex];
            var hasContent = opt ? opt.dataset.hasContent === '1' : true;
            document.getElementById('ai-gen-no-content-warning').style.display = hasContent ? 'none' : 'block';

            // Cap the item count at what this topic still needs in the TOS.
            var box = document.getElementById('ai-gen-remaining');
            var countInput = document.getElementById('ai-gen-count');
            var topicName = opt ? (TOPICS_BY_ASSIGNMENT[currentExam.program_assignment_id] || {})[currentExam.grading_period]
                .filter(function(t) { return String(t.id) === String(opt.value); }).map(function(t) { return t.topic; })[0] : null;
            var remaining = topicName ? aiGenRemaining(topicName) : null;
            countInput.max = 10;
            if (remaining === null) {
                box.style.display = 'none';
            } else if (remaining === 0) {
                box.style.display = 'block';
                box.style.background = '#fef2f2'; box.style.border = '1px solid #fca5a5'; box.style.color = '#991b1b';
                box.textContent = 'This topic already has all ' + topicTargetMap()[topicName] + ' questions set in the TOS.';
            } else {
                box.style.display = 'block';
                box.style.background = '#eff6ff'; box.style.border = '1px solid #bfdbfe'; box.style.color = '#1e40af';
                box.textContent = 'The TOS needs ' + remaining + ' more ' + (remaining === 1 ? 'question' : 'questions') + ' for this topic (' + (countExistingForTopic(topicName) - topicBlanksIn(aiGenTarget, topicName)) + ' of ' + topicMapTarget(topicName) + ' added).';
                countInput.max = Math.min(10, remaining);
                countInput.value = Math.min(parseInt(countInput.value, 10) || remaining, remaining, 10);
            }
            document.getElementById('ai-gen-submit').disabled = !hasContent || remaining === 0;
        }
        function topicMapTarget(topicName) { var t = topicTargetMap(); return t ? t[topicName] : null; }

        function openAiGenModal(secId) {
            if (!currentExam) return;
            aiGenTarget = secId;
            document.getElementById('ai-gen-topic').innerHTML = '<option value="" disabled selected>Select topic</option>' + aiGenTopicOptionsHtml();
            document.getElementById('ai-gen-error').style.display = 'none';
            document.getElementById('ai-gen-no-content-warning').style.display = 'none';
            document.getElementById('ai-gen-remaining').style.display = 'none';
            document.getElementById('ai-gen-count').max = 10;
            document.getElementById('ai-gen-count').value = 1;
            document.getElementById('ai-gen-submit').disabled = false;
            document.getElementById('ai-gen-overlay').classList.add('open');
        }
        function closeAiGenModal() { document.getElementById('ai-gen-overlay').classList.remove('open'); }
        document.getElementById('ai-gen-overlay').addEventListener('click', function(e) { if (e.target === this) closeAiGenModal(); });

        // How many questions this exam already has under a topic — the AI batch continues
        // from that position so the TOS/Bloom's-level split (server-side) picks up where
        // the existing questions left off instead of always starting back at Remembering.
        function countExistingForTopic(topicName) {
            return liveTopicCounts().counts[topicName] || 0;
        }

        // ── TOS item counts ──
        // One set of rules, mirrored from Exam::tosCountIssues() on the server: a topic may
        // never get more items than the TOS sets for it (adding, AI generating, Item Bank,
        // saving), and the exam can't be finalized until every topic has exactly its count
        // and every question has a topic.

        // Bloom's levels per section index when the sections line up with the TOS tests
        // (one section per test), else null — mirrors Exam::sectionLevels().
        function sectionPartLevels() {
            var parts = examTosTargetCache && examTosTargetCache.parts;
            if (!currentExam || !parts || parts.length < 2 || parts.length !== currentExam.sections.length || !parts[0].levels) return null;
            return parts.map(function(p) { return p.levels; });
        }

        // Items the TOS sets per topic, or null when this exam has no target to check.
        function topicTargetMap() {
            if (!examTosTargetCache || !examTosTargetCache.topics) return null;
            var map = {};
            examTosTargetCache.topics.forEach(function(t) { map[t.topic] = t.target_items; });
            return map;
        }

        // Items per topic in the builder right now (saved or not). Every real question
        // counts, Case Analysis sub-questions included; the container itself does not.
        function liveTopicCounts() {
            var counts = {}, untagged = 0;
            function walk(q) {
                if (q.type !== 'case-analysis') {
                    if (q.topic) counts[q.topic] = (counts[q.topic] || 0) + 1; else untagged++;
                }
                (q.children || []).forEach(walk);
            }
            if (currentExam) currentExam.sections.forEach(function(sec) { (sec.questions || []).forEach(walk); });
            return { counts: counts, untagged: untagged };
        }

        function tosCountIssues(forFinalize) {
            var targets = topicTargetMap();
            if (!targets) return [];
            var live = liveTopicCounts(), issues = [];
            Object.keys(live.counts).forEach(function(topic) {
                var have = live.counts[topic];
                if (!targets.hasOwnProperty(topic)) {
                    issues.push('"' + topic + '" is not one of the topics in this exam\'s TOS. Choose a TOS topic for its ' + (have === 1 ? 'question' : have + ' questions') + '.');
                } else if (have > targets[topic]) {
                    issues.push('"' + topic + '" has ' + have + ' questions, but the TOS sets ' + targets[topic] + '. Remove ' + (have - targets[topic]) + '.');
                }
            });
            if (forFinalize) {
                Object.keys(targets).forEach(function(topic) {
                    var have = live.counts[topic] || 0;
                    if (have < targets[topic]) issues.push('"' + topic + '" has ' + have + ' of ' + targets[topic] + ' questions. Add ' + (targets[topic] - have) + ' more.');
                });
                if (live.untagged > 0) {
                    issues.push(live.untagged === 1 ? '1 question has no topic yet. Choose its topic.' : live.untagged + ' questions have no topic yet. Choose a topic for each one.');
                }
            }
            return issues;
        }

        // ── Duplicate questions ──
        // Same rules as App\Support\QuestionSimilarity on the server: the same wording
        // (ignoring case, punctuation and spacing) is never allowed; nearly the same
        // wording is flagged as a warning only.
        var DUP_SIMILAR_THRESHOLD = 0.87, DUP_MIN_WORDS = 4;

        function normalizeQuestionText(text) {
            var div = document.createElement('div');
            div.innerHTML = String(text || '');
            return (div.textContent || '').toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ').replace(/\s+/g, ' ').trim();
        }

        function bigramCounts(normalized) {
            var chars = Array.from(normalized.replace(/ /g, '')), out = {}, total = 0;
            for (var i = 0; i < chars.length - 1; i++) {
                var pair = chars[i] + chars[i + 1];
                out[pair] = (out[pair] || 0) + 1;
                total++;
            }
            return { map: out, total: total };
        }

        function compareQuestionTexts(a, b) {
            if (!a.norm || !b.norm) return null;
            if (a.norm === b.norm) return 'exact';
            if (Math.min(a.words, b.words) < DUP_MIN_WORDS) return null;
            if (!a.grams) a.grams = bigramCounts(a.norm);
            if (!b.grams) b.grams = bigramCounts(b.norm);
            var total = a.grams.total + b.grams.total;
            if (!total) return null;
            var shared = 0;
            Object.keys(a.grams.map).forEach(function(k) { shared += Math.min(a.grams.map[k], b.grams.map[k] || 0); });
            return (2 * shared / total) >= DUP_SIMILAR_THRESHOLD ? 'similar' : null;
        }

        // Every question with the label the builder shows ("Item 7", "Item 7b") and its card id.
        function liveExamItems() {
            var items = [], number = 1;
            if (!currentExam) return items;
            currentExam.sections.forEach(function(sec, si) {
                // Restarted numbers repeat, so the test goes in front ("Item II.3").
                var prefix = currentExam.restart_numbering ? toRoman(si + 1) + '.' : '';
                if (currentExam.restart_numbering) number = 1;
                (sec.questions || []).forEach(function(q, qi) {
                    var norm = normalizeQuestionText(q.question_text);
                    items.push({ label: 'Item ' + prefix + number, cardId: 'q-' + sec.id + '-' + qi, q: q, norm: norm, words: norm ? norm.split(' ').length : 0 });
                    (q.children || []).forEach(function(c, ci) {
                        var cn = normalizeQuestionText(c.question_text);
                        items.push({ label: 'Item ' + prefix + number + String.fromCharCode(97 + ci), cardId: 'q-' + sec.id + '-' + qi + '-' + ci, q: c, norm: cn, words: cn ? cn.split(' ').length : 0 });
                    });
                    number++;
                });
            });
            return items;
        }

        function exactDuplicateIssues() {
            var groups = {}, order = [];
            liveExamItems().forEach(function(item) {
                if (!item.norm) return;
                if (!groups[item.norm]) { groups[item.norm] = []; order.push(item.norm); }
                groups[item.norm].push(item.label);
            });
            return order.filter(function(k) { return groups[k].length > 1; }).map(function(k) {
                var labels = groups[k].slice(), last = labels.pop();
                return labels.join(', ') + ' and ' + last + ' are the same question. Change or remove the extra ' + (labels.length > 1 ? 'copies' : 'copy') + '.';
            });
        }

        // Marks each card that repeats another: red when it's the same question, amber when nearly.
        function refreshDuplicateBadges() {
            var items = liveExamItems();
            items.forEach(function(item, i) {
                var el = document.getElementById('dup-' + item.cardId);
                if (!el) return;
                var exact = null, similar = null;
                for (var j = 0; j < items.length && !exact; j++) {
                    if (j === i) continue;
                    var kind = compareQuestionTexts(item, items[j]);
                    if (kind === 'exact') exact = items[j].label;
                    else if (kind === 'similar' && !similar) similar = items[j].label;
                }
                el.innerHTML = exact
                    ? '<span class="dup-exact" title="The exam can\'t be saved or finalized with the same question twice.">Same as ' + exact + '</span>'
                    : (similar ? '<span class="dup-similar" title="Nearly the same wording. Check that this isn\'t a repeat.">Similar to ' + similar + '</span>' : '');
            });
        }

        var duplicateBadgeTimer = null;
        function scheduleDuplicateBadges() {
            clearTimeout(duplicateBadgeTimer);
            duplicateBadgeTimer = setTimeout(refreshDuplicateBadges, 300);
        }

        // How many more items a topic can take, or null when there's no TOS target.
        function topicRemaining(topicName) {
            var targets = topicTargetMap();
            if (!targets || !targets.hasOwnProperty(topicName)) return null;
            return Math.max(0, targets[topicName] - countExistingForTopic(topicName));
        }

        // A question the instructor added but hasn't started: no wording, answers untouched.
        function isBlankQuestion(q) {
            return q.type !== 'case-analysis' && !(q.children || []).length &&
                !normalizeQuestionText(q.question_text) && !/<img/i.test(q.question_text || '') &&
                JSON.stringify(q.options || null) === JSON.stringify(defaultOptionsFor(q.type));
        }

        // The blanks in a section that AI questions for a topic fill first, top to bottom. A
        // blank already set to another topic stays open for that topic.
        function fillableBlanks(secId, topicName) {
            var sec = findSection(secId);
            return (sec ? sec.questions || [] : []).filter(function(q) {
                return isBlankQuestion(q) && (!q.topic || q.topic === topicName);
            });
        }

        // This topic's blanks in the section. They count as items already, but filling them
        // adds none, so they don't use up what the TOS still allows.
        function topicBlanksIn(secId, topicName) {
            return fillableBlanks(secId, topicName).filter(function(q) { return q.topic === topicName; }).length;
        }

        function aiGenRemaining(topicName) {
            var remaining = topicRemaining(topicName);
            return remaining === null ? null : remaining + topicBlanksIn(aiGenTarget, topicName);
        }

        async function submitAiGen() {
            var topicId = document.getElementById('ai-gen-topic').value;
            var type = document.getElementById('ai-gen-type').value;
            var countInput = document.getElementById('ai-gen-count');
            var count = wholeNumber(countInput.value, 1, Number(countInput.max) || 10);
            var errBox = document.getElementById('ai-gen-error');
            errBox.style.display = 'none';

            if (count === null) {
                errBox.textContent = 'How many items must be a whole number from 1 to ' + (Number(countInput.max) || 10) + ', with no decimals (for example 3, not 2.5).';
                errBox.style.display = 'block';
                countInput.focus();
                return;
            }

            if (!topicId) {
                errBox.textContent = 'Please select a topic.';
                errBox.style.display = 'block';
                return;
            }

            var byAssignment = TOPICS_BY_ASSIGNMENT[currentExam.program_assignment_id] || {};
            var topics = byAssignment[currentExam.grading_period] || [];
            var topicRow = topics.find(function(t) { return String(t.id) === String(topicId); });
            var topicBlanks = topicRow ? topicBlanksIn(aiGenTarget, topicRow.topic) : 0;
            var existingCount = topicRow ? countExistingForTopic(topicRow.topic) - topicBlanks : 0;
            var remaining = topicRow ? aiGenRemaining(topicRow.topic) : null;
            if (remaining !== null && count > remaining) {
                errBox.textContent = remaining === 0
                    ? 'This topic already has all its questions set in the TOS.'
                    : 'This topic needs only ' + remaining + ' more ' + (remaining === 1 ? 'question' : 'questions') + '. Generate ' + remaining + ' or fewer.';
                errBox.style.display = 'block';
                return;
            }

            // The TOS test this section stands for, and this topic's questions already in it.
            var aiPartLevels = { levels: null, existing: 0 };
            var partLevelsBySection = sectionPartLevels();
            if (partLevelsBySection && topicRow) {
                var secIndex = currentExam.sections.findIndex(function(sct) { return String(sct.id) === String(aiGenTarget); });
                if (secIndex >= 0) {
                    aiPartLevels.levels = partLevelsBySection[secIndex];
                    (function walk(list) { (list || []).forEach(function(q) { if (q.type !== 'case-analysis' && q.topic === topicRow.topic) aiPartLevels.existing++; walk(q.children); }); })(currentExam.sections[secIndex].questions);
                }
            }

            var btn = document.getElementById('ai-gen-submit');
            btn.disabled = true;
            btn.textContent = 'Generating…';

            try {
                var result = await api('/faculty/exam-generator/generate-questions', {
                    method: 'POST',
                    body: {
                        course_topic_id: topicId,
                        type: type,
                        count: count,
                        existing_count: existingCount,
                        target_items: currentExam.target_items || null,
                        part_levels: aiPartLevels.levels,
                        part_existing_count: Math.max(0, aiPartLevels.existing - topicBlanks),
                        existing_questions: liveExamItems()
                            .filter(function(i) { return i.norm; })
                            .sort(function(a, b) { return (b.q.topic === (topicRow && topicRow.topic)) - (a.q.topic === (topicRow && topicRow.topic)); })
                            .map(function(i) { return i.q.question_text; })
                    }
                });
                var sec = findSection(aiGenTarget);
                if (sec) {
                    var blanks = fillableBlanks(aiGenTarget, topicRow ? topicRow.topic : null);
                    result.questions.forEach(function(q, i) {
                        if (blanks[i]) {
                            Object.assign(blanks[i], { type: q.type, topic: q.topic, question_text: q.question_text, options: q.options });
                            return;
                        }
                        sec.questions.push({
                            type: q.type, topic: q.topic, question_text: q.question_text,
                            points: q.points, options: q.options, children: []
                        });
                    });
                    renderEB();
                }
                closeAiGenModal();
                if (result.skipped > 0) {
                    showToast(result.skipped + ' generated ' + (result.skipped === 1 ? 'question was' : 'questions were') + ' skipped because ' + (result.skipped === 1 ? 'it repeats' : 'they repeat') + ' a question already in the exam.', 'info');
                } else if (result.questions.length < count) {
                    showToast('Only ' + result.questions.length + ' of ' + count + ' questions could be written. Generate again for the rest.', 'info');
                }
            } catch (e) {
                errBox.textContent = window.humanizeMessage(e.message);
                errBox.style.display = 'block';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Generate';
            }
        }

        function addQuestion(type) {
            closeQTypeModal();
            var sec = findSection(qtypeTarget.secId);
            if (!sec) return;

            if (qtypeTarget.qi !== null && type === 'case-analysis') {
                showToast('A Case Analysis sub-question cannot itself be a Case Analysis.', 'error');
                return;
            }

            var newQ = { type: type, topic: null, question_text: '', points: 1, options: defaultOptionsFor(type), children: [] };

            if (qtypeTarget.qi === null) {
                sec.questions.push(newQ);
            } else {
                var parent = sec.questions[qtypeTarget.qi];
                if (!parent.children) parent.children = [];
                parent.children.push(newQ);
            }
            renderEB();
        }

        // ══════════════════════════════
        // SAVE / PREVIEW / FINALIZE
        // ══════════════════════════════
        function serializeQuestion(q) {
            return {
                type: q.type,
                topic: q.topic || null,
                question_text: q.question_text || '',
                points: q.points || 1,
                options: q.options || null,
                // Whatever Bloom's Level is currently known for this question (from a
                // manual pick, AI generation, or a previous save) — sent so it's preserved
                // instead of silently re-derived. A genuinely new/never-classified question
                // has none yet, so the server auto-resolves it from the TOS the first time.
                bloom_level: q.bloom_level || null,
                bank_archived_at: q.bank_archived_at || null,
                children: (q.children || []).map(serializeQuestion)
            };
        }

        // silent: only speaks up when the save fails. Returns whether it saved.
        async function saveExam(silent) {
            if (!currentExam) return false;
            var overIssues = tosCountIssues(false);
            if (overIssues.length) {
                openSaveResult(false, "The exam doesn't match its TOS:\n" + overIssues.join('\n'));
                return false;
            }
            var repeated = exactDuplicateIssues();
            if (repeated.length) {
                openSaveResult(false, 'The exam has repeated questions:\n' + repeated.join('\n'));
                return false;
            }
            var body = {
                title: document.getElementById('eb-title-input').value,
                duration_minutes: currentExam.duration_minutes || null,
                restart_numbering: !!currentExam.restart_numbering,
                archived: currentExam.archived_questions || [],
                sections: currentExam.sections.map(function(sec) {
                    return {
                        title: sec.title,
                        instructions: sec.instructions,
                        questions: (sec.questions || []).map(serializeQuestion)
                    };
                })
            };

            try {
                currentExam = await api('/faculty/exam-generator/' + currentExam.id, { method: 'PUT', body: body });
                currentExam.sections.forEach(function(sec) {
                    (sec.questions || []).forEach(function(q) { if (!q.children) q.children = []; });
                });
                renderEB();
                await refreshTosProgress();
                if (!silent) openSaveResult(true, 'Exam saved successfully.');
                return true;
            } catch (e) {
                openSaveResult(false, 'Save failed: ' + e.message);
                return false;
            }
        }

        // Saves first, so the TOS counts the questions on screen. The Bloom's levels and the
        // download only appear when the exam is complete; until then it says what's missing.
        async function openExamTos() {
            if (!(await saveExam(true))) return;
            await showExamTos(currentExam.id, false);
        }

        // A co-instructor's exam for a course this faculty also teaches: view its TOS only.
        async function openSharedTos(examId) {
            await showExamTos(examId, true);
        }

        async function showExamTos(examId, shared) {
            var tos;
            try {
                tos = await api('/faculty/exam-generator/' + examId + '/tos');
            } catch (e) {
                if (shared) showToast(e.message, 'error'); else openSaveResult(false, e.message);
                return;
            }

            var ready = tos.issues.length === 0;
            var issues = document.getElementById('exam-tos-issues');
            issues.style.display = ready ? 'none' : 'block';
            issues.textContent = ready ? '' : (shared ? (tos.made_by || 'Your co-instructor') + ' is still finishing this exam:\n' : 'Finish these to complete the TOS:\n') + tos.issues.join('\n');
            var who = (tos.instructors || []).length > 1 ? ' Instructors on it: ' + tos.instructors.join(', ') + '.' : '';
            document.getElementById('exam-tos-note').textContent = (shared ? 'Made by ' + (tos.made_by || 'your co-instructor') + ', your co-instructor. ' : '')
                + (ready ? 'Shown exactly as it downloads, with the header and footer from System CMS → Document Layouts.' : 'The printed TOS appears here once the exam is complete.') + who;
            var box = document.getElementById('exam-tos-table');
            var tableHtml = '<div class="pv-plain">' + tosTableHtml(tos, ready) + '</div>';
            var download = document.getElementById('exam-tos-download');
            download.style.display = ready ? '' : 'none';
            download.href = '/faculty/exam-generator/' + examId + '/tos/download';
            var run = ++tosPreviewRun;
            box.innerHTML = ready ? '<div class="pv-loading"><div class="spin"></div>Preparing the TOS as it will download…</div>' : tableHtml;
            document.getElementById('exam-tos-overlay').classList.add('open');
            if (!ready) return;
            try {
                await renderDocxInto(box, '/faculty/exam-generator/' + examId + '/tos/preview/file', function() { return run === tosPreviewRun; });
            } catch (e) {
                if (run !== tosPreviewRun) return;
                box.innerHTML = '<div class="pv-warn">The print layout could not be shown here (' + escapeHtml(e.message) + '). This is the TOS without the header and footer; the download has them.</div>' + tableHtml;
            }
        }
        var tosPreviewRun = 0;
        function closeExamTos() { tosPreviewRun++; document.getElementById('exam-tos-overlay').classList.remove('open'); }
        document.getElementById('exam-tos-overlay').addEventListener('click', function(e) { if (e.target === this) closeExamTos(); });

        function openSaveResult(success, message) {
            document.getElementById('save-result-title').textContent = success ? '✓ Exam saved' : '⚠️ Save failed';
            document.getElementById('save-result-message').textContent = message;
            document.getElementById('save-result-overlay').classList.add('open');
        }
        function closeSaveResult() { document.getElementById('save-result-overlay').classList.remove('open'); }
        document.getElementById('save-result-overlay').addEventListener('click', function(e) { if (e.target === this) closeSaveResult(); });

        // "Start each test at number 1": redraws the numbers now; saved with the exam.
        function setRestartNumbering(on) {
            if (!currentExam) return;
            currentExam.restart_numbering = !!on;
            renderEB();
        }

        function toRoman(n) { return ['I','II','III','IV','V','VI','VII','VIII'][n - 1] || n; }

        function previewOptionsHtml(q) {
            var o = q.options || {};
            if (q.type === 'mc-single') {
                return '<div style="margin-top:4px;">' + (o.choices || []).map(function(c, i) { return '<div>' + String.fromCharCode(97 + i) + '. ' + escapeHtml(c) + '</div>'; }).join('') + '</div>';
            }
            if (q.type === 'true-false' || q.type === 'modified-true-false') {
                return '<div style="margin-top:4px;">_____ (True / False)</div>';
            }
            if (q.type === 'matching') {
                var left = o.left || [], right = o.right || [];
                return '<div style="display:flex;gap:20px;margin-top:4px;"><div>' +
                    left.map(function(l, i) { return (i + 1) + '. ' + escapeHtml(l); }).join('<br>') +
                    '</div><div>' + right.map(function(r, i) { return String.fromCharCode(97 + i) + '. ' + escapeHtml(r); }).join('<br>') + '</div></div>';
            }
            return '';
        }

        // The preview is the real .docx the download makes (same builder, same Print
        // Settings, same System CMS header and footer), drawn in the modal as pages.
        // The exam is saved first so the file has what's on screen.
        var previewKind = 'exam';
        var previewRun = 0;
        var docxLib = null;
        function loadScript(src) {
            return new Promise(function(resolve, reject) {
                var s = document.createElement('script');
                s.src = src; s.onload = resolve; s.onerror = function() { reject(new Error('Could not load ' + src)); };
                document.head.appendChild(s);
            });
        }
        function loadDocxPreview() {
            if (!docxLib) {
                docxLib = loadScript('https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js')
                    .then(function() { return loadScript('https://cdn.jsdelivr.net/npm/docx-preview@0.4.1/dist/docx-preview.min.js'); })
                    .catch(function(e) { docxLib = null; throw e; });
            }
            return docxLib;
        }

        async function previewExam(kind) {
            previewKind = kind === 'answer-key' ? 'answer-key' : 'exam';
            ['exam', 'answer-key'].forEach(function(k) {
                var b = document.getElementById('pv-kind-' + k);
                b.classList.toggle('on', k === previewKind);
                b.setAttribute('aria-selected', k === previewKind ? 'true' : 'false');
            });
            var bodyEl = document.getElementById('preview-body');
            if (!currentExam || currentExam.sections.length === 0) {
                previewPlain();
                return;
            }
            var run = ++previewRun;
            bodyEl.innerHTML = '<div class="pv-loading"><div class="spin"></div>Preparing the ' + (previewKind === 'exam' ? 'exam' : 'answer key') + ' as it will download…</div>';
            document.getElementById('preview-overlay').classList.add('open');

            // A finalized exam can't change, so there's nothing to save.
            if (currentExam.status !== 'finalized' && !(await saveExam(true))) {
                closePreview();
                return;
            }
            try {
                await renderDocxInto(bodyEl, '/faculty/exam-generator/' + currentExam.id + '/preview/file?kind=' + previewKind, function() { return run === previewRun; });
            } catch (e) {
                if (run !== previewRun) return;
                previewPlain('The print layout could not be shown here (' + e.message + '). This is a simple preview without the header and footer — use “⤢ Full page” to see the printed version.');
            }
        }

        // Draws a generated file into box as printed pages. stillWanted() says whether the
        // result is still needed (the person may have moved on). First choice is the PDF
        // the document editor service makes from the Word file: the exact pages Word
        // would print. Without that service, the Word file is drawn in the browser.
        var PRINT_PDF = @json(\App\Services\OnlyOffice::isConfigured());
        var pdfLib = null;
        function loadPdfJs() {
            if (!pdfLib) {
                pdfLib = loadScript('https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js').then(function() {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    return window.pdfjsLib;
                }).catch(function(e) { pdfLib = null; throw e; });
            }
            return pdfLib;
        }

        async function renderDocxInto(box, url, stillWanted) {
            if (PRINT_PDF) {
                try {
                    if (await renderPdfInto(box, url, stillWanted) !== false) return;
                } catch (e) { /* falls back to drawing the Word file */ }
                if (!stillWanted()) return;
            }
            await drawDocxInto(box, url, stillWanted);
        }

        async function renderPdfInto(box, url, stillWanted) {
            var results = await Promise.all([
                loadPdfJs(),
                fetch(url + (url.indexOf('?') < 0 ? '?' : '&') + 'format=pdf&t=' + Date.now(), { credentials: 'same-origin' })
            ]);
            var res = results[1];
            if (!res.ok || (res.headers.get('Content-Type') || '').indexOf('pdf') < 0) return false;
            var data = await res.arrayBuffer();
            if (!stillWanted()) return;
            var pdf = await results[0].getDocument({ data: data }).promise;
            var holder = document.createElement('div');
            holder.className = 'pv-pdf';
            var room = Math.max(280, box.clientWidth - 32);
            var ratio = window.devicePixelRatio || 1;
            for (var n = 1; n <= pdf.numPages; n++) {
                var page = await pdf.getPage(n);
                var base = page.getViewport({ scale: 1 });
                var scale = Math.min(room / base.width, 1.4);
                var view = page.getViewport({ scale: scale * ratio });
                var canvas = document.createElement('canvas');
                canvas.width = Math.floor(view.width);
                canvas.height = Math.floor(view.height);
                canvas.style.width = Math.floor(base.width * scale) + 'px';
                canvas.style.height = Math.floor(base.height * scale) + 'px';
                canvas.setAttribute('role', 'img');
                canvas.setAttribute('aria-label', 'Page ' + n + ' of ' + pdf.numPages);
                await page.render({ canvasContext: canvas.getContext('2d'), viewport: view }).promise;
                if (!stillWanted()) return;
                holder.appendChild(canvas);
            }
            box.innerHTML = '';
            box.appendChild(holder);
            box.scrollTop = 0;
        }

        async function drawDocxInto(box, url, stillWanted) {
            var results = await Promise.all([
                loadDocxPreview(),
                fetch(url + (url.indexOf('?') < 0 ? '?' : '&') + 't=' + Date.now(), { credentials: 'same-origin' })
            ]);
            var res = results[1];
            if (!res.ok) throw new Error('HTTP ' + res.status);
            var blob = await res.blob();
            if (!stillWanted()) return;
            var holder = document.createElement('div');
            await window.docx.renderAsync(blob, holder, null, { inWrapper: true, ignoreLastRenderedPageBreak: false, renderHeaders: true, renderFooters: true, experimental: true });
            if (!stillWanted()) return;
            box.innerHTML = '';
            box.appendChild(holder);
            paginatePreview(holder, await keepWithNext(blob));
            fillPageNumbers(holder);
            fitPreview(holder);
            box.scrollTop = 0;
        }

        // The drawn file is one long sheet; Word splits it into pages when it opens.
        // Here it's split the same way: each page is the paper's height and gets the
        // header and footer, like the printed exam. Paragraphs marked "keep with next"
        // in the file (a question and its choices) move to the next page together, as
        // in Word. A part taller than a page (a long table) stays whole.
        function paginatePreview(holder, keep) {
            var offset = 0; // keep[] runs over the whole file; each section takes its share
            holder.querySelectorAll('section.docx').forEach(function(sec) {
                var article = sec.querySelector(':scope > article');
                var kids = article ? Array.prototype.slice.call(article.children) : [];
                var base = offset;
                offset += kids.length;
                var pageH = parseFloat(getComputedStyle(sec).minHeight) || 0;
                if (!kids.length || !pageH || sec.offsetHeight <= pageH + 2) return;
                var room = pageH - (sec.offsetHeight - article.offsetHeight) - 4;
                if (room < 200) return;

                var tops = kids.map(function(el) { return el.offsetTop; });
                var bottoms = kids.map(function(el, i) { return tops[i] + el.offsetHeight; });
                var kept = function(i) { return !!(keep && keep[base + i]); };
                var starts = [0], s = 0;
                for (var i = 0; i < kids.length; i++) {
                    if (i > s && bottoms[i] - tops[s] > room) {
                        var j = i;
                        while (j > s && kept(j - 1)) j--;
                        if (j === s) j = i; // the whole page is one block: split where it overflows
                        starts.push(j);
                        s = j;
                    }
                }
                if (starts.length < 2) return;

                var header = sec.querySelector(':scope > header'), footer = sec.querySelector(':scope > footer');
                starts.forEach(function(from, n) {
                    var page = sec.cloneNode(false), body = article.cloneNode(false);
                    if (header) page.appendChild(header.cloneNode(true));
                    kids.slice(from, starts[n + 1] || kids.length).forEach(function(el) { body.appendChild(el); });
                    page.appendChild(body);
                    if (footer) page.appendChild(footer.cloneNode(true));
                    page.style.height = pageH + 'px';
                    sec.parentNode.insertBefore(page, sec);
                });
                sec.remove();
            });
        }

        // Which top-level paragraphs of the file say "keep with next", in file order.
        // Null if it can't be read; the pages are then split only by height.
        async function keepWithNext(blob) {
            try {
                var zip = await window.JSZip.loadAsync(blob);
                var xml = new DOMParser().parseFromString(await zip.file('word/document.xml').async('string'), 'application/xml');
                var body = xml.getElementsByTagName('w:body')[0];
                return Array.prototype.filter.call(body.children, function(el) { return el.tagName !== 'w:sectPr'; }).map(function(el) {
                    if (el.tagName !== 'w:p') return false;
                    var k = el.getElementsByTagName('w:keepNext')[0];
                    return !!k && !/^(0|false)$/.test(k.getAttribute('w:val') || '');
                });
            } catch (e) {
                return null;
            }
        }

        // On a narrow screen the pages are shrunk to fit instead of cut off.
        function fitPreview(holder) {
            var page = holder.querySelector('section.docx');
            if (!page) return;
            var room = holder.parentNode.clientWidth - 32;
            if (page.offsetWidth > room) holder.style.zoom = (room / page.offsetWidth).toFixed(3);
        }

        // Word fills the footer's "Page X of Y" when it opens the file; the preview
        // can't, so the numbers are written in from the drawn pages. A page drawn taller
        // than the paper holds several printed pages, so it gets "#" instead of a guess.
        function fillPageNumbers(holder) {
            var pages = holder.querySelectorAll('section.docx');
            pages.forEach(function(page, i) {
                var tall = page.scrollHeight > (parseFloat(page.style.minHeight) || 0) * 1.37 + 20; // in px vs pt
                page.querySelectorAll('footer p').forEach(function(p) {
                    if (!/^\s*Page\s+of\s*$/.test(p.textContent)) return;
                    var label = tall ? 'Page # of #' : 'Page ' + (i + 1) + ' of ' + pages.length;
                    var spans = p.querySelectorAll('span');
                    if (!spans.length) { p.textContent = label; return; }
                    spans[0].textContent = label;
                    for (var s = 1; s < spans.length; s++) spans[s].textContent = '';
                });
            });
        }

        // Simple text-only preview, used when there's nothing yet or the file can't be drawn.
        function previewPlain(warning) {
            if (!currentExam || currentExam.sections.length === 0) {
                document.getElementById('preview-body').innerHTML =
                    '<div style="text-align:center;padding:40px 20px;color:#999;font-family:Arial, sans-serif;">' +
                        '<div style="font-size:28px;margin-bottom:10px;">📄</div>' +
                        '<div style="font-size:13px;">No sections to preview yet.<br>Add sections and questions first.</div>' +
                    '</div>';
                document.getElementById('preview-overlay').classList.add('open');
                return;
            }
            // Shown in the exam's own Print Settings font and size (1pt = 1.333px).
            var printFont = currentExam.print_font || EXAM_PRINT_DEFAULTS.font;
            var printSize = (currentExam.print_font_size || EXAM_PRINT_DEFAULTS.size) * 4 / 3;
            var html = '<div style="max-width:700px;margin:0 auto;font-family:&quot;' + escapeHtml(printFont) + '&quot;, sans-serif;font-size:' + printSize + 'px;">' +
                '<div style="text-align:center;margin-bottom:20px;">' +
                    '<div style="font-weight:700;font-size:1.25em;">' + escapeHtml(currentExam.program_assignment.course.title) + '</div>' +
                    '<div style="font-size:1em;color:#555;">' + escapeHtml(currentExam.title) + ' — ' + currentExam.grading_period + ' Examination</div>' +
                    '<div style="font-size:0.9em;color:#888;">Name: _______________________  Score: _______</div>' +
                '</div>';

            // Numbers must run continuously across sections (Test 1 ending at 30 means
            // Test 2 starts at 31) — each section's <ol> starts at this running count
            // instead of letting the browser restart it at 1 per list.
            var previewGlobalNum = 1;
            currentExam.sections.forEach(function(sec, si) {
                if (currentExam.restart_numbering) previewGlobalNum = 1;
                html += '<div style="margin-bottom:20px;">' +
                    '<div style="font-weight:700;font-size:1.05em;margin-bottom:4px;">Test ' + toRoman(si + 1) + ' — ' + escapeHtml(sec.title) + '</div>' +
                    (sec.instructions ? '<div style="font-style:italic;font-size:0.95em;color:#666;margin-bottom:8px;">' + escapeHtml(sec.instructions) + '</div>' : '') +
                    '<ol start="' + previewGlobalNum + '" style="font-size:1em;padding-left:20px;">';
                (sec.questions || []).forEach(function(q) {
                    previewGlobalNum++;
                    html += '<li style="margin-bottom:8px;">' + escapeHtml(q.question_text || '(no question text)') +
                        previewOptionsHtml(q) +
                        (q.children && q.children.length ? '<ol type="a" style="margin-top:6px;">' + q.children.map(function(c) {
                            return '<li style="margin-bottom:6px;">' + escapeHtml(c.question_text || '') + previewOptionsHtml(c) + '</li>';
                        }).join('') + '</ol>' : '') +
                    '</li>';
                });
                html += '</ol></div>';
            });
            html += '</div>';

            document.getElementById('preview-body').innerHTML = (warning ? '<div class="pv-warn">' + escapeHtml(warning) + '</div>' : '') + '<div class="pv-plain">' + html + '</div>';
            document.getElementById('preview-overlay').classList.add('open');
        }
        // Saves first so the preview shows what's on screen, then opens the printed
        // version in a new tab. Works for drafts too; only downloading needs Finalize.
        // The full-page preview opens in this tab; its Back button returns here with
        // the same exam open again.
        async function openPrintPreview(kind) {
            if (!currentExam) return;
            if (!(await saveExam(true))) return;
            var back = '/faculty/exam-generator?exam=' + currentExam.id;
            window.location.href = '/faculty/exam-generator/' + currentExam.id + '/preview?kind=' + kind + '&back=' + encodeURIComponent(back);
        }
        function closePreview() { previewRun++; document.getElementById('preview-overlay').classList.remove('open'); }
        document.getElementById('preview-overlay').addEventListener('click', function(e) { if (e.target === this) closePreview(); });

        // ── Download Options (font, size, paper, layout) ──
        var downloadKind = 'exam';

        function openDownloadOptions(kind) {
            if (!currentExam) return;
            if (kind !== 'settings' && !currentExam.finalized_at && currentExam.status !== 'finalized') return;
            downloadKind = kind;
            document.getElementById('download-options-title').textContent = kind === 'settings' ? 'Print Settings' : (kind === 'exam' ? 'Download Exam' : 'Download Answer Key');
            document.getElementById('download-options-sub').textContent = kind === 'settings'
                ? 'How this exam and its answer key will print. Print Preview and the download both follow these settings.'
                : 'The file comes with the CBMA header and footer. Your choice is saved for this exam, so the exam and its answer key match.';
            document.getElementById('download-options-submit').textContent = kind === 'settings' ? 'Save' : '⬇ Download';
            document.getElementById('dl-font').value = currentExam.print_font || EXAM_PRINT_DEFAULTS.font;
            document.getElementById('dl-size').value = String(currentExam.print_font_size || EXAM_PRINT_DEFAULTS.size);
            document.getElementById('dl-paper').value = currentExam.print_paper || EXAM_PRINT_DEFAULTS.paper;
            document.getElementById('dl-layout').value = currentExam.print_layout || EXAM_PRINT_DEFAULTS.layout;
            // The answer key has one layout, so the choice only shows for the exam.
            document.getElementById('dl-layout-field').style.display = kind === 'answer-key' ? 'none' : '';
            updateDownloadPreview();
            document.getElementById('download-options-overlay').classList.add('open');
        }
        function closeDownloadOptions() { document.getElementById('download-options-overlay').classList.remove('open'); }
        document.getElementById('download-options-overlay').addEventListener('click', function(e) { if (e.target === this) closeDownloadOptions(); });

        // Points are shown at their printed size (1pt = 1.333px).
        function updateDownloadPreview() {
            var box = document.getElementById('dl-preview');
            box.style.fontFamily = '"' + document.getElementById('dl-font').value + '", sans-serif';
            box.style.fontSize = (parseInt(document.getElementById('dl-size').value, 10) * 4 / 3) + 'px';
            var layout = document.getElementById('dl-layout');
            document.getElementById('dl-layout-hint').textContent = layout.options[layout.selectedIndex].dataset.hint;
        }

        function confirmDownload() {
            var font = document.getElementById('dl-font').value;
            var size = document.getElementById('dl-size').value;
            var paper = document.getElementById('dl-paper').value;
            var layout = document.getElementById('dl-layout').value;
            currentExam.print_layout = layout;
            currentExam.print_font = font;
            currentExam.print_font_size = parseInt(size, 10);
            currentExam.print_paper = paper;
            if (downloadKind === 'settings') {
                var button = document.getElementById('download-options-submit');
                button.disabled = true;
                api('/faculty/exam-generator/' + currentExam.id + '/print-options', { method: 'POST', body: { font: font, size: parseInt(size, 10), paper: paper, layout: layout } })
                    .then(function(res) { closeDownloadOptions(); showToast(res.message || 'Print settings saved.', 'success'); })
                    .catch(function(e) { showToast(e.message, 'error'); })
                    .finally(function() { button.disabled = false; });
                return;
            }
            closeDownloadOptions();
            window.location.href = '/faculty/exam-generator/' + currentExam.id + '/' + downloadKind +
                '?font=' + encodeURIComponent(font) + '&size=' + encodeURIComponent(size) + '&paper=' + encodeURIComponent(paper) + '&layout=' + encodeURIComponent(layout);
        }

        function finalizeExam() {
            if (!currentExam) return;
            var errorEl = document.getElementById('finalize-error');
            var issues = tosCountIssues(true).concat(exactDuplicateIssues());
            errorEl.style.display = issues.length ? 'block' : 'none';
            errorEl.textContent = issues.length ? 'This exam isn\'t ready to finalize yet:\n' + issues.join('\n') : '';
            document.getElementById('finalize-confirm-btn').disabled = issues.length > 0;
            document.getElementById('finalize-confirm-overlay').classList.add('open');
        }
        function closeFinalizeConfirm() { document.getElementById('finalize-confirm-overlay').classList.remove('open'); }
        document.getElementById('finalize-confirm-overlay').addEventListener('click', function(e) { if (e.target === this) closeFinalizeConfirm(); });

        async function confirmFinalize() {
            if (!currentExam) return;
            var errorEl = document.getElementById('finalize-error');
            errorEl.style.display = 'none';

            try {
                var res = await fetch('/faculty/exam-generator/' + currentExam.id + '/finalize', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    var err = await res.json().catch(function () { return {}; });
                    throw new Error(err.message || ('Request failed (' + res.status + ')'));
                }
            } catch (e) {
                errorEl.textContent = window.humanizeMessage(e.message);
                errorEl.style.display = 'block';
                return;
            }

            closeFinalizeConfirm();
            await loadExam(currentExam.id);
        }

        // ══════════════════════════════
        // LIVE TOS PROGRESS (actual vs. target)
        // ══════════════════════════════
        // Live: counted from the builder as it is now (saved or not), so it updates the
        // moment a question is added, removed, or moved to another topic.
        async function refreshTosProgress() { renderTosProgress(); }

        function renderTosProgress() {
            var container = document.getElementById('eb-tos-progress');
            if (!container) return;
            var target = examTosTargetCache;
            if (!currentExam || !currentExam.target_items || !target) { container.innerHTML = ''; return; }

            var live = liveTopicCounts();
            var total = 0;
            Object.keys(live.counts).forEach(function(k) { total += live.counts[k]; });
            total += live.untagged;

            var rows = (target.topics || []).map(function(t) {
                var have = live.counts[t.topic] || 0;
                var over = have - t.target_items;
                var color = over > 0 ? '#dc2626' : (have === t.target_items ? '#16a34a' : '#0f2557');
                var filled = t.target_items > 0 ? Math.min(100, have / t.target_items * 100) : 0;

                return '<div style="padding:7px 0;">' +
                    '<div style="display:flex;justify-content:space-between;gap:8px;font-size:11.5px;margin-bottom:4px;">' +
                        '<span style="overflow-wrap:anywhere;">' + escapeHtml(t.topic) + '</span>' +
                        '<span style="color:' + (have === 0 ? '#888' : color) + ';white-space:nowrap;font-weight:' + (over > 0 || have === t.target_items ? '700' : '400') + ';">' +
                            have + ' / ' + t.target_items + ' items' + (over > 0 ? ' — ' + over + ' over' : '') +
                        '</span>' +
                    '</div>' +
                    '<div style="height:5px;background:#eceef3;border-radius:3px;overflow:hidden;"><div style="height:100%;width:' + filled + '%;background:' + color + ';border-radius:3px;"></div></div>' +
                '</div>';
            }).join('');

            var extra = '';
            if (live.untagged > 0) {
                extra += '<div style="padding:6px 0;font-size:11px;color:#c2410c;">' + live.untagged + (live.untagged === 1 ? ' question has' : ' questions have') + ' no topic yet — it isn\'t counted toward the TOS.</div>';
            }
            Object.keys(live.counts).forEach(function(topic) {
                if (!(target.topics || []).some(function(t) { return t.topic === topic; })) {
                    extra += '<div style="padding:6px 0;font-size:11px;color:#dc2626;">"' + escapeHtml(topic) + '" is not a topic in this TOS (' + live.counts[topic] + ').</div>';
                }
            });

            var partsHtml = '';
            var parts = target.parts || [];
            if (parts.length > 1 && parts.length === currentExam.sections.length) {
                partsHtml = '<div style="padding:6px 0 8px;border-bottom:1px solid #f0f0f0;font-size:11px;">' + parts.map(function(p, i) {
                    var sec = currentExam.sections[i], have = 0;
                    (function walk(list) { (list || []).forEach(function(q) { if (q.type !== 'case-analysis') have++; walk(q.children); }); })(sec.questions);
                    var hasTarget = p.items !== undefined;
                    var color = !hasTarget ? '#555' : (have === p.items ? '#16a34a' : (have > p.items ? '#dc2626' : '#555'));
                    return '<div style="display:flex;justify-content:space-between;gap:8px;"><span>Test ' + p.roman + (p.label ? ' – ' + escapeHtml(p.label) : '') + '</span>' +
                        '<span style="color:' + color + ';white-space:nowrap;">' + have + (hasTarget ? ' / ' + p.items : '') + (have === 1 && !hasTarget ? ' item' : ' items') + '</span></div>';
                }).join('') + '</div>';
            }

            var totalColor = total === currentExam.target_items ? '#16a34a' : (total > currentExam.target_items ? '#dc2626' : 'inherit');
            container.innerHTML = '<div class="obe-section" style="margin-bottom:12px;">' +
                '<div class="obe-header"><span class="obe-title">TOS Progress — <span style="color:' + totalColor + ';">' + total + ' / ' + currentExam.target_items + ' total items</span></span></div>' +
                '<div style="font-size:10.5px;color:#888;margin:4px 0 6px;">Updates as you build — unsaved questions are counted too. Each topic needs exactly its TOS count before the exam can be finalized.</div>' +
                partsHtml + rows + extra +
            '</div>';
        }

        // ══════════════════════════════
        // ITEM BANK
        // ══════════════════════════════
        var allBankItems = [];

        async function loadItemBank() {
            var courseId = document.getElementById('bank-course-select').value;
            var container = document.getElementById('bank-items-container');
            var topicSelect = document.getElementById('bank-topic-select');
            var bloomSelect = document.getElementById('bank-bloom-select');
            if (!courseId) return;

            container.innerHTML = '<div class="tab-empty">Loading…</div>';
            topicSelect.disabled = true;
            bloomSelect.disabled = true;
            bloomSelect.value = '';

            try {
                allBankItems = await api('/faculty/exam-generator/item-bank?course_id=' + courseId + (bankShowingArchived() ? '&archived=1' : ''));
                bankSelected = {};
            } catch (e) {
                container.innerHTML = '<div class="tab-empty" style="color:#ef4444;">' + escapeHtml(e.message) + '</div>';
                return;
            }

            // Topic options depend on what's actually in this subject's items —
            // rebuilt every time the subject changes instead of listing every
            // topic across every subject.
            var topics = Array.from(new Set(allBankItems.map(function(i) { return i.topic; }).filter(Boolean))).sort();
            topicSelect.innerHTML = '<option value="">All Topics</option>' +
                topics.map(function(t) { return '<option value="' + escapeAttr(t) + '">' + escapeHtml(t) + '</option>'; }).join('');
            topicSelect.value = '';
            topicSelect.disabled = allBankItems.length === 0;
            bloomSelect.disabled = allBankItems.length === 0;

            renderBankItems();
        }

        // ── Item Bank bulk Archive / Restore ──
        var bankSelected = {};

        function bankShowingArchived() { return document.getElementById('bank-show-archived').checked; }

        function shownBankItems() {
            var topicFilter = document.getElementById('bank-topic-select').value;
            var bloomFilter = document.getElementById('bank-bloom-select').value;
            return allBankItems.filter(function(item) {
                return (!topicFilter || item.topic === topicFilter) && (!bloomFilter || item.bloom_level === bloomFilter);
            });
        }

        function refreshBankToolbar() {
            var shown = shownBankItems();
            var ids = Object.keys(bankSelected).filter(function(id) { return bankSelected[id]; });
            var archived = bankShowingArchived();
            document.getElementById('bank-selected-count').textContent = ids.length + ' selected';
            var btn = document.getElementById('bank-archive-btn');
            btn.textContent = archived ? '↩ Restore selected' : '📦 Archive selected';
            btn.disabled = ids.length === 0;
            var all = document.getElementById('bank-select-all');
            all.checked = shown.length > 0 && shown.every(function(i) { return bankSelected[i.id]; });
            all.disabled = shown.length === 0;
        }

        function toggleBankItem(id, checked) {
            bankSelected[id] = checked;
            var card = document.querySelector('[data-bank-card="' + id + '"]');
            if (card) card.classList.toggle('is-selected', checked);
            refreshBankToolbar();
        }

        function selectAllBankItems(checked) {
            shownBankItems().forEach(function(i) { bankSelected[i.id] = checked; });
            renderBankItems();
        }

        function archiveSelectedBankItems() {
            var ids = Object.keys(bankSelected).filter(function(id) { return bankSelected[id]; }).map(Number);
            if (!ids.length) return;
            var archive = !bankShowingArchived();
            var noun = ids.length === 1 ? 'question' : 'questions';
            var message = archive
                ? 'Archive ' + ids.length + ' ' + noun + '? ' + (ids.length === 1 ? 'It' : 'They') + ' will no longer appear in the Item Bank, but will stay in ' + (ids.length === 1 ? 'its exam' : 'their exams') + '.'
                : 'Restore ' + ids.length + ' ' + noun + ' to the Item Bank?';
            confirmAction(message, async function() {
                try {
                    var result = await api('/faculty/exam-generator/item-bank/archive', { method: 'POST', body: { ids: ids, archived: archive } });
                    // The open exam may hold these same questions — keep its copy in step so
                    // saving it later doesn't undo the archive.
                    if (currentExam) {
                        var stamp = archive ? new Date().toISOString() : null;
                        currentExam.sections.forEach(function(sec) {
                            (sec.questions || []).forEach(function(q) { if (ids.indexOf(q.id) !== -1) q.bank_archived_at = stamp; });
                        });
                    }
                    showToast(result.message, 'success');
                    await loadItemBank();
                } catch (e) {
                    showToast(e.message, 'error');
                }
            }, { title: archive ? 'Archive selected questions?' : 'Restore selected questions?', confirmText: archive ? 'Archive' : 'Restore' });
        }

        function renderBankItems() {
            var container = document.getElementById('bank-items-container');
            document.getElementById('bank-toolbar').style.display = document.getElementById('bank-course-select').value ? 'flex' : 'none';

            if (allBankItems.length === 0) {
                container.innerHTML = bankShowingArchived()
                    ? '<div class="tab-empty"><div class="empty-icon">📦</div>No archived items for this subject.</div>'
                    : '<div class="tab-empty"><div class="empty-icon">🗃️</div>No reusable items yet for this subject. Add questions in the Exam Builder first.</div>';
                refreshBankToolbar();
                return;
            }

            var items = shownBankItems();

            if (items.length === 0) {
                container.innerHTML = '<div class="tab-empty">No items match this filter.</div>';
                refreshBankToolbar();
                return;
            }

            container.innerHTML = items.map(function(item) {
                var ct = QUESTION_TYPES[item.type] || {};
                var bloomLabel = item.bloom_level || ct.bloom;
                var archived = !!item.bank_archived_at;
                return '<div class="question-card' + (bankSelected[item.id] ? ' is-selected' : '') + '" data-bank-card="' + item.id + '" style="margin-bottom:10px;">' +
                    '<div class="q-header">' +
                    '<input type="checkbox" class="q-select" aria-label="Select this question"' + (bankSelected[item.id] ? ' checked' : '') + ' onchange="toggleBankItem(' + item.id + ', this.checked)">' +
                    '<div class="q-num" style="flex:1;">' + escapeHtml(item.question_text || '(Case Analysis scenario)') + '</div>' +
                    (archived
                        ? '<span class="bank-archived-tag">Archived</span>'
                        : '<button class="btn-q-action" data-bank-id="' + item.id + '" onclick="reuseBankItem(' + item.id + ')" title="Add to current exam" ' + (currentExam ? '' : 'disabled') + '>+ Add</button>') +
                    '</div>' +
                    '<div class="q-footer"><span class="q-type-label">' + (ct.label || item.type) + '</span>' +
                    (bloomLabel ? '<span class="q-blooms-badge">' + bloomLabel + '</span>' : '') +
                    (item.topic ? '<span class="q-type-label">' + escapeHtml(item.topic) + '</span>' : '') + '</div>' +
                '</div>';
            }).join('');
            refreshBankToolbar();
        }

        var bankAddQuestionId = null;

        function showBankAddError(message) {
            var el = document.getElementById('bank-add-error');
            el.textContent = message || '';
            el.style.display = message ? 'block' : 'none';
        }

        function reuseBankItem(questionId) {
            var item = allBankItems.find(function(i) { return i.id === questionId; });
            bankAddQuestionId = questionId;
            document.getElementById('bank-add-question').textContent = (item && item.question_text) || '(Case Analysis scenario)';

            var select = document.getElementById('bank-add-section');
            var sections = (currentExam && currentExam.sections) || [];
            select.innerHTML = sections.map(function(s, i) {
                var unsaved = String(s.id).indexOf('new-') === 0;
                return '<option value="' + s.id + '"' + (unsaved ? ' disabled' : '') + '>' +
                    'Test ' + toRoman(i + 1) + ' — ' + escapeHtml(s.title || 'Untitled') + (unsaved ? ' (save the exam first)' : '') + '</option>';
            }).join('');
            var firstSaved = sections.find(function(s) { return String(s.id).indexOf('new-') !== 0; });
            if (firstSaved) select.value = firstSaved.id;

            var confirmBtn = document.getElementById('bank-add-confirm');
            confirmBtn.disabled = !firstSaved;
            if (!currentExam || sections.length === 0) {
                showBankAddError('Open an exam with at least one section in the Exam Builder first.');
            } else if (!firstSaved) {
                showBankAddError('Save the exam first so its sections exist, then try again.');
            } else {
                showBankAddError('');
            }

            document.getElementById('bank-add-overlay').classList.add('open');
        }

        function closeBankAddModal() {
            bankAddQuestionId = null;
            document.getElementById('bank-add-overlay').classList.remove('open');
        }
        document.getElementById('bank-add-overlay').addEventListener('click', function(e) {
            if (e.target === this) closeBankAddModal();
        });

        async function confirmBankAdd() {
            var sectionId = document.getElementById('bank-add-section').value;
            if (!bankAddQuestionId || !sectionId) return;

            var btn = document.getElementById('bank-add-confirm');
            btn.disabled = true;
            showBankAddError('');
            try {
                await api('/faculty/exam-generator/item-bank/' + bankAddQuestionId + '/reuse', {
                    method: 'POST',
                    body: { exam_section_id: sectionId }
                });
                await loadExam(currentExam.id);
                var cardBtn = document.querySelector('[data-bank-id="' + bankAddQuestionId + '"]');
                if (cardBtn) cardBtn.textContent = '✓ Added';
                closeBankAddModal();
                showToast('Question added to the exam.', 'success');
            } catch (e) {
                showBankAddError(e.message);
            } finally {
                btn.disabled = false;
            }
        }

        function handleLogout() {
            window.location.href = '{{ url("/login") }}';
        }

        // Coming back from the full-page preview (?exam=ID): open that exam again.
        (function () {
            var id = new URLSearchParams(location.search).get('exam');
            if (!id || !/^\d+$/.test(id)) return;
            history.replaceState(null, '', location.pathname);
            switchTab('exam-builder');
            loadExam(id);
        })();
    </script>


    <div id="logout-confirm-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:10px;padding:24px 26px;width:360px;max-width:92vw;box-shadow:0 8px 32px rgba(0,0,0,0.25);font-family:Arial,sans-serif;">
            <div style="font-size:15px;font-weight:700;color:#1a1a2e;margin-bottom:8px;">Sign out?</div>
            <div style="font-size:13px;color:#555;margin-bottom:20px;">Are you sure you want to sign out of your account?</div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('logout-confirm-overlay').style.display='none';" style="background:#fff;border:1px solid #ccc;color:#444;font-size:12.5px;font-weight:600;padding:8px 18px;border-radius:5px;cursor:pointer;font-family:Arial,sans-serif;">Cancel</button>
            <button type="button" onclick="document.getElementById('logout-form').submit();" style="background:#ef4444;color:#fff;border:none;font-size:12.5px;font-weight:600;padding:8px 18px;border-radius:5px;cursor:pointer;font-family:Arial,sans-serif;">Sign Out</button>
            </div>
        </div>
    </div>
    <script>
        function openLogoutModal() { document.getElementById('logout-confirm-overlay').style.display = 'flex'; }
        document.getElementById('logout-confirm-overlay').addEventListener('click', function(e) { if (e.target === this) this.style.display = 'none'; });
    </script>

    @include('partials.system-feedback')
</body>
</html>