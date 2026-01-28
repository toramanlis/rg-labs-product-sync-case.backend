<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
            <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #0a0a0a;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .container {
            max-width: 600px;
            text-align: center;
        }
        h1 { font-size: 2.5rem; margin-bottom: 1rem; }
        p { color: #999; margin-bottom: 2rem; line-height: 1.6; }
        .endpoints {
            background: #161616;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 2rem;
            text-align: left;
        }
        .endpoint {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #2a2a2a;
        }
        .endpoint:last-child { border-bottom: none; margin-bottom: 0; }
        .method { 
            display: inline-block;
            padding: 0.25rem 0.5rem;
            background: #f53003;
            color: white;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }
        .method.get { background: #10b981; }
        .method.post { background: #3b82f6; }
        .path { font-family: monospace; color: #fff; }
            </style>
    </head>
<body>
    <div class="container">
        <h1>Product Sync API</h1>
        <p>Backend API for syncing product data from 3rd party providers</p>
        
        <div class="endpoints">
            <div class="endpoint">
                <span class="method get">GET</span>
                <span class="path">/api/health</span>
            </div>
            <div class="endpoint">
                <span class="method get">GET</span>
                <span class="path">/api/products</span>
            </div>
            <div class="endpoint">
                <span class="method post">POST</span>
                <span class="path">/api/sync/trigger</span>
            </div>
            <div class="endpoint">
                <span class="method get">GET</span>
                <span class="path">/api/sync/status</span>
            </div>
            <div class="endpoint">
                <span class="method get">GET</span>
                <span class="path">/api/sync/history</span>
                </div>
            <div class="endpoint">
                <span class="method get">GET</span>
                <span class="path">/api/sync/failed-jobs</span>
                </div>
        </div>
    </div>
    </body>
</html>
