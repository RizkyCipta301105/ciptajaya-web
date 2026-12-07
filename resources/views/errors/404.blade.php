@extends('errors.layout')

@section('title', 'Halaman tidak ditemukan')
@section('code', '404')
@section('heading', 'Halaman ini tidak ditemukan.')
@section('body', 'Alamatnya mungkin salah ketik, atau produknya sudah tidak dijual lagi. Coba cari layanan dari katalog, atau tanya langsung lewat WhatsApp.')

@section('actions')
    <a href="{{ url('/katalog') }}" class="btn btn-primary">Buka katalog</a>
    <a href="{{ url('/') }}" class="btn">Ke beranda</a>
    <a href="https://wa.me/6289699982010?text=Halo%20Cipta%20Jaya%20Printing%2C%20saya%20mau%20tanya." target="_blank" rel="noopener noreferrer" class="btn">Tanya lewat WhatsApp</a>
@endsection
