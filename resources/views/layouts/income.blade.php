<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Personal tracker</title>
    <style>
        body { font: 16px system-ui, sans-serif; color: #17212b; background: #f3f5f8; margin: 0; }
        main { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        h1 { font-size: 1.8rem; }
        a { color: #1558a3; }
        .panel { background: white; padding: 1.25rem; border-radius: .5rem; margin: 1rem 0; }
        label { display: block; font-weight: 600; margin-top: 1rem; }
        input, select, textarea { box-sizing: border-box; display: block; width: 100%; max-width: 38rem; padding: .6rem; margin-top: .3rem; border: 1px solid #9caabc; border-radius: .3rem; font: inherit; }
        button, .button { display: inline-block; font: inherit; color: white; background: #1558a3; border: 0; border-radius: .3rem; padding: .6rem .9rem; cursor: pointer; text-decoration: none; }
        .danger { background: #99352e; }
        .error { color: #9a211a; } .muted { color: #536273; }
        table { width: 100%; border-collapse: collapse; } th, td { padding: .65rem; border-bottom: 1px solid #dfe5ec; text-align: left; vertical-align: top; }
        .table-scroll { overflow-x: auto; } .actions { display: flex; gap: .75rem; align-items: center; } .pagination { display: flex; gap: 1rem; margin-top: 1rem; }
    </style>
</head>
<body>
<main>
    @yield('content')
</main>
</body>
</html>
