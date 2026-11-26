<?php
/**
 * app/Views/layout_auth.php
 * Minimal, centered layout for login and other unauthenticated pages.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Sign in', ENT_QUOTES, 'UTF-8') ?> · SBAS</title>
    <style>
        /* ===== Reset & base ===== */
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #1e40af 100%);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            padding: 24px;
            color: #1e293b;
        }

        /* ===== Brand header ===== */
        .auth-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            color: #ffffff;
            font-weight: 600;
            font-size: 18px;
            margin-bottom: 28px;
            text-align: left;
        }
        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 16px;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.4);
            flex-shrink: 0;
        }
        .auth-brand small {
            display: block;
            font-size: 10.5px;
            font-weight: 500;
            color: #94a3b8;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* ===== Auth card ===== */
        .auth-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 18px;
            padding: 36px 32px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3), 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        /* ===== Footer ===== */
        .auth-footer {
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            margin: 28px 0 0;
            letter-spacing: 0.02em;
        }

        /* ===== Form styles inside card ===== */
        .auth-card h2 {
            margin: 0 0 8px;
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
            text-align: center;
        }
        .auth-card > p {
            margin: 0 0 24px;
            font-size: 14px;
            color: #64748b;
            text-align: center;
            line-height: 1.5;
        }
        .auth-card label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin: 18px 0 6px;
        }
        .auth-card input[type="email"],
        .auth-card input[type="password"],
        .auth-card input[type="text"] {
            width: 100%;
            padding: 12px 14px;
            font-size: 15px;
            color: #0f172a;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
            font-family: inherit;
        }
        .auth-card input::placeholder { color: #94a3b8; }
        .auth-card input:focus {
            outline: none;
            border-color: #2563eb;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }
        .auth-card button[type="submit"] {
            display: block;
            width: 100%;
            padding: 13px;
            margin-top: 24px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: transform 0.1s, box-shadow 0.15s, filter 0.15s;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
            font-family: inherit;
        }
        .auth-card button[type="submit"]:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
        }
        .auth-card .alert {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 18px;
            line-height: 1.4;
        }
        .auth-card .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .auth-card .auth-help {
            margin: 22px 0 0;
            text-align: center;
            font-size: 13px;
            color: #64748b;
        }
    </style>
</head>
<body>

<div class="auth-wrap" style="width:100%;max-width:420px;">

    <div class="auth-brand">
        <span class="brand-mark">SB</span>
        <span>SchoolAssess UG
            <small>SBAS · School-Based Assessment</small>
        </span>
    </div>

    <div class="auth-card">
        <?= $content ?? '' ?>
    </div>

    <p class="auth-footer">
        <?= date('Y') ?> · SchoolAssess UG · SBAS v1.0
    </p>

</div>

</body>
</html>