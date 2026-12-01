<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * Upper-case SHA-1 hashes the fake leaked-password API reports as compromised.
     *
     * @var list<string>
     */
    private array $leakedPasswordHashes = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Never call external services from tests. The leaked-password API is
        // faked: nothing is reported as leaked unless fakeLeakedPassword() is used.
        Http::preventStrayRequests();
        Http::fake([
            'api.pwnedpasswords.com/range/*' => function (Request $request) {
                $prefix = Str::afterLast($request->url(), '/');

                $body = collect($this->leakedPasswordHashes)
                    ->filter(fn (string $hash) => str_starts_with($hash, $prefix))
                    ->map(fn (string $hash) => substr($hash, 5).':42')
                    ->implode("\n");

                return Http::response($body);
            },
        ]);
    }

    /**
     * Make the leaked-password API report the given password as compromised.
     */
    protected function fakeLeakedPassword(string $password): void
    {
        $this->leakedPasswordHashes[] = strtoupper(sha1($password));
    }
}
