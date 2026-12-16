<?php

use App\Kernel;
use App\Entity\User;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (file_exists(dirname(__DIR__).'/.env')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();

$container = $kernel->getContainer();
if ($container->has('test.service_container')) {
    $container = $container->get('test.service_container');
}

$em = $container->get('doctrine.orm.entity_manager');

// Precomputed via: php bin/console security:hash-password 123 "App\Entity\User" --no-interaction
$passwordHash = '$2y$13$stkTdDRbFEmcINE1C0tabuI.DEQKDyJ/.9Tn..Ck9ZAyz8o2NBRFK';

$accounts = [
    ['email' => 'admin@ecospot.local', 'firstname' => 'Admin', 'lastname' => 'User', 'roles' => ['ROLE_ADMIN']],
    ['email' => 'ngo@ecospot.local', 'firstname' => 'NGO', 'lastname' => 'User', 'roles' => ['ROLE_NGO']],
    ['email' => 'user@ecospot.local', 'firstname' => 'Normal', 'lastname' => 'User', 'roles' => ['ROLE_USER']],
];

$creator = null;
foreach ($accounts as $data) {
    $user = $em->getRepository(User::class)->findOneBy(['emailAddress.email' => $data['email']]);

    if (!$user) {
        $user = new User();
        $user->setEmail($data['email']);
        $user->setFirstname($data['firstname']);
        $user->setLastname($data['lastname']);
        $user->setRoles($data['roles']);
        $user->setPassword($passwordHash);
        $user->setCreatedBy($creator ?? $user);

        $em->persist($user);
        $em->flush();
        echo "Created {$data['email']} ({$data['roles'][0]})\n";
    } else {
        echo "{$data['email']} already exists\n";
    }

    $creator ??= $user;
}
