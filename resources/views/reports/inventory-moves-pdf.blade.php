<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Inventory movement report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #999; padding: 4px; text-align: left; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        tr { page-break-inside: avoid; } thead { display: table-header-group; }
    </style>
</head>
<body>
    <h1>Inventory movement report</h1>
    <p>History includes location edits and starts when movement tracking was installed.</p>
    @include('reports.inventory-move-filters')
    @include('reports.inventory-move-entries')
</body>
</html>
