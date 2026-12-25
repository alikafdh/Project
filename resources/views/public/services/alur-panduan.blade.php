@php
    $noTelepon = $profil->no_telepon ?? '(0232) 614403';
    $daftarJadwal = ($jadwalBukaList ?? collect())->whereIn('kategori', ['loket', 'ugd']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Alur Pelayanan Pasien - UPTD Puskesmas Cilimus</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #1e293b;
            background: #f1f5f9;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #ffffff;
            border-bottom: 1px solid #cbd5e1;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 1px 6px rgba(15, 23, 42, 0.06);
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: opacity 0.15s ease, background-color 0.15s ease;
        }

        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }

        .btn-secondary:hover {
            background: #f8fafc;
        }

        .btn-primary {
            background: #166534;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #14532d;
        }

        .toolbar-hint {
            font-size: 12px;
            color: #475569;
        }

        .sheet {
            width: 210mm;
            max-width: calc(100% - 24px);
            margin: 20px auto 36px;
            background: #ffffff;
            padding: 13mm 15mm;
            border-radius: 8px;
            box-shadow: 0 6px 28px rgba(15, 23, 42, 0.08);
        }

        .doc-title {
            text-align: center;
            margin: 0 0 14px;
            padding-bottom: 10px;
            border-bottom: 2px solid #166534;
        }

        .doc-title h1 {
            margin: 0;
            font-size: 13pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .doc-title p {
            margin: 3px 0 0;
            font-size: 9pt;
            color: #475569;
        }

        .section {
            margin-bottom: 14px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
            padding: 5px 10px;
            background: #ecfdf5;
            border-left: 4px solid #166534;
            border-radius: 0 4px 4px 0;
        }

        .section-header h2 {
            margin: 0;
            font-size: 10.5pt;
            font-weight: 700;
            color: #14532d;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .section-badge {
            font-size: 8pt;
            font-weight: 700;
            color: #166534;
            background: #ffffff;
            border: 1px solid #bbf7d0;
            padding: 2px 8px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .diagram-frame {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            background: #ffffff;
            text-align: center;
        }

        .diagram-frame img {
            display: block;
            margin: 0 auto;
            max-width: 100%;
            max-height: 112mm;
            width: auto;
            height: auto;
            border-radius: 4px;
        }

        .diagram-caption {
            margin: 6px 0 0;
            font-size: 8.5pt;
            color: #475569;
            font-style: italic;
        }

        table.doc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        table.doc-table th,
        table.doc-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 9px;
            text-align: left;
            vertical-align: top;
        }

        table.doc-table th {
            background: #f0fdf4;
            color: #14532d;
            font-weight: 700;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }

        table.doc-table td.num,
        table.doc-table th.num {
            text-align: center;
            width: 34px;
        }

        table.doc-table td.price,
        table.doc-table th.price {
            text-align: right;
            white-space: nowrap;
            font-weight: 700;
        }

        table.doc-table td.price {
            color: #14532d;
        }

        .page-break {
            border-top: 1px dashed #cbd5e1;
            margin: 18px 0;
            padding-top: 14px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .info-card {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            background: #ffffff;
        }

        .info-card.highlight {
            border-color: #86efac;
            background: #fafffc;
        }

        .info-card-head {
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .info-card-tag {
            display: inline-block;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 2px 7px;
            border-radius: 4px;
            background: #dcfce7;
            color: #166534;
        }

        .info-card:not(.highlight) .info-card-tag {
            background: #f1f5f9;
            color: #334155;
        }

        .info-card-title {
            margin: 4px 0 0;
            font-size: 10.5pt;
            font-weight: 700;
            color: #0f172a;
        }

        .req-list {
            margin: 0;
            padding-left: 16px;
            font-size: 9pt;
            color: #334155;
        }

        .req-list li {
            margin-bottom: 5px;
        }

        .info-note {
            margin-top: 8px;
            padding: 6px 8px;
            border-radius: 4px;
            font-size: 8.5pt;
            font-weight: 600;
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .info-card:not(.highlight) .info-note {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #475569;
            font-weight: 500;
        }

        .doc-footer {
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            font-size: 8.5pt;
            color: #475569;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .doc-footer .motto {
            font-weight: 700;
            color: #14532d;
            margin: 0 0 2px;
        }

        .doc-footer .stamp {
            text-align: right;
            white-space: nowrap;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }

            .page-break {
                border-top: none;
                margin: 0;
                padding-top: 0;
                page-break-before: always;
                break-before: page;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-actions">
            <a href="{{ route('public.services.alur') }}" class="btn btn-secondary">
                &larr; Kembali ke Alur Pelayanan
            </a>
            <span class="toolbar-hint">Untuk mengunduh berkas rapi, pilih tujuan <strong>Save as PDF / Simpan sebagai PDF</strong> (Kertas A4).</span>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            Cetak / Unduh PDF Resmi
        </button>
    </div>

    <main class="sheet">
        <div class="doc-title">
            <h1>Panduan Resmi Alur Pelayanan Pasien</h1>
            <p>UPTD Puskesmas Cilimus &mdash; Standar Operasional Prosedur (SOP), Jadwal Operasional, Ketentuan Berkas &amp; Tarif Pelayanan Umum</p>
        </div>

        {{-- Bagian I: Diagram Alur Pelayanan --}}
        <section class="section">
            <div class="section-header">
                <h2>I. Diagram Alur Pelayanan Pasien (SOP)</h2>
                <span class="section-badge">Target Waktu Tunggu Loket: &le; 15 Menit</span>
            </div>
            <div class="diagram-frame">
                <img src="{{ asset('assets/img/diagram-alur-pelayanan-cilimus.jpg') }}"
                     alt="Standar Operasional Prosedur (SOP) Alur Pelayanan Pasien UPTD Puskesmas Cilimus">
                <p class="diagram-caption">Gambar: Standar Operasional Prosedur (SOP) Alur Pelayanan Pasien UPTD Puskesmas Cilimus</p>
            </div>
        </section>

        {{-- Bagian II: Jadwal Pendaftaran & Kegawatdaruratan --}}
        <section class="section">
            <div class="section-header">
                <h2>II. Jadwal Pendaftaran &amp; Pelayanan Kegawatdaruratan</h2>
                <span class="section-badge">UGD &amp; PONED Buka 24 Jam</span>
            </div>
            <table class="doc-table">
                <thead>
                    <tr>
                        <th class="num">No</th>
                        <th>Jenis Pelayanan</th>
                        <th>Hari Layanan</th>
                        <th>Jam Operasional</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($daftarJadwal as $index => $item)
                        <tr>
                            <td class="num">{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $item->kategoriLabel() }}</strong>
                                @if($item->keterangan)
                                    <div style="font-size: 8pt; color: #475569;">{{ $item->keterangan }}</div>
                                @endif
                            </td>
                            <td>{{ $item->formatHariLabel() }}</td>
                            <td style="white-space: nowrap; font-weight: 700; color: #14532d;">{{ $item->formatJamLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <div class="page-break">
            {{-- Bagian III: Syarat Berkas & Ketentuan Pasien --}}
            <section class="section">
                <div class="section-header">
                    <h2>III. Syarat Berkas &amp; Ketentuan Pasien</h2>
                    <span class="section-badge">BPJS/KIS &amp; Pasien Umum</span>
                </div>
                <div class="grid-2">
                    <div class="info-card highlight">
                        <div class="info-card-head">
                            <span class="info-card-tag">Gratis 100% Ditanggung BPJS</span>
                            <h3 class="info-card-title">Pasien BPJS / KIS</h3>
                        </div>
                        <ol class="req-list">
                            @foreach($bpjsRequirements as $req)
                                <li><strong>{{ $req['title'] }}</strong>{{ $req['desc'] }}</li>
                            @endforeach
                        </ol>
                        <div class="info-note">
                            Bebas biaya retribusi pendaftaran, konsultasi dokter, dan obat formularium nasional (FKTP aktif).
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-card-head">
                            <span class="info-card-tag">Tarif Sesuai Perda Kab. Kuningan</span>
                            <h3 class="info-card-title">Pasien Umum (Non-BPJS)</h3>
                        </div>
                        <ol class="req-list">
                            @foreach($umumRequirements as $req)
                                <li><strong>{{ $req['title'] }}</strong>{{ $req['desc'] }}</li>
                            @endforeach
                        </ol>
                        <div class="info-note">
                            Dilayani dengan transparansi tarif resmi daerah serta bukti pembayaran / kuitansi resmi Puskesmas.
                        </div>
                    </div>
                </div>
            </section>

            {{-- Bagian IV: Rincian Tarif Pelayanan Umum --}}
            <section class="section">
                <div class="section-header">
                    <h2>IV. Rincian Tarif Pelayanan Umum</h2>
                    <span class="section-badge">Non-BPJS / Pelayanan Umum</span>
                </div>
                <table class="doc-table">
                    <thead>
                        <tr>
                            <th class="num">No</th>
                            <th>Kategori Pelayanan</th>
                            <th>Uraian Pelayanan / Tindakan</th>
                            <th class="price">Tarif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tarifPelayananUmum as $item)
                            <tr>
                                <td class="num">{{ $item['no'] }}</td>
                                <td><strong>{{ $item['kategori'] }}</strong></td>
                                <td>{{ $item['uraian'] }}</td>
                                <td class="price">{{ $item['tarif'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <footer class="doc-footer">
                <div>
                    <p class="motto">MOTTO: &ldquo;KESEHATAN ANDA KEBANGGAAN KAMI, KAMI SIAP MELAYANI ANDA&rdquo;</p>
                    <p style="margin: 0;">Tata Nilai CERIA (Cepat, Edukatif, Rapih, Inovatif, Aman) &bull; Hotline IGD 24 Jam: {{ $noTelepon }}</p>
                </div>
                <div class="stamp">
                    <div>Dokumen Informasi Layanan Resmi</div>
                    <div><strong>UPTD Puskesmas Cilimus</strong></div>
                </div>
            </footer>
        </div>
    </main>

    <script>
        (function () {
            const params = new URLSearchParams(window.location.search);
            if (params.get('print') === '1') {
                window.addEventListener('load', function () {
                    setTimeout(function () {
                        window.print();
                    }, 250);
                });
            }
        })();
    </script>
</body>
</html>
