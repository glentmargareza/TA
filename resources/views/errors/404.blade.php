@extends('errors.layout')
@section('title', 'Halaman Tidak Ditemukan')
@section('code', '404')
@section('heading', 'Halaman tidak ditemukan')
@section('message', 'Alamat yang Anda buka tidak tersedia atau sudah dipindahkan. Periksa kembali tautan Anda atau kembali ke beranda Jeep Wukirsari.')
@section('secondary_action')
    <a href="{{ url('/booking') }}" class="btn btn-secondary">Pesan Jeep</a>
@endsection
