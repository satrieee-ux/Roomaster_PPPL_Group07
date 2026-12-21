{{-- Dibuat oleh: Satya Azka Aqilla (5026241199) --}}
{{-- Lifeline boundary pada sequence diagram (CDR v1.0): halaman_password_its (UC-01) --}}
{{-- UC-01 Login MyITS --}}
@extends('layouts.app')

@section('content')
{{-- Simulasi MyITS langkah 2: password tidak dicek sungguhan (hanya simulasi SSO) --}}
<x-myits_card>
  <a href="{{ url('/auth/myits/email') }}" class="mt-4 flex items-center gap-2 text-[14px] leading-5 font-normal text-grey-500">
    <x-icon name="arrow-left" :size="20" /> {{ $email }}
  </a>
  <h2 class="mt-2 text-[18px] leading-7 font-semibold text-grey-800">Enter Password</h2>

  <form action="{{ url('/auth/myits/callback') }}" method="POST" class="mt-3 flex flex-col">
    @csrf
    <input type="hidden" name="email" value="{{ $email }}">
    <x-form_field name="password" type="password" :toggle="false" placeholder="Password MyITS" />

    <div class="mt-3 flex items-center justify-between text-[14px] leading-5">
      <button type="button" data-popup-open="popup-demo" class="font-semibold text-[#3B9BEB]">Forgot Password ?</button>
      <label class="flex items-center gap-2 font-normal text-grey-500">
        <input type="checkbox" name="remember" value="1" class="size-4 rounded-sm border border-grey-500 accent-primary-800"> Remember me
      </label>
    </div>

    <x-button type="submit" variant="primary" size="medium" class="mt-5 w-full bg-[#0A91FF]!">Log In</x-button>
  </form>
</x-myits_card>
@endsection
