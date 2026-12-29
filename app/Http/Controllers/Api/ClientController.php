<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexClientRequest;
use App\Http\Resources\ClientResource;
use App\Queries\ClientQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function __construct(
        private readonly ClientQuery $clientQuery
    ) {}

    public function index(
        IndexClientRequest $request
    ): AnonymousResourceCollection {
        $clients = $this->clientQuery->paginate(
            $request->validated()
        );

        return ClientResource::collection($clients);
    }
}
