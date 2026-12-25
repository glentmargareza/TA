@extends('errors.layout')
@section('title', 'Akses Ditolak')
@section('code', '403')
@section('heading', 'Anda tidak memiliki akses')
@section('message', $exception->getMessage() ?: 'Halaman atau tindakan ini hanya tersedia untuk akun yang berwenang. Silakan masuk dengan akun yang sesuai.')
@section('secondary_action')
    <a href="{{ url('/login') }}" class="btn btn-secondary">Masuk ke Akun</a>
@endsection
