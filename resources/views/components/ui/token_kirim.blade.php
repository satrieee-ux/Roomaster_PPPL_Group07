{{-- Token sekali kirim, dibaca App\Support\KirimSekali. Letakkan di dalam <form method="POST">. --}}
<input type="hidden" name="token_kirim" value="{{ \Illuminate\Support\Str::uuid() }}">
