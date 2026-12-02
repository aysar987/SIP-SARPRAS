@extends('errors.layout')
@php $msg = $exception->getMessage(); @endphp
@section('code', '403')
@section('heading', 'Akses ditolak')
@section('message', ($msg && ! preg_match('/unauthorized|forbidden|signature/i', $msg)) ? $msg : 'Anda tidak memiliki akses ke halaman ini.')
