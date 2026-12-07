@extends('errors.layout')

@section('title', 'Akses ditolak')
@section('code', '403')
@section('heading', 'Kamu tidak punya akses ke halaman ini.')
@section('body', 'Halaman ini khusus untuk akun tertentu, misalnya panel admin toko atau pesanan milik akun lain. Kalau kamu pengelola toko, masuk pakai akun admin.')

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Ke beranda</a>
    <a href="{{ url('/pesanan') }}" class="btn">Pesanan saya</a>
@endsection
