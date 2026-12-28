@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('message', '요청을 처리할 수 없습니다. 주소를 확인한 뒤 다시 시도해 주세요.')
