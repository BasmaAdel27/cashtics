<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LogController extends Controller
{
    protected string $logPath = 'storage/logs';

    /**
     * Display the log viewer page
     */
    public function index(): View
    {
        return view('logs.index');
    }

    /**
     * Get list of available log dates
     */
    public function listDates(): JsonResponse
    {
        try {
            $logDir = storage_path('logs');

            if (!is_dir($logDir)) {
                return response()->json(['dates' => []]);
            }

            $files = scandir($logDir, SCANDIR_SORT_DESCENDING);
            $dates = [];

            foreach ($files as $file) {
                // Match laravel-Y-m-d.log format
                if (preg_match('/^laravel-(\d{4}-\d{2}-\d{2})\.log$/', $file, $matches)) {
                    $dates[] = $matches[1];
                }
            }

            // If no daily logs found, but single log exists, include its modified date
            $singleLog = $logDir . DIRECTORY_SEPARATOR . 'laravel.log';
            if (empty($dates) && file_exists($singleLog)) {
                $modifiedAt = filemtime($singleLog);
                if ($modifiedAt !== false) {
                    $dates[] = date('Y-m-d', $modifiedAt);
                } else {
                    // Fallback to today when modified time is not available
                    $dates[] = Carbon::now()->format('Y-m-d');
                }
            }

            // Remove duplicates and sort descending
            $dates = array_unique($dates);
            rsort($dates);

            return response()->json([
                'dates' => $dates,
                'current_date' => Carbon::now()->format('Y-m-d'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get log content for a specific date
     */
    public function getLogs(?string $date = null): JsonResponse
    {
        try {
            // Use today's date if not provided
            $date = $date ?? Carbon::now()->format('Y-m-d');

            // Validate date format
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return response()->json(['error' => 'Invalid date format'], 400);
            }

            // Prevent directory traversal
            if (str_contains($date, '/') || str_contains($date, '..')) {
                return response()->json(['error' => 'Invalid date'], 400);
            }

            $dailyLog = storage_path("logs/laravel-{$date}.log");
            $singleLog = storage_path('logs/laravel.log');

            // Prefer daily log for the requested date; otherwise fallback to single log if date is today
            if (file_exists($dailyLog)) {
                $logFile = $dailyLog;
            } elseif ($date === Carbon::now()->format('Y-m-d') && file_exists($singleLog)) {
                $logFile = $singleLog;
            } else {
                return response()->json(['error' => "Log file not found for {$date}"], 404);
            }

            // Read file in chunks to handle large files
            $logs = $this->parseLogFile($logFile);

            return response()->json([
                'date' => $date,
                'logs' => $logs,
                'total_lines' => count($logs),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Parse log file and return formatted entries
     */
    protected function parseLogFile(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return [];
        }

        $logs = [];
        $currentEntry = [];

        while (($line = fgets($handle)) !== false) {
            $trimmedLine = trim($line);

            // Check if this is a new log entry (starts with [)
            if (preg_match('/^\[/', $trimmedLine)) {
                // Save previous entry
                if (!empty($currentEntry)) {
                    $entryText = implode("\n", $currentEntry);
                    $formatted = $this->formatLogEntry($entryText);
                    // Only add if we successfully parsed it (has timestamp or meaningful message)
                    if (!empty($formatted['timestamp']) || !empty(trim($formatted['message']))) {
                        $logs[] = $formatted;
                    }
                }
                $currentEntry = [$trimmedLine];
            } else {
                // Part of current entry (stack trace, etc) - include even if empty to preserve structure
                if (!empty($currentEntry)) {
                    $currentEntry[] = $trimmedLine;
                }
            }
        }

        // Don't forget the last entry
        if (!empty($currentEntry)) {
            $entryText = implode("\n", $currentEntry);
            $formatted = $this->formatLogEntry($entryText);
            // Only add if we successfully parsed it (has timestamp or meaningful message)
            if (!empty($formatted['timestamp']) || !empty(trim($formatted['message']))) {
                $logs[] = $formatted;
            }
        }

        fclose($handle);

        return $logs;
    }

    /**
     * Format individual log entry
     */
    protected function formatLogEntry(string $entry): array
    {
        // Extract timestamp and level
        $timestamp = '';
        $level = 'INFO';
        $message = $entry;

        // Match Laravel log format: [2024-11-22 10:30:45] production.ERROR: Message ...
        if (preg_match('/^\[([^\]]+)\]\s+([a-zA-Z_]+)\.([A-Z]+):\s*(.*)$/s', $entry, $matches)) {
            $timestamp = $matches[1];
            $level = strtoupper($matches[3]);
            $message = $matches[4];
        }

        return [
            'timestamp' => $timestamp,
            'level' => $level,
            'message' => $message,
            'raw' => $entry,
        ];
    }

    /**
     * Download log file
     */
    public function downloadLog(?string $date = null)
    {
        try {
            $date = $date ?? Carbon::now()->format('Y-m-d');

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                abort(400, 'Invalid date format');
            }

            $dailyLog = storage_path("logs/laravel-{$date}.log");
            $singleLog = storage_path('logs/laravel.log');

            if (file_exists($dailyLog)) {
                $logFile = $dailyLog;
            } elseif ($date === Carbon::now()->format('Y-m-d') && file_exists($singleLog)) {
                $logFile = $singleLog;
            } else {
                abort(404, 'Log file not found');
            }

            return response()->download($logFile, "laravel-{$date}.log");
        } catch (\Exception $e) {
            abort(500, $e->getMessage());
        }
    }
}
