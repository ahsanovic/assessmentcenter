<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 1cm 1.5cm 1.5cm 1.5cm; }
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 0; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .header td:first-child { width: 80px; text-align: center; vertical-align: middle; }
        .header td:last-child { padding-left: 10px; text-align: center; }
        .instansi { margin: 5px 0; font-size: 16px; font-weight: normal; }
        .badan { margin: 5px 0; font-size: 24px; }
        .alamat { margin: 2px 0; font-size: 14px; font-weight: bold; }
        .kontak { margin: 2px 0; font-size: 12px; }
        .title-box { margin: 10px 0; text-align: center; padding: 5px; font-weight: bold; font-size: 14px; }
        .nomor-surat { text-align: center; margin-top: -15px; margin-bottom: 20px; }
        .tujuan-table, .identitas-table, .aspek-table, .deskripsi-table { width: 100%; border-collapse: collapse; }
        .tujuan-table td, .identitas-table td { padding: 3px; }
        .identitas-table { border: 1px solid #000; margin-bottom: 22px; }
        .identitas-header, .deskripsi-header { font-weight: bold; margin-bottom: 5px; }
        .deskripsi-header { margin-top: 20px; }
        .aspek-table { margin-bottom: 10px; }
        .aspek-table th, .aspek-table td, .deskripsi-table td { border: 1px solid #000; padding: 5px; vertical-align: top; }
        .aspek-table th { text-align: center; }
        .deskripsi-table { margin-bottom: 20px; }
        .deskripsi-table td { text-align: justify; }
        .page-break { page-break-after: always; }
        .potensi-awal { page-break-before: always; }
        .custom-list { margin: 4px 0 0 16px; padding: 0; }
        .ttd-section { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-box { width: 50%; float: right; }
        .ttd-jabatan { margin-bottom: 10px; font-size: 13px; }
        .tte { margin-bottom: 6px; }
        .ttd-nama, .ttd-nip { margin: 0; font-size: 14px; }
        .clear { clear: both; }
        .footer { position: fixed; bottom: -1.1cm; left: 0; right: 0; text-align: center; }
        .footer img { width: 100%; height: 65px; }
    </style>
</head>
<body>
    @if ($footer)
        <div class="footer"><img src="{{ $footer }}" alt="footer"></div>
    @endif

    <table class="header">
        <tr>
            <td>
                @if ($logo)
                    <img src="{{ $logo }}" height="100" width="80" alt="logo">
                @endif
            </td>
            <td>
                <p class="instansi">PEMERINTAH PROVINSI JAWA TIMUR</p>
                <p class="badan"><b>BADAN KEPEGAWAIAN DAERAH</b></p>
                <p class="alamat">Jl. Jemur Andayani I Surabaya Telp. 0318477551 Kode Pos 60236</p>
                <p class="kontak">Laman : bkd.jatimprov.go.id Pos-el : bkdjatim@gmail.com</p>
            </td>
        </tr>
    </table>
    <div style="border-bottom: 3px solid #000; margin: 1px 0;"></div>
    <div style="border-bottom: 1px solid #000; margin: 0;"></div>

    <div class="title-box">{{ $judul }}</div>
    <div class="nomor-surat">NOMOR : {{ $nomorLaporan ?? '' }}</div>

    <table class="tujuan-table">
        <tr>
            <td width="70">Tujuan</td>
            <td width="8">:</td>
            <td>{{ $tujuan }}</td>
            <td width="210" style="text-align: right">Tanggal : {{ $tanggal }}</td>
        </tr>
        @if ($level)
            <tr>
                <td>Level</td>
                <td>:</td>
                <td>{{ $level }}</td>
                <td></td>
            </tr>
        @endif
    </table>

    <div class="identitas-header">A. IDENTITAS</div>
    <table class="identitas-table" border="1">
        <tr><td width="20">1</td><td width="120">Nama</td><td width="12">:</td><td>{{ $nama }}</td></tr>
        <tr><td>2</td><td>NIP</td><td>:</td><td>{{ $nip }}</td></tr>
        <tr><td>3</td><td>Jabatan</td><td>:</td><td>{{ $jabatan }}</td></tr>
        <tr><td>4</td><td>Unit Kerja</td><td>:</td><td>{{ $unitKerja }}</td></tr>
        <tr><td>5</td><td>Instansi</td><td>:</td><td>{{ $instansi }}</td></tr>
    </table>

    @if ($pspk)
        <div class="identitas-header">{{ $pspk['hurufCapaian'] }}. CAPAIAN KOMPETENSI</div>
        @if ($pspk['mode'] === 'lv12')
            <table class="aspek-table" border="1">
                <tr>
                    <th colspan="2" rowspan="2">UNIT KOMPETENSI</th>
                    <th colspan="2">NILAI CAPAIAN</th>
                    <th rowspan="2">KETERANGAN</th>
                </tr>
                <tr>
                    @foreach ($pspk['kolomNilai'] as $kolom)
                        <th width="8%">{{ $kolom }}</th>
                    @endforeach
                </tr>
                @foreach ($pspk['baris'] as $item)
                    <tr>
                        <td width="3%">{{ $loop->iteration }}</td>
                        <td width="60%">{{ $item['nama'] }}<br><i>{{ $item['definisi'] }}</i></td>
                        @foreach ($item['selNilai'] as $sel)
                            <td style="text-align: center">{{ $sel }}</td>
                        @endforeach
                        <td style="text-align: center">{{ $item['keterangan'] }}</td>
                    </tr>
                @endforeach
            </table>
            <div class="page-break"></div>
            <table class="aspek-table" border="1">
                <tr>
                    <td colspan="5" style="padding-left: 10px;">
                        <b>REKOMENDASI:</b><br>
                        Berdasarkan grafik capaian kompetensi, jumlah nilai capaian kompetensi
                        Sdr/i {{ $nama }} adalah {{ $pspk['jumlahMemenuhi'] }} dari 9 kompetensi yang disyaratkan jabatan, atau dinyatakan dengan :
                    </td>
                </tr>
                <tr>
                    <td colspan="2"><b>Job Person Match (JPM):</b></td>
                    <td colspan="3"><b>{{ $pspk['jpmTeks'] }}</b></td>
                </tr>
                <tr>
                    <td colspan="2"><b>Kategori:</b></td>
                    <td colspan="3"><b>{{ $pspk['kategori'] }}</b></td>
                </tr>
            </table>
        @else
            <table class="aspek-table" border="1">
                <tr>
                    <th>NO</th>
                    <th>ASPEK KOMPETENSI</th>
                    <th>STANDAR</th>
                    <th>CAPAIAN</th>
                </tr>
                @foreach ($pspk['baris'] as $item)
                    <tr>
                        <td width="3%">{{ $loop->iteration }}</td>
                        <td width="60%">{{ $item['nama'] }}<br><i>{{ $item['definisi'] }}</i></td>
                        <td width="10%" style="text-align: center">{{ $pspk['level'] }}</td>
                        <td width="10%" style="text-align: center">{{ $item['selNilai'][0] ?? 0 }}</td>
                    </tr>
                @endforeach
            </table>
            <div class="page-break"></div>
            <table class="aspek-table" border="1">
                <tr>
                    <td colspan="5" style="padding-left: 10px;">
                        Berdasarkan hasil penilaian, total nilai capaian adalah {{ $pspk['totalNilai'] }}
                        dari total nilai standar yaitu {{ $pspk['standarTotal'] }} atau setara dengan {{ $pspk['jpmTeks'] }}
                        dan masuk dalam kategori {{ $pspk['kategori'] }}.
                    </td>
                </tr>
                <tr>
                    <td colspan="2"><b>Job Person Match (JPM):</b></td>
                    <td colspan="3"><b>{{ $pspk['jpmTeks'] }}</b></td>
                </tr>
                <tr>
                    <td colspan="2"><b>Kategori:</b></td>
                    <td colspan="3"><b>{{ $pspk['kategori'] }}</b></td>
                </tr>
            </table>
        @endif

        <div class="deskripsi-header">{{ $pspk['hurufDeskripsi'] }}. DESKRIPSI KOMPETENSI</div>
        <table class="deskripsi-table">
            @foreach ($pspk['baris'] as $item)
                <tr>
                    <td width="24">{{ $loop->iteration }}</td>
                    <td>
                        <b>{{ $item['nama'] }}</b>
                        <p>{{ $item['deskripsi'] }}</p>
                    </td>
                </tr>
            @endforeach
        </table>

        <div class="deskripsi-header">{{ $pspk['hurufSaran'] }}. SARAN PENGEMBANGAN KOMPETENSI</div>
        <table class="aspek-table" border="1">
            <tr>
                <th>NO</th>
                <th>ASPEK KOMPETENSI</th>
                <th>CAPAIAN</th>
                <th>SARAN PENGEMBANGAN</th>
            </tr>
            @foreach ($pspk['baris'] as $item)
                <tr>
                    <td width="3%">{{ $loop->iteration }}</td>
                    <td width="30%">{{ $item['nama'] }}</td>
                    <td width="18%" style="text-align: center">{{ $pspk['mode'] === 'lv12' ? $item['capaianLabel'] : ($item['selNilai'][0] ?? 0) }}</td>
                    <td>
                        @foreach ($item['saran'] as $saran)
                            - {{ $saran }}<br>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($potensi)
        <div class="{{ $pspk ? 'potensi-awal' : '' }}">
            <div class="deskripsi-header">{{ $potensi['huruf'] }}. PENILAIAN POTENSI</div>
            @if ($potensi['tampilkanTanggal'])
                <p>Tanggal pemeriksaan potensi : {{ $potensi['tanggal'] }}</p>
            @endif
            <table class="aspek-table">
                <tr>
                    <th colspan="2">ASPEK POTENSI</th>
                    <th>CAPAIAN LEVEL</th>
                    <th>KETERANGAN</th>
                </tr>
                @foreach ($potensi['tabel'] as $item)
                    <tr>
                        <td width="24">{{ $loop->iteration }}</td>
                        <td>
                            {{ $item['nama'] }}
                            @if ($item['definisi'])
                                <br><i>({{ $item['definisi'] }})</i>
                            @endif
                        </td>
                        <td style="text-align: center">{{ $item['capaian'] }}</td>
                        <td style="text-align: center">{{ $item['keterangan'] }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"><b>Person Job Fit</b></td>
                    <td style="text-align: center"><b>{{ $potensi['pjfTeks'] }}</b></td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="2"><b>Kategori</b></td>
                    <td style="text-align: center"><b>{{ $potensi['kategori'] }}</b></td>
                    <td></td>
                </tr>
            </table>

            <div class="page-break"></div>
            <div class="deskripsi-header">{{ $potensi['hurufDeskripsi'] }}. DESKRIPSI POTENSI</div>
            <table class="deskripsi-table">
                @foreach ($potensi['narasi'] as $item)
                    <tr>
                        <td width="24">{{ $loop->iteration }}</td>
                        <td>
                            <b>{{ $item['judul'] }}</b>
                            @if (! empty($item['baris']))
                                <ul class="custom-list">
                                    @foreach ($item['baris'] as $baris)
                                        <li>{{ $baris }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p>{{ $item['paragraf'] ?? '-' }}</p>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    @if ($tte)
        <div class="ttd-section">
            <div class="ttd-box">
                <div class="ttd-jabatan">
                    Kepala Badan Kepegawaian Daerah<br>
                    Provinsi Jawa Timur
                </div>
                @if ($ttdGambar)
                    <div class="tte"><img src="{{ $ttdGambar }}" height="50" width="50" alt="tte"></div>
                @endif
                <div class="ttd-nama">{{ $tte->nama }}</div>
                <div class="ttd-nip">NIP. {{ $nipTte }}</div>
            </div>
            <div class="clear"></div>
        </div>
    @endif
</body>
</html>
