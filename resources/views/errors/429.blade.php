@extends('errors.layout')

@section('title', 'Terlalu banyak percobaan')
@section('code', '429')
@section('heading', 'Terlalu banyak percobaan dalam waktu singkat.')
@section('body', 'Tunggu sekitar satu menit, lalu coba lagi. Kalau terus muncul, hubungi toko lewat WhatsApp.')

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Ke beranda</a>
    <a href="https://wa.me/6289699982010?text=Halo%20Cipta%20Jaya%20Printing%2C%20saya%20mau%20tanya." target="_blank" rel="noopener noreferrer" class="btn">Tanya lewat WhatsApp</a>
@endsection
