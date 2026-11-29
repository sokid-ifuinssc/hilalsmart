<style>
    /* ── Screen layout ── */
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

    /* ── Print layout: F4 (215mm × 330mm), 2 kolom × 4 baris = 8 kartu per halaman ── */
    @media print {
        @page {
            size: 215mm 330mm portrait;
            margin: 10mm 12mm;
        }

        body {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .sidebar, .topbar, .site-footer, .bottom-nav, .sim-banner, .no-print, .alert,
        .card-header, .card-toolbar, .card-body, .tabs, .card.card-accent.no-print {
            display: none !important;
        }

        .app, .main, .content, .siswa-kartu-wrap {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: none !important;
        }

        /* Page wrapper: each .exam-cards-page holds exactly 8 cards */
        .exam-cards-page {
            page-break-after: always;
            break-after: page;
            margin: 0;
            padding: 0;
        }

        .exam-cards-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        /* Grid: 2 columns × 4 rows, card size 85mm × 54mm */
        .exam-cards-grid {
            display: grid !important;
            grid-template-columns: repeat(2, 85mm) !important;
            grid-template-rows: repeat(4, 54mm) !important;
            gap: 2mm !important;
            justify-content: center;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Card sizing */
        .exam-card-print {
            width: 85mm !important;
            height: 54mm !important;
            min-height: 54mm !important;
            max-height: 54mm !important;
            box-shadow: none !important;
            border: 1.2pt solid #1e3a8a !important;
            border-radius: 2mm !important;
            padding: 1.5mm 2mm !important;
            box-sizing: border-box !important;
            overflow: hidden !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Compact header */
        .ec-header {
            gap: 2mm !important;
            padding-bottom: 1mm !important;
            margin-bottom: 1mm !important;
            border-bottom-width: 1.5pt !important;
        }

        .ec-logo {
            width: 7.5mm !important;
            height: 7.5mm !important;
        }

        .ec-header > div[aria-hidden="true"] {
            width: 7.5mm !important;
        }

        .ec-head-text {
            line-height: 1.1 !important;
        }

        .ec-school {
            font-size: 5.8pt !important;
        }

        .ec-title {
            font-size: 7pt !important;
            margin-top: 0.3mm !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ec-sub {
            font-size: 5.2pt !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Compact info table */
        .ec-info-table {
            font-size: 6.2pt !important;
            margin-bottom: 1mm !important;
        }

        .ec-info-table td {
            padding: 0.2mm 0 !important;
            line-height: 1.12 !important;
        }

        .ec-info-table .lbl {
            width: 20mm !important;
        }

        .ec-info-table .sep {
            width: 2mm !important;
        }

        .ec-info-table .val {
            max-width: 53mm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Compact credential box */
        .ec-cred-box {
            padding: 1mm 1.5mm !important;
            margin-bottom: 1mm !important;
            border-width: 0.8pt !important;
            border-radius: 1.5mm !important;
        }

        .ec-cred-title {
            font-size: 4.8pt !important;
            margin-bottom: 0.5mm !important;
        }

        .ec-cred-grid {
            gap: 1.5mm !important;
        }

        .ec-cred-item {
            padding: 0.5mm 1.2mm !important;
            border-radius: 1mm !important;
        }

        .ec-cred-item .k {
            font-size: 4.5pt !important;
        }

        .ec-cred-item .v {
            font-size: 7.5pt !important;
            line-height: 1.1 !important;
        }

        /* Compact footer */
        .ec-footer {
            padding-top: 0.8mm !important;
            gap: 1.5mm !important;
            font-size: 5pt !important;
        }

        .ec-note {
            line-height: 1.15 !important;
        }

        .ec-sign {
            min-width: 26mm !important;
            line-height: 1.1 !important;
        }

        .ec-sign-space {
            height: 3mm !important;
        }

        .ec-sign-line {
            padding-top: 0.3mm !important;
        }
    }
</style>
