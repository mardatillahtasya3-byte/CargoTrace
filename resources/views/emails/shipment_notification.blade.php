<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background:#FAF6F0; padding:24px; color:#3A291A;">
    <div style="max-width:600px; margin:0 auto; background:#FDFBF7; border:1px solid #EBDCC9; border-radius:12px; overflow:hidden;">
        <div style="background:#881337; color:#FDFBF7; padding:18px 24px;">
            <strong style="font-size:18px;">CargoTrace™</strong>
            <div style="font-size:12px; color:#FECDD3;">Global Shipment Visibility Alert</div>
        </div>
        <div style="padding:24px;">
            <h2 style="margin:0 0 12px; color:#881337;">{{ $alertTitle }}</h2>
            <p style="font-size:14px; line-height:1.6;">{{ $alertMessage }}</p>
            <table style="width:100%; border-collapse:collapse; margin-top:16px; font-size:13px;">
                <tr>
                    <td style="padding:6px 0; color:#8A6846;">Shipment Number</td>
                    <td style="padding:6px 0; font-weight:bold;">{{ $shipment->shipment_number }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0; color:#8A6846;">Current Status</td>
                    <td style="padding:6px 0; font-weight:bold;">{{ $shipment->current_status }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0; color:#8A6846;">Delay Status</td>
                    <td style="padding:6px 0; font-weight:bold;">{{ $shipment->delay_status }} ({{ $shipment->delay_duration_hours }}h)</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
