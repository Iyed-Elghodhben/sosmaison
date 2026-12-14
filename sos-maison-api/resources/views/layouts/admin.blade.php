<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SOSMaison Admin — @yield('title')</title>
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        :root {
            /* Same tokens as the mobile app's theme/variables.css, so this
               admin tool reads as part of the same product, not a bolted-on
               generic back-office. */
            --primary: #0e9f6e;
            --primary-dark: #0b7d57;
            --primary-tint: #e3f6ee;
            --ink: #1c2b3a;
            --ink-soft: #6b7c8c;
            --surface: #ffffff;
            --bg: #f3faf7;
            --line: #e3ece8;
            --danger: #c0392b;
            --danger-tint: #fdecea;
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 16px;
            --shadow: 0 1px 2px rgba(28, 43, 58, 0.04), 0 4px 16px -6px rgba(28, 43, 58, 0.08);
            --font-display: Georgia, "Iowan Old Style", ui-serif, serif;
            --font-mono: "SF Mono", Consolas, ui-monospace, monospace;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            background-image: radial-gradient(circle at 1px 1px, rgba(28,43,58,0.05) 1px, transparent 0);
            background-size: 20px 20px;
            color: var(--ink);
            min-height: 100vh;
        }
        header.topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 28px;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
            box-shadow: var(--shadow);
        }
        header.topbar .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 17px;
        }
        header.topbar .brand-mark {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: linear-gradient(155deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex: none;
        }
        header.topbar .brand-mark ion-icon { font-size: 16px; }
        header.topbar form { margin: 0; }
        main {
            max-width: 1040px;
            margin: 0 auto;
            padding: 28px 24px 60px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            padding: 22px 24px;
            margin-bottom: 22px;
        }
        h1 {
            font-family: var(--font-display);
            font-size: 19px;
            font-weight: 700;
            margin: 0 0 18px;
            color: var(--ink);
        }
        h1 .count {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 400;
            color: var(--ink-soft);
        }
        label.field-label { display: block; font-size: 12.5px; font-weight: 600; color: var(--ink-soft); margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.02em; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 10px; border-bottom: 1px solid var(--line); font-size: 14px; vertical-align: middle; }
        th { color: var(--ink-soft); font-weight: 700; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.04em; }
        tr.inactive-row { opacity: 0.5; }
        .icon-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--primary-tint);
            color: var(--primary-dark);
            flex: none;
        }
        .icon-chip ion-icon { font-size: 17px; }
        input[type=text], input[type=email], input[type=password] {
            padding: 9px 11px;
            border: 1.5px solid var(--line);
            border-radius: var(--radius-sm);
            font-size: 14px;
            width: 100%;
            background: var(--bg);
            color: var(--ink);
        }
        input[type=text]:focus, input[type=email]:focus, input[type=password]:focus {
            outline: none;
            border-color: var(--primary);
        }
        table input[type=text] {
            background: transparent;
            border: 1.5px solid transparent;
            padding: 7px 8px;
        }
        table input[type=text]:hover { border-color: var(--line); }
        table input[type=text]:focus { background: var(--surface); border-color: var(--primary); }
        button, .btn {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        button:hover { background: var(--primary-dark); }
        .btn-outline {
            background: none;
            color: var(--ink-soft);
            border: 1.5px solid var(--line);
        }
        .btn-outline:hover { background: var(--bg); color: var(--ink); }
        .btn-danger { background: none; color: var(--danger); border: 1.5px solid var(--danger-tint); }
        .btn-danger:hover { background: var(--danger-tint); }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .status { background: var(--primary-tint); color: var(--primary-dark); padding: 11px 16px; border-radius: var(--radius-sm); margin-bottom: 18px; font-size: 13.5px; font-weight: 600; }
        .errors { background: var(--danger-tint); color: var(--danger); padding: 11px 16px; border-radius: var(--radius-sm); margin-bottom: 18px; font-size: 13.5px; font-weight: 600; }
        .badge { padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: 0.02em; }
        .badge-active { background: var(--primary-tint); color: var(--primary-dark); }
        .badge-inactive { background: #f1f1f1; color: #8a97a3; }
        .inline-form { display: inline; }
        .actions-cell { display: flex; gap: 6px; }
        .search-box { position: relative; margin-bottom: 16px; }
        .search-box input { padding-left: 34px; }
        .search-box ion-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--ink-soft); font-size: 16px; }
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
