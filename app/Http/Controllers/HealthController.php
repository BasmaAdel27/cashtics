<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

class HealthController extends Controller
{
    public function health()
    {
        return $this->check();
    }

    public function check()
    {
        $status = [
            'status' => 'healthy',
            'timestamp' => now()->toISOString(),
            'instance_id' => $this->getInstanceId(),
            'checks' => []
        ];

        // Database check
        try {
            DB::select('SELECT 1');
            $status['checks']['database'] = 'healthy';
        } catch (\Exception $e) {
            $status['checks']['database'] = 'unhealthy';
            $status['status'] = 'unhealthy';
        }

        // Cache check
        try {
            Cache::put('health_check', 'test', 5);
            $cached = Cache::get('health_check');
            $status['checks']['cache'] = $cached === 'test' ? 'healthy' : 'unhealthy';
        } catch (\Exception $e) {
            $status['checks']['cache'] = 'unhealthy';
            $status['status'] = 'unhealthy';
        }

        // Queue check
        try {
            $size = Queue::size();
            $status['checks']['queue'] = 'healthy';
            $status['checks']['queue_size'] = $size;
        } catch (\Exception $e) {
            $status['checks']['queue'] = 'unhealthy';
        }

        // Leader election check
        if (env('LEADER_ELECTION_ENABLED', false)) {
            try {
                $leader = DB::table('instance_leaders')
                    ->where('leader_type', 'migration')
                    ->where('expires_at', '>', now())
                    ->first();
                
                if ($leader) {
                    $status['checks']['leader_election'] = 'healthy';
                    $status['leader_info'] = [
                        'is_leader' => $leader->instance_id === $this->getInstanceId(),
                        'leader_instance' => $leader->instance_id,
                        'elected_at' => $leader->elected_at,
                        'expires_at' => $leader->expires_at
                    ];
                } else {
                    $status['checks']['leader_election'] = 'no_leader';
                }
            } catch (\Exception $e) {
                $status['checks']['leader_election'] = 'unhealthy';
            }
        } else {
            $status['checks']['leader_election'] = 'disabled';
        }

        return response()->json($status, $status['status'] === 'healthy' ? 200 : 503);
    }

    private function getInstanceId()
    {
        // Try to get EC2 instance ID
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 1,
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
        
        // Fallback to hostname
        return gethostname() . '_' . getmypid();
    }
}
