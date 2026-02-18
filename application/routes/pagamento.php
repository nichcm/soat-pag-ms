<?php

use App\Http\PagamentoApi;
use Illuminate\Support\Facades\Route;

Route::post('/pagamento', [PagamentoApi::class, 'create']);
Route::get('/pagamento', [PagamentoApi::class, 'read']);
Route::get('/pagamento/{uuid}', [PagamentoApi::class, 'readOne']);
Route::post('/pagamento/{uuid}/estorno', [PagamentoApi::class, 'estorno']);
