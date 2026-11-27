<style>
    .exam-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
        gap: 1rem;
    }

    .exam-card-print {
        background: #fff;
        border: 2px solid #1e3a8a;
        border-radius: 10px;
        padding: .85rem 1rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        color: #111827;
        box-shadow: 0 2px 6px rgba(0,0,0,.04);
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .ec-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .6rem;
        border-bottom: 2px double #1e3a8a;
        padding-bottom: .5rem;
        margin-bottom: .6rem;
    }

    .ec-logo {
        width: 40px;
        height: 40px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .ec-head-text {
        text-align: center;
        flex: 1;
        line-height: 1.25;
    }

    .ec-school {
        font-size: .72rem;
        font-weight: 700;
        color: #374151;
        letter-spacing: .03em;
    }

    .ec-title {
        font-size: .92rem;
        font-weight: 800;
        color: #1e3a8a;
        margin-top: 1px;
    }

    .ec-sub {
        font-size: .68rem;
        font-weight: 600;
        color: #4b5563;
    }

    .ec-info-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .8rem;
        margin-bottom: .55rem;
    }

    .ec-info-table td {
        padding: 2px 0;
        vertical-align: top;
    }

    .ec-info-table .lbl {
        width: 105px;
        color: #4b5563;
        font-weight: 500;
    }

    .ec-info-table .sep {
        width: 10px;
        color: #4b5563;
    }

    .ec-info-table .val {
        color: #111827;
    }

    .ec-cred-box {
        background: #eff6ff;
        border: 1.5px dashed #2563eb;
        border-radius: 8px;
        padding: .45rem .65rem;
        margin-bottom: .55rem;
    }

    .ec-cred-title {
        font-size: .65rem;
        font-weight: 700;
        color: #1d4ed8;
        letter-spacing: .04em;
        margin-bottom: .25rem;
    }

    .ec-cred-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: .5rem;
    }

    .ec-cred-item {
        background: #fff;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
        padding: .25rem .5rem;
    }

    .ec-cred-item .k {
        display: block;
        font-size: .6rem;
        font-weight: 700;
        color: #6b7280;
    }

    .ec-cred-item .v {
        display: block;
        font-size: .9rem;
        font-weight: 800;
        color: #111827;
        letter-spacing: .03em;
    }

    .ec-schedule {
        margin-bottom: .5rem;
    }

    .ec-sched-title {
        font-size: .68rem;
        font-weight: 700;
        color: #374151;
        margin-bottom: .2rem;
    }

    .ec-sched-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .ec-tag {
        font-size: .65rem;
        background: #f3f4f6;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 1px 6px;
        color: #1f2937;
        font-weight: 500;
    }

    .ec-mapel-table { width: 100%; border-collapse: collapse; font-size: .66rem; }
    .ec-mapel-table th, .ec-mapel-table td { border: 1px solid #d1d5db; padding: 1px 5px; text-align: left; }
    .ec-mapel-table th { background: #f3f4f6; font-weight: 700; }

    .ec-footer {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: .5rem;
        border-top: 1px solid #e5e7eb;
        padding-top: .45rem;
        font-size: .66rem;
        color: #4b5563;
    }

    .ec-note {
        line-height: 1.35;
        font-style: italic;
    }

    .ec-sign {
        text-align: center;
        min-width: 125px;
        line-height: 1.25;
    }

    .ec-sign-space {
        height: 22px;
    }

    .ec-sign-line {
        border-top: 1px solid #374151;
        padding-top: 2px;
        font-weight: 700;
        color: #111827;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        body {
            background: #fff !important;
        }
        .sidebar, .topbar, .site-footer, .bottom-nav, .sim-banner, .no-print, .alert {
            display: none !important;
        }
        .app, .main, .content {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
        }
        .exam-cards-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 6mm !important;
        }
        .exam-card-print {
            box-shadow: none !important;
            border: 1.5px solid #1e3a8a !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

