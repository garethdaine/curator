<?php

namespace App\Console\Commands;

use GuzzleHttp\Client;
use Illuminate\Console\Command;
use TradePilot\Proxy\Facades\Proxy;

class TestProxyCommand extends Command
{
    protected $signature = 'news:test-proxy {--count=3 : Number of requests to test}';
    protected $description = 'Test proxy configuration and rotation';

    public function handle()
    {
        $this->info('🔧 Testing Proxy Configuration');
        $this->info('═══════════════════════════════════════════════════════════════');
        $this->newLine();

        // Check if proxy is enabled
        $enabled = config('news-curator.proxy.enabled');
        $this->line("Proxy Enabled: " . ($enabled ? '✓ Yes' : '✗ No'));
        
        if (!$enabled) {
            $this->warn('Proxy is disabled in config. Enable it in .env with NEWS_PROXY_ENABLED=true');
            return Command::FAILURE;
        }

        // Check proxy credentials
        $driver = config('proxy.driver');
        $username = config('proxy.packetstream.username');
        $password = config('proxy.packetstream.password');
        
        $this->line("Driver: {$driver}");
        $this->line("Username: " . ($username ? '✓ Set' : '✗ Not Set'));
        $this->line("Password: " . ($password ? '✓ Set' : '✗ Not Set'));
        $this->newLine();

        if (!$username || !$password) {
            $this->error('Proxy credentials not configured!');
            return Command::FAILURE;
        }

        // Test proxy availability
        $this->info('Testing proxy availability...');
        $isAvailable = Proxy::isAvailable();
        
        if (!$isAvailable) {
            $this->error('Proxy service is not available!');
            return Command::FAILURE;
        }
        
        $this->line('✓ Proxy service is available');
        $this->newLine();

        // Test multiple requests with rotation
        $count = (int) $this->option('count');
        $this->info("Testing {$count} requests with proxy rotation...");
        $this->newLine();

        $client = new Client([
            'timeout' => 10,
            'verify' => false,
            'http_errors' => false,
        ]);

        $results = [];

        for ($i = 1; $i <= $count; $i++) {
            try {
                $this->line("[{$i}/{$count}] Making request...");
                
                // Get fresh proxy config (should rotate)
                $proxyConfig = Proxy::getConfig();
                
                $response = $client->get('https://api.ipify.org?format=json', [
                    'proxy' => $proxyConfig->proxyUrl,
                    'headers' => [
                        'User-Agent' => $proxyConfig->userAgent,
                    ],
                ]);

                if ($response->getStatusCode() === 200) {
                    $data = json_decode($response->getBody()->getContents(), true);
                    $ip = $data['ip'] ?? 'Unknown';
                    $results[] = $ip;
                    
                    $this->line("   IP: {$ip}");
                    $this->line("   ✓ Success");
                } else {
                    $this->line("   ✗ Failed with status: {$response->getStatusCode()}");
                }
            } catch (\Exception $e) {
                $this->line("   ✗ Error: {$e->getMessage()}");
            }
            
            if ($i < $count) {
                sleep(2);
            }
            
            $this->newLine();
        }

        // Show results
        $this->info('═══════════════════════════════════════════════════════════════');
        $this->info('Results:');
        $this->newLine();
        
        $unique = count(array_unique($results));
        $total = count($results);
        
        $this->line("Total Requests: {$total}");
        $this->line("Unique IPs: {$unique}");
        $this->line("Rotation Rate: " . ($total > 0 ? round(($unique / $total) * 100, 1) . '%' : 'N/A'));
        
        if ($unique > 1) {
            $this->newLine();
            $this->info('✓ Proxy rotation is working!');
        } elseif ($unique === 1 && $total > 1) {
            $this->newLine();
            $this->warn('⚠ Proxy is working but not rotating (same IP for all requests)');
            $this->line('This is normal for PacketStream unless you add session modifiers.');
        }

        return Command::SUCCESS;
    }
}
