<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class UserControllerTest extends WebTestCase
{
    private $client;
    private $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Clean up users
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();
        $this->em->clear();

        // Create root and normal user
        $root = new User();
        $root
            ->setLogin('root')
            ->setPhone('11111111')
            ->setPass('rootpass')
            ->setRoles(['ROLE_ROOT'])
        ;

        $user = new User();
        $user
            ->setLogin('john')
            ->setPhone('22222222')
            ->setPass('johnpass')
            ->setRoles(['ROLE_USER'])
        ;

        $this->em->persist($root);
        $this->em->persist($user);
        $this->em->flush();

        $this->rootId = $root->getId();
        $this->johnId = $user->getId();
    }

    private function getToken(string $login, string $pass): string
    {
        $this->client->request('POST', '/v1/api/login_check', [], [], ['CONTENT_TYPE' => 'application/json'],
            json_encode(['username' => $login, 'password' => $pass])
        );
        $data = json_decode($this->client->getResponse()->getContent(), true);
        return $data['token'] ?? '';
    }

    public function testCreateUserAsRoot(): void
    {
        $token = $this->getToken('root', 'rootpass');
        $this->client->request('POST', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['login' => 'alice', 'phone' => '33333333', 'pass' => 'alice123']));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $content = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $content);
        $this->assertEquals('alice', $content['login']);
        $this->assertEquals('alice123', $content['pass']);
    }

    public function testCreateUserAsNormalUserForbidden(): void
    {
        $token = $this->getToken('john', 'johnpass');
        $this->client->request('POST', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], json_encode(['login' => 'bob', 'phone' => '4444', 'pass' => 'bob']));
        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testGetOwnDataAsUser(): void
    {
        $token = $this->getToken('john', 'johnpass');
        $this->client->request('GET', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['id' => $this->johnId]));

        $this->assertResponseStatusCodeSame(200);
        $content = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('john', $content['login']);
        $this->assertArrayNotHasKey('id', $content);
    }

    public function testGetOtherDataAsUserForbidden(): void
    {
        $token = $this->getToken('john', 'johnpass');
        $this->client->request('GET', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['id' => $this->rootId]));

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testUpdateOwnDataAsUser(): void
    {
        $token = $this->getToken('john', 'johnpass');
        $this->client->request('PUT', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['id' => $this->johnId, 'login' => 'johnny', 'phone' => '55555555', 'pass' => 'newpass']));
        $this->assertResponseStatusCodeSame(200);
        $this->assertJsonStringEqualsJsonString('{"id":'.$this->johnId.'}', $this->client->getResponse()->getContent());
    }

    public function testDeleteAsUserForbidden(): void
    {
        $token = $this->getToken('john', 'johnpass');
        $this->client->request('DELETE', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['id' => $this->johnId]));

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testDeleteAsRoot(): void
    {
        $token = $this->getToken('root', 'rootpass');
        $this->client->request('DELETE', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['id' => $this->johnId]));

        $this->assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    public function testValidationError(): void
    {
        $token = $this->getToken('root', 'rootpass');
        $this->client->request('POST', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['login' => 'toolonglogin', 'phone' => '123', 'pass' => '123']));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
