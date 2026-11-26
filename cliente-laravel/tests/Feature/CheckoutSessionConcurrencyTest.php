<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CheckoutSessionConcurrencyTest extends TestCase
{
    public function test_public_request_and_checkout_serialize_on_the_same_file_session(): void
    {
        $files = new Filesystem();
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'checkout-lock-'.Str::uuid();
        $files->makeDirectory($directory);
        $id = Str::random(40);
        $session = new Store('test', new FileSessionHandler($files, $directory, 120), $id);
        $session->put('cart', [12 => 2]);
        $session->save();

        $worker = <<<'PHP'
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        [$directory, $id, $role] = array_slice($argv, 1);
        config([
            'session.driver' => 'file', 'session.files' => $directory, 'session.encrypt' => false,
            'session.block_store' => 'file', 'session.lottery' => [0, 100],
            'cache.stores.file.path' => $directory, 'cache.stores.file.lock_path' => $directory,
        ]);
        $request = Illuminate\Http\Request::create('/', 'GET', [], [config('session.cookie') => $id]);
        $route = new Illuminate\Routing\Route(['GET'], '/', fn () => null);
        if ($role === 'checkout') {
            $route->block(20, 15);
            touch($directory.'/checkout-ready');
        }
        $request->setRouteResolver(fn () => $route);
        $app->make(Illuminate\Session\Middleware\StartSession::class)->handle($request, function ($request) use ($directory, $role) {
            if ($role === 'public') {
                touch($directory.'/public-loaded');
                $deadline = microtime(true) + 15;
                while (!is_file($directory.'/release')) {
                    if (microtime(true) > $deadline) throw new RuntimeException('Public request gate timed out.');
                    usleep(20000);
                }
            } else {
                touch($directory.'/checkout-entered');
                $request->session()->forget('cart');
                $request->session()->put('customer_checkout', ['state' => 'confirmed', 'order_id' => 8]);
            }

            return new Symfony\Component\HttpFoundation\Response();
        });
        PHP;

        $public = new Process([PHP_BINARY, '-r', $worker, $directory, $id, 'public'], base_path(), timeout: 20);
        $checkout = new Process([PHP_BINARY, '-r', $worker, $directory, $id, 'checkout'], base_path(), timeout: 20);
        try {
            $public->start();
            $this->waitForMarker($directory.'/public-loaded', $public);
            $checkout->start();
            $this->waitForMarker($directory.'/checkout-ready', $checkout);
            usleep(300000);
            $this->assertFileDoesNotExist($directory.'/checkout-entered');
            touch($directory.'/release');
            $public->wait();
            $checkout->wait();
            $this->assertTrue($public->isSuccessful(), $public->getErrorOutput().$public->getOutput());
            $this->assertTrue($checkout->isSuccessful(), $checkout->getErrorOutput().$checkout->getOutput());
            $this->assertFileExists($directory.'/checkout-entered');

            $fresh = new Store('test', new FileSessionHandler($files, $directory, 120), $id);
            $fresh->start();
            $this->assertFalse($fresh->has('cart'));
            $this->assertSame(['state' => 'confirmed', 'order_id' => 8], $fresh->get('customer_checkout'));
        } finally {
            $public->stop();
            $checkout->stop();
            $files->deleteDirectory($directory);
        }
    }

    private function waitForMarker(string $path, Process $process): void
    {
        $deadline = microtime(true) + 8;
        while (!is_file($path) && $process->isRunning() && microtime(true) < $deadline) {
            usleep(20000);
        }
        $this->assertFileExists($path, $process->getErrorOutput().$process->getOutput());
    }
}
