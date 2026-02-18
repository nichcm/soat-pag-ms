<?php

declare(strict_types=1);

namespace App\Http;

use App\Infrastructure\Controller\Pagamento as PagamentoController;
use App\Domain\Entity\Pagamento\RepositorioInterface as PagamentoRepositorio;
use App\Exception\DomainHttpException;
use App\Infrastructure\Presenter\HttpJsonPresenter;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class PagamentoApi
{
    public function __construct(
        public readonly PagamentoController $controller,
        public readonly HttpJsonPresenter   $presenter,
        public readonly PagamentoRepositorio $repositorio,
    ) {}

    public function create(Request $req)
    {
        try {
            $validacao = Validator::make($req->only([
                'ordem_uuid', 'valor', 'metodo_pagamento', 'payer_email', 'parcelas', 'token', 'issuer_id'
            ]), [
                'ordem_uuid'       => ['required', 'string', 'uuid'],
                'valor'            => ['required', 'integer', 'min:1'],
                'metodo_pagamento' => ['required', 'string'],
                'payer_email'      => ['required', 'email'],
                'parcelas'         => ['nullable', 'integer', 'min:1', 'max:12'],
                'token'            => ['nullable', 'string'],
                'issuer_id'        => ['nullable', 'string'],
            ])->stopOnFirstFailure(true);

            if ($validacao->fails()) {
                throw new DomainHttpException($validacao->errors()->first(), Response::HTTP_BAD_REQUEST);
            }

            $dados = $validacao->validated();

            $res = $this->controller->useRepositorio($this->repositorio)->criar(
                ordemUuid:       $dados['ordem_uuid'],
                valor:           $dados['valor'],
                metodoPagamento: $dados['metodo_pagamento'],
                payerEmail:      $dados['payer_email'],
                parcelas:        $dados['parcelas'] ?? 1,
                token:           $dados['token'] ?? null,
                issuerId:        $dados['issuer_id'] ?? null,
            );
        } catch (DomainHttpException $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], $err->getCode());
        } catch (Throwable $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->presenter->setStatusCode(Response::HTTP_CREATED)->toPresent($res);
    }

    public function read(Request $req)
    {
        try {
            $res = $this->controller->useRepositorio($this->repositorio)->listar(
                $req->query('ordem_uuid'),
                $req->query('status'),
            );
        } catch (DomainHttpException $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], $err->getCode());
        } catch (Throwable $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->presenter->setStatusCode(Response::HTTP_OK)->toPresent($res);
    }

    public function readOne(Request $req)
    {
        try {
            $validacao = Validator::make(
                $req->merge(['uuid' => $req->route('uuid')])->only(['uuid']),
                ['uuid' => ['required', 'string', 'uuid']]
            )->stopOnFirstFailure(true);

            if ($validacao->fails()) {
                throw new DomainHttpException($validacao->errors()->first(), Response::HTTP_BAD_REQUEST);
            }

            $res = $this->controller->useRepositorio($this->repositorio)->obterUm($validacao->validated()['uuid']);
        } catch (DomainHttpException $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], $err->getCode());
        } catch (Throwable $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->presenter->setStatusCode(Response::HTTP_OK)->toPresent($res);
    }

    public function estorno(Request $req)
    {
        try {
            $validacao = Validator::make(
                $req->merge(['uuid' => $req->route('uuid')])->only(['uuid']),
                ['uuid' => ['required', 'string', 'uuid']]
            )->stopOnFirstFailure(true);

            if ($validacao->fails()) {
                throw new DomainHttpException($validacao->errors()->first(), Response::HTTP_BAD_REQUEST);
            }

            $res = $this->controller->useRepositorio($this->repositorio)->estornar($validacao->validated()['uuid']);
        } catch (DomainHttpException $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], $err->getCode());
        } catch (Throwable $err) {
            return response()->json(['err' => true, 'msg' => $err->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->presenter->setStatusCode(Response::HTTP_OK)->toPresent($res);
    }
}
