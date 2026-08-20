<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan HVAC - RESINDA PARK</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            padding: 20px 0;
        }
        .print-toolbar {
            background-color: #fff;
            padding: 12px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            max-width: 1000px;
            margin: 0 auto 20px auto;
        }
        .report-page {
            background-color: #fff;
            padding: 18px;
            border-radius: 8px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.08);
            max-width: 100%;
            width: 100%;
            margin: 0 auto;
            min-height: auto;
        }
        .report-header {
            border-bottom: 3px double #333;
            padding-bottom: 16px;
            margin-bottom: 18px;
        }
        .table-report {
            width: 100%;
            table-layout: fixed;
        }
        .table-report th,
        .table-report td {
            word-wrap: break-word;
            white-space: normal;
        }
        .logo-area {
            font-size: 28px;
            font-weight: 800;
            color: #0f2027;
            letter-spacing: 1px;
        }
        .logo-area i {
            color: #38ef7d;
        }
        .report-title {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.75px;
            font-size: 1.35rem;
            color: #1a3642;
        }
        .page-title {
            font-size: 1.45rem;
            letter-spacing: 1.5px;
            font-weight: 700;
            color: #102a43;
            margin-bottom: 0.35rem;
        }
        .report-meta {
            font-size: 0.82rem;
            text-transform: uppercase;
            margin-bottom: 0.15rem;
        }
        .checklist-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 0;
        }
        .checklist-table th,
        .checklist-table td {
            border: 1px solid #c2c8d3;
            padding: 0.55rem;
            vertical-align: middle;
            font-size: 0.75rem;
        }
        .checklist-table th {
            background-color: #f1f3f5;
            color: #1a3642;
            font-weight: 700;
            text-align: center;
        }
        .checklist-table .subheader {
            font-size: 0.68rem;
            letter-spacing: 0.03em;
        }
        .time-col {
            width: 70px;
            font-weight: 700;
            white-space: nowrap;
        }
        .report-page {
            background-color: #fff;
            padding: 18px;
            border-radius: 8px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.08);
            max-width: 100%;
            width: 100%;
            margin: 0 auto;
            min-height: auto;
        }
        .table-report th {
            background-color: #1a3642 !important;
            color: #fff !important;
            font-size: 0.85rem;
            text-transform: uppercase;
            font-weight: 600;
            vertical-align: middle;
            text-align: center;
        }
        .table-report td {
            font-size: 0.85rem;
            vertical-align: middle;
        }
        .signature-section {
            margin-top: 50px;
        }
        .signature-box {
            text-align: center;
            height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        /* Print rules override */
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        @media print {
            html, body {
                width: 100%;
                height: 100%;
                background-color: #fff;
                padding: 0;
                margin: 0;
            }
            .print-toolbar {
                display: none !important;
            }
            .report-page {
                box-shadow: none;
                padding: 8px;
                max-width: 100%;
                width: 100%;
                page-break-inside: avoid;
                page-break-after: avoid;
                page-break-before: avoid;
            }
            .report-title {
                font-size: 1.25rem;
            }
            .table-report {
                font-size: 0.72rem;
            }
            .table-report th,
            .table-report td {
                padding: 0.35rem !important;
            }
            .signature-section {
                margin-top: 30px;
            }
        }
    </style>
</head>
<body>
<?php
    $tanggal_mulai = $tanggal_mulai ?? date('Y-m-d');
    $tanggal_akhir = $tanggal_akhir ?? $tanggal_mulai;
    $current_user = $current_user ?? ['nama_lengkap' => 'User'];
    $auto = intval($auto ?? 0);
    $data = $data ?? [];
?>

    <!-- Toolbar (Hidden during print) -->
    <div class="print-toolbar d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold"><i class="fas fa-file-pdf text-danger"></i> Pratinjau Dokumen PDF</h6>
            <small class="text-muted">Laporan HVAC periode: <?php echo formatTanggal($tanggal_mulai, 'd-m-Y'); ?> s/d <?php echo formatTanggal($tanggal_akhir, 'd-m-Y'); ?></small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm">
                <i class="fas fa-print"></i> Cetak Halaman
            </button>
            <button id="manual-download-btn" class="btn btn-danger btn-sm">
                <i class="fas fa-download"></i> Unduh PDF
            </button>
            <a href="<?php echo APP_URL; ?>/report" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

<?php
    $dates = array_unique(array_column($data, 'tanggal'));
    sort($dates);
    $display_date = count($dates) === 1 ? formatTanggal($dates[0], 'd F Y') : formatTanggal($tanggal_mulai, 'd F Y') . ' s/d ' . formatTanggal($tanggal_akhir, 'd F Y');

    $studio_names = [];
    $time_slots = [];
    $matrix = [];
    foreach ($data as $row) {
        if (!in_array($row['nama_studio'], $studio_names, true)) {
            $studio_names[] = $row['nama_studio'];
        }
        if (!in_array($row['jam'], $time_slots, true)) {
            $time_slots[] = $row['jam'];
        }
        $matrix[$row['jam']][$row['nama_studio']] = [
            'thermostat' => $row['thermostat_avg'],
            'thermogun' => $row['thermogun_avg'],
        ];
    }
    sort($time_slots);
?>

    <!-- Printable Content Container -->
    <div class="report-page" id="pdf-print-container">
        <input type="hidden" id="pdf-filename" value="Laporan_HVAC_Resinda_<?php echo $tanggal_mulai; ?>_s_d_<?php echo $tanggal_akhir; ?>.pdf">

        <div class="report-header text-center mb-3">
            <h1 class="page-title mb-1">HVAC DAILY CHECK LIST</h1>
            <div class="report-meta text-uppercase mb-1">OUTLET : Resinda Park Mall XXI</div>
            <div class="report-meta mb-1">TANGGAL : <?php echo $display_date; ?></div>
            <div class="report-meta text-secondary">Halaman 1/1</div>
        </div>

        <div class="table-responsive">
            <table class="table checklist-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 80px;">TIME</th>
                        <?php foreach ($studio_names as $studio_name) { ?>
                            <th class="text-center" colspan="2"><?php echo htmlspecialchars($studio_name); ?></th>
                        <?php } ?>
                    </tr>
                    <tr>
                        <th></th>
                        <?php foreach ($studio_names as $studio_name) { ?>
                            <th class="text-center subheader">Thermostat</th>
                            <th class="text-center subheader">Thermogun</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($time_slots as $jam) { ?>
                        <tr>
                            <td class="time-col text-center fw-semibold"><?php echo formatJam($jam); ?></td>
                            <?php foreach ($studio_names as $studio_name) {
                                $value = $matrix[$jam][$studio_name] ?? null;
                            ?>
                                <td class="text-center"><?php echo $value ? number_format($value['thermostat'], 1) . '°C' : '-'; ?></td>
                                <td class="text-center"><?php echo $value ? number_format($value['thermogun'], 1) . '°C' : '-'; ?></td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <!-- html2pdf.js CDN library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="<?php echo APP_URL; ?>/public/js/app.js"></script>
    
    <script>
        $(document).ready(function() {
            // Manual Trigger Button
            $('#manual-download-btn').on('click', function() {
                const element = document.getElementById('pdf-print-container');
                const filename = $('#pdf-filename').val() || 'HVAC_Laporan.pdf';
                
                const opt = {
                    margin:       8,
                    filename:     filename,
                    image:        { type: 'jpeg', quality: 0.98 },
                    html2canvas:  { scale: 2, useCORS: true },
                    jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' },
                    pagebreak:    { mode: ['css', 'legacy'] }
                };
                
                html2pdf().from(element).set(opt).save();
            });

            // Automatic Trigger (if redirected with auto=1)
            <?php if ($auto === 1) { ?>
                // Delay slightly to ensure fonts and layout render completely
                setTimeout(function() {
                    $('#manual-download-btn').click();
                }, 800);
            <?php } ?>
        });
    </script>
</body>
</html>
