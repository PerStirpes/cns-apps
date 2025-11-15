<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Connection and Collection Selection --}}
        <div class="rounded-lg bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="p-6">
                <form wire:submit.prevent="loadDocuments" class="space-y-4">
                    {{ $this->form }}
                </form>
            </div>
        </div>

        {{-- Collections Info --}}
        @if($selectedConnection && count($collections) > 0)
            <div class="rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6z" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800 dark:text-blue-200">
                            Found {{ count($collections) }} collections
                        </h3>
                        <div class="mt-2 text-sm text-blue-700 dark:text-blue-300">
                            <ul class="list-inside list-disc space-y-1">
                                @foreach($collections as $collection)
                                    <li>{{ $collection }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Documents Display --}}
        @if($selectedCollection && count($documents) > 0)
            <div class="rounded-lg bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            Documents ({{ $totalDocuments }} total)
                        </h3>
                        <div class="flex gap-2">
                            <button
                                wire:click="previousPage"
                                @if($currentPage <= 1) disabled @endif
                                class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 disabled:opacity-50 dark:bg-gray-800 dark:text-white dark:ring-gray-700 dark:hover:bg-gray-700"
                            >
                                <svg class="-ml-0.5 mr-1.5 h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" />
                                </svg>
                                Previous
                            </button>
                            <span class="inline-flex items-center px-3 py-2 text-sm font-semibold text-gray-900 dark:text-white">
                                Page {{ $currentPage }}
                            </span>
                            <button
                                wire:click="nextPage"
                                class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-white dark:ring-gray-700 dark:hover:bg-gray-700"
                            >
                                Next
                                <svg class="-mr-0.5 ml-1.5 h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @foreach($documents as $document)
                            <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <pre class="overflow-x-auto text-sm text-gray-900 dark:text-gray-100"><code>{{ json_encode($document, JSON_PRETTY_PRINT) }}</code></pre>
                                    </div>
                                    <button
                                        wire:click="deleteDocument('{{ $document['_id'] ?? '' }}')"
                                        class="ml-4 text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                        onclick="return confirm('Are you sure you want to delete this document?')"
                                    >
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 006 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 10.23 1.482l.149-.022.841 10.518A2.75 2.75 0 007.596 19h4.807a2.75 2.75 0 002.742-2.53l.841-10.52.149.023a.75.75 0 00.23-1.482A41.03 41.03 0 0014 4.193V3.75A2.75 2.75 0 0011.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4zM8.58 7.72a.75.75 0 00-1.5.06l.3 7.5a.75.75 0 101.5-.06l-.3-7.5zm4.34.06a.75.75 0 10-1.5-.06l-.3 7.5a.75.75 0 101.5.06l.3-7.5z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @elseif($selectedCollection)
            <div class="rounded-lg bg-yellow-50 p-4 dark:bg-yellow-900/20">
                <p class="text-sm text-yellow-800 dark:text-yellow-200">No documents found in this collection.</p>
            </div>
        @endif

        {{-- Help Text --}}
        @if(!$selectedConnection)
            <div class="rounded-lg bg-gray-50 p-6 dark:bg-gray-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">MongoDB Database Browser</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Select a MongoDB connection to browse its databases and collections. You can view documents, navigate through pages, and perform basic operations.
                </p>
                <ul class="mt-4 list-inside list-disc space-y-1 text-sm text-gray-600 dark:text-gray-400">
                    <li>Choose a connection from the dropdown</li>
                    <li>Select a collection to view its documents</li>
                    <li>Use pagination to navigate through large collections</li>
                    <li>Click the delete icon to remove documents</li>
                </ul>
            </div>
        @endif
    </div>
</x-filament-panels::page>
