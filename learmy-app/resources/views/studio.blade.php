<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Learmy AI Music Studio — Learn Piano, Guitar, Violin &amp; More</title>
        <meta name="description" content="Learmy AI Music Studio: interactive piano, guitar, violin and drums with falling notes, a metronome, microphone tuner and an AI tutor coach.">
        @fonts
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#0b0b12] text-zinc-100 antialiased">
        <div id="app"></div>
        <noscript>
            <div style="padding:2rem;text-align:center">Learmy AI Music Studio needs JavaScript enabled.</div>
        </noscript>
    </body>
</html>
