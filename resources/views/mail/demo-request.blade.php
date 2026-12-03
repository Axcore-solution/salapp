<!DOCTYPE html>
<html>
<body style="font-family: sans-serif; font-size: 14px; color: #1b1b18;">
    <h2>New Salapp demo request</h2>
    <p><strong>Name:</strong> {{ $demoRequest->name }}</p>
    <p><strong>Salon:</strong> {{ $demoRequest->salon_name }}</p>
    <p><strong>Email:</strong> {{ $demoRequest->email }}</p>
    <p><strong>Phone:</strong> {{ $demoRequest->phone ?: '-' }}</p>
    <p><strong>Message:</strong><br>{{ $demoRequest->message ?: '-' }}</p>
</body>
</html>
