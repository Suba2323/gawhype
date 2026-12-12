
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAWHYYPE Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            margin: 0;
            padding: 30px;
        }
        h1 {
            color: #172033;
        }
        .cards {
            display: flex;
            gap: 20px;
            margin: 25px 0;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            flex: 1;
            box-shadow: 0 2px 10px #ddd;
        }
        .card h2 {
            color: #2563eb;
        }
        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #172033;
            color: white;
        }
    </style>
</head>
<body>

<h1>GAWHYYPE Admin Dashboard</h1>
<p>Welcome, Admin</p>

<div class="cards">
    <div class="card">
        <h3>Total Users</h3>
        <h2>0</h2>
    </div>
    <div class="card">
        <h3>Total Logins</h3>
        <h2>0</h2>
    </div>
</div>

<h2>User Login Details</h2>

<table>
    <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Login Date</th>
        <th>Login Time</th>
    </tr>
    <tr>
        <td colspan="4">No login records yet</td>
    </tr>
</table>

</body>
</html>
