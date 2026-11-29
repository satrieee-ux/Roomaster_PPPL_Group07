{{-- Rangka halaman error dalam bingkai HP. Sengaja berdiri sendiri (tanpa layouts.app, Vite, database,
     atau sesi login) supaya tetap tampil walau bagian itu yang bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>@yield('judul') - Roomaster</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { height: 100vh; height: 100dvh; display: flex; align-items: center; justify-content: center;
           background: #E5E7EA; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    main { width: 100%; max-width: 390px; height: 100%; max-height: 844px; display: flex; flex-direction: column;
           align-items: center; justify-content: center; gap: 12px; padding: 24px; text-align: center;
           background: #F9FAFB; overflow-y: auto; }
    @media (min-width: 768px) { main { height: 844px; border-radius: 40px; border: 1px solid #D2D5DB; } }
    .kode { font-size: 48px; line-height: 56px; font-weight: 800; color: #153343; }
    h1 { font-size: 18px; line-height: 28px; font-weight: 600; color: #212936; }
    p { font-size: 14px; line-height: 20px; color: #6D717F; }
    a { display: block; width: 100%; margin-top: 12px; padding: 12px; border-radius: 999px;
        background: #153343; color: #fff; font-size: 14px; font-weight: 600; text-decoration: none; }
  </style>
</head>
<body>
  <main>
    <div class="kode">@yield('kode')</div>
    <h1>@yield('judul')</h1>
    <p>@yield('pesan')</p>
    <a href="@yield('tujuan', url('/home'))">@yield('tombol', 'Kembali ke Beranda')</a>
  </main>
</body>
</html>
