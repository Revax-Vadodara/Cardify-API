<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Accepted Invitation</title>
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
        .footer {
            margin-top: 20px;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Good News!</h2>
    <p>User <strong>{{ $userName }}</strong> has accepted the invitation to join <strong>{{ $tenantName }}</strong>.</p>
    <p>You can now manage their permissions and assign roles in the admin panel.</p>
    <p>Thanks,<br>The Cardify Team</p>
    <div class="footer">
        <p>Need help? <a href="mailto:support@cardify.com">Contact Support</a></p>
    </div>
</div>
</body>
</html>
