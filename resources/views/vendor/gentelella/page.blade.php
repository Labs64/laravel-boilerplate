{{--
    The CRUD screens of colorlibhq/gentelella-laravel extend "gentelella::page".
    This file replaces the package's shell with the application's admin layout.
    Their views bring their own page header, so ours is left out.
--}}
@extends('admin.layouts.admin')

@section('page-header', '')

{{-- Their forms show validation errors themselves. --}}
@section('own-errors', 'yes')
