@extends('errors.layout')

@section('title', 'Ada gangguan')
@section('code', '500')
@section('heading', 'Ada gangguan di server kami.')
@section('body', 'Permintaanmu belum berhasil diproses. Coba muat ulang halaman ini beberapa saat lagi. Kalau sedang pesan atau bayar dan masih gagal, kirim pesananmu lewat WhatsApp.')

@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-primary">Muat ulang</a>
    <a href="{{ url('/') }}" class="btn">Ke beranda</a>
    <a href="https://wa.me/6289699982010?text=Halo%20Cipta%20Jaya%20Printing%2C%20saya%20mau%20tanya." target="_blank" rel="noopener noreferrer" class="btn">Tanya lewat WhatsApp</a>
@endsection
