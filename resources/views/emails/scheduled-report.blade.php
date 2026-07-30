<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Scheduled Report</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .content { padding: 20px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Scheduled Report: {{ $reportName }}</h2>
            <p>Generated on {{ date('Y-m-d H:i') }}</p>
        </div>
        <div class="content">
            <p>Dear User,</p>
            <p>Your scheduled report <strong>{{ $reportName }}</strong> is ready. Please find the CSV file attached to this email.</p>
            <p>You can also access this report from your StockFlowPOS dashboard.</p>
        </div>
        <div class="footer">
            <p>This is an automated email from StockFlowPOS. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
