<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your selection was submitted on {{ config('app.name') }}</title>
</head>
{{-- Inline styles and a layout table on purpose: mail clients ignore stylesheets and modern layout. --}}
<body style="margin: 0; padding: 24px 12px; font-family: Arial, Helvetica, sans-serif; font-size: 15px; line-height: 1.5; color: #1e293b; background-color: #f1f5f9;">
    <main style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
        <header style="padding: 20px 24px; background-color: #1d4ed8; color: #ffffff;">
            <p style="margin: 0 0 4px; font-size: 13px; letter-spacing: 1px; text-transform: uppercase;">{{ config('app.name') }}</p>
            <h1 style="margin: 0; font-size: 22px; line-height: 1.3;">Your selection was submitted on {{ config('app.name') }}</h1>
        </header>

        <section style="padding: 24px;">
            <p style="margin: 0 0 12px;">Hello {{ $order->client_name }},</p>
            <p style="margin: 0 0 20px;">
                we received your selection of
                <strong>{{ $pictures->count() }} {{ Str::plural('picture', $pictures->count()) }}</strong>
                from the gallery <strong>{{ $order->gallery->name }}</strong>. The photographer will contact you soon.
            </p>

            <table role="presentation" style="width: 100%; margin: 0 0 24px; border-collapse: collapse; background-color: #f8fafc; border: 1px solid #e2e8f0;">
                <tr>
                    <td style="padding: 12px 16px; color: #475569;">Order</td>
                    <td style="padding: 12px 16px; text-align: right; font-weight: bold;">#{{ $order->id }}</td>
                </tr>
                <tr>
                    <td style="padding: 12px 16px; color: #475569; border-top: 1px solid #e2e8f0;">Gallery</td>
                    <td style="padding: 12px 16px; text-align: right; font-weight: bold; border-top: 1px solid #e2e8f0;">{{ $order->gallery->name }}</td>
                </tr>
                <tr>
                    <td style="padding: 12px 16px; color: #475569; border-top: 1px solid #e2e8f0;">Selected</td>
                    <td style="padding: 12px 16px; text-align: right; font-weight: bold; border-top: 1px solid #e2e8f0;">{{ $pictures->count() }} {{ Str::plural('picture', $pictures->count()) }}</td>
                </tr>
                <tr>
                    <td style="padding: 12px 16px; color: #475569; border-top: 1px solid #e2e8f0;">Submitted</td>
                    <td style="padding: 12px 16px; text-align: right; font-weight: bold; border-top: 1px solid #e2e8f0;">{{ $order->created_at->format('j F Y, H:i') }} UTC</td>
                </tr>
            </table>

            <h2 style="margin: 0 0 12px; font-size: 17px;">Your selected pictures</h2>
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0;">
                <thead>
                    <tr style="background-color: #f8fafc;">
                        <th scope="col" style="padding: 10px 12px; width: 32px; text-align: left; font-size: 13px; color: #475569; border-bottom: 1px solid #e2e8f0;">#</th>
                        <th scope="col" style="padding: 10px 12px; width: 80px; text-align: left; font-size: 13px; color: #475569; border-bottom: 1px solid #e2e8f0;">Picture</th>
                        <th scope="col" style="padding: 10px 12px; text-align: left; font-size: 13px; color: #475569; border-bottom: 1px solid #e2e8f0;">File name</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pictures as $picture)
                        <tr>
                            <td style="padding: 10px 12px; color: #475569; border-bottom: 1px solid #e2e8f0;">{{ $loop->iteration }}</td>
                            <td style="padding: 10px 12px; border-bottom: 1px solid #e2e8f0;">
                                @if ($picture->thumbnail_url !== null)
                                    <img src="{{ $picture->thumbnail_url }}" alt="{{ $picture->original_filename }}" width="80" height="80" style="display: block; width: 80px; height: 80px; border-radius: 6px; background-color: #e2e8f0;">
                                @endif
                            </td>
                            <td style="padding: 10px 12px; word-break: break-all; border-bottom: 1px solid #e2e8f0;">{{ $picture->original_filename }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p style="margin: 24px 0 0; text-align: center;">
                <a href="{{ route('public.gallery', $order->gallery->slug) }}" style="display: inline-block; padding: 12px 24px; background-color: #1d4ed8; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: bold;">Open the gallery</a>
            </p>
        </section>

        <footer style="padding: 16px 24px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 13px; color: #475569; text-align: center;">
            You received this email because this address was entered when the selection was submitted on {{ config('app.name') }}.
        </footer>
    </main>
</body>
</html>
