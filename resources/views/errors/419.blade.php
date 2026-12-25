@extends('errors.layout')
@section('title', 'Sesi Berakhir')
@section('code', '419')
@section('heading', 'Sesi formulir sudah berakhir')
@section('message', 'Halaman terlalu lama tidak aktif sehingga token keamanan perlu diperbarui. Muat ulang halaman lalu ulangi tindakan Anda.')
@section('secondary_action')
    <a href="{{ url()->current() }}" class="btn btn-secondary">Muat Ulang</a>
@endsection
