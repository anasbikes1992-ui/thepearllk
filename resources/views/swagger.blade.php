<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>PearlHub API Docs</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css" />
    <style>
        html, body { margin: 0; padding: 0; background: #f6f7fb; }
        .topbar { display: none; }
        #swagger-ui { max-width: 1280px; margin: 0 auto; }
        .docs-header {
            max-width: 1280px;
            margin: 0 auto;
            padding: 14px 20px;
            font-family: Segoe UI, sans-serif;
            color: #1f2937;
        }
        .docs-header h1 { margin: 0; font-size: 20px; }
        .docs-header p { margin: 4px 0 0; font-size: 13px; color: #4b5563; }
    </style>
</head>
<body>
    <div class="docs-header">
        <h1>PearlHub API Swagger UI</h1>
        <p>Bundled spec: /docs/openapi.yaml</p>
    </div>
    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
    <script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-standalone-preset.js"></script>
    <script>
        window.ui = SwaggerUIBundle({
            url: '/docs/openapi.yaml',
            dom_id: '#swagger-ui',
            deepLinking: true,
            presets: [SwaggerUIBundle.presets.apis, SwaggerUIStandalonePreset],
            layout: 'BaseLayout',
            persistAuthorization: true,
            docExpansion: 'none',
            defaultModelsExpandDepth: 1,
            defaultModelExpandDepth: 2,
        });
    </script>
</body>
</html>
