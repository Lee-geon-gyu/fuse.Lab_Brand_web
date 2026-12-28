@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('message', '일시적인 오류가 발생했습니다. 잠시 후 다시 시도해 주세요.')
