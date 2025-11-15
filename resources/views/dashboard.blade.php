<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CNS Apps - Data Toolbox</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="h-full">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">
                        <i class="fas fa-database text-blue-600"></i> CNS Apps - Data Toolbox
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="/" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="/admin" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">
                        <i class="fas fa-cog"></i> Admin Panel
                    </a>
                    <a href="/api/health" target="_blank" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">
                        <i class="fas fa-heartbeat"></i> Health Check
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Welcome Section -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg shadow-lg p-8 mb-8 text-white">
            <h2 class="text-3xl font-bold mb-2">Welcome to Data Toolbox</h2>
            <p class="text-blue-100 text-lg">
                A comprehensive Laravel 11 + Octane demo featuring Data Toolbox jobs, network device inventory,
                and multi-database support (PostgreSQL + MongoDB).
            </p>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Jobs -->
            <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Jobs</p>
                        <p class="text-3xl font-bold text-gray-900">{{ $stats['total_jobs'] }}</p>
                    </div>
                    <div class="bg-blue-100 rounded-full p-3">
                        <i class="fas fa-tasks text-blue-600 text-2xl"></i>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mt-2">{{ $stats['active_jobs'] }} active</p>
            </div>

            <!-- Total Devices -->
            <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Network Devices</p>
                        <p class="text-3xl font-bold text-gray-900">{{ $stats['total_devices'] }}</p>
                    </div>
                    <div class="bg-green-100 rounded-full p-3">
                        <i class="fas fa-server text-green-600 text-2xl"></i>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mt-2">Across all locations</p>
            </div>

            <!-- Total Snapshots -->
            <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Snapshots</p>
                        <p class="text-3xl font-bold text-gray-900">{{ $stats['total_snapshots'] }}</p>
                    </div>
                    <div class="bg-purple-100 rounded-full p-3">
                        <i class="fas fa-camera text-purple-600 text-2xl"></i>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mt-2">Execution history</p>
            </div>

            <!-- System Status -->
            <div class="bg-white rounded-lg shadow p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">System Status</p>
                        <p class="text-3xl font-bold text-green-600">Healthy</p>
                    </div>
                    <div class="bg-yellow-100 rounded-full p-3">
                        <i class="fas fa-heartbeat text-yellow-600 text-2xl"></i>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mt-2">All services running</p>
            </div>
        </div>

        <!-- Data Toolbox Actions -->
        <h2 class="text-2xl font-bold text-gray-900 mb-4">
            <i class="fas fa-wrench text-blue-600"></i> Data Toolbox
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="/admin/data-toolbox-jobs" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-blue-500">
                <div class="flex items-center mb-4">
                    <div class="bg-blue-100 rounded-full p-3 mr-4">
                        <i class="fas fa-play-circle text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Manage Jobs</h3>
                </div>
                <p class="text-gray-600">Create, edit, and run Data Toolbox jobs. Query PostgreSQL and MongoDB databases.</p>
            </a>

            <a href="/admin/network-devices" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-green-500">
                <div class="flex items-center mb-4">
                    <div class="bg-green-100 rounded-full p-3 mr-4">
                        <i class="fas fa-network-wired text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Network Inventory</h3>
                </div>
                <p class="text-gray-600">Browse and manage Cisco, Juniper, and Palo Alto network devices.</p>
            </a>

            <a href="/api/toolbox/jobs" target="_blank" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-purple-500">
                <div class="flex items-center mb-4">
                    <div class="bg-purple-100 rounded-full p-3 mr-4">
                        <i class="fas fa-code text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">REST API</h3>
                </div>
                <p class="text-gray-600">Access jobs and inventory data via RESTful API endpoints.</p>
            </a>
        </div>

        <!-- Network Management -->
        <h2 class="text-2xl font-bold text-gray-900 mb-4 mt-8">
            <i class="fas fa-globe text-blue-600"></i> Network Management (LAN/WAN)
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="/admin/load-balancers" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-blue-500">
                <div class="flex items-center mb-4">
                    <div class="bg-blue-100 rounded-full p-3 mr-4">
                        <i class="fas fa-balance-scale text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Load Balancers</h3>
                </div>
                <p class="text-gray-600">Manage F5, Citrix, and other load balancers. Configure virtual servers and health monitors.</p>
            </a>

            <a href="/admin/network-segments" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-green-500">
                <div class="flex items-center mb-4">
                    <div class="bg-green-100 rounded-full p-3 mr-4">
                        <i class="fas fa-layer-group text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Network Segments</h3>
                </div>
                <p class="text-gray-600">Manage VLANs, subnets, and network segments. Configure DHCP and IP addressing.</p>
            </a>

            <a href="/admin/wan-circuits" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-purple-500">
                <div class="flex items-center mb-4">
                    <div class="bg-purple-100 rounded-full p-3 mr-4">
                        <i class="fas fa-project-diagram text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">WAN Circuits</h3>
                </div>
                <p class="text-gray-600">Track MPLS, Internet, and P2P circuits. Monitor costs, bandwidth, and contract renewals.</p>
            </a>
        </div>

        <!-- Database & Reporting -->
        <h2 class="text-2xl font-bold text-gray-900 mb-4 mt-8">
            <i class="fas fa-database text-blue-600"></i> Database Tools & Reports
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="/admin/reports" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-orange-500">
                <div class="flex items-center mb-4">
                    <div class="bg-orange-100 rounded-full p-3 mr-4">
                        <i class="fas fa-chart-bar text-orange-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Reports</h3>
                </div>
                <p class="text-gray-600">Create custom reports for network devices, jobs, and more. Schedule automated reports.</p>
            </a>

            <a href="/admin/mongo-database-browser" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-teal-500">
                <div class="flex items-center mb-4">
                    <div class="bg-teal-100 rounded-full p-3 mr-4">
                        <i class="fas fa-folder-open text-teal-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">MongoDB Browser</h3>
                </div>
                <p class="text-gray-600">Browse MongoDB collections and documents. Navigate through your NoSQL data.</p>
            </a>

            <a href="/admin/mongo-query-builder" class="block bg-white rounded-lg shadow hover:shadow-lg transition p-6 border-t-4 border-indigo-500">
                <div class="flex items-center mb-4">
                    <div class="bg-indigo-100 rounded-full p-3 mr-4">
                        <i class="fas fa-terminal text-indigo-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Query Builder</h3>
                </div>
                <p class="text-gray-600">Execute custom MongoDB queries with projection, sort, and filtering capabilities.</p>
            </a>
        </div>

        <!-- Recent Jobs -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Recent Jobs List -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center">
                        <i class="fas fa-history text-blue-600 mr-2"></i>
                        Recent Jobs
                    </h3>
                </div>
                <div class="divide-y divide-gray-200">
                    @forelse($recent_jobs as $job)
                    <div class="px-6 py-4 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <h4 class="text-sm font-medium text-gray-900">{{ $job->name }}</h4>
                                <p class="text-sm text-gray-500">{{ $job->description }}</p>
                                <div class="mt-2 flex items-center space-x-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        {{ $job->type === 'postgres' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                                        {{ strtoupper($job->type) }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        {{ $job->last_status === 'success' ? 'bg-green-100 text-green-800' :
                                           ($job->last_status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800') }}">
                                        {{ ucfirst($job->last_status) }}
                                    </span>
                                    @if($job->last_run_at)
                                    <span class="text-xs text-gray-500">
                                        <i class="fas fa-clock"></i> {{ $job->last_run_at->diffForHumans() }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                            <a href="/admin/data-toolbox-jobs/{{ $job->id }}/edit" class="ml-4 text-blue-600 hover:text-blue-800">
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="px-6 py-8 text-center text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-2"></i>
                        <p>No jobs found</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Inventory Summary -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center">
                        <i class="fas fa-chart-pie text-green-600 mr-2"></i>
                        Inventory by Manufacturer
                    </h3>
                </div>
                <div class="p-6">
                    @foreach($device_counts as $count)
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-gray-700">{{ ucfirst(str_replace('_', ' ', $count->manufacturer)) }}</span>
                            <span class="text-sm font-bold text-gray-900">{{ $count->count }} devices</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-blue-600 h-2 rounded-full" style="width: {{ ($count->count / $stats['total_devices']) * 100 }}%"></div>
                        </div>
                    </div>
                    @endforeach
                    <div class="mt-6 pt-4 border-t border-gray-200">
                        <a href="/admin/network-devices" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            View all devices <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- API Documentation -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                <i class="fas fa-book text-purple-600 mr-2"></i>
                API Endpoints
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gray-50 rounded p-4">
                    <h4 class="font-medium text-gray-900 mb-2">Data Toolbox</h4>
                    <ul class="space-y-2 text-sm">
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/toolbox/jobs</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/toolbox/jobs/{id}</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">POST /api/toolbox/jobs/{id}/execute</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/toolbox/jobs/{id}/snapshot/latest</code></li>
                    </ul>
                </div>
                <div class="bg-gray-50 rounded p-4">
                    <h4 class="font-medium text-gray-900 mb-2">Inventory</h4>
                    <ul class="space-y-2 text-sm">
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/inventory/devices</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/inventory/stats</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/health</code></li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <p class="text-center text-gray-500 text-sm">
                CNS Apps - Laravel 11 + Octane + Caddy Demo Application
            </p>
        </div>
    </footer>
</body>
</html>
