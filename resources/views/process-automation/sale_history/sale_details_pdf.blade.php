<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $sale->sale_code }} - Receipt</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 13px;
            margin: 0;
            padding: 20px;
        }

        .center { text-align: center; }

        .header-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .sub-title {
            font-size: 13px;
            margin-bottom: 10px;
        }

        hr {
            border: none;
            border-top: 1px solid #333;
            margin: 10px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th {
            background: #f3f3f3;
            border: 1px solid #ccc;
            padding: 6px;
            font-weight: bold;
            text-align: center;
        }

        td {
            border: 1px solid #ccc;
            padding: 6px;
            font-size: 12px;
        }

        .totals {
            margin-top: 10px;
            font-size: 14px;
            font-weight: bold;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 12px;
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <div class="center">
        <div class="header-title">Foodhub + Café</div>
        <div class="sub-title">Official Receipt</div>
    </div>

    <hr>

    <!-- SALE INFO -->
    <p><strong>Sale Code:</strong> {{ $sale->sale_code }}</p>
    <p><strong>Cashier:</strong> {{ $sale->user->name ?? 'N/A' }}</p>
    <p><strong>Date:</strong> {{ $sale->sale_date }}
       <strong>Time:</strong> {{ $sale->sale_time }}</p>

    <!-- ITEMS TABLE -->
    <table>
        <thead>
            <tr>
                <th style="width: 40%">Product</th>
                <th style="width: 15%">Qty</th>
                <th style="width: 20%">Price</th>
                <th style="width: 25%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $i)
            <tr>
                <td class="center">{{ $i->product->name }}</td>
                <td class="center">{{ $i->quantity }}</td>
                <td class="center">₱ {{ number_format($i->price, 2) }}</td>
                <td class="center">₱ {{ number_format($i->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <hr>

    <!-- TOTALS -->
    <p class="totals">Total Amount: ₱ {{ number_format($sale->total_amount, 2) }}</p>
    <p class="totals">Total Cost: ₱ {{ number_format($sale->total_cost, 2) }}</p>
    <p class="totals">Profit: ₱ {{ number_format($sale->profit, 2) }}</p>

    <hr>

    <!-- FOOTER -->
    <p class="footer">Thank you for your purchase!</p>

</body>
</html>
