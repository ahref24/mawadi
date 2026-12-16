<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Batch print limit</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; }
        main { max-width: 36rem; margin: 10vh auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 2rem; }
        h1 { font-size: 1.125rem; margin: 0 0 0.75rem; }
        p { color: #475569; line-height: 1.6; }
        a { display: inline-block; margin-top: 1rem; background: #0f172a; color: #fff; text-decoration: none; padding: 0.55rem 0.9rem; border-radius: 0.4rem; font-size: 0.875rem; }
    </style>
</head>
<body>
<main>
    <h1>Too many bills for one PDF</h1>
    <p>
        This selection contains <strong>{{ number_format($total) }}</strong> bills.
        The batch printer is limited to <strong>{{ number_format($maximum) }}</strong>
        bills per run so the server stays within its memory and execution limits.
    </p>
    <p>
        Go back and narrow the search or choose a smaller set. You can also print
        the current page from the billing list.
    </p>
    <a href="/billing?status=C">Back to billing</a>
</main>
</body>
</html>
