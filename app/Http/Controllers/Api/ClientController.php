<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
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

    public function update(
        UpdateClientRequest $request,
        Client $client
    ): ClientResource {
        $client->update($request->validated());

        $updatedClient = $this->clientQuery
            ->withSummary()
            ->findOrFail($client->getKey());

        return new ClientResource($updatedClient);
    }
}
