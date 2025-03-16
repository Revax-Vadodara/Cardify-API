<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>You're Invited to Manage {{ $tenantName }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            color: #333;
        }
        .btn {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Hello,</h2>
    <p>You have been invited to manage the business <strong>{{ $tenantName }}</strong> on our platform.</p>
    <p>To accept the invitation and get started, click the button below:</p>
    <p><a href="{{ $invitationUrl }}" class="btn">Accept Invitation</a></p>
    <p>If you didn't request this, please ignore this email.</p>
    <p>Thanks,<br>The Cardify Team</p>
    <div class="footer">
        <p>Need help? <a href="mailto:support@cardify.com">Contact Support</a></p>
    </div>
</div>
</body>
</html>
