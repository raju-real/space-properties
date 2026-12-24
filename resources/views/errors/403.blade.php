@extends('errors.layout')
@section('code', '403')
@section('icon', 'bi-shield-lock')
@section('message', $exception->getMessage() ?: __('You do not have permission to access this section.'))
