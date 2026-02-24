<?php

/**
 * Simple leader election script for AWS Beanstalk instances
 * Usage: php leader_election.php [migration|queue] [ttl_seconds]
 */

require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\DB;

// Bootstrap Laravel's database connection
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

class LeaderElection
{
    private $instanceId;
    private $leaderType;
    private $ttl;
    
    public function __construct($leaderType = 'migration', $ttl = 300)
    {
        $this->leaderType = $leaderType;
        $this->ttl = $ttl; // Time to live in seconds
        $this->instanceId = $this->getInstanceId();
    }
    
    private function getInstanceId()
    {
        // Try to get EC2 instance ID from metadata service
        $context = stream_context_create([
            'http' => [
                'timeout' => 2,
                'method' => 'GET',
                'header' => 'X-aws-ec2-metadata-token: ' . $this->getMetadataToken()
            ]
        ]);
        
        $instanceId = @file_get_contents('http://169.254.169.254/latest/meta-data/instance-id', false, $context);
        
        if ($instanceId) {
            return trim($instanceId);
        }
        
        // Fallback to hostname + process ID for local development
        return gethostname() . '_' . getmypid();
    }
    
    private function getMetadataToken()
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => 2,
                'method' => 'PUT',
                'header' => 'X-aws-ec2-metadata-token-ttl-seconds: 21600'
            ]
        ]);
        
        $token = @file_get_contents('http://169.254.169.254/latest/api/token', false, $context);
        return $token ? trim($token) : '';
    }
    
    public function electLeader()
    {
        try {
            // First, clean up expired leaders
            $this->cleanupExpiredLeaders();
            
            // Try to become leader
            if ($this->tryElectSelf()) {
                echo "✓ Successfully elected as leader for {$this->leaderType}\n";
                return true;
            }
            
            // Check if we're already the leader
            if ($this->isCurrentLeader()) {
                echo "✓ Already the leader for {$this->leaderType}\n";
                $this->updateHeartbeat();
                return true;
            }
            
            echo "✗ Another instance is the leader for {$this->leaderType}\n";
            return false;
            
        } catch (Exception $e) {
            echo "✗ Leader election failed: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    private function cleanupExpiredLeaders()
    {
        DB::table('instance_leaders')
            ->where('leader_type', $this->leaderType)
            ->where('expires_at', '<', now())
            ->delete();
    }
    
    private function tryElectSelf()
    {
        $expiresAt = now()->addSeconds($this->ttl);
        
        try {
            // Use INSERT IGNORE to prevent race conditions
            $result = DB::table('instance_leaders')->insertOrIgnore([
                'instance_id' => $this->instanceId,
                'leader_type' => $this->leaderType,
                'elected_at' => now(),
                'heartbeat_at' => now(),
                'expires_at' => $expiresAt,
                'metadata' => json_encode([
                    'hostname' => gethostname(),
                    'pid' => getmypid(),
                    'php_version' => PHP_VERSION,
                    'elected_by' => 'leader_election_script'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            return $result > 0;
            
        } catch (Exception $e) {
            // If insert fails due to unique constraint, someone else is leader
            return false;
        }
    }
    
    private function isCurrentLeader()
    {
        $leader = DB::table('instance_leaders')
            ->where('leader_type', $this->leaderType)
            ->where('instance_id', $this->instanceId)
            ->where('expires_at', '>', now())
            ->first();
            
        return $leader !== null;
    }
    
    private function updateHeartbeat()
    {
        DB::table('instance_leaders')
            ->where('leader_type', $this->leaderType)
            ->where('instance_id', $this->instanceId)
            ->update([
                'heartbeat_at' => now(),
                'expires_at' => now()->addSeconds($this->ttl)
            ]);
    }
    
    public function resignLeadership()
    {
        DB::table('instance_leaders')
            ->where('leader_type', $this->leaderType)
            ->where('instance_id', $this->instanceId)
            ->delete();
            
        echo "✓ Resigned from leadership for {$this->leaderType}\n";
    }
    
    public function getCurrentLeader()
    {
        return DB::table('instance_leaders')
            ->where('leader_type', $this->leaderType)
            ->where('expires_at', '>', now())
            ->first();
    }
}

// CLI execution
if (php_sapi_name() === 'cli') {
    $leaderType = $argv[1] ?? 'migration';
    $ttl = (int)($argv[2] ?? 300);
    
    $election = new LeaderElection($leaderType, $ttl);
    
    if ($election->electLeader()) {
        echo "Instance ID: " . $election->getCurrentLeader()->instance_id . "\n";
        exit(0);
    } else {
        $currentLeader = $election->getCurrentLeader();
        if ($currentLeader) {
            echo "Current leader: " . $currentLeader->instance_id . "\n";
        }
        exit(1);
    }
}
