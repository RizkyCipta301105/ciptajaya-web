@extends('errors.layout')

@section('title', 'Sesi berakhir')
@section('code', '419')
@section('heading', 'Sesi kamu sudah berakhir.')
@section('body', 'Halaman terlalu lama dibiarkan terbuka, jadi isian tadi belum terkirim. Kembali ke halaman sebelumnya, muat ulang, lalu kirim lagi.')

@section('actions')
    <a href="{{ url()->previous() }}" class="btn btn-primary">Kembali ke halaman tadi</a>
    <a href="{{ url('/') }}" class="btn">Ke beranda</a>
@endsection
