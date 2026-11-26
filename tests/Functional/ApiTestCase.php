<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        /** @var EntityManagerInterface $em */
        $em   = static::getContainer()->get(EntityManagerInterface::class);
        $tool = new SchemaTool($em);
        $tool->dropDatabase();
        $tool->createSchema($em->getMetadataFactory()->getAllMetadata());
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    protected function api(string $method, string $uri, ?array $body = null, bool $auth = true): array
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if ($auth) {
            $server['HTTP_X_API_KEY'] = 'test-key';
        }

        $this->client->request($method, $uri, [], [], $server, $body === null ? null : json_encode($body, \JSON_THROW_ON_ERROR));

        /** @var array<string, mixed> $data */
        $data = json_decode((string)$this->client->getResponse()->getContent(), true) ?? [];

        return $data;
    }

    protected function seedCatalog(int $reorderLevel = 0): void
    {
        $this->api('POST', '/api/products', ['sku' => 'BOX-M', 'name' => 'Box M', 'reorderLevel' => $reorderLevel]);
        foreach (['A-01', 'A-02', 'B-01'] as $code) {
            $this->api('POST', '/api/locations', ['code' => $code]);
        }
    }

    protected function assertStatus(int $expected): void
    {
        $this->assertSame($expected, $this->client->getResponse()->getStatusCode(), (string)$this->client->getResponse()->getContent());
    }
}
