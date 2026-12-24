@extends('errors.layout')
@section('code', '413')
@section('icon', 'bi-file-earmark-x')
@section('message', __('The files you selected are too large to upload together (server limit :limit). Go back and upload fewer or smaller files at a time.', ['limit' => ini_get('post_max_size')]))
