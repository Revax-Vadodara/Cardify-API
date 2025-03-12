<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your OTP for Cardify</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

<div class="max-w-md w-full bg-white shadow-lg rounded-lg p-6">
    <div class="text-center">
        <h2 class="text-2xl font-semibold text-gray-800">Cardify Email Verification</h2>
        <p class="text-gray-500 mt-2">Please use the OTP below to verify your email.</p>
    </div>

    <div class="mt-4 text-center">
        <span class="text-4xl font-bold text-indigo-600 tracking-widest">{{ $otp }}</span>
    </div>

    <p class="text-gray-500 text-sm text-center mt-2">
        This OTP is valid for <span class="font-semibold text-gray-700">10 minutes</span>.
        If you did not request this, please ignore this email.
    </p>

    <div class="mt-6 text-center">
        <a href="#" class="inline-block bg-indigo-600 text-white px-6 py-2 rounded-lg text-sm font-semibold hover:bg-indigo-700 transition">
            Verify Now
        </a>
    </div>

    <hr class="mt-6 border-gray-300">

    <p class="text-center text-gray-400 text-xs mt-4">
        If you have any issues, please contact our support team.
    </p>

    <p class="text-center text-gray-600 font-medium mt-2">Regards,<br>Cardify Team</p>
</div>

</body>
</html>
