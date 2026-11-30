<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iPhoneHub UML</title>
    <style>
        html, body { min-height: 100%; margin: 0; background: #ffffff; }
        body { display: grid; padding: 24px; box-sizing: border-box; }
        #canvas { display: table; margin: 0 auto; align-self: start; }
    </style>
</head>
<body>
    <canvas id="canvas"></canvas>

    <script src="{{ asset('vendor/uml/graphre.js') }}"></script>
    <script src="{{ asset('vendor/uml/nomnoml.js') }}"></script>
    <script>
        const canvas = document.getElementById('canvas');
        const source = `{!! $source !!}`;
        nomnoml.draw(canvas, source);
    </script>
</body>
</html>
