<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Employee ID Card - {{ $employee->user->employee_id }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #fff;
            color: #2c3e50;
            text-align: center;
        }
        .card-container {
            width: 220px;
            height: 350px;
            margin: 10px auto;
            border: 2px solid #34495e;
            border-radius: 10px;
            padding: 15px;
            box-sizing: border-box;
            position: relative;
        }
        .header {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            color: #3498db;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .photo-container {
            margin-bottom: 15px;
        }
        .photo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            border: 2px solid #bdc3c7;
            object-fit: cover;
        }
        .name {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 5px 0;
            color: #2c3e50;
            text-transform: uppercase;
        }
        .designation {
            font-size: 11px;
            color: #7f8c8d;
            margin: 0 0 15px 0;
            font-style: italic;
        }
        .info-table {
            width: 100%;
            font-size: 10px;
            margin-bottom: 15px;
            border-top: 1px dashed #eee;
            padding-top: 10px;
        }
        .info-table td {
            padding: 3px 0;
            text-align: left;
        }
        .info-table td.label {
            font-weight: bold;
            color: #34495e;
            width: 40%;
        }
        .info-table td.value {
            color: #7f8c8d;
            text-align: right;
            width: 60%;
        }
        .footer {
            position: absolute;
            bottom: 15px;
            left: 0;
            right: 0;
            font-size: 9px;
            color: #95a5a6;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .logo-placeholder {
            margin-top: 5px;
            font-size: 14px;
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="card-container">
        <div class="header">
            {{ \App\Models\Setting::get('lab_name', 'Barak Lab') }}
        </div>
        
        <div class="photo-container">
            @if($employee->photo)
                <img src="{{ public_path('storage/' . $employee->photo) }}" class="photo" alt="Photo">
            @else
                <img src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png" class="photo" alt="Default Avatar">
            @endif
        </div>
        
        <div class="name">{{ $employee->full_name }}</div>
        <div class="designation">{{ $employee->designation->name ?? 'Staff Member' }}</div>
        
        <table class="info-table">
            <tr>
                <td class="label">Employee ID:</td>
                <td class="value">{{ $employee->user->employee_id }}</td>
            </tr>
            <tr>
                <td class="label">Department:</td>
                <td class="value">{{ $employee->department->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td class="label">Joining Date:</td>
                <td class="value">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</td>
            </tr>
        </table>
        
        <div class="footer">
            <div class="logo-placeholder">
                <i class="fas fa-flask"></i> LIS SECURE
            </div>
            AUTHORIZED SIGNATURE
        </div>
    </div>
</body>
</html>
