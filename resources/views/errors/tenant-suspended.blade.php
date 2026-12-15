<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Account Suspended — {{ $tenant->name ?? ($brand['full_name'] ?? 'Client Workspace') }}</title>
    @if(!empty($brand['favicon_url']))
        <link rel="icon" type="image/png" href="{{ $brand['favicon_url'] }}">
    @endif
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            background: #F1F5F9;
            color: #0B1F3A;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            max-width: 520px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(11, 31, 58, 0.10);
        }
        .card-header {
            background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);
            color: #ffffff;
            padding: 28px 32px;
            text-align: center;
        }
        .badge {
            display: inline-block;
            background: #E11D2E;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
        }
        .card-header h1 { font-size: 22px; font-weight: 700; margin-bottom: 6px; color: #ffffff; }
        .card-header p { font-size: 13px; color: rgba(255,255,255,0.8); }
        .card-body { padding: 28px 32px; }
        .info-box {
            background: #F1F5F9;
            border-left: 4px solid #E11D2E;
            padding: 14px 16px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 20px;
        }
        .contact { font-size: 13px; color: #475569; line-height: 1.7; margin-bottom: 24px; }
        .contact strong { color: #0B1F3A; }
        .actions { display: flex; gap: 12px; justify-content: space-between; align-items: center; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 18px; border-radius: 10px; font-size: 14px; font-weight: 600;
            text-decoration: none; border: none; cursor: pointer;
        }
        .btn-primary { background: #0B1F3A; color: #ffffff; }
        .btn-outline { background: #ffffff; color: #0B1F3A; border: 1px solid #cbd5e1; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <span class="badge">{{ $tenant ? $tenant->statusLabel() : 'ACCESS BLOCKED' }}</span>
            <h1>Workspace Access Paused</h1>
            <p>{{ $tenant->name ?? ($brand['full_name'] ?? 'Client Workspace') }}</p>
        </div>
        <div class="card-body">
            <div class="info-box">
                @if($tenant && ! $tenant->is_active)
                    This organization account has been suspended by the platform administrator.
                @elseif($tenant && $tenant->isBeyondGracePeriod())
                    Your subscription expired on <strong>{{ $tenant->subscription_expires_at?->format('d M Y') }}</strong> and the {{ $tenant->grace_days ?? 7 }}-day grace period has ended.
                @else
                    No active tenant workspace is associated with your account.
                @endif
            </div>

            <div class="contact">
                Please contact platform support to renew or reactivate your subscription:<br>
                @if(!empty($brand['phone']))
                    <strong>Phone / WhatsApp:</strong> {{ $brand['phone'] }}<br>
                @endif
                @if(!empty($brand['email']))
                    <strong>Email:</strong> {{ $brand['email'] }}<br>
                @endif
            </div>

            <div class="actions">
                <a href="{{ url('/') }}" class="btn btn-outline">Back to Home</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Log Out</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
