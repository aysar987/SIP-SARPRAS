@extends('errors.layout')
@php $msg = $exception->getMessage(); @endphp
@section('code', '404')
@section('heading', 'Halaman tidak ditemukan')
@section('message', ($msg && ! preg_match('/could not be found|no query results|not found/i', $msg)) ? $msg : 'Halaman atau data yang Anda cari tidak ditemukan.')
