@extends('errors._layout')
@section('kode', '429')
@section('ikon', 'bi-hourglass-split')
@section('judul', 'Terlalu Banyak Percobaan')
@section('pesan', 'Anda mencoba terlalu sering dalam waktu singkat. Tunggu sekitar 1 menit, lalu coba lagi.')
@section('aksi')
    <a href="javascript:history.back()" class="tbl utama"><i class="bi bi-arrow-left"></i> Kembali</a>
@endsection
