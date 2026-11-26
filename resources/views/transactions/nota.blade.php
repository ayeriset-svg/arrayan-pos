<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Nota</title>

    <?php
    $style = '
    <style>
        * {
            font-family: "Consolas", sans-serif;
        }
        p {
            display: block;
            margin: 3px;
            font-size: 10pt;
        }
        table td {
            font-size: 9pt;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }

        @media print {
            @page {
                margin: 0;
                size: 75mm 100mm;
            }
            html, body {
                width: 70mm;
                margin: 0;
                padding: 0;
            }
            .btn-print {
                display: none;
            }
        }
    </style>
    ';
    ?>
    {!! $style !!}
</head>
<body onload="window.print()">
    <button class="btn-print" style="position: absolute; right: 1rem; top: 1rem;" onclick="window.print()">Print</button>
    <div class="text-center">
        <h3 style="margin-bottom: 5px;">Toko Sembako Ar-Rayyan</h3>
        <p>Jl. Jakarta Indah No. 1,</p>
        <p>Kota Tangerang, Banten 40257</p>
        <p>Telepon: 0838-7912-0649</p>
    </div>
    <br>
    <div>
        <p style="float: left;">{{ date('d-m-Y') }}</p>
        <p style="float: right">{{ strtoupper(auth()->user()->name) }}</p>
    </div>
    <div class="clear-both" style="clear: both;"></div>
    <p>No: {{ $transaction->transaction_code }}</p>
    <p>Customer: {{ $transaction->nama_customer }}</p>
    <p>Metode Pembayaran: {{ $transaction->metode_bayar }}</p>
    <p class="text-center">===================================</p>
    
    <br>
    <table width="100%" style="border: 0;">
        @foreach ($transaction->transaction_details as $transaction_detail)
            <tr>
                <td colspan="3">{{ $transaction_detail->name }}</td>
            </tr>
            <tr>
                <td>{{ $transaction_detail->qty }} x {{number_format($transaction_detail->base_price) }}</td>
                <td></td>
                <td class="text-right">Rp. {{number_format($transaction_detail->qty * $transaction_detail->base_price) }}</td>
            </tr>
        @endforeach
    </table>
    <p class="text-center">-----------------------------------</p>

    <table width="100%" style="border: 0;">
        <tr>
            <td>Total Harga:</td>
            <td class="text-right">Rp. {{number_format($transaction->total_price)}}</td>
        </tr>
        <tr>
            <td>Accept:</td>
            <td class="text-right">Rp. {{number_format($transaction->accept) }}</td>
        </tr>
        <tr>
            <td>Return:</td>
            <td class="text-right">Rp. {{number_format($transaction->return) }}</td>
        </tr>
    </table>

    <p class="text-center">===================================</p>
    <p class="text-center">-- TERIMA KASIH --</p>

    <script>
        let body = document.body;
        let html = document.documentElement;
        let height = Math.max(
                body.scrollHeight, body.offsetHeight,
                html.clientHeight, html.scrollHeight, html.offsetHeight
            );

        document.cookie = "innerHeight=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
        document.cookie = "innerHeight="+ ((height + 50) * 0.264583);
    </script>
</body>
</html>
