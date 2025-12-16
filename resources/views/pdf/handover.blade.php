<!DOCTYPE html>
<html dir="ltr" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: sans-serif; text-align: left; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; margin-bottom: 30px; padding-bottom: 10px; }
        .info-box { border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; background-color: #f9f9f9; }
        h3 { margin-top: 0; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        .signature-area { margin-top: 50px; display: flex; justify-content: space-between; }
        .sig-box { width: 45%; text-align: center; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 12px; color: #777; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Asset Handover Form</h1>
        <p>Date: {{ $date->format('Y-m-d H:i') }} | Ref No: #{{ $asset->id }}</p>
    </div>

    <div class="info-box">
        <h3>Handover Details:</h3>
        <table>
            <tr>
                <th>Handed Over By</th>
                <td>{{ $admin->name }}</td>
            </tr>
            <tr>
                <th>Handed Over To</th>
                <td>{{ $user->name }}</td>
            </tr>
            <tr>
                <th>Receiver Email</th>
                <td>{{ $user->email }}</td>
            </tr>
        </table>
    </div>

    <div class="info-box">
        <h3>Device / Asset Details:</h3>
        <table>
            <tr>
                <th>Device Type</th>
                <td>{{ $asset->category->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Model / Name</th>
                <td>{{ $asset->name }}</td>
            </tr>
            <tr>
                <th>Serial Number (S/N)</th>
                <td>{{ $asset->serial_number }}</td>
            </tr>
            <tr>
                <th>Quantity Received</th>
                <td>{{ $asset->quantity }}</td>
            </tr>
        </table>
    </div>

    <div style="margin-top: 30px; border: 1px dashed #333; padding: 15px;">
        <h3>Declaration:</h3>
        <p>I, the undersigned, acknowledge that I have received the device described above in good working condition. I undertake to maintain it and use it for work purposes only, and to return it upon request or upon termination of service. In case of loss or damage resulting from misuse, I bear full responsibility.</p>
    </div>

    <div class="signature-area">
        <div class="sig-box">
            <p>IT Admin (Issuer)</p>
            <br>
            <strong>{{ $admin->name }}</strong>
        </div>

        <div class="sig-box">
            <p>Employee (Receiver)</p>
            <img src="{{ $signature_path }}" style="width: 150px; height: auto; border-bottom: 1px solid #000;" />
        </div>
    </div>

    <div class="footer">
        This document was generated electronically via the IT Asset Management System.
    </div>

</body>
</html>
