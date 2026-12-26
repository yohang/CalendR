<?php

declare(strict_types=1);

namespace DaggerModule;

use Dagger\Attribute\DaggerFunction;
use Dagger\Attribute\DaggerObject;
use Dagger\Attribute\DefaultPath;
use Dagger\Attribute\Doc;
use Dagger\Container;
use Dagger\Directory;

use function Dagger\dag;

#[DaggerObject]
#[Doc('A generated module for CalendR functions')]
class CalendR
{
    private const PHP_VERSIONS = ['8.3', '8.4', '8.5', '8.6'];
    private const MAGO_IMAGE = 'ghcr.io/carthage-software/mago:1.71.0';
    private const PHP_CS_FIXER_IMAGE = 'ghcr.io/php-cs-fixer/php-cs-fixer:3.95-php8.4';

    #[DaggerFunction]
    #[Doc('Build test environnment')]
    public function build(
        #[DefaultPath('.')] Directory $source,
        string $phpVersion = '8.4',
        string $dependencyVersion = 'highest',
    ): Container {
        $composerCache = dag()->cacheVolume('composer');

        $composer = dag()
            ->container()
            ->from('composer:2');

        $installPhpExtensions = dag()
            ->http('https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions');

        $pie = dag()
            ->http('https://github.com/php/pie/releases/latest/download/pie.phar');

        $container = dag()
            ->container()
            ->from('php:'.$phpVersion)
            ->withFile('/usr/local/bin/install-php-extensions', $installPhpExtensions, 0755)
            ->withFile('/usr/local/bin/pie', $pie, 0755)
            ->withExec(['install-php-extensions', 'zip', 'opcache', 'mbstring'])
            // PHP images have no PECL since 8.6, which install-php-extensions needs for Xdebug: PIE installs it instead.
            // No stable Xdebug release supports PHP 8.6 yet: allow a pre-release there.
            ->withExec(['pie', 'install', '--auto-install-build-tools', version_compare($phpVersion, '8.6', '>=') ? 'xdebug/xdebug:@alpha' : 'xdebug/xdebug'])
            ->withEnvVariable('XDEBUG_MODE', 'coverage')
            ->withFile('/usr/bin/composer', $composer->file('/usr/bin/composer'))
            ->withWorkdir('/app')
            ->withFile('composer.json', $source->file('composer.json'))
            ->withMountedCache('/root/.composer/cache', $composerCache);

        if ('lowest' === $dependencyVersion) {
            $container = $container
                ->withExec(['composer', 'update', '--prefer-lowest']);
        }

        return $container
            ->withExec(['composer', 'install'])
            ->withDirectory('src', $source->directory('src'))
            ->withDirectory('tests', $source->directory('tests'))
            ->withFile('phpunit.xml.dist', $source->file('phpunit.xml.dist'))
            ->withFile('infection.json5', $source->file('infection.json5'));
    }

    #[DaggerFunction]
    #[Doc('Run test suite')]
    public function test(
        #[DefaultPath('.')] Directory $source,
        string $phpVersion = '8.4',
        string $dependencyVersion = 'highest',
        ?string $coverallsRepoToken = null,
        ?string $ciName = null,
        ?string $ciJobId = null,
        ?string $ciBranch = null,
    ): string
    {
        $container = $this
            ->build($source, $phpVersion, $dependencyVersion)
            ->withFile('/tmp/coveralls-linux.tar.gz', dag()->http('https://coveralls.io/coveralls-linux.tar.gz'))
            ->withExec(['tar', '-xvzf', '/tmp/coveralls-linux.tar.gz', '-C', '/usr/local/bin']);


        $exec = ['php', './vendor/bin/phpunit', '--coverage-text'];
        if ($coverallsRepoToken) {
            $exec[] = '--coverage-clover=build/logs/clover.xml';

            $container = $container->withEnvVariable('COVERALLS_REPO_TOKEN', $coverallsRepoToken);
        }

        if ($ciName && $ciJobId && $ciBranch) {
            $container = $container
                ->withEnvVariable('CI_NAME', $ciName)
                ->withEnvVariable('CI_JOB_ID', $ciJobId)
                ->withEnvVariable('CI_BRANCH', $ciBranch);
        }

        $container = $container->withExec($exec);

        if ($coverallsRepoToken) {
            $container = $container->withExec(['coveralls', 'report']);
        }

        return $container
            ->stdout();
    }

    #[DaggerFunction]
    #[Doc('Run test suite for all supported PHP versions')]
    public function testAll(#[DefaultPath('.')] Directory $source): string
    {
        $output = '';
        foreach (self::PHP_VERSIONS as $phpVersion) {
            $output .= $this->test($source, $phpVersion);
            $output .= $this->test($source, $phpVersion, 'lowest');
        }

        return $output;
    }

    #[DaggerFunction]
    #[Doc('Mago linter')]
    public function lint(#[DefaultPath('.')] Directory $source): string
    {
        return $this
            ->mago($source)
            ->withExec(['mago', 'lint'])
            ->stdout();
    }

    #[DaggerFunction]
    #[Doc('Mago static analysis')]
    public function analyze(#[DefaultPath('.')] Directory $source): string
    {
        // The analyzer only reads the dependencies: no need for the PHP version or the extensions they run on.
        $vendor = dag()
            ->container()
            ->from('composer:2')
            ->withWorkdir('/app')
            ->withFile('composer.json', $source->file('composer.json'))
            ->withMountedCache('/tmp/cache', dag()->cacheVolume('composer'))
            ->withExec(['composer', 'install', '--ignore-platform-reqs', '--no-scripts', '--no-plugins'])
            ->directory('vendor');

        return $this
            ->mago($source)
            ->withDirectory('vendor', $vendor)
            ->withExec(['mago', 'analyze'])
            ->stdout();
    }

    #[DaggerFunction]
    #[Doc('PHP-CS-Fixer code style check')]
    public function phpCsFixer(#[DefaultPath('.')] Directory $source): string
    {
        return dag()
            ->container()
            ->from(self::PHP_CS_FIXER_IMAGE)
            ->withWorkdir('/app')
            ->withDirectory('src', $source->directory('src'))
            ->withDirectory('tests', $source->directory('tests'))
            ->withFile('.php-cs-fixer.dist.php', $source->file('.php-cs-fixer.dist.php'))
            ->withExec(['php-cs-fixer', 'fix', '--dry-run', '--diff', '--ansi'])
            ->stdout();
    }

    #[DaggerFunction]
    #[Doc('Infection mutation testing')]
    public function infection(
        #[DefaultPath('.')] Directory $source,
        ?string $strykerDashboardApiKey = null,
        ?string $githubActions = null,
        ?string $githubRepository = null,
        ?string $githubRef = null,
    ): string {
        $container = $this
            ->build($source)
            ->withExec(['apt-get', 'update'])
            ->withExec(['apt-get', 'install', '-y', 'git'])
            ->withDirectory('.git', $source->directory('.git'));

        $exec = ['./vendor/bin/infection', '--threads=1', '--min-msi=97'];

        if ($strykerDashboardApiKey && $githubActions) {
            $exec[] = '--logger-github=true';

            $container = $container
                ->withEnvVariable('GITHUB_ACTIONS', $githubActions)
                ->withEnvVariable('GITHUB_REPOSITORY', $githubRepository)
                ->withEnvVariable('GITHUB_REF', $githubRef)
                ->withEnvVariable('STRYKER_DASHBOARD_API_KEY', $strykerDashboardApiKey);
        }

        return $container
            ->withExec($exec)
            ->stdout();
    }

    #[DaggerFunction]
    #[Doc('Opens a PHP Aware shell')]
    public function cli(#[DefaultPath('.')] Directory $source, string $phpVersion = '8.4'): Container
    {
        return $this
            ->build($source, $phpVersion)
            ->withMountedDirectory('/app', $source)
            ->terminal();
    }

    private function mago(Directory $source): Container
    {
        return dag()
            ->container()
            ->from(self::MAGO_IMAGE)
            ->withWorkdir('/app')
            ->withDirectory('src', $source->directory('src'))
            ->withDirectory('tests', $source->directory('tests'))
            ->withFile('mago.toml', $source->file('mago.toml'));
    }
}
