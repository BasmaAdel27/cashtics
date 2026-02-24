<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Viewer - {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .log-line {
            font-family: 'Monaco', 'Courier New', monospace;
            font-size: 0.875rem;
            line-height: 1.6;
        }
        .log-error { @apply text-red-600; }
        .log-warning { @apply text-yellow-600; }
        .log-info { @apply text-blue-600; }
        .log-debug { @apply text-gray-600; }
        .log-entry {
            @apply mb-2 p-2 rounded border-l-4 bg-gray-50;
            border-left-color: currentColor;
        }
        .log-entry.error { @apply border-l-red-500 bg-red-50; }
        .log-entry.warning { @apply border-l-yellow-500 bg-yellow-50; }
        .log-entry.info { @apply border-l-blue-500 bg-blue-50; }
        .log-entry.debug { @apply border-l-gray-400 bg-gray-100; }
    </style>
</head>
<body class="bg-white text-gray-900">
    <div x-data="logViewer()" x-cloak class="min-h-screen">
        <!-- Header -->
        <header class="bg-gradient-to-r from-blue-600 to-blue-800 text-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4 py-6">
                <h1 class="text-3xl font-bold">📋 Log Viewer</h1>
                <p class="text-blue-100 mt-1">Monitor application logs in real-time</p>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 py-8">
            <!-- Controls Section -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Date Selector -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">Select Date</label>
                        <select @change="loadLogs()" x-model="selectedDate"
                                class="w-full px-4 py-2 rounded border border-gray-300 bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                :disabled="availableDates.length === 0">
                            <template x-if="availableDates.length === 0">
                                <option value="">Loading dates...</option>
                            </template>
                            <template x-if="availableDates.length > 0">
                                <template x-for="date in availableDates" :key="date">
                                    <option :value="date" x-text="formatDate(date) || date"></option>
                                </template>
                            </template>
                        </select>
                    </div>

                    <!-- Search Box -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">Search Logs</label>
                        <input type="text" x-model="searchQuery" @input="filterLogs()"
                               placeholder="Search by keyword, timestamp, or level..."
                               class="w-full px-4 py-2 rounded border border-gray-300 bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>

                <!-- Filters & Actions -->
                <div class="flex flex-wrap gap-4 items-center justify-between">
                    <!-- Log Level Filters -->
                    <div class="flex gap-2 flex-wrap">
                        <span class="text-sm font-semibold self-center">Levels:</span>
                        <button @click="toggleFilter('ERROR')"
                                :class="isFilterActive('ERROR') ? 'ring-2 ring-red-500' : 'opacity-50 hover:opacity-75'"
                                class="px-3 py-1 rounded bg-red-100 text-red-700 text-sm font-medium transition">
                            ERROR
                        </button>
                        <button @click="toggleFilter('WARNING')"
                                :class="isFilterActive('WARNING') ? 'ring-2 ring-yellow-500' : 'opacity-50 hover:opacity-75'"
                                class="px-3 py-1 rounded bg-yellow-100 text-yellow-700 text-sm font-medium transition">
                            WARNING
                        </button>
                        <button @click="toggleFilter('INFO')"
                                :class="isFilterActive('INFO') ? 'ring-2 ring-blue-500' : 'opacity-50 hover:opacity-75'"
                                class="px-3 py-1 rounded bg-blue-100 text-blue-700 text-sm font-medium transition">
                            INFO
                        </button>
                        <button @click="toggleFilter('DEBUG')"
                                :class="isFilterActive('DEBUG') ? 'ring-2 ring-gray-500' : 'opacity-50 hover:opacity-75'"
                                class="px-3 py-1 rounded bg-gray-100 text-gray-700 text-sm font-medium transition">
                            DEBUG
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-2">
                        <button @click="autoRefresh = !autoRefresh"
                                :class="autoRefresh ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-600 hover:bg-gray-700'"
                                class="px-4 py-2 rounded text-white text-sm font-medium transition flex items-center gap-2">
                            <span x-show="!autoRefresh">🔄</span>
                            <span x-show="autoRefresh">⏸️</span>
                            <span x-text="autoRefresh ? 'Auto-Refresh: ON' : 'Auto-Refresh: OFF'"></span>
                        </button>
                        <button @click="loadLogs()"
                                class="px-4 py-2 rounded bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium transition">
                            🔄 Refresh
                        </button>
                        <a :href="downloadUrl" target="_blank"
                           class="px-4 py-2 rounded bg-green-600 hover:bg-green-700 text-white text-sm font-medium transition">
                            ⬇️ Download
                        </a>
                        <button @click="clearFilters()"
                                class="px-4 py-2 rounded bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium transition">
                            ✕ Clear
                        </button>
                    </div>
                </div>

                <!-- Stats -->
                <div class="mt-4 flex gap-4 text-sm flex-wrap">
                    <span class="text-gray-600">
                        Total logs: <strong x-text="filteredLogs.length"></strong> (showing <strong x-text="displayedLogs.length"></strong>)
                    </span>
                    <span class="text-gray-600">
                        Available dates: <strong x-text="availableDates.length"></strong>
                    </span>
                    <span x-show="loading" class="text-blue-600 font-medium">
                        Loading...
                    </span>
                    <span x-show="error" class="text-red-600 font-medium">
                        <span x-text="error"></span>
                    </span>
                </div>
            </div>

            <!-- Logs Display -->
            <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
                <div class="flex justify-between items-center bg-gray-100 px-4 py-3 border-b border-gray-300">
                    <h2 class="text-sm font-semibold text-gray-700">
                        <span x-text="'Logs for ' + formatDate(selectedDate)"></span>
                    </h2>
                    <button @click="scrollToBottom()"
                            class="text-xs px-2 py-1 rounded bg-gray-200 hover:bg-gray-300 text-gray-700 transition">
                        ⬇️ Bottom
                    </button>
                </div>

                <div id="logContainer" class="overflow-auto h-96 lg:h-screen p-4 space-y-1 log-line bg-white">
                    <template x-if="displayedLogs.length === 0">
                        <div class="text-center py-8 text-gray-500">
                            <p x-show="!loading">No logs to display</p>
                            <p x-show="loading" class="animate-pulse">Loading logs...</p>
                        </div>
                    </template>

                    <template x-for="(log, index) in displayedLogs" :key="index">
                        <div :class="'log-entry log-' + log.level.toLowerCase()"
                             class="transition hover:bg-opacity-80">
                            <div class="flex gap-3">
                                <span class="text-gray-500 flex-shrink-0">
                                    <span x-text="index + 1"></span>
                                </span>
                                <span :class="'log-' + log.level.toLowerCase()" class="font-semibold flex-shrink-0">
                                    [<span x-text="log.level"></span>]
                                </span>
                                <span class="text-gray-600 flex-shrink-0">
                                    <span x-text="log.timestamp"></span>
                                </span>
                                <span class="break-words flex-grow whitespace-pre-wrap text-gray-800">
                                    <span x-text="log.message"></span>
                                </span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Pagination Info -->
                <div class="bg-gray-100 px-4 py-3 border-t border-gray-300 text-xs text-gray-600 text-center">
                    <span x-show="displayedLogs.length > 0" x-text="'Showing ' + Math.min(displayedLogs.length, 100) + ' of ' + displayedLogs.length + ' logs'"></span>
                </div>
            </div>
        </main>
    </div>

    <script>
        function logViewer() {
            return {
                selectedDate: '',
                availableDates: [],
                allLogs: [],
                filteredLogs: [],
                displayedLogs: [],
                searchQuery: '',
                levelFilters: ['ERROR', 'WARNING', 'INFO', 'DEBUG'],
                activeFilters: new Set(['ERROR', 'WARNING', 'INFO', 'DEBUG']),
                loading: false,
                error: null,
                autoRefresh: false,
                autoRefreshInterval: null,
                currentDateFormatted: new Date().toISOString().split('T')[0],

                async init() {
                    await this.loadAvailableDates();

                    // Set selected date after dates are loaded
                    if (this.availableDates.length > 0) {
                        // Try to select today's date, or fall back to the most recent date
                        if (this.availableDates.includes(this.currentDateFormatted)) {
                            this.selectedDate = this.currentDateFormatted;
                        } else {
                            this.selectedDate = this.availableDates[0]; // Most recent date
                        }
                        this.loadLogs();
                    } else {
                        this.selectedDate = this.currentDateFormatted;
                    }

                    // Setup auto-refresh watcher
                    this.$watch('autoRefresh', (value) => {
                        if (value) {
                            this.autoRefreshInterval = setInterval(() => this.loadLogs(), 5000);
                        } else if (this.autoRefreshInterval) {
                            clearInterval(this.autoRefreshInterval);
                        }
                    });
                },

                async loadAvailableDates() {
                    try {
                        const url = '{{ route("api.logs.dates") }}';
                        console.log('Loading dates from:', url);

                        const response = await fetch(url);

                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}: Failed to fetch log dates`);
                        }

                        const data = await response.json();
                        console.log('Dates response:', data);

                        if (data.error) {
                            this.error = 'Error loading dates: ' + data.error;
                            this.availableDates = [];
                            return;
                        }

                        this.availableDates = data.dates || [];
                        console.log('Available dates:', this.availableDates);

                        if (this.availableDates.length === 0) {
                            this.error = 'No log files found';
                        } else {
                            // Clear any previous errors if dates are found
                            if (this.error && this.error.includes('log files')) {
                                this.error = null;
                            }
                        }
                    } catch (e) {
                        console.error('Error loading dates:', e);
                        this.error = 'Failed to load log dates: ' + e.message;
                        this.availableDates = [];
                    }
                },

                async loadLogs() {
                    if (!this.selectedDate) {
                        this.error = 'Please select a date';
                        this.loading = false;
                        return;
                    }

                    this.loading = true;
                    this.error = null;

                    try {
                        const url = `/api/logs/content/${this.selectedDate}`;
                        const response = await fetch(url);

                        if (!response.ok) {
                            const errorData = await response.json().catch(() => ({}));
                            throw new Error(errorData.error || `HTTP ${response.status}: Failed to fetch logs`);
                        }

                        const data = await response.json();
                        this.allLogs = data.logs || [];
                        this.filterLogs();
                    } catch (e) {
                        this.error = e.message;
                        this.allLogs = [];
                        this.filteredLogs = [];
                        this.displayedLogs = [];
                    } finally {
                        this.loading = false;
                    }
                },

                filterLogs() {
                    this.filteredLogs = this.allLogs.filter(log => {
                        // Check level filter
                        if (!this.activeFilters.has(log.level)) {
                            return false;
                        }

                        // Check search query
                        if (this.searchQuery) {
                            const query = this.searchQuery.toLowerCase();
                            const logText = (log.timestamp + ' ' + log.level + ' ' + log.message).toLowerCase();
                            if (!logText.includes(query)) {
                                return false;
                            }
                        }

                        return true;
                    });

                    // Show only first 100 logs for performance
                    this.displayedLogs = this.filteredLogs.slice(0, 100);
                },

                toggleFilter(level) {
                    if (this.activeFilters.has(level)) {
                        this.activeFilters.delete(level);
                    } else {
                        this.activeFilters.add(level);
                    }
                    this.filterLogs();
                },

                isFilterActive(level) {
                    return this.activeFilters.has(level);
                },

                clearFilters() {
                    this.searchQuery = '';
                    this.activeFilters = new Set(['ERROR', 'WARNING', 'INFO', 'DEBUG']);
                    this.filterLogs();
                },

                formatDate(dateString) {
                    try {
                        const date = new Date(dateString);
                        return date.toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                            weekday: 'short'
                        });
                    } catch (e) {
                        return dateString;
                    }
                },

                scrollToBottom() {
                    const container = document.getElementById('logContainer');
                    if (container) {
                        container.scrollTop = container.scrollHeight;
                    }
                },

                get downloadUrl() {
                    return `{{ route('logs.download', '') }}/${this.selectedDate}`;
                }
            }
        }
    </script>
</body>
</html>
