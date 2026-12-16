<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\DemoResetContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:demo-reset',
    description: 'Wipes all data and reseeds demo content if anything changed since the last reset. Destructive — only runs when APP_DEMO_MODE=1, or with --force.',
)]
class DemoResetCommand extends Command
{
    private const STATE_TABLE = 'demo_reset_state';

    public function __construct(
        private readonly Connection $connection,
        private readonly DemoResetContext $resetContext,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Bypass the APP_DEMO_MODE safety check and the unchanged-since-last-reset skip');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = (bool) $input->getOption('force');

        $demoMode = ($_SERVER['APP_DEMO_MODE'] ?? $_ENV['APP_DEMO_MODE'] ?? '0') === '1';
        if (!$demoMode && !$force) {
            $io->error('Refusing to run: APP_DEMO_MODE is not set to "1". This command destroys all data. Pass --force to override.');
            return Command::FAILURE;
        }

        if (!$force && !$this->isDirty()) {
            $io->text('No changes since the last reset — database is already default. Skipping.');
            return Command::SUCCESS;
        }

        $io->title('Resetting demo database...');

        $tables = array_filter(
            $this->connection->createSchemaManager()->listTableNames(),
            static fn (string $table): bool => !in_array($table, ['doctrine_migration_versions', self::STATE_TABLE], true),
        );

        $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($tables as $table) {
            $this->connection->executeStatement(sprintf('TRUNCATE TABLE `%s`', $table));
            $io->text("Truncated {$table}");
        }
        $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');

        foreach (['tickets', 'articles'] as $dir) {
            $path = $this->projectDir . '/public/uploads/' . $dir;
            if (!is_dir($path)) {
                continue;
            }
            foreach (glob($path . '/*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            $io->text("Cleared uploads/{$dir}");
        }

        $io->section('Reseeding demo data...');
        $this->resetContext->startReset();
        try {
            foreach (['app:create-users', 'app:populate-database', 'app:create-dummy-articles'] as $command) {
                $this->getApplication()?->find($command)->run(new ArrayInput([]), $output);
            }
        } finally {
            $this->resetContext->endReset();
        }

        $this->connection->executeStatement(sprintf('UPDATE `%s` SET dirty = 0 WHERE id = 1', self::STATE_TABLE));

        $io->success('Demo database reset and reseeded.');

        return Command::SUCCESS;
    }

    private function isDirty(): bool
    {
        $dirty = $this->connection->fetchOne(
            sprintf('SELECT dirty FROM `%s` WHERE id = 1', self::STATE_TABLE)
        );

        // No row / no table (shouldn't happen post-migration) — be safe, reset.
        return $dirty === false || (bool) $dirty;
    }
}
