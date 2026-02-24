<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LeaderElectionCommand extends Command
{
    protected $signature = 'leader:election 
                            {action : Action to perform (elect|status|resign)}
                            {--type=migration : Type of leadership (migration, queue, etc.)}
                            {--ttl=600 : Time to live for leadership in seconds}';

    protected $description = 'Manage leader election for multi-instance deployments';

    public function handle()
    {
        $action = $this->argument('action');
        $type = $this->option('type');
        $ttl = (int) $this->option('ttl');

        switch ($action) {
            case 'elect':
                $this->electLeader($type, $ttl);
                break;
            case 'status':
                $this->showStatus($type);
                break;
            case 'resign':
                $this->resignLeader($type);
                break;
            default:
                $this->error("Invalid action: {$action}");
                $this->line("Available actions: elect, status, resign");
                return 1;
        }

        return 0;
    }

    private function electLeader($type, $ttl)
    {
        $instanceId = $this->getInstanceId();
        $expiresAt = now()->addSeconds($ttl);

        try {
            // Clean up expired leaders
            DB::table('instance_leaders')
                ->where('leader_type', $type)
                ->where('expires_at', '<', now())
                ->delete();

            // Try to become leader
            $result = DB::table('instance_leaders')->insertOrIgnore([
                'instance_id' => $instanceId,
                'leader_type' => $type,
                'elected_at' => now(),
                'heartbeat_at' => now(),
                'expires_at' => $expiresAt,
                'metadata' => json_encode([
                    'hostname' => gethostname(),
                    'pid' => getmypid(),
                    'php_version' => PHP_VERSION,
                    'elected_by' => 'artisan_command'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            if ($result) {
                $this->info("✓ Successfully elected as leader for {$type}");
                $this->line("Instance ID: {$instanceId}");
                $this->line("Expires at: {$expiresAt}");
            } else {
                $this->warn("✗ Failed to become leader - another instance is already the leader");
                $this->showStatus($type);
            }

        } catch (\Exception $e) {
            $this->error("Leader election failed: " . $e->getMessage());
            return 1;
        }
    }

    private function showStatus($type)
    {
        $instanceId = $this->getInstanceId();
        
        $leader = DB::table('instance_leaders')
            ->where('leader_type', $type)
            ->where('expires_at', '>', now())
            ->first();

        if ($leader) {
            $this->info("Leader Status for {$type}:");
            $this->line("Leader Instance: {$leader->instance_id}");
            $this->line("This Instance: {$instanceId}");
            $this->line("Is Leader: " . ($leader->instance_id === $instanceId ? 'Yes' : 'No'));
            $this->line("Elected At: {$leader->elected_at}");
            $this->line("Last Heartbeat: {$leader->heartbeat_at}");
            $this->line("Expires At: {$leader->expires_at}");
            
            if ($leader->metadata) {
                $metadata = json_decode($leader->metadata, true);
                $this->line("Metadata: " . json_encode($metadata, JSON_PRETTY_PRINT));
            }
        } else {
            $this->warn("No active leader found for {$type}");
            
            // Show expired leaders
            $expiredLeaders = DB::table('instance_leaders')
                ->where('leader_type', $type)
                ->where('expires_at', '<', now())
                ->orderBy('expires_at', 'desc')
                ->limit(5)
                ->get();
                
            if ($expiredLeaders->count() > 0) {
                $this->line("\nRecent expired leaders:");
                foreach ($expiredLeaders as $expired) {
                    $this->line("- {$expired->instance_id} (expired at: {$expired->expires_at})");
                }
            }
        }
    }

    private function resignLeader($type)
    {
        $instanceId = $this->getInstanceId();
        
        $deleted = DB::table('instance_leaders')
            ->where('leader_type', $type)
            ->where('instance_id', $instanceId)
            ->delete();

        if ($deleted) {
            $this->info("✓ Successfully resigned from leadership for {$type}");
        } else {
            $this->warn("✗ Not currently the leader for {$type}");
        }
    }

    private function getInstanceId()
    {
        // Try to get EC2 instance ID
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 2,
                    'method' => 'GET'
                ]
            ]);
            
            $instanceId = @file_get_contents('http://169.254.169.254/latest/meta-data/instance-id', false, $context);
            
            if ($instanceId) {
                return trim($instanceId);
            }
        } catch (\Exception $e) {
            // Ignore errors
        }
        
        // Fallback to hostname + PID
        return gethostname() . '_' . getmypid();
    }
}
