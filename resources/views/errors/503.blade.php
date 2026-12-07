@extends('errors.layout')

@section('title', 'Sedang diperbarui')
@section('code', '503')
@section('heading', 'Web toko sedang diperbarui.')
@section('body', 'Biasanya hanya sebentar. Coba buka lagi beberapa menit lagi. Toko tetap buka setiap hari pukul 07.00 sampai 22.00 WIB, jadi kamu bisa kirim file lewat WhatsApp.')

@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-primary">Muat ulang</a>
    <a href="https://wa.me/6289699982010?text=Halo%20Cipta%20Jaya%20Printing%2C%20saya%20mau%20tanya." target="_blank" rel="noopener noreferrer" class="btn">Kirim lewat WhatsApp</a>
@endsection
