<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your photo selection</title>
</head>
{{-- Inline styles on purpose: mail clients ignore stylesheets. --}}
<body style="margin: 0; padding: 24px; font-family: Arial, Helvetica, sans-serif; color: #1e293b; background-color: #f8fafc;">
    <main style="max-width: 560px; margin: 0 auto; padding: 24px; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
        <h1 style="margin: 0 0 16px; font-size: 20px;">Your selection was submitted</h1>

        <p>Hello {{ $order->client_name }},</p>
        <p>
            we received your selection of
            <strong>{{ $filenames->count() }} {{ Str::plural('picture', $filenames->count()) }}</strong>
            from the gallery <strong>{{ $order->gallery->name }}</strong>. The photographer will contact you soon.
        </p>

        <h2 style="margin: 24px 0 8px; font-size: 16px;">Your order #{{ $order->id }}</h2>
        <p style="margin: 0 0 8px; color: #475569;">Submitted {{ $order->created_at->format('j F Y, H:i') }} (UTC)</p>
        <ol style="margin: 0; padding-left: 24px; line-height: 1.6;">
            @foreach ($filenames as $filename)
                <li>{{ $filename }}</li>
            @endforeach
        </ol>

        <p style="margin: 24px 0 0;">
            <a href="{{ route('public.gallery', $order->gallery->slug) }}" style="color: #1d4ed8;">Open the gallery</a>
        </p>
    </main>
</body>
</html>
