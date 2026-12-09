@extends('errors.marco')
@section('codigo', '403')
@section('titulo', 'No tienes permiso para ver esto')
@section('mensaje', $exception->getMessage() ?: 'Esta sección está reservada para otro tipo de cuenta.')
